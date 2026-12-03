@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'تعرفه‌ها و قوانین قیمت‌گذاری',
        'subtitle' => 'قیمت پایه (ترکیبی/مدت/نوع/موضوع)، هزینه اضافه موضوعات، تخفیف‌ها و اولویت قوانین',
        'actions' => '<div style="display:flex;gap:6px;">
            <button type="button" wire:click="openCreate(\'duration\')" class="btn-kp-outline btn-kp-sm">قانون مدت</button>
            <button type="button" wire:click="openCreate(\'meeting_type\')" class="btn-kp-outline btn-kp-sm">قانون نوع</button>
            <button type="button" wire:click="openCreate(\'topic\')" class="btn-kp-outline btn-kp-sm">قانون موضوع</button>
            <button type="button" wire:click="openCreate(\'combo\')" class="btn-kp-outline btn-kp-sm">قانون ترکیبی</button>
            <button type="button" wire:click="openCreate(\'topic_surcharge\')" class="btn-kp-outline btn-kp-sm">هزینه اضافه</button>
            <button type="button" wire:click="openCreate(\'discount\')" class="btn-kp-gold btn-kp-sm">تخفیف</button>
        </div>',
    ])

    {{-- پیش‌نمایش محاسبه --}}
    <div class="kp-panel" style="margin-bottom:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-calculator"></i> پیش‌نمایش محاسبه قیمت</div>
                <p class="kp-panel__sub">ترکیب دلخواه را تست کنید تا خروجی موتور قیمت‌گذاری و قانون انتخاب‌شده را ببینید</p>
            </div>
        </header>
        <div class="kp-panel__body">
            <div style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:10px;align-items:end;">
                <div>
                    <label class="form-label">موضوعات</label>
                    <select wire:model="preview_topic_ids" class="input-kp select-kp" multiple style="height:74px;">
                        @foreach($topics as $topic)
                            <option value="{{ $topic->id }}">{{ $topic->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">نوع برگزاری</label>
                    <select wire:model="preview_type_key" class="input-kp select-kp">
                        <option value="">—</option>
                        @foreach($meetingTypes as $type)
                            <option value="{{ $type->key }}">{{ $type->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">مدت</label>
                    <select wire:model="preview_duration_id" class="input-kp select-kp">
                        <option value="">—</option>
                        @foreach($durations as $duration)
                            <option value="{{ $duration->id }}">{{ FormatHelper::faNum($duration->minutes) }} دقیقه</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" wire:click="runPreview" class="btn-kp-primary btn-kp-sm">محاسبه</button>
            </div>

            @if($preview_error)
                <div class="kp-flash-item error" style="margin-top:12px;">{{ $preview_error }}</div>
            @elseif($preview)
                <div style="margin-top:14px;border:1px solid var(--kp-border,#E6EBE7);border-radius:11px;overflow:hidden;">
                    <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;">
                        <span style="color:#758078;">قیمت پایه — {{ $preview['base_rule'] ?? '—' }}</span>
                        <b>{{ FormatHelper::faMoney($preview['base']) }}</b>
                    </div>
                    @foreach($preview['surcharges'] as $surcharge)
                        <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;">
                            <span style="color:#758078;">{{ $surcharge['title'] }}</span>
                            <b>{{ FormatHelper::faMoney($surcharge['amount']) }}</b>
                        </div>
                    @endforeach
                    @foreach($preview['discounts'] as $discount)
                        <div style="display:flex;justify-content:space-between;padding:10px 14px;font-size:12px;border-bottom:1px solid #E6EBE7;color:#267152;">
                            <span>{{ $discount['title'] }}</span>
                            <b>-{{ FormatHelper::faMoney($discount['amount']) }}</b>
                        </div>
                    @endforeach
                    <div style="display:flex;justify-content:space-between;padding:12px 14px;font-size:13px;background:#042530;color:#fff;">
                        <span style="color:rgba(255,255,255,.75);">مبلغ نهایی</span>
                        <b>{{ FormatHelper::faMoney($preview['total']) }}</b>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="kp-panel">
        <div style="overflow-x:auto;">
            <table class="kp-today-table">
                <thead>
                <tr><th>اولویت</th><th>قانون</th><th>نوع</th><th>شرایط</th><th>مبلغ</th><th>بازه</th><th>وضعیت</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($rules as $rule)
                    <tr>
                        <td>{{ FormatHelper::faNum($rule->priority) }}</td>
                        <td><span style="font-weight:600;font-size:12.5px;">{{ $rule->title }}</span></td>
                        <td><span class="badge-kp badge-kp-neutral">{{ $ruleTypes[$rule->rule_type] ?? $rule->rule_type }}</span></td>
                        <td>
                            <div class="kp-cell-badges">
                                @if($rule->match_duration_id)
                                    <span class="badge-kp badge-kp-info">{{ FormatHelper::faNum(optional($durations->firstWhere('id', $rule->match_duration_id))->minutes ?? \Packages\Consultation\Models\ConsultationDuration::find($rule->match_duration_id)?->minutes) }} دقیقه</span>
                                @endif
                                @if($rule->match_meeting_type_id)
                                    <span class="badge-kp badge-kp-info">{{ optional($meetingTypes->firstWhere('id', $rule->match_meeting_type_id))->title ?? \Packages\Consultation\Models\ConsultationMeetingType::find($rule->match_meeting_type_id)?->title }}</span>
                                @endif
                                @if($rule->match_topic_id)
                                    <span class="badge-kp badge-kp-info">{{ optional($topics->firstWhere('id', $rule->match_topic_id))->title ?? \Packages\Consultation\Models\ConsultationTopic::find($rule->match_topic_id)?->title }}</span>
                                @endif
                                @if(is_array($rule->match_topics) && count($rule->match_topics) > 0)
                                    <span class="badge-kp badge-kp-gold">{{ FormatHelper::faNum(count($rule->match_topics)) }} موضوع ترکیبی</span>
                                @endif
                                @if(!$rule->match_duration_id && !$rule->match_meeting_type_id && !$rule->match_topic_id && empty($rule->match_topics))
                                    <span style="color:#758078;font-size:11px;">بدون شرط</span>
                                @endif
                            </div>
                        </td>
                        <td><span class="kp-cell-num">{{ $rule->amount_type === 'percent' ? FormatHelper::faNum($rule->amount).'٪' : FormatHelper::faMoney($rule->amount) }}</span></td>
                        <td style="font-size:10.5px;color:#758078;white-space:nowrap;">
                            {{ $rule->effective_from ? FormatHelper::faDate($rule->effective_from) : '—' }} تا {{ $rule->effective_to ? FormatHelper::faDate($rule->effective_to) : '—' }}
                        </td>
                        <td>
                            <button type="button" wire:click="toggleActive({{ $rule->id }})" class="badge-kp {{ $rule->is_active ? 'badge-kp-success' : 'badge-kp-neutral' }}" style="cursor:pointer;">
                                {{ $rule->is_active ? 'فعال' : 'غیرفعال' }}
                            </button>
                        </td>
                        <td>
                            <div class="kp-row-actions">
                                <button type="button" wire:click="edit({{ $rule->id }})" class="kp-icon-btn kp-icon-btn--edit" title="ویرایش"><i class="far fa-pen-to-square"></i></button>
                                <button type="button" wire:click="delete({{ $rule->id }})" wire:confirm="حذف این قانون قیمت‌گذاری؟" class="kp-icon-btn kp-icon-btn--delete" title="حذف"><i class="far fa-trash-can"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="kp-mini-empty"><i class="fas fa-tags"></i><span>قانونی تعریف نشده است.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- فرم قانون --}}
    @if($showForm)
        <div class="kp-modal-overlay" wire:click.self="$set('showForm', false)">
            <div class="kp-modal" style="max-width:600px;">
                <div class="kp-modal-header">
                    <h5 class="kp-modal-title">{{ $editingId ? 'ویرایش قانون' : 'قانون جدید' }}</h5>
                    <button type="button" wire:click="$set('showForm', false)" class="kp-modal-close"><i class="fas fa-times"></i></button>
                </div>
                <form wire:submit.prevent="save" class="p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div class="md:col-span-2">
                            <label class="form-label">عنوان قانون <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="title" class="input-kp">
                            @error('title') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">نوع قانون <span class="text-red-500">*</span></label>
                            <select wire:model="rule_type" class="input-kp select-kp">
                                @foreach($ruleTypes as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">اولویت (کوچک‌تر = بالاتر)</label>
                            <input type="number" wire:model="priority" min="1" max="9999" class="input-kp text-right">
                        </div>
                        <div>
                            <label class="form-label">مبلغ (تومان یا درصد) <span class="text-red-500">*</span></label>
                            <input type="number" wire:model="amount" min="0" class="input-kp text-right">
                            @error('amount') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label">نوع مبلغ</label>
                            <select wire:model="amount_type" class="input-kp select-kp">
                                <option value="fixed">مبلغ ثابت (تومان)</option>
                                <option value="percent">درصد (برای تخفیف)</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">شرط مدت</label>
                            <select wire:model="match_duration_id" class="input-kp select-kp">
                                <option value="">بدون شرط</option>
                                @foreach($durations as $duration)
                                    <option value="{{ $duration->id }}">{{ FormatHelper::faNum($duration->minutes) }} دقیقه</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">شرط نوع برگزاری</label>
                            <select wire:model="match_meeting_type_id" class="input-kp select-kp">
                                <option value="">بدون شرط</option>
                                @foreach($meetingTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if(in_array($rule_type, ['topic', 'topic_surcharge', 'discount', 'combo']))
                            <div>
                                <label class="form-label">شرط موضوع {{ in_array($rule_type, ['topic','topic_surcharge']) ? '*' : '' }}</label>
                                <select wire:model="match_topic_id" class="input-kp select-kp">
                                    <option value="">بدون شرط</option>
                                    @foreach($topics as $topic)
                                        <option value="{{ $topic->id }}">{{ $topic->title }}</option>
                                    @endforeach
                                </select>
                                @error('match_topic_id') <p class="error-text">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        @if($rule_type === 'combo')
                            <div class="md:col-span-2">
                                <label class="form-label">ترکیب موضوعات قانون (همه این موضوعات باید انتخاب شده باشند)</label>
                                <select wire:model="match_topics" class="input-kp select-kp" multiple style="height:80px;">
                                    @foreach($topics as $topic)
                                        <option value="{{ $topic->id }}">{{ $topic->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="form-label">از تاریخ</label>
                            <input type="datetime-local" wire:model="effective_from" class="input-kp" style="direction:ltr;">
                        </div>
                        <div>
                            <label class="form-label">تا تاریخ</label>
                            <input type="datetime-local" wire:model="effective_to" class="input-kp" style="direction:ltr;">
                        </div>
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;">
                            <input type="checkbox" wire:model="is_active"> فعال
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="$set('showForm', false)" class="btn-kp-ghost">انصراف</button>
                        <button type="submit" class="btn-kp-primary">ذخیره قانون</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
