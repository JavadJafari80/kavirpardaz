@props([
    'title',
    'subtitle' => null,
    'priceUpdatedAt' => null,
    'features' => null,
    'calcHref' => '#kpa-calculator',
])

@php
    use App\Helpers\FormatHelper;
    use Packages\Settings\Helpers\SettingsHelper;

    $features = $features ?? [
        'قیمت رسمی و به‌روز',
        'مشاوره رایگان ۳۰ دقیقه‌ای',
        'بررسی اقتصادی‌ترین ترکیب سیستم‌ها',
    ];

    $toDigits = static function (?string $value): string {
        $map = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];
        $normalized = strtr((string) $value, $map);

        return preg_replace('/\D+/', '', $normalized) ?: '';
    };

    $formatPhone = static function (?string $raw) use ($toDigits): string {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $digits = $toDigits($raw);
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $pretty = substr($digits, 0, 3).' '.substr($digits, 3, 4).' '.substr($digits, 7);

            return FormatHelper::faNum($pretty);
        }

        return FormatHelper::faNum($raw);
    };

    $phone1 = trim((string) SettingsHelper::get('contact_phone', ''));
    $phone2 = trim((string) SettingsHelper::get('contact_phone_2', ''));
    $whatsapp = trim((string) SettingsHelper::get('contact_whatsapp', ''));
    $bale = trim((string) SettingsHelper::get('contact_bale', ''));

    $phone1Digits = $toDigits($phone1);
    $phone2Digits = $toDigits($phone2);

    $updatedLabel = $priceUpdatedAt
        ? FormatHelper::faDate($priceUpdatedAt)
        : FormatHelper::faDate(now());

    $hasBarLinks = $phone1 !== '' || $phone2 !== '' || $whatsapp !== '' || $bale !== '';
@endphp

<section {{ $attributes->class(['kpa-swb']) }} aria-label="بنر نرم‌افزار">
    <div class="kpa-swb__main">
        <div class="kpa-swb__copy">
            <span class="kpa-swb__badge">
                <span class="kpa-swb__dot" aria-hidden="true"></span>
                آخرین بروزرسانی قیمت‌ها: {{ $updatedLabel }}
            </span>

            <h1 class="kpa-swb__title">{{ $title }}</h1>

            @if ($subtitle)
                <p class="kpa-swb__sub">{{ $subtitle }}</p>
            @endif

            @if (count($features))
                <ul class="kpa-swb__features">
                    @foreach ($features as $feature)
                        <li>
                            <i class="fas fa-check" aria-hidden="true"></i>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="kpa-swb__actions">
            <a href="{{ $calcHref }}" class="kpa-swb__btn kpa-swb__btn--primary">
                شروع محاسبه قیمت
            </a>

            <div class="kpa-swb__actions-row">
                {{-- ترتیب RTL: اول = راست تصویر (تماس با مشاور)، دوم = چپ (واتساپ) --}}
                <a href="{{ route('consultation.booking') }}" class="kpa-swb__btn kpa-swb__btn--ghost">
                    تماس با مشاور
                </a>
                @if ($whatsapp !== '')
                    <a href="{{ $whatsapp }}" class="kpa-swb__btn kpa-swb__btn--ghost" target="_blank" rel="noopener">
                        واتساپ
                    </a>
                @else
                    <span class="kpa-swb__btn kpa-swb__btn--ghost is-disabled" aria-disabled="true">واتساپ</span>
                @endif
            </div>

            <a href="{{ route('consultation.booking') }}" class="kpa-swb__btn kpa-swb__btn--gold">
                نیازسنج هوشمند + دریافت پیش‌فاکتور
            </a>
        </div>
    </div>

    <div class="kpa-swb__bar">
        <div class="kpa-swb__bar-label">
            <strong>ارتباط مستقیم با ما</strong>
            <span>برای خرید، تکمیل بسته یا مشاوره</span>
        </div>

        @if ($hasBarLinks)
            <div class="kpa-swb__bar-links">
                {{-- ترتیب دقیق تصویر (راست به چپ): تلفن۱، تلفن۲، واتساپ، بله --}}
                @if ($phone1 !== '')
                    <a href="tel:{{ $phone1Digits ?: $phone1 }}" class="kpa-swb__chip" dir="ltr">
                        <i class="fas fa-phone" aria-hidden="true"></i>
                        <span>{{ $formatPhone($phone1) }}</span>
                    </a>
                @endif

                @if ($phone2 !== '')
                    <a href="tel:{{ $phone2Digits ?: $phone2 }}" class="kpa-swb__chip" dir="ltr">
                        <i class="fas fa-phone" aria-hidden="true"></i>
                        <span>{{ $formatPhone($phone2) }}</span>
                    </a>
                @endif

                @if ($whatsapp !== '')
                    <a href="{{ $whatsapp }}" class="kpa-swb__chip" target="_blank" rel="noopener">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <span>پیام مستقیم واتساپ</span>
                    </a>
                @endif

                @if ($bale !== '')
                    <a href="{{ $bale }}" class="kpa-swb__chip" target="_blank" rel="noopener">
                        <span class="kpa-swb__bale" aria-hidden="true">ب</span>
                        <span>پیام مستقیم بله</span>
                    </a>
                @endif
            </div>
        @endif
    </div>
</section>
