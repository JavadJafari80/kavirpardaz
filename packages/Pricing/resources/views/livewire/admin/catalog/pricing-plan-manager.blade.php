@section('title', 'طرح‌های قیمت‌گذاری ماژولی' . ' | ' . Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-catalog-root">
    @if(session()->has('success'))
        <div class="kp-flash-item success mb-4">{{ session('success') }}</div>
    @endif
    @if(session()->has('error'))
        <div class="kp-flash-item error mb-4">{{ session('error') }}</div>
    @endif

    @if($showPlans)
        <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="kp-page-header">
                <div>
                    <h4 class="kp-page-title">طرح‌های قیمت‌گذاری ماژولی</h4>
                    <p class="kp-page-subtitle">سیستم‌ها، زیرسیستم‌ها، بسته‌ها، امکانات جانبی، تخفیف‌ها و مالیات هر نرم‌افزار را مدیریت کنید</p>
                </div>
                <button type="button" wire:click="openPlanForm()" class="btn-kp-primary">
                    <i class="fas fa-plus"></i>
                    <span>طرح جدید</span>
                </button>
            </div>

            <div class="p-4">
                @if($plans->isEmpty())
                    <div class="empty-state-kp">
                        <i class="fas fa-layer-group text-4xl text-slate-300 mb-3"></i>
                        <h3>هیچ طرح قیمت‌گذاری ثبت نشده است</h3>
                        <p>برای شروع، یک طرح قیمت‌گذاری ماژولی تعریف کنید.</p>
                    </div>
                @else
                    <div class="kp-table-wrap">
                        <table class="table-kp">
                            <thead>
                            <tr>
                                <th class="kp-col-id">#</th>
                                <th>نام طرح</th>
                                <th>نرم‌افزار مرتبط</th>
                                <th style="width: 90px;">بسته‌ها</th>
                                <th style="width: 90px;">ماژول‌ها</th>
                                <th style="width: 90px;">امکانات</th>
                                <th style="width: 150px;">قیمت پایه</th>
                                <th style="width: 110px;">پروموشن</th>
                                <th style="width: 100px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($plans as $plan)
                                <tr>
                                    <td class="kp-cell-id">{{ $plan->id }}</td>
                                    <td class="kp-cell-title">
                                        {{ $plan->name }}
                                        @if($plan->badge)
                                            <span class="badge-kp badge-kp-active text-[10px] mr-2">{{ $plan->badge }}</span>
                                        @endif
                                        @if($plan->level)
                                            <span class="badge-kp badge-kp-inactive text-[10px] mr-2">سطح: {{ $plan->level }}</span>
                                        @endif
                                        @if($plan->type === \Packages\Pricing\Models\PricingPlan::TYPE_CUSTOM_BUNDLE)
                                            <span class="badge-kp badge-kp-active text-[10px] mr-2">بسته اختصاصی</span>
                                        @endif
                                    </td>
                                    <td class="kp-cell-muted">{{ $plan->product?->name ?? 'عمومی' }}</td>
                                    <td class="kp-cell-num">{{ $plan->packages_count }}</td>
                                    <td class="kp-cell-num">{{ $plan->modules_count }}</td>
                                    <td class="kp-cell-num">{{ $plan->options_count }}</td>
                                    <td class="kp-cell-num">{{ number_format((float) $plan->base_price, 0) }} {{ $plan->currency }}</td>
                                    <td>
                                        <span class="badge-kp {{ $plan->promo_is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $plan->promo_is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-kp {{ $plan->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                            {{ $plan->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="kp-row-actions">
                                            <button type="button" wire:click="manageModules({{ $plan->id }})"
                                                    class="kp-icon-btn kp-icon-btn--edit" title="مدیریت سیستم‌ها، امکانات و بسته‌ها">
                                                <i class="fas fa-cubes"></i>
                                            </button>
                                            <button type="button" wire:click="openPlanForm({{ $plan->id }})"
                                                    class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <button type="button" wire:click="copyPlan({{ $plan->id }})"
                                                    class="kp-icon-btn kp-icon-btn--edit" title="کپی طرح (با همه ماژول‌ها، امکانات و دوره‌ها)">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <button type="button" wire:click="togglePlan({{ $plan->id }})"
                                                    class="kp-icon-btn kp-icon-btn--toggle" title="{{ $plan->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                                <i class="fas fa-{{ $plan->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                            </button>
                                            <button type="button" onclick="return confirm('آیا از حذف این طرح مطمئن هستید؟ همه ماژول‌ها، بسته‌ها و امکانات نیز حذف می‌شوند.')"
                                                    wire:click="deletePlan({{ $plan->id }})"
                                                    class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
    @endif

    @if($showModules && $activePlan)
        <div class="space-y-6">
            <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="kp-page-header">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <button type="button" wire:click="backToPlans" class="text-kp-green-900 hover:underline text-sm">
                                <i class="fas fa-arrow-right"></i> بازگشت
                            </button>
                        </div>
                        <h4 class="kp-page-title">{{ $activePlan->name }}</h4>
                        <p class="kp-page-subtitle">{{ $activePlan->product?->name ?? 'طرح عمومی' }} — سیستم‌ها، بسته‌ها و امکانات جانبی را تعیین کنید</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="openPackageForm()" class="btn-kp-outline">
                            <i class="fas fa-box-open"></i>
                            <span>بسته جدید</span>
                        </button>
                        <button type="button" wire:click="openModuleForm()" class="btn-kp-primary">
                            <i class="fas fa-plus"></i>
                            <span>ماژول جدید</span>
                        </button>
                    </div>
                </div>

                <div class="p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 mb-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] text-slate-500 mb-1">واحد پول</div>
                            <div class="font-bold text-slate-800">{{ $activePlan->currency }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] text-slate-500 mb-1">مالیات پیش‌فرض</div>
                            <div class="font-bold text-slate-800">{{ $activePlan->taxRate?->name ?? 'بدون مالیات' }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] text-slate-500 mb-1">پروموشن</div>
                            <div class="font-bold text-slate-800">
                                {{ $activePlan->promo_is_active ? 'فعال' : 'غیرفعال' }}
                                @if($activePlan->promo_is_active)
                                    — {{ number_format((float) $activePlan->discount_percent, 0) }}٪
                                @endif
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-[11px] text-slate-500 mb-1">تخفیف خرید همزمان</div>
                            <div class="font-bold text-slate-800">
                                @if((float) $activePlan->concurrent_discount_amount > 0)
                                    {{ number_format((float) $activePlan->concurrent_discount_amount, 0) }} {{ $activePlan->currency }}
                                @elseif((float) $activePlan->concurrent_discount_percent > 0)
                                    {{ number_format((float) $activePlan->concurrent_discount_percent, 0) }}٪
                                @else
                                    تعریف نشده
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($activePlan->description)
                        <p class="text-sm text-kp-text-500 mb-4">{{ $activePlan->description }}</p>
                    @endif

                    @if($modules->isEmpty())
                        <div class="empty-state-kp">
                            <i class="fas fa-cubes text-4xl text-slate-300 mb-3"></i>
                            <h3>هیچ ماژولی تعریف نشده است</h3>
                            <p>اولین سیستم، زیرسیستم یا امکان جانبی را اضافه کنید.</p>
                        </div>
                    @else
                        <div class="kp-table-wrap">
                            <table class="table-kp">
                                <thead>
                                <tr>
                                    <th class="kp-col-id">#</th>
                                    <th style="width: 80px;">کد</th>
                                    <th>نام ماژول</th>
                                    <th style="width: 130px;">دسته</th>
                                    <th style="width: 140px;">قیمت</th>
                                    <th style="width: 120px;">تخفیف %</th>
                                    <th style="width: 170px;">نقش</th>
                                    <th style="width: 90px;">پیش‌نیاز</th>
                                    <th style="width: 100px;">وضعیت</th>
                                    <th class="kp-col-actions">عملیات</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($modules as $module)
                                    <tr>
                                        <td class="kp-cell-id">{{ $module->id }}</td>
                                        <td class="kp-cell-muted" dir="ltr">{{ $module->code ?? '—' }}</td>
                                        <td class="kp-cell-title">
                                            {{ $module->name }}
                                            @if($module->description)
                                                <div class="text-xs text-kp-text-500 font-normal mt-0.5">{{ $module->description }}</div>
                                            @endif
                                        </td>
                                        <td class="kp-cell-muted">{{ $categories[$module->category] ?? $module->category }}</td>
                                        <td class="kp-cell-num">
                                            {{ number_format((float) $module->price, 0) }} {{ $activePlan->currency }}
                                            @if($module->hasDiscount())
                                                <div class="text-[10px] text-kp-green-900 font-bold mt-0.5">
                                                    نهایی: {{ number_format((float) $module->effectiveUnitPrice(), 0) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="flex items-center gap-1 justify-end" dir="ltr">
                                                <input type="number"
                                                       min="0"
                                                       max="100"
                                                       step="1"
                                                       value="{{ (int) ($module->discount_percent ?? 0) }}"
                                                       wire:change="updateModuleDiscount({{ $module->id }}, $event.target.value)"
                                                       class="input-kp !py-1 !px-2 text-center"
                                                       style="width: 78px;"
                                                       title="درصد تخفیف این ماژول (عدد صحیح ۰ تا ۱۰۰)">
                                                <span class="text-xs text-kp-text-500">%</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-wrap gap-1">
                                                @if($module->is_required)
                                                    <span class="badge-kp badge-kp-active text-[10px]">الزامی</span>
                                                @elseif($module->is_default_selected)
                                                    <span class="badge-kp badge-kp-active text-[10px]">پیش‌فرض</span>
                                                @endif
                                                @if($module->is_promo_excluded)
                                                    <span class="badge-kp badge-kp-inactive text-[10px]">بدون پروموشن</span>
                                                @endif
                                                @if(count($module->disabledByModuleIds()) > 0)
                                                    <span class="badge-kp badge-kp-inactive text-[10px]">غیرفعال‌شونده</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="kp-cell-num">{{ count($module->prerequisiteIds()) }}</td>
                                        <td>
                                            <span class="badge-kp {{ $module->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $module->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="kp-row-actions">
                                                <button type="button" wire:click="openModuleForm({{ $module->id }})"
                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" wire:click="toggleModule({{ $module->id }})"
                                                        class="kp-icon-btn kp-icon-btn--toggle" title="{{ $module->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                                    <i class="fas fa-{{ $module->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                                </button>
                                                <button type="button" onclick="return confirm('آیا از حذف این ماژول مطمئن هستید؟')"
                                                        wire:click="deleteModule({{ $module->id }})"
                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

            <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="kp-page-header">
                    <div>
                        <h4 class="kp-page-title">بسته‌های نرم‌افزاری</h4>
                        <p class="kp-page-subtitle">مجموعه ماژول‌ها برای انتخاب سریع؛ در صورت تطبیق دقیق، درصد تخفیف بسته اعمال می‌شود</p>
                    </div>
                    <button type="button" wire:click="openPackageForm()" class="btn-kp-primary">
                        <i class="fas fa-plus"></i>
                        <span>بسته جدید</span>
                    </button>
                </div>

                <div class="p-4">
                    @if($packages->isEmpty())
                        <div class="empty-state-kp">
                            <i class="fas fa-box-open text-4xl text-slate-300 mb-3"></i>
                            <h3>هیچ بسته‌ای تعریف نشده است</h3>
                            <p>برای سهولت انتخاب مشتری، بسته‌های بازرگانی، تولیدی، خدماتی و مانند آن را اضافه کنید.</p>
                        </div>
                    @else
                        <div class="kp-table-wrap">
                            <table class="table-kp">
                                <thead>
                                <tr>
                                    <th class="kp-col-id">#</th>
                                    <th>نام بسته</th>
                                    <th style="width: 100px;">تخفیف %</th>
                                    <th style="width: 120px;">تعداد ماژول</th>
                                    <th>ترکیب ماژول‌ها</th>
                                    <th style="width: 100px;">وضعیت</th>
                                    <th class="kp-col-actions">عملیات</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($packages as $package)
                                    <tr>
                                        <td class="kp-cell-id">{{ $package->id }}</td>
                                        <td class="kp-cell-title">{{ $package->name }}</td>
                                        <td class="kp-cell-num">{{ (int) ($package->discount_percent ?? 0) }}٪</td>
                                        <td class="kp-cell-num">{{ $package->modules->count() }}</td>
                                        <td class="kp-cell-muted">
                                            {{ $package->modules->pluck('name')->take(6)->implode('، ') }}
                                            @if($package->modules->count() > 6)
                                                <span class="text-xs">و {{ $package->modules->count() - 6 }} مورد دیگر</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge-kp {{ $package->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $package->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="kp-row-actions">
                                                <button type="button" wire:click="openPackageForm({{ $package->id }})"
                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" wire:click="togglePackage({{ $package->id }})"
                                                        class="kp-icon-btn kp-icon-btn--toggle" title="{{ $package->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                                    <i class="fas fa-{{ $package->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                                </button>
                                                <button type="button" onclick="return confirm('آیا از حذف این بسته مطمئن هستید؟')"
                                                        wire:click="deletePackage({{ $package->id }})"
                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

            <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="kp-page-header">
                    <div>
                        <h4 class="kp-page-title">تخفیف پلکانی بر اساس تعداد ماژول</h4>
                        <p class="kp-page-subtitle">وقتی ترکیب انتخابی با هیچ بسته‌ای برابر نباشد و بیش از یک ماژول انتخاب شده باشد، این پله‌ها اعمال می‌شوند</p>
                    </div>
                    <button type="button" wire:click="openTierForm()" class="btn-kp-primary">
                        <i class="fas fa-plus"></i>
                        <span>پله جدید</span>
                    </button>
                </div>

                <div class="p-4">
                    @if($discountTiers->isEmpty())
                        <div class="empty-state-kp">
                            <i class="fas fa-layer-group text-4xl text-slate-300 mb-3"></i>
                            <h3>هیچ پله تخفیفی تعریف نشده است</h3>
                            <p>بازه‌هایی مثل ۲ تا ۵ ماژول با درصد مشخص را اینجا تعریف کنید.</p>
                        </div>
                    @else
                        <div class="kp-table-wrap">
                            <table class="table-kp">
                                <thead>
                                <tr>
                                    <th class="kp-col-id">#</th>
                                    <th style="width: 140px;">حداقل ماژول</th>
                                    <th style="width: 140px;">حداکثر ماژول</th>
                                    <th style="width: 120px;">تخفیف %</th>
                                    <th style="width: 100px;">وضعیت</th>
                                    <th class="kp-col-actions">عملیات</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($discountTiers as $tier)
                                    <tr>
                                        <td class="kp-cell-id">{{ $tier->id }}</td>
                                        <td class="kp-cell-num">{{ $tier->min_modules }}</td>
                                        <td class="kp-cell-num">{{ $tier->max_modules === null ? 'به بالا' : $tier->max_modules }}</td>
                                        <td class="kp-cell-num">{{ (int) $tier->discount_percent }}٪</td>
                                        <td>
                                            <span class="badge-kp {{ $tier->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $tier->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="kp-row-actions">
                                                <button type="button" wire:click="openTierForm({{ $tier->id }})"
                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" wire:click="toggleTier({{ $tier->id }})"
                                                        class="kp-icon-btn kp-icon-btn--toggle" title="{{ $tier->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                                    <i class="fas fa-{{ $tier->is_active ? 'toggle-on' : 'toggle-off' }}"></i>
                                                </button>
                                                <button type="button" onclick="return confirm('آیا از حذف این پله مطمئن هستید؟')"
                                                        wire:click="deleteTier({{ $tier->id }})"
                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

            <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="kp-page-header">
                    <div>
                        <h4 class="kp-page-title">امکانات جانبی و تعداد</h4>
                        <p class="kp-page-subtitle">مانند قفل مشاهده، تعداد کاربر، چند شرکت همزمان یا کاربر موبایل</p>
                    </div>
                    <button type="button" wire:click="openOptionForm()" class="btn-kp-primary">
                        <i class="fas fa-plus"></i>
                        <span>امکان جدید</span>
                    </button>
                </div>

                <div class="p-4">
                    @if($options->isEmpty())
                        <div class="empty-state-kp">
                            <i class="fas fa-sliders-h text-4xl text-slate-300 mb-3"></i>
                            <h3>هیچ امکان جانبی تعریف نشده است</h3>
                            <p>امکاناتی که بر اساس تعداد محاسبه می‌شوند را اضافه کنید.</p>
                        </div>
                    @else
                        <div class="kp-table-wrap">
                            <table class="table-kp">
                                <thead>
                                <tr>
                                    <th class="kp-col-id">#</th>
                                    <th>نام</th>
                                    <th style="width: 180px;">نوع محاسبه</th>
                                    <th style="width: 90px;">واحد</th>
                                    <th style="width: 140px;">قیمت واحد</th>
                                    <th style="width: 100px;">تخفیف %</th>
                                    <th style="width: 110px;">بازه تعداد</th>
                                    <th style="width: 150px;">ماژول لازم</th>
                                    <th style="width: 100px;">وضعیت</th>
                                    <th class="kp-col-actions">عملیات</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($options as $option)
                                    <tr>
                                        <td class="kp-cell-id">{{ $option->id }}</td>
                                        <td class="kp-cell-title">
                                            {{ $option->name }}
                                            @if($option->description)
                                                <div class="text-xs text-kp-text-500 font-normal mt-0.5">{{ $option->description }}</div>
                                            @endif
                                        </td>
                                        <td class="kp-cell-muted">{{ $optionTypes[$option->type] ?? $option->type }}</td>
                                        <td class="kp-cell-muted">{{ $option->unit_label }}</td>
                                        <td class="kp-cell-num">
                                            @if($option->isSystemSumMultiplier())
                                                جمع سیستم‌های اصلی
                                            @else
                                                {{ number_format((float) $option->unit_price, 0) }} {{ $activePlan->currency }}
                                                @if($option->hasDiscount())
                                                    <div class="text-[10px] text-kp-green-900 font-bold mt-0.5">
                                                        نهایی: {{ number_format((float) $option->effectiveUnitPrice(), 0) }}
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            <div class="flex items-center gap-1 justify-end" dir="ltr">
                                                <input type="number"
                                                       min="0"
                                                       max="100"
                                                       step="1"
                                                       value="{{ (int) ($option->discount_percent ?? 0) }}"
                                                       wire:change="updateOptionDiscount({{ $option->id }}, $event.target.value)"
                                                       class="input-kp !py-1 !px-2 text-center"
                                                       style="width: 78px;"
                                                       title="درصد تخفیف این امکان جانبی (عدد صحیح ۰ تا ۱۰۰)">
                                                <span class="text-xs text-kp-text-500">%</span>
                                            </div>
                                        </td>
                                        <td class="kp-cell-num">{{ $option->min_quantity }} تا {{ $option->max_quantity }}</td>
                                        <td class="kp-cell-muted">{{ $option->requiredModule?->name ?? '—' }}</td>
                                        <td>
                                            <span class="badge-kp {{ $option->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $option->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="kp-row-actions">
                                                <button type="button" wire:click="openOptionForm({{ $option->id }})"
                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" onclick="return confirm('آیا از حذف این امکان مطمئن هستید؟')"
                                                        wire:click="deleteOption({{ $option->id }})"
                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

            <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="kp-page-header">
                    <div>
                        <h4 class="kp-page-title">دوره‌های اشتراک</h4>
                        <p class="kp-page-subtitle">دوره‌های فروش اشتراکی مثل ماهانه، ۶ ماهه یا ۱۲ ماهه؛ «ماه رایگان» قانون دو ماه رایگان اشتراک ۱۲ ماهه را پیاده می‌کند.</p>
                    </div>
                    <button type="button" wire:click="openPeriodForm()" class="btn-kp-primary">
                        <i class="fas fa-plus"></i>
                        <span>دوره جدید</span>
                    </button>
                </div>

                <div class="p-4">
                    @if($periods->isEmpty())
                        <div class="empty-state-kp">
                            <i class="fas fa-calendar-alt text-4xl text-slate-300 mb-3"></i>
                            <h3>هیچ دوره اشتراکی تعریف نشده است</h3>
                            <p>طرح‌های بدون دوره، به‌صورت خرید یک‌جا محاسبه می‌شوند. برای فروش اشتراکی، دوره‌ها را اضافه کنید.</p>
                        </div>
                    @else
                        <div class="kp-table-wrap">
                            <table class="table-kp">
                                <thead>
                                <tr>
                                    <th class="kp-col-id">#</th>
                                    <th>نام دوره</th>
                                    <th style="width: 110px;">تعداد ماه</th>
                                    <th style="width: 120px;">ماه رایگان</th>
                                    <th style="width: 130px;">تخفیف دوره</th>
                                    <th style="width: 140px;">ماه‌های پرداختی</th>
                                    <th style="width: 110px;">پیش‌فرض</th>
                                    <th style="width: 100px;">وضعیت</th>
                                    <th class="kp-col-actions">عملیات</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($periods as $period)
                                    <tr>
                                        <td class="kp-cell-id">{{ $period->id }}</td>
                                        <td class="kp-cell-title">{{ $period->name }}</td>
                                        <td class="kp-cell-num">{{ $period->months }}</td>
                                        <td class="kp-cell-num">{{ $period->free_months }}</td>
                                        <td class="kp-cell-num">{{ number_format((float) $period->discount_percent, 0) }}٪</td>
                                        <td class="kp-cell-num">{{ $period->billedMonths() }}</td>
                                        <td>
                                            <span class="badge-kp {{ $period->is_default ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $period->is_default ? 'پیش‌فرض' : '—' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-kp {{ $period->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">
                                                {{ $period->is_active ? 'فعال' : 'غیرفعال' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="kp-row-actions">
                                                <button type="button" wire:click="openPeriodForm({{ $period->id }})"
                                                        class="kp-icon-btn kp-icon-btn--edit" title="ویرایش">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" wire:click="togglePeriod({{ $period->id }})"
                                                        class="kp-icon-btn kp-icon-btn--toggle" title="{{ $period->is_active ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                                                    <i class="fas fa-{{ $period->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                                </button>
                                                <button type="button" onclick="return confirm('آیا از حذف این دوره مطمئن هستید؟')"
                                                        wire:click="deletePeriod({{ $period->id }})"
                                                        class="kp-icon-btn kp-icon-btn--delete" title="حذف">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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
    @endif

@if($showPlanForm)
<div class="kp-modal-overlay" wire:click.self="closePlanForm">
    <div class="kp-modal" style="max-width: 54rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingPlanId ? 'ویرایش طرح قیمت‌گذاری' : 'افزودن طرح قیمت‌گذاری' }}</h5>
            <button type="button" wire:click="closePlanForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="savePlan" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نام طرح <span class="text-red-500">*</span></label>
                    <input type="text" wire:model.blur="name" placeholder="مثال: نرم‌افزار حسابداری سپیدار" class="input-kp @error('name') field-error @enderror">
                    @error('name') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نامک (slug)</label>
                    <input type="text" wire:model="slug" placeholder="sepidar-price-calculator" dir="ltr" class="input-kp @error('slug') field-error @enderror">
                    @error('slug') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">نرم‌افزار مرتبط</label>
                    <select wire:model="productId" class="input-kp">
                        <option value="">— عمومی —</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    @error('productId') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نرخ مالیات پیش‌فرض</label>
                    <select wire:model="taxRateId" class="input-kp">
                        <option value="">بدون مالیات</option>
                        @foreach($taxRates as $taxRate)
                            <option value="{{ $taxRate->id }}">{{ $taxRate->name }} ({{ $taxRate->rate }}%)</option>
                        @endforeach
                    </select>
                    @error('taxRateId') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">واحد پول <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="currency" list="kp-currency-options" class="input-kp @error('currency') field-error @enderror">
                    <datalist id="kp-currency-options">
                        <option value="ریال"></option>
                        <option value="تومان"></option>
                    </datalist>
                    @error('currency') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">قیمت پایه</label>
                    <input type="number" wire:model="basePrice" min="0" step="0.01" class="input-kp @error('basePrice') field-error @enderror">
                    @error('basePrice') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">برچسب</label>
                    <input type="text" wire:model="badge" placeholder="مثال: پرفروش" class="input-kp">
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="sortOrder" min="0" class="input-kp">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">سطح (برای نسخه‌های چندسطحی مثل دشت)</label>
                    <input type="text" wire:model="level" placeholder="مثال: پایه / استاندارد / پیشرفته" class="input-kp">
                </div>
                <div>
                    <label class="form-label">نوع طرح</label>
                    <select wire:model="type" class="input-kp">
                        @foreach(\Packages\Pricing\Models\PricingPlan::PLAN_TYPES as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">طرح «بسته اختصاصی» در ماشین‌حساب اشتراکی به‌صورت سؤال‌محور نمایش داده می‌شود.</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50 space-y-4">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <div class="font-bold text-slate-800">تخفیف پروموشن</div>
                        <div class="text-xs text-slate-500 mt-1">تا زمانی که فعال نباشد، در محاسبه و صفحه عمومی نمایش داده نمی‌شود.</div>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="promoIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        فعال
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">درصد پروموشن</label>
                        <input type="number" wire:model="discountPercent" min="0" max="100" step="0.01" class="input-kp @error('discountPercent') field-error @enderror">
                        @error('discountPercent') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">برچسب نمایش پروموشن</label>
                        <input type="text" wire:model="promoLabel" placeholder="مثال: 20% تخفیف بیشتر پروموشن" class="input-kp @error('promoLabel') field-error @enderror">
                        @error('promoLabel') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50 space-y-4">
                <div>
                    <div class="font-bold text-slate-800">تخفیف خرید همزمان</div>
                    <div class="text-xs text-slate-500 mt-1">اگر ماژول‌های محرک انتخاب شوند، تخفیف به‌صورت خودکار و پیش از مالیات اعمال می‌شود.</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">مبلغ ثابت تخفیف</label>
                        <input type="number" wire:model="concurrentDiscountAmount" min="0" step="0.01" class="input-kp @error('concurrentDiscountAmount') field-error @enderror">
                        @error('concurrentDiscountAmount') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">درصد تخفیف (حالت قدیمی)</label>
                        <input type="number" wire:model="concurrentDiscountPercent" min="0" max="100" step="0.01" class="input-kp @error('concurrentDiscountPercent') field-error @enderror">
                        @error('concurrentDiscountPercent') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">برچسب نمایش تخفیف همزمان</label>
                    <input type="text" wire:model="concurrentDiscountLabel" placeholder="مثال: تخفیف خرید همزمان سیستم پخش گرم و سرد" class="input-kp @error('concurrentDiscountLabel') field-error @enderror">
                    @error('concurrentDiscountLabel') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">ماژول‌های محرک (همه باید انتخاب شوند)</label>
                    @if(count($formModules) === 0)
                        <p class="text-xs text-slate-500 bg-white border border-slate-200 rounded-lg p-3">
                            پس از ذخیره طرح، ماژول‌ها را در صفحه مدیریت ماژول‌ها اضافه کنید؛ سپس می‌توانید ماژول‌های محرک را انتخاب کنید.
                        </p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto border border-slate-200 rounded-lg bg-white p-3">
                            @foreach($formModules as $formModule)
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" value="{{ $formModule->id }}" wire:model="concurrentTriggerModuleIds"
                                           class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                                    <span>{{ $formModule->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">تعداد کاربر پیشنهادی</label>
                    <input type="number" wire:model="userCount" min="0" class="input-kp">
                </div>
                <div>
                    <label class="form-label">تعداد شرکت پیشنهادی</label>
                    <input type="number" wire:model="companyCount" min="0" class="input-kp">
                </div>
            </div>

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="description" rows="3" class="input-kp"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="isActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    فعال
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="isFeatured" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    طرح پیشنهادی
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closePlanForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showModuleForm)
<div class="kp-modal-overlay" wire:click.self="closeModuleForm">
    <div class="kp-modal" style="max-width: 46rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingModuleId ? 'ویرایش ماژول' : 'افزودن ماژول' }}</h5>
            <button type="button" wire:click="closeModuleForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveModule" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">نام ماژول <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="moduleName" placeholder="مثال: سیستم حسابداری" class="input-kp @error('moduleName') field-error @enderror">
                    @error('moduleName') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">کد</label>
                    <input type="text" wire:model="moduleCode" placeholder="18_1" dir="ltr" class="input-kp @error('moduleCode') field-error @enderror">
                    @error('moduleCode') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">دسته <span class="text-red-500">*</span></label>
                    <select wire:model="moduleCategory" class="input-kp">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('moduleCategory') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">قیمت ({{ $activePlan->currency }}) <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="modulePrice" min="0" step="0.01" class="input-kp @error('modulePrice') field-error @enderror">
                    @error('modulePrice') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">تخفیف اختصاصی تک‌ماژول (%)</label>
                    <input type="number" wire:model="moduleDiscountPercent" min="0" max="100" step="1" class="input-kp @error('moduleDiscountPercent') field-error @enderror" dir="ltr">
                    <p class="text-xs text-slate-500 mt-1">فقط وقتی دقیقاً یک ماژول انتخاب شود اعمال می‌شود؛ در سفارش چندماژولی نادیده گرفته می‌شود.</p>
                    @error('moduleDiscountPercent') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نوع صورت‌حساب</label>
                    <select wire:model="moduleBillingMode" class="input-kp">
                        <option value="one_time">یک‌بار (نرم‌افزار/لایسنس)</option>
                        <option value="monthly">ماهانه (اشتراکی)</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">در طرح‌های دارای دوره اشتراک، آیتم «ماهانه» در هر ماه دوره محاسبه می‌شود.</p>
                </div>
            </div>

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="moduleDescription" rows="2" class="input-kp"></textarea>
            </div>

            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label class="form-label mb-0">پیش‌نیازها</label>
                    <button type="button" wire:click="addPrerequisiteGroup" class="btn-kp-outline text-xs">
                        <i class="fas fa-plus"></i>
                        افزودن گروه
                    </button>
                </div>
                <div class="space-y-2">
                    @if(count($modulePrerequisiteGroups) === 0)
                        <p class="text-xs text-slate-500 bg-white border border-slate-200 rounded-lg p-3">
                            این ماژول پیش‌نیاز ندارد. هر گروه یعنی «یکی از موارد داخل آن» و همه گروه‌ها باید برقرار باشند.
                        </p>
                    @endif
                    @foreach($modulePrerequisiteGroups as $groupIndex => $group)
                        <div wire:key="prereq-group-{{ $groupIndex }}" class="border border-slate-200 rounded-lg bg-white p-3">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-bold text-slate-600">گروه {{ $groupIndex + 1 }}</span>
                                <button type="button" wire:click="removePrerequisiteGroup({{ $groupIndex }})"
                                        class="text-xs text-red-600 hover:underline">
                                    <i class="fas fa-trash"></i> حذف گروه
                                </button>
                            </div>
                            <select multiple size="4" wire:model="modulePrerequisiteGroups.{{ $groupIndex }}" class="input-kp">
                                @foreach($planModules as $planModule)
                                    @if((int) $planModule->id !== (int) $editingModuleId)
                                        <option value="{{ $planModule->id }}">{{ $planModule->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1">انتخاب یکی از موارد این گروه کافی است.</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 mt-1">همه گروه‌ها باید برقرار باشند. برای پیش‌نیاز ساده، یک گروه با یک مورد بسازید.</p>
            </div>

            <div>
                <label class="form-label">غیرفعال‌سازی هنگام انتخاب ماژول‌های دیگر</label>
                <select multiple size="4" wire:model="moduleDisabledByModuleIds" class="input-kp">
                    @foreach($planModules as $planModule)
                        @if((int) $planModule->id !== (int) $editingModuleId)
                            <option value="{{ $planModule->id }}">{{ $planModule->name }}</option>
                        @endif
                    @endforeach
                </select>
                <p class="text-xs text-slate-500 mt-1">
                    اگر هر یک از این ماژول‌ها انتخاب شود، این ماژول در ماشین‌حساب غیرفعال می‌شود؛ مانند غیرفعال شدن انبار تولیدی و بازرگانی هنگام انتخاب «سیستم فروش خدماتی». انتخاب‌های قبلی حذف نمی‌شوند.
                </p>
                @error('moduleDisabledByModuleIds') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="moduleSortOrder" min="0" class="input-kp">
                </div>
                <div class="flex flex-col gap-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="moduleIsRequired" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        الزامی (همیشه انتخاب و غیرقابل تغییر)
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="moduleIsDefaultSelected" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        انتخاب پیش‌فرض (قابل تغییر)
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="moduleIsPromoExcluded" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        مستثنی از پروموشن
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="moduleIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                        فعال
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeModuleForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showOptionForm)
<div class="kp-modal-overlay" wire:click.self="closeOptionForm">
    <div class="kp-modal" style="max-width: 46rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingOptionId ? 'ویرایش امکان جانبی' : 'افزودن امکان جانبی' }}</h5>
            <button type="button" wire:click="closeOptionForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveOption" class="space-y-4 p-5">
            <div>
                <label class="form-label">نام <span class="text-red-500">*</span></label>
                <input type="text" wire:model="optionName" placeholder="مثال: تعداد کاربر" class="input-kp @error('optionName') field-error @enderror">
                @error('optionName') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نوع محاسبه <span class="text-red-500">*</span></label>
                    <select wire:model="optionType" class="input-kp">
                        @foreach($optionTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('optionType') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">ماژول لازم برای فعال‌شدن</label>
                    <select wire:model="optionRequiredModuleId" class="input-kp">
                        <option value="">— بدون نیاز —</option>
                        @foreach($planModules as $planModule)
                            <option value="{{ $planModule->id }}">{{ $planModule->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">واحد</label>
                    <input type="text" wire:model="optionUnitLabel" placeholder="کاربر / شرکت / عدد" class="input-kp">
                </div>
                <div>
                    <label class="form-label">قیمت واحد ({{ $activePlan->currency }}) <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="optionUnitPrice" min="0" step="0.01" class="input-kp @error('optionUnitPrice') field-error @enderror">
                    @error('optionUnitPrice') <p class="error-text">{{ $message }}</p> @enderror
                    <p class="text-xs text-slate-500 mt-1">در نوع «جمع سیستم‌های اصلی» این مبلغ استفاده نمی‌شود و قیمت هر واحد از جمع سیستم‌های انتخاب‌شده محاسبه می‌شود.</p>
                </div>
                <div>
                    <label class="form-label">تخفیف امکان جانبی (%)</label>
                    <input type="number" wire:model="optionDiscountPercent" min="0" max="100" step="1" class="input-kp @error('optionDiscountPercent') field-error @enderror" dir="ltr">
                    <p class="text-xs text-slate-500 mt-1">عدد صحیح ۰ تا ۱۰۰؛ بدون تخفیف مقدار ۰ بگذارید.</p>
                    @error('optionDiscountPercent') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">نوع صورت‌حساب</label>
                    <select wire:model="optionBillingMode" class="input-kp">
                        <option value="one_time">یک‌بار</option>
                        <option value="monthly">ماهانه (اشتراکی)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">حداقل تعداد</label>
                    <input type="number" wire:model="optionMinQuantity" min="0" class="input-kp">
                </div>
                <div>
                    <label class="form-label">حداکثر تعداد</label>
                    <input type="number" wire:model="optionMaxQuantity" min="0" class="input-kp">
                </div>
                <div>
                    <label class="form-label">تعداد پیش‌فرض</label>
                    <input type="number" wire:model="optionDefaultQuantity" min="0" class="input-kp">
                </div>
            </div>

            @if($periods->isNotEmpty())
                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50">
                    <div class="font-bold text-slate-800 mb-1">قیمت واحد در هر دوره اشتراک</div>
                    <div class="text-xs text-slate-500 mb-3">برای هر دوره می‌توانید قیمت واحد متفاوتی تعیین کنید؛ خالی بودن یعنی استفاده از «قیمت واحد» بالا.</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @foreach($periods as $periodOption)
                            <div>
                                <label class="form-label text-xs">{{ $periodOption->label() }} ({{ $periodOption->months }} ماه)</label>
                                <input type="number" wire:model="optionPeriodPrices.{{ $periodOption->id }}" min="0" step="0.01" class="input-kp" placeholder="پیش‌فرض">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label class="form-label">توضیحات</label>
                <textarea wire:model="optionDescription" rows="2" class="input-kp"></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="optionSortOrder" min="0" class="input-kp">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="optionIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    فعال
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeOptionForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showPackageForm)
<div class="kp-modal-overlay" wire:click.self="closePackageForm">
    <div class="kp-modal" style="max-width: 42rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingPackageId ? 'ویرایش بسته نرم‌افزاری' : 'افزودن بسته نرم‌افزاری' }}</h5>
            <button type="button" wire:click="closePackageForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="savePackage" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">نام بسته <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="packageName" placeholder="مثال: نرم افزار حسابداری بازرگانی" class="input-kp @error('packageName') field-error @enderror">
                    @error('packageName') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="packageSortOrder" min="0" class="input-kp">
                </div>
            </div>

            <div>
                <label class="form-label">درصد تخفیف بسته</label>
                <input type="number" wire:model="packageDiscountPercent" min="0" max="100" step="1" class="input-kp @error('packageDiscountPercent') field-error @enderror" dir="ltr">
                <p class="text-xs text-slate-500 mt-1">فقط اگر مجموعه ماژول‌های انتخاب‌شده دقیقاً با این بسته برابر باشد اعمال می‌شود.</p>
                @error('packageDiscountPercent') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">ماژول‌های بسته <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-72 overflow-y-auto border border-slate-200 rounded-lg bg-white p-3">
                    @foreach($planModules as $planModule)
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="checkbox" value="{{ $planModule->id }}" wire:model="packageModuleIds"
                                   class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                            <span>{{ $planModule->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('packageModuleIds') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" wire:model="packageIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                فعال
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closePackageForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showTierForm)
<div class="kp-modal-overlay" wire:click.self="closeTierForm">
    <div class="kp-modal" style="max-width: 34rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingTierId ? 'ویرایش پله تخفیف' : 'افزودن پله تخفیف' }}</h5>
            <button type="button" wire:click="closeTierForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="saveTier" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">حداقل تعداد ماژول <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="tierMinModules" min="2" class="input-kp @error('tierMinModules') field-error @enderror" dir="ltr">
                    @error('tierMinModules') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">حداکثر تعداد ماژول</label>
                    <input type="number" wire:model="tierMaxModules" min="2" class="input-kp @error('tierMaxModules') field-error @enderror" dir="ltr" placeholder="خالی = به بالا">
                    <p class="text-xs text-slate-500 mt-1">برای بازهٔ بدون سقف، خالی بگذارید.</p>
                    @error('tierMaxModules') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">درصد تخفیف <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="tierDiscountPercent" min="0" max="100" step="1" class="input-kp @error('tierDiscountPercent') field-error @enderror" dir="ltr">
                    @error('tierDiscountPercent') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="tierSortOrder" min="0" class="input-kp" dir="ltr">
                </div>
            </div>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" wire:model="tierIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                فعال
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closeTierForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($showPeriodForm)
<div class="kp-modal-overlay" wire:click.self="closePeriodForm">
    <div class="kp-modal" style="max-width: 34rem;">
        <div class="kp-modal-header">
            <h5 class="kp-modal-title">{{ $editingPeriodId ? 'ویرایش دوره اشتراک' : 'افزودن دوره اشتراک' }}</h5>
            <button type="button" wire:click="closePeriodForm" class="kp-modal-close"><i class="fas fa-times"></i></button>
        </div>

        <form wire:submit.prevent="savePeriod" class="space-y-4 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">نام دوره <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="periodName" placeholder="مثال: ۱۲ ماهه" class="input-kp @error('periodName') field-error @enderror">
                    @error('periodName') <p class="error-text">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">تعداد ماه <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="periodMonths" min="1" max="120" class="input-kp @error('periodMonths') field-error @enderror">
                    @error('periodMonths') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="form-label">ماه رایگان</label>
                    <input type="number" wire:model="periodFreeMonths" min="0" class="input-kp @error('periodFreeMonths') field-error @enderror">
                    @error('periodFreeMonths') <p class="error-text">{{ $message }}</p> @enderror
                    <p class="text-xs text-slate-500 mt-1">مثال: دو ماه رایگان در اشتراک ۱۲ ماهه یعنی پرداخت ۱۰ ماه.</p>
                </div>
                <div>
                    <label class="form-label">تخفیف دوره (٪)</label>
                    <input type="number" wire:model="periodDiscountPercent" min="0" max="100" step="0.01" class="input-kp">
                </div>
                <div>
                    <label class="form-label">ترتیب</label>
                    <input type="number" wire:model="periodSortOrder" min="0" class="input-kp">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="periodIsDefault" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    دوره پیش‌فرض
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="periodIsActive" class="rounded border-slate-200 text-kp-green-900 focus:ring-kp-green-900">
                    فعال
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" wire:click="closePeriodForm" class="btn-kp-ghost">انصراف</button>
                <button type="submit" class="btn-kp-primary">ذخیره</button>
            </div>
        </form>
    </div>
</div>
@endif
</div>
