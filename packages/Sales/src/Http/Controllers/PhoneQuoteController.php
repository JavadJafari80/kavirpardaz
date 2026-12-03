<?php

namespace Packages\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use App\Services\SoftwareDocuments\InstantProformaService;
use Illuminate\Http\Request;

class PhoneQuoteController extends Controller
{
    public function show(string $token, PhoneQuoteService $service)
    {
        $quote = $service->findByPlainToken($token);
        abort_if(! $quote, 404);
        abort_unless(
            $quote->isLinkActive() || $quote->status === $quote::STATUS_CONVERTED,
            404
        );

        if ($quote->isLinkActive()) {
            $service->markViewed($quote);
            $quote = $quote->fresh(['items']);
        }

        return view('public.phone-quote', [
            'quote' => $quote,
            'token' => $token,
            'payable' => $quote->isPayable(),
            'metaTitle' => 'پیش‌فاکتور '.$quote->quote_number,
            'metaDescription' => 'مشاهده و پرداخت پیش‌فاکتور نرم‌افزار',
        ]);
    }

    public function pdf(string $token, PhoneQuoteService $service, InstantProformaService $proforma)
    {
        $quote = $service->findByPlainToken($token);
        abort_if(! $quote, 404);
        abort_unless(
            $quote->isLinkActive() || $quote->status === $quote::STATUS_CONVERTED,
            404
        );

        return $proforma->downloadPdf($quote);
    }

    public function pay(string $token, PhoneQuoteService $service, Request $request)
    {
        $quote = $service->findByPlainToken($token);
        abort_if(! $quote || ! $quote->isPayable(), 404);

        try {
            $order = $service->startPayment($quote);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()
                ->route('phone-quote.show', ['token' => $token])
                ->withErrors($e->errors());
        }

        return app(PaymentController::class)->initiate(
            $request,
            $order->order_number,
            $order->tracking_code
        );
    }
}
