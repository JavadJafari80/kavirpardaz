@php
    use Packages\Settings\Helpers\SettingsHelper;

    $badges = [
        [
            'key' => 'enamad',
            'label' => 'نماد اعتماد الکترونیکی',
            'url' => trim((string) SettingsHelper::get('trust_enamad_url', '')),
            'image' => asset('img/namad/enamad.svg'),
        ],
        [
            'key' => 'zarinpal',
            'label' => 'نماد زرین‌پال',
            'url' => trim((string) SettingsHelper::get('trust_zarinpal_url', '')),
            'image' => asset('img/namad/zarinpal.svg'),
        ],
        [
            'key' => 'samandehi',
            'label' => 'نشان ملی ثبت سامانه‌های دیجیتال',
            'url' => trim((string) SettingsHelper::get('trust_samandehi_url', '')),
            'image' => asset('img/namad/samandehi.svg'),
        ],
    ];
@endphp

<div class="kpa-ft__trust" aria-label="نمادهای اعتماد">
    @foreach($badges as $badge)
        @php $isActive = $badge['url'] !== ''; @endphp
        @if($isActive)
            <a
                href="{{ $badge['url'] }}"
                class="kpa-ft__trust-item"
                target="_blank"
                rel="noopener noreferrer"
                title="{{ $badge['label'] }}"
                aria-label="{{ $badge['label'] }}"
            >
                <img src="{{ $badge['image'] }}" alt="{{ $badge['label'] }}" width="88" height="102" loading="lazy">
            </a>
        @else
            <div
                class="kpa-ft__trust-item is-expired"
                title="{{ $badge['label'] }} — منقضی‌شده"
                aria-label="{{ $badge['label'] }} — منقضی‌شده"
            >
                <img src="{{ $badge['image'] }}" alt="{{ $badge['label'] }}" width="88" height="102" loading="lazy">
                <span class="kpa-ft__trust-expired">منقضی‌شده</span>
            </div>
        @endif
    @endforeach
</div>
