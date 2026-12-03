<?php

namespace App\Http\Controllers;

use Packages\Sales\Models\Order;
use App\Models\Payment;
use App\Services\Payment\GatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private GatewayManager $gateways,
    ) {}

    /**
     * Starts (or resumes) a payment attempt. Possession of orderNumber +
     * trackingCode is required — sequential order IDs alone are never enough.
     * Amount always comes from the order row in the database.
     */
    public function initiate(Request $request, string $orderNumber, string $trackingCode)
    {
        $order = Order::findByTracking($orderNumber, $trackingCode);

        if (! $order) {
            Log::warning('payment initiation blocked: unknown tracking pair', [
                'order_number' => $orderNumber,
            ]);

            return $this->isApiRequest($request)
                ? response()->json(['error' => 'سفارش یافت نشد.'], 404)
                : abort(404);
        }

        if (! $order->isPayable()) {
            Log::warning('payment initiation blocked', [
                'order' => $order->order_number,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
            ]);

            return $this->isApiRequest($request)
                ? response()->json(['error' => 'سفارش قابل پرداخت نیست.'], 422)
                : redirect()->route('checkout.result', $this->trackingParams($order))
                    ->withErrors(['payment' => 'این سفارش قابل پرداخت نیست.']);
        }

        $useWallet = $request->boolean('use_wallet');
        $walletAmount = $request->input('wallet_amount');
        $gatewayAmount = (string) $order->getOutstandingAmount();

        if ($useWallet && auth()->check() && $order->source !== Order::SOURCE_WALLET_TOPUP) {
            try {
                $walletResult = app(\App\Services\Wallet\WalletCheckoutService::class)->apply(
                    auth()->user(),
                    $order->fresh(),
                    is_scalar($walletAmount) ? (string) $walletAmount : null
                );
                $gatewayAmount = (string) $walletResult['gateway_amount'];

                if ($walletResult['fully_paid']) {
                    if ($walletResult['purchase'] && auth()->user()->phone) {
                        \App\Jobs\SendSmsPatternJob::dispatch(
                            'customer.wallet_payment',
                            (string) auth()->user()->phone,
                            [
                                'AMOUNT' => number_format((float) $walletResult['wallet_applied']),
                                'ORDER_NUMBER' => $order->order_number,
                            ],
                            ['dedupe_key' => 'wallet_pay_sms:'.$walletResult['purchase']->id, 'dedupe_seconds' => 3600]
                        );
                    }

                    return $this->isApiRequest($request)
                        ? response()->json(['ok' => true, 'fully_paid_with_wallet' => true], 200)
                        : $this->redirectToResult($order->fresh());
                }
            } catch (\Illuminate\Validation\ValidationException $e) {
                return $this->isApiRequest($request)
                    ? response()->json(['error' => collect($e->errors())->flatten()->first()], 422)
                    : redirect()->route('checkout.payment', $this->trackingParams($order))
                        ->withErrors($e->errors());
            }
        }

        if (bccomp($gatewayAmount, '0', 2) <= 0) {
            return $this->redirectToResult($order->fresh());
        }

        $gatewayName = \App\Services\Payment\PaymentSettings::activeGateway();

        try {
            $this->gateways->gateway($gatewayName);
        } catch (\Throwable $e) {
            Log::warning('payment initiation blocked: gateway unavailable', [
                'order' => $order->order_number,
                'gateway' => $gatewayName,
                'error' => $e->getMessage(),
            ]);

            return $this->isApiRequest($request)
                ? response()->json(['error' => $e->getMessage()], 422)
                : redirect()->route('checkout.result', $this->trackingParams($order))
                    ->withErrors(['payment' => $e->getMessage()]);
        }

        $payment = DB::transaction(function () use ($order, $gatewayName, $gatewayAmount) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $existing = Payment::query()
                ->where('order_id', $order->id)
                ->where('status', Payment::STATUS_PENDING)
                ->where('gateway', $gatewayName)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($existing && bccomp((string) $existing->amount, $gatewayAmount, 2) === 0) {
                if ($order->canTransitionTo(Order::STATUS_PAYMENT_PROCESSING)) {
                    $order->update([
                        'status' => Order::STATUS_PAYMENT_PROCESSING,
                        'payment_status' => Order::PAYMENT_UNPAID,
                    ]);
                }

                return $existing;
            }

            $payment = Payment::create([
                'transaction_reference' => $this->payments->generateReference(),
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'gateway' => $gatewayName,
                'amount' => $gatewayAmount,
                'currency' => $order->getCurrency(),
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($order->canTransitionTo(Order::STATUS_PAYMENT_PROCESSING)) {
                $order->update([
                    'status' => Order::STATUS_PAYMENT_PROCESSING,
                    'payment_status' => Order::PAYMENT_UNPAID,
                ]);
            }

            return $payment;
        });

        try {
            $handoff = $this->gateways->forPayment($payment)->createPaymentRequest($payment);
        } catch (\Throwable $e) {
            Log::error('gateway payment request failed', [
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            $this->payments->failPayment($payment, 'خطا در ارتباط با درگاه پرداخت.');

            return $this->isApiRequest($request)
                ? response()->json(['error' => 'خطا در ارتباط با درگاه پرداخت.'], 500)
                : redirect()->route('checkout.result', $this->trackingParams($order))
                    ->withErrors(['payment' => 'خطا در ارتباط با درگاه پرداخت. لطفاً دوباره تلاش کنید.']);
        }

        if (($handoff['method'] ?? 'GET') === 'POST' && $handoff['fields'] !== []) {
            return view('public.gateway-redirect', [
                'redirectUrl' => $handoff['redirect_url'],
                'fields' => $handoff['fields'],
            ]);
        }

        return redirect()->away($handoff['redirect_url']);
    }

    /**
     * Server-to-server callback from the gateway. The final state is decided
     * by the gateway adapter's verification (never by URL parameters alone)
     * and every change is idempotent. Afterwards the user lands on the
     * result page, whose state is read from the database.
     */
    public function callback(Request $request, GatewayManager $gateways)
    {
        $reference = (string) ($request->input('Order_Id')
            ?? $request->input('reference')
            ?? $request->input('transaction_reference')
            ?? '');
        $authority = (string) ($request->input('Authority') ?? $request->input('authority') ?? '');

        $payment = null;
        if ($reference !== '') {
            $payment = Payment::query()->where('transaction_reference', $reference)->first();
        }
        if (! $payment && $authority !== '') {
            $payment = Payment::query()->where('gateway_transaction_id', $authority)->first();
        }

        if (! $payment) {
            Log::warning('callback for unknown payment reference', [
                'reference' => $reference,
                'authority' => $authority,
            ]);

            return response()->view('404', [], 404);
        }

        $order = $payment->order;

        // Repeated or late callbacks must never re-confirm a paid order or
        // resurrect a cancelled/refunded one.
        if ($order && ! $order->isPayable() && $payment->status !== Payment::STATUS_SUCCESS) {
            Log::warning('callback for a non-payable order ignored', [
                'order' => $order->order_number,
                'payment' => $payment->transaction_reference,
                'order_status' => $order->status,
            ]);

            return $this->redirectToResult($order);
        }

        $result = $gateways->forPayment($payment)->verifyPayment($payment, $request->all());

        DB::transaction(function () use ($payment, $result): void {
            if ($result->success) {
                $this->payments->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);
            } elseif ($result->cancelled) {
                $this->payments->cancelPayment($payment, $result->message);
            } else {
                $this->payments->failPayment($payment, $result->message);
            }
        });

        return $this->redirectToResult($order);
    }

    /**
     * The user's return from the bank page (Sadad flow): triggers the
     * authoritative server-side verification and shows the stored result.
     */
    public function returnFromGateway(Payment $payment, Request $request, GatewayManager $gateways)
    {
        $order = $payment->order;

        if ($payment->status === Payment::STATUS_PENDING && $order && $order->isPayable()) {
            $result = $gateways->forPayment($payment)->verifyPayment($payment, $request->query->all());

            DB::transaction(function () use ($payment, $result): void {
                if ($result->success) {
                    $this->payments->confirmPayment($payment, null, $result->gatewayTransactionId, $result->raw);
                } elseif ($result->cancelled) {
                    $this->payments->cancelPayment($payment, $result->message);
                } else {
                    $this->payments->failPayment($payment, $result->message);
                }
            });
        }

        return $order
            ? $this->redirectToResult($order)
            : redirect()->route('home');
    }

    private function redirectToResult(?Order $order)
    {
        // سفارش‌های جلسه مشاوره به صفحه وضعیت رزرو می‌روند
        if ($order) {
            $reservation = \Packages\Consultation\Models\ConsultationReservation::query()
                ->where('order_id', $order->id)
                ->first();
            if ($reservation) {
                return redirect()->route('consultation.status', ['number' => $reservation->reservation_number]);
            }
        }

        if ($order && $order->tracking_code) {
            return redirect()->route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]);
        }

        return redirect()->route('home');
    }

    private function trackingParams(Order $order): array
    {
        return [
            'orderNumber' => $order->order_number,
            'trackingCode' => $order->tracking_code,
        ];
    }

    private function isApiRequest(Request $request): bool
    {
        return $request->expectsJson() || $request->wantsJson();
    }
}
