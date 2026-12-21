<div class="kpa-cb" wire:ignore.self="{{ false }}">
    <style>
        /* ===== رزرو مشاوره — طراحی scoped هماهنگ با هویت سایت ===== */
        .kpa-cb { --cb-green:#076E57; --cb-green-dark:#042530; --cb-green-soft:#E8F0EC; --cb-gold:#93B029; --cb-gold-light:#B2D235; --cb-bg:#F7FBF9; --cb-text:#13141C; --cb-muted:#758078; --cb-line:#E6EBE7; direction:rtl; font-family:inherit; color:var(--cb-text); }
        .kpa-cb * { box-sizing:border-box; }
        .kpa-cb .cb-steps { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:22px; }
        .kpa-cb .cb-step { display:flex; align-items:center; gap:7px; padding:7px 14px; border-radius:99px; border:1px solid var(--cb-line); background:#fff; font-size:12px; color:var(--cb-muted); }
        .kpa-cb .cb-step b { display:grid; place-items:center; width:20px; height:20px; border-radius:99px; background:var(--cb-green-soft); color:var(--cb-green); font-size:11px; }
        .kpa-cb .cb-step.is-active { border-color:var(--cb-green); color:var(--cb-green); font-weight:700; background:var(--cb-green-soft); }
        .kpa-cb .cb-step.is-done { color:var(--cb-green); }
        .kpa-cb .cb-step.is-done b { background:var(--cb-green); color:#fff; }

        .kpa-cb .cb-panel { background:#fff; border:1px solid var(--cb-line); border-radius:14px; overflow:hidden; }
        .kpa-cb .cb-panel__head { padding:16px 20px 12px; border-bottom:1px solid var(--cb-line); }
        .kpa-cb .cb-panel__title { font-size:15.5px; font-weight:800; }
        .kpa-cb .cb-panel__sub { font-size:12px; color:var(--cb-muted); margin-top:4px; line-height:1.9; }
        .kpa-cb .cb-panel__body { padding:18px 20px 20px; }

        /* موضوعات */
        .kpa-cb .cb-topics { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:10px; }
        .kpa-cb .cb-topic { display:flex; gap:11px; align-items:flex-start; padding:13px 14px; border:1px solid var(--cb-line); border-radius:11px; background:#fff; cursor:pointer; transition:border-color .15s, box-shadow .15s; text-align:right; width:100%; }
        .kpa-cb .cb-topic:hover { border-color:var(--cb-green); }
        .kpa-cb .cb-topic.is-selected { border-color:var(--cb-gold); background:#FDFBF4; box-shadow:0 0 0 1px var(--cb-gold) inset; }
        .kpa-cb .cb-topic__icon { display:grid; place-items:center; width:36px; height:36px; flex:0 0 36px; border-radius:9px; background:var(--cb-green-soft); color:var(--cb-green); font-size:14px; }
        .kpa-cb .cb-topic.is-selected .cb-topic__icon { background:var(--cb-gold); color:#fff; }
        .kpa-cb .cb-topic__title { font-size:12.5px; font-weight:700; line-height:1.7; }
        .kpa-cb .cb-topic__desc { font-size:11px; color:var(--cb-muted); margin-top:3px; line-height:1.8; }
        .kpa-cb .cb-topic__check { margin-right:auto; color:var(--cb-gold); font-size:14px; visibility:hidden; }
        .kpa-cb .cb-topic.is-selected .cb-topic__check { visibility:visible; }

        /* فرم */
        .kpa-cb .cb-grid { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:12px; }
        .kpa-cb .cb-field { display:flex; flex-direction:column; gap:6px; }
        .kpa-cb .cb-field--full { grid-column:1/-1; }
        .kpa-cb .cb-label { font-size:11.5px; font-weight:700; }
        .kpa-cb .cb-label .req { color:#B84B42; }
        .kpa-cb .cb-input, .kpa-cb .cb-textarea, .kpa-cb select.cb-input { width:100%; border:1px solid var(--cb-line); border-radius:9px; padding:10px 13px; font-size:12.5px; font-family:inherit; background:#FAFBFA; outline:none; transition:border-color .15s, box-shadow .15s; text-align:right; direction:rtl; box-sizing:border-box; }
        .kpa-cb select.cb-input { appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%23758078' d='M1.1 1.2 6 6.1l4.9-4.9 1.1 1.1L6 8.3 0 2.3z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:left 12px center; padding-left:2rem; }
        .kpa-cb .cb-input:focus, .kpa-cb .cb-textarea:focus, .kpa-cb select.cb-input:focus { border-color:var(--cb-green); box-shadow:0 0 0 3px rgba(29,89,72,.1); background-color:#fff; }
        .kpa-cb select.cb-input:disabled { opacity:.65; cursor:not-allowed; background-color:#f3f6f5; }
        .kpa-cb .kp-geo-select { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; width:100%; }
        @media (max-width:640px){ .kpa-cb .kp-geo-select { grid-template-columns:1fr; } }
        .kpa-cb .cb-error { color:#B84B42; font-size:11px; margin-top:5px; }

        /* نوع برگزاری و مدت */
        .kpa-cb .cb-options { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:10px; }
        .kpa-cb .cb-option { padding:14px; border:1px solid var(--cb-line); border-radius:11px; background:#fff; cursor:pointer; text-align:right; transition:border-color .15s; }
        .kpa-cb .cb-option:hover { border-color:var(--cb-green); }
        .kpa-cb .cb-option.is-selected { border-color:var(--cb-green); background:var(--cb-green-soft); box-shadow:0 0 0 1px var(--cb-green) inset; }
        .kpa-cb .cb-option__title { font-size:12.5px; font-weight:800; display:flex; align-items:center; gap:8px; }
        .kpa-cb .cb-option__title i { color:var(--cb-green); }
        .kpa-cb .cb-option__desc { font-size:11px; color:var(--cb-muted); margin-top:5px; line-height:1.8; }
        .kpa-cb .cb-durations { display:flex; gap:9px; flex-wrap:wrap; }
        .kpa-cb .cb-duration { padding:9px 18px; border-radius:10px; border:1px solid var(--cb-line); background:#fff; font-size:12.5px; font-weight:700; cursor:pointer; transition:all .15s; }
        .kpa-cb .cb-duration:hover { border-color:var(--cb-green); }
        .kpa-cb .cb-duration.is-selected { background:var(--cb-green); border-color:var(--cb-green); color:#fff; }

        /* تقویم */
        .kpa-cb .cb-cal { display:flex; flex-direction:column; gap:12px; }
        .kpa-cb .cb-cal__head { display:flex; align-items:center; justify-content:space-between; }
        .kpa-cb .cb-cal__title { font-size:14px; font-weight:800; color:var(--cb-green-dark); }
        .kpa-cb .cb-cal__nav { display:flex; gap:6px; }
        .kpa-cb .cb-cal__nav button { width:32px; height:32px; border-radius:8px; border:1px solid var(--cb-line); background:#fff; color:var(--cb-text); cursor:pointer; font-size:11px; }
        .kpa-cb .cb-cal__nav button:hover:not(:disabled) { border-color:var(--cb-green); color:var(--cb-green); }
        .kpa-cb .cb-cal__nav button:disabled { opacity:.4; cursor:not-allowed; }
        .kpa-cb .cb-cal__grid { display:grid; grid-template-columns:repeat(7, 1fr); gap:5px; }
        .kpa-cb .cb-cal__dow { text-align:center; font-size:10.5px; color:var(--cb-muted); padding:5px 0; font-weight:700; }
        .kpa-cb .cb-day { position:relative; height:40px; border-radius:9px; border:1px solid transparent; background:transparent; font-size:12px; font-weight:600; cursor:pointer; color:var(--cb-text); transition:all .12s; }
        .kpa-cb .cb-day:hover:not(:disabled) { border-color:var(--cb-green); background:var(--cb-green-soft); }
        .kpa-cb .cb-day:disabled { color:#B9C4BC; cursor:not-allowed; }
        .kpa-cb .cb-day.is-selected { background:var(--cb-green); color:#fff; }
        .kpa-cb .cb-day.is-today::after { content:''; position:absolute; bottom:4px; left:50%; transform:translateX(-50%); width:4px; height:4px; border-radius:99px; background:var(--cb-gold); }
        .kpa-cb .cb-day.is-today.is-selected::after { background:var(--cb-gold-light); }

        /* ساعت‌ها */
        .kpa-cb .cb-slots { display:flex; flex-wrap:wrap; gap:8px; margin-top:4px; }
        .kpa-cb .cb-slot { padding:9px 15px; border-radius:10px; border:1px solid var(--cb-line); background:#fff; cursor:pointer; text-align:center; transition:all .12s; direction:ltr; }
        .kpa-cb .cb-slot:hover:not(:disabled) { border-color:var(--cb-green); }
        .kpa-cb .cb-slot.is-selected { background:var(--cb-green); border-color:var(--cb-green); color:#fff; }
        .kpa-cb .cb-slot b { font-size:12.5px; font-weight:800; }
        .kpa-cb .cb-slot small { display:block; font-size:9.5px; color:var(--cb-muted); margin-top:2px; direction:rtl; }
        .kpa-cb .cb-slot.is-selected small { color:rgba(255,255,255,.8); }
        .kpa-cb .cb-empty { padding:26px; text-align:center; color:var(--cb-muted); font-size:12.5px; background:var(--cb-bg); border-radius:11px; border:1px dashed var(--cb-line); }
        .kpa-cb .cb-empty i { font-size:20px; color:var(--cb-line); display:block; margin-bottom:8px; }

        /* مرور و قیمت */
        .kpa-cb .cb-review { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr); gap:14px; }
        .kpa-cb .cb-summary { display:flex; flex-direction:column; gap:9px; }
        .kpa-cb .cb-summary__row { display:flex; justify-content:space-between; gap:10px; padding:9px 12px; background:var(--cb-bg); border-radius:9px; font-size:12px; }
        .kpa-cb .cb-summary__row span { color:var(--cb-muted); }
        .kpa-cb .cb-summary__row b { font-weight:700; }
        .kpa-cb .cb-price { border:1px solid var(--cb-line); border-radius:11px; overflow:hidden; }
        .kpa-cb .cb-price__row { display:flex; justify-content:space-between; padding:10px 14px; font-size:12px; border-bottom:1px solid var(--cb-line); }
        .kpa-cb .cb-price__row span { color:var(--cb-muted); }
        .kpa-cb .cb-price__row.is-total { background:var(--cb-green-dark); color:#fff; border-bottom:none; }
        .kpa-cb .cb-price__row.is-total span { color:rgba(255,255,255,.8); }
        .kpa-cb .cb-price__row b { font-weight:800; font-size:12.5px; }
        .kpa-cb .cb-price__row.is-total b { font-size:14.5px; }
        .kpa-cb .cb-policy { font-size:11px; color:var(--cb-muted); line-height:2; background:#FDFBF4; border:1px solid #F0E6CC; border-radius:9px; padding:10px 13px; margin-top:12px; }
        .kpa-cb .cb-policy i { color:var(--cb-gold); }

        .kpa-cb .cb-actions { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:18px; flex-wrap:wrap; }
        .kpa-cb .cb-btn { display:inline-flex; align-items:center; gap:8px; border-radius:10px; padding:11px 22px; font-size:12.5px; font-weight:700; cursor:pointer; border:none; font-family:inherit; transition:all .15s; }
        .kpa-cb .cb-btn--primary { background:var(--cb-green); color:#fff; }
        .kpa-cb .cb-btn--primary:hover { background:var(--cb-green-dark); }
        .kpa-cb .cb-btn--ghost { background:#fff; border:1px solid var(--cb-line); color:var(--cb-text); }
        .kpa-cb .cb-btn--ghost:hover { border-color:var(--cb-green); color:var(--cb-green); }
        .kpa-cb .cb-btn--gold { background:var(--cb-gold); color:#fff; }
        .kpa-cb .cb-btn--gold:hover { background:#B89140; }
        .kpa-cb .cb-btn:disabled { opacity:.5; cursor:not-allowed; }
        .kpa-cb .cb-alert { padding:11px 14px; border-radius:9px; font-size:12px; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
        .kpa-cb .cb-alert.is-error { background:#FAE9E7; color:#AD443C; border:1px solid #F0CFCB; }
        .kpa-cb .cb-loading { display:grid; place-items:center; padding:24px; color:var(--cb-muted); font-size:12px; }

        @media (max-width: 767px) {
            .kpa-cb .cb-topics, .kpa-cb .cb-grid, .kpa-cb .cb-review { grid-template-columns:1fr; }
            .kpa-cb .cb-options { grid-template-columns:1fr; }
            .kpa-cb .cb-day { height:36px; font-size:11px; }
        }
        .kpa-cb .wire-loading { place-items:center; padding:14px; color:var(--cb-green); font-size:12px; text-align:center; }
    </style>

    {{-- نوار مراحل --}}
    <div class="cb-steps">
        @foreach([1 => 'موضوعات', 2 => 'مشخصات', 3 => 'نوع برگزاری', 4 => 'مدت جلسه', 5 => 'روز و ساعت', 6 => 'تایید و پرداخت'] as $i => $label)
            <div class="cb-step {{ $step === $i ? 'is-active' : ($step > $i ? 'is-done' : '') }}">
                <b>{{ \App\Helpers\FormatHelper::faNum($i) }}</b>
                <span>{{ $label }}</span>
            </div>
        @endforeach
    </div>

    @if ($errors->has('step'))
        <div class="cb-alert is-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first('step') }}</div>
    @endif

    {{-- ===== مرحله ۱: موضوعات ===== --}}
    @if($step === 1)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">انتخاب موضوعات مشاوره</div>
                <p class="cb-panel__sub">موضوعات موردنظر را انتخاب کنید (حداقل {{ \App\Helpers\FormatHelper::faNum($this->minTopics) }} و حداکثر {{ \App\Helpers\FormatHelper::faNum($this->maxTopics) }} موضوع).</p>
            </div>
            <div class="cb-panel__body">
                @if ($errors->has('topics'))
                    <div class="cb-alert is-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first('topics') }}</div>
                @endif
                <div class="cb-topics">
                    @foreach($this->topics as $topic)
                        <button type="button" wire:click="toggleTopic({{ $topic->id }})"
                                class="cb-topic {{ in_array($topic->id, $selectedTopics) ? 'is-selected' : '' }}">
                            <span class="cb-topic__icon"><i class="{{ $topic->icon }}"></i></span>
                            <span style="min-width:0;">
                                <span class="cb-topic__title">{{ $topic->title }}</span>
                                @if($topic->description)
                                    <span class="cb-topic__desc" style="display:block;">{{ $topic->description }}</span>
                                @endif
                            </span>
                            <i class="fas fa-circle-check cb-topic__check"></i>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ===== مرحله ۲: مشخصات مشتری ===== --}}
    @if($step === 2)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">مشخصات مشتری</div>
                <p class="cb-panel__sub">برای هماهنگی جلسه با شما تماس گرفته می‌شود.</p>
            </div>
            <div class="cb-panel__body">
                <div class="cb-grid">
                    <div class="cb-field">
                        <label class="cb-label">نام <span class="req">*</span></label>
                        <input type="text" class="cb-input" wire:model="first_name" placeholder="نام">
                        @error('first_name') <span class="cb-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">نام خانوادگی <span class="req">*</span></label>
                        <input type="text" class="cb-input" wire:model="last_name" placeholder="نام خانوادگی">
                        @error('last_name') <span class="cb-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">شماره موبایل <span class="req">*</span></label>
                        <input type="tel" class="cb-input" wire:model="mobile" placeholder="09121234567" style="direction:ltr;text-align:right;">
                        @error('mobile') <span class="cb-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">نام شرکت یا کسب‌وکار</label>
                        <input type="text" class="cb-input" wire:model="company_name" placeholder="اختیاری">
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">نوع فعالیت کسب‌وکار</label>
                        <input type="text" class="cb-input" wire:model="business_type" placeholder="مثلاً بازرگانی، تولید، خدمات">
                    </div>
                    <div class="cb-field cb-field--full">
                        <x-forms.province-city-select
                            :provinces="$provinces"
                            :cities="$cities"
                            :province-id="$provinceId"
                            field-class="cb-field"
                            label-class="cb-label"
                            input-class="cb-input"
                            error-class="cb-error"
                        />
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">سمت یا عنوان شغلی</label>
                        <input type="text" class="cb-input" wire:model="job_title" placeholder="اختیاری">
                    </div>
                    <div class="cb-field">
                        <label class="cb-label">ایمیل</label>
                        <input type="email" class="cb-input" wire:model="email" placeholder="اختیاری" style="direction:ltr;">
                        @error('email') <span class="cb-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="cb-field cb-field--full">
                        <label class="cb-label">توضیحات و شرح نیاز شما</label>
                        <textarea class="cb-textarea" wire:model="customer_note" rows="3" placeholder="اختیاری — مشکل یا سوال خود را کوتاه شرح دهید"></textarea>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== مرحله ۳: نوع برگزاری ===== --}}
    @if($step === 3)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">نوع برگزاری جلسه</div>
                <p class="cb-panel__sub">نحوه برگزاری جلسه را انتخاب کنید.</p>
            </div>
            <div class="cb-panel__body">
                <div class="cb-options">
                    @foreach($this->types as $type)
                        <button type="button" wire:click="$set('typeKey', '{{ $type->key }}')"
                                class="cb-option {{ $typeKey === $type->key ? 'is-selected' : '' }}"
                                wire:key="type-{{ $type->id }}">
                            <span class="cb-option__title">
                                <i class="fas fa-{{ ['phone' => 'phone', 'online' => 'video', 'in_person' => 'building-user'][$type->key] ?? 'calendar-check' }}"></i>
                                {{ $type->title }}
                            </span>
                            @if($type->description)
                                <span class="cb-option__desc" style="display:block;">{{ $type->description }}</span>
                            @endif
                            @if($type->key === 'phone' && $type->setting('call_direction', 'consultant') === 'consultant')
                                <span class="cb-option__desc" style="display:block;"><i class="fas fa-phone-volume" style="margin-inline-end:4px;"></i>تماس توسط مشاور برقرار می‌شود</span>
                            @elseif($type->key === 'phone' && $type->setting('call_direction') === 'customer')
                                <span class="cb-option__desc" style="display:block;"><i class="fas fa-phone-volume" style="margin-inline-end:4px;"></i>مشاور در ساعت مقرر با شما تماس می‌گیرد</span>
                            @elseif($type->key === 'online')
                                <span class="cb-option__desc" style="display:block;"><i class="fas fa-link" style="margin-inline-end:4px;"></i>{{ \Packages\Consultation\Services\ConsultationSettings::onlineMeetingNote() }}</span>
                            @elseif($type->key === 'in_person')
                                <span class="cb-option__desc" style="display:block;"><i class="fas fa-location-dot" style="margin-inline-end:4px;"></i>{{ \Packages\Consultation\Services\ConsultationSettings::address() ?: 'نشانی پس از قطعی‌شدن ارسال می‌شود' }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ===== مرحله ۴: مدت جلسه ===== --}}
    @if($step === 4)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">مدت جلسه</div>
                <p class="cb-panel__sub">مدت جلسه در محاسبه هزینه و ساعت‌های آزاد مؤثر است.</p>
            </div>
            <div class="cb-panel__body">
                <div class="cb-durations">
                    @foreach($this->durations as $duration)
                        <button type="button" wire:click="$set('durationId', {{ $duration->id }}); loadSlots"
                                class="cb-duration {{ $durationId === $duration->id ? 'is-selected' : '' }}"
                                wire:key="dur-{{ $duration->id }}">
                            {{ $duration->title ?? \App\Helpers\FormatHelper::faNum($duration->minutes) }} دقیقه
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- ===== مرحله ۵: روز و ساعت ===== --}}
    @if($step === 5)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">انتخاب روز و ساعت</div>
                <p class="cb-panel__sub">ابتدا روز را انتخاب کنید؛ فقط ساعت‌های آزاد همان روز نمایش داده می‌شود.</p>
            </div>
            <div class="cb-panel__body">
                <div class="cb-cal">
                    <div class="cb-cal__head">
                        <div class="cb-cal__title">{{ $this->calendar['month'] }} {{ \App\Helpers\FormatHelper::faNum($this->calendar['year']) }}</div>
                        <div class="cb-cal__nav">
                            <button type="button" wire:click="navigateMonth(-1)" aria-label="ماه قبل"><i class="fas fa-chevron-right"></i></button>
                            <button type="button" wire:click="navigateMonth(1)" aria-label="ماه بعد"><i class="fas fa-chevron-left"></i></button>
                        </div>
                    </div>

                    <div class="cb-cal__grid">
                        @foreach(['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'] as $dow)
                            <div class="cb-cal__dow">{{ $dow }}</div>
                        @endforeach
                        @foreach($this->calendar['weeks'] as $week)
                            @foreach($week as $cell)
                                @if($cell === null)
                                    <div></div>
                                @else
                                    <button type="button"
                                            class="cb-day {{ $selectedDate === $cell['date'] ? 'is-selected' : '' }} {{ $cell['isToday'] ? 'is-today' : '' }}"
                                            {{ $cell['disabled'] ? 'disabled' : '' }}
                                            wire:click="selectDate('{{ $cell['date'] }}')"
                                            wire:key="day-{{ $cell['date'] }}">
                                        {{ \App\Helpers\FormatHelper::faNum($cell['jday']) }}
                                    </button>
                                @endif
                            @endforeach
                        @endforeach
                    </div>

                        <div class="wire-loading" wire:loading.flex wire:target="selectDate,loadSlots,selectSlot,navigateMonth"><i class="fas fa-spinner fa-spin" style="margin-inline-end:7px;"></i> در حال بررسی ساعت‌های آزاد…</div>

                    <div wire:loading.remove wire:target="selectDate,loadSlots,selectSlot,navigateMonth">
                    @if($selectedDate && !$dayClosed && count($slots) > 0)
                        <div>
                            <div style="font-size:12.5px;font-weight:800;margin-bottom:9px;">
                                ساعت‌های آزاد — {{ $this->selectedDateJalali }}
                                @if($selectedSlot)
                                    <span style="color:var(--cb-green);">(ساعت {{ \App\Helpers\FormatHelper::faNum($selectedSlot) }} انتخاب شد)</span>
                                @endif
                            </div>
                            <div class="cb-slots">
                                @foreach($slots as $slot)
                                    <button type="button"
                                            class="cb-slot {{ $selectedSlot === $slot['start'] ? 'is-selected' : '' }}"
                                            wire:click="selectSlot('{{ $slot['start'] }}')"
                                            wire:key="slot-{{ $slot['start'] }}">
                                        <b>{{ \App\Helpers\FormatHelper::faNum($slot['start']) }}</b>
                                        <small>ظرفیت {{ \App\Helpers\FormatHelper::faNum($slot['remaining']) }}</small>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @elseif($selectedDate && $dayClosed)
                        <div class="cb-empty">
                            <i class="fas fa-calendar-xmark"></i>
                            {{ $dayClosedReason ?? 'در این روز جلسه‌ای برگزار نمی‌شود.' }}
                        </div>
                    @elseif($selectedDate && count($slots) === 0)
                        <div class="cb-empty">
                            <i class="far fa-clock"></i>
                            همه ساعت‌های این روز پر شده است. روز دیگری را انتخاب کنید.
                        </div>
                    @elseif($selectedDate === null)
                        <div class="cb-empty">
                            <i class="far fa-calendar"></i>
                            برای نمایش ساعت‌های آزاد، ابتدا یک روز را انتخاب کنید.
                        </div>
                    @endif

                    @error('slot') <div class="cb-error">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ===== مرحله ۶: مرور و پرداخت ===== --}}
    @if($step === 6)
        <div class="cb-panel">
            <div class="cb-panel__head">
                <div class="cb-panel__title">بازبینی نهایی و پرداخت</div>
                <p class="cb-panel__sub">خلاصه رزرو را بررسی کنید؛ پس از تأیید برای تکمیل پرداخت به درگاه هدایت می‌شوید.</p>
            </div>
            <div class="cb-panel__body">
                @if ($errors->has('quote') || $errors->has('topics') || $errors->has('slot') || $errors->has('mobile'))
                    <div class="cb-alert is-error">
                        <i class="fas fa-circle-exclamation"></i>
                        {{ $errors->first('quote') ?: $errors->first('topics') ?: $errors->first('slot') ?: $errors->first('mobile') }}
                    </div>
                @endif

                    <div class="wire-loading" wire:loading.flex wire:target="confirmBooking"><i class="fas fa-spinner fa-spin" style="margin-inline-end:7px;"></i> در حال ثبت رزرو…</div>

                <div class="cb-review">
                    <div class="cb-summary">
                        <div class="cb-summary__row"><span>موضوعات</span><b>{{ $this->selectedTopicsModels->pluck('title')->implode('، ') }}</b></div>
                        <div class="cb-summary__row"><span>نوع برگزاری</span><b>{{ $this->selectedType?->title ?? '—' }}</b></div>
                        <div class="cb-summary__row"><span>مدت جلسه</span><b>{{ \App\Helpers\FormatHelper::faNum($this->selectedDurationMinutes) }} دقیقه</b></div>
                        <div class="cb-summary__row"><span>تاریخ</span><b>{{ $this->selectedDateJalali ?? '—' }}</b></div>
                        <div class="cb-summary__row"><span>ساعت</span><b>{{ $selectedSlot ? \App\Helpers\FormatHelper::faNum($selectedSlot) : '—' }}</b></div>
                        <div class="cb-summary__row"><span>مشتری</span><b>{{ $first_name }} {{ $last_name }} — {{ \App\Helpers\FormatHelper::faNum($mobile) }}</b></div>
                        @if($customer_note)
                            <div class="cb-summary__row"><span>شرح نیاز</span><b style="text-align:left;">{{ Str::limit($customer_note, 80) }}</b></div>
                        @endif
                    </div>

                    <div class="cb-price">
                        @if($quote)
                            <div class="cb-price__row">
                                <span>هزینه پایه{{ $quote['base_rule'] ? ' — '.$quote['base_rule'] : '' }}</span>
                                <b>{{ \App\Helpers\FormatHelper::faMoney($quote['base']) }}</b>
                            </div>
                            @foreach($quote['surcharges'] as $surcharge)
                                <div class="cb-price__row">
                                    <span>{{ $surcharge['title'] }}</span>
                                    <b>{{ \App\Helpers\FormatHelper::faMoney($surcharge['amount']) }}</b>
                                </div>
                            @endforeach
                            @foreach($quote['discounts'] as $discount)
                                <div class="cb-price__row" style="color:#267152;">
                                    <span>{{ $discount['title'] }} (تخفیف)</span>
                                    <b>-{{ \App\Helpers\FormatHelper::faMoney($discount['amount']) }}</b>
                                </div>
                            @endforeach
                            <div class="cb-price__row is-total">
                                <span>مبلغ قابل پرداخت</span>
                                <b>{{ \App\Helpers\FormatHelper::faMoney($quote['total']) }}</b>
                            </div>
                        @else
                            <div class="cb-price__row"><span>محاسبه قیمت</span><b>—</b></div>
                        @endif
                    </div>
                </div>

                <div class="cb-policy">
                    <i class="fas fa-circle-info"></i>
                    پس از تأیید، ساعت انتخاب‌شده {{ \App\Helpers\FormatHelper::faNum($this->paymentDeadline) }} دقیقه برای شما رزرو موقت می‌شود و باید در همین مهلت پرداخت را تکمیل کنید.
                    <br>
                    <i class="fas fa-rotate-left" style="margin-inline-end:4px;"></i> {{ $this->cancellationPolicy }}
                    <br>
                    <i class="fas fa-clock-rotate-left" style="margin-inline-end:4px;"></i> {{ $this->reschedulePolicy }}
                </div>
            </div>
        </div>
    @endif

    {{-- دکمه‌های ناوبری --}}
    <div class="cb-actions">
        <button type="button" class="cb-btn cb-btn--ghost" wire:click="goToStep({{ max(1, $step - 1) }})" @if($step === 1) disabled @endif>
            <i class="fas fa-arrow-right"></i> مرحله قبل
        </button>

        @if($step < 6)
            <button type="button" class="cb-btn cb-btn--primary" wire:click="goToStep({{ $step + 1 }})">
                مرحله بعد <i class="fas fa-arrow-left"></i>
            </button>
        @else
            <button type="button" class="cb-btn cb-btn--gold" wire:click="confirmBooking" wire:loading.attr="disabled">
                <i class="fas fa-credit-card"></i> تأیید و پرداخت
            </button>
        @endif
    </div>
</div>
