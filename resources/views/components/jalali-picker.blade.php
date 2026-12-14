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

@once
    <style>
        [x-cloak] { display: none !important; }
        .kp-jd { position: relative; display: block; width: 100%; }
        .kp-jd__input { cursor: pointer; width: 100%; text-align: right; }
        .kp-jd__pop {
            position: fixed;
            z-index: 100000;
            width: 280px;
            background: #fff;
            border: 1px solid #e4ebe6;
            border-radius: 14px;
            box-shadow: 0 16px 40px rgba(15, 61, 52, .16);
            padding: 12px;
            direction: rtl;
        }
        .kp-jd__head, .kp-jd__foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .kp-jd__title { font-weight: 700; font-size: 14px; color: #0f3d34; }
        .kp-jd__nav, .kp-jd__link, .kp-jd__day {
            border: 0;
            background: transparent;
            cursor: pointer;
            font: inherit;
        }
        .kp-jd__nav {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            color: #0f3d34;
        }
        .kp-jd__nav:hover, .kp-jd__day:hover:not(:disabled) { background: #f3f8f5; }
        .kp-jd__week, .kp-jd__grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; margin-top: 8px; }
        .kp-jd__week span { text-align: center; font-size: 11px; color: #758078; }
        .kp-jd__day {
            height: 32px;
            border-radius: 8px;
            font-size: 13px;
            color: #1c2b26;
        }
        .kp-jd__day:disabled { cursor: default; }
        .kp-jd__day.is-today { box-shadow: inset 0 0 0 1px #0f6e56; }
        .kp-jd__day.is-selected, .kp-jd__day.is-selected:hover { background: #0f6e56; color: #fff; }
        .kp-jd__time { display: flex; gap: 8px; margin-top: 10px; }
        .kp-jd__time label { flex: 1; font-size: 11px; color: #758078; }
        .kp-jd__time select {
            display: block;
            width: 100%;
            margin-top: 4px;
            border: 1px solid #e4ebe6;
            border-radius: 8px;
            padding: 6px;
            background: #fff;
        }
        .kp-jd__foot { margin-top: 10px; }
        .kp-jd__link { color: #0f6e56; font-size: 12px; font-weight: 700; }
    </style>
    <script src="{{ asset('js/kp-jalali-picker.js') }}?v=1"></script>
    <script>
        function registerKpJalaliPicker() {
            if (!window.Alpine || window.__kpJalaliPicker) return;
            window.__kpJalaliPicker = true;
            Alpine.data('kpJalaliPicker', (config) => ({
                    open: false,
                    time: !!config.time,
                    live: !!config.live,
                    model: config.model,
                    change: config.change || '',
                    label: '',
                    hour: 0,
                    minute: 0,
                    cursor: { jy: 1400, jm: 1 },
                    selected: null,
                    top: 0,
                    right: 8,
                    init() {
                        this.pull(this.$wire.get(this.model));
                        this.$wire.$watch(this.model, (value) => this.pull(value));
                        this._doc = (event) => this.onDocClick(event);
                        this._reposition = () => { if (this.open) this.place(); };
                        document.addEventListener('click', this._doc);
                        window.addEventListener('resize', this._reposition);
                        window.addEventListener('scroll', this._reposition, true);
                    },
                    destroy() {
                        document.removeEventListener('click', this._doc);
                        window.removeEventListener('resize', this._reposition);
                        window.removeEventListener('scroll', this._reposition, true);
                    },
                    onDocClick(event) {
                        if (!this.open) return;
                        if (this.$refs.field && this.$refs.field.contains(event.target)) return;
                        if (this.$refs.pop && this.$refs.pop.contains(event.target)) return;
                        this.open = false;
                    },
                    pull(raw) {
                        const state = window.KpJalali.parseWire(raw || '', this.time);
                        this.label = state.label;
                        this.hour = state.hour;
                        this.minute = state.minute;
                        this.cursor = state.cursor;
                        this.selected = state.selected;
                    },
                    grid() {
                        return window.KpJalali.monthGrid(this.cursor.jy, this.cursor.jm);
                    },
                    title() {
                        return window.KpJalali.monthTitle(this.cursor.jy, this.cursor.jm);
                    },
                    fa(value) {
                        return window.KpJalali.fa(value);
                    },
                    shift(delta) {
                        this.cursor = window.KpJalali.addMonths(this.cursor.jy, this.cursor.jm, delta);
                    },
                    dayClass(day) {
                        if (!day) return '';
                        const today = window.KpJalali.today();
                        return {
                            'is-selected': this.selected && this.selected.jy === this.cursor.jy && this.selected.jm === this.cursor.jm && this.selected.jd === day,
                            'is-today': today.jy === this.cursor.jy && today.jm === this.cursor.jm && today.jd === day,
                        };
                    },
                    async commit(next) {
                        this.pull(next);
                        if (this.change) {
                            await this.$wire.set(this.model, next, false);
                            await this.$wire.call(this.change);
                            return;
                        }
                        await this.$wire.set(this.model, next, this.live);
                    },
                    pick(day) {
                        const next = window.KpJalali.toWire(this.cursor.jy, this.cursor.jm, day, this.hour, this.minute, this.time);
                        this.commit(next);
                        if (!this.time) this.open = false;
                    },
                    applyTime() {
                        if (!this.selected) return;
                        const next = window.KpJalali.toWire(this.selected.jy, this.selected.jm, this.selected.jd, this.hour, this.minute, true);
                        this.commit(next);
                    },
                    clear() {
                        this.commit('');
                        this.open = false;
                    },
                    goToday() {
                        const today = window.KpJalali.today();
                        this.cursor = { jy: today.jy, jm: today.jm };
                        this.pick(today.jd);
                    },
                    place() {
                        const rect = this.$refs.field.getBoundingClientRect();
                        const height = this.time ? 390 : 330;
                        const width = 280;
                        const below = window.innerHeight - rect.bottom;
                        this.top = below < height && rect.top > height ? Math.max(8, rect.top - height - 6) : rect.bottom + 6;
                        let right = window.innerWidth - rect.right;
                        const maxRight = Math.max(8, window.innerWidth - width - 8);
                        this.right = Math.min(Math.max(8, right), maxRight);
                    },
                    openPicker() {
                        this.place();
                        this.open = true;
                    },
            }));
        }
        document.addEventListener('alpine:init', registerKpJalaliPicker);
        registerKpJalaliPicker();
    </script>
@endonce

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
