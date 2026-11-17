<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\Account\AccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * دانلود پیش‌فاکتور کاربر — با کنترل مالکیت و Streaming مستقیم
 * (فایل روی مسیر عمومی ذخیره نمی‌شود؛ فقط برای مالک پیش‌فاکتور قابل دریافت است)
 */
class AccountInvoiceController extends Controller
{
    public function __invoke(Quote $quote, Request $request, AccountService $account)
    {
        abort_unless($account->findQuoteFor($request->user(), $quote), 404);

        $quote->load(['items.product', 'customer', 'creator', 'authorizer']);

        $html = view('pdf.quote', [
            'quote' => $quote,
            'companyName' => \App\Helpers\SettingsHelper::get('company_name', 'کویر پرداز ارگ'),
            'companyPhone' => \App\Helpers\SettingsHelper::get('contact_phone', ''),
            'companyAddress' => \App\Helpers\SettingsHelper::get('address', ''),
            'companyWebsite' => $request->getSchemeAndHttpHost(),
            'taxId' => \App\Helpers\SettingsHelper::get('tax_id', ''),
        ])->render();

        $filename = 'quote-'.$quote->quote_number.'.html';

        Storage::disk('public')->delete('pdfs/'.$filename);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
