<?php

namespace Packages\Account\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Sales\Models\Quote;
use App\Services\Account\AccountService;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use Illuminate\Http\Request;

/**
 * دانلود پیش‌فاکتور کاربر — با کنترل مالکیت و Streaming مستقیم PDF
 */
class AccountInvoiceController extends Controller
{
    public function __invoke(Quote $quote, Request $request, AccountService $account, SoftwareDocumentRenderer $renderer)
    {
        abort_unless($account->findQuoteFor($request->user(), $quote), 404);

        $quote->load(['items.product', 'customer', 'creator', 'authorizer']);

        $inline = $request->boolean('inline') || $request->boolean('print');

        return $renderer->downloadPdf($quote, $inline);
    }
}
