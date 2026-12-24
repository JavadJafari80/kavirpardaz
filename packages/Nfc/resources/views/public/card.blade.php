@php
    use Packages\Nfc\Services\NfcSettings;

    $design = $card->design?->toPreview() ?? [];
    $name = $card->fullName();
    $company = $card->company_name ?: NfcSettings::companyName();
    $pay = $card->payment_settings ?? [];
    $showContact = (bool) NfcSettings::get('show_contact', true);
    $accent = '#19b879';
    $pageBg = '#071426';
    $profileUrl = $card->profile_image ? asset('storage/'.$card->profile_image) : null;
    $initials = mb_substr(trim($card->first_name ?: $name), 0, 1).(filled($card->last_name) ? mb_substr($card->last_name, 0, 1) : '');

    $digits = fn (?string $value) => preg_replace('/\D+/', '', (string) $value);
    $formatPhone = function (?string $value) use ($digits) {
        $raw = $digits($value);
        if (strlen($raw) === 11) {
            return substr($raw, 0, 4).' '.substr($raw, 4, 3).' '.substr($raw, 7);
        }

        return $value;
    };
    $asUrl = function (?string $value, string $prefix = '') {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, 'mailto:') || str_starts_with($value, 'tel:')) {
            return $value;
        }

        return $prefix.$value;
    };

    $enabled = $card->actions->filter(fn ($action) => $action->is_enabled)->keyBy('action_key');
    $phone = $card->mobile ?: $card->phone;
    $socialUrl = function (?string $value, string $prefix = '') use ($asUrl) {
        $value = ltrim(trim((string) $value), '@');

        return $value === '' ? null : $asUrl($value, $prefix);
    };
    $whatsappHref = null;
    if (filled($card->whatsapp)) {
        $whatsappRaw = trim((string) $card->whatsapp);
        $whatsappHref = str_starts_with($whatsappRaw, 'http://') || str_starts_with($whatsappRaw, 'https://')
            ? $whatsappRaw
            : 'https://wa.me/'.$digits($whatsappRaw);
    }
    $socials = collect([
        ['key' => 'call', 'class' => 'phone', 'label' => 'تماس تلفنی', 'href' => $phone ? 'tel:'.$phone : null, 'icon' => 'phone', 'show' => $enabled->has('call') && filled($phone)],
        ['key' => 'whatsapp', 'class' => 'whatsapp', 'label' => 'واتساپ', 'href' => $whatsappHref, 'icon' => 'whatsapp', 'show' => filled($whatsappHref)],
        ['key' => 'telegram', 'class' => 'telegram', 'label' => 'تلگرام', 'href' => $socialUrl($card->telegram, 'https://t.me/'), 'icon' => 'telegram', 'show' => filled($card->telegram)],
        ['key' => 'instagram', 'class' => 'instagram', 'label' => 'اینستاگرام', 'href' => $socialUrl($card->instagram, 'https://instagram.com/'), 'icon' => 'instagram', 'show' => filled($card->instagram)],
        ['key' => 'bale', 'class' => 'bale', 'label' => 'بله', 'href' => $socialUrl($card->bale, 'https://ble.ir/'), 'icon' => 'bale', 'show' => filled($card->bale)],
        ['key' => 'eitaa', 'class' => 'eitaa', 'label' => 'ایتا', 'href' => $socialUrl($card->eitaa, 'https://eitaa.com/'), 'icon' => 'eitaa', 'show' => filled($card->eitaa)],
        ['key' => 'email', 'class' => 'more', 'label' => 'ایمیل', 'href' => filled($card->email) ? 'mailto:'.$card->email : null, 'icon' => 'email', 'show' => filled($card->email)],
        ['key' => 'website', 'class' => 'more', 'label' => 'وب‌سایت', 'href' => $asUrl($card->website, 'https://'), 'icon' => 'website', 'show' => filled($card->website)],
    ])->filter(fn ($item) => $item['show'] && filled($item['href']));

    $mapUrl = $card->location_url ?: (filled($card->address) ? 'https://maps.google.com/?q='.urlencode($card->address) : null);
    $hasContact = $showContact && (filled($phone) || filled($card->phone) || filled($card->email) || filled($card->website) || filled($card->address) || filled($mapUrl));
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $pageBg }}">
    <meta name="description" content="کارت ویزیت دیجیتال {{ $name }}{{ $company ? '، '.$company : '' }}">
    <title>{{ $name }} | {{ $company }}</title>
    <link rel="stylesheet" href="{{ asset('css/nfc-card.css') }}?v={{ filemtime(public_path('css/nfc-card.css')) }}">
    <style>
        :root { --green: {{ $accent }}; --bg: {{ $pageBg }}; }
        html { background: {{ $pageBg }}; }
    </style>
