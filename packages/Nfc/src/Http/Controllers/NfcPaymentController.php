<?php

namespace Packages\Nfc\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Payment\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcPayment;
use Packages\Nfc\Services\NfcNotificationService;
use Packages\Nfc\Services\NfcPaymentService;
use Packages\Nfc\Services\NfcSettings;

class NfcPaymentController extends Controller
{
    public function __construct(
        private NfcPaymentService $payments,
        private GatewayManager $gateways,
        private NfcNotificationService $notifications,
    ) {}

    public function initiate(string $slug, Request $request)
    {
        abort_unless(NfcSettings::enabled(), 404);
        $card = NfcCard::query()->where('slug', $slug)->firstOrFail();

        $payment = $this->payments->start($card, $request->only([
            'payer_name', 'payer_mobile', 'amount', 'description',
        ]));

        try {
            $handoff = $this->gateways->forPayment($payment)->createPaymentRequest(
                $payment,
                route('nfc.payment.return', ['nfcPayment' => $payment->gatewayReturnKey()])
            );
        } catch (\Throwable $e) {
            Log::error('nfc gateway payment request failed', [
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            $payment->update([
                'status' => NfcPayment::STATUS_GATEWAY_ERROR,
                'failure_reason' => 'خطا در ارتباط با درگاه پرداخت.',
            ]);

            return back()->withErrors(['payment' => 'خطا در ارتباط با درگاه پرداخت.']);
        }

        if (($handoff['method'] ?? 'GET') === 'POST' && ($handoff['fields'] ?? []) !== []) {
            return view('public.gateway-redirect', [
                'redirectUrl' => $handoff['redirect_url'],
                'fields' => $handoff['fields'],
            ]);
        }

        return redirect()->away($handoff['redirect_url']);
    }

    public function callback(Request $request)
    {
        $reference = (string) ($request->input('reference') ?? $request->input('Authority') ?? '');
        $payment = NfcPayment::query()
            ->where('transaction_reference', $reference)
            ->orWhere('gateway_transaction_id', $reference)
            ->first();

        if (! $payment) {
            return response()->view('404', [], 404);
        }

        return $this->returnFromGateway($payment, $request);
    }

    public function returnFromGateway(NfcPayment $nfcPayment, Request $request)
    {
        $payment = $nfcPayment;

        if (in_array($payment->status, [NfcPayment::STATUS_PENDING, NfcPayment::STATUS_GATEWAY_ERROR, NfcPayment::STATUS_AWAITING], true)) {
            try {
                $result = $this->gateways->forPayment($payment)->verifyPayment($payment, $request->all() ?: $request->query->all());
                $payment = $this->payments->markOutcome($payment, $result);
            } catch (\Throwable $e) {
                Log::error('nfc payment verify exception', [
                    'payment' => $payment->transaction_reference,
                    'error' => $e->getMessage(),
                ]);
                $payment->update([
                    'status' => NfcPayment::STATUS_GATEWAY_ERROR,
                    'failure_reason' => 'خطا در ارتباط با درگاه پرداخت.',
                ]);
                $payment = $payment->fresh();
            }
        }

        if ($payment->status === NfcPayment::STATUS_SUCCESS) {
            $this->notifications->queueForPayment($payment);

            return redirect()->route('nfc.receipt', ['token' => $payment->receipt_token]);
        }

        return redirect()->route('nfc.card', ['slug' => $payment->card?->slug])
            ->withErrors(['payment' => $payment->failure_reason ?: 'پرداخت تأیید نشد.']);
    }
}
