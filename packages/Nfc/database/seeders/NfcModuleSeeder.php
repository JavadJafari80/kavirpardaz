<?php

namespace Packages\Nfc\Database\Seeders;

use Illuminate\Database\Seeder;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardTemplate;
use Packages\Nfc\Services\NfcCardService;
use Packages\Nfc\Services\NfcSettings;
use Packages\Nfc\Services\NfcTemplateCatalog;

class NfcModuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (NfcSettings::defaults() as $key => $value) {
            if (NfcSettings::get($key, null) === null || NfcSettings::get($key, null) === '') {
                NfcSettings::set($key, $value, is_bool($value) ? 'boolean' : 'string');
            }
        }

        foreach (NfcTemplateCatalog::all() as $index => $template) {
            NfcCardTemplate::query()->updateOrCreate(
                ['slug' => $template['slug']],
                [
                    'name' => $template['name'],
                    'name_en' => $template['name_en'],
                    'design' => $template['design'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $service = app(NfcCardService::class);
        $existing = NfcCard::query()->where('slug', 'alireza-ahrari')->first();
        if ($existing) {
            if ($existing->actions()->count() === 0) {
                $this->applyInitialActions($service, $existing);
            }

            return;
        }

        $template = NfcCardTemplate::query()->where('slug', 'modern-green')->first();

        $card = $service->save(null, [
            'admin_title' => 'علیرضا احراری',
            'slug' => 'alireza-ahrari',
            'first_name' => 'علیرضا',
            'last_name' => 'احراری',
            'display_name' => 'علیرضا احراری',
            'job_title' => 'بنیانگذار شرکت کویر پرداز ارگ',
            'company_name' => 'کویر پرداز ارگ',
            'short_bio' => '',
            'mobile' => '09155612742',
            'phone' => '',
            'extension' => '',
            'email' => '',
            'address' => 'بیرجند، نبش طالقانی، طبقه چهارم، بانک پاسارگاد',
            'website' => '',
            'whatsapp' => '',
            'telegram' => '',
            'instagram' => '',
            'bale' => '',
            'eitaa' => '',
            'location_url' => '',
            'latitude' => '',
            'longitude' => '',
            'extra_info' => '',
            'user_id' => '',
            'owner_mobile' => '09155612742',
            'is_active' => true,
            'expires_at' => '',
            'internal_notes' => '',
            'template_id' => $template?->id,
            'payment_enabled' => true,
            'payment_settings' => array_merge($service->defaultPaymentSettings(), [
                'amount_mode' => 'custom',
            ]),
            'sms_settings' => array_merge($service->defaultSmsSettings(), [
                'payer_enabled' => true,
                'owner_enabled' => true,
            ]),
        ], array_merge(NfcTemplateCatalog::designFor('modern-green'), [
            'template_slug' => 'modern-green',
        ]), []);

        $this->applyInitialActions($service, $card);
    }

    private function applyInitialActions(NfcCardService $service, NfcCard $card): void
    {
        $card->loadMissing('design');
        $actions = $service->defaultActions($card);
        foreach ($actions as &$action) {
            $action['is_enabled'] = in_array($action['action_key'], ['call', 'save_contact', 'share', 'payment', 'qr', 'directions'], true);
            if ($action['action_key'] === 'payment') {
                $action['label'] = 'پرداخت آنلاین';
            }
        }
        unset($action);

        $service->save($card, [
            'admin_title' => $card->admin_title,
            'slug' => $card->slug,
            'first_name' => $card->first_name,
            'last_name' => $card->last_name,
            'display_name' => $card->display_name,
            'job_title' => $card->job_title,
            'company_name' => $card->company_name,
            'short_bio' => (string) $card->short_bio,
            'mobile' => $card->mobile,
            'phone' => (string) $card->phone,
            'extension' => (string) $card->extension,
            'email' => (string) $card->email,
            'address' => $card->address,
            'website' => (string) $card->website,
            'whatsapp' => (string) $card->whatsapp,
            'telegram' => (string) $card->telegram,
            'instagram' => (string) $card->instagram,
            'bale' => (string) $card->bale,
            'eitaa' => (string) $card->eitaa,
            'location_url' => (string) $card->location_url,
            'latitude' => $card->latitude ?? '',
            'longitude' => $card->longitude ?? '',
            'extra_info' => (string) $card->extra_info,
            'user_id' => $card->user_id ?: '',
            'owner_mobile' => $card->owner_mobile,
            'is_active' => true,
            'expires_at' => '',
            'internal_notes' => (string) $card->internal_notes,
            'template_id' => $card->template_id,
            'payment_enabled' => true,
            'payment_settings' => $card->payment_settings ?: array_merge($service->defaultPaymentSettings(), ['amount_mode' => 'custom']),
            'sms_settings' => $card->sms_settings ?: array_merge($service->defaultSmsSettings(), [
                'payer_enabled' => true,
                'owner_enabled' => true,
            ]),
        ], $card->design?->toPreview() ?: array_merge(\Packages\Nfc\Services\NfcTemplateCatalog::designFor('modern-green'), [
            'template_slug' => 'modern-green',
        ]), $actions);
    }
}
