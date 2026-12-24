<?php

namespace Packages\Nfc\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SoftwareDocuments\SoftwareDocumentPdfService;
use Packages\Nfc\Models\NfcPayment;
use Packages\Nfc\Services\NfcAmountWords;
use Packages\Nfc\Services\NfcSettings;
use Packages\Settings\Helpers\SettingsHelper;

class NfcReceiptController extends Controller
{
    public function show(string $token)
    {
        $payment = $this->paid($token);

        return view('nfc::public.receipt', $this->payload($payment));
    }

    public function pdf(string $token, SoftwareDocumentPdfService $pdf)
    {
        $payment = $this->paid($token);
        $html = view('nfc::public.receipt-pdf', $this->payload($payment))->render();

        return $pdf->htmlToPdf($html, 'nfc-receipt-'.$payment->receipt_code.'.pdf');
    }

    private function paid(string $token): NfcPayment
    {
        $payment = NfcPayment::query()->where('receipt_token', $token)->firstOrFail();
        abort_unless($payment->status === NfcPayment::STATUS_SUCCESS, 404);

        return $payment;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(NfcPayment $payment): array
    {
        return [
            'payment' => $payment,
            'amountWords' => NfcAmountWords::toman((int) $payment->amount),
            'company' => NfcSettings::companyName(),
            'logoUrl' => SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png'),
            'receiptTitle' => (string) NfcSettings::get('receipt_title', 'رسید پرداخت'),
            'receiptFooter' => (string) NfcSettings::get('receipt_footer', ''),
        ];
    }
}
