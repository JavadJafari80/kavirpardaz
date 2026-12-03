<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Sales\Services\PhoneQuotes\PhoneQuoteAccessService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * این مسیر فقط برای تخصیص مجوز «تخفیف دستی» در سیستم نقش‌هاست.
 */
#[Layout('admin.layouts.master')]
class PhoneQuoteDiscountGate extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function render()
    {
        return view('livewire.admin.phone-quotes.phone-quote-discount-gate', [
            'hasDiscountPermission' => PhoneQuoteAccessService::canApplyDiscount(Auth::user()),
        ]);
    }
}
