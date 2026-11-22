@php
    use App\Helpers\FormatHelper;

    $b = $settings['branding'] ?? [];
    $labels = $settings['labels'] ?? [];
    $bank = $settings['bank'] ?? [];
    $header = $settings['header'] ?? [];
    $footer = $settings['footer'] ?? [];
    $columns = $visible_columns ?? ($settings['columns'] ?? []);
    $buyerFields = $buyer_fields ?? ($settings['buyer_fields'] ?? []);
    $primary = $b['primary_color'] ?? '#1E5A8A';
    $headerBg = $b['header_bg'] ?? '#D6E6F2';
    $border = $b['border_color'] ?? '#333333';
    $text = $b['text_color'] ?? '#111111';
    $muted = $b['muted_color'] ?? '#555555';
    $baseSize = (int) ($b['base_font_size'] ?? 9);
    $titleSize = (int) ($b['title_font_size'] ?? 16);
    $sectionSize = (int) ($b['section_font_size'] ?? 10);
    $lineHeight = $b['line_height'] ?? 1.45;
    $sectionGap = (int) ($b['section_gap_mm'] ?? 3);
    $currency = $labels['currency'] ?? 'ریال';

    $money = fn ($v) => FormatHelper::faNumber($v, 0);
    $pct = fn ($v) => FormatHelper::faNum(rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.')).'٪';
    $dateFa = function (?string $d) {
        if (! $d) {
            return '—';
        }
        try {
            return FormatHelper::faDate(\Carbon\Carbon::parse($d));
        } catch (\Throwable) {
            return FormatHelper::faNum($d);
        }
    };

    $sectionKeys = collect($visible_sections ?? [])->pluck('key')->all();
    $show = fn (string $key) => in_array($key, $sectionKeys, true);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $labels['document_title'] ?? 'سند' }}</title>
    <style>
        body {
            font-family: vazirmatn, dejavusans, sans-serif;
            font-size: {{ $baseSize }}pt;
            color: {{ $text }};
            line-height: {{ $lineHeight }};
            direction: rtl;
        }
        table { border-collapse: collapse; width: 100%; }
        .sec { margin-bottom: {{ $sectionGap }}mm; }
        .sec-title {
            background: {{ $headerBg }};
            color: {{ $primary }};
            border: 1px solid {{ $border }};
            padding: 4px 8px;
            font-size: {{ $sectionSize }}pt;
            font-weight: bold;
            text-align: center;
        }
        .box {
            border: 1px solid {{ $border }};
            border-top: none;
        }
        .meta-table td, .party-table td, .items-table th, .items-table td {
            border: 1px solid {{ $border }};
            padding: 4px 6px;
            vertical-align: middle;
        }
        .party-table .lbl {
            background: {{ $headerBg }};
            width: 22%;
            color: {{ $primary }};
            font-weight: bold;
            white-space: nowrap;
        }
        .items-table th {
            background: {{ $headerBg }};
            color: {{ $primary }};
            font-weight: bold;
            text-align: center;
            font-size: {{ max(7, $baseSize - 1) }}pt;
        }
        .items-table td { text-align: center; }
        .items-table td.desc { text-align: right; }
        .items-table tr.total-row td {
            background: {{ $headerBg }};
            font-weight: bold;
        }
        .header-wrap { width: 100%; }
        .header-wrap td { vertical-align: top; border: none; padding: 2px 4px; }
        .doc-title {
            color: {{ $primary }};
            font-size: {{ $titleSize }}pt;
            font-weight: bold;
            text-align: center;
        }
        .muted { color: {{ $muted }}; }
        .stamp-table { width: 100%; border-collapse: collapse; }
        .stamp-table > tbody > tr > td.stamp-col {
            width: 50%;
            vertical-align: top;
            border: none;
            padding: 0 4px;
        }
        .stamp-frame {
            width: 100%;
            border: 1.5px solid {{ $border }};
            border-collapse: collapse;
        }
        .stamp-frame td {
            border: none;
            text-align: center;
            vertical-align: middle;
            padding: 0;
        }
        .stamp-frame .stamp-label {
            color: {{ $primary }};
            font-weight: bold;
            font-size: {{ $sectionSize }}pt;
            padding: 7px 8px;
            background: {{ $headerBg }};
            border-bottom: 1px solid {{ $border }};
        }
        .stamp-frame .stamp-body {
            height: 150px;
            padding: 12px 10px 14px;
            vertical-align: middle;
        }
        .stamp-frame .stamp-img-wrap {
            margin: 0 auto 6px auto;
        }
        .stamp-frame .stamp-sign-wrap {
            margin: 4px auto 0 auto;
        }
        .stamp-placeholder {
            color: {{ $muted }};
            font-size: 8pt;
            line-height: 1.6;
            padding: 28px 8px;
        }
        .bank-box { border: 1px solid {{ $border }}; padding: 8px; }
        .footer-text { text-align: center; color: {{ $muted }}; font-size: {{ max(7, $baseSize - 1) }}pt; margin-top: 6px; }
        img.logo { max-height: 55px; max-width: 140px; }
        img.stamp { height: 88px; max-width: 120px; }
        img.signature { height: 42px; max-width: 140px; }
        {{ $settings['advanced_css'] ?? '' }}
    </style>
