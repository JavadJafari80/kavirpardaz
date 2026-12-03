@php use App\Helpers\FormatHelper; @endphp

<div class="kp-dash">
    @include('livewire.admin.consultation.partials.page-header', [
        'title' => 'رزروها و درخواست‌ها',
        'subtitle' => 'فهرست رزروهای مشاوره با جستجو و فیلتر وضعیت، نوع برگزاری و تاریخ',
    ])

    <div class="kp-panel">
        <div class="kp-panel__body" style="padding-top:16px;">
            <div style="display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr 1fr;gap:10px;margin-bottom:14px;">
                <div>
                    <label class="form-label">جستجو</label>
                    <input type="text" wire:model.live.debounce.400ms="search" placeholder="شماره رزرو، نام، موبایل…" class="input-kp">
                </div>
                <div>
                    <label class="form-label">وضعیت</label>
                    <select wire:model="statusFilter" class="input-kp select-kp">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">نوع برگزاری</label>
                    <select wire:model="typeFilter" class="input-kp select-kp">
                        <option value="">همه انواع</option>
                        @foreach($meetingTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">از تاریخ</label>
                    <input type="date" wire:model="dateFrom" class="input-kp" style="direction:ltr;">
                </div>
                <div>
                    <label class="form-label">تا تاریخ</label>
                    <input type="date" wire:model="dateTo" class="input-kp" style="direction:ltr;">
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr><th>شماره رزرو</th><th>مشتری</th><th>موضوعات</th><th>نوع</th><th>زمان</th><th>مبلغ</th><th>وضعیت</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse($reservations as $reservation)
                        @php
                            $badgeMap = [
                                'pending_payment' => 'badge-kp-warning',
                                'confirmed' => 'badge-kp-success',
                                'in_progress' => 'badge-kp-info',
                                'completed' => 'badge-kp-info',
                                'cancelled' => 'badge-kp-danger',
                                'no_show' => 'badge-kp-danger',
                                'refunded' => 'badge-kp-neutral',
                                'expired' => 'badge-kp-neutral',
                            ];
                        @endphp
                        <tr>
                            <td><a href="{{ route('consultation.admin.reservations.show', $reservation) }}" class="kp-order-link">{{ $reservation->reservation_number }}</a></td>
                            <td>
                                <div class="kp-customer-cell">
                                    <span class="kp-customer-cell__avatar">{{ FormatHelper::initialLetter($reservation->fullName()) }}</span>
                                    <span>
                                        <span class="kp-customer-cell__name">{{ $reservation->fullName() }}</span>
                                        <span class="kp-customer-cell__sub" style="direction:ltr;display:block;text-align:right;">{{ FormatHelper::faNum($reservation->mobile) }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="kp-product-cell-dash">{{ \Illuminate\Support\Str::limit($reservation->topics->pluck('title_snapshot')->implode('، '), 42) }}</span></td>
                            <td>{{ $reservation->meetingType?->title ?? '—' }}</td>
                            <td style="white-space:nowrap;">{{ FormatHelper::faDate($reservation->starts_at) }}<br><span style="font-size:10px;color:#758078;">ساعت {{ FormatHelper::faNum($reservation->starts_at->format('H:i')) }}</span></td>
                            <td><span class="kp-cell-num">{{ FormatHelper::faMoney($reservation->amount_total) }}</span></td>
                            <td><span class="badge-kp {{ $badgeMap[$reservation->status] ?? 'badge-kp-neutral' }}">{{ $statuses[$reservation->status] ?? $reservation->status }}</span></td>
                            <td>
                                <div class="kp-row-actions">
                                    @if(in_array($reservation->status, ['pending_payment', 'confirmed']))
                                        <button type="button" wire:click="cancelReservation({{ $reservation->id }})" wire:confirm="لغو این رزرو؟" class="kp-icon-btn kp-icon-btn--delete" title="لغو"><i class="fas fa-ban"></i></button>
                                    @endif
                                    @if($reservation->status === 'confirmed')
                                        <button type="button" wire:click="markNoShow({{ $reservation->id }})" class="kp-icon-btn kp-icon-btn--toggle" title="عدم حضور"><i class="fas fa-user-slash"></i></button>
                                    @endif
                                    <a href="{{ route('consultation.admin.reservations.show', $reservation) }}" class="kp-icon-btn kp-icon-btn--toggle" title="جزئیات"><i class="far fa-eye"></i></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="kp-mini-empty"><i class="far fa-calendar-check"></i><span>رزروی یافت نشد.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top:14px;">
                {{ $reservations->links('vendor.pagination.kpa') }}
            </div>
        </div>
    </div>
</div>
