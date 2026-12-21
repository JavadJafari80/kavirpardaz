@props([
    'time' => false,
    'placeholder' => null,
])

@php
    $modelName = null;
    $isLive = false;
    $change = $attributes->get('wire:change');
    foreach ($attributes->getAttributes() as $key => $value) {
        if ($key === 'wire:model' || str_starts_with($key, 'wire:model.')) {
            $modelName = $value;
            $isLive = str_contains($key, 'live') || str_contains($key, 'blur');
        }
    }
    $placeholder = $placeholder ?: ($time ? 'انتخاب تاریخ و ساعت' : 'انتخاب تاریخ');
    $inputAttributes = $attributes
        ->whereDoesntStartWith('wire:model')
        ->whereDoesntStartWith('wire:change');
@endphp

@include('partials.jalali-picker-assets')

@if($modelName)
    <div
        class="kp-jd"
        wire:ignore.self
        x-data="kpJalaliPicker(@js(['model' => $modelName, 'live' => $isLive, 'time' => (bool) $time, 'change' => $change]))"
    >
        <input
            x-ref="field"
            type="text"
            readonly
            inputmode="none"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            :value="label"
            @click="openPicker()"
            @keydown.escape.window="open = false"
            {{ $inputAttributes->merge(['class' => 'kp-jd__input']) }}
        >
        <template x-teleport="body">
        <div
            x-ref="pop"
            class="kp-jd__pop"
            x-show="open"
            x-cloak
            x-transition.opacity
            :style="`top:${top}px;right:${right}px`"
        >
            <div class="kp-jd__head">
                <button type="button" class="kp-jd__nav" @click="shift(-1)" aria-label="ماه قبل">›</button>
                <div class="kp-jd__title" x-text="title()"></div>
                <button type="button" class="kp-jd__nav" @click="shift(1)" aria-label="ماه بعد">‹</button>
            </div>
            <div class="kp-jd__week">
                <template x-for="name in window.KpJalali.weekdays" :key="name">
                    <span x-text="name"></span>
                </template>
            </div>
            <div class="kp-jd__grid">
                <template x-for="(day, index) in grid()" :key="index">
                    <button type="button" class="kp-jd__day" :class="dayClass(day)" :disabled="!day" @click="day && pick(day)">
                        <span x-text="day ? fa(day) : ''"></span>
                    </button>
                </template>
            </div>
            <div class="kp-jd__time" x-show="time" x-cloak>
                <label>ساعت
                    <select x-model.number="hour" @change="applyTime()">
                        <template x-for="h in 24" :key="h">
                            <option :value="h - 1" x-text="fa(String(h - 1).padStart(2, '0'))"></option>
                        </template>
                    </select>
                </label>
                <label>دقیقه
                    <select x-model.number="minute" @change="applyTime()">
                        <template x-for="m in 60" :key="m">
                            <option :value="m - 1" x-text="fa(String(m - 1).padStart(2, '0'))"></option>
                        </template>
                    </select>
                </label>
            </div>
            <div class="kp-jd__foot">
                <button type="button" class="kp-jd__link" @click="goToday()">امروز</button>
                <button type="button" class="kp-jd__link" @click="clear()">پاک کردن</button>
                <button type="button" class="kp-jd__link" x-show="time" @click="open = false">تأیید</button>
            </div>
        </div>
        </template>
    </div>
@endif