</head>
<body>

@foreach(($visible_sections ?? []) as $section)
    @php $key = $section['key'] ?? ''; @endphp

    @if($key === 'header')
        <div class="sec">
            <table class="header-wrap">
                <tr>
                    <td style="width:28%;">
                        @if(($header['show_logo'] ?? true) && !empty($assets['logo']))
                            <img class="logo" src="{{ $assets['logo'] }}" alt="logo">
                        @else
                            <div style="font-weight:bold;color:{{ $primary }};font-size:{{ $sectionSize + 2 }}pt;">
                                {{ $data['seller']['trade_name'] ?? ($data['seller']['legal_name'] ?? '') }}
                            </div>
                        @endif
                        @if(($header['show_website'] ?? true) && !empty($data['seller']['website']))
                            <div class="muted" style="margin-top:4px;">{{ $data['seller']['website'] }}</div>
                        @endif
                    </td>
                    <td style="width:44%; text-align:center;">
                        <div class="doc-title">{{ $labels['document_title'] ?? '' }}</div>
                        <div style="margin-top:4px;font-weight:bold;">{{ $data['seller']['legal_name'] ?? '' }}</div>
                    </td>
                    <td style="width:28%;">
                        <table class="meta-table">
                            @if($header['show_serial'] ?? true)
                            <tr>
                                <td class="lbl" style="background:{{ $headerBg }};color:{{ $primary }};font-weight:bold;width:45%;">{{ $labels['serial'] ?? 'شماره سریال' }}</td>
                                <td>{{ FormatHelper::faNum($data['serial'] ?? '') }}</td>
                            </tr>
                            @endif
                            @if($header['show_date'] ?? true)
                            <tr>
                                <td style="background:{{ $headerBg }};color:{{ $primary }};font-weight:bold;">{{ $labels['date'] ?? 'تاریخ' }}</td>
                                <td>{{ $dateFa($data['issued_at'] ?? null) }}</td>
                            </tr>
                            @endif
                            @if(($header['show_valid_until'] ?? false) && !empty($data['valid_until']))
                            <tr>
                                <td style="background:{{ $headerBg }};color:{{ $primary }};font-weight:bold;">{{ $labels['valid_until'] ?? 'اعتبار' }}</td>
                                <td>{{ $dateFa($data['valid_until'] ?? null) }}</td>
                            </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @if($key === 'seller')
        <div class="sec">
            <div class="sec-title">{{ $labels['seller_section'] ?? 'مشخصات فروشنده' }}</div>
            <table class="party-table box">
                <tr>
                    <td class="lbl">نام شخص حقیقی / حقوقی</td>
                    <td colspan="3">{{ $data['seller']['legal_name'] ?? '' }}</td>
                </tr>
                <tr>
                    <td class="lbl">شماره اقتصادی</td>
                    <td>{{ FormatHelper::faNum($data['seller']['economic_code'] ?? '—') }}</td>
                    <td class="lbl">شناسه ملی / ثبت</td>
                    <td>
                        {{ FormatHelper::faNum($data['seller']['national_id'] ?? '—') }}
                        @if(!empty($data['seller']['registration_no']))
                            / {{ FormatHelper::faNum($data['seller']['registration_no']) }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="lbl">استان / شهر</td>
                    <td>{{ trim(($data['seller']['province'] ?? '').' / '.($data['seller']['city'] ?? ''), ' /') ?: '—' }}</td>
                    <td class="lbl">کد پستی</td>
                    <td>{{ FormatHelper::faNum($data['seller']['postal_code'] ?? '—') }}</td>
                </tr>
                <tr>
                    <td class="lbl">تلفن / فکس</td>
                    <td colspan="3">
                        {{ FormatHelper::faNum($data['seller']['phone'] ?? '—') }}
                        @if(!empty($data['seller']['fax']))
                            / {{ FormatHelper::faNum($data['seller']['fax']) }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="lbl">نشانی کامل</td>
                    <td colspan="3">{{ $data['seller']['address'] ?? '—' }}</td>
                </tr>
            </table>
        </div>
    @endif

    @if($key === 'buyer')
        <div class="sec">
            <div class="sec-title">{{ $labels['buyer_section'] ?? 'مشخصات خریدار' }}</div>
            <table class="party-table box">
                @if($buyerFields['name'] ?? true)
                <tr>
                    <td class="lbl">نام خریدار</td>
                    <td colspan="3">{{ $data['buyer']['name'] ?? '—' }}</td>
                </tr>
                @endif
                <tr>
                    @if($buyerFields['mobile'] ?? true)
                        <td class="lbl">موبایل</td>
                        <td>{{ FormatHelper::faNum($data['buyer']['mobile'] ?? '—') }}</td>
                    @endif
                    @if($buyerFields['email'] ?? true)
                        <td class="lbl">ایمیل</td>
                        <td>{{ $data['buyer']['email'] ?? '—' }}</td>
                    @endif
                </tr>
                @if($buyerFields['company'] ?? true)
                <tr>
                    <td class="lbl">نام سازمان / برند</td>
                    <td colspan="3">{{ $data['buyer']['company'] ?? '—' }}</td>
                </tr>
                @endif
                @if($buyerFields['national_id'] ?? false)
                <tr>
                    <td class="lbl">شناسه / کد ملی</td>
                    <td colspan="3">{{ FormatHelper::faNum($data['buyer']['national_id'] ?? '—') }}</td>
                </tr>
                @endif
                @if($buyerFields['address'] ?? false)
                <tr>
                    <td class="lbl">آدرس</td>
                    <td colspan="3">{{ $data['buyer']['address'] ?? '—' }}</td>
                </tr>
                @endif
                @if($buyerFields['city'] ?? false)
                <tr>
                    <td class="lbl">شهر</td>
                    <td colspan="3">{{ $data['buyer']['city'] ?? '—' }}</td>
                </tr>
                @endif
            </table>
        </div>
    @endif

    @if($key === 'items')
        <div class="sec">
            <div class="sec-title">{{ $labels['items_section'] ?? 'مشخصات کالا یا خدمات مورد معامله' }}</div>
            <table class="items-table box">
                <thead>
                <tr>
                    @if($columns['row'] ?? true)<th style="width:5%;">ردیف</th>@endif
                    @if($columns['description'] ?? true)<th>شرح کالا یا خدمات</th>@endif
                    @if($columns['qty'] ?? true)<th style="width:6%;">تعداد</th>@endif
                    @if($columns['unit_price'] ?? true)<th>مبلغ واحد<br>({{ $currency }})</th>@endif
                    @if($columns['line_gross'] ?? true)<th>مبلغ کل<br>({{ $currency }})</th>@endif
                    @if($columns['discount_percent'] ?? true)<th style="width:7%;">درصد<br>تخفیف</th>@endif
                    @if($columns['discount_amount'] ?? true)<th>مبلغ تخفیف<br>({{ $currency }})</th>@endif
                    @if($columns['line_net'] ?? true)<th>مبلغ کل پس از تخفیف<br>({{ $currency }})</th>@endif
                    @if($columns['tax'] ?? true)<th>جمع مالیات و عوارض<br>({{ $currency }})</th>@endif
                    @if($columns['line_payable'] ?? true)<th>جمع کل پس از تخفیف و مالیات<br>({{ $currency }})</th>@endif
                </tr>
                </thead>
                <tbody>
                @foreach(($data['lines'] ?? []) as $line)
                    <tr>
                        @if($columns['row'] ?? true)<td>{{ FormatHelper::faNum($line['row']) }}</td>@endif
                        @if($columns['description'] ?? true)<td class="desc">{{ $line['description'] }}</td>@endif
                        @if($columns['qty'] ?? true)<td>{{ FormatHelper::faNum($line['qty']) }}</td>@endif
                        @if($columns['unit_price'] ?? true)<td>{{ $money($line['unit_price']) }}</td>@endif
                        @if($columns['line_gross'] ?? true)<td>{{ $money($line['line_gross']) }}</td>@endif
                        @if($columns['discount_percent'] ?? true)<td>{{ $pct($line['discount_percent']) }}</td>@endif
                        @if($columns['discount_amount'] ?? true)<td>{{ $money($line['discount_amount']) }}</td>@endif
                        @if($columns['line_net'] ?? true)<td>{{ $money($line['line_net']) }}</td>@endif
                        @if($columns['tax'] ?? true)<td>{{ $money($line['tax']) }}</td>@endif
                        @if($columns['line_payable'] ?? true)<td>{{ $money($line['line_payable']) }}</td>@endif
                    </tr>
                @endforeach
                <tr class="total-row">
                    @php
                        $colspan = 0;
                        foreach (['row','description','qty','unit_price','line_gross'] as $c) {
                            if ($columns[$c] ?? true) $colspan++;
                        }
                    @endphp
                    <td colspan="{{ max(1, $colspan) }}" style="text-align:right;">جمع کل</td>
                    @if($columns['discount_percent'] ?? true)<td></td>@endif
                    @if($columns['discount_amount'] ?? true)<td>{{ $money($data['totals']['discount_amount'] ?? 0) }}</td>@endif
                    @if($columns['line_net'] ?? true)<td>{{ $money(bcsub((string)($data['totals']['subtotal'] ?? 0), (string)($data['totals']['discount_amount'] ?? 0), 2)) }}</td>@endif
                    @if($columns['tax'] ?? true)<td>{{ $money($data['totals']['tax_amount'] ?? 0) }}</td>@endif
                    @if($columns['line_payable'] ?? true)<td>{{ $money($data['totals']['total_amount'] ?? 0) }}</td>@endif
                </tr>
                </tbody>
            </table>
        </div>
    @endif

    @if($key === 'bank')
        <div class="sec bank-box">
            <div style="font-weight:bold;color:{{ $primary }};margin-bottom:4px;">اطلاعات پرداخت</div>
            <div>{{ $bank['intro'] ?? '' }}</div>
            @if(!empty($bank['bank_name']))
                <div>بانک: {{ $bank['bank_name'] }}</div>
            @endif
            @if(!empty($bank['account_holder']))
                <div>به نام: {{ $bank['account_holder'] }}</div>
            @endif
            @if(!empty($bank['account_number']))
                <div>شماره حساب: {{ FormatHelper::faNum($bank['account_number']) }}</div>
            @endif
            @if(!empty($bank['iban']))
                <div>شبا: {{ FormatHelper::faNum($bank['iban']) }}</div>
            @endif
            @if(!empty($bank['card_number']))
                <div>شماره کارت: {{ FormatHelper::faNum($bank['card_number']) }}</div>
            @endif
        </div>
    @endif

    @if($key === 'stamp')
        <div class="sec">
            <table class="stamp-table">
                <tr>
                    <td class="stamp-col">
                        <table class="stamp-frame">
                            <tr>
                                <td class="stamp-label">{{ $labels['seller_stamp'] ?? 'مهر و امضاء فروشنده' }}</td>
                            </tr>
                            <tr>
                                <td class="stamp-body" height="150" style="height:150px;">
                                    @if(!empty($assets['stamp']) || !empty($assets['signature']))
                                        @if(!empty($assets['stamp']))
                                            <div class="stamp-img-wrap">
                                                <img class="stamp" src="{{ $assets['stamp'] }}" width="90" height="88" alt="stamp">
                                            </div>
                                        @endif
                                        @if(!empty($assets['signature']))
                                            <div class="stamp-sign-wrap">
                                                <img class="signature" src="{{ $assets['signature'] }}" width="120" height="42" alt="signature">
                                            </div>
                                        @endif
                                    @else
                                        <div class="stamp-placeholder">محل مهر و امضای فروشنده</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="stamp-col">
                        <table class="stamp-frame">
                            <tr>
                                <td class="stamp-label">{{ $labels['buyer_stamp'] ?? 'مهر و امضاء خریدار' }}</td>
                            </tr>
                            <tr>
                                <td class="stamp-body" height="150" style="height:150px;">
                                    <div class="stamp-placeholder">محل مهر و امضای خریدار</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @if($key === 'terms')
        <div class="sec">
            <div class="sec-title">{{ $labels['terms_section'] ?? 'توضیحات' }}</div>
            <div class="box" style="padding:8px;">
                {!! $settings['terms_html'] ?? '' !!}
                @if(!empty($data['document_terms']))
                    <div style="margin-top:8px;">{{ $data['document_terms'] }}</div>
                @endif
            </div>
        </div>
    @endif

    @if($key === 'footer')
        <div class="footer-text">{{ $footer['text'] ?? '' }}</div>
    @endif
@endforeach

</body>
</html>
