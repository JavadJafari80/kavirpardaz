<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Services\NfcSettings;

class NotificationSettings extends Component
{
    public string $admin_mobile = '';
    public string $sms_payer_text = '';
    public string $sms_owner_text = '';
    public string $sms_admin_text = '';

    public function mount(): void
    {
        $defaults = NfcSettings::defaults();
        $this->admin_mobile = (string) NfcSettings::get('admin_mobile', '');
        $this->sms_payer_text = (string) NfcSettings::get('sms_payer_text', $defaults['sms_payer_text']);
        $this->sms_owner_text = (string) NfcSettings::get('sms_owner_text', $defaults['sms_owner_text']);
        $this->sms_admin_text = (string) NfcSettings::get('sms_admin_text', $defaults['sms_admin_text']);
    }

    public function save(): void
    {
        NfcSettings::set('admin_mobile', $this->admin_mobile);
        NfcSettings::set('sms_payer_text', $this->sms_payer_text);
        NfcSettings::set('sms_owner_text', $this->sms_owner_text);
        NfcSettings::set('sms_admin_text', $this->sms_admin_text);
        session()->flash('success', 'تنظیمات اعلان ذخیره شد.');
    }

    public function render()
    {
        return view('livewire.admin.nfc.notification-settings')->layout('admin.layouts.master');
    }
}
