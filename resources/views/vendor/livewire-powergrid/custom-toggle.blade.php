<div class="flex justify-center">
    <label class="relative inline-flex items-center cursor-pointer">

        <input
                type="checkbox"
                wire:click="toggleable({{ $row->{$primaryKey} }}, '{{ $field }}', $event.target.checked)"
                @checked($row->{$field})
                class="sr-only peer"
        >

        <div class="
            relative
            w-9 h-5
            bg-gray-300
            rounded-full
            transition-all
            duration-200

            peer-checked:bg-emerald-500

            after:content-['']
            after:absolute
            after:top-[2px]
            after:left-[2px]
            after:w-4
            after:h-4
            after:bg-white
            after:rounded-full
            after:shadow-sm
            after:transition-all
            after:duration-200

            peer-checked:after:translate-x-4
        "></div>

    </label>
</div>