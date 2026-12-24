<?php

namespace Packages\Nfc\Services;

use App\Helpers\FormatHelper;
use App\Jobs\SendSmsPatternJob;
use Illuminate\Support\Facades\Log;
use Packages\Nfc\Jobs\SendNfcPaymentSms;
use Packages\Nfc\Models\NfcNotification;
use Packages\Nfc\Models\NfcPayment;

class NfcNotificationService
{
    public function queueForPayment(NfcPayment $payment): void
    {
        if ($payment->status !== NfcPayment::STATUS_SUCCESS) {
            return;
        }

        $card = $payment->card;
        if (! $card) {
            return;
        }

        $sms = array_merge(app(NfcCardService::class)->defaultSmsSettings(), $card->sms_settings ?? []);

        if (($sms['payer_enabled'] ?? false) && $payment->payer_mobile !== '') {
            $this->queueRecipient($payment, 'payer', $payment->payer_mobile, 'nfc.payment_success_payer');
        } else {
            $payment->update(['payer_sms_status' => NfcNotification::STATUS_SKIPPED]);
        }

        $ownerMobile = $card->owner_mobile ?: $card->mobile;
        if (($sms['owner_enabled'] ?? false) && filled($ownerMobile)) {
            $this->queueRecipient($payment, 'owner', (string) $ownerMobile, 'nfc.payment_success_owner');
        } else {
            $payment->update(['owner_sms_status' => NfcNotification::STATUS_SKIPPED]);
        }

        $adminMobile = (string) ($sms['admin_mobile'] ?: NfcSettings::get('admin_mobile', ''));
        if (($sms['admin_enabled'] ?? false) && $adminMobile !== '') {
            $this->queueRecipient($payment, 'admin', $adminMobile, 'nfc.payment_success_admin');
        } else {
            $payment->update(['admin_sms_status' => NfcNotification::STATUS_SKIPPED]);
        }
    }

    public function resend(NfcPayment $payment, string $recipientType): void
    {
        $notification = $payment->notifications()->where('recipient_type', $recipientType)->first();
        if (! $notification) {
            $this->queueForPayment($payment->fresh(['card']));
            $notification = $payment->notifications()->where('recipient_type', $recipientType)->first();
        }

        if (! $notification) {
            return;
        }

        $notification->update([
            'status' => NfcNotification::STATUS_QUEUED,
            'last_error' => null,
        ]);

        SendNfcPaymentSms::dispatch($notification->id, true);
    }

    /**
     * @return array<string, string>
     */
    public function variables(NfcPayment $payment): array
    {
        return [
            'customer_name' => $payment->payer_name,
            'customer_mobile' => $payment->payer_mobile,
            'card_name' => $payment->card_name,
            'card_owner' => $payment->owner_name,
            'amount' => FormatHelper::faNumber($payment->amount),
            'tracking_code' => (string) ($payment->tracking_code ?: $payment->ref_id),
            'ref_id' => (string) $payment->ref_id,
            'payment_date' => fa_datetime($payment->paid_at),
            'receipt_url' => route('nfc.receipt', ['token' => $payment->receipt_token]),
            'company_name' => NfcSettings::companyName(),
            'NAME' => $payment->payer_name,
            'AMOUNT' => (string) $payment->amount,
            'TRACKING_CODE' => (string) ($payment->tracking_code ?: $payment->ref_id),
            'URL' => 'nfc/receipt/'.$payment->receipt_token,
        ];
    }

    private function queueRecipient(NfcPayment $payment, string $type, string $mobile, string $eventKey): void
    {
        $notification = NfcNotification::query()->firstOrCreate(
            [
                'nfc_payment_id' => $payment->id,
                'recipient_type' => $type,
            ],
            [
                'mobile' => $mobile,
                'event_key' => $eventKey,
                'status' => NfcNotification::STATUS_PENDING,
            ]
        );

        if ($notification->status === NfcNotification::STATUS_SENT) {
            return;
        }

        $notification->update([
            'mobile' => $mobile,
            'event_key' => $eventKey,
            'status' => NfcNotification::STATUS_QUEUED,
        ]);

        $payment->update([$type.'_sms_status' => NfcNotification::STATUS_QUEUED]);

        try {
            SendNfcPaymentSms::dispatch($notification->id);
        } catch (\Throwable $e) {
            Log::warning('nfc sms queue failed', ['error' => $e->getMessage()]);
            SendSmsPatternJob::dispatch($eventKey, $mobile, $this->variables($payment), [
                'dedupe_key' => 'nfc-'.$payment->id.'-'.$type,
                'dedupe_seconds' => 120,
            ]);
        }
    }
}
