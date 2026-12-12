<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use App\Livewire\Concerns\WithProvinceCitySelect;
use Livewire\Attributes\Title;

#[Title('پروفایل | پنل بازاریاب')]
class ProfilePage extends MarketerPage
{
    use WithProvinceCitySelect;

    public string $national_id = '';

    public string $father_name = '';

    public string $city = '';

    public string $address = '';

    public string $marketing_experience = '';

    public string $iban = '';

    public string $bank_account_holder = '';

    public string $bank_name = '';

    public bool $iban_ownership_confirmed = false;

    public function mount(): void
    {
        $user = auth()->user();
        $profile = $user->marketerProfile;
        if (! $profile) {
            abort(403);
        }

        $this->national_id = (string) ($profile->national_id ?? $user->national_id ?? '');
        $this->father_name = (string) ($profile->father_name ?? '');
        $this->city = (string) ($profile->city ?? $user->city ?? '');
        $this->address = (string) ($profile->address ?? $user->address ?? '');
        $this->marketing_experience = (string) ($profile->marketing_experience ?? '');
        $this->iban = (string) ($profile->iban ?? '');
        $this->bank_account_holder = (string) ($profile->bank_account_holder ?? '');
        $this->bank_name = (string) ($profile->bank_name ?? '');
        $this->iban_ownership_confirmed = (bool) $profile->iban_ownership_confirmed;
        $this->hydrateProvinceCitySelect($this->city);
    }

    public function save(): void
    {
        $this->validate(
            $this->provinceCityValidationRules(),
            $this->provinceCityValidationMessages()
        );
        $this->syncProvinceCityNames();

        app(\Packages\Marketing\Services\MarketerContractService::class)->updateContractProfile(
            auth()->user()->marketerProfile,
            [
                'name' => auth()->user()->name,
                'last_name' => auth()->user()->last_name,
                'father_name' => $this->father_name,
                'national_id' => $this->national_id,
                'address' => $this->address,
                'city' => $this->city,
                'iban' => $this->iban,
                'bank_account_holder' => $this->bank_account_holder,
                'iban_ownership_confirmed' => $this->iban_ownership_confirmed,
                'marketing_experience' => $this->marketing_experience,
                'actor' => auth()->user(),
            ]
        );

        $profile = auth()->user()->marketerProfile;
        $profile?->update([
            'marketing_experience' => $this->marketing_experience ?: null,
            'bank_name' => $this->bank_name ?: null,
        ]);

        session()->flash('success', 'پروفایل ذخیره شد.');
    }

    public function render()
    {
        $profile = auth()->user()->marketerProfile;

        return view('livewire.marketer.profile-page', array_merge([
            'profile' => $profile,
            'user' => auth()->user(),
        ], $this->provinceCitySelectData()));
    }
}