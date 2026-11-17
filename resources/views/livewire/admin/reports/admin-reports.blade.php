@php
    use App\Helpers\FormatHelper;
@endphp

<div class="kp-dash">
    <section class="kp-dash-welcome">
        <div>
            <span class="kp-dash-welcome__date">
                <i class="far fa-calendar"></i>
                {{ $steps[0]['label'] }} تا {{ $steps[count($steps)-1]['label'] }}
            </span>
            <h2 class="kp-dash-welcome__title">گزارش‌ها و تحلیل‌ها</h2>
            <div class="kp-dash-welcome__brief">
                <span>فروش پرداخت‌شده: <strong>{{ FormatHelper::faMoneyCompact($salesTotals['paid']) }}</strong></span>
                <span class="dot"></span>
                <span>دریافتی درگاه: <strong>{{ FormatHelper::faMoneyCompact($salesTotals['collected']) }}</strong></span>
                <span class="dot"></span>
                <span>مطالبات باز: <strong>{{ FormatHelper::faMoneyCompact($salesTotals['receivables']) }}</strong></span>
            </div>
        </div>
        <div class="kp-dash-welcome__actions">
            <div class="kp-chart-range">
                @foreach([3 => '۳ ماه', 6 => '۶ ماه', 12 => '۱۲ ماه'] as $months => $label)
                    <button type="button" class="{{ $periodMonths === $months ? 'is-active' : '' }}" wire:click="$set('periodMonths', {{ $months }})">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </section>

    <div class="kp-panel">
        <nav class="kp-tabs">
            <button type="button" wire:click="changeTab('sales')" class="{{ $activeTab === 'sales' ? 'is-active' : '' }}">گزارش فروش</button>
            <button type="button" wire:click="changeTab('orders')" class="{{ $activeTab === 'orders' ? 'is-active' : '' }}">گزارش سفارش‌ها</button>
            <button type="button" wire:click="changeTab('products')" class="{{ $activeTab === 'products' ? 'is-active' : '' }}">گزارش محصولات</button>
            <button type="button" wire:click="changeTab('customers')" class="{{ $activeTab === 'customers' ? 'is-active' : '' }}">گزارش مشتریان</button>
            <button type="button" wire:click="changeTab('staff')" class="{{ $activeTab === 'staff' ? 'is-active' : '' }}">عملکرد کارشناسان</button>
        </nav>

        {{-- ---------- گزارش فروش ---------- --}}
        @if($activeTab === 'sales')
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr>
                        <th>ماه</th>
                        <th>سفارش‌های پرداخت‌شده</th>
                        <th>فروش پرداخت‌شده</th>
                        <th>کل فروش ثبت‌شده</th>
                        <th>دریافتی از درگاه</th>
                        <th>نسبت تحقق</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($salesRows as $row)
                        <tr>
                            <td style="font-weight:700;">{{ $row['label'] }}</td>
                            <td>{{ FormatHelper::faNum($row['count']) }}</td>
                            <td><span class="kp-cell-num">{{ FormatHelper::faMoney($row['paid']) }}</span></td>
                            <td>{{ FormatHelper::faMoney($row['booked']) }}</td>
                            <td>{{ FormatHelper::faMoney($row['collected']) }}</td>
                            <td>
                                @if($row['booked'] > 0)
                                    @php $progress = round(($row['paid'] / $row['booked']) * 100); @endphp
                                    <span class="badge-kp {{ $progress >= 70 ? 'badge-kp-success' : ($progress >= 40 ? 'badge-kp-gold' : 'badge-kp-danger') }}">{{ FormatHelper::faPercent($progress, 0) }}</span>
                                @else
                                    <span style="color:#758078;">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="kp-mini-empty"><i class="far fa-chart-bar"></i><span>داده‌ای برای این بازه ثبت نشده است.</span></div></td></tr>
                    @endforelse
                    </tbody>
                    @if(count($salesRows) > 0)
                        <tfoot>
                        <tr style="background:#FAFBF9;font-weight:700;">
                            <td>جمع کل</td>
                            <td>{{ FormatHelper::faNum(array_sum(array_column($salesRows, 'count'))) }}</td>
                            <td>{{ FormatHelper::faMoney($salesTotals['paid']) }}</td>
                            <td>{{ FormatHelper::faMoney($salesTotals['booked']) }}</td>
                            <td>{{ FormatHelper::faMoney($salesTotals['collected']) }}</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif

        {{-- ---------- گزارش سفارش‌ها ---------- --}}
        @if($activeTab === 'orders')
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr>
                        <th>ماه</th>
                        <th>کل سفارش‌ها</th>
                        @foreach($orderRows[0]['statuses'] ?? [] as $status)
                            <th>{{ $status['label'] }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($orderRows as $row)
                        <tr>
                            <td style="font-weight:700;">{{ $row['label'] }}</td>
                            <td><b>{{ FormatHelper::faNum($row['total']) }}</b></td>
                            @foreach($row['statuses'] as $status)
                                <td>
                                    @if($status['count'] > 0)
                                        {{ FormatHelper::faNum($status['count']) }}
                                    @else
                                        <span style="color:#B9C4BC;">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="kp-mini-empty"><i class="fas fa-cart-shopping"></i><span>سفارشی در این بازه ثبت نشده است.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding:14px 20px 18px;">
                <div style="font-size:12px;font-weight:700;color:#758078;margin-bottom:10px;">توزیع وضعیت کل سفارش‌ها</div>
                <div class="kp-cell-badges">
                    @foreach($orderStatuses as $status)
                        @if($status['count'] > 0)
                            <span class="badge-kp badge-kp-neutral">{{ $status['label'] }}: <b>{{ FormatHelper::faNum($status['count']) }}</b></span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ---------- گزارش محصولات ---------- --}}
        @if($activeTab === 'products')
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>محصول</th>
                        <th>SKU</th>
                        <th>تعداد</th>
                        <th>سفارش‌ها</th>
                        <th>درآمد</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($productRows as $i => $row)
                        <tr>
                            <td style="color:#758078;">{{ FormatHelper::faNum($i + 1) }}</td>
                            <td style="font-weight:600;">{{ $row->name }}</td>
                            <td style="color:#758078;direction:ltr;">{{ $row->sku ?: '—' }}</td>
                            <td>{{ FormatHelper::faNum($row->quantity) }}</td>
                            <td>{{ FormatHelper::faNum($row->orders_count) }}</td>
                            <td><span class="kp-cell-num">{{ FormatHelper::faMoney($row->revenue) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="kp-mini-empty"><i class="fas fa-box-open"></i><span>فروش پرداخت‌شده‌ای برای محصولات در این بازه ثبت نشده است.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        {{-- ---------- گزارش مشتریان ---------- --}}
        @if($activeTab === 'customers')
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr>
                        <th>ماه</th>
                        <th>مشتریان جدید</th>
                        <th>با سفارش ثبت‌شده</th>
                        <th>سرنخ‌های جدید</th>
                        <th>تبدیل‌شده</th>
                        <th>مردود</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($customerRows as $i => $row)
                        <tr>
                            <td style="font-weight:700;">{{ $row['label'] }}</td>
                            <td>{{ FormatHelper::faNum($row['new']) }}</td>
                            <td>{{ FormatHelper::faNum($row['withOrders']) }}</td>
                            <td>{{ FormatHelper::faNum($leadRows[$i]['total'] ?? 0) }}</td>
                            <td>{{ FormatHelper::faNum($leadRows[$i]['converted'] ?? 0) }}</td>
                            <td>{{ FormatHelper::faNum($leadRows[$i]['lost'] ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="kp-mini-empty"><i class="far fa-user"></i><span>داده‌ای برای این بازه ثبت نشده است.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px 18px;">
                <div style="font-size:12px;font-weight:700;color:#758078;margin-bottom:12px;">مشتریان برتر بر اساس مبلغ خرید</div>
                <div style="overflow-x:auto;">
                    <table class="kp-today-table">
                        <thead>
                        <tr><th>مشتری</th><th>نوع</th><th>تعداد سفارش</th><th>مجموع خرید</th></tr>
                        </thead>
                        <tbody>
                        @forelse($topCustomers as $customer)
                            <tr>
                                <td>
                                    <div class="kp-customer-cell">
                                        <span class="kp-customer-cell__avatar">{{ FormatHelper::initialLetter($customer->full_name) }}</span>
                                        <span class="kp-customer-cell__name">{{ $customer->full_name }}</span>
                                    </div>
                                </td>
                                <td>{{ ['individual' => 'حقیقی', 'company' => 'حقوقی', 'business' => 'کسب‌وکار'][$customer->type] ?? '—' }}</td>
                                <td>{{ FormatHelper::faNum($customer->orders_count) }}</td>
                                <td><span class="kp-cell-num">{{ FormatHelper::faMoney($customer->purchases_sum) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="color:#758078;">مشتری‌ای ثبت نشده است.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ---------- عملکرد کارشناسان ---------- --}}
        @if($activeTab === 'staff')
            <div style="overflow-x:auto;">
                <table class="kp-today-table">
                    <thead>
                    <tr>
                        <th>کارشناس</th>
                        <th>نقش</th>
                        <th>سرنخ‌های تخصیص‌یافته</th>
                        <th>مشتریان</th>
                        <th>سفارش‌ها</th>
                        <th>فروش پرداخت‌شده</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($staffRows as $row)
                        <tr>
                            <td>
                                <div class="kp-customer-cell">
                                    <span class="kp-customer-cell__avatar">{{ FormatHelper::initialLetter($row['name']) }}</span>
                                    <span class="kp-customer-cell__name">{{ $row['name'] }}</span>
                                </div>
                            </td>
                            <td style="color:#758078;">{{ $row['roles'] ?: '—' }}</td>
                            <td>{{ FormatHelper::faNum($row['leads']) }}</td>
                            <td>{{ FormatHelper::faNum($row['customers']) }}</td>
                            <td>{{ FormatHelper::faNum($row['orders']) }}</td>
                            <td><span class="kp-cell-num">{{ FormatHelper::faMoney($row['paidSales']) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="kp-mini-empty"><i class="far fa-id-badge"></i><span>کارشناس فروشی تعریف نشده است.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
