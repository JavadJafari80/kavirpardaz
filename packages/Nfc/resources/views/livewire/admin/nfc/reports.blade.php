@php use App\Helpers\FormatHelper; @endphp
@section('title', 'گزارش کارت‌های هوشمند | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'گزارش‌های آماری'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">گزارش‌های آماری</h4>
                <p class="kp-page-subtitle">بازدید و پرداخت موفق هر کارت</p>
            </div>
        </div>
        <div class="p-4">
            @if ($cards->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-chart-line empty-icon"></i>
                    <h3>کارتی برای گزارش نیست</h3>
                    <p>پس از ایجاد کارت، آمار بازدید و پرداخت اینجا نمایش داده می‌شود.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>کارت</th>
                                <th>بازدید</th>
                                <th>پرداخت موفق</th>
                                <th>مبلغ</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cards as $card)
                                <tr>
                                    <td>
                                        <div class="kp-cell-title">{{ $card->admin_title }}</div>
                                        <span class="kp-cell-sub" dir="ltr">{{ $card->code }}</span>
                                    </td>
                                    <td class="kp-cell-num">{{ FormatHelper::faNum($card->visits_count) }}</td>
                                    <td class="kp-cell-num">{{ FormatHelper::faNum($card->success_count) }}</td>
                                    <td class="kp-cell-num">{{ FormatHelper::faMoney($card->success_sum ?? 0) }}</td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <a class="kp-icon-btn kp-icon-btn--view" href="{{ route('nfc.admin.cards.show', $card) }}" title="گزارش کارت" aria-label="گزارش کارت">
                                                <i class="fas fa-chart-line"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
