@php
    $value = (int) $row->{data_get($column, 'field')};

    $trueValue = data_get($column, 'toggleable')['default'][0];
    $falseValue = data_get($column, 'toggleable')['default'][1];
@endphp

<div class="flex justify-center items-center w-full">

    @if ($showToggleable)

        @php
            $params = [
                'id' => data_get($row, $this->realPrimaryKey),
                'isHidden' => !$showToggleable,
                'tableName' => $tableName,
                'field' => data_get($column, 'field'),
                'toggle' => $value,
                'trueValue' => $trueValue,
                'falseValue' => $falseValue,
            ];
        @endphp

        <div
                x-data="pgToggleable(@js($params))"
                class="flex items-center justify-center"
        >

            <!-- Switch wrapper -->
            <div
                    :class="{
                    'relative w-9 h-5 rounded-full transition-colors duration-200': true,
                    'bg-emerald-500': toggle,
                    'bg-gray-300': !toggle
                }"
            >

                <!-- thumb -->
                <label
                        :class="{
                        'absolute top-[2px] left-[2px] w-4 h-4 bg-white rounded-full shadow transition-transform duration-200 cursor-pointer': true,
                        'translate-x-4': toggle
                    }"
                        x-on:click="save"
                ></label>

                <!-- invisible input -->
                <input
                        type="checkbox"
                        class="absolute inset-0 opacity-0 cursor-pointer"
                        x-on:click="save"
                >
            </div>

        </div>

    @else

        <div @class([
            'text-xs px-3 py-1 rounded-md font-medium',
            'bg-red-100 text-red-700' => $value === 0,
            'bg-emerald-100 text-emerald-700' => $value === 1,
        ])>
            {{ $value === 0 ? $falseValue : $trueValue }}
        </div>

    @endif

</div>