<?php

namespace Packages\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Store\Models\StoreOrder;
use Packages\Store\Models\StorePayment;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentSettings;
use Packages\Store\Services\StorePaymentService;
use Packages\Store\Services\StoreStockReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StorePaymentController extends Controller
{
    public function __construct(
        private StorePaymentService $payments,
        private GatewayManager $gateways,
        private StoreStockReservationService $reservations,
    ) {}

    /**
     * Starts (or resumes) a store payment. Requires orderNumber + trackingCode.
     * Amount is never taken from the request — only from the order row.
     */
    public function initiate(string $orderNumber, string $trackingCode, Request $request)
    {
        // Ignore any client-supplied amount / status fields.
        $order = StoreOrder::findByTracking($orderNumber, $trackingCode);

        if (! $order) {
            Log::warning('store payment initiation blocked: unknown tracking pair', [
                'order_number' => $orderNumber,
            ]);

            return redirect()->route('shop.payment.result', [
                'orderNumber' => $orderNumber,
                'trackingCode' => $trackingCode,
            ])->withErrors(['payment' => 'سفارش یافت نشد.']);
        }

        if (! $order->mayBePaidBy(Auth::user())) {
            Log::warning('store payment initiation blocked: ownership or not payable', [
                'order' => $order->order_number,
                'status' => $order->status,
                'user_id' => Auth::id(),
                'order_user_id' => $order->user_id,
            ]);

            return redirect()->route('shop.payment.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ])->withErrors(['payment' => 'این سفارش قابل پرداخت نیست.']);
        }

        try {
            $this->gateways->gateway(PaymentSettings::activeGateway());
        } catch (\Throwable $e) {
            return redirect()->route('shop.payment.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ])->withErrors(['payment' => $e->getMessage()]);
        }

        try {
            $ack = $request->input('price_ack');
            $payment = $this->payments->initiate($order, $this->reservations, is_string($ack) ? $ack : null);
        } catch (ValidationException $e) {
            $target = isset($e->errors()['price']) || isset($e->errors()['stock'])
                ? 'shop.payment.show'
                : 'shop.payment.result';

            return redirect()->route($target, [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ])->withErrors($e->errors());
        }

        try {
            $handoff = $this->gateways->forPayment($payment)->createPaymentRequest(
                $payment,
                route('store.payment.return', ['storePayment' => $payment->gatewayReturnKey()])
            );
        } catch (\Throwable $e) {
            Log::error('store gateway payment request failed', [
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            $this->payments->failPayment($payment, 'خطا در ارتباط با درگاه پرداخت.');

            return redirect()->route('shop.payment.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ])->withErrors(['payment' => 'خطا در ارتباط با درگاه پرداخت.']);
        }

        if (($handoff['method'] ?? 'GET') === 'POST' && $handoff['fields'] !== []) {
            return view('public.gateway-redirect', [
                'redirectUrl' => $handoff['redirect_url'],
                'fields' => $handoff['fields'],
            ]);
        }

        return redirect()->away($handoff['redirect_url']);
    }

    public function callback(Request $request, GatewayManager $gateways)
    {
        $payment = $this->resolvePaymentFromCallback($request);
        if (! $payment) {
            return response()->view('404', [], 404);
        }

        $order = $payment->order;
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

        return $this->redirectToResult($order?->fresh() ?? $payment->fresh()?->order);
    }

    public function returnFromGateway(StorePayment $storePayment, Request $request, GatewayManager $gateways)
    {
        $payment = $storePayment;
        $order = $payment->order;

        if ($payment->status === StorePayment::STATUS_PENDING) {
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
            ? $this->redirectToResult($order->fresh())
            : redirect()->route('shop.index');
    }

    private function resolvePaymentFromCallback(Request $request): ?StorePayment
    {
        $reference = (string) ($request->input('Order_Id')
            ?? $request->input('reference')
            ?? $request->input('transaction_reference')
            ?? '');
        $authority = (string) ($request->input('Authority') ?? $request->input('authority') ?? '');

        $payment = null;
        if ($reference !== '') {
            $payment = StorePayment::query()->where('transaction_reference', $reference)->first();
        }
        if (! $payment && $authority !== '') {
            $payment = StorePayment::query()->where('gateway_transaction_id', $authority)->first();
        }

        return $payment;
    }

    private function redirectToResult(?StoreOrder $order)
    {
        if ($order && $order->tracking_code) {
            return redirect()->route('shop.payment.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]);
        }

        return redirect()->route('shop.index');
    }
}
