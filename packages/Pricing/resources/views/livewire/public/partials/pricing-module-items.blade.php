<div class="kpa-mp-items">
    @foreach($modules as $module)
        @php
            $moduleId = (int) $module->id;
            $isSelected = isset($selectedModules[$moduleId]);
            $isRequired = (bool) $module->is_required;
            $prereqs = $prerequisiteNames[$moduleId] ?? [];
            $disabledBy = $calculation['disabled_modules'][$moduleId] ?? [];
            $isLocked = $disabledBy !== [];
        @endphp
        <div wire:key="module-{{ $moduleId }}"
             class="kpa-mp-item {{ $isSelected ? 'is-selected' : '' }} {{ $isRequired ? 'is-required' : '' }} {{ $isLocked ? 'is-locked' : '' }}"
             @if(!$isRequired)
                 wire:click="toggleModule({{ $moduleId }})"
                 wire:keydown.enter="toggleModule({{ $moduleId }})"
                 wire:keydown.space.prevent="toggleModule({{ $moduleId }})"
                 role="checkbox"
                 aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                 aria-disabled="{{ $isLocked ? 'true' : 'false' }}"
                 tabindex="0"
             @endif>
            <span class="kpa-mp-check" aria-hidden="true">
                @if($isSelected)
                    <i class="fas fa-check"></i>
                @endif
            </span>
            <span class="kpa-mp-item-body">
                <span class="kpa-mp-item-name">{{ $module->name }}</span>
                @if($isRequired)
                    <span class="kpa-mp-item-meta">
                        <span class="kp-mp-req"><i class="fas fa-lock"></i> همیشه انتخاب می‌شود</span>
                    </span>
                @endif
                @if($prereqs !== [])
                    <span class="kp-mp-prereq">پیش‌نیاز: {{ implode('، ', $prereqs) }}</span>
                @endif
                @if($isLocked)
                    <span class="kp-mp-lock">با انتخاب {{ implode('، ', $disabledBy) }} غیرفعال می‌شود</span>
                @endif
            </span>
            <span class="kpa-mp-item-price">
                +{{ number_format((float) $module->price, 0) }}
                <small>{{ $calculation['currency'] ?? $plan->currency }}</small>
                @if((int) ($module->discount_percent ?? 0) > 0)
                    <span style="display:block;font-size:0.68rem;color:#758078;font-weight:600;">تخفیف اختصاصی {{ (int) $module->discount_percent }}٪ (فقط تک‌ماژول)</span>
                @endif
            </span>
        </div>
    @endforeach
</div>
