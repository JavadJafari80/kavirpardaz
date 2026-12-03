<?php

namespace Packages\Sales\Http\Livewire\Admin;

use Packages\Sales\Models\Quote;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteAccessService;
use Packages\Sales\Services\PhoneQuotes\PhoneQuoteService;
use App\Services\SoftwareDocuments\InstantProformaService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('admin.layouts.master')]
class PhoneQuoteShow extends Component
{
    public Quote $quote;

    public int $extendDays = 7;

    public ?string $publicUrl = null;

    public function mount(Quote $quote): void
    {
        abort_unless(PhoneQuoteAccessService::canManage(Auth::user()) || PhoneQuoteAccessService::canCreate(Auth::user()), 403);
        abort_unless($quote->isPhoneSupport(), 404);

        $this->quote = $quote->load(['items', 'creator', 'events.user', 'convertedOrder', 'customer']);
        $this->publicUrl = session('phone_quote_url');
    }

    public function sendSms(PhoneQuoteService $service): void
    {
        $result = $service->queueSms($this->quote->fresh(), Auth::user());
        $this->publicUrl = $result['url'];
        session()->flash('success', 'پیامک در صف ارسال قرار گرفت. لینک جدید: '.$result['url']);
        $this->quote = $this->quote->fresh(['items', 'creator', 'events.user', 'convertedOrder', 'customer']);
    }

    public function rotateLink(PhoneQuoteService $service): void
    {
        $result = $service->rotatePublicLink($this->quote->fresh(), Auth::user());
        $this->publicUrl = $result['url'];
        session()->flash('success', 'لینک جدید صادر شد.');
        $this->quote = $this->quote->fresh(['items', 'creator', 'events.user', 'convertedOrder', 'customer']);
    }

    public function revoke(PhoneQuoteService $service): void
    {
        $service->revoke($this->quote->fresh(), Auth::user());
        session()->flash('success', 'پیش‌فاکتور باطل شد.');
        $this->quote = $this->quote->fresh(['items', 'creator', 'events.user', 'convertedOrder', 'customer']);
    }

    public function extend(PhoneQuoteService $service): void
    {
        $service->extendValidity($this->quote->fresh(), $this->extendDays, Auth::user());
        session()->flash('success', 'اعتبار تمدید شد.');
        $this->quote = $this->quote->fresh(['items', 'creator', 'events.user', 'convertedOrder', 'customer']);
    }

    public function downloadPdf(InstantProformaService $service)
    {
        return $service->downloadPdf($this->quote->fresh());
    }

    public function render()
    {
        return view('livewire.admin.phone-quotes.phone-quote-show');
    }
}