</head>
<body>
    <main class="profile-shell" aria-label="کارت ویزیت دیجیتال {{ $name }}">
        <header class="topbar">
            <div class="brand" aria-label="{{ $company }}">
                <img src="{{ $logoUrl }}" alt="{{ $company }}">
                <span class="brand-name">{{ $company }}</span>
            </div>
            <button class="icon-button" id="moreButton" type="button" aria-label="اشتراک‌گذاری پروفایل" title="اشتراک‌گذاری">
                @include('nfc::public.partials.icons', ['icon' => 'more'])
            </button>
        </header>

        <div class="profile-identity">
            <section class="intro" aria-labelledby="person-name">
                <div class="avatar">
                    @if ($profileUrl)
                        <img src="{{ $profileUrl }}" alt="{{ $name }}">
                    @elseif ($initials !== '')
                        <span class="avatar-fallback">{{ $initials }}</span>
                    @else
                        @include('nfc::public.partials.icons', ['icon' => 'avatar'])
                    @endif
                </div>
                <h1 id="person-name">{{ $name }}</h1>
                @if (filled($card->job_title))
                    <p class="job-title">{{ $card->job_title }}</p>
                @endif
                @if (filled($company))
                    <p class="company">{{ $company }}</p>
                @endif
            </section>

            @if ($socials->isNotEmpty())
                <nav class="socials" aria-label="راه‌های ارتباطی">
                    @foreach ($socials as $social)
                        <a class="social {{ $social['class'] }}" href="{{ $social['href'] }}" data-nfc-action="{{ $social['key'] }}" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}" @if (! in_array($social['key'], ['call', 'email'], true)) target="_blank" rel="noopener noreferrer" @endif>
                            @include('nfc::public.partials.icons', ['icon' => $social['icon']])
                        </a>
                    @endforeach
                </nav>
            @endif

            <div class="actions">
                @if ($enabled->has('save_contact'))
                    <a class="action primary" href="{{ route('nfc.vcf', $card->slug) }}" data-nfc-action="save_contact">
                        @include('nfc::public.partials.icons', ['icon' => 'plus'])
                        ذخیره مخاطب
                    </a>
                @endif
                @if ($enabled->has('share'))
                    <button class="action secondary" id="shareProfile" type="button" data-nfc-action="share">
                        @include('nfc::public.partials.icons', ['icon' => 'share'])
                        اشتراک پروفایل
                    </button>
                @endif
            </div>
        </div>

        <div class="profile-details">
            @if (session('errors') && session('errors')->any())
                <p class="nfc-error">{{ session('errors')->first() }}</p>
            @endif

            @if (filled($card->short_bio))
                <section class="panel about" aria-labelledby="about-title">
                    <h2 id="about-title">درباره من</h2>
                    <p>{{ $card->short_bio }}</p>
                </section>
            @endif

            @if (filled($card->extra_info))
                <section class="panel about" aria-labelledby="extra-title">
                    <h2 id="extra-title">اطلاعات تکمیلی</h2>
                    <p>{{ $card->extra_info }}</p>
                </section>
            @endif

            @if ($hasContact || $card->payment_enabled || $enabled->has('qr') || $enabled->has('directions'))
                <section class="panel contact" aria-labelledby="contact-title">
                    <h2 id="contact-title">اطلاعات تماس</h2>
                    <div class="contact-list">
                        @if ($showContact && filled($card->mobile))
                            <div class="contact-row">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'phone'])</span>
                                <div class="contact-copy"><small>شماره همراه</small><a href="tel:{{ $card->mobile }}" dir="ltr" data-nfc-action="call">{{ $formatPhone($card->mobile) }}</a></div>
                            </div>
                        @endif
                        @if ($showContact && filled($card->phone))
                            <div class="contact-row">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'phone'])</span>
                                <div class="contact-copy"><small>تلفن</small><a href="tel:{{ $card->phone }}" dir="ltr" data-nfc-action="call">{{ $card->phone }}{{ $card->extension ? ' داخلی '.$card->extension : '' }}</a></div>
                            </div>
                        @endif
                        @if ($showContact && filled($card->email))
                            <div class="contact-row contact-row--wide">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'email'])</span>
                                <div class="contact-copy"><small>ایمیل</small><a href="mailto:{{ $card->email }}" data-nfc-action="email">{{ $card->email }}</a></div>
                            </div>
                        @endif
                        @if ($showContact && filled($card->website))
                            <div class="contact-row contact-row--wide">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'website'])</span>
                                <div class="contact-copy"><small>وب‌سایت</small><a href="{{ $asUrl($card->website, 'https://') }}" target="_blank" rel="noopener noreferrer" data-nfc-action="website">{{ $card->website }}</a></div>
                            </div>
                        @endif
                        @if ($showContact && (filled($card->address) || filled($mapUrl)))
                            <div class="contact-row contact-row--wide">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'map'])</span>
                                <div class="contact-copy">
                                    <small>موقعیت مکانی</small>
                                    @if ($mapUrl)
                                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" data-nfc-action="directions">{{ $card->address ?: 'مشاهده روی نقشه' }}</a>
                                    @else
                                        <span>{{ $card->address }}</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @if ($enabled->has('qr'))
                            <div class="contact-row">
                                <span class="contact-icon" aria-hidden="true">@include('nfc::public.partials.icons', ['icon' => 'qr'])</span>
                                <div class="contact-copy"><small>کد QR</small><button type="button" id="qrButton" data-nfc-action="qr">نمایش QR کارت</button></div>
                            </div>
                        @endif
                    </div>
                    @if ($card->payment_enabled)
                        <button class="action payment" id="paymentButton" type="button" data-nfc-action="payment">
                            @include('nfc::public.partials.icons', ['icon' => 'pay'])
                            {{ $pay['payment_button_title'] ?? 'پرداخت آنلاین' }}
                        </button>
                        <p class="payment-note">پرداخت از طریق درگاه امن بانکی انجام می‌شود.</p>
                    @endif
                </section>
            @endif
        </div>

        <footer class="footer">کارت ویزیت دیجیتال · {{ $company }}</footer>
    </main>

    @if ($card->payment_enabled)
        <div class="sheet-backdrop {{ session('errors') && session('errors')->any() ? 'open' : '' }}" id="paymentBackdrop" aria-hidden="{{ session('errors') && session('errors')->any() ? 'false' : 'true' }}">
            <section class="payment-sheet" role="dialog" aria-modal="true" aria-labelledby="paymentSheetTitle">
                <div class="sheet-handle" aria-hidden="true"></div>
                <div class="sheet-heading">
                    <h2 id="paymentSheetTitle">{{ $pay['form_title'] ?? 'پرداخت آنلاین' }}</h2>
                    <button class="icon-button" id="closePayment" type="button" aria-label="بستن پنجره پرداخت">
                        @include('nfc::public.partials.icons', ['icon' => 'close'])
                    </button>
                </div>
                <p class="sheet-description">{{ $pay['form_description'] ?: 'مبلغ موردنظر را وارد کنید. پس از تأیید، به صفحه امن بانک منتقل می‌شوید.' }}</p>
                <form method="POST" action="{{ route('nfc.pay', $card->slug) }}">
                    @csrf
                    <label class="sheet-field">نام و نام خانوادگی
                        <input class="sheet-input" name="payer_name" value="{{ old('payer_name') }}" required>
                    </label>
                    <label class="sheet-field">شماره موبایل
                        <input class="sheet-input" name="payer_mobile" value="{{ old('payer_mobile') }}" inputmode="numeric" required>
                    </label>
                    <label class="sheet-field">مبلغ پرداخت (تومان)
                        @if (($pay['amount_mode'] ?? 'custom') === 'fixed' || ($pay['amount_mode'] ?? '') === 'admin')
                            <input class="sheet-input" name="amount" value="{{ $pay['fixed_amount'] ?? $pay['default_amount'] }}" readonly>
                        @elseif (($pay['amount_mode'] ?? '') === 'suggested')
                            <select class="sheet-input" name="amount" required>
                                @foreach (($pay['suggested_amounts'] ?? []) as $suggested)
                                    <option value="{{ $suggested }}">{{ number_format($suggested) }}</option>
                                @endforeach
                            </select>
                        @else
                            <input class="sheet-input" name="amount" id="nfc-amount" value="{{ old('amount') }}" inputmode="numeric" required>
                        @endif
                        <div class="nfc-words" id="nfc-words"></div>
                    </label>
                    <label class="sheet-field">توضیحات
                        <textarea class="sheet-input" name="description" rows="2">{{ old('description') }}</textarea>
                    </label>
                    <div class="payment-method">
                        @include('nfc::public.partials.icons', ['icon' => 'pay'])
                        <div>درگاه پرداخت بانکی<small>پس از ثبت اطلاعات، به صفحه امن بانک منتقل می‌شوید.</small></div>
                    </div>
                    <button class="action primary sheet-submit" type="submit">ادامه پرداخت</button>
                </form>
            </section>
        </div>
    @endif

    @if ($enabled->has('qr'))
        <div class="sheet-backdrop" id="qrBackdrop" aria-hidden="true">
            <section class="payment-sheet" role="dialog" aria-modal="true" aria-labelledby="qrSheetTitle">
                <div class="sheet-handle" aria-hidden="true"></div>
                <div class="sheet-heading">
                    <h2 id="qrSheetTitle">QR کارت</h2>
                    <button class="icon-button" id="closeQr" type="button" aria-label="بستن QR">
                        @include('nfc::public.partials.icons', ['icon' => 'close'])
                    </button>
                </div>
                <div class="qr-box">
                    <img src="{{ route('nfc.qr', $card->slug) }}" alt="QR {{ $name }}">
                    <div><a href="{{ route('nfc.qr.download', $card->slug) }}">دانلود QR</a></div>
                </div>
            </section>
        </div>
    @endif

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script>
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const toast = document.getElementById('toast');
        let toastTimer;
        function notify(message) {
            toast.textContent = message;
            toast.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
        }
        function track(type) {
            fetch(@json(route('nfc.event', $card->slug)), {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                body: JSON.stringify({type})
            }).catch(() => {});
        }
        function openSheet(id) {
            const sheet = document.getElementById(id);
            if (!sheet) return;
            sheet.classList.add('open');
            sheet.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
        function closeSheet(id) {
            const sheet = document.getElementById(id);
            if (!sheet) return;
            sheet.classList.remove('open');
            sheet.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
        async function shareProfile() {
            const data = { title: @json($name.' | '.$company), text: @json('کارت ویزیت دیجیتال '.$name), url: @json($card->publicUrl()) };
            if (navigator.share) {
                try { await navigator.share(data); }
                catch (error) { if (error && error.name !== 'AbortError') notify('اشتراک‌گذاری انجام نشد.'); }
            } else {
                try {
                    await navigator.clipboard.writeText(data.url);
                    notify('لینک پروفایل کپی شد.');
                } catch (_) {
                    notify('امکان کپی خودکار نیست؛ آدرس صفحه را کپی کنید.');
                }
            }
        }

        document.querySelectorAll('[data-nfc-action]').forEach((el) => {
            el.addEventListener('click', (event) => {
                const type = el.getAttribute('data-nfc-action');
                track(type === 'payment' ? 'payment_start' : type);
                if (type === 'payment') {
                    event.preventDefault();
                    openSheet('paymentBackdrop');
                }
                if (type === 'qr') {
                    event.preventDefault();
                    openSheet('qrBackdrop');
                }
                if (type === 'share') {
                    event.preventDefault();
                    shareProfile();
                }
            });
        });

        document.getElementById('moreButton')?.addEventListener('click', () => {
            track('share');
            shareProfile();
        });
        document.getElementById('closePayment')?.addEventListener('click', () => closeSheet('paymentBackdrop'));
        document.getElementById('closeQr')?.addEventListener('click', () => closeSheet('qrBackdrop'));
        document.getElementById('paymentBackdrop')?.addEventListener('click', (event) => {
            if (event.target.id === 'paymentBackdrop') closeSheet('paymentBackdrop');
        });
        document.getElementById('qrBackdrop')?.addEventListener('click', (event) => {
            if (event.target.id === 'qrBackdrop') closeSheet('qrBackdrop');
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            closeSheet('paymentBackdrop');
            closeSheet('qrBackdrop');
        });

        const amount = document.getElementById('nfc-amount');
        const words = document.getElementById('nfc-words');
        function toWords(n) {
            if (!n) return '';
            const ones = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
            const teens = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
            const tens = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
            const hundreds = ['', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];
            const underThousand = (num) => {
                const chunks = [];
                const hundred = Math.floor(num / 100);
                const rest = num % 100;
                if (hundred) chunks.push(hundreds[hundred]);
                if (rest >= 10 && rest < 20) chunks.push(teens[rest - 10]);
                else {
                    const ten = Math.floor(rest / 10);
                    const one = rest % 10;
                    if (ten) chunks.push(tens[ten]);
                    if (one) chunks.push(ones[one]);
                }
                return chunks.join(' و ');
            };
            const scales = [[1000000000, 'میلیارد'], [1000000, 'میلیون'], [1000, 'هزار']];
            const parts = [];
            let rest = n;
            scales.forEach(([value, label]) => {
                if (rest >= value) {
                    parts.push(underThousand(Math.floor(rest / value)) + ' ' + label);
                    rest %= value;
                }
            });
            if (rest) parts.push(underThousand(rest));
            return parts.join(' و ') + ' تومان';
        }
        amount?.addEventListener('input', () => {
            const raw = amount.value.replace(/[^\d۰-۹]/g, '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
            amount.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            words.textContent = toWords(Number(raw));
        });
    </script>
</body>
</html>
