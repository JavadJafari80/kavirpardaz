<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuotePdfController extends Controller
{
    public function __invoke(Quote $quote, Request $request)
    {
        $quote->load(['items.product', 'customer', 'creator', 'authorizer']);

        $html = view('pdf.quote', [
            'quote' => $quote,
            'companyName' => $this->companyName(),
            'companyPhone' => $this->companyPhone(),
            'companyAddress' => $this->companyAddress(),
            'companyWebsite' => $this->companyWebsite(),
            'taxId' => $this->taxId(),
        ])->render();

        $filename = 'quote-'.($quote->quote_number ?? $quote->id).'.html';
        $path = 'pdfs/'.$filename;
        Storage::disk('public')->put($path, $html);

        return response()->json([
            'path' => $path,
            'url' => Storage::url($path),
            'download_url' => route('admin.crm.quotes.pdf', $quote).'?download=1',
        ]);
    }

    private function companyName(): string
    {
        return \App\Helpers\SettingsHelper::get('company_name', 'کویر پرداز ارگ');
    }

    private function companyPhone(): string
    {
        return \App\Helpers\SettingsHelper::get('contact_phone', '۰۲۱-۸۸۸۸۱۲۳۴');
    }

    private function companyAddress(): string
    {
        return \App\Helpers\SettingsHelper::get('address', 'تهران');
    }

    private function companyWebsite(): string
    {
        return \App\Helpers\SettingsHelper::get('website', 'https://kavirpardazarg.ir');
    }

    private function taxId(): string
    {
        return \App\Helpers\SettingsHelper::get('tax_id', '');
    }
}
