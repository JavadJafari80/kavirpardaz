@php
    use App\Helpers\FormatHelper;
    $subjects = ['course' => 'دوره', 'module' => 'ماژول', 'chapter' => 'فصل', 'video' => 'ویدئو', 'bundle' => 'مجموعه'];
@endphp
<div class="kp-dash">
    @section('title', 'دسترسی آموزش')
    @include('education::admin.partials.page-header', [
        'title' => 'مدیریت دسترسی آموزش',
        'subtitle' => 'اعطای مجوز شخصی، لغو و همگام‌سازی خرید نرم‌افزار',
    ])

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-key"></i> اعطای دسترسی</div>
            </header>
            <div class="kp-panel__body">
                <label class="form-label">جستجوی کاربر</label>
                <input class="input-kp" wire:model.live.debounce.400ms="search" placeholder="نام، موبایل یا ایمیل">
                @if ($search !== '')
                    <div style="margin-top:8px;display:flex;flex-direction:column;gap:6px;">
                        @forelse ($users as $user)
                            <button type="button" class="btn-kp-ghost btn-kp-sm" style="justify-content:flex-start;" wire:click="$set('userId', {{ $user->id }})">{{ $user->name }} — {{ $user->phone }}</button>
                        @empty
                            <p class="kp-panel__sub">کاربری پیدا نشد.</p>
                        @endforelse
                    </div>
                @endif
                <form wire:submit="grant" style="margin-top:14px;">
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="form-label">شناسه کاربر <span class="text-red-500">*</span></label>
                            <input class="input-kp text-right @error('userId') field-error @enderror" type="number" wire:model="userId">
                            @error('userId')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label">نوع موضوع</label>
                            <select class="input-kp select-kp" wire:model="subjectType">
                                @foreach ($subjects as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label">شناسه موضوع <span class="text-red-500">*</span></label>
                            <input class="input-kp text-right @error('subjectId') field-error @enderror" type="number" wire:model="subjectId">
                            @error('subjectId')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label">پایان اعتبار</label>
                            <x-jalali-picker time class="input-kp" wire:model="endsAt" />
                        </div>
                        <div>
                            <label class="form-label">دلیل <span class="text-red-500">*</span></label>
                            <textarea class="input-kp @error('reason') field-error @enderror" rows="2" wire:model="reason" placeholder="دلیل اعطا یا لغو"></textarea>
                            @error('reason')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div style="display:flex;gap:14px;">
                            <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="canStream"> <span style="font-size:12px;">پخش</span></label>
                            <label class="ios-switch" style="display:flex;align-items:center;gap:8px;"><input type="checkbox" wire:model="canDownload"> <span style="font-size:12px;">دانلود</span></label>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
                        <button class="btn-kp-primary" type="submit">اعطای دسترسی</button>
                    </div>
                </form>
                <button type="button" class="btn-kp-outline" style="margin-top:12px;width:100%;" wire:click="syncSoftware">همگام‌سازی خریدهای نرم‌افزار</button>
            </div>
        </div>

        <div class="kp-panel lg:col-span-2">
            <header class="kp-panel__head">
                <div class="kp-panel__title"><i class="fas fa-user-check"></i> مجوزها <span class="count-pill">{{ FormatHelper::faNum($grants->total()) }}</span></div>
            </header>
            @if ($grants->isEmpty())
                <div class="kp-mini-empty"><i class="fas fa-key"></i><span>مجوزی ثبت نشده است.</span></div>
            @else
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead><tr><th>کاربر</th><th>موضوع</th><th>منبع</th><th>وضعیت</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($grants as $grant)
                                <tr wire:key="grant-{{ $grant->id }}">
                                    <td>
                                        <span style="font-weight:600;">{{ $grant->user?->name ?? '—' }}</span>
                                        @if ($grant->user?->phone)<span class="kp-product-cell-dash" style="display:block;" dir="ltr">{{ $grant->user->phone }}</span>@endif
                                    </td>
                                    <td>{{ $subjects[$grant->subject_type] ?? $grant->subject_type }} #{{ FormatHelper::faNum($grant->subject_id) }}</td>
                                    <td>{{ $grant->sourceLabel() }}</td>
                                    <td>
                                        <span class="badge-kp {{ $grant->isActive() ? 'badge-kp-success' : 'badge-kp-neutral' }}">{{ $grant->isActive() ? 'فعال' : 'لغو یا منقضی' }}</span>
                                        @if ($grant->ends_at)<span class="kp-product-cell-dash" style="display:block;">تا {{ fa_datetime($grant->ends_at) }}</span>@endif
                                    </td>
                                    <td>
                                        @if (! $grant->revoked_at)
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="revoke({{ $grant->id }})" wire:confirm="این مجوز لغو شود؟ دلیل را در فرم بنویسید." title="لغو"><i class="fas fa-ban"></i></button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="kp-panel__body" style="padding-top:12px;">{{ $grants->links() }}</div>
            @endif
        </div>
    </div>
</div>
