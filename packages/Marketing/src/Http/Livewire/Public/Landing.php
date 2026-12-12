<?php

namespace Packages\Marketing\Http\Livewire\Public;

use App\Livewire\Concerns\WithProvinceCitySelect;
use Packages\Catalog\Services\SoftwareHubService;
use Packages\Marketing\Services\MarketerRegistrationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('همکاری در فروش | کویر پرداز ارگ')]
class Landing extends Component
{
    use WithProvinceCitySelect;

    #[Url]
    public bool $apply = false;

    public string $name = '';

    public string $last_name = '';

    public string $national_id = '';

    public string $city = '';

    public string $address = '';

    public string $marketing_experience = '';

    public bool $terms_accepted = false;

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if ($user->marketerProfile?->isApproved()) {
            $this->redirect(route('marketer.dashboard'), navigate: false);

            return;
        }

        if ($user->marketerProfile) {
            $this->redirect(route('affiliate.pending'), navigate: false);

            return;
        }

        $this->name = (string) ($user->name ?? '');
        $this->last_name = (string) ($user->last_name ?? '');
        $this->national_id = (string) ($user->national_id ?? '');
        $this->city = (string) ($user->city ?? '');
        $this->address = (string) ($user->address ?? '');
        $this->hydrateProvinceCitySelect($this->city);

        if (request()->boolean('apply')) {
            $this->apply = true;
        }
    }

    public function submitApplication(MarketerRegistrationService $registration)
    {
        $user = auth()->user();
        abort_unless($user, 403);

        if ($user->marketerProfile?->isApproved()) {
            return redirect()->route('marketer.dashboard');
        }
        if ($user->marketerProfile) {
            return redirect()->route('affiliate.pending');
        }

        $this->validate(array_merge([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'national_id' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'marketing_experience' => ['nullable', 'string', 'max:2000'],
            'terms_accepted' => ['accepted'],
        ], $this->provinceCityValidationRules()), array_merge([
            'name.required' => 'نام را وارد کنید.',
            'terms_accepted.accepted' => 'پذیرش قوانین همکاری الزامی است.',
        ], $this->provinceCityValidationMessages()));

        $this->syncProvinceCityNames();

        $registration->applyAuthenticated($user, [
            'name' => $this->name,
            'last_name' => $this->last_name,
            'national_id' => $this->national_id ?: null,
            'city' => $this->city ?: null,
            'address' => $this->address ?: null,
            'marketing_experience' => $this->marketing_experience ?: null,
            'terms_accepted' => $this->terms_accepted,
        ]);

        session()->flash('success', 'درخواست همکاری ثبت شد و پس از بررسی فعال می‌شود.');

        return redirect()->route('affiliate.pending');
    }

    public function render(SoftwareHubService $hub)
    {
        $user = auth()->user();

        return view('livewire.public.affiliate.landing', array_merge([
            'products' => $hub->hubProducts()->take(8),
            'authUser' => $user,
            'canApply' => $user && ! $user->marketerProfile,
            'metaTitle' => 'همکاری در فروش | کویر پرداز ارگ',
            'metaDescription' => 'به برنامه همکاری در فروش کویر پرداز ارگ بپیوندید؛ معرفی نرم‌افزار، ثبت مشتری، پورسانت و تسویه شفاف.',
            'canonicalUrl' => route('affiliate'),
        ], $this->provinceCitySelectData()));
    }
}
