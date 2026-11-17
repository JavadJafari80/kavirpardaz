<div class="form-group">

    @if($label)
        <label class="sc-form-control-label">{{ $label }}</label>
    @endif

    <input
        type="text"
        id="pdp-{{ $field }}"
        class="form-control"
        placeholder="{{ $placeholder }}"
        wire:ignore
        readonly
    >

</div>

<script>
    document.addEventListener('livewire:init', () => {

        const inputId = 'pdp-{{ $field }}'
        const initialValue = @json($value)

        const picker = $('#' + inputId).persianDatepicker({
            observer: true,
            format: 'YYYY/MM/DD HH:mm',
            autoClose: false,

            calendar: {
                persian: {
                    locale: 'fa',
                    showHint: false,
                    leapYearMode: 'astronomical'
                }
            },

            timePicker: {
                enabled: true,
                step: 1,
                hour: { enabled: true },
                minute: { enabled: true },
                second: { enabled: false }
            },

            initialValue: false,

            onSelect: (unix) => {
                Livewire.dispatch('date-selected', {
                    field: '{{ $field }}',
                    value: Math.floor(unix)
                })
            }
        })

        if (initialValue) {
            picker.setDate(parseInt(initialValue))
        }

    })
</script>
