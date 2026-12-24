<?php

namespace Packages\Nfc\Http\Livewire\Admin;

use Livewire\Component;
use Packages\Nfc\Models\NfcCardTemplate;
use Packages\Nfc\Services\NfcSettings;

class ModuleSettings extends Component
{
    public bool $module_enabled = true;
    public string $company_name = '';
    public string $default_template = 'modern-green';
    public string $default_color = '#076E57';
    public string $payment_min = '10000';
    public string $payment_max = '500000000';
    public string $admin_mobile = '';
    public string $receipt_title = '';
    public string $receipt_footer = '';
    public bool $show_contact = true;
    public bool $stats_enabled = true;

    public function mount(): void
    {
        $defaults = NfcSettings::defaults();
        $this->module_enabled = NfcSettings::enabled();
        $this->company_name = (string) NfcSettings::get('company_name', $defaults['company_name']);
        $this->default_template = (string) NfcSettings::get('default_template', 'modern-green');
        $this->default_color = (string) NfcSettings::get('default_color', '#076E57');
        $this->payment_min = (string) NfcSettings::get('payment_min', '10000');
        $this->payment_max = (string) NfcSettings::get('payment_max', '500000000');
        $this->admin_mobile = (string) NfcSettings::get('admin_mobile', '');
        $this->receipt_title = (string) NfcSettings::get('receipt_title', $defaults['receipt_title']);
        $this->receipt_footer = (string) NfcSettings::get('receipt_footer', $defaults['receipt_footer']);
        $this->show_contact = (bool) NfcSettings::get('show_contact', true);
        $this->stats_enabled = (bool) NfcSettings::get('stats_enabled', true);
    }

    public function save(): void
    {
        NfcSettings::set('module_enabled', $this->module_enabled, 'boolean');
        NfcSettings::set('company_name', $this->company_name);
        NfcSettings::set('default_template', $this->default_template);
        NfcSettings::set('default_color', $this->default_color);
        NfcSettings::set('payment_min', $this->payment_min);
        NfcSettings::set('payment_max', $this->payment_max);
        NfcSettings::set('admin_mobile', $this->admin_mobile);
        NfcSettings::set('receipt_title', $this->receipt_title);
        NfcSettings::set('receipt_footer', $this->receipt_footer);
        NfcSettings::set('show_contact', $this->show_contact, 'boolean');
        NfcSettings::set('stats_enabled', $this->stats_enabled, 'boolean');
        session()->flash('success', 'تنظیمات ماژول ذخیره شد.');
    }

    public function render()
    {
        return view('livewire.admin.nfc.module-settings', [
            'templates' => NfcCardTemplate::query()->orderBy('sort_order')->get(['slug', 'name']),
        ])->layout('admin.layouts.master');
    }
}
