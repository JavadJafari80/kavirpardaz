@extends('admin.layouts.master')

@section('title', 'داشبورد' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

@section('content')
@php
    use App\Helpers\FormatHelper;

    $user = auth()->user();
    $greetingWord = $greeting['hour'] < 12 ? 'صبح بخیر' : ($greeting['hour'] < 18 ? 'وقت بخیر' : 'عصر بخیر');
    $userFirstName = \Illuminate\Support\Str::of($user->name ?? 'مدیر')->explode(' ')->first();
@endphp

<div class="kp-dash">

    {{-- ================= خوشامدگویی ================= --}}
    <section class="kp-dash-welcome">
        <div>
            <span class="kp-dash-welcome__date">
                <i class="far fa-calendar"></i>
                {{ $greeting['date'] }}
            </span>
            <h2 class="kp-dash-welcome__title">{{ $greetingWord }}، {{ $userFirstName }} 👋</h2>
            <div class="kp-dash-welcome__brief">
                <span><strong>{{ $greeting['todayOrders'] }}</strong> سفارش نرم‌افزار</span>
                <span class="dot"></span>
                <span><strong>{{ $greeting['todayStoreOrders'] }}</strong> سفارش سخت‌افزار</span>
                <span class="dot"></span>
                <span><strong>{{ $greeting['lowStock'] }}</strong> کم‌موجود</span>
                <span class="dot"></span>
                <span><strong>{{ $greeting['failedPayments'] }}</strong> پرداخت ناموفق</span>
            </div>
        </div>
        <div class="kp-dash-welcome__actions">
            @if($user->canAccessAdminPath('admin/crm/orders'))
                <a href="{{ route('admin.crm.orders') }}" class="btn-kp-primary btn-kp-sm">
                    <i class="fas fa-plus"></i>
                    سفارش نرم‌افزار
                </a>
            @endif
            @if($user->canAccessAdminPath('admin/store/products'))
                <a href="{{ route('store.products.create') }}" class="btn-kp-outline btn-kp-sm">
                    <i class="fas fa-microchip"></i>
                    محصول سخت‌افزار
                </a>
            @endif
            @if($user->canAccessAdminPath('admin/reports'))
                <a href="{{ route('admin.reports') }}" class="btn-kp-ghost btn-kp-sm">
                    <i class="far fa-file-lines"></i>
                    گزارش
                </a>
            @endif
        </div>
    </section>

    {{-- ================= کارت‌های آماری نرم‌افزار ================= --}}
    <div class="kp-dash-section">
        <div class="kp-dash-section__title"><i class="fas fa-laptop-code"></i> نرم‌افزار</div>
        <a href="{{ route('admin.crm.orders') }}" class="kp-dash-section__link">سفارش‌های نرم‌افزار <i class="fas fa-chevron-left" style="font-size:9px"></i></a>
    </div>
    <section class="kp-metrics">
        @php
            $metricCards = [
                ['key' => 'orders', 'title' => 'سفارش‌های این ماه', 'icon' => 'fas fa-cart-shopping', 'gold' => false,
                 'value' => FormatHelper::faNumber($metrics['orders']['value']),
                 'sparkMax' => max(max($metrics['orders']['spark'] ?: [0]), 1), 'sparkKind' => 'count'],
                ['key' => 'netSales', 'title' => 'فروش خالص ماه', 'icon' => 'fas fa-sack-dollar', 'gold' => true,
                 'value' => FormatHelper::faMoneyCompact($metrics['netSales']['value']),
                 'sparkMax' => max(max($metrics['netSales']['spark'] ?: [0]), 1), 'sparkKind' => 'money'],
                ['key' => 'receivables', 'title' => 'مطالبات باز', 'icon' => 'fas fa-hourglass-half', 'gold' => false,
                 'value' => FormatHelper::faMoneyCompact($metrics['receivables']['value']),
                 'sparkMax' => max(max($metrics['receivables']['spark'] ?: [0]), 1), 'sparkKind' => 'money'],
                ['key' => 'conversion', 'title' => 'نرخ تبدیل پیش‌فاکتور', 'icon' => 'fas fa-chart-line', 'gold' => false,
                 'value' => FormatHelper::faPercent($metrics['conversion']['value']),
                 'sparkMax' => 100, 'sparkKind' => 'count'],
            ];
        @endphp

        @foreach($metricCards as $card)
            @php
                $metric = $metrics[$card['key']];
                $delta = $metric['delta'];
                $isDown = $delta !== null && $delta < 0;
                $isFlat = $delta === null || abs($delta) < 0.05;
                // مطالبات باز: افزایش خبر بد است
                $inverted = $card['key'] === 'receivables';
            @endphp
            <article class="kp-metric">
                <header class="kp-metric__head">
                    <span>{{ $card['title'] }}</span>
                    <span class="kp-metric__icon {{ $card['gold'] ? 'kp-metric__icon--gold' : '' }}">
                        <i class="{{ $card['icon'] }}"></i>
                    </span>
                </header>

                <div class="kp-metric__value">{{ $card['value'] }}</div>

                <footer class="kp-metric__foot">
                    @if($isFlat)
                        <span class="kp-metric__delta kp-metric__delta--flat"><i class="fas fa-minus" style="font-size:8px"></i> ثابت</span>
                    @elseif(($delta > 0 && !$inverted) || ($delta < 0 && $inverted))
                        <span class="kp-metric__delta kp-metric__delta--up"><i class="fas fa-arrow-up" style="font-size:8px"></i> {{ FormatHelper::faPercent(abs($delta)) }}</span>
                    @else
                        <span class="kp-metric__delta kp-metric__delta--down"><i class="fas fa-arrow-down" style="font-size:8px"></i> {{ FormatHelper::faPercent(abs($delta)) }}</span>
                    @endif
                    <span>نسبت به دوره قبل</span>
                </footer>

                {{-- اسپارک‌لاین ۸ هفته اخیر --}}
                <div class="kp-spark" aria-hidden="true">
                    <svg width="54" height="24" viewBox="0 0 54 24">
                        @foreach($metric['spark'] as $i => $point)
                            @php
                                $h = $card['sparkMax'] > 0 ? max(2, round(($point / $card['sparkMax']) * 24)) : 2;
                                $isLast = $i === 7;
                            @endphp
                            <rect x="{{ $i * 7 }}" y="{{ 24 - $h }}" width="4.5" height="{{ $h }}" rx="1.5"
                                  fill="{{ $isLast ? ($isDown && !$inverted ? '#B84B42' : '#93B029') : '#076E57' }}"></rect>
                        @endforeach
                    </svg>
                </div>
            </article>
        @endforeach
    </section>

    {{-- ================= کارت‌های آماری سخت‌افزار ================= --}}
    <div class="kp-dash-section">
        <div class="kp-dash-section__title kp-dash-section__title--hw"><i class="fas fa-microchip"></i> سخت‌افزار</div>
        <a href="{{ route('store.dashboard') }}" class="kp-dash-section__link">داشبورد سخت‌افزار <i class="fas fa-chevron-left" style="font-size:9px"></i></a>
    </div>
    <section class="kp-metrics">
        @php
            $storeMetricCards = [
                ['key' => 'orders', 'title' => 'سفارش سخت‌افزار ماه', 'icon' => 'fas fa-receipt', 'gold' => false,
                 'value' => FormatHelper::faNumber($storeMetrics['orders']['value']),
                 'sparkMax' => max(max($storeMetrics['orders']['spark'] ?: [0]), 1), 'inverted' => false],
                ['key' => 'netSales', 'title' => 'فروش پرداخت‌شده ماه', 'icon' => 'fas fa-sack-dollar', 'gold' => true,
                 'value' => FormatHelper::faMoneyCompact($storeMetrics['netSales']['value']),
                 'sparkMax' => max(max($storeMetrics['netSales']['spark'] ?: [0]), 1), 'inverted' => false],
                ['key' => 'pending', 'title' => 'در انتظار پرداخت', 'icon' => 'fas fa-hourglass-half', 'gold' => false,
                 'value' => FormatHelper::faNumber($storeMetrics['pending']['value']),
                 'sparkMax' => max(max($storeMetrics['pending']['spark'] ?: [0]), 1), 'inverted' => true],
                ['key' => 'lowStock', 'title' => 'کم‌موجودی انبار', 'icon' => 'fas fa-triangle-exclamation', 'gold' => true,
                 'value' => FormatHelper::faNumber($storeMetrics['lowStock']['value']),
                 'sparkMax' => max(max($storeMetrics['lowStock']['spark'] ?: [0]), 1), 'inverted' => true],
            ];
        @endphp

        @foreach($storeMetricCards as $card)
            @php
                $metric = $storeMetrics[$card['key']];
                $delta = $metric['delta'];
                $isDown = $delta !== null && $delta < 0;
                $isFlat = $delta === null || abs($delta) < 0.05;
                $inverted = $card['inverted'];
            @endphp
            <article class="kp-metric">
                <header class="kp-metric__head">
                    <span>{{ $card['title'] }}</span>
                    <span class="kp-metric__icon {{ $card['gold'] ? 'kp-metric__icon--gold' : '' }}">
                        <i class="{{ $card['icon'] }}"></i>
                    </span>
                </header>

                <div class="kp-metric__value">{{ $card['value'] }}</div>

                <footer class="kp-metric__foot">
                    @if($card['key'] === 'lowStock')
                        <span>{{ $metric['subtitle'] ?? 'نیاز به تأمین' }}</span>
                    @elseif($isFlat)
                        <span class="kp-metric__delta kp-metric__delta--flat"><i class="fas fa-minus" style="font-size:8px"></i> ثابت</span>
                        <span>نسبت به دوره قبل</span>
                    @elseif(($delta > 0 && !$inverted) || ($delta < 0 && $inverted))
                        <span class="kp-metric__delta kp-metric__delta--up"><i class="fas fa-arrow-up" style="font-size:8px"></i> {{ FormatHelper::faPercent(abs($delta)) }}</span>
                        <span>نسبت به دوره قبل</span>
                    @else
                        <span class="kp-metric__delta kp-metric__delta--down"><i class="fas fa-arrow-down" style="font-size:8px"></i> {{ FormatHelper::faPercent(abs($delta)) }}</span>
                        <span>نسبت به دوره قبل</span>
                    @endif
                </footer>

                <div class="kp-spark" aria-hidden="true">
                    <svg width="54" height="24" viewBox="0 0 54 24">
                        @foreach($metric['spark'] as $i => $point)
                            @php
                                $h = $card['sparkMax'] > 0 ? max(2, round(($point / $card['sparkMax']) * 24)) : 2;
                                $isLast = $i === 7;
                            @endphp
                            <rect x="{{ $i * 7 }}" y="{{ 24 - $h }}" width="4.5" height="{{ $h }}" rx="1.5"
                                  fill="{{ $isLast ? '#93B029' : '#076E57' }}"></rect>
                        @endforeach
                    </svg>
                </div>
            </article>
        @endforeach
    </section>

    {{-- ================= نمودار روند فروش + نیازمند اقدام ================= --}}
    <section class="kp-dash-row">

        {{-- نمودار روند فروش نرم‌افزار --}}
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-chart-area"></i> روند فروش نرم‌افزار</div>
                    <p class="kp-panel__sub">فروش خالص و سفارش‌های نرم‌افزار در بازه انتخابی</p>
                </div>
                <nav class="kp-chart-range" aria-label="بازه زمانی">
                    @foreach($ranges as $key => $label)
                        <a href="{{ route('admin.dashboard', ['range' => $key]) }}" class="{{ $range === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            <div class="kp-chart-summary">
                <div>
                    <div style="font-size:10px;color:#758078;">فروش خالص دوره</div>
                    <div style="font-size:16px;font-weight:800;">{{ FormatHelper::faMoney($chart['totalSales']) }}</div>
                    <div style="font-size:10.5px;color:#8A938E;">{{ FormatHelper::faNumber($chart['totalOrders']) }} سفارش در بازه</div>
                </div>
                <div class="kp-chart-target">
                    <div class="kp-chart-target__label">تحقق نسبت به میانگین دوره</div>
                    <div class="kp-chart-target__value">{{ FormatHelper::faPercent($chart['goalProgress'], 0) }}</div>
                    <div class="kp-chart-target__hint">
                        <strong>{{ $chart['series'][count($chart['series'])-1]['label'] }}</strong> آخرین نقطه روند
                    </div>
                </div>
            </div>

            <div class="kp-line-chart" id="kp-sales-chart"
                 data-points="{{ json_encode($chart['series']) }}">
                <svg id="kp-sales-svg" viewBox="0 0 1000 240" preserveAspectRatio="none" role="img" aria-label="نمودار روند فروش"></svg>
                <div class="kp-chart-tooltip" id="kp-chart-tooltip">
                    <div class="kp-chart-tooltip__label" id="kp-tooltip-label"></div>
                    <div class="kp-chart-tooltip__value" id="kp-tooltip-value"></div>
                    <div style="font-size:10px;color:rgba(255,255,255,.65);" id="kp-tooltip-orders"></div>
                </div>
            </div>
        </div>

        {{-- نیازمند اقدام --}}
        <div class="kp-panel">
            <header class="kp-panel__head" style="padding-bottom:10px;">
                <div>
                    <div class="kp-panel__title"><i class="far fa-bell"></i> نیازمند اقدام
                        @if(count($actionItems) > 0)
                            <span class="count-pill">{{ FormatHelper::faNum(count($actionItems)) }}</span>
                        @endif
                    </div>
                    <p class="kp-panel__sub">مواردی که ارزش پیگیری دارند</p>
                </div>
            </header>

            @if(count($actionItems) === 0)
                <div class="kp-mini-empty">
                    <i class="far fa-circle-check"></i>
                    <span>همه چیز مرتب است — موردی برای پیگیری وجود ندارد.</span>
                </div>
            @else
                <ul class="kp-action-list">
                    @foreach($actionItems as $item)
                        <li>
                            <a href="{{ $item['url'] }}" class="kp-action-item">
                                <span class="kp-action-item__icon{{ $item['tone'] !== 'info' ? ' kp-action-item__icon--'.$item['tone'] : '' }}">
                                    <i class="{{ $item['icon'] }}"></i>
                                </span>
                                <span>
                                    <span class="kp-action-item__title">{{ $item['title'] }}</span>
                                    <span class="kp-action-item__sub" style="display:block;">{{ $item['sub'] }}</span>
                                </span>
                                <span class="kp-action-item__count {{ $item['tone'] === 'danger' ? 'kp-action-item__count--danger' : ($item['tone'] === 'warning' ? 'kp-action-item__count--warning' : '') }}">
                                    {{ FormatHelper::faNum($item['count']) }}
                                </span>
                                <i class="fas fa-chevron-left kp-action-item__go"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- ================= نمودار سخت‌افزار + کم‌موجودی ================= --}}
    <section class="kp-dash-row">
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-chart-area"></i> روند فروش سخت‌افزار</div>
                    <p class="kp-panel__sub">فروش پرداخت‌شده و سفارش‌های سخت‌افزار در همان بازه</p>
                </div>
                <nav class="kp-chart-range" aria-label="بازه زمانی سخت‌افزار">
                    @foreach($ranges as $key => $label)
                        <a href="{{ route('admin.dashboard', ['range' => $key]) }}" class="{{ $range === $key ? 'is-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            <div class="kp-chart-summary">
                <div>
                    <div style="font-size:10px;color:#758078;">فروش سخت‌افزار دوره</div>
                    <div style="font-size:16px;font-weight:800;">{{ FormatHelper::faMoney($storeChart['totalSales']) }}</div>
                    <div style="font-size:10.5px;color:#8A938E;">{{ FormatHelper::faNumber($storeChart['totalOrders']) }} سفارش سخت‌افزار</div>
                </div>
                <div class="kp-chart-target">
                    <div class="kp-chart-target__label">تحقق نسبت به میانگین دوره</div>
                    <div class="kp-chart-target__value">{{ FormatHelper::faPercent($storeChart['goalProgress'], 0) }}</div>
                    <div class="kp-chart-target__hint">
                        <strong>{{ $storeChart['series'][count($storeChart['series'])-1]['label'] ?? '—' }}</strong> آخرین نقطه
                    </div>
                </div>
            </div>

            <div class="kp-line-chart" id="kp-store-sales-chart"
                 data-points="{{ json_encode($storeChart['series']) }}">
                <svg id="kp-store-sales-svg" viewBox="0 0 1000 240" preserveAspectRatio="none" role="img" aria-label="نمودار فروش سخت‌افزار"></svg>
                <div class="kp-chart-tooltip" id="kp-store-chart-tooltip">
                    <div class="kp-chart-tooltip__label" id="kp-store-tooltip-label"></div>
                    <div class="kp-chart-tooltip__value" id="kp-store-tooltip-value"></div>
                    <div style="font-size:10px;color:rgba(255,255,255,.65);" id="kp-store-tooltip-orders"></div>
                </div>
            </div>
        </div>

        <div class="kp-panel">
            <header class="kp-panel__head" style="padding-bottom:10px;">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-warehouse"></i> کم‌موجودی سخت‌افزار
                        @if($lowStockProducts->count() > 0)
                            <span class="count-pill">{{ FormatHelper::faNum($lowStockProducts->count()) }}</span>
                        @endif
                    </div>
                    <p class="kp-panel__sub">محصولاتی که به آستانه تأمین رسیده‌اند</p>
                </div>
                <a href="{{ route('store.inventory') }}" class="btn-kp-ghost btn-kp-sm">انبار</a>
            </header>

            @if($lowStockProducts->isEmpty())
                <div class="kp-mini-empty">
                    <i class="far fa-circle-check"></i>
                    <span>موجودی در محدوده امن است.</span>
                </div>
            @else
                <ul class="kp-action-list">
                    @foreach($lowStockProducts as $product)
                        <li>
                            <a href="{{ route('store.products.edit', $product) }}" class="kp-action-item">
                                <span class="kp-action-item__icon kp-action-item__icon--warning">
                                    <i class="fas fa-box-open"></i>
                                </span>
                                <span>
                                    <span class="kp-action-item__title">{{ $product->name }}</span>
                                    <span class="kp-action-item__sub" style="display:block;">
                                        {{ $product->brand?->name ?: 'بدون برند' }}
                                        @if($product->sku) · <span dir="ltr">{{ $product->sku }}</span>@endif
                                    </span>
                                </span>
                                <span class="kp-action-item__count kp-action-item__count--warning">
                                    {{ FormatHelper::faNum($product->stock_qty) }}
                                </span>
                                <i class="fas fa-chevron-left kp-action-item__go"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- ================= جدول سفارش‌های اخیر نرم‌افزار ================= --}}
    <section class="kp-panel kp-table-panel">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-laptop-code"></i> سفارش‌های اخیر نرم‌افزار</div>
                <p class="kp-panel__sub">آخرین سفارش‌های نرم‌افزار و وضعیت تسویه</p>
            </div>
            <a href="{{ route('admin.crm.orders') }}" class="btn-kp-ghost btn-kp-sm">
                مشاهده همه <i class="fas fa-chevron-left" style="font-size:9px;"></i>
            </a>
        </header>

        <div style="overflow-x:auto;">
            <table class="kp-today-table">
                <thead>
                <tr>
                    <th>شماره سفارش</th>
                    <th>مشتری</th>
                    <th>محصول و پیکربندی</th>
                    <th>مبلغ کل</th>
                    <th>وضعیت پرداخت</th>
                    <th>تاریخ ثبت</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($recentOrders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('admin.crm.orders.show', $order) }}" class="kp-order-link">{{ $order->order_number }}</a>
                        </td>
                        <td>
                            <div class="kp-customer-cell">
                                <span class="kp-customer-cell__avatar">{{ FormatHelper::initialLetter($order->customer?->full_name) }}</span>
                                <span>
                                    <span class="kp-customer-cell__name">{{ $order->customer?->full_name ?? 'بدون مشتری' }}</span>
                                    @if($order->customer?->company_name)
                                        <span class="kp-customer-cell__sub" style="display:block;">{{ $order->customer->company_name }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td>
                            @php
                                $firstItem = $order->items->first();
                                $otherCount = max($order->items->count() - 1, 0);
                            @endphp
                            <span style="font-size:12.5px;font-weight:600;">{{ $firstItem?->product_name_snapshot ?? '—' }}</span>
                            @if($otherCount > 0)
                                <span class="kp-product-cell-dash" style="display:block;">و {{ FormatHelper::faNum($otherCount) }} آیتم دیگر</span>
                            @elseif(!$firstItem)
                                <span class="kp-product-cell-dash">بدون ردیف کالا</span>
                            @endif
                        </td>
                        <td><span class="kp-cell-num">{{ FormatHelper::faMoney($order->total_amount) }}</span></td>
                        <td>
                            @php
                                $ps = $order->payment_status;
                                $psMap = [
                                    'paid' => ['badge-kp-success', 'fa-circle-check', 'پرداخت شده'],
                                    'unpaid' => ['badge-kp-warning', 'fa-hourglass-half', 'پرداخت نشده'],
                                    'processing' => ['badge-kp-info', 'fa-spinner', 'در حال پردازش'],
                                    'failed' => ['badge-kp-danger', 'fa-circle-xmark', 'پرداخت ناموفق'],
                                    'refunded' => ['badge-kp-neutral', 'fa-rotate-left', 'بازگشت داده شده'],
                                ];
                                [$psClass, $psIcon, $psLabel] = $psMap[$ps] ?? ['badge-kp-neutral', 'fa-circle-question', $ps];
                            @endphp
                            <span class="badge-kp {{ $psClass }}" style="display:inline-flex;align-items:center;gap:5px;">
                                <i class="fa-solid {{ $psIcon }}" style="font-size:9px;"></i> {{ $psLabel }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;color:#758078;font-size:11.5px;">{{ FormatHelper::faDate($order->created_at) }}</td>
                        <td>
                            <div class="kp-row-actions">
                                <a href="{{ route('admin.crm.orders.show', $order) }}" class="kp-icon-btn kp-icon-btn--toggle" title="مشاهده جزئیات">
                                    <i class="far fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="kp-mini-empty">
                                <i class="fas fa-receipt"></i>
                                <span>هنوز سفارشی ثبت نشده است.</span>
                                <a href="{{ route('admin.crm.orders') }}" class="btn-kp-primary btn-kp-sm" style="margin-top:6px;">مدیریت سفارش‌ها</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ================= جدول سفارش‌های اخیر سخت‌افزار ================= --}}
    <section class="kp-panel kp-table-panel" style="margin-top:14px;">
        <header class="kp-panel__head">
            <div>
                <div class="kp-panel__title"><i class="fas fa-microchip"></i> سفارش‌های اخیر سخت‌افزار</div>
                <p class="kp-panel__sub">آخرین سفارش‌های فروشگاه سخت‌افزار</p>
            </div>
            <a href="{{ route('store.orders') }}" class="btn-kp-ghost btn-kp-sm">
                مشاهده همه <i class="fas fa-chevron-left" style="font-size:9px;"></i>
            </a>
        </header>

        <div style="overflow-x:auto;">
            <table class="kp-today-table">
                <thead>
                <tr>
                    <th>شماره سفارش</th>
                    <th>خریدار</th>
                    <th>اقلام</th>
                    <th>مبلغ کل</th>
                    <th>وضعیت پرداخت</th>
                    <th>تاریخ ثبت</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($recentStoreOrders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('store.orders') }}" class="kp-order-link" dir="ltr">{{ $order->order_number }}</a>
                        </td>
                        <td>
                            <div class="kp-customer-cell">
                                <span class="kp-customer-cell__avatar">{{ FormatHelper::initialLetter($order->buyer_name) }}</span>
                                <span>
                                    <span class="kp-customer-cell__name">{{ $order->buyer_name ?: 'بدون نام' }}</span>
                                    @if($order->buyer_mobile)
                                        <span class="kp-customer-cell__sub" style="display:block;" dir="ltr">{{ $order->buyer_mobile }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td>
                            @php
                                $firstItem = $order->items->first();
                                $otherCount = max($order->items->count() - 1, 0);
                            @endphp
                            <span style="font-size:12.5px;font-weight:600;">{{ $firstItem?->product_name_snapshot ?? '—' }}</span>
                            @if($otherCount > 0)
                                <span class="kp-product-cell-dash" style="display:block;">و {{ FormatHelper::faNum($otherCount) }} آیتم دیگر</span>
                            @endif
                        </td>
                        <td><span class="kp-cell-num">{{ FormatHelper::faMoney($order->total_amount) }}</span></td>
                        <td>
                            @php
                                $ps = $order->payment_status;
                                $psMap = [
                                    'paid' => ['badge-kp-success', 'fa-circle-check', 'پرداخت شده'],
                                    'unpaid' => ['badge-kp-warning', 'fa-hourglass-half', 'پرداخت نشده'],
                                    'processing' => ['badge-kp-info', 'fa-spinner', 'در حال پردازش'],
                                    'failed' => ['badge-kp-danger', 'fa-circle-xmark', 'پرداخت ناموفق'],
                                    'refunded' => ['badge-kp-neutral', 'fa-rotate-left', 'بازگشت داده شده'],
                                ];
                                [$psClass, $psIcon, $psLabel] = $psMap[$ps] ?? ['badge-kp-neutral', 'fa-circle-question', $ps];
                            @endphp
                            <span class="badge-kp {{ $psClass }}" style="display:inline-flex;align-items:center;gap:5px;">
                                <i class="fa-solid {{ $psIcon }}" style="font-size:9px;"></i> {{ $psLabel }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;color:#758078;font-size:11.5px;">{{ FormatHelper::faDate($order->created_at) }}</td>
                        <td>
                            <div class="kp-row-actions">
                                <a href="{{ route('store.orders') }}" class="kp-icon-btn kp-icon-btn--view" title="مشاهده در سخت‌افزار">
                                    <i class="far fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="kp-mini-empty">
                                <i class="fas fa-microchip"></i>
                                <span>هنوز سفارش سخت‌افزاری ثبت نشده است.</span>
                                <a href="{{ route('store.products') }}" class="btn-kp-primary btn-kp-sm" style="margin-top:6px;">محصولات سخت‌افزار</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ================= سیگنال‌های مشتری + ترکیب درآمد ================= --}}
    <section class="kp-dash-bottom" style="margin-top:14px;">

        {{-- سیگنال‌های مشتری --}}
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-signal"></i> سیگنال‌های مشتری</div>
                    <p class="kp-panel__sub">رویدادهایی که ارزش بررسی دارند</p>
                </div>
            </header>

            @if(count($customerSignals) === 0)
                <div class="kp-mini-empty">
                    <i class="far fa-user"></i>
                    <span>هنوز فعالیت اخیری از مشتریان ثبت نشده است.</span>
                </div>
            @else
                <ul class="kp-signal-list">
                    @foreach($customerSignals as $signal)
                        <li class="kp-signal-item">
                            <span class="kp-signal-item__avatar" style="{{ ['customer' => '', 'lead' => 'background:#F6F0E0;color:#92701F;', 'quote' => 'background:#E8F1EE;color:#245F4F;'][$signal['type']] }}">
                                @php
                                    $typeIcons = ['customer' => 'far fa-user', 'lead' => 'fas fa-comments', 'quote' => 'far fa-file-invoice'];
                                @endphp
                                <i class="{{ $typeIcons[$signal['type']] }}"></i>
                            </span>
                            <span style="min-width:0;">
                                <a href="{{ $signal['url'] }}" class="kp-signal-item__title" style="text-decoration:none;color:inherit;">{{ $signal['title'] }}</a>
                                <span class="kp-signal-item__msg" style="display:block;">{{ $signal['message'] }}</span>
                            </span>
                            <span class="kp-signal-item__time">{{ FormatHelper::faDate($signal['time']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- ترکیب درآمد نرم‌افزار --}}
        <div class="kp-panel">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-chart-pie"></i> ترکیب درآمد نرم‌افزار</div>
                    <p class="kp-panel__sub">سهم سپیدار / دشت از فروش خالص پرداخت‌شده</p>
                </div>
            </header>

            @if(count($revenueMix['items']) === 0)
                <div class="kp-mini-empty">
                    <i class="far fa-chart-pie"></i>
                    <span>داده فروش پرداخت‌شده‌ای برای نمایش ترکیب محصولات وجود ندارد.</span>
                </div>
            @else
                <ul style="list-style:none;margin:0;padding:0;">
                    @foreach($revenueMix['items'] as $item)
                        @php
                            $logoStyles = [
                                'sepidar' => 'background:#E8F1EE;color:#245F4F;',
                                'sepidar-cloud' => 'background:#EAF5EF;color:#267152;',
                                'dasht' => 'background:#F6F0E0;color:#92701F;',
                                'other' => 'background:#EEF0EF;color:#6E7972;',
                            ];
                        @endphp
                        <li class="kp-revenue-item">
                            <span class="kp-revenue-item__logo" style="{{ $logoStyles[$item['key']] ?? $logoStyles['other'] }}">{{ $item['letter'] }}</span>
                            <span style="flex:1;min-width:0;">
                                <span class="kp-revenue-item__name">{{ $item['name'] }}</span>
                                <span class="kp-revenue-item__sub" style="display:block;">
                                    {{ FormatHelper::faNum($item['orders']) }} سفارش · {{ FormatHelper::faMoneyCompact($item['revenue']) }}
                                </span>
                                <span class="kp-revenue-bar" style="margin-top:7px;display:block;">
                                    <span style="width: {{ $item['share'] }}%;"></span>
                                </span>
                            </span>
                            <span class="kp-revenue-item__pct">
                                <b>{{ FormatHelper::faPercent($item['share']) }}</b>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- ================= ترکیب درآمد سخت‌افزار ================= --}}
    <section class="kp-dash-bottom" style="margin-top:14px;">
        <div class="kp-panel" style="grid-column: 1 / -1;">
            <header class="kp-panel__head">
                <div>
                    <div class="kp-panel__title"><i class="fas fa-chart-pie"></i> ترکیب درآمد سخت‌افزار</div>
                    <p class="kp-panel__sub">سهم برندها از فروش پرداخت‌شده سخت‌افزار</p>
                </div>
                <a href="{{ route('store.orders') }}" class="btn-kp-ghost btn-kp-sm">سفارش‌های سخت‌افزار</a>
            </header>

            @if(count($storeRevenueMix['items']) === 0)
                <div class="kp-mini-empty">
                    <i class="fas fa-microchip"></i>
                    <span>هنوز فروش پرداخت‌شده‌ای برای سخت‌افزار ثبت نشده است.</span>
                </div>
            @else
                <ul style="list-style:none;margin:0;padding:12px 20px 18px;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
                    @foreach($storeRevenueMix['items'] as $item)
                        <li class="kp-revenue-item" style="border:1px solid #EFF2EF;border-radius:10px;padding:12px;">
                            <span class="kp-revenue-item__logo" style="background:#F6F0E0;color:#92701F;">{{ $item['letter'] }}</span>
                            <span style="flex:1;min-width:0;">
                                <span class="kp-revenue-item__name">{{ $item['name'] }}</span>
                                <span class="kp-revenue-item__sub" style="display:block;">
                                    {{ FormatHelper::faNum($item['orders']) }} سفارش · {{ FormatHelper::faMoneyCompact($item['revenue']) }}
                                </span>
                                <span class="kp-revenue-bar" style="margin-top:7px;display:block;">
                                    <span style="width: {{ $item['share'] }}%;background:#93B029;"></span>
                                </span>
                            </span>
                            <span class="kp-revenue-item__pct">
                                <b>{{ FormatHelper::faPercent($item['share']) }}</b>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</div>

