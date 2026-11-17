@props([
    'name',
    'label' => null,
    'placeholder' => '۱۴۰۳/۱۰/۰۲',
    'required' => false,
    'wireModel' => null,
    'live' => false,
])

@php
    $inputId = 'jalali_' . uniqid();
@endphp

<div class="form-group"
     wire:ignore
     x-data
     x-init="
        if (window.jQuery && window.persianDate && $.fn.persianDatepicker) {
            $('#{{ $inputId }}').persianDatepicker({
                format: 'YYYY/MM/DD',
                initialValue: false,
                autoClose: true,
                observer: true,
                calendar: {
                    persian: {
                        locale: 'fa'
                    }
                },
                onSelect: function (unix) {
                    const date = new persianDate(unix).format('YYYY/MM/DD');
                    const input = document.getElementById('{{ $inputId }}');
                    input.value = date;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        }
     "
>
    @if($label)
        <label for="{{ $inputId }}">
            {{ $label }}
            @if($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    <input
        type="text"
        id="{{ $inputId }}"
        name="{{ $name }}"
        class="form-control"
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        @if($required) required @endif
        @if($live)
            wire:model.live="{{ $wireModel }}"
        @else
            wire:model.defer="{{ $wireModel }}"
        @endif
    >
</div>