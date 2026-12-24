<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Packages\Nfc\Models\NfcPayment;
use Packages\Store\Models\StorePayment;
use App\Services\Payment\Gateways\SandboxGateway;

/**
 * The mock bank page of the sandbox gateway (test environment only).
 * Resolves either shared Payment or independent StorePayment by reference.
 */
class SandboxGatewayController extends Controller
{
    public function __invoke(string $reference, SandboxGateway $gateway)
    {
        abort_unless(config('payment.default_gateway') === 'sandbox', 404);

        $nfcPayment = class_exists(NfcPayment::class)
            ? NfcPayment::query()->where('transaction_reference', $reference)->first()
            : null;
        if ($nfcPayment) {
            return view('public.sandbox-gateway', [
                'payment' => $nfcPayment,
                'order' => null,
                'orderNumber' => $nfcPayment->transaction_reference,
                'buyerName' => $nfcPayment->payer_name,
                'currencyLabel' => 'تومان',
                'callbackRoute' => route('nfc.payment.callback'),
                'successSignature' => $gateway->sign($nfcPayment->transaction_reference, 'success'),
                'failedSignature' => $gateway->sign($nfcPayment->transaction_reference, 'failed'),
                'cancelledSignature' => $gateway->sign($nfcPayment->transaction_reference, 'cancelled'),
            ]);
        }

        $storePayment = StorePayment::query()->where('transaction_reference', $reference)->first();
        if ($storePayment) {
            $storePayment->load('order');

            return view('public.sandbox-gateway', [
                'payment' => $storePayment,
                'order' => $storePayment->order,
                'callbackRoute' => route('store.payment.callback'),
                'successSignature' => $gateway->sign($storePayment->transaction_reference, 'success'),
                'failedSignature' => $gateway->sign($storePayment->transaction_reference, 'failed'),
                'cancelledSignature' => $gateway->sign($storePayment->transaction_reference, 'cancelled'),
            ]);
        }

        $payment = Payment::query()->where('transaction_reference', $reference)->firstOrFail();
        $payment->load('order');

        return view('public.sandbox-gateway', [
            'payment' => $payment,
            'order' => $payment->order,
            'callbackRoute' => route('payment.callback'),
            'successSignature' => $gateway->sign($payment->transaction_reference, 'success'),
            'failedSignature' => $gateway->sign($payment->transaction_reference, 'failed'),
            'cancelledSignature' => $gateway->sign($payment->transaction_reference, 'cancelled'),
        ]);
    }
}
