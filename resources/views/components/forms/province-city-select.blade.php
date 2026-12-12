@props([
    'provinces' => collect(),
    'cities' => collect(),
    'provinceId' => null,
    'provinceProperty' => 'provinceId',
    'cityProperty' => 'cityId',
    'provinceLabel' => 'استان',
    'cityLabel' => 'شهر',
    'inputClass' => '',
    'labelClass' => '',
    'fieldClass' => '',
    'errorClass' => '',
    'required' => false,
    /** nested = <label>متن <select> مثل فرم همکاری/بازاریاب */
    'nested' => false,
])

@php
    $selectBase = trim($inputClass.' kp-geo-select__control');
@endphp

<div {{ $attributes->class(['kp-geo-select']) }}>
    @if ($nested)
        <label @class([$labelClass])>
            {{ $provinceLabel }}@if($required) <span aria-hidden="true">*</span>@endif
            <select
                wire:model.live="{{ $provinceProperty }}"
                class="{{ $selectBase }}"
                @if($required) required @endif
                aria-label="{{ $provinceLabel }}"
            >
                <option value="">انتخاب استان</option>
                @foreach ($provinces as $province)
                    <option value="{{ $province->id }}">{{ $province->name }}</option>
                @endforeach
            </select>
            @error($provinceProperty)
                <span @class([$errorClass ?: 'kp-geo-select__error'])>{{ $message }}</span>
            @enderror
        </label>

        <label @class([$labelClass])>
            {{ $cityLabel }}@if($required) <span aria-hidden="true">*</span>@endif
            <select
                wire:model.live="{{ $cityProperty }}"
                class="{{ $selectBase }}"
                @disabled(! $provinceId)
                @if($required) required @endif
                aria-label="{{ $cityLabel }}"
            >
                <option value="">{{ $provinceId ? 'انتخاب شهر' : 'ابتدا استان را انتخاب کنید' }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                @endforeach
            </select>
            @error($cityProperty)
                <span @class([$errorClass ?: 'kp-geo-select__error'])>{{ $message }}</span>
            @enderror
        </label>
    @else
        <div @class([$fieldClass])>
            <label @class([$labelClass])>
                {{ $provinceLabel }}@if($required) <span class="req" aria-hidden="true">*</span>@endif
            </label>
            <select
                wire:model.live="{{ $provinceProperty }}"
                class="{{ $selectBase }}"
                @if($required) required @endif
                aria-label="{{ $provinceLabel }}"
            >
                <option value="">انتخاب استان</option>
                @foreach ($provinces as $province)
                    <option value="{{ $province->id }}">{{ $province->name }}</option>
                @endforeach
            </select>
            @error($provinceProperty)
                <span @class([$errorClass ?: 'kp-geo-select__error'])>{{ $message }}</span>
            @enderror
        </div>

        <div @class([$fieldClass])>
            <label @class([$labelClass])>
                {{ $cityLabel }}@if($required) <span class="req" aria-hidden="true">*</span>@endif
            </label>
            <select
                wire:model.live="{{ $cityProperty }}"
                class="{{ $selectBase }}"
                @disabled(! $provinceId)
                @if($required) required @endif
                aria-label="{{ $cityLabel }}"
            >
                <option value="">{{ $provinceId ? 'انتخاب شهر' : 'ابتدا استان را انتخاب کنید' }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                @endforeach
            </select>
            @error($cityProperty)
                <span @class([$errorClass ?: 'kp-geo-select__error'])>{{ $message }}</span>
            @enderror
        </div>
    @endif
</div>
