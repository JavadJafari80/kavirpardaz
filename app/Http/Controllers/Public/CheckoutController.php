<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use Illuminate\Http\Request;

/**
 * The shared checkout pages for every calculator: the proforma review, the
 * payment page, the payment result and the printable proforma/receipt. Guest
 * pages are addressed with the order number plus the unguessable tracking
 * code; the displayed state always comes from the database, never from
 * gateway URL parameters.
 */
class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    public function index(Request $request)
    {
        $metaTitle = 'تسویه سفارش';
        $metaDescription = 'بررسی نهایی انتخاب‌ها و ثبت سفارش با پرداخت آنلاین.';

        return view('public.checkout', [
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonicalUrl' => route('checkout'),
        ]);
    }

    public function payment(string $orderNumber, string $trackingCode)
    {
        $order = Order::findByTracking($orderNumber, $trackingCode);

        abort_if(! $order, 404);

        if ($order->isFullyPaid()) {
            return redirect()->route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ]);
        }

        $order->load(['items', 'payments', 'customer']);

        $walletBalance = null;
        $walletEligible = false;
        if (auth()->check() && $order->source !== \App\Models\Order::SOURCE_WALLET_TOPUP) {
            $checkout = app(\App\Services\Wallet\WalletCheckoutService::class);
            $walletEligible = $checkout->isEligibleOrder($order)
                && $checkout->userOwnsOrder(auth()->user(), $order);
            if ($walletEligible) {
                $walletBalance = app(\App\Services\Wallet\WalletService::class)
                    ->availableBalance(auth()->user());
            }
        }

        return view('public.payment', [
            'metaTitle' => 'پرداخت سفارش '.$order->order_number,
            'metaDescription' => 'پرداخت آنلاین سفارش '.$order->order_number,
            'canonicalUrl' => route('checkout.payment', ['orderNumber' => $orderNumber, 'trackingCode' => $trackingCode]),
            'order' => $order,
            'walletEligible' => $walletEligible,
            'walletBalance' => $walletBalance,
        ]);
    }

    public function result(string $orderNumber, string $trackingCode)
    {
        $order = Order::findByTracking($orderNumber, $trackingCode);

        abort_if(! $order, 404);

        $order->load(['items', 'payments']);

        // The most relevant attempt: the last one, whichever way it went.
        $lastPayment = $order->payments->first();

        return view('public.result', [
            'metaTitle' => 'نتیجه پرداخت سفارش '.$order->order_number,
            'metaDescription' => 'نتیجه پرداخت سفارش '.$order->order_number,
            'canonicalUrl' => route('checkout.result', ['orderNumber' => $orderNumber, 'trackingCode' => $trackingCode]),
            'order' => $order,
            'lastPayment' => $lastPayment,
        ]);
    }

    public function receipt(string $orderNumber, string $trackingCode, Request $request, SoftwareDocumentRenderer $renderer)
    {
        $order = Order::findByTracking($orderNumber, $trackingCode);

        abort_if(! $order, 404);

        $order->load(['items', 'payments', 'customer']);

        // سخت‌افزار خارج از محدوده قالب نرم‌افزار — همان رسید قبلی
        if ($order->isHardwareOrder()) {
            $successfulPayment = $order->payments->firstWhere('status', 'success');

            return view('public.receipt', [
                'order' => $order,
                'payment' => $successfulPayment,
                'isPaid' => $order->isFullyPaid(),
            ]);
        }

        if ($request->boolean('html')) {
            return response($renderer->renderHtml($order), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        return $renderer->downloadPdf($order, inline: ! $request->boolean('download'));
    }

    public function myOrders(Request $request)
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items', 'payments', 'customer'])
            ->orderByDesc('id')
            ->paginate(10);

        return view('public.account.orders', [
            'metaTitle' => 'سفارش‌های من',
            'metaDescription' => 'فهرست سفارش‌ها و وضعیت پرداخت',
            'canonicalUrl' => route('account.orders'),
            'orders' => $orders,
        ]);
    }
}
