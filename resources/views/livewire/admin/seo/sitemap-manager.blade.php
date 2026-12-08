<div class="kp-sitemap" x-data="{ copied: false }">
<style>
    .kp-sitemap { direction: rtl; }
    .kp-sitemap__hero {
        display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: flex-start;
        margin-bottom: 1.25rem;
    }
    .kp-sitemap__hero h2 { margin: 0 0 .35rem; font-size: 1.35rem; font-weight: 800; color: #042530; }
    .kp-sitemap__hero p { margin: 0; color: #5c6661; font-size: .9rem; }
    .kp-sitemap__alert {
        display: flex; align-items: center; gap: .65rem; padding: .85rem 1rem; border-radius: .85rem;
        margin-bottom: 1rem; font-weight: 700; font-size: .9rem;
    }
    .kp-sitemap__alert--success { background: #edfaf3; color: #076e57; border: 1px solid rgb(7 110 87 / .18); }
    .kp-sitemap__alert--danger { background: #fdeceb; color: #b84b42; border: 1px solid rgb(184 75 66 / .2); }
    .kp-sitemap__stats {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .85rem; margin-bottom: 1rem;
    }
    .kp-sitemap__stat {
        background: #fff; border: 1px solid rgb(4 37 48 / .08); border-radius: 1rem; padding: 1rem 1.1rem;
        box-shadow: 0 8px 24px -16px rgb(4 37 48 / .25);
    }
    .kp-sitemap__stat-label { display: block; color: #758078; font-size: .78rem; font-weight: 700; margin-bottom: .45rem; }
    .kp-sitemap__stat-value { font-size: 1.45rem; color: #042530; font-weight: 900; }
    .kp-sitemap__stat-value--sm { font-size: 1rem; }
    .kp-sitemap__pill {
        display: inline-flex; align-items: center; padding: .2rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 800;
    }
    .kp-sitemap__pill.is-on { background: #edfaf3; color: #076e57; }
    .kp-sitemap__pill.is-off { background: #f4f4f5; color: #71717a; }
    .kp-sitemap__pill.is-warn { background: #fff8e8; color: #92701f; }
    .kp-sitemap__grid { display: grid; grid-template-columns: 1.2fr .8fr; gap: 1rem; margin-bottom: 1rem; }
    .kp-sitemap__card {
        background: #fff; border: 1px solid rgb(4 37 48 / .08); border-radius: 1rem; padding: 1.15rem 1.25rem;
        box-shadow: 0 8px 24px -16px rgb(4 37 48 / .25);
    }
    .kp-sitemap__card--wide { margin-bottom: 1rem; }
    .kp-sitemap__card h3 { margin: 0 0 .5rem; font-size: 1.05rem; font-weight: 800; color: #042530; }
    .kp-sitemap__hint { margin: 0 0 .85rem; color: #5c6661; font-size: .86rem; }
    .kp-sitemap__url-row { display: flex; gap: .65rem; align-items: center; flex-wrap: wrap; margin-bottom: .9rem; }
    .kp-sitemap__url {
        flex: 1 1 16rem; min-width: 0; background: #f7fbf9; border: 1px solid rgb(4 37 48 / .1);
        border-radius: .75rem; padding: .7rem .85rem; font-size: .82rem; direction: ltr; text-align: left;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .kp-sitemap__actions { display: flex; flex-wrap: wrap; gap: .55rem; }
    .kp-sitemap__steps { margin: 0; padding-inline-start: 1.15rem; color: #454c59; font-size: .88rem; line-height: 1.9; }
    .kp-sitemap__steps code, .kp-sitemap__meta code { direction: ltr; font-size: .8rem; }
    .kp-sitemap__meta { margin: .9rem 0 0; color: #758078; font-size: .82rem; font-weight: 700; }
    .kp-sitemap__card-head { display: flex; justify-content: space-between; gap: .75rem; align-items: baseline; margin-bottom: .75rem; }
    .kp-sitemap__card-head span { color: #758078; font-size: .8rem; font-weight: 700; }
    .kp-sitemap__xml {
        margin: 0; max-height: 280px; overflow: auto; background: #042530; color: #b2d235;
        border-radius: .85rem; padding: 1rem; font-size: .75rem; line-height: 1.55; white-space: pre-wrap; word-break: break-word;
    }
    .kp-sitemap__empty {
        padding: 1.5rem; text-align: center; color: #758078; background: #f7fbf9; border-radius: .85rem; font-weight: 700;
    }
    .kp-sitemap__table-wrap { margin-top: 1rem; overflow: auto; border: 1px solid rgb(4 37 48 / .08); border-radius: .85rem; }
    .kp-sitemap__table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .kp-sitemap__table th, .kp-sitemap__table td { padding: .65rem .75rem; border-bottom: 1px solid rgb(4 37 48 / .06); text-align: right; }
    .kp-sitemap__table th { background: #f7fbf9; color: #042530; font-weight: 800; white-space: nowrap; }
    .kp-sitemap__table a { color: #076e57; text-decoration: none; word-break: break-all; }
    .kp-sitemap__table a:hover { text-decoration: underline; }
    @media (max-width: 1100px) {
        .kp-sitemap__stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .kp-sitemap__grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .kp-sitemap__stats { grid-template-columns: 1fr; }
        .kp-sitemap__hero-actions, .kp-sitemap__actions { width: 100%; }
        .kp-sitemap__hero-actions .btn-admin-primary,
        .kp-sitemap__actions .btn-admin-secondary,
        .kp-sitemap__actions .btn-admin-warning { width: 100%; justify-content: center; }
    }
</style>
    <div class="kp-sitemap__hero">
        <div>
            <h2>مدیریت نقشه سایت</h2>
            <p>تولید، مشاهده و دانلود XML Sitemap برای ثبت در Google Search Console</p>
        </div>
        <div class="kp-sitemap__hero-actions">
            <button type="button" class="btn-admin-primary" wire:click="regenerate" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="regenerate">
                    <i class="fas fa-rotate"></i>
                    به‌روزرسانی نقشه سایت
                </span>
                <span wire:loading wire:target="regenerate">
                    <i class="fas fa-spinner fa-spin"></i>
                    در حال تولید...
                </span>
            </button>
        </div>
    </div>

    @if($statusMessage !== '')
        <div class="kp-sitemap__alert kp-sitemap__alert--{{ $statusType === 'danger' ? 'danger' : 'success' }}" role="status">
            <i class="fas {{ $statusType === 'danger' ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i>
            <span>{{ $statusMessage }}</span>
        </div>
    @endif

    <div class="kp-sitemap__stats">
        <div class="kp-sitemap__stat">
            <span class="kp-sitemap__stat-label">تعداد URLها</span>
            <strong class="kp-sitemap__stat-value">{{ number_format($status['url_count']) }}</strong>
        </div>
        <div class="kp-sitemap__stat">
            <span class="kp-sitemap__stat-label">آخرین به‌روزرسانی</span>
            <strong class="kp-sitemap__stat-value kp-sitemap__stat-value--sm">
                @if($status['generated_at'])
                    {{ \Morilog\Jalali\Jalalian::fromDateTime(\Illuminate\Support\Carbon::parse($status['generated_at']))->format('Y/m/d H:i') }}
                @else
                    هنوز تولید نشده
                @endif
            </strong>
        </div>
        <div class="kp-sitemap__stat">
            <span class="kp-sitemap__stat-label">وضعیت نقشه سایت</span>
            <strong class="kp-sitemap__stat-value kp-sitemap__stat-value--sm">
                <span class="kp-sitemap__pill {{ $status['enabled'] ? 'is-on' : 'is-off' }}">
                    {{ $status['enabled'] ? 'فعال' : 'غیرفعال' }}
                </span>
            </strong>
        </div>
        <div class="kp-sitemap__stat">
            <span class="kp-sitemap__stat-label">دسترسی عمومی</span>
            <strong class="kp-sitemap__stat-value kp-sitemap__stat-value--sm">
                @if(! $status['enabled'])
                    <span class="kp-sitemap__pill is-off">HTTP 404</span>
                @elseif($status['file_exists'])
                    <span class="kp-sitemap__pill is-on">HTTP 200</span>
                @else
                    <span class="kp-sitemap__pill is-warn">نیاز به تولید</span>
                @endif
            </strong>
        </div>
    </div>

    <div class="kp-sitemap__grid">
        <section class="kp-sitemap__card">
            <h3>آدرس نقشه سایت</h3>
            <p class="kp-sitemap__hint">این آدرس را در Google Search Console ثبت کنید.</p>
            <div class="kp-sitemap__url-row">
                <code class="kp-sitemap__url" id="kp-sitemap-url">{{ $status['public_url'] }}</code>
                <button
                    type="button"
                    class="btn-admin-secondary"
                    @click="
                        navigator.clipboard.writeText(@js($status['public_url']));
                        copied = true;
                        setTimeout(() => copied = false, 1800);
                    "
                >
                    <i class="fas fa-copy"></i>
                    <span x-text="copied ? 'کپی شد' : 'کپی آدرس'"></span>
                </button>
            </div>

            <div class="kp-sitemap__actions">
                <a href="{{ $status['public_url'] }}" target="_blank" rel="noopener" class="btn-admin-secondary">
                    <i class="fas fa-up-right-from-square"></i>
                    مشاهده نقشه سایت
                </a>
                <a href="{{ $downloadUrl }}" class="btn-admin-secondary">
                    <i class="fas fa-download"></i>
                    دانلود XML
                </a>
                <button type="button" class="btn-admin-warning" wire:click="toggleEnabled" wire:loading.attr="disabled">
                    <i class="fas {{ $enabled ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                    {{ $enabled ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}
                </button>
            </div>
        </section>

        <section class="kp-sitemap__card">
            <h3>راهنمای Search Console</h3>
            <ol class="kp-sitemap__steps">
                <li>نقشه سایت را با دکمه «به‌روزرسانی» تولید کنید.</li>
                <li>آدرس <code>{{ $status['public_url'] }}</code> را کپی کنید.</li>
                <li>در Google Search Console مسیر Sitemaps را باز کنید و آدرس را Submit کنید.</li>
                <li>فایل <code>robots.txt</code> سایت نیز به همین آدرس اشاره می‌کند.</li>
            </ol>
            <p class="kp-sitemap__meta">
                حجم فایل:
                {{ $status['file_exists'] ? number_format($status['file_size'] / 1024, 1).' KB' : '—' }}
            </p>
        </section>
    </div>

    <section class="kp-sitemap__card kp-sitemap__card--wide">
        <div class="kp-sitemap__card-head">
            <h3>پیش‌نمایش XML</h3>
            <span>{{ min(count($previewEntries), 80) }} آدرس نمونه از آخرین داده‌ها</span>
        </div>

        @if($previewXml)
            <pre class="kp-sitemap__xml" dir="ltr">{{ \Illuminate\Support\Str::limit($previewXml, 12000, "\n…") }}</pre>
        @else
            <div class="kp-sitemap__empty">
                هنوز فایلی تولید نشده است. روی «به‌روزرسانی نقشه سایت» کلیک کنید.
            </div>
        @endif

        @if(count($previewEntries) > 0)
            <div class="kp-sitemap__table-wrap">
                <table class="kp-sitemap__table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>آدرس</th>
                            <th>آخرین تغییر</th>
                            <th>اولویت</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($previewEntries as $i => $entry)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td dir="ltr"><a href="{{ $entry['loc'] }}" target="_blank" rel="noopener">{{ $entry['loc'] }}</a></td>
                                <td dir="ltr">{{ $entry['lastmod'] ? \Illuminate\Support\Carbon::parse($entry['lastmod'])->format('Y-m-d') : '—' }}</td>
                                <td>{{ $entry['priority'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
