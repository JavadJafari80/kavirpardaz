@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'تقویم جلسات',
        'subtitle' => 'نمای ماهانه جلسات، ظرفیت خالی، مسدودسازی تاریخ و ثبت دستی جلسه',
    ])

    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:14px;">
        {{-- تقویم ماهانه --}}
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title">{{ $this->calendar['month'] }} {{ FormatHelper::faNum($this->calendar['year']) }}</div>
                    <p class="kp-panel__sub">روی هر روز کلیک کنید</p>
                </div>
                <div class="kp-chart-range">
                    <button type="button" wire:click="navigateMonth(-1)"><i class="fas fa-chevron-right"></i></button>
                    <button type="button" wire:click="navigateMonth(1)"><i class="fas fa-chevron-left"></i></button>
                </div>
            </header>
            <div class="kp-panel__body" style="padding-top:8px;">
                <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:5px;">
                    @foreach(['شنبه','یک','دو','سه','چهار','پنج','جمعه'] as $dow)
                        <div style="text-align:center;font-size:10.5px;color:#758078;padding:4px 0;font-weight:700;">{{ $dow }}</div>
                    @endforeach
                    @foreach($this->calendar['weeks'] as $week)
                        @foreach($week as $cell)
                            @if($cell === null)
                                <div></div>
                            @else
                                <button type="button"
                                        style="position:relative;height:46px;border-radius:9px;border:1px solid {{ $selectedDate === $cell['date'] ? '#076E57' : '#E6EBE7' }};background:{{ $selectedDate === $cell['date'] ? '#076E57' : ($cell['blocked'] ? '#FAE9E7' : '#fff') }};color:{{ $selectedDate === $cell['date'] ? '#fff' : '#13141C' }};cursor:pointer;font-size:12px;font-weight:600;"
                                        wire:click="selectDay('{{ $cell['date'] }}')"
                                        wire:key="cal-{{ $cell['date'] }}">
                                    {{ FormatHelper::faNum($cell['jday']) }}
                                    @if($cell['count'] > 0)
                                        <span style="position:absolute;bottom:3px;left:50%;transform:translateX(-50%);font-size:9px;background:#93B029;color:#fff;border-radius:99px;padding:0 5px;line-height:1.5;">{{ FormatHelper::faNum($cell['count']) }}</span>
                                    @endif
                                    @if($cell['blocked'])
                                        <span style="position:absolute;top:2px;inset-inline-end:3px;font-size:8px;color:#AD443C;"><i class="fas fa-ban"></i></span>
                                    @endif
                                    @if($cell['isToday'] && $selectedDate !== $cell['date'])
                                        <span style="position:absolute;bottom:4px;left:50%;transform:translateX(-50%);width:4px;height:4px;border-radius:99px;background:#93B029;"></span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    @endforeach
                </div>
            </div>
        </div>

        {{-- جزئیات روز انتخابی --}}
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="far fa-calendar"></i> {{ $this->selectedDateJalali }}</div>
                    <p class="kp-panel__sub">جلسات ثبت‌شده و ساعت‌های آزاد این روز</p>
                </div>
                <div style="display:flex;gap:6px;">
                    @php $isBlocked = \Packages\Consultation\Models\ConsultationBlockedSlot::query()->whereDate('date', $selectedDate)->exists(); @endphp
                    @if(!$isBlocked)
                        <button type="button" wire:click="blockDay" wire:confirm="مسدود کردن کل این روز؟" class="btn-kp-ghost btn-kp-sm" style="font-size:11px;">مسدودسازی روز</button>
                    @else
                        <button type="button" wire:click="unblockDay" class="btn-kp-ghost btn-kp-sm" style="font-size:11px;">حذف مسدودسازی</button>
                    @endif
                </div>
            </header>
            <div class="kp-panel__body" style="padding-top:10px;">
                @if($dayClosed)
                    <div class="kp-mini-empty"><i class="fas fa-calendar-xmark"></i><span>{{ $dayClosedReason ?? 'این روز مسدود است.' }}</span></div>
                @endif

                @forelse($dayReservations as $res)
                    <div style="display:flex;align-items:center;gap:9px;padding:9px 0;border-bottom:1px dashed #EFF2EF;">
                        <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#DCE9E3;color:#042530;font-size:11px;font-weight:700;">{{ FormatHelper::initialLetter($res['first_name']) }}</span>
                        <span style="flex:1;min-width:0;">
                            <a href="{{ route('consultation.admin.reservations.show', ['reservation' => $res['id']]) }}" style="font-size:12px;font-weight:700;color:#076E57;text-decoration:none;">{{ $res['first_name'].' '.$res['last_name'] }}</a>
                            <span style="display:block;font-size:10.5px;color:#758078;">{{ \Illuminate\Support\Str::limit(collect($res['topics'])->pluck('title_snapshot')->implode('، '), 40) }} — {{ FormatHelper::faNum($res['starts_at'] ? substr($res['starts_at'], 11, 5) : '') }}</span>
                        </span>
                    </div>
                @empty
                    @if(!$dayClosed)
                        <div class="kp-mini-empty" style="padding:16px;"><i class="far fa-calendar"></i><span>جلسه‌ای برای این روز ثبت نشده است.</span></div>
                    @endif
                @endforelse

                @if(!$dayClosed && count($daySlots) > 0)
                    <div style="margin-top:12px;">
                        <div style="font-size:11.5px;font-weight:700;color:#758078;margin-bottom:8px;">ساعت‌های آزاد (گام {{ FormatHelper::faNum(\Packages\Consultation\Services\ConsultationSettings::slotMinutes()) }} دقیقه — بر اساس مدت ۳۰ دقیقه‌ای):</div>
                        <div style="display:flex;flex-wrap:wrap;gap:5px;">
                            @foreach(array_slice($daySlots, 0, 14) as $slot)
                                <button type="button" wire:click="openManualForm('{{ $slot['start'] }}')" class="badge-kp badge-kp-info" style="cursor:pointer;direction:ltr;">{{ $slot['start'] }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- فرم ثبت دستی --}}
    @if($showManualForm)
        <div class="kp-modal-overlay" wire:click.self="$set('showManualForm', false)">
            <div class="kp-modal" style="max-width:600px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">ثبت دستی جلسه — {{ $this->selectedDateJalali }} ساعت {{ FormatHelper::faNum($manual_slot) }}</h5>
                    <button type="button" wire:click="$set('showManualForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit.prevent="saveManual" class="p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label">نام <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="manual_first_name" class="input-kp">
                            @error('manual_first_name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">نام خانوادگی <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="manual_last_name" class="input-kp">
                            @error('manual_last_name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">موبایل <span class="text-red-500">*</span></label>
                            <input type="tel" wire:model="manual_mobile" class="input-kp" style="direction:ltr;">
                            @error('manual_mobile') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">نوع برگزاری</label>
                            <select wire:model="manual_type_key" class="input-kp select-kp">
                                @foreach($meetingTypes as $type)
                                    <option value="{{ $type->key }}">{{ $type->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">مدت جلسه <span class="text-red-500">*</span></label>
                            <select wire:model="manual_duration_id" wire:change.updated="updatedManualDurationId" class="input-kp select-kp">
                                <option value="">—</option>
                                @foreach($durations as $duration)
                                    <option value="{{ $duration->id }}">{{ FormatHelper::faNum($duration->minutes) }} دقیقه</option>
                                @endforeach
                            </select>
                            @error('manual_duration_id') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">ساعت <span class="text-red-500">*</span></label>
                            <select wire:model="manual_slot" class="input-kp select-kp" style="direction:ltr;">
                                <option value="">—</option>
                                @foreach($daySlots as $slot)
                                    <option value="{{ $slot['start'] }}">{{ $slot['start'] }}</option>
                                @endforeach
                            </select>
                            @error('manual_slot') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">موضوعات <span class="text-red-500">*</span></label>
                            <select wire:model="manual_topic_ids" class="input-kp select-kp" multiple style="height:80px;">
                                @foreach($topics as $topic)
                                    <option value="{{ $topic->id }}">{{ $topic->title }}</option>
                                @endforeach
                            </select>
                            @error('manual_topic_ids') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">یادداشت داخلی</label>
                            <textarea wire:model="manual_note" rows="2" class="input-kp"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="$set('showManualForm', false)" class="btn-kp-ghost">انصراف</button>
                        <button type="submit" class="btn-kp-primary">ثبت جلسه</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