@push('scripts')
<script>
    (function () {
        function formatFa(n) {
            var s = (Math.round(n * 10) / 10).toString().replace('.', '٫');
            var fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            return s.replace(/\d/g, function (d) { return fa[+d]; });
        }

        function renderSalesChart(opts) {
            var host = document.getElementById(opts.hostId);
            var svg = document.getElementById(opts.svgId);
            var tooltip = document.getElementById(opts.tooltipId);
            if (!host || !svg || !tooltip) { return; }

            var points = [];
            try { points = JSON.parse(host.dataset.points || '[]'); } catch (e) { points = []; }
            if (!points.length) { return; }

            var W = 1000, H = 240, PAD = { top: 18, bottom: 26 };
            var NS = 'http://www.w3.org/2000/svg';
            var maxVal = Math.max.apply(null, points.map(function (p) { return p.sales; })) || 1;
            var stroke = opts.stroke || '#076E57';
            var fill = opts.fill || 'rgba(29, 89, 72, 0.08)';
            var accent = opts.accent || '#93B029';

            var innerW = W - 20, innerH = H - PAD.top - PAD.bottom;
            var stepX = points.length > 1 ? innerW / (points.length - 1) : 0;

            function el(name, attrs) {
                var node = document.createElementNS(NS, name);
                for (var k in attrs) { node.setAttribute(k, attrs[k]); }
                svg.appendChild(node);
                return node;
            }

            [0, 0.25, 0.5, 0.75, 1].forEach(function (t) {
                var y = PAD.top + innerH * t;
                el('line', { x1: 0, y1: y, x2: W, y2: y, stroke: '#E6EBE7', 'stroke-width': 1 });
                var millions = (maxVal / 1000000) * (1 - t);
                var label = millions >= 100 ? formatFa(Math.round(millions)) + ' م'
                    : (millions > 0 ? formatFa(Math.round(millions * 10) / 10) + ' م' : '۰');
                var text = el('text', { x: -10, y: y + 3, 'text-anchor': 'end', 'font-size': 10, fill: '#8B9690', 'font-family': 'SG Kara' });
                text.textContent = label;
            });

            var coords = points.map(function (p, i) {
                var x = points.length > 1 ? i * stepX : innerW / 2;
                var y = PAD.top + innerH * (1 - (p.sales / maxVal));
                return { x: x, y: y, p: p };
            });

            var areaPath = coords.map(function (c, i) {
                return (i === 0 ? 'M ' : 'L ') + c.x.toFixed(1) + ' ' + c.y.toFixed(1);
            }).join(' ') + ' L ' + coords[coords.length - 1].x.toFixed(1) + ' ' + (PAD.top + innerH) + ' L ' + coords[0].x.toFixed(1) + ' ' + (PAD.top + innerH) + ' Z';

            el('path', { d: areaPath, fill: fill });

            var linePath = coords.map(function (c, i) {
                return (i === 0 ? 'M ' : 'L ') + c.x.toFixed(1) + ' ' + c.y.toFixed(1);
            }).join(' ');

            el('path', { d: linePath, fill: 'none', stroke: stroke, 'stroke-width': 2.5, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' });

            coords.forEach(function (c, i) {
                el('circle', { cx: c.x, cy: c.y, r: 4, fill: '#fff', stroke: stroke, 'stroke-width': 2 });
                if (points.length <= 7 || i % 2 === 0) {
                    var t = el('text', { x: c.x, y: H - 6, 'text-anchor': 'middle', 'font-size': 10.5, fill: '#758078', 'font-family': 'SG Kara' });
                    t.textContent = c.p.label;
                }
            });

            var guide = el('line', { x1: 0, y1: PAD.top, x2: 0, y2: PAD.top + innerH, stroke: accent, 'stroke-width': 1, 'stroke-dasharray': '3 3', opacity: 0 });
            var dot = el('circle', { r: 5.5, fill: accent, stroke: '#fff', 'stroke-width': 2, opacity: 0 });

            function nearest(px) {
                var best = coords[0], bestDist = Infinity;
                coords.forEach(function (c) {
                    var d = Math.abs(c.x - px);
                    if (d < bestDist) { bestDist = d; best = c; }
                });
                return best;
            }

            host.addEventListener('mousemove', function (e) {
                var rect = svg.getBoundingClientRect();
                var px = ((e.clientX - rect.left) / rect.width) * W;
                var c = nearest(px);

                guide.setAttribute('x1', c.x); guide.setAttribute('x2', c.x);
                guide.setAttribute('opacity', 1);
                dot.setAttribute('cx', c.x); dot.setAttribute('cy', c.y);
                dot.setAttribute('opacity', 1);

                document.getElementById(opts.labelId).textContent = c.p.label;
                document.getElementById(opts.valueId).textContent = formatFa(Math.round(c.p.sales / 1000000 * 10) / 10) + ' میلیون تومان';
                document.getElementById(opts.ordersId).textContent = formatFa(c.p.orders) + ' سفارش';

                var hostRect = host.getBoundingClientRect();
                tooltip.style.left = ((c.x / W) * hostRect.width) + 'px';
                tooltip.style.top = ((c.y / H) * hostRect.height) + 'px';
                tooltip.classList.add('show');
            });

            host.addEventListener('mouseleave', function () {
                tooltip.classList.remove('show');
                guide.setAttribute('opacity', 0);
                dot.setAttribute('opacity', 0);
            });
        }

        renderSalesChart({
            hostId: 'kp-sales-chart',
            svgId: 'kp-sales-svg',
            tooltipId: 'kp-chart-tooltip',
            labelId: 'kp-tooltip-label',
            valueId: 'kp-tooltip-value',
            ordersId: 'kp-tooltip-orders',
            stroke: '#076E57',
            fill: 'rgba(29, 89, 72, 0.08)',
            accent: '#93B029'
        });

        renderSalesChart({
            hostId: 'kp-store-sales-chart',
            svgId: 'kp-store-sales-svg',
            tooltipId: 'kp-store-chart-tooltip',
            labelId: 'kp-store-tooltip-label',
            valueId: 'kp-store-tooltip-value',
            ordersId: 'kp-store-tooltip-orders',
            stroke: '#92701F',
            fill: 'rgba(147, 176, 41, 0.14)',
            accent: '#076E57'
        });
    })();
</script>
@endpush
@endsection
