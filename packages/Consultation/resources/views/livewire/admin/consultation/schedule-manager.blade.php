@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'برنامه کاری و ظرفیت',
        'subtitle' => 'بازه‌های کاری هفتگی، ظرفیت هم‌زمان، فاصله بین جلسات، تعطیلات و مسدودسازی',
        'actions' => '<button type="button" wire:click="openBlockCreate" class="btn-kp-gold btn-kp-sm"><i class="fas fa-ban"></i> مسدودسازی / تعطیلی</button>',
    ])

    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-clock"></i> بازه‌های کاری هفتگی</div>
                <p class="kp-panel__sub">چند بازه مستقل برای هر روز (مثلاً صبح و بعدازظهر با فاصله استراحت)</p>
            </div>
        </header>
        <div class="kp-panel__body" style="padding-top:14px;">
            @foreach([6, 0, 1, 2, 3, 4, 5] as $day)
                @php $dayHours = $hoursByDay->get($day, collect()); @endphp
                <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px dashed #EFF2EF;flex-wrap:wrap;">
                    <div style="min-width:80px;font-size:12.5px;font-weight:800;color:{{ $day == 5 ? '#AD443C' : '#13141C' }};">
                        {{ $dayLabels[$day] }}
                        @if($day == 5)
                            <span style="font-size:9.5px;color:#758078;font-weight:500;">(پیش‌فرض تعطیل)</span>
                        @endif
                    </div>
                    <div style="display:flex;gap:7px;flex-wrap:wrap;flex:1;">
                        @forelse($dayHours as $hour)
                            <span class="badge-kp {{ $hour->is_active ? 'badge-kp-success' : 'badge-kp-neutral' }}" style="direction:ltr;">
                                {{ $hour->start_time }}–{{ $hour->end_time }} · ظرفیت {{ FormatHelper::faNum($hour->capacity) }} · فاصله {{ FormatHelper::faNum($hour->buffer_minutes) }}د
                            </span>
                        @empty
                            <span style="font-size:11px;color:#9AA69D;">بازه‌ای تعریف نشده — این روز تعطیل است</span>
                        @endforelse
                    </div>
                    <div style="display:flex;gap:6px;">
                        <button type="button" wire:click="openHourCreate({{ $day }})" class="btn-kp-ghost btn-kp-sm" style="padding:5px 10px;font-size:11px;">+ بازه</button>
                        @forelse($dayHours as $hour)
                            <button type="button" wire:click="editHour({{ $hour->id }})" class="kp-icon-btn kp-icon-btn--edit" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                            <button type="button" wire:click="deleteHour({{ $hour->id }})" wire:confirm="حذف این بازه کاری؟" class="kp-icon-btn kp-icon-btn--delete" title="حذف"><i class="far fa-trash-can"></i></button>
                        @empty
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="kp-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-ban"></i> تعطیلات و زمان‌های مسدود</div>
                <p class="kp-panel__sub">تاریخ‌های مسدود، تعطیلات مناسبتی و مرخصی مشاور</p>
            </div>
        </header>
        <div class="kp-panel__body" style="padding-top:6px;">
            @if($blocked->isEmpty())
                <div class="kp-mini-empty"><i class="far fa-calendar"></i><span>مسدودسازی‌ای ثبت نشده است.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>نوع</th><th>تاریخ</th><th>بازه</th><th>علت</th><th></th></tr></thead>
                        <tbody>
                        @foreach($blocked as $slot)
                            <tr>
                                <td><span class="badge-kp {{ ['holiday' => 'badge-kp-gold', 'block' => 'badge-kp-danger', 'leave' => 'badge-kp-info'][$slot->kind] ?? 'badge-kp-neutral' }}">{{ \Packages\Consultation\Models\ConsultationBlockedSlot::KINDS[$slot->kind] ?? $slot->kind }}</span></td>
                                <td>{{ FormatHelper::faDate($slot->date) }}</td>
                                <td style="direction:ltr;text-align:right;">{{ $slot->start_time ? $slot->start_time.'–'.$slot->end_time : 'کل روز' }}</td>
                                <td style="color:#758078;">{{ $slot->reason ?? '—' }}</td>
                                <td>
                                    <button type="button" wire:click="deleteBlock({{ $slot->id }})" class="kp-icon-btn kp-icon-btn--delete" title="حذف"><i class="far fa-trash-can"></i></button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- فرم بازه کاری --}}
    @if($showHourForm)
        <div class="kp-modal-overlay" wire:click.self="$set('showHourForm', false)">
            <div class="kp-modal" style="max-width:460px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $editingHourId ? 'ویرایش بازه کاری' : 'بازه کاری جدید' }}</h5>
                    <button type="button" wire:click="$set('showHourForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit.prevent="saveHour" class="p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label">روز هفته</label>
                            <select wire:model="day_of_week" class="input-kp select-kp">
                                @foreach($dayLabels as $i => $label)
                                    <option value="{{ $i }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">ظرفیت هم‌زمان</label>
                            <input type="number" wire:model="capacity" min="1" max="50" class="input-kp text-right">
                        </div>
                        <div>
                            <label class="form-label">از ساعت <span class="text-red-500">*</span></label>
                            <input type="time" wire:model="start_time" class="input-kp" style="direction:ltr;">
                        </div>
                        <div>
                            <label class="form-label">تا ساعت <span class="text-red-500">*</span></label>
                            <input type="time" wire:model="end_time" class="input-kp" style="direction:ltr;">
                            @error('end_time') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">فاصله بین جلسات (دقیقه)</label>
                            <input type="number" wire:model="buffer_minutes" min="0" max="120" class="input-kp text-right">
                        </div>
                        <div>
                            <label class="form-label">یادداشت</label>
                            <input type="text" wire:model="hour_note" class="input-kp">
                        </div>
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;">
                            <input type="checkbox" wire:model="hour_active"> فعال
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="$set('showHourForm', false)" class="btn-kp-ghost">انصراف</button>
                        <button type="submit" class="btn-kp-primary">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- فرم مسدودسازی --}}
    @if($showBlockForm)
        <div class="kp-modal-overlay" wire:click.self="$set('showBlockForm', false)">
            <div class="kp-modal" style="max-width:460px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">مسدودسازی / تعطیلی</h5>
                    <button type="button" wire:click="$set('showBlockForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit.prevent="saveBlock" class="p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label">نوع</label>
                            <select wire:model="block_kind" class="input-kp select-kp">
                                <option value="block">مسدودسازی</option>
                                <option value="holiday">تعطیل رسمی</option>
                                <option value="leave">مرخصی مشاور</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">تاریخ (میلادی) <span class="text-red-500">*</span></label>
                            <input type="date" wire:model="block_date" class="input-kp" style="direction:ltr;">
                            @error('block_date') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">از ساعت (خالی = کل روز)</label>
                            <input type="time" wire:model="block_start_time" class="input-kp" style="direction:ltr;">
                        </div>
                        <div>
                            <label class="form-label">تا ساعت</label>
                            <input type="time" wire:model="block_end_time" class="input-kp" style="direction:ltr;">
                            @error('block_end_time') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="form-label">علت</label>
                            <input type="text" wire:model="block_reason" class="input-kp">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="$set('showBlockForm', false)" class="btn-kp-ghost">انصراف</button>
                        <button type="submit" class="btn-kp-primary">ثبت مسدودسازی</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
