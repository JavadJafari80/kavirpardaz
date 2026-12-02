@extends('layouts.public')

@php
    $sepidarUrl = $sepidarProduct ? route('products.price', ['slug' => $sepidarProduct->slug]) : route('pricing');
    $cloudUrl = $cloudProduct ? route('products.price', ['slug' => $cloudProduct->slug]) : route('pricing');
    $dashtUrlFirst = $dashtVersions->first()?->slug
        ? route('products.price', ['slug' => $dashtVersions->first()->slug])
        : route('pricing');
@endphp

@section('content')
    @vite(['resources/css/public/home.css', 'resources/js/public/home.js'])

        {{--
          Home is SSR: real content stays visible.
          Soft-navigation to "/" uses <x-public.skeleton.homepage /> via layout overlay.
          Livewire islands (header search, etc.) use section skeletons on wire:loading.
        --}}
        <div data-kpa-page="home">
        @include('public.partials.app-home')

        <div class="kpa-home-desktop-only">
        <!-- =====================================================================
             بخش ۲: Hero Section (الهام از بنرهای پویای Snapp Shop + صحنه وکتوری اختصاصی سبک ازکی + پس‌زمینه Haikei)
             ===================================================================== -->
        <section class="relative overflow-hidden bg-gradient-to-b from-white via-brand-bg to-brand-bg pt-8 pb-16 sm:pt-12 sm:pb-20">
            
            <!-- گرافیک پس‌زمینه Haikei: Organic Blobs & Polygon Scatter -->
            <div class="absolute inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
                <!-- Blob ارگانیک سبز اصلی #076E57 -->
                <svg class="absolute -top-24 -left-24 w-[520px] h-[520px]" viewBox="0 0 600 600" aria-hidden="true">
                    <path data-blob="green" class="kab-blob-green" d="M446.5,332.5Q416,415,335.5,453.5Q255,492,174.5,451Q94,410,77,322.5Q60,235,112,160.5Q164,86,253.5,79Q343,72,410,136Q477,200,446.5,332.5Z" fill="#076E57" fill-opacity="0.08"/>
                </svg>
                <!-- Blob ارگانیک طلایی #93B029 -->
                <svg class="absolute -bottom-28 -right-20 w-[440px] h-[440px]" viewBox="0 0 600 600" aria-hidden="true">
                    <path data-blob="gold" class="kab-blob-gold" d="M465,342Q432,434,341.5,468.5Q251,503,167,454Q83,405,69.5,310Q56,215,121,144.5Q186,74,280,79.5Q374,85,436,167.5Q498,250,465,342Z" fill="#93B029" fill-opacity="0.14"/>
                </svg>
                <!-- Circle & Polygon Scatter ظریف -->
                <svg class="absolute top-14 right-[45%] w-72 h-72 opacity-40" viewBox="0 0 200 200" fill="none">
                    <circle cx="30" cy="40" r="4" fill="#93B029"/>
                    <circle cx="150" cy="25" r="3" fill="#076E57"/>
                    <polygon points="100,15 107,27 93,27" stroke="#93B029" stroke-width="1.5"/>
                    <polygon points="170,110 178,118 170,126 162,118" stroke="#076E57" stroke-width="1.5"/>
                    <circle cx="55" cy="145" r="5" stroke="#93B029" stroke-width="1.5"/>
                </svg>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- قاب اصلی Hero با ترکیب‌بندی فروشگاهی-مدرن -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                    
                    <!-- ستون راست: پیام اصلی برند، مزایای سریع و دکمه‌های اقدام (۶ ستون) -->
                    <div class="lg:col-span-6 space-y-6">
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-brand-dark/6 border border-brand-dark/10 text-brand-dark text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-brand-gold"></span>
                            <span>نماینده فروش، استقرار و پشتیبانی سپیدار سیستم و دشت</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-black text-brand-dark leading-[1.35] tracking-tight">
                            مدیریت هوشمند مالی و فروش؛ 
                            <span class="relative inline-block text-brand-primary" style="color:#076E57">
                                از انتخاب نرم‌افزار
                                <svg class="absolute -bottom-1.5 right-0 w-full h-2.5" viewBox="0 0 200 12" preserveAspectRatio="none" fill="none" aria-hidden="true">
                                    <path d="M2 9C60 2 140 2 198 9" stroke="#93B029" stroke-width="3.5" stroke-linecap="round"/>
                                </svg>
                            </span>
                            تا تجهیز کامل فروشگاه
                        </h1>

                        <p class="text-sm sm:text-base text-brand-muted leading-relaxed max-w-xl text-justify">
                            در <strong class="font-bold text-brand-dark">کویر پرداز ارگ</strong>، تمامی نیازهای نرم‌افزاری (سپیدار و دشت) و سخت‌افزاری (صندوق فروشگاهی، بارکدخوان و فیش‌پرینتر) را همراه با مشاوره تخصصی، استقرار اصولی و آموزش کاربردی در یک مرجع مطمئن دریافت کنید.
                        </p>

                        <!-- دکمه‌های فراخوان اصلی (CTAs) -->
                        <div class="flex flex-wrap items-center gap-3.5 pt-1">
                            <a href="#hardware-store" class="inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-2xl bg-brand-dark text-white font-bold text-sm hover:bg-brand-primary shadow-soft transition-all">
                                <!-- آیکون Flex Duo فروشگاه -->
                                <svg class="w-5 h-5 text-brand-gold" viewBox="0 0 24 24" fill="none">
                                    <path d="M4 9h16v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9z" fill="currentColor" fill-opacity="0.22"/>
                                    <path d="M3 9l2.2-4.5A1 1 0 0 1 6.1 4h11.8a1 1 0 0 1 .9.5L21 9M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>مشاهده محصولات و تجهیزات</span>
                            </a>

                            <a href="{{ route('consultation.booking') }}" class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-2xl bg-white border-2 border-brand-gold/60 text-brand-dark font-bold text-sm hover:bg-brand-gold/10 transition-all">
                                <svg class="w-5 h-5 text-brand-primary" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="9" fill="#93B029" fill-opacity="0.25"/>
                                    <path d="M9 10a3 3 0 1 1 5.2 2c-.7.7-1.2 1.2-1.2 2M12 17h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                                <span>دریافت مشاوره رایگان</span>
                            </a>
                        </div>

                        <!-- نوار اعتماد سریع زیر دکمه‌ها (آیکون‌های Streamline Flex Duo) -->
                        <div class="pt-4 grid grid-cols-3 gap-3 border-t border-brand-dark/10">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-brand-primary/10 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-brand-primary" viewBox="0 0 24 24" fill="none">
                                        <path d="M12 3l7 3v5c0 4.5-3 8.2-7 9.5-4-1.3-7-5-7-9.5V6l7-3z" fill="#93B029" fill-opacity="0.3" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                        <path d="M9.5 12l1.8 1.8L15 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <span class="text-xs font-bold text-brand-dark leading-tight">لایسنس اصلی و قانونی</span>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-brand-primary/10 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-brand-primary" viewBox="0 0 24 24" fill="none">
                                        <rect x="3" y="4" width="18" height="14" rx="2.5" fill="#93B029" fill-opacity="0.3" stroke="currentColor" stroke-width="1.8"/>
                                        <path d="M8 20h8M12 18v2M8 10h8M8 13h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                <span class="text-xs font-bold text-brand-dark leading-tight">استقرار و آموزش در محل</span>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-brand-primary/10 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-brand-primary" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 13a8 8 0 0 1 16 0v4a2 2 0 0 1-2 2h-2v-6h4M4 13v4a2 2 0 0 0 2 2h2v-6H4" fill="#93B029" fill-opacity="0.3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <span class="text-xs font-bold text-brand-dark leading-tight">پشتیبانی فنی مستمر</span>
                            </div>
                        </div>
                    </div>

                    <!-- ستون چپ: تصویرسازی وکتوری اختصاصی شخصیت‌های انسانی (مدیر کسب‌وکار و حسابدار در فضای مدرن مالی) (۶ ستون) -->
                    <div class="lg:col-span-6">
                        <div class="relative mx-auto max-w-[580px]">
                            
                            <!-- صحنه وکتوری اختصاصی SVG با زبان تصویری یکپارچه و مدرن -->
                            <svg class="w-full h-auto drop-shadow-xs" viewBox="0 0 640 480" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی وکتوری مدیر کسب‌وکار و حسابدار در حال تحلیل گزارش‌های مالی با نرم‌افزارهای کویر پرداز ارگ">
                                
                                <!-- پس‌زمینه Organic Blob Haikei پشت شخصیت‌ها -->
                                <path d="M518.5 344C484 416.5 397.5 456 308 457C218.5 458 126 420.5 88.5 352.5C51 284.5 68.5 186 123 123C177.5 60 269 32.5 354.5 52C440 71.5 519.5 138 541.5 213.5C563.5 289 553 271.5 518.5 344Z" fill="#EDFAF3"/>
                                <path d="M488 318C458 380 385 415 310 416C235 417 158 384 126 325C94 266 109 181 155 127C201 73 278 49 351 66C424 83 491 140 509 205C527 270 518 256 488 318Z" fill="#076E57" fill-opacity="0.08"/>

                                <!-- المان‌های هندسی Scatter در پس‌زمینه -->
                                <circle cx="110" cy="115" r="8" fill="#93B029" fill-opacity="0.5"/>
                                <circle cx="535" cy="130" r="11" stroke="#076E57" stroke-width="2.5" stroke-opacity="0.35"/>
                                <rect x="495" y="385" width="16" height="16" rx="4" transform="rotate(22 495 385)" fill="#93B029" fill-opacity="0.45"/>

                                <!-- صفحه نمایش بزرگ داشبورد تحلیل مالی و حسابداری در مرکز پس‌زمینه -->
                                <g class="animate-float-slow">
                                    <rect x="165" y="75" width="310" height="205" rx="22" fill="#FFFFFF" stroke="#042530" stroke-width="2.5"/>
                                    <!-- نوار بالای پنجره -->
                                    <path d="M165 97C165 84.8497 174.85 75 187 75H453C465.15 75 475 84.8497 475 97V109H165V97Z" fill="#042530"/>
                                    <circle cx="452" cy="92" r="4.5" fill="#93B029"/>
                                    <circle cx="437" cy="92" r="4.5" fill="#B2D235"/>
                                    <circle cx="422" cy="92" r="4.5" fill="#FFFFFF" fill-opacity="0.4"/>
                                    <rect x="188" y="88" width="95" height="8" rx="4" fill="#FFFFFF" fill-opacity="0.85"/>

                                    <!-- نمودار میله‌ای رشد فروش و تراز مالی -->
                                    <rect x="190" y="128" width="135" height="128" rx="14" fill="#F7FBF9"/>
                                    <rect x="208" y="205" width="16" height="36" rx="6" fill="#076E57" fill-opacity="0.35"/>
                                    <rect x="234" y="185" width="16" height="56" rx="6" fill="#076E57" fill-opacity="0.6"/>
                                    <rect x="260" y="162" width="16" height="79" rx="6" fill="#042530"/>
                                    <rect x="286" y="144" width="16" height="97" rx="6" fill="#93B029"/>
                                    <!-- خط روند صعودی طلایی -->
                                    <path d="M214 195L242 175L268 154L294 136" stroke="#93B029" stroke-width="3" stroke-linecap="round"/>

                                    <!-- کارت‌های وضعیت فاکتور و انبار داخل صفحه -->
                                    <rect x="338" y="128" width="115" height="58" rx="12" fill="#076E57"/>
                                    <circle cx="431" cy="149" r="10" fill="#93B029"/>
                                    <path d="M427 149L430 152L435 146" stroke="#042530" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <rect x="352" y="144" width="60" height="7" rx="3.5" fill="#FFFFFF"/>
                                    <rect x="366" y="158" width="46" height="6" rx="3" fill="#B2D235"/>

                                    <rect x="338" y="196" width="115" height="60" rx="12" fill="#EDFAF3"/>
                                    <rect x="352" y="210" width="85" height="7" rx="3.5" fill="#042530"/>
                                    <rect x="372" y="224" width="65" height="6" rx="3" fill="#076E57" fill-opacity="0.6"/>
                                    <rect x="352" y="237" width="85" height="6" rx="3" fill="#93B029"/>
                                </g>

                                <!-- خط زمین و میز کار مدرن -->
                                <rect x="95" y="395" width="450" height="12" rx="6" fill="#042530"/>
                                <rect x="145" y="407" width="14" height="35" rx="4" fill="#076E57"/>
                                <rect x="481" y="407" width="14" height="35" rx="4" fill="#076E57"/>

                                <!-- ==================== شخصیت اول (سمت راست): مدیر کسب‌وکار در حال بررسی گزارش مالی ==================== -->
                                <g>
                                    <!-- تنه و کت رسمی سبز تیره -->
                                    <path d="M412 288C412 269.222 427.222 254 446 254H482C500.778 254 516 269.222 516 288V395H412V288Z" fill="#042530"/>
                                    <!-- پیراهن کرم و کراوات طلایی -->
                                    <path d="M453 254H475L468 312H460L453 254Z" fill="#FFFFFF"/>
                                    <path d="M461 262H467L469 304L464 311L459 304L461 262Z" fill="#93B029"/>
                                    <!-- گردن و سر شخصیت -->
                                    <rect x="456" y="234" width="16" height="22" rx="8" fill="#F2C6A0"/>
                                    <circle cx="464" cy="212" r="26" fill="#F6D1B1"/>
                                    <!-- مو و ریش مرتب مدرن -->
                                    <path d="M438 208C438 192.536 450.536 180 466 180C480.5 180 491 190 491 204C484 197 472 195 458 196C447 197 441 202 438 208Z" fill="#13141C"/>
                                    <!-- عینک ظریف -->
                                    <circle cx="454" cy="213" r="6.5" stroke="#042530" stroke-width="2"/>
                                    <circle cx="471" cy="213" r="6.5" stroke="#042530" stroke-width="2"/>
                                    <line x1="460.5" y1="213" x2="464.5" y2="213" stroke="#042530" stroke-width="2"/>
                                    <!-- لبخند مطمئن -->
                                    <path d="M458 225C461 227.5 466 227.5 469 225" stroke="#13141C" stroke-width="2" stroke-linecap="round"/>
                                    <!-- دست در حال اشاره به نمودارهای داشبورد -->
                                    <path d="M422 282L376 250" stroke="#042530" stroke-width="18" stroke-linecap="round"/>
                                    <circle cx="372" cy="247" r="8" fill="#F6D1B1"/>
                                </g>

                                <!-- ==================== شخصیت دوم (سمت چپ): کارشناس حسابداری و فروش در حال کار با سیستم ==================== -->
                                <g>
                                    <!-- تنه با استایل مدرن سبز اصلی -->
                                    <path d="M132 296C132 278.327 146.327 264 164 264H198C215.673 264 230 278.327 230 296V395H132V296Z" fill="#076E57"/>
                                    <!-- یقه طلایی روشن -->
                                    <path d="M168 264L181 282L194 264H168Z" fill="#B2D235"/>
                                    <!-- سر و موی شخصیت -->
                                    <rect x="173" y="244" width="16" height="22" rx="8" fill="#F2C6A0"/>
                                    <circle cx="181" cy="222" r="25" fill="#F6D1B1"/>
                                    <path d="M155 224C155 205 166 191 182 191C198 191 208 205 208 224C208 232 204 240 199 244V222C199 211 191 205 181 205C171 205 163 211 163 222V244C158 240 155 232 155 224Z" fill="#13141C"/>
                                    <!-- چشم و لبخند -->
                                    <circle cx="174" cy="222" r="2.2" fill="#13141C"/>
                                    <circle cx="189" cy="222" r="2.2" fill="#13141C"/>
                                    <path d="M177 232C180 234.5 184 234.5 187 232" stroke="#13141C" stroke-width="2" stroke-linecap="round"/>

                                    <!-- سیستم فروشگاهی / مانیتور روی میز روبروی حسابدار -->
                                    <rect x="215" y="318" width="96" height="62" rx="10" fill="#042530"/>
                                    <rect x="222" y="325" width="82" height="46" rx="6" fill="#FFFFFF"/>
                                    <rect x="230" y="333" width="42" height="6" rx="3" fill="#93B029"/>
                                    <rect x="230" y="344" width="64" height="5" rx="2.5" fill="#076E57" fill-opacity="0.4"/>
                                    <rect x="230" y="354" width="50" height="5" rx="2.5" fill="#076E57" fill-opacity="0.4"/>
                                    <!-- پایه مانیتور -->
                                    <path d="M255 380H271L275 395H251L255 380Z" fill="#13141C"/>
                                </g>

                                <!-- تبلت و فاکتور دیجیتال در دست و روی میز -->
                                <g class="animate-float-reverse">
                                    <rect x="325" y="345" width="66" height="50" rx="10" fill="#FFFFFF" stroke="#93B029" stroke-width="2.5"/>
                                    <circle cx="343" cy="364" r="8" fill="#076E57" fill-opacity="0.15"/>
                                    <path d="M340 364L342.5 366.5L347 361.5" stroke="#076E57" stroke-width="2" stroke-linecap="round"/>
                                    <rect x="356" y="359" width="24" height="5" rx="2.5" fill="#042530"/>
                                    <rect x="356" y="368" width="18" height="4" rx="2" fill="#93B029"/>
                                </g>
                            </svg>

                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- =====================================================================
             بخش ۳: نوار دسته‌بندی‌های سریع فروشگاهی (الهام مستقیم از Snapp Shop + آیکون‌های Streamline Flex Duo)
             ===================================================================== -->
        <section id="quick-categories" class="relative z-20 -mt-6 pb-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="bg-white rounded-3xl border border-brand-dark/10 shadow-shop p-5 sm:p-7">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2.5 h-6 rounded-full bg-brand-gold"></span>
                            <h2 class="text-base sm:text-lg font-extrabold text-brand-dark">دسته‌بندی راهکارها و محصولات</h2>
                        </div>
                        <span class="text-xs text-brand-muted hidden sm:inline">انتخاب سریع بر اساس نیاز کسب‌وکار شما</span>
                    </div>

                    <!-- ۵ دسته‌بندی اصلی با طراحی فروشگاهی جذاب -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
                        
                        <!-- دسته ۱: نرم‌افزار حسابداری سپیدار -->
                        <a href="#sepidar-section" class="group p-4 rounded-2xl bg-brand-bg hover:bg-brand-dark border border-brand-dark/8 hover:border-brand-dark transition-all flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-white group-hover:bg-white/12 flex items-center justify-center shadow-xs transition-colors">
                                <!-- آیکون Streamline Flex Duo: ساختمان شرکتی و حسابداری -->
                                <svg class="w-7 h-7 text-brand-dark group-hover:text-brand-goldLight transition-colors" viewBox="0 0 24 24" fill="none">
                                    <rect x="4" y="3" width="16" height="18" rx="3" fill="#93B029" fill-opacity="0.28"/>
                                    <rect x="4" y="3" width="16" height="18" rx="3" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M8.5 8h3M8.5 12h7M8.5 16h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-brand-dark group-hover:text-white transition-colors">نرم‌افزار سپیدار</div>
                                <div class="text-[11px] text-brand-muted group-hover:text-white/75 mt-0.5">ویژه شرکت‌ها و سازمان‌ها</div>
                            </div>
                        </a>

                        <!-- دسته ۲: نرم‌افزار حسابداری دشت -->
                        <a href="#dasht-section" class="group p-4 rounded-2xl bg-brand-bg hover:bg-brand-primary border border-brand-dark/8 hover:border-brand-primary transition-all flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-white group-hover:bg-white/12 flex items-center justify-center shadow-xs transition-colors">
                                <!-- آیکون Streamline Flex Duo: فروشگاه و صندوق -->
                                <svg class="w-7 h-7 text-brand-primary group-hover:text-brand-goldLight transition-colors" viewBox="0 0 24 24" fill="none">
                                    <path d="M4 9h16v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9z" fill="#93B029" fill-opacity="0.28"/>
                                    <path d="M3 9l2-4.5A1 1 0 0 1 5.9 4h12.2a1 1 0 0 1 .9.5L21 9M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9.5 14h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-brand-dark group-hover:text-white transition-colors">نرم‌افزار دشت</div>
                                <div class="text-[11px] text-brand-muted group-hover:text-white/75 mt-0.5">ویژه فروشگاه‌ها و اصناف</div>
                            </div>
                        </a>

                        <!-- دسته ۳: تجهیزات سخت‌افزاری -->
                        <a href="#hardware-store" class="group p-4 rounded-2xl bg-brand-bg hover:bg-brand-dark border border-brand-dark/8 hover:border-brand-dark transition-all flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-white group-hover:bg-white/12 flex items-center justify-center shadow-xs transition-colors">
                                <!-- آیکون Streamline Flex Duo: بارکدخوان و صندوق POS -->
                                <svg class="w-7 h-7 text-brand-dark group-hover:text-brand-goldLight transition-colors" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="4" width="18" height="12" rx="2.5" fill="#93B029" fill-opacity="0.28" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M7 8v4M10 8v4M14 8v4M17 8v4M8 20h8M12 16v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-brand-dark group-hover:text-white transition-colors">تجهیزات سخت‌افزاری</div>
                                <div class="text-[11px] text-brand-muted group-hover:text-white/75 mt-0.5">صندوق، بارکدخوان و پرینتر</div>
                            </div>
                        </a>

                        <!-- دسته ۴: خدمات و استقرار -->
                        <a href="#services-section" class="group p-4 rounded-2xl bg-brand-bg hover:bg-brand-primary border border-brand-dark/8 hover:border-brand-primary transition-all flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-white group-hover:bg-white/12 flex items-center justify-center shadow-xs transition-colors">
                                <!-- آیکون Streamline Flex Duo: تنظیمات و استقرار -->
                                <svg class="w-7 h-7 text-brand-primary group-hover:text-brand-goldLight transition-colors" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="4" fill="#93B029" fill-opacity="0.35" stroke="currentColor" stroke-width="1.8"/>
                                    <path d="M12 3v2M12 19v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M3 12h2M19 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-brand-dark group-hover:text-white transition-colors">خدمات و استقرار</div>
                                <div class="text-[11px] text-brand-muted group-hover:text-white/75 mt-0.5">نصب، کدینگ و راه‌اندازی</div>
                            </div>
                        </a>

                        <!-- دسته ۵: آموزش و پشتیبانی -->
                        <a href="{{ route('articles.index') }}" class="col-span-2 sm:col-span-1 group p-4 rounded-2xl bg-brand-bg hover:bg-brand-dark border border-brand-dark/8 hover:border-brand-dark transition-all flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-white group-hover:bg-white/12 flex items-center justify-center shadow-xs transition-colors">
                                <!-- آیکون Streamline Flex Duo: آموزش و پشتیبانی -->
                                <svg class="w-7 h-7 text-brand-dark group-hover:text-brand-goldLight transition-colors" viewBox="0 0 24 24" fill="none">
                                    <path d="M3 9l9-4 9 4-9 4-9-4z" fill="#93B029" fill-opacity="0.35" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                    <path d="M7 11.5v4.5c0 1.7 2.2 3 5 3s5-1.3 5-3v-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-brand-dark group-hover:text-white transition-colors">آموزش و پشتیبانی</div>
                                <div class="text-[11px] text-brand-muted group-hover:text-white/75 mt-0.5">آموزش کاربردی و همراهی فنی</div>
                            </div>
                        </a>

                    </div>
                </div>
            </div>
        </section>

        <!-- =====================================================================
             بخش ۴: بنرهای فروشگاهی دوگانه + ماشین‌حساب قیمت (الهام از بنرهای تبلیغاتی Snapp Shop با پس‌زمینه Haikei)
             ===================================================================== -->
        <section id="calculator-banner" class="py-6 sm:py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- بنر بزرگ راست: ماشین‌حساب هوشمند پیکربندی نرم‌افزار (۷ ستون) -->
                <div class="lg:col-span-7 relative overflow-hidden rounded-3xl bg-brand-dark text-white p-7 sm:p-9 flex flex-col justify-between shadow-shop">
                    <!-- پس‌زمینه Stacked Waves Haikei -->
                    <svg class="absolute inset-0 w-full h-full pointer-events-none opacity-25" viewBox="0 0 700 360" preserveAspectRatio="none" fill="none">
                        <path d="M0 240C150 200 280 290 450 250C560 225 640 190 700 205V360H0V240Z" fill="#076E57"/>
                        <path d="M0 295C180 265 320 330 510 290C600 272 660 255 700 265V360H0V295Z" fill="#93B029" fill-opacity="0.45"/>
                    </svg>

                    <div class="relative z-10 space-y-4 max-w-lg">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-gold/20 border border-brand-gold/40 text-brand-goldLight text-xs font-bold">
                            پیکربندی آنلاین پکیج نرم‌افزاری
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold leading-snug">
                            نرم‌افزار خود را متناسب با نیاز کسب‌وکارتان بچینید!
                        </h2>
                        <p class="text-xs sm:text-sm text-white/80 leading-relaxed">
                            با ماشین‌حساب انتخاب ماژول، زیرسیستم‌های مورد نیاز خود را در سپیدار یا دشت انتخاب کنید، تعداد کاربران را مشخص نمایید و برآورد شفاف قیمت و پیش‌فاکتور دریافت کنید.
                        </p>
                    </div>

                    <div class="relative z-10 mt-7 flex flex-wrap items-center justify-between gap-4 pt-5 border-t border-white/15">
                        <div class="flex items-center gap-2 text-xs text-brand-goldLight">
                            <span class="px-2.5 py-1 rounded-lg bg-white/10">حسابداری و خزانه</span>
                            <span class="px-2.5 py-1 rounded-lg bg-white/10">فروش و انبار</span>
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 hidden sm:inline">سامانه مودیان</span>
                        </div>
                        <a href="{{ route('pricing') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-brand-gold text-brand-dark font-extrabold text-xs sm:text-sm hover:bg-brand-goldLight transition-colors">
                            <span>انتخاب راهکار نرم‌افزاری</span>
                            <span>←</span>
                        </a>
                    </div>
                </div>

                <!-- بنر چپ: پکیج کامل راه‌اندازی صندوق فروشگاهی با تصویرسازی وکتوری فروشنده (۵ ستون) -->
                <div class="lg:col-span-5 relative overflow-hidden rounded-3xl bg-brand-cream border border-brand-gold/35 p-7 sm:p-8 flex flex-col justify-between">
                    <!-- Blob Scene Haikei -->
                    <svg class="absolute -bottom-12 -left-12 w-56 h-56 pointer-events-none" viewBox="0 0 200 200" aria-hidden="true">
                        <path d="M44.7,-76.4C58.8,-69.2,71.8,-59.1,79.6,-45.8C87.4,-32.6,90,-16.3,88.5,-0.9C87,14.6,81.4,29.2,73.1,42.2C64.8,55.2,53.8,66.6,40.5,74.1C27.2,81.6,11.6,85.2,-3.4,91.1C-18.4,97,-36.8,105.2,-51.4,98.9C-66,92.6,-76.8,71.8,-83.4,51.2C-90,30.6,-92.4,10.2,-89.3,-9.1C-86.2,-28.4,-77.6,-46.6,-64.4,-59.5C-51.2,-72.4,-33.4,-80,-16.4,-82.2C0.6,-84.4,30.6,-83.6,44.7,-76.4Z" transform="translate(100 100)" fill="#93B029" fill-opacity="0.20"/>
                    </svg>

                    <div class="relative z-10 flex items-start justify-between gap-4">
                        <div class="space-y-2.5">
                            <span class="inline-block px-3 py-1 rounded-lg bg-brand-dark text-brand-goldLight text-[11px] font-bold">پیشنهاد ویژه فروشگاه‌ها</span>
                            <h3 class="text-xl font-extrabold text-brand-dark leading-snug">بسته یکپارچه نرم‌افزار دشت + تجهیزات صندوق</h3>
                            <p class="text-xs text-brand-muted leading-relaxed">
                                هماهنگی کامل نرم‌افزار فروشگاهی دشت با بارکدخوان و فیش‌پرینتر برای راه‌اندازی سریع صندوق فروش.
                            </p>
                        </div>

                        <!-- وکتور اختصاصی مینیاتوری فروشنده کنار صندوق -->
                        <svg class="w-24 h-24 shrink-0" viewBox="0 0 120 120" fill="none">
                            <circle cx="60" cy="60" r="54" fill="#FFFFFF" stroke="#93B029" stroke-width="2"/>
                            <!-- شخصیت فروشنده -->
                            <circle cx="60" cy="42" r="14" fill="#F6D1B1"/>
                            <path d="M46 40C46 31 52 25 60 25C68 25 74 31 74 40C70 36 50 36 46 40Z" fill="#13141C"/>
                            <path d="M38 82C38 69 47 60 60 60C73 60 82 69 82 82V94H38V82Z" fill="#076E57"/>
                            <!-- صندوق فروشگاهی -->
                            <rect x="44" y="74" width="32" height="22" rx="4" fill="#042530"/>
                            <rect x="49" y="78" width="22" height="10" rx="2" fill="#B2D235"/>
                        </svg>
                    </div>

                    <div class="relative z-10 mt-6 flex items-center justify-between pt-4 border-t border-brand-dark/10">
                        <a href="#hardware-store" class="text-xs font-extrabold text-brand-dark hover:text-brand-primary inline-flex items-center gap-1.5">
                            <span>مشاهده تجهیزات فروشگاهی</span>
                            <span>←</span>
                        </a>
                        <a href="{{ route('consultation.booking') }}" class="px-4 py-2 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors">
                            درخواست پکیج
                        </a>
                    </div>
                </div>

            </div>
        </section>

        <!-- =====================================================================
             بخش ۵: معرفی محصولات شاخص نرم‌افزاری (سپیدار سیستم و دشت با طراحی دوگانه و موکاپ)
             ===================================================================== -->
        <section class="py-14 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            
            <!-- بخش ۵-الف: نرم‌افزار حسابداری سپیدار سیستم -->
            <div id="sepidar-section" class="relative overflow-hidden rounded-[32px] bg-white border border-brand-dark/10 shadow-shop p-6 sm:p-10 lg:p-12">
                <!-- گوشه گرافیکی Haikei -->
                <svg class="absolute top-0 left-0 w-72 h-72 pointer-events-none" viewBox="0 0 200 200" aria-hidden="true">
                    <path d="M0,0 L200,0 L200,80 C130,110 80,140 0,200 Z" fill="#042530" fill-opacity="0.03"/>
                </svg>

                <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    <div class="lg:col-span-6 space-y-5">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-brand-dark text-brand-goldLight text-xs font-bold">
                            <span>راهکار جامع شرکت‌ها</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-brand-dark leading-snug">
                            نرم‌افزار حسابداری <span class="text-brand-primary">سپیدار سیستم</span>
                        </h2>
                        <p class="text-sm text-brand-muted leading-relaxed">
                            مناسب شرکت‌های بازرگانی، خدماتی، تولیدی و پیمانکاری. سپیدار با یکپارچه‌سازی عملیات مالی، فروش، انبار و حقوق و دستمزد، کنترل دقیق و گزارش‌گیری استاندارد مدیریتی را فراهم می‌کند.
                        </p>

                        <!-- ویژگی‌های کلیدی با آیکون‌های Flex Duo -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-brand-bg">
                                <svg class="w-5 h-5 text-brand-primary shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#93B029" fill-opacity="0.3"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">اتصال مستقیم به سامانه مودیان</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-brand-bg">
                                <svg class="w-5 h-5 text-brand-primary shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#93B029" fill-opacity="0.3"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">چهار بسته بازرگانی، تولیدی، خدماتی، پیمانکاری</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-brand-bg">
                                <svg class="w-5 h-5 text-brand-primary shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#93B029" fill-opacity="0.3"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">صدور اسناد حسابداری به‌صورت خودکار</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-brand-bg">
                                <svg class="w-5 h-5 text-brand-primary shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#93B029" fill-opacity="0.3"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">توسعه‌پذیری ماژول‌ها و تعداد کاربران</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-3">
                            <a href="{{ $sepidarUrl }}" class="px-6 py-3.5 rounded-2xl bg-brand-dark text-white text-xs sm:text-sm font-bold hover:bg-brand-primary transition-colors inline-flex items-center gap-2 cursor-pointer">
                                <span>مشاهده جزئیات و محاسبه قیمت سپیدار</span>
                                <span>←</span>
                            </a>
                            <a href="{{ route('shop.index') }}" class="px-5 py-3.5 rounded-2xl bg-brand-bg border border-brand-dark/15 text-brand-dark text-xs sm:text-sm font-bold hover:border-brand-dark transition-colors cursor-pointer">
                                افزودن به سبد استعلام
                            </a>
                        </div>
                    </div>

                    <!-- موکاپ رابط کاربری سپیدار -->
                    <div class="lg:col-span-6">
                        <div class="rounded-3xl bg-brand-bg border border-brand-dark/10 p-5 sm:p-6">
                            <div class="flex items-center justify-between pb-3.5 border-b border-brand-dark/10">
                                <span class="text-xs font-extrabold text-brand-dark">ماژول‌های یکپارچه سپیدار سیستم</span>
                                <span class="text-[11px] px-2.5 py-1 rounded-lg bg-brand-dark text-brand-goldLight font-semibold">نسخه تحت شبکه و تک‌کاربره</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3 mt-4">
                                <div class="bg-white p-4 rounded-2xl border border-brand-dark/8">
                                    <div class="text-xs font-extrabold text-brand-dark">حسابداری و خزانه</div>
                                    <p class="text-[11px] text-brand-muted mt-1 leading-relaxed">کدینگ استاندارد، مدیریت چک‌ها، مغایرت بانکی و ترازهای مالی</p>
                                </div>
                                <div class="bg-white p-4 rounded-2xl border border-brand-dark/8">
                                    <div class="text-xs font-extrabold text-brand-dark">مشتریان و فروش</div>
                                    <p class="text-[11px] text-brand-muted mt-1 leading-relaxed">پیش‌فاکتور، فاکتور فروش، تخفیفات و ارسال به سامانه مودیان</p>
                                </div>
                                <div class="bg-white p-4 rounded-2xl border border-brand-dark/8">
                                    <div class="text-xs font-extrabold text-brand-dark">تأمین‌کنندگان و انبار</div>
                                    <p class="text-[11px] text-brand-muted mt-1 leading-relaxed">کاردکس ریالی و تعدادی، نقطه سفارش و انبارگردانی دقیق</p>
                                </div>
                                <div class="bg-white p-4 rounded-2xl border border-brand-dark/8">
                                    <div class="text-xs font-extrabold text-brand-dark">حقوق و دستمزد</div>
                                    <p class="text-[11px] text-brand-muted mt-1 leading-relaxed">محاسبه کارکرد، مالیات حقوق، لیست بیمه و فیش حقوقی</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- بخش ۵-ب: نرم‌افزار حسابداری دشت -->
            <div id="dasht-section" class="relative overflow-hidden rounded-[32px] bg-brand-cream/80 border border-brand-gold/30 p-6 sm:p-10 lg:p-12">
                <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                    
                    <!-- موکاپ رابط کاربری صندوق فروشگاهی دشت -->
                    <div class="lg:col-span-6 order-2 lg:order-1">
                        <div class="rounded-3xl bg-white border border-brand-dark/10 p-5 sm:p-6 shadow-soft">
                            <div class="flex items-center justify-between pb-3.5 border-b border-brand-dark/10">
                                <span class="text-xs font-extrabold text-brand-dark">فرآیند فروش سریع در نرم‌افزار دشت</span>
                                <span class="text-[11px] px-2.5 py-1 rounded-lg bg-brand-primary/12 text-brand-primary font-bold">مناسب اصناف و فروشگاه‌ها</span>
                            </div>
                            <div class="mt-4 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between p-3 rounded-2xl bg-brand-bg">
                                    <span class="font-bold text-brand-dark">۱. ثبت سریع کالا با بارکدخوان</span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-brand-primary text-white text-[11px]">بدون نیاز به دانش حسابداری</span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-2xl bg-brand-bg">
                                    <span class="font-bold text-brand-dark">۲. اتصال مستقیم به کارتخوان و ترازو</span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-brand-gold/30 text-brand-dark text-[11px] font-bold">حذف خطای صندوقدار</span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-2xl bg-brand-bg">
                                    <span class="font-bold text-brand-dark">۳. مدیریت باشگاه مشتریان و تخفیفات</span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-brand-dark text-brand-goldLight text-[11px]">افزایش وفاداری خریداران</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6 space-y-5 order-1 lg:order-2">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-brand-primary text-white text-xs font-bold">
                            <span>راهکار تخصصی فروشگاه‌ها و اصناف</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-brand-dark leading-snug">
                            نرم‌افزار حسابداری <span class="text-brand-primary">دشت</span>
                        </h2>
                        <p class="text-sm text-brand-muted leading-relaxed">
                            نرم‌افزاری سریع، ساده و قدرتمند برای مدیریت فروش روزانه، کنترل موجودی کالا، چاپ بارکد و تسویه حساب مشتریان در فروشگاه‌های خرده‌فروشی، عمده‌فروشی و پخش.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-white">
                                <svg class="w-5 h-5 text-brand-gold shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#076E57" fill-opacity="0.15"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">سرعت بالا در صدور فاکتور فروشگاهی</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-white">
                                <svg class="w-5 h-5 text-brand-gold shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#076E57" fill-opacity="0.15"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">پشتیبانی از چندین صندوق و شعبه</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-white">
                                <svg class="w-5 h-5 text-brand-gold shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#076E57" fill-opacity="0.15"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">گزارش سود روزانه و کالاهای پرفروش</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-white">
                                <svg class="w-5 h-5 text-brand-gold shrink-0" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="#076E57" fill-opacity="0.15"/><path d="M8.5 12.5l2.5 2.5 4.5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                <span class="text-xs font-bold text-brand-dark">سازگار با انواع بارکدخوان و فیش‌پرینتر</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-3">
                            <a href="{{ $dashtUrlFirst }}" class="px-6 py-3.5 rounded-2xl bg-brand-primary text-white text-xs sm:text-sm font-bold hover:bg-brand-dark transition-colors inline-flex items-center gap-2 cursor-pointer">
                                <span>مشاهده جزئیات و محاسبه قیمت دشت</span>
                                <span>←</span>
                            </a>
                            <a href="{{ route('shop.index') }}" class="px-5 py-3.5 rounded-2xl bg-white border border-brand-dark/15 text-brand-dark text-xs sm:text-sm font-bold hover:border-brand-primary transition-colors cursor-pointer">
                                افزودن به سبد استعلام
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </section>

        <!-- =====================================================================
             بخش ۶: فروشگاه سخت‌افزار (الهام از ویترین محصولات Snapp Shop با فیلتر دسته‌بندی و سبد خرید)
             ===================================================================== -->
        <section id="hardware-store" class="py-16 sm:py-20 bg-white border-y border-brand-dark/8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- هدر بخش فروشگاه -->
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
                    <div class="space-y-2.5">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-brand-primary/10 text-brand-primary text-xs font-bold">
                            <span>فروشگاه تجهیزات فروشگاهی و اداری</span>
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-brand-dark">تجهیزات سخت‌افزاری منتخب و سازگار</h2>
                        <p class="text-sm text-brand-muted max-w-2xl">
                            تمامی تجهیزات سخت‌افزاری از نظر سازگاری فنی با نرم‌افزارهای سپیدار و دشت بررسی و آزمایش شده‌اند.
                        </p>
                    </div>

                    <!-- تب‌های فیلتر دسته‌بندی -->
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" id="hw-filter-bar">
                        <button type="button" data-hw-filter="all" data-cat="all" class="hw-tab px-4 py-2.5 rounded-2xl bg-brand-dark text-white text-xs font-bold shrink-0 cursor-pointer transition-colors">همه تجهیزات</button>
                        <button type="button" data-hw-filter="pos" data-cat="pos" class="hw-tab px-4 py-2.5 rounded-2xl bg-brand-bg text-brand-text hover:bg-brand-dark/10 text-xs font-bold shrink-0 cursor-pointer transition-colors">صندوق فروشگاهی</button>
                        <button type="button" data-hw-filter="barcode" data-cat="barcode" class="hw-tab px-4 py-2.5 rounded-2xl bg-brand-bg text-brand-text hover:bg-brand-dark/10 text-xs font-bold shrink-0 cursor-pointer transition-colors">بارکدخوان</button>
                        <button type="button" data-hw-filter="printer" data-cat="printer" class="hw-tab px-4 py-2.5 rounded-2xl bg-brand-bg text-brand-text hover:bg-brand-dark/10 text-xs font-bold shrink-0 cursor-pointer transition-colors">فیش‌پرینتر و لیبل‌پرینتر</button>
                    </div>
                </div>

                <!-- گرید محصولات سخت‌افزاری (چیدمان فروشگاهی تمیز) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" id="hw-products-grid">
                    
                    <!-- محصول ۱: صندوق فروشگاهی لمسی -->
                    <article data-category="pos" class="hw-item group bg-brand-bg rounded-3xl border border-brand-dark/10 p-4 flex flex-col justify-between hover:bg-white hover:border-brand-primary/40 hover:shadow-shop transition-all">
                        <div>
                            <!-- تصویرسازی وکتوری باکیفیت و اختصاصی محصول -->
                            <div class="relative rounded-2xl bg-white aspect-[4/3] flex items-center justify-center p-5 border border-brand-dark/5 mb-4 overflow-hidden">
                                <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-lg bg-brand-dark text-brand-goldLight">صندوق فروشگاهی</span>
                                <svg class="w-36 h-36 group-hover:scale-105 transition-transform duration-300" viewBox="0 0 160 140" fill="none">
                                    <!-- پایه صندوق -->
                                    <path d="M55 118H105L98 92H62L55 118Z" fill="#13141C"/>
                                    <rect x="44" y="116" width="72" height="8" rx="4" fill="#042530"/>
                                    <!-- نمایشگر لمسی -->
                                    <rect x="24" y="22" width="112" height="74" rx="10" fill="#042530"/>
                                    <rect x="30" y="28" width="100" height="62" rx="6" fill="#F7FBF9"/>
                                    <!-- رابط نرم‌افزار فروشگاهی روی نمایشگر -->
                                    <rect x="36" y="34" width="52" height="8" rx="3" fill="#076E57"/>
                                    <rect x="36" y="47" width="52" height="36" rx="4" fill="#FFFFFF" stroke="#042530" stroke-opacity="0.15"/>
                                    <rect x="93" y="34" width="31" height="49" rx="4" fill="#93B029" fill-opacity="0.25"/>
                                    <rect x="97" y="68" width="23" height="10" rx="3" fill="#93B029"/>
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-semibold text-brand-primary">مناسب فروشگاه‌ها و رستوران‌ها</div>
                                <h3 class="text-base font-extrabold text-brand-dark">صندوق فروشگاهی لمسی صنعتی</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">نمایشگر ۱۵ اینچ لمسی خازنی، پردازنده کم‌مصرف و پورت‌های کامل اتصال تجهیزات</p>
                            </div>
                        </div>

                        <div class="mt-5 pt-3.5 border-t border-brand-dark/10 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[10px] text-brand-muted">وضعیت عرضه</div>
                                <div class="text-xs font-extrabold text-brand-dark">آماده ثبت سفارش</div>
                            </div>
                            <a href="{{ route('shop.index') }}" class="px-3.5 py-2.5 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors cursor-pointer">
                                افزودن به سبد
                            </a>
                        </div>
                    </article>

                    <!-- محصول ۲: بارکدخوان دوبعدی -->
                    <article data-category="barcode" class="hw-item group bg-brand-bg rounded-3xl border border-brand-dark/10 p-4 flex flex-col justify-between hover:bg-white hover:border-brand-primary/40 hover:shadow-shop transition-all">
                        <div>
                            <div class="relative rounded-2xl bg-white aspect-[4/3] flex items-center justify-center p-5 border border-brand-dark/5 mb-4 overflow-hidden">
                                <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-lg bg-brand-primary text-white">بارکدخوان</span>
                                <svg class="w-36 h-36 group-hover:scale-105 transition-transform duration-300" viewBox="0 0 160 140" fill="none">
                                    <!-- پایه بارکدخوان -->
                                    <rect x="46" y="114" width="68" height="9" rx="4.5" fill="#042530"/>
                                    <path d="M76 114L82 78" stroke="#13141C" stroke-width="6" stroke-linecap="round"/>
                                    <!-- بدنه بارکدخوان -->
                                    <path d="M52 38C52 30.268 58.268 24 66 24H102C109.732 24 116 30.268 116 38V52C116 58.6274 110.627 64 104 64H88L82 88H68L73 60H64C57.3726 60 52 54.6274 52 48V38Z" fill="#042530"/>
                                    <rect x="46" y="30" width="12" height="26" rx="4" fill="#93B029"/>
                                    <!-- پرتو اسکن لیزری طلایی -->
                                    <path d="M46 43L20 32V54L46 43Z" fill="#93B029" fill-opacity="0.35"/>
                                    <line x1="22" y1="43" x2="46" y2="43" stroke="#93B029" stroke-width="2" stroke-dasharray="3 2"/>
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-semibold text-brand-primary">اسکن ۱D و QR Code</div>
                                <h3 class="text-base font-extrabold text-brand-dark">بارکدخوان دوبعدی (2D) سرعت بالا</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">قرائت سریع بارکد از روی کالا و صفحه نمایش تلفن همراه همراه با پایه رومیزی</p>
                            </div>
                        </div>

                        <div class="mt-5 pt-3.5 border-t border-brand-dark/10 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[10px] text-brand-muted">وضعیت عرضه</div>
                                <div class="text-xs font-extrabold text-brand-dark">آماده ثبت سفارش</div>
                            </div>
                            <a href="{{ route('shop.index') }}" class="px-3.5 py-2.5 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors cursor-pointer">
                                افزودن به سبد
                            </a>
                        </div>
                    </article>

                    <!-- محصول ۳: فیش‌پرینتر حرارتی -->
                    <article data-category="printer" class="hw-item group bg-brand-bg rounded-3xl border border-brand-dark/10 p-4 flex flex-col justify-between hover:bg-white hover:border-brand-primary/40 hover:shadow-shop transition-all">
                        <div>
                            <div class="relative rounded-2xl bg-white aspect-[4/3] flex items-center justify-center p-5 border border-brand-dark/5 mb-4 overflow-hidden">
                                <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-lg bg-brand-dark text-brand-goldLight">فیش‌پرینتر</span>
                                <svg class="w-36 h-36 group-hover:scale-105 transition-transform duration-300" viewBox="0 0 160 140" fill="none">
                                    <!-- بدنه فیش‌پرینتر -->
                                    <rect x="38" y="54" width="84" height="64" rx="12" fill="#042530"/>
                                    <rect x="48" y="64" width="64" height="10" rx="5" fill="#13141C"/>
                                    <!-- کاغذ فیش خروجی -->
                                    <path d="M54 22H106V68H54V22Z" fill="#EDFAF3" stroke="#042530" stroke-width="2"/>
                                    <line x1="63" y1="33" x2="97" y2="33" stroke="#042530" stroke-width="2.5" stroke-linecap="round"/>
                                    <line x1="63" y1="43" x2="89" y2="43" stroke="#076E57" stroke-width="2" stroke-linecap="round"/>
                                    <line x1="63" y1="53" x2="94" y2="53" stroke="#93B029" stroke-width="2.5" stroke-linecap="round"/>
                                    <!-- چراغ وضعیت -->
                                    <circle cx="105" cy="96" r="4" fill="#93B029"/>
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-semibold text-brand-primary">چاپ حرارتی ۸۰ میلی‌متری</div>
                                <h3 class="text-base font-extrabold text-brand-dark">فیش‌پرینتر حرارتی با برشگر خودکار</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">سرعت چاپ بالا، بدون نیاز به جوهر و ریبون، دارای پورت شبکه (LAN) و USB</p>
                            </div>
                        </div>

                        <div class="mt-5 pt-3.5 border-t border-brand-dark/10 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[10px] text-brand-muted">وضعیت عرضه</div>
                                <div class="text-xs font-extrabold text-brand-dark">آماده ثبت سفارش</div>
                            </div>
                            <a href="{{ route('shop.index') }}" class="px-3.5 py-2.5 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors cursor-pointer">
                                افزودن به سبد
                            </a>
                        </div>
                    </article>

                    <!-- محصول ۴: لیبل‌پرینتر رومیزی -->
                    <article data-category="printer" class="hw-item group bg-brand-bg rounded-3xl border border-brand-dark/10 p-4 flex flex-col justify-between hover:bg-white hover:border-brand-primary/40 hover:shadow-shop transition-all">
                        <div>
                            <div class="relative rounded-2xl bg-white aspect-[4/3] flex items-center justify-center p-5 border border-brand-dark/5 mb-4 overflow-hidden">
                                <span class="absolute top-3 right-3 text-[10px] font-bold px-2.5 py-1 rounded-lg bg-brand-primary text-white">لیبل‌پرینتر</span>
                                <svg class="w-36 h-36 group-hover:scale-105 transition-transform duration-300" viewBox="0 0 160 140" fill="none">
                                    <!-- بدنه لیبل‌پرینتر -->
                                    <rect x="34" y="42" width="92" height="72" rx="14" fill="#076E57"/>
                                    <path d="M34 66H126" stroke="#042530" stroke-width="3"/>
                                    <!-- خروجی برچسب بارکد -->
                                    <rect x="52" y="84" width="56" height="38" rx="6" fill="#FFFFFF" stroke="#93B029" stroke-width="2"/>
                                    <path d="M62 94V108M67 94V108M73 94V108M77 94V108M84 94V108M90 94V108M96 94V108" stroke="#042530" stroke-width="2"/>
                                    <circle cx="110" cy="54" r="4" fill="#B2D235"/>
                                </svg>
                            </div>
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-semibold text-brand-primary">چاپ برچسب کالا و انبار</div>
                                <h3 class="text-base font-extrabold text-brand-dark">لیبل‌پرینتر رومیزی فروشگاهی</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">چاپ دقیق اتیکت قیمت و بارکد کالا برای قفسه‌بندی فروشگاه‌ها و انبارها</p>
                            </div>
                        </div>

                        <div class="mt-5 pt-3.5 border-t border-brand-dark/10 flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[10px] text-brand-muted">وضعیت عرضه</div>
                                <div class="text-xs font-extrabold text-brand-dark">آماده ثبت سفارش</div>
                            </div>
                            <a href="{{ route('shop.index') }}" class="px-3.5 py-2.5 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors cursor-pointer">
                                افزودن به سبد
                            </a>
                        </div>
                    </article>

                </div>

                <!-- دکمه ورود به فروشگاه کامل -->
                <div class="mt-10 text-center">
                    <a href="{{ route('consultation.booking') }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-2xl bg-brand-bg border border-brand-dark/20 text-brand-dark text-sm font-extrabold hover:bg-brand-dark hover:text-white transition-all">
                        <span>مشاهده تمامی تجهیزات سخت‌افزاری و برندها</span>
                        <span>←</span>
                    </a>
                </div>

            </div>
        </section>

        <!-- =====================================================================
             بخش ۷: خدمات تخصصی شرکت با تصویرسازی‌های وکتوری شخصیت‌های انسانی و موج‌های Haikei
             ===================================================================== -->
        <section id="services-section" class="relative py-16 sm:py-24 overflow-hidden">
            <!-- پس‌زمینه Layered Waves Haikei -->
            <svg class="absolute top-0 inset-x-0 w-full h-24 text-white pointer-events-none" viewBox="0 0 1440 120" preserveAspectRatio="none" fill="currentColor">
                <path d="M0,0 L1440,0 L1440,40 C1120,110 720,10 360,75 C180,105 60,80 0,60 Z"/>
            </svg>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                    
                    <!-- ستون راست: صحنه وکتوری اختصاصی کارشناس مشاوره و استقرار در حال راهنمایی مشتری (۵ ستون) -->
                    <div class="lg:col-span-5">
                        <div class="rounded-[32px] bg-white border border-brand-dark/10 p-6 shadow-shop">
                            <!-- تصویرسازی وکتوری اختصاصی سبک ازکی: کارشناس فنی و مشاور در حال آموزش و راهنمایی -->
                            <svg class="w-full h-auto" viewBox="0 0 460 380" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="تصویرسازی وکتوری کارشناس مشاوره و آموزش کویر پرداز ارگ">
                                <!-- Blob پس‌زمینه -->
                                <path d="M385 256C358 312 292 344 224 345C156 346 86 316 58 263C30 210 44 134 86 85C128 36 198 14 263 29C328 44 388 96 404 154C420 212 412 200 385 256Z" fill="#F7FBF9"/>
                                <circle cx="370" cy="85" r="14" fill="#93B029" fill-opacity="0.25"/>
                                <circle cx="80" cy="295" r="10" fill="#076E57" fill-opacity="0.2"/>

                                <!-- تخته و برد برنامه استقرار و آموزش -->
                                <rect x="130" y="45" width="200" height="135" rx="18" fill="#042530"/>
                                <rect x="142" y="57" width="176" height="111" rx="12" fill="#FFFFFF"/>
                                <!-- چک‌لیست مراحل استقرار -->
                                <circle cx="292" cy="80" r="8" fill="#93B029"/>
                                <path d="M289 80L291.5 82.5L296 77.5" stroke="#042530" stroke-width="2" stroke-linecap="round"/>
                                <rect x="165" y="76" width="112" height="7" rx="3.5" fill="#042530"/>

                                <circle cx="292" cy="112" r="8" fill="#076E57"/>
                                <path d="M289 112L291.5 114.5L296 109.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
                                <rect x="180" y="108" width="97" height="7" rx="3.5" fill="#076E57" fill-opacity="0.7"/>

                                <circle cx="292" cy="144" r="8" fill="#B2D235"/>
                                <rect x="172" y="140" width="105" height="7" rx="3.5" fill="#13141C" fill-opacity="0.4"/>

                                <!-- شخصیت کارشناس مشاور (سمت راست) -->
                                <path d="M284 242C284 226.536 296.536 214 312 214H342C357.464 214 370 226.536 370 242V330H284V242Z" fill="#076E57"/>
                                <circle cx="327" cy="184" r="22" fill="#F6D1B1"/>
                                <path d="M305 182C305 168 315 158 328 158C341 158 350 168 350 182C342 175 314 175 305 182Z" fill="#13141C"/>
                                <!-- هدست پشتیبانی و مشاوره -->
                                <path d="M304 183C304 169 314 157 327 157C340 157 350 169 350 183" stroke="#93B029" stroke-width="3.5"/>
                                <rect x="300" y="178" width="7" height="14" rx="3.5" fill="#93B029"/>
                                <path d="M303 190C306 196 314 198 321 198" stroke="#042530" stroke-width="2" stroke-linecap="round"/>

                                <!-- شخصیت صاحب کسب‌وکار / مشتری (سمت چپ) -->
                                <path d="M92 246C92 230.536 104.536 218 120 218H150C165.464 218 178 230.536 178 246V330H92V246Z" fill="#042530"/>
                                <circle cx="135" cy="188" r="22" fill="#F6D1B1"/>
                                <path d="M113 185C113 171 123 161 136 161C148 161 157 170 157 184C149 178 122 178 113 185Z" fill="#13141C"/>

                                <!-- میز گفت‌وگو و مشاوره -->
                                <rect x="65" y="328" width="330" height="12" rx="6" fill="#93B029"/>
                            </svg>

                            <div class="mt-4 pt-4 border-t border-brand-dark/8 flex items-center justify-between">
                                <span class="text-xs font-bold text-brand-dark">نیاز به راهنمایی کارشناسان ما دارید؟</span>
                                <a href="{{ route('consultation.booking') }}" class="px-4 py-2 rounded-xl bg-brand-dark text-white text-xs font-bold hover:bg-brand-primary transition-colors">
                                    رزرو زمان مشاوره
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- ستون چپ: معرفی ۵ خدمت کلیدی شرکت (۷ ستون) -->
                    <div class="lg:col-span-7 space-y-6">
                        <div class="space-y-2.5">
                            <span class="inline-block px-3 py-1 rounded-xl bg-brand-primary/10 text-brand-primary text-xs font-bold">خدمات تخصصی کویر پرداز ارگ</span>
                            <h2 class="text-2xl sm:text-3xl font-black text-brand-dark">همراهی کامل از نصب اولیه تا پشتیبانی روزانه</h2>
                            <p class="text-sm text-brand-muted leading-relaxed">
                                خرید نرم‌افزار آغاز کار است؛ تیم فنی ما با ارائه خدمات استقرار و آموزش اصولی، بهره‌برداری بدون دغدغه را برای شما تضمین می‌کند.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- خدمت ۱ -->
                            <div class="p-5 rounded-3xl bg-white border border-brand-dark/10 space-y-2">
                                <div class="w-10 h-10 rounded-xl bg-brand-dark text-brand-gold flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                                </div>
                                <h3 class="text-base font-extrabold text-brand-dark">نصب و راه‌اندازی فنی</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">آماده‌سازی بستر سرور، شبکه و نصب اصولی نرم‌افزارهای سپیدار، دشت و درایور تجهیزات فروشگاهی.</p>
                            </div>

                            <!-- خدمت ۲ -->
                            <div class="p-5 rounded-3xl bg-white border border-brand-dark/10 space-y-2">
                                <div class="w-10 h-10 rounded-xl bg-brand-primary text-white flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6"/></svg>
                                </div>
                                <h3 class="text-base font-extrabold text-brand-dark">استقرار و کدینگ مالی</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">طراحی سرفصل‌های حسابداری، دسته‌بندی کالاها و انبارها و انتقال اطلاعات اول دوره متناسب با فعالیت شما.</p>
                            </div>

                            <!-- خدمت ۳ -->
                            <div class="p-5 rounded-3xl bg-white border border-brand-dark/10 space-y-2">
                                <div class="w-10 h-10 rounded-xl bg-brand-gold/25 text-brand-dark flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-4 9 4-9 4-9-4z"/><path d="M7 11.5v4.5c0 1.7 2.2 3 5 3s5-1.3 5-3v-4.5"/></svg>
                                </div>
                                <h3 class="text-base font-extrabold text-brand-dark">آموزش کاربردی و عملی</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">آموزش گام‌به‌گام به حسابداران، انبارداران و صندوقداران بر اساس فرآیندهای واقعی مجموعه شما.</p>
                            </div>

                            <!-- خدمت ۴ و ۵ -->
                            <div class="p-5 rounded-3xl bg-white border border-brand-dark/10 space-y-2">
                                <div class="w-10 h-10 rounded-xl bg-brand-dark text-brand-gold flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 13a8 8 0 0 1 16 0v4a2 2 0 0 1-2 2h-2v-6h4M4 13v4a2 2 0 0 0 2 2h2v-6H4"/></svg>
                                </div>
                                <h3 class="text-base font-extrabold text-brand-dark">مشاوره و پشتیبانی مستمر</h3>
                                <p class="text-xs text-brand-muted leading-relaxed">نیازسنجی دقیق پیش از خرید و پاسخگویی مسئولانه فنی پس از استقرار برای رفع سریع سوالات کاربران.</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- =====================================================================
             محصولات برگزیده
             رنگ‌ها: سپیدار سبز · دشت آبی · سپیدار ابری تیل (#105761) · راهکاران سرمه‌ای رسمی همکاران سیستم (#0E0A30 / #D6001C)
             ===================================================================== -->
        <section class="kph-section kph-products" id="featured-products">
            <div class="kph-section-inner">
                <div class="kph-products-head">
                    <div>
                        <span class="kph-eyebrow"><i class="fas fa-box-open"></i> سبد محصولات نرم‌افزاری</span>
                        <h2 class="kph-h2">محصولات برگزیده با ماشین‌حساب قیمت شفاف</h2>
                        <p class="kph-lead">برای سپیدار و دشت قیمت را در ماشین‌حساب ببینید؛ برای راهکاران ابری مسیر از مشاوره تخصصی آغاز می‌شود.</p>
                    </div>
                    <a href="#calculator-banner" class="kph-cta-outline-sm">
                        راهنمای انتخاب محصول <i class="fas fa-sliders-h"></i>
                    </a>
                </div>

                <div class="kph-product-grid {{ !empty($rahkaranCloud) ? 'kph-product-grid--4' : '' }}">
                    <x-public.home.product-card
                        banner="green"
                        tag="سیستم‌های شرکتی"
                        tag-icon="fas fa-building"
                        kicker="نرم‌افزار حسابداری جامع"
                        title="سپیدار"
                        subtitle="سیستم‌های حسابداری، انبار، فروش و ماژول‌های تکمیلی"
                        logo="img/products/sepidar.png"
                        meta-note="ماژول‌ها را انتخاب کنید و مبلغ را همان‌جا ببینید"
                        meta-chip="با ماشین‌حساب آنلاین"
                        :features="['سیستم حسابداری', 'سیستم دارایی ثابت', 'سیستم دریافت و پرداخت', 'ماژول سامانه مودیان']"
                        price-label="قیمت هر سیستم و ماژول:"
                        price-note="محاسبه زنده با مالیات"
                        price-value="استعلام آنلاین"
                        :cta-primary="['label' => 'محاسبه قیمت سپیدار', 'url' => $sepidarUrl, 'style' => 'solid', 'icon' => 'fas fa-calculator']"
                        :cta-secondary="['label' => 'درخواست مشاوره', 'url' => route('consultation.booking'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                    />

                    <x-public.home.product-card
                        banner="blue"
                        tag="ویژه اصناف و فروشگاه"
                        tag-icon="fas fa-store"
                        kicker="نرم‌افزار فروشگاهی"
                        title="دشت"
                        subtitle="نسخه‌های تخصصی برای اصناف مختلف با صندوق فروشگاهی و دفتر حساب — {{ $dashtCount ?: 10 }} نسخه فعال"
                        logo="img/products/dasht.png"
                        meta-note="نسخه صنف را انتخاب کنید و سطح امکانات را بسنجید"
                        meta-chip="از سطح پایه تا پیشرفته"
                        :features="['انتخاب نسخه متناسب با صنف در مگامنو محصولات', 'افزایش تعداد صندوق فروشگاهی و دفتر حساب', 'خدمات نصب و آموزش اولیه استقرار', 'قیمت یک‌جا لایسنس با مالیات بر ارزش افزوده']"
                        price-label="قیمت نسخه‌ها:"
                        price-note="استعلام آنلاین هر نسخه"
                        price-value="تعرفه شفاف"
                        :cta-primary="['label' => 'محاسبه قیمت دشت', 'url' => $dashtUrlFirst, 'style' => 'blue', 'icon' => 'fas fa-calculator']"
                        :cta-secondary="['label' => 'مشاوره نسخه اصناف', 'url' => route('consultation.booking'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                    />

                    <x-public.home.product-card
                        banner="teal"
                        tag="بدون نیاز به سرور"
                        tag-icon="fas fa-cloud"
                        kicker="حسابداری ابری تحت وب"
                        title="سپیدار ابری"
                        subtitle="اشتراک ۶ و ۱۲ ماهه با پلن‌های آماده یا بسته اختصاصی"
                        logo="img/products/sepidar.png"
                        meta-note="پلن آماده انتخاب کنید یا با چند سؤال بسته خود را بسازید"
                        meta-chip="دو ماه رایگان در دوره ۱۲ ماهه"
                        :features="['پلن‌های خدماتی، بازرگانی و تولیدی با سیستم‌های مشخص', 'بسته اختصاصی با انتخاب خودکار سیستم‌ها', 'امکان افزودن حقوق و دستمزد و کاربر اضافه', 'صدور پیش‌فاکتور و پرداخت آنلاین اشتراک']"
                        price-label="مبلغ اشتراک ماهانه:"
                        price-note="با احتساب ماه‌های رایگان"
                        price-value="استعلام آنلاین"
                        :cta-primary="['label' => 'مشاهده پلن‌های ابری', 'url' => $cloudUrl, 'style' => 'teal', 'icon' => 'fas fa-rocket']"
                        :cta-secondary="['label' => 'درخواست مشاوره', 'url' => route('consultation.booking'), 'style' => 'outline', 'icon' => 'fas fa-headset']"
                    />

                    @if(!empty($rahkaranCloud))
                        <x-public.home.product-card
                            banner="rahkaran"
                            tag="ERP سازمانی"
                            tag-icon="fas fa-building-columns"
                            kicker="Cloud ERP همکاران سیستم"
                            :title="$rahkaranCloud->name"
                            subtitle="مدیریت یکپارچه مالی، فروش، تدارکات، تولید و سرمایه انسانی بر بستر ابر"
                            logo="img/products/rahkaran-cloud.png"
                            meta-note="مدل اشتراک ابری؛ بدون سرمایه‌گذاری سنگین روی سرور داخلی"
                            meta-chip="مسیر مشاوره تخصصی"
                            :features="['سیستم‌های مالی و حسابداری سازمانی', 'سرمایه انسانی و تدارکات و لجستیک', 'فروش، پخش و خرده‌فروشی', 'مدیریت کارخانه و حسابداری مدیریت']"
                            price-label="مسیر همکاری:"
                            price-note="نیازسنجی و پیشنهاد استقرار"
                            price-value="استعلام تخصصی"
                            price-hint="بدون خرید آنلاین و ماشین‌حساب قیمت"
                            :cta-primary="['label' => 'معرفی راهکاران ابری', 'url' => $rahkaranCloud->publicUrl(), 'style' => 'rahkaran', 'icon' => 'fas fa-arrow-left']"
                            :cta-secondary="['label' => ($rahkaranCloud->cta_label ?: 'درخواست مشاوره'), 'url' => $rahkaranCloud->publicUrl().'#rahkaran-inquire', 'style' => 'outline', 'icon' => 'fas fa-headset']"
                        />
                    @endif
                </div>
            </div>
        </section>

        <!-- =====================================================================
             خانواده راهکاران — معرفی بدون ماشین‌حساب قیمت (مسیر مشاوره)
             ===================================================================== -->
        @if(!empty($rahkaranCloud) || !empty($rahkaranOnPremise))
        <section id="rahkaran-family" class="py-14 sm:py-18 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-7">
                <div>
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-brand-primary mb-2">
                        <i class="fas fa-building-columns"></i> ERP سازمانی همکاران سیستم
                    </span>
                    <h2 class="text-xl sm:text-2xl font-black text-brand-dark m-0">راهکاران؛ دو مدل استقرار، یک خانواده محصول</h2>
                    <p class="text-sm text-brand-muted mt-2 mb-0 max-w-2xl leading-relaxed">برای سازمان‌هایی که به ERP یکپارچه نیاز دارند — مسیر همکاری از مشاوره و نیازسنجی آغاز می‌شود، نه خرید آنلاین.</p>
                </div>
            </div>
            <div class="grid md:grid-cols-2 gap-5">
                @if(!empty($rahkaranCloud))
                <article class="rounded-3xl border border-[#0055C4]/15 bg-white p-6 shadow-shop flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-12 h-12 rounded-2xl bg-[#E8F4FF] border border-[#00B5E2]/25 grid place-items-center p-1.5 overflow-hidden">
                            <img src="{{ asset('img/products/rahkaran-cloud.png') }}" alt="" class="w-full h-full object-contain" loading="lazy">
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-brand-dark m-0">{{ $rahkaranCloud->name }}</h3>
                            <p class="text-xs text-brand-muted m-0 mt-1">استقرار بر بستر ابر · اشتراک و دسترسی تحت‌وب</p>
                        </div>
                    </div>
                    <p class="text-sm text-brand-muted leading-relaxed m-0">{{ $rahkaranCloud->short_description }}</p>
                    <div class="flex flex-wrap gap-2 mt-auto pt-1">
                        <a href="{{ $rahkaranCloud->publicUrl() }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0055C4] text-white text-xs font-bold hover:bg-[#00B5E2]">مشاهده معرفی</a>
                        <a href="{{ $rahkaranCloud->publicUrl() }}#rahkaran-inquire" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#0055C4]/40 text-[#0055C4] text-xs font-bold hover:bg-[#E8F4FF]">{{ $rahkaranCloud->cta_label ?: 'درخواست مشاوره' }}</a>
                    </div>
                </article>
                @endif
                @if(!empty($rahkaranOnPremise))
                <article class="rounded-3xl border border-[#0055C4]/15 bg-white p-6 shadow-shop flex flex-col gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-12 h-12 rounded-2xl bg-[#F3F5F7] border border-[#7A8690]/25 grid place-items-center p-1.5 overflow-hidden">
                            <img src="{{ asset('img/products/rahkaran-mark.png') }}" alt="" class="w-full h-full object-contain" loading="lazy">
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-brand-dark m-0">{{ $rahkaranOnPremise->name }}</h3>
                            <p class="text-xs text-brand-muted m-0 mt-1">نصب روی زیرساخت سازمان · کنترل محیط IT</p>
                        </div>
                    </div>
                    <p class="text-sm text-brand-muted leading-relaxed m-0">{{ $rahkaranOnPremise->short_description }}</p>
                    <div class="flex flex-wrap gap-2 mt-auto pt-1">
                        <a href="{{ $rahkaranOnPremise->publicUrl() }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#003A8C] text-white text-xs font-bold hover:bg-[#0055C4]">مشاهده معرفی</a>
                        <a href="{{ $rahkaranOnPremise->publicUrl() }}#rahkaran-inquire" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#0055C4]/40 text-[#0055C4] text-xs font-bold hover:bg-[#E8F4FF]">{{ $rahkaranOnPremise->cta_label ?: 'درخواست مشاوره' }}</a>
                    </div>
                </article>
                @endif
            </div>
        </section>
        @endif

        <!-- =====================================================================
             بخش ۸: چرا کویر پرداز ارگ؟ + نقشه راه ۵ مرحله‌ای همکاری (بدون هیچ آمار ساختگی)
             ===================================================================== -->
        <section id="why-us" class="py-16 sm:py-20 bg-brand-dark text-white relative overflow-hidden">
            <!-- گرافیک پس‌زمینه Haikei: Circle Scatter & Layered Peaks -->
            <svg class="absolute bottom-0 inset-x-0 w-full h-36 pointer-events-none" viewBox="0 0 1440 160" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0,160 L0,90 L280,45 L620,115 L980,35 L1440,95 L1440,160 Z" fill="#076E57" fill-opacity="0.35"/>
            </svg>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
                
                <!-- قسمت اول: مزیت‌های همکاری با کویر پرداز ارگ -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-4 space-y-3">
                        <span class="inline-block px-3 py-1 rounded-xl bg-brand-gold/20 text-brand-goldLight text-xs font-bold">ارزش‌های همکاری</span>
                        <h2 class="text-2xl sm:text-3xl font-black leading-snug">چرا کسب‌وکارها «کویر پرداز ارگ» را انتخاب می‌کنند؟</h2>
                        <p class="text-xs sm:text-sm text-white/75 leading-relaxed">
                            تمرکز ما بر انتخاب دقیق راهکار متناسب با ساختار مالی شما و حذف هزینه‌های غیرضروری است.
                        </p>
                    </div>

                    <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-5 rounded-3xl bg-white/8 border border-white/12 space-y-2.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-gold text-brand-dark flex items-center justify-center font-black">✓</div>
                            <h3 class="text-sm font-extrabold text-brand-goldLight">مشاوره صادقانه پیش از خرید</h3>
                            <p class="text-xs text-white/75 leading-relaxed">پیشنهاد دقیق همان ماژول‌ها و تجهیزات فروشگاهی که کسب‌وکار شما واقعاً به آن نیاز دارد.</p>
                        </div>

                        <div class="p-5 rounded-3xl bg-white/8 border border-white/12 space-y-2.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-gold text-brand-dark flex items-center justify-center font-black">✓</div>
                            <h3 class="text-sm font-extrabold text-brand-goldLight">یکپارچگی نرم‌افزار و سخت‌افزار</h3>
                            <p class="text-xs text-white/75 leading-relaxed">تأمین تجهیزات سازگار با سپیدار و دشت تا در زمان راه‌اندازی با ناهماهنگی فنی مواجه نشوید.</p>
                        </div>

                        <div class="p-5 rounded-3xl bg-white/8 border border-white/12 space-y-2.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-gold text-brand-dark flex items-center justify-center font-black">✓</div>
                            <h3 class="text-sm font-extrabold text-brand-goldLight">پاسخگویی و پیگیری شفاف</h3>
                            <p class="text-xs text-white/75 leading-relaxed">امکان پیگیری پیش‌فاکتورها، سفارش‌ها و زمان جلسات مشاوره از طریق پنل کاربری مشتریان.</p>
                        </div>
                    </div>
                </div>

                <!-- قسمت دوم: مراحل شروع همکاری (۵ گام) -->
                <div class="pt-10 border-t border-white/12">
                    <div class="text-center max-w-xl mx-auto mb-10 space-y-2">
                        <h3 class="text-xl sm:text-2xl font-black text-white">مراحل شروع همکاری با ما</h3>
                        <p class="text-xs text-white/75">از نخستین مشاوره تا بهره‌برداری کامل در ۵ گام شفاف</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div class="p-5 rounded-2xl bg-white/6 border border-white/10">
                            <span class="inline-flex w-8 h-8 rounded-lg bg-brand-gold text-brand-dark font-black text-xs items-center justify-center mb-3">۱</span>
                            <h4 class="text-sm font-bold text-white">ثبت درخواست مشاوره</h4>
                            <p class="text-xs text-white/70 mt-1.5 leading-relaxed">تکمیل فرم آنلاین یا تماس تلفنی برای بیان نیاز اولیه.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-white/6 border border-white/10">
                            <span class="inline-flex w-8 h-8 rounded-lg bg-brand-gold text-brand-dark font-black text-xs items-center justify-center mb-3">۲</span>
                            <h4 class="text-sm font-bold text-white">بررسی نیاز کسب‌وکار</h4>
                            <p class="text-xs text-white/70 mt-1.5 leading-relaxed">تحلیل نوع فعالیت، تعداد کاربران و گردش مالی مجموعه.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-white/6 border border-white/10">
                            <span class="inline-flex w-8 h-8 rounded-lg bg-brand-gold text-brand-dark font-black text-xs items-center justify-center mb-3">۳</span>
                            <h4 class="text-sm font-bold text-white">انتخاب راهکار مناسب</h4>
                            <p class="text-xs text-white/70 mt-1.5 leading-relaxed">پیشنهاد بسته سپیدار یا دشت و صدور پیش‌فاکتور شفاف.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-white/6 border border-white/10">
                            <span class="inline-flex w-8 h-8 rounded-lg bg-brand-gold text-brand-dark font-black text-xs items-center justify-center mb-3">۴</span>
                            <h4 class="text-sm font-bold text-white">خرید و استقرار</h4>
                            <p class="text-xs text-white/70 mt-1.5 leading-relaxed">نصب نرم‌افزار، تحویل سخت‌افزارها و پیکربندی اولیه.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-brand-primary border border-brand-gold/40">
                            <span class="inline-flex w-8 h-8 rounded-lg bg-brand-gold text-brand-dark font-black text-xs items-center justify-center mb-3">۵</span>
                            <h4 class="text-sm font-bold text-white">آموزش و پشتیبانی</h4>
                            <p class="text-xs text-white/85 mt-1.5 leading-relaxed">آموزش کامل تیم شما و آغاز پشتیبانی مستمر فنی.</p>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- =====================================================================
             بخش ۹: مقالات و آموزش‌ها (با تصویرسازی‌های اختصاصی و زمان مطالعه)
             ===================================================================== -->
        <section id="articles-section" class="py-16 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                <div class="space-y-2">
                    <span class="inline-block px-3 py-1 rounded-xl bg-brand-primary/10 text-brand-primary text-xs font-bold">آکادمی و دانشنامه</span>
                    <h2 class="text-2xl sm:text-3xl font-black text-brand-dark">مقالات و آموزش‌های کاربردی</h2>
                </div>
                <a href="{{ route('articles.index') }}" class="text-xs sm:text-sm font-extrabold text-brand-primary hover:text-brand-dark inline-flex items-center gap-1.5">
                    <span>مشاهده تمامی آموزش‌ها</span>
                    <span>←</span>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse (($latestArticles ?? collect()) as $homeArticle)
                    <article class="group bg-white rounded-3xl border border-brand-dark/10 overflow-hidden flex flex-col justify-between hover:border-brand-primary/40 hover:shadow-shop transition-all">
                        <div>
                            <div class="h-44 bg-brand-cream flex items-center justify-center p-6 relative overflow-hidden">
                                @if ($homeArticle->featuredImageUrl())
                                    <img src="{{ $homeArticle->featuredImageUrl() }}" alt="{{ $homeArticle->title }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                                @else
                                    <span class="text-brand-dark/30 text-4xl"><i class="fas fa-newspaper"></i></span>
                                @endif
                            </div>
                            <div class="p-6 space-y-2.5">
                                <div class="flex items-center justify-between text-[11px] text-brand-muted">
                                    <span class="px-2.5 py-1 rounded-lg bg-brand-bg text-brand-primary font-bold">{{ $homeArticle->category?->name ?: 'مقاله' }}</span>
                                    @if ($homeArticle->published_at)
                                        <span>{{ \Morilog\Jalali\Jalalian::fromCarbon($homeArticle->published_at)->format('Y/m/d') }}</span>
                                    @endif
                                </div>
                                <h3 class="text-base font-extrabold text-brand-dark group-hover:text-brand-primary transition-colors leading-snug">
                                    <a href="{{ route('articles.show', $homeArticle->slug) }}">{{ $homeArticle->title }}</a>
                                </h3>
                                @if ($homeArticle->excerpt)
                                    <p class="text-xs text-brand-muted leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($homeArticle->excerpt), 120) }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="px-6 pb-5">
                            <a href="{{ route('articles.show', $homeArticle->slug) }}" class="text-xs font-extrabold text-brand-dark group-hover:text-brand-primary">مطالعه مقاله ←</a>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 text-center text-sm text-brand-muted py-10 border border-dashed border-brand-dark/15 rounded-3xl bg-white">
                        به‌زودی مقالات و آموزش‌های جدید منتشر می‌شود.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- =====================================================================
             بخش ۱۰: بنر CTA پایانی با موج‌های لایه‌ای Haikei
             ===================================================================== -->
        <section class="pb-16 sm:pb-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-[32px] bg-brand-dark text-white p-8 sm:p-12 lg:p-14 border border-brand-gold/30">
                <!-- Stacked Waves Haikei -->
                <svg class="absolute inset-0 w-full h-full pointer-events-none opacity-25" viewBox="0 0 1200 320" preserveAspectRatio="none" fill="none">
                    <path d="M0 190C240 130 480 260 760 200C980 155 1100 180 1200 165V320H0V190Z" fill="#076E57"/>
                    <path d="M0 245C300 210 540 295 860 245C1040 218 1130 230 1200 220V320H0V245Z" fill="#93B029" fill-opacity="0.45"/>
                </svg>

                <div class="relative z-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-8">
                    <div class="space-y-3.5 max-w-2xl">
                        <span class="inline-block px-3 py-1 rounded-xl bg-white/10 border border-brand-gold/35 text-brand-goldLight text-xs font-bold">
                            شروع همکاری هوشمند
                        </span>
                        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black leading-snug">
                            آماده‌اید سیستم مالی و فروشگاهی کسب‌وکار خود را متحول کنید؟
                        </h2>
                        <p class="text-xs sm:text-sm text-white/80 leading-relaxed">
                            کارشناسان کویر پرداز ارگ آماده ارائه مشاوره تخصصی، محاسبه قیمت پکیج نرم‌افزاری و تأمین تجهیزات فروشگاهی مورد نیاز شما هستند.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3.5 shrink-0">
                        <a href="{{ route('consultation.booking') }}" class="px-7 py-4 rounded-2xl bg-brand-gold text-brand-dark font-extrabold text-sm hover:bg-brand-goldLight transition-colors">
                            ثبت درخواست مشاوره رایگان
                        </a>
                        <a href="{{ route('pricing') }}" class="px-6 py-4 rounded-2xl bg-white/10 border border-white/25 text-white font-bold text-sm hover:bg-white/15 transition-colors">
                            مشاهده محصولات نرم‌افزاری
                        </a>
                    </div>
                </div>
            </div>
        </section>
        </div>{{-- /.kpa-home-desktop-only --}}
        </div>{{-- /[data-kpa-page=home] --}}
@endsection
