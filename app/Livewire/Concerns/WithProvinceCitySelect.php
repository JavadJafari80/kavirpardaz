<?php

namespace App\Livewire\Concerns;

use App\Models\City;
use App\Models\Province;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

trait WithProvinceCitySelect
{
    public $provinceId = null;

    public $cityId = null;

    public function updatedProvinceId($value): void
    {
        $this->provinceId = $value !== null && $value !== '' ? (int) $value : null;
        $this->cityId = null;

        if (property_exists($this, 'city')) {
            $this->city = '';
        }

        if (property_exists($this, 'province')) {
            $this->province = $this->provinceId
                ? (string) (Province::query()->whereKey($this->provinceId)->value('name') ?? '')
                : '';
        }
    }

    public function updatedCityId($value): void
    {
        $this->cityId = $value !== null && $value !== '' ? (int) $value : null;

        $city = $this->cityId
            ? City::query()->with('province')->find($this->cityId)
            : null;

        if ($city && $this->provinceId && (int) $city->province_id !== (int) $this->provinceId) {
            $this->cityId = null;
            $city = null;
        }

        if (property_exists($this, 'city')) {
            $this->city = $city?->name ?? '';
        }

        if (property_exists($this, 'province')) {
            $this->province = $city?->province?->name
                ?? ($this->provinceId
                    ? (string) (Province::query()->whereKey($this->provinceId)->value('name') ?? '')
                    : '');
        }

        if ($city) {
            $this->provinceId = (int) $city->province_id;
        }
    }

    /**
     * Hydrate select IDs from stored city/province names (legacy string columns).
     */
    protected function hydrateProvinceCitySelect(?string $cityName = null, ?string $provinceName = null): void
    {
        $cityName = trim((string) $cityName);
        $provinceName = trim((string) $provinceName);

        if ($cityName !== '') {
            $city = City::query()->with('province')->where('name', $cityName)->first();
            if ($city) {
                $this->cityId = $city->id;
                $this->provinceId = $city->province_id;

                return;
            }
        }

        if ($provinceName !== '') {
            $province = Province::query()->where('name', $provinceName)->first();
            if ($province) {
                $this->provinceId = $province->id;
            }
        }
    }

    /**
     * Ensure string fields match the selected IDs before persist.
     */
    protected function syncProvinceCityNames(): void
    {
        if ($this->cityId) {
            $city = City::query()->with('province')->find($this->cityId);
            if ($city) {
                if (property_exists($this, 'city')) {
                    $this->city = $city->name;
                }
                if (property_exists($this, 'province')) {
                    $this->province = $city->province?->name ?? '';
                }
                $this->provinceId = (int) $city->province_id;

                return;
            }
        }

        if ($this->provinceId && property_exists($this, 'province')) {
            $this->province = (string) (Province::query()->whereKey($this->provinceId)->value('name') ?? '');
        }
    }

    /**
     * @return array{provinces: Collection<int, Province>, cities: Collection<int, City>}
     */
    protected function provinceCitySelectData(): array
    {
        $provinces = Cache::remember('geo.provinces.ordered', 86400, function () {
            return Province::query()->orderBy('name')->get(['id', 'name']);
        });

        $cities = $this->provinceId
            ? City::query()
                ->where('province_id', $this->provinceId)
                ->orderBy('name')
                ->get(['id', 'name', 'province_id'])
            : collect();

        return [
            'provinces' => $provinces,
            'cities' => $cities,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function provinceCityValidationRules(bool $required = false): array
    {
        $provinceRule = $required
            ? ['required', 'integer', 'exists:provinces,id']
            : ['nullable', 'integer', 'exists:provinces,id'];

        $cityExists = Rule::exists('cities', 'id');
        if ($this->provinceId) {
            $cityExists = $cityExists->where('province_id', (int) $this->provinceId);
        }

        $cityRule = $required
            ? ['required', 'integer', $cityExists]
            : ['nullable', 'integer', $cityExists];

        return [
            'provinceId' => $provinceRule,
            'cityId' => $cityRule,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function provinceCityValidationMessages(): array
    {
        return [
            'provinceId.required' => 'استان را انتخاب کنید.',
            'provinceId.exists' => 'استان معتبر نیست.',
            'cityId.required' => 'شهر را انتخاب کنید.',
            'cityId.exists' => 'شهر معتبر نیست.',
        ];
    }
}
