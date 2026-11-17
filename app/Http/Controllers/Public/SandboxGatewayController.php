<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\Gateways\SandboxGateway;

/**
 * The mock bank page of the sandbox gateway (test environment only). It
 * simulates the bank UI: the user chooses to pay, fail or cancel, and the
 * page POSTs a signed payload to the same /payment/callback route a real
 * bank would call.
 */
class SandboxGatewayController extends Controller
{
    public function __invoke(string $reference, SandboxGateway $gateway)
    {
        $payment = Payment::query()->where('transaction_reference', $reference)->firstOrFail();

        abort_unless(config('payment.default_gateway') === 'sandbox', 404);

        $payment->load('order');

        return view('public.sandbox-gateway', [
            'payment' => $payment,
            'order' => $payment->order,
            'successSignature' => $gateway->sign($payment->transaction_reference, 'success'),
            'failedSignature' => $gateway->sign($payment->transaction_reference, 'failed'),
            'cancelledSignature' => $gateway->sign($payment->transaction_reference, 'cancelled'),
        ]);
    }
}
