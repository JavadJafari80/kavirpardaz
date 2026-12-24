@section('title','تنظیمات' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))
<div class="premium-settings-wrapper">

    <div class="settings-hero-header">
        <div class="header-text">
            <h2>تنظیمات مکانیزه سیستم</h2>
            <p>پیکربندی هویت برند، لایه‌های امنیتی، سرویس‌های متصل و ابزارهای نگهداری هسته لاراولی</p>
        </div>

        @if($activeTab !== 'tools')
            <button type="button" wire:click="saveSettings" wire:loading.attr="disabled" class="premium-save-btn">
                <span wire:loading.remove wire:target="saveSettings">
                    <i class="fas fa-cloud-arrow-up"></i>
                    <span>ذخیره کل تغییرات</span>
                </span>
                <span wire:loading wire:target="saveSettings">
                    <i class="fas fa-spinner fa-spin"></i>
                    <span>در حال ذخیره...</span>
                </span>
            </button>
        @endif
    </div>

    <div class="premium-tabs-navbar">
        <button wire:click="changeTab('branding')" class="pill-tab-link {{ $activeTab === 'branding' ? 'active' : '' }}">
            <i class="fas fa-palette"></i>
            <span>برندینگ و ظاهر</span>
        </button>
        <button wire:click="changeTab('security')" class="pill-tab-link {{ $activeTab === 'security' ? 'active' : '' }}">
            <i class="fas fa-shield-halved"></i>
            <span>عضویت و دسترسی</span>
        </button>
        <button wire:click="changeTab('mailing')" class="pill-tab-link {{ $activeTab === 'mailing' ? 'active' : '' }}">
            <i class="fas fa-envelope"></i>
            <span>تنظیمات SMTP</span>
        </button>
        <button wire:click="changeTab('contact')" class="pill-tab-link {{ $activeTab === 'contact' ? 'active' : '' }}">
            <i class="fas fa-address-book"></i>
            <span>اطلاعات تماس</span>
        </button>
        <button wire:click="changeTab('payment')" class="pill-tab-link {{ $activeTab === 'payment' ? 'active' : '' }}">
            <i class="fas fa-credit-card"></i>
            <span>درگاه پرداخت</span>
        </button>
        <button wire:click="changeTab('sms')" class="pill-tab-link {{ $activeTab === 'sms' ? 'active' : '' }}">
            <i class="fas fa-comment-sms"></i>
            <span>پیامک</span>
        </button>
        <button wire:click="changeTab('tools')" class="pill-tab-link {{ $activeTab === 'tools' ? 'active' : '' }}">
            <i class="fas fa-screwdriver-wrench"></i>
            <span>ابزارهای هسته</span>
        </button>
    </div>

    @if (session()->has('success'))
        <div class="premium-alert-toast">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="premium-alert-toast" style="background:#fef2f2;color:#b91c1c;border-color:#fecaca;">
            <i class="fas fa-circle-exclamation"></i>
            <div>
                <span>لطفاً خطاهای فرم را بررسی کنید:</span>
                <ul class="mt-2 list-disc pr-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="premium-content-space">

        <div class="premium-card {{ $activeTab === 'branding' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>هویت بصری و اطلاعات پایه</h3>
                <p>نام تجاری، توضیحات پلتفرم و فایل‌های گرافیکی لوگو</p>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>نام و عنوان وب‌سایت</label>
                    <div class="premium-input-box">
                        <i class="fas fa-font field-icon"></i>
                        <input type="text" wire:model.defer="site_title">
                    </div>
                    @error('site_title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>توضیحات متا (SEO Description)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-align-right field-icon"></i>
                        <input type="text" wire:model.defer="site_description" placeholder="توضیحات کوتاه برای موتورهای جستجو...">
                    </div>
                </div>
            </div>

            <div class="premium-uploader-row">
                <div class="modern-file-card">
                    <div class="file-info">
                        <h5>لوگوی اصلی پلتفرم</h5>
                        <p>فرمت‌های مجاز: SVG, PNG (حداکثر ۱ مگابایت)</p>
                    </div>
                    <div class="file-action-zone">
                        @if ($logo_main)
                            <img src="{{ $logo_main->temporaryUrl() }}" class="circle-preview" alt="لوگوی اصلی">
                        @elseif($existing_logo_main && \Illuminate\Support\Facades\Storage::disk('public')->exists($existing_logo_main))
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($existing_logo_main) }}" class="circle-preview" alt="لوگوی اصلی">
                        @else
                            <div class="avatar-placeholder"><i class="fas fa-image"></i></div>
                        @endif
                        <label class="custom-file-trigger">
                            <input type="file" wire:model.live="logo_main" accept="image/*">
                            <span>آپدیت فایل</span>
                        </label>
                            <div wire:loading wire:target="logo_main">
                                در حال آپلود...
                            </div>

                            @error('logo_main')
                            <span>{{ $message }}</span>
                            @enderror
                    </div>
                </div>

                <div class="modern-file-card">
                    <div class="file-info">
                        <h5>لوگوی سایدبار ادمین</h5>
                        <p>ترجیحاً نسخه افقی بدون بک‌گراند</p>
                    </div>
                    <div class="file-action-zone">
                        @if ($logo_admin)
                            <img src="{{ $logo_admin->temporaryUrl() }}" class="circle-preview" alt="لوگوی ادمین">
                        @elseif($existing_logo_admin && \Illuminate\Support\Facades\Storage::disk('public')->exists($existing_logo_admin))
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($existing_logo_admin) }}" class="circle-preview" alt="لوگوی ادمین">
                        @else
                            <div class="avatar-placeholder"><i class="fas fa-window-maximize"></i></div>
                        @endif
                        <label class="custom-file-trigger">
                            <input type="file" wire:model.live="logo_admin" accept="image/*">
                            <span>آپدیت فایل</span>
                        </label>
                    </div>
                </div>

                <div class="modern-file-card">
                    <div class="file-info">
                        <h5>نمادک سایت (Favicon)</h5>
                        <p>آیکون کوچک مرورگر (فرمت ICO یا PNG)</p>
                    </div>
                    <div class="file-action-zone">
                        @if ($favicon)
                            @if (method_exists($favicon, 'isPreviewable') && $favicon->isPreviewable())
                                <img src="{{ $favicon->temporaryUrl() }}" class="circle-preview favicon-preview" alt="فاویکون">
                            @else
                                <div class="avatar-placeholder favicon-preview">
                                    <i class="fas fa-bookmark"></i>
                                    <span class="mt-1 text-xs text-slate-500">{{ $favicon->getClientOriginalName() }}</span>
                                </div>
                            @endif
                        @elseif($existing_favicon && \Illuminate\Support\Facades\Storage::disk('public')->exists($existing_favicon))
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($existing_favicon) }}" class="circle-preview favicon-preview" alt="فاویکون">
                        @else
                            <div class="avatar-placeholder"><i class="fas fa-bookmark"></i></div>
                        @endif
                        <label class="custom-file-trigger">
                            <input type="file" wire:model.live="favicon" accept=".ico,.png,.jpg,.jpeg,.svg,image/x-icon,image/png,image/jpeg,image/svg+xml">
                            <span>آپدیت فایل</span>
                        </label>
                        <div wire:loading wire:target="favicon" class="text-xs text-slate-500">
                            در حال آپلود...
                        </div>
                        @error('favicon')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'security' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>مدیریت ثبت‌نام و وضعیت پلتفرم</h3>
                <p>تنظیمات احراز هویت کاربران و لایه‌های دسترسی عمومی</p>
            </div>

            <div class="toggle-switch-list">
                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>امکان ثبت‌نام کاربران جدید</h5>
                        <p>در صورت غیرفعال‌سازی، فقط مدیران قادر به تعریف کاربر جدید خواهند بود.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="allow_registration">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>اجبار به تأیید ایمیل (Verify Email)</h5>
                        <p>کاربران پس از ثبت نام برای کار با پنل باید ایمیل خود را فعال کنند.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="email_verification_required">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div class="toggle-row-item text-danger-zone">
                    <div class="toggle-text">
                        <h5>حالت تعمیر و نگهداری (Maintenance Mode)</h5>
                        <p>قفل کردن موقت فرانت‌سایت و نمایش صفحه «در دست تعمیر» به کاربران عادی.</p>
                    </div>
                    <label class="ios-switch switch-danger">
                        <input type="checkbox" wire:model.live="maintenance_mode">
                        <span class="ios-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'mailing' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>تنظیمات سرور ایمیل (SMTP)</h3>
                <p>پیکربندی درگاه ارسال ایمیل‌های سیستم، بازیابی رمز و اعلان‌ها</p>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>درایور ایمیل (Mailer)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-envelope field-icon"></i>
                        <select wire:model.defer="mail_mailer" class="premium-select-field w-100">
                            <option value="smtp">SMTP</option>
                            <option value="sendmail">Sendmail</option>
                            <option value="log">Log (تست)</option>
                            <option value="array">Array (تست)</option>
                        </select>
                    </div>
                    @error('mail_mailer') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>میزبان ایمیل (Mail Host)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-server field-icon"></i>
                        <input type="text" wire:model.defer="mail_host" class="rtl-technical-input" placeholder="smtp.mailtrap.io">
                    </div>
                </div>
                <div class="input-block">
                    <label>پورت (Port)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-hashtag field-icon"></i>
                        <input type="text" wire:model.defer="mail_port" class="rtl-technical-input" placeholder="587">
                    </div>
                </div>
                <div class="input-block">
                    <label>نام کاربری SMTP</label>
                    <div class="premium-input-box">
                        <i class="fas fa-user field-icon"></i>
                        <input type="text" wire:model.defer="mail_username" class="rtl-technical-input">
                    </div>
                </div>
                <div class="input-block">
                    <label>رمز عبور SMTP</label>
                    <div class="premium-input-box">
                        <i class="fas fa-key field-icon"></i>
                        <input type="password" wire:model.defer="mail_password" class="rtl-technical-input" placeholder="{{ $existing_mail_password ? 'برای تغییر وارد کنید (خالی = بدون تغییر)' : 'رمز عبور SMTP' }}" autocomplete="new-password">
                    </div>
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'contact' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>اطلاعات تماس</h3>
                <p>تلفن‌ها و پیام‌رسان‌های بنر صفحات نرم‌افزار و بخش‌های عمومی سایت</p>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>ایمیل تماس</label>
                    <div class="premium-input-box">
                        <i class="fas fa-envelope field-icon"></i>
                        <input type="email" wire:model.defer="contact_email" placeholder="info@example.com">
                    </div>
                </div>
                <div class="input-block">
                    <label>آدرس</label>
                    <div class="premium-input-box">
                        <i class="fas fa-location-dot field-icon"></i>
                        <input type="text" wire:model.defer="address" placeholder="آدرس دفتر یا سازمان">
                    </div>
                </div>
                <div class="input-block">
                    <label>ساعات کاری (نوار بالای سایت)</label>
                    <div class="premium-input-box">
                        <i class="far fa-clock field-icon"></i>
                        <input type="text" wire:model.defer="working_hours" placeholder="مثلاً شنبه تا چهارشنبه ۹ تا ۲۱">
                    </div>
                </div>

                <div class="input-block" style="grid-column: 1 / -1; margin-top: 4px;">
                    <label style="font-weight:800;color:#042530;">تلفن‌های بنر نرم‌افزار</label>
                    <p style="margin:4px 0 0;font-size:12px;color:#758078;">ترتیب نمایش در بنر: تلفن اول، سپس تلفن دوم</p>
                </div>
                <div class="input-block">
                    <label>تلفن اول</label>
                    <div class="premium-input-box">
                        <i class="fas fa-phone field-icon"></i>
                        <input type="text" wire:model.defer="contact_phone" placeholder="021 8887 6606" dir="ltr">
                    </div>
                </div>
                <div class="input-block">
                    <label>تلفن دوم</label>
                    <div class="premium-input-box">
                        <i class="fas fa-phone field-icon"></i>
                        <input type="text" wire:model.defer="contact_phone_2" placeholder="021 8887 6605" dir="ltr">
                    </div>
                </div>

                <div class="input-block" style="grid-column: 1 / -1; margin-top: 4px;">
                    <label style="font-weight:800;color:#042530;">پیام‌رسان‌های بنر نرم‌افزار</label>
                    <p style="margin:4px 0 0;font-size:12px;color:#758078;">ترتیب نمایش بعد از تلفن‌ها: واتساپ، سپس بله</p>
                </div>
                <div class="input-block">
                    <label>لینک واتساپ</label>
                    <div class="premium-input-box">
                        <i class="fab fa-whatsapp field-icon"></i>
                        <input type="url" wire:model.defer="contact_whatsapp" placeholder="https://wa.me/98912..." dir="ltr">
                    </div>
                </div>
                <div class="input-block">
                    <label>لینک بله</label>
                    <div class="premium-input-box">
                        <i class="fas fa-comment field-icon"></i>
                        <input type="url" wire:model.defer="contact_bale" placeholder="https://ble.ir/..." dir="ltr">
                    </div>
                </div>

                <div class="input-block" style="grid-column: 1 / -1; margin-top: 10px;">
                    <label style="font-weight:800;color:#042530;">نمادهای اعتماد فوتر</label>
                    <p style="margin:4px 0 0;font-size:12px;color:#758078;">
                        اگر لینک را خالی بگذارید، همان نماد در فوتر به‌صورت «منقضی‌شده» نمایش داده می‌شود.
                    </p>
                </div>
                <div class="input-block">
                    <label>لینک نماد اعتماد الکترونیکی</label>
                    <div class="premium-input-box">
                        <i class="fas fa-certificate field-icon"></i>
                        <input type="url" wire:model.defer="trust_enamad_url" placeholder="https://trustseal.enamad.ir/..." dir="ltr">
                    </div>
                    @error('trust_enamad_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>لینک نماد زرین‌پال</label>
                    <div class="premium-input-box">
                        <i class="fas fa-shield-halved field-icon"></i>
                        <input type="url" wire:model.defer="trust_zarinpal_url" placeholder="https://www.zarinpal.com/..." dir="ltr">
                    </div>
                    @error('trust_zarinpal_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>لینک نماد ساماندهی / نشان ملی ثبت</label>
                    <div class="premium-input-box">
                        <i class="fas fa-stamp field-icon"></i>
                        <input type="url" wire:model.defer="trust_samandehi_url" placeholder="https://logo.samandehi.ir/..." dir="ltr">
                    </div>
                    @error('trust_samandehi_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'payment' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>پیکربندی درگاه‌های پرداخت</h3>
                <p>فعال‌سازی چنددرگاهی و انتخاب درگاه پیش‌فرض برای چک‌اوت نرم‌افزار، فروشگاه و مشاوره</p>
            </div>

            <div class="premium-form-grid" style="margin-bottom: 1.5rem;">
                <div class="input-block">
                    <label>درگاه فعال (پیش‌فرض)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-building-columns field-icon"></i>
                        <select wire:model.defer="payment_active_gateway" class="premium-select-field w-100">
                            @foreach($paymentGateways as $name => $label)
                                <option value="{{ $name }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('payment_active_gateway') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="toggle-switch-list" style="margin-bottom: 1.75rem;">
                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>درگاه آزمایشی (Sandbox)</h5>
                        <p>برای تست جریان پرداخت بدون اتصال به بانک واقعی.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="payment_gateway_sandbox_enabled">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>زرین‌پال</h5>
                        <p>درگاه آنلاین استاندارد؛ مرچنت‌آیدی را از پنل زرین‌پال بگیرید.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="payment_gateway_zarinpal_enabled">
                        <span class="ios-slider"></span>
                    </label>
                </div>

                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>سداد (بانک ملی)</h5>
                        <p>اعتبارنامه‌ها از فایل محیط (.env) خوانده می‌شوند؛ اینجا فقط فعال/غیرفعال می‌شود.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="payment_gateway_sadad_enabled">
                        <span class="ios-slider"></span>
                    </label>
                </div>
            </div>

            <div class="card-inner-header" style="margin-top: 0.5rem;">
                <h3>تنظیمات زرین‌پال</h3>
                <p>API نسخه ۴؛ حالت سندباکس برای تست و حالت عملیاتی برای پذیرنده واقعی</p>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>مرچنت‌آیدی (Merchant ID)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-key field-icon"></i>
                        <input type="text" wire:model.defer="payment_zarinpal_merchant_id" class="rtl-technical-input" dir="ltr" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" autocomplete="off">
                    </div>
                    @error('payment_zarinpal_merchant_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card-inner-header" style="margin-top: 1.25rem;">
                <h3>واحد پولی بخش‌ها</h3>
                <p>درگاه بانکی مبلغ را به ریال دریافت می‌کند. مبلغ ریالی بدون تغییر ارسال می‌شود و مبلغ تومانی قبل از ارسال در ۱۰ ضرب می‌شود. مبلغ ذخیره‌شده سفارش تغییر نمی‌کند.</p>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>واحد پولی فروش نرم‌افزار</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_software" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_software') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی فروشگاه</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_store" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_store') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی مشاوره</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_consultation" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_consultation') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی کیف پول</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_wallet" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_wallet') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی آموزش</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_education" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_education') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی سخت‌افزار</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_hardware" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_hardware') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>واحد پولی کارت هوشمند NFC</label>
                    <div class="premium-input-box">
                        <i class="fas fa-coins field-icon"></i>
                        <select wire:model.defer="payment_currency_nfc" class="premium-select-field w-100">
                            <option value="IRR">ریال</option>
                            <option value="IRT">تومان</option>
                        </select>
                    </div>
                    @error('payment_currency_nfc') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="toggle-switch-list" style="margin-top: 1.25rem;">
                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>حالت سندباکس زرین‌پال</h5>
                        <p>در صورت فعال بودن، درخواست‌ها به sandbox.zarinpal.com ارسال می‌شوند.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="payment_zarinpal_sandbox">
                        <span class="ios-slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'sms' ? 'active' : '' }}">
            <div class="card-inner-header" style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                <div>
                    <h3>پیکربندی پنل پیامک</h3>
                    <p>اتصال به sms.ir برای اطلاع‌رسانی سفارش‌ها، مشاوره و پیامک‌های سیستمی</p>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                    <a href="{{ route('admin.settings.sms-patterns') }}" class="premium-save-btn" style="background:#0f3d2e;">
                        <i class="fas fa-list-ul"></i>
                        <span>مدیریت پترن‌های پیامکی</span>
                    </a>
                    <a href="{{ route('admin.settings.sms-logs') }}" class="premium-save-btn" style="background:#1f4b3a;">
                        <i class="fas fa-clock-rotate-left"></i>
                        <span>تاریخچه پیامک</span>
                    </a>
                </div>
            </div>

            <div class="toggle-switch-list" style="margin-bottom: 1.5rem;">
                <div class="toggle-row-item">
                    <div class="toggle-text">
                        <h5>فعال‌سازی ارسال پیامک</h5>
                        <p>در صورت خاموش بودن، هیچ درخواست خارجی به پنل پیامکی ارسال نمی‌شود.</p>
                    </div>
                    <label class="ios-switch">
                        <input type="checkbox" wire:model.live="sms_enabled">
                        <span class="ios-slider"></span>
                    </label>
                </div>
            </div>

            <div class="premium-form-grid">
                <div class="input-block">
                    <label>ارائه‌دهنده</label>
                    <div class="premium-input-box">
                        <i class="fas fa-server field-icon"></i>
                        <select wire:model.live="sms_provider" class="premium-select-field w-100">
                            @foreach($smsProviders as $name => $label)
                                <option value="{{ $name }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('sms_provider') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>شماره خط ارسال (Line Number)</label>
                    <div class="premium-input-box">
                        <i class="fas fa-phone field-icon"></i>
                        <input type="text" wire:model.defer="sms_smsir_line_number" class="rtl-technical-input" dir="ltr" placeholder="3000xxxxxxx">
                    </div>
                    @error('sms_smsir_line_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <label>API Key پنل sms.ir</label>
                    <div class="premium-input-box">
                        <i class="fas fa-key field-icon"></i>
                        <input type="password" wire:model.defer="sms_smsir_api_key" class="rtl-technical-input" dir="ltr" placeholder="{{ $existing_sms_api_key ? 'برای تغییر وارد کنید (خالی = بدون تغییر)' : 'کلید API از بخش برنامه‌نویسان' }}" autocomplete="new-password">
                    </div>
                    @error('sms_smsir_api_key') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card-inner-header" style="margin-top: 1.75rem;">
                <h3>ارسال آزمایشی</h3>
                <p>پس از ذخیره تنظیمات، یک پیامک تست به شماره دلخواه بفرستید</p>
            </div>

            @if (session()->has('sms_test_success'))
                <div class="premium-alert-toast" style="background:#f0fdf4;color:#15803d;border-color:#bbf7d0;margin-bottom:16px;">
                    <i class="fas fa-circle-check"></i>
                    <span>{{ session('sms_test_success') }}</span>
                </div>
            @endif
            @if (session()->has('sms_test_error'))
                <div class="premium-alert-toast" style="background:#fef2f2;color:#b91c1c;border-color:#fecaca;margin-bottom:16px;">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ session('sms_test_error') }}</span>
                </div>
            @endif

            <div class="premium-form-grid" style="align-items:end;">
                <div class="input-block">
                    <label>شماره موبایل تست</label>
                    <div class="premium-input-box">
                        <i class="fas fa-mobile-screen field-icon"></i>
                        <input type="text" wire:model.defer="sms_test_mobile" class="rtl-technical-input" dir="ltr" placeholder="0912xxxxxxx">
                    </div>
                    @error('sms_test_mobile') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="input-block">
                    <button type="button" wire:click="sendTestSms" wire:loading.attr="disabled" class="premium-save-btn" style="width:100%;justify-content:center;">
                        <span wire:loading.remove wire:target="sendTestSms">
                            <i class="fas fa-paper-plane"></i>
                            <span>ارسال پیامک تست</span>
                        </span>
                        <span wire:loading wire:target="sendTestSms">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>در حال ارسال...</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <div class="premium-card {{ $activeTab === 'tools' ? 'active' : '' }}">
            <div class="card-inner-header">
                <h3>ابزارهای هسته بدون ترمینال</h3>
                <p>اجرای عملیات نگهداری لاراول از پنل ادمین؛ مناسب هاست‌هایی که SSH ندارند.</p>
            </div>

            @if (session()->has('tools_success'))
                <div class="premium-alert-toast" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; margin-bottom: 20px;">
                    <i class="fas fa-circle-check"></i>
                    <span>{{ session('tools_success') }}</span>
                </div>
            @endif

            @if (session()->has('tools_error'))
                <div class="premium-alert-toast" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; margin-bottom: 20px;">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>{{ session('tools_error') }}</span>
                </div>
            @endif

            @php
                $linkOk = (bool) ($storageLinkStatus['ok'] ?? false);
                $linkLabel = $storageLinkStatus['label'] ?? 'نامشخص';
                $linkDetail = $storageLinkStatus['detail'] ?? '';
            @endphp

            <div class="tool-status-banner {{ $linkOk ? 'is-ok' : 'is-bad' }}">
                <div class="tool-status-banner__text">
                    <strong>وضعیت لینک فایل‌های عمومی (storage)</strong>
                    <span>{{ $linkLabel }} — {{ $linkDetail }}</span>
                </div>
                <button type="button" wire:click="refreshStorageLinkStatus" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                    <span wire:loading.remove wire:target="refreshStorageLinkStatus"><i class="fas fa-rotate"></i> بروزرسانی وضعیت</span>
                    <span wire:loading wire:target="refreshStorageLinkStatus"><i class="fas fa-spinner fa-spin"></i></span>
                </button>
            </div>

            <div class="maintenance-tools-layout">
                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>بررسی و ساخت سیم‌لینک storage</h5>
                        <p>
                            معادل <code>php artisan storage:link</code>.
                            اگر پوشه واقعی یا لینک خراب باشد، جابه‌جا/بازسازی می‌کند.
                            اگر هاست symlink را بسته باشد، خودکار به حالت مستقیم <code>public/storage</code> سوییچ می‌کند.
                        </p>
                    </div>
                    <button type="button" wire:click="ensureStorageLink" wire:loading.attr="disabled" class="stripe-btn btn-primary">
                        <span wire:loading.remove wire:target="ensureStorageLink"><i class="fas fa-link"></i> بررسی / ساخت لینک</span>
                        <span wire:loading wire:target="ensureStorageLink"><i class="fas fa-spinner fa-spin"></i> در حال بررسی...</span>
                    </button>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>پاک‌سازی کل حافظه پنهان</h5>
                        <p>معادل <code>optimize:clear</code> به‌همراه تخلیه کش کانفیگ، روت، ویو و ایونت.</p>
                    </div>
                    <button type="button" wire:click="clearCache" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                        <span wire:loading.remove wire:target="clearCache"><i class="fas fa-trash-can"></i> تخلیه کش</span>
                        <span wire:loading wire:target="clearCache"><i class="fas fa-spinner fa-spin"></i> در حال تخلیه...</span>
                    </button>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>بهینه‌سازی برای تولید</h5>
                        <p>ساخت کش کانفیگ، روت، ویو و ایونت برای سرعت بیشتر. بعد از تغییر .env دوباره تخلیه کش بزنید.</p>
                    </div>
                    <button type="button"
                            wire:click="optimizeApplication"
                            wire:confirm="کش‌های production ساخته می‌شوند. ادامه می‌دهید؟"
                            wire:loading.attr="disabled"
                            class="stripe-btn btn-primary">
                        <span wire:loading.remove wire:target="optimizeApplication"><i class="fas fa-gauge-high"></i> Optimize</span>
                        <span wire:loading wire:target="optimizeApplication"><i class="fas fa-spinner fa-spin"></i> در حال بهینه‌سازی...</span>
                    </button>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>بیلد فرانت‌اند (Vite)</h5>
                        <p>معادل <code>npm run build</code> برای ساخت CSS/JS تولید. روی هاست باید Node.js و <code>node_modules</code> موجود باشد؛ اجرا ممکن است چند دقیقه طول بکشد.</p>
                        @if ($npmBuildStatus)
                            <p class="tool-status-line" style="margin-top:0.55rem;">
                                <strong>{{ $npmBuildStatus['label'] }}</strong>
                                — {{ $npmBuildStatus['detail'] }}
                            </p>
                        @endif
                    </div>
                    <div class="tool-action-stripe__actions">
                        <button type="button" wire:click="refreshNpmBuildStatus" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                            <span wire:loading.remove wire:target="refreshNpmBuildStatus"><i class="fas fa-rotate"></i> وضعیت</span>
                            <span wire:loading wire:target="refreshNpmBuildStatus"><i class="fas fa-spinner fa-spin"></i></span>
                        </button>
                        <button type="button"
                                wire:click="runNpmBuild"
                                wire:confirm="npm run build اجرا می‌شود و ممکن است چند دقیقه طول بکشد. ادامه می‌دهید؟"
                                wire:loading.attr="disabled"
                                class="stripe-btn btn-primary">
                            <span wire:loading.remove wire:target="runNpmBuild"><i class="fas fa-cube"></i> npm run build</span>
                            <span wire:loading wire:target="runNpmBuild"><i class="fas fa-spinner fa-spin"></i> در حال بیلد...</span>
                        </button>
                    </div>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>php artisan migrate</h5>
                        <p>معادل <code>php artisan migrate --force</code>. مایگریشن‌های جدید را اجرا می‌کند و داده موجود را پاک نمی‌کند.</p>
                    </div>
                    <div class="tool-action-stripe__actions">
                        <button type="button" wire:click="showMigrationStatus" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                            <span wire:loading.remove wire:target="showMigrationStatus"><i class="fas fa-list-check"></i> وضعیت</span>
                            <span wire:loading wire:target="showMigrationStatus"><i class="fas fa-spinner fa-spin"></i></span>
                        </button>
                        <button type="button"
                                wire:click="runMigrations"
                                wire:confirm="مایگریشن‌ها روی دیتابیس اجرا می‌شوند. مطمئن هستید؟"
                                wire:loading.attr="disabled"
                                class="stripe-btn btn-primary">
                            <span wire:loading.remove wire:target="runMigrations"><i class="fas fa-database"></i> php artisan migrate</span>
                            <span wire:loading wire:target="runMigrations"><i class="fas fa-spinner fa-spin"></i> در حال اجرا...</span>
                        </button>
                    </div>
                </div>

                <div class="tool-action-stripe tool-action-stripe--danger">
                    <div class="stripe-info">
                        <h5>Migrate Fresh (خطرناک)</h5>
                        <p>
                            معادل <code>php artisan migrate:fresh --force</code>.
                            <strong>تمام جداول و داده‌ها حذف</strong> و از نو ساخته می‌شوند.
                            دکمه Fresh + Seed همان سیدر تحویل را هم اجرا می‌کند: کاتالوگ، تصاویر و آموزش، بدون سفارش یا فروش ساختگی.
                            بعد از آن لینک تصاویر هم ساخته می‌شود و باید دوباره وارد شوید.
                        </p>
                    </div>
                    <div class="tool-action-stripe__actions">
                        <button type="button"
                                wire:click="runMigrateFresh"
                                wire:confirm="هشدار جدی: همه داده‌های دیتابیس پاک می‌شود و جداول از نو ساخته می‌شوند. ادامه می‌دهید؟"
                                wire:loading.attr="disabled"
                                class="stripe-btn btn-danger">
                            <span wire:loading.remove wire:target="runMigrateFresh"><i class="fas fa-bomb"></i> Migrate Fresh</span>
                            <span wire:loading wire:target="runMigrateFresh"><i class="fas fa-spinner fa-spin"></i> در حال ریست...</span>
                        </button>
                        <button type="button"
                                wire:click="runMigrateFreshSeed"
                                wire:confirm="هشدار جدی: همه داده‌ها پاک می‌شود. بعد جداول، کاتالوگ واقعی و تصاویر ساخته می‌شوند و هیچ سفارش نمونه‌ای ثبت نمی‌شود. ادامه؟"
                                wire:loading.attr="disabled"
                                class="stripe-btn btn-danger">
                            <span wire:loading.remove wire:target="runMigrateFreshSeed"><i class="fas fa-bomb"></i> Fresh + Seed</span>
                            <span wire:loading wire:target="runMigrateFreshSeed"><i class="fas fa-spinner fa-spin"></i> در حال ریست...</span>
                        </button>
                    </div>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>اجرای سیدرها</h5>
                        <p>هر سیدر تحویل جدا اجرا می‌شود. سیدرهای محصول و فروشگاه ساختگی در این فهرست نیستند تا خرید و فروش فیک ثبت نشود.</p>
                        <div class="tool-seeder-select">
                            <select wire:model.live="selectedSeeder">
                                @foreach($availableSeeders as $class => $label)
                                    <option value="{{ $class }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button type="button"
                            wire:click="runSelectedSeeder"
                            wire:confirm="سیدر انتخاب‌شده اجرا می‌شود و ممکن است داده را تغییر دهد. ادامه؟"
                            wire:loading.attr="disabled"
                            class="stripe-btn btn-primary">
                        <span wire:loading.remove wire:target="runSelectedSeeder"><i class="fas fa-seedling"></i> اجرای Seeder</span>
                        <span wire:loading wire:target="runSelectedSeeder"><i class="fas fa-spinner fa-spin"></i> در حال اجرا...</span>
                    </button>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>کشف مجدد پکیج‌ها</h5>
                        <p>معادل <code>php artisan package:discover</code> برای بازسازی کش پکیج‌های Laravel.</p>
                    </div>
                    <button type="button" wire:click="discoverPackages" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                        <span wire:loading.remove wire:target="discoverPackages"><i class="fas fa-boxes-stacked"></i> Package Discover</span>
                        <span wire:loading wire:target="discoverPackages"><i class="fas fa-spinner fa-spin"></i> در حال اجرا...</span>
                    </button>
                </div>

                <div class="tool-action-stripe">
                    <div class="stripe-info">
                        <h5>پاک‌سازی رکوردهای منقضی</h5>
                        <p>اجرای <code>model:prune</code> برای حذف رکوردهای منقضی مدل‌هایی که Prunable دارند.</p>
                    </div>
                    <button type="button" wire:click="pruneExpiredRecords" wire:loading.attr="disabled" class="stripe-btn btn-secondary">
                        <span wire:loading.remove wire:target="pruneExpiredRecords"><i class="fas fa-broom"></i> پاک‌سازی رکوردها</span>
                        <span wire:loading wire:target="pruneExpiredRecords"><i class="fas fa-spinner fa-spin"></i> در حال پردازش...</span>
                    </button>
                </div>
            </div>

            @if ($toolsOutput !== '')
                <div class="tool-console">
                    <div class="tool-console__head">
                        <strong>خروجی آخرین دستور</strong>
                        <button type="button" wire:click="$set('toolsOutput', '')" class="stripe-btn btn-secondary" style="padding:6px 10px;">پاک کردن</button>
                    </div>
                    <pre class="tool-console__body" dir="ltr">{{ $toolsOutput }}</pre>
                </div>
            @endif
        </div>

    </div>
</div>