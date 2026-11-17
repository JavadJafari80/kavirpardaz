@props([
    'name',
    'label' => null,
    'placeholder' => 'تاریخ و زمان را انتخاب کنید',
    'required' => false,
    'wireModel' => null,
    'value' => null,
])

<div x-data="persianDateModal(@js($value), '{{ $wireModel ?: $name }}')"
     x-id="['date-modal']"
     class="form-group">

    @if($label)
        <label :for="$id('date-input')" class="form-label">
            {{ $label }}
            @if($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <div class="input-group d-flex align-items-center form-control">
        <input
            :id="$id('date-input')"
            type="text"
            class="form-control"
            placeholder="{{ $placeholder }}"
            readonly
            :value="displayText"
            @click="openModal = true"
            style="cursor: pointer;height: 30px"
        >
        <span style="background-color: transparent" @click="clearDate()">
            <i class="fas fa-times"></i>
        </span>
    </div>

    <input type="hidden"
           name="{{ $name }}"
           :value="selectedValue"
           wire:model="{{ $wireModel }}"
           x-model="selectedValue">

    @error($wireModel)
    <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror

    <div class="modal-backdrop" x-show="openModal" x-transition></div>

    <div class="modal" :class="{ 'show': openModal }" x-show="openModal" x-transition>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between">
                    <div>
                        <h5 class="modal-title">انتخاب تاریخ و زمان</h5>
                    </div>
                    <div>
                        <button type="button" class="btn-close" @click="openModal = false"></button>
                    </div>
                </div>

                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="selected-date-display bg-light py-3 rounded">
                            <span x-text="previewText"></span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 form-group">
                            <label class="form-label">سال</label>
                            <select class="form-select form-control select" x-model="year">
                                <option value="">انتخاب سال</option>
                                <template x-for="y in years" :key="y">
                                    <option :value="y" x-text="y"></option>
                                </template>
                            </select>
                        </div>

                        <div class="col-6 form-group">
                            <label class="form-label">ماه</label>
                            <select class="form-select form-control select" x-model="month">
                                <option value="">انتخاب ماه</option>
                                <template x-for="(name, num) in months" :key="num">
                                    <option :value="num" x-text="name"></option>
                                </template>
                            </select>
                        </div>

                        <div class="col-6 form-group">
                            <label class="form-label">روز</label>
                            <select class="form-select form-control select" x-model="day" :disabled="!month">
                                <option value="">انتخاب روز</option>
                                <template x-for="d in daysInMonth" :key="d">
                                    <option :value="d" x-text="d"></option>
                                </template>
                            </select>
                        </div>

                        <div class="col-6 form-group">
                            <label class="form-label">ساعت</label>
                            <select class="form-select form-control select" x-model="hour">
                                <template x-for="h in hours" :key="h">
                                    <option :value="h" x-text="h"></option>
                                </template>
                            </select>
                        </div>

                        <div class="col-6 form-group">
                            <label class="form-label">دقیقه</label>
                            <select class="form-select form-control select" x-model="minute">
                                <template x-for="m in minutes" :key="m">
                                    <option :value="m" x-text="m"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-fill-sm1 bg-blue-dark btn-hover-bluedark" @click="openModal = false">
                        انصراف
                    </button>
                    <button type="button" class="btn-fill-sm1 bg-blue-dark btn-hover-success" @click="saveDate()" :disabled="!year || !month || !day">
                        تایید و ذخیره
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1040;
    }

    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1050;
        overflow-x: hidden;
        overflow-y: auto;
    }

    .modal.show {
        display: block;
    }

    .modal-dialog {
        margin: 1.75rem auto;
        max-width: 500px;
    }

    .select {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        background-image: none;
        padding-right: 12px;
    }

    .select::-ms-expand {
        display: none;
    }
</style>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('persianDateModal', (initialValue, wireModel) => ({
            openModal: false,

            year: '',
            month: '',
            day: '',
            hour: '00',
            minute: '00',

            years: Array.from({length: 51}, (_, i) => 1400 + i),
            months: {
                1: 'فروردین', 2: 'اردیبهشت', 3: 'خرداد', 4: 'تیر',
                5: 'مرداد', 6: 'شهریور', 7: 'مهر', 8: 'آبان',
                9: 'آذر', 10: 'دی', 11: 'بهمن', 12: 'اسفند'
            },
            hours: Array.from({length: 24}, (_, i) => i.toString().padStart(2, '0')),
            minutes: Array.from({length: 12}, (_, i) => (i * 5).toString().padStart(2, '0')),

            // computed properties
            get daysInMonth() {
                if (!this.year || !this.month) return [];

                const persianMonths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];
                const isLeapYear = ((this.year - 474) % 128) <= 29;

                let days = persianMonths[this.month - 1];
                if (this.month == 12 && isLeapYear) {
                    days = 30;
                }

                return Array.from({length: days}, (_, i) => i + 1);
            },

            get selectedValue() {
                if (this.year && this.month && this.day) {
                    return `${this.year}/${this.month.toString().padStart(2, '0')}/${this.day.toString().padStart(2, '0')} ${this.hour}:${this.minute}`;
                }
                return '';
            },

            get displayText() {
                if (!this.year || !this.month || !this.day) {
                    return '';
                }

                return `${this.day} ${this.months[this.month]} ${this.year} ساعت ${this.hour}:${this.minute}`;
            },

            get previewText() {
                if (!this.year || !this.month || !this.day) {
                    return 'تاریخی انتخاب نشده';
                }

                return `${this.day} ${this.months[this.month]} ${this.year} ساعت ${this.hour}:${this.minute}`;
            },

            init() {
                if (initialValue) {
                    const parts = initialValue.split(' ');
                    const datePart = parts[0] || '';
                    const timePart = parts[1] || '00:00';

                    const dateParts = datePart.split('/');
                    if (dateParts.length === 3) {
                        this.year = parseInt(dateParts[0]);
                        this.month = parseInt(dateParts[1]);
                        this.day = parseInt(dateParts[2]);
                    }

                    const timeParts = timePart.split(':');
                    if (timeParts.length >= 2) {
                        this.hour = timeParts[0];
                        this.minute = timeParts[1];
                    }
                }

                this.$watch('selectedValue', (value) => {
                    if (wireModel && window.livewire) {
                    @this.set(wireModel, value);
                    }
                });
            },

            saveDate() {
                if (this.year && this.month && this.day) {
                    this.openModal = false;

                    this.$dispatch('date-selected', {
                        jalali: this.selectedValue,
                        year: this.year,
                        month: this.month,
                        day: this.day
                    });
                }
            },

            clearDate() {
                this.year = '';
                this.month = '';
                this.day = '';
                this.hour = '00';
                this.minute = '00';
            }
        }));
    });
</script>
