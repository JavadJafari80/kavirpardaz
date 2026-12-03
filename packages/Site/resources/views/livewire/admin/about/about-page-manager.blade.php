@php
    $tabs = [
        'content' => ['label' => 'معرفی', 'icon' => 'fas fa-building'],
        'stats' => ['label' => 'آمار', 'icon' => 'fas fa-chart-simple'],
        'values' => ['label' => 'ارزش‌ها', 'icon' => 'fas fa-gem'],
        'partners' => ['label' => 'همکاران', 'icon' => 'fas fa-handshake'],
        'team' => ['label' => 'چارت سازمانی', 'icon' => 'fas fa-sitemap'],
        'timeline' => ['label' => 'مسیر رشد', 'icon' => 'fas fa-timeline'],
        'seo' => ['label' => 'سئو و CTA', 'icon' => 'fas fa-search'],
    ];
@endphp

@section('title', 'صفحه درباره ما | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-spf">
    <nav class="kp-spf__crumb" aria-label="مسیر">
        <a href="{{ route('admin.dashboard') }}">داشبورد</a>
        <span class="sep">/</span>
        <span class="current">درباره ما</span>
    </nav>

    <header class="kp-spf__header">
        <div class="kp-spf__header-main">
            <div class="kp-spf__eyebrow"><i class="fas fa-building"></i> محتوای سایت</div>
            <h1 class="kp-spf__title">مدیریت صفحه درباره ما</h1>
            <p class="kp-spf__sub">معرفی شرکت، همکاران، چارت سازمانی و بخش‌های قابل‌نمایش در سایت</p>
        </div>
        <div class="kp-spf__header-actions">
            <a href="{{ route('about') }}" target="_blank" rel="noopener" class="btn-kp-ghost btn-kp-sm">
                <i class="fas fa-external-link-alt"></i> مشاهده صفحه
            </a>
        </div>
    </header>

    @if (session('success'))
        <div class="mb-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="kp-flash-item error mb-3" role="alert">
            <ul class="mb-0" style="padding-inline-start:1.1rem">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="kp-spf__layout" style="grid-template-columns: 200px minmax(0,1fr)">
        <aside class="kp-spf__nav" aria-label="بخش‌ها">
            @foreach ($tabs as $key => $meta)
                <button type="button" class="kp-spf__nav-item {{ $tab === $key ? 'is-active' : '' }}" wire:click="setTab('{{ $key }}')">
                    <span class="kp-spf__nav-icon"><i class="{{ $meta['icon'] }}"></i></span>
                    <span class="kp-spf__nav-text"><strong>{{ $meta['label'] }}</strong></span>
                </button>
            @endforeach
        </aside>

        <div class="kp-spf__main">
            @if ($tab === 'content')
                <section class="kp-spf__card">
                    <header class="kp-spf__card-head"><div><h2>معرفی شرکت</h2><p>هیرو، متن معرفی، مأموریت و چشم‌انداز</p></div></header>
                    <div class="kp-spf__card-body space-y-3">
                        <div class="kp-spf__field"><label class="form-label">نشان هیرو</label><input class="input-kp" wire:model="hero_badge"></div>
                        <div class="kp-spf__field"><label class="form-label">عنوان هیرو *</label><input class="input-kp" wire:model="hero_title"></div>
                        <div class="kp-spf__field"><label class="form-label">زیرعنوان هیرو</label><textarea class="input-kp" rows="2" wire:model="hero_subtitle"></textarea></div>
                        <div class="kp-spf__row">
                            <div class="kp-spf__field"><label class="form-label">متن دکمه هیرو</label><input class="input-kp" wire:model="hero_button_label" placeholder="بیشتر با ما آشنا شوید"></div>
                            <div class="kp-spf__field"><label class="form-label">لینک دکمه هیرو</label><input class="input-kp" dir="ltr" wire:model="hero_button_url" placeholder="#mission"></div>
                        </div>
                        <div class="kp-spf__field"><label class="form-label">عنوان معرفی</label><input class="input-kp" wire:model="intro_title"></div>
                        <div class="kp-spf__field"><label class="form-label">متن معرفی</label><textarea class="input-kp" rows="5" wire:model="intro_body"></textarea></div>
                        <div class="kp-spf__field">
                            <label class="form-label">تصویر معرفی</label>
                            @if ($intro_image)
                                <img src="{{ $intro_image->temporaryUrl() }}" alt="" class="mb-2 h-28 rounded-xl object-cover">
                            @elseif ($existing_intro_image)
                                <img src="{{ asset('storage/'.$existing_intro_image) }}" alt="" class="mb-2 h-28 rounded-xl object-cover">
                            @endif
                            <input type="file" class="text-sm" wire:model="intro_image" accept="image/*">
                            <button type="button" class="mt-1 text-xs text-red-600" wire:click="clearIntroImage">حذف تصویر</button>
                        </div>
                        <div class="kp-spf__field"><label class="form-label">مأموریت</label><textarea class="input-kp" rows="3" wire:model="mission"></textarea></div>
                        <div class="kp-spf__field"><label class="form-label">چشم‌انداز</label><textarea class="input-kp" rows="3" wire:model="vision"></textarea></div>

                        <div class="kp-spf__toggles">
                            <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_stats"><span><strong>نمایش آمار</strong></span></label>
                            <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_values"><span><strong>نمایش ارزش‌ها</strong></span></label>
                            <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_partners"><span><strong>نمایش همکاران</strong></span></label>
                            <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_org_chart"><span><strong>نمایش چارت سازمانی</strong></span></label>
                            <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_timeline"><span><strong>نمایش مسیر رشد</strong></span></label>
                        </div>

                        <div class="kp-spf__row">
                            <div class="kp-spf__field"><label class="form-label">عنوان ارزش‌ها</label><input class="input-kp" wire:model="values_title"></div>
                            <div class="kp-spf__field"><label class="form-label">زیرعنوان ارزش‌ها</label><input class="input-kp" wire:model="values_subtitle"></div>
                        </div>
                        <div class="kp-spf__row">
                            <div class="kp-spf__field"><label class="form-label">عنوان همکاران</label><input class="input-kp" wire:model="partners_title"></div>
                            <div class="kp-spf__field"><label class="form-label">زیرعنوان همکاران</label><input class="input-kp" wire:model="partners_subtitle"></div>
                        </div>
                        <div class="kp-spf__field"><label class="form-label">عنوان چارت سازمانی</label><input class="input-kp" wire:model="org_chart_title"></div>
                        <div class="kp-spf__row">
                            <div class="kp-spf__field"><label class="form-label">عنوان مسیر رشد</label><input class="input-kp" wire:model="timeline_title"></div>
                            <div class="kp-spf__field"><label class="form-label">زیرعنوان مسیر رشد</label><input class="input-kp" wire:model="timeline_subtitle"></div>
                        </div>

                        <button type="button" class="btn-kp-primary" wire:click="saveContent" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveContent"><i class="fas fa-save"></i> ذخیره محتوا</span>
                            <span wire:loading wire:target="saveContent">در حال ذخیره…</span>
                        </button>
                    </div>
                </section>
            @endif

            @if ($tab === 'seo')
                <section class="kp-spf__card">
                    <header class="kp-spf__card-head"><div><h2>سئو و دعوت به اقدام</h2><p>متا و بنر انتهای صفحه</p></div></header>
                    <div class="kp-spf__card-body space-y-3">
                        <label class="kp-spf__toggle"><input type="checkbox" wire:model="show_cta"><span><strong>نمایش CTA انتهای صفحه</strong></span></label>
                        <div class="kp-spf__field"><label class="form-label">عنوان CTA</label><input class="input-kp" wire:model="cta_title"></div>
                        <div class="kp-spf__field"><label class="form-label">متن CTA</label><textarea class="input-kp" rows="3" wire:model="cta_body"></textarea></div>
                        <div class="kp-spf__row">
                            <div class="kp-spf__field"><label class="form-label">متن دکمه</label><input class="input-kp" wire:model="cta_button_label"></div>
                            <div class="kp-spf__field"><label class="form-label">لینک دکمه</label><input class="input-kp" dir="ltr" wire:model="cta_button_url" placeholder="/consultation"></div>
                        </div>
                        <div class="kp-spf__field">
                            <label class="form-label">تصویر پس‌زمینه CTA</label>
                            @if ($cta_image)
                                <img src="{{ $cta_image->temporaryUrl() }}" alt="" class="mb-2 h-28 rounded-xl object-cover">
                            @elseif ($existing_cta_image)
                                <img src="{{ asset('storage/'.$existing_cta_image) }}" alt="" class="mb-2 h-28 rounded-xl object-cover">
                            @endif
                            <input type="file" class="text-sm" wire:model="cta_image" accept="image/*">
                            <button type="button" class="mt-1 text-xs text-red-600" wire:click="clearCtaImage">حذف تصویر</button>
                        </div>
                        <hr class="my-2 border-slate-200">
                        <div class="kp-spf__field"><label class="form-label">Meta Title</label><input class="input-kp" wire:model="meta_title"></div>
                        <div class="kp-spf__field"><label class="form-label">Meta Description</label><textarea class="input-kp" rows="3" wire:model="meta_description" maxlength="500"></textarea></div>
                        <button type="button" class="btn-kp-primary" wire:click="saveContent"><i class="fas fa-save"></i> ذخیره</button>
                    </div>
                </section>
            @endif

            @if (in_array($tab, ['stats','values','partners','team','timeline'], true))
                @php
                    $map = [
                        'stats' => ['type' => 'stat', 'title' => 'آمار شرکت', 'rows' => $stats, 'add' => 'آمار جدید'],
                        'values' => ['type' => 'value', 'title' => 'ارزش‌ها', 'rows' => $values, 'add' => 'ارزش جدید'],
                        'partners' => ['type' => 'partner', 'title' => 'همکاران', 'rows' => $partners, 'add' => 'همکار جدید'],
                        'team' => ['type' => 'team', 'title' => 'اعضای چارت سازمانی', 'rows' => $teamMembers, 'add' => 'عضو جدید'],
                        'timeline' => ['type' => 'milestone', 'title' => 'ایستگاه‌های رشد', 'rows' => $milestones, 'add' => 'ایستگاه جدید'],
                    ][$tab];
                @endphp
                <section class="kp-spf__card">
                    <header class="kp-spf__card-head">
                        <div><h2>{{ $map['title'] }}</h2><p>افزودن، ویرایش و ترتیب نمایش</p></div>
                        <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="openItemForm('{{ $map['type'] }}')"><i class="fas fa-plus"></i> {{ $map['add'] }}</button>
                    </header>
                    <div class="kp-spf__card-body">
                        @if ($map['rows']->isEmpty())
                            <div class="kp-spf__empty"><i class="fas fa-inbox"></i><p>موردی ثبت نشده است.</p></div>
                        @else
                            <div class="kp-table-wrap">
                                <table class="table-kp">
                                    <thead>
                                        <tr>
                                            @if ($tab === 'stats')<th>مقدار</th><th>برچسب</th>@endif
                                            @if ($tab === 'values')<th>عنوان</th><th>توضیح</th>@endif
                                            @if ($tab === 'partners')<th>لوگو</th><th>نام</th><th>وب‌سایت</th>@endif
                                            @if ($tab === 'team')<th>عکس</th><th>نام</th><th>سمت</th><th>سطح</th><th>مدیر</th>@endif
                                            @if ($tab === 'timeline')<th>سال</th><th>عنوان</th>@endif
                                            <th>ترتیب</th><th>وضعیت</th><th class="kp-col-actions">عملیات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($map['rows'] as $row)
                                            <tr wire:key="{{ $map['type'] }}-{{ $row->id }}">
                                                @if ($tab === 'stats')
                                                    <td class="kp-cell-title">{{ $row->value }}</td>
                                                    <td>{{ $row->label }}</td>
                                                @endif
                                                @if ($tab === 'values')
                                                    <td class="kp-cell-title">{{ $row->title }}</td>
                                                    <td class="kp-cell-muted">{{ \Illuminate\Support\Str::limit($row->description, 60) }}</td>
                                                @endif
                                                @if ($tab === 'partners')
                                                    <td>@if($row->logoUrl())<img src="{{ $row->logoUrl() }}" alt="" class="h-10 w-10 rounded object-contain bg-slate-50">@else—@endif</td>
                                                    <td class="kp-cell-title">{{ $row->name }}</td>
                                                    <td class="kp-cell-muted" dir="ltr">{{ $row->website_url ?: '—' }}</td>
                                                @endif
                                                @if ($tab === 'team')
                                                    <td>@if($row->photoUrl())<img src="{{ $row->photoUrl() }}" alt="" class="h-10 w-10 rounded-full object-cover">@else<span class="text-slate-300"><i class="fas fa-user"></i></span>@endif</td>
                                                    <td class="kp-cell-title">{{ $row->name }}</td>
                                                    <td>{{ $row->role_title }}</td>
                                                    <td>{{ $row->level }}</td>
                                                    <td class="kp-cell-muted">{{ optional($teamMembers->firstWhere('id', $row->parent_id))->name ?? '—' }}</td>
                                                @endif
                                                @if ($tab === 'timeline')
                                                    <td class="kp-cell-title">{{ $row->year_label }}</td>
                                                    <td>{{ $row->title }}</td>
                                                @endif
                                                <td class="kp-cell-num">{{ $row->sort_order }}</td>
                                                <td><span class="badge-kp {{ $row->is_active ? 'badge-kp-active' : 'badge-kp-inactive' }}">{{ $row->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                                                <td class="kp-col-actions">
                                                    <div class="kp-row-actions">
                                                        <button type="button" class="kp-icon-btn kp-icon-btn--edit" wire:click="openItemForm('{{ $map['type'] }}', {{ $row->id }})"><i class="fas fa-pen"></i></button>
                                                        <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteItem('{{ $map['type'] }}', {{ $row->id }})" wire:confirm="حذف شود؟"><i class="fas fa-trash"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>

    @if ($showItemForm)
        <div class="kp-modal-overlay" wire:click.self="closeItemForm">
            <div class="kp-modal" style="max-width:560px">
                <h5 class="mb-3 font-semibold">{{ $editingItemId ? 'ویرایش' : 'افزودن' }}</h5>
                <div class="space-y-3">
                    @if ($itemType === 'stat')
                        <div><label class="form-label">آیکون (Font Awesome)</label><input class="input-kp" dir="ltr" wire:model="item_icon" placeholder="fas fa-users"></div>
                        <div><label class="form-label">مقدار *</label><input class="input-kp" wire:model="item_value" placeholder="+۱۰۰۰"></div>
                        <div><label class="form-label">برچسب *</label><input class="input-kp" wire:model="item_label"></div>
                    @elseif ($itemType === 'value')
                        <div><label class="form-label">عنوان *</label><input class="input-kp" wire:model="item_title"></div>
                        <div><label class="form-label">توضیح</label><textarea class="input-kp" rows="3" wire:model="item_description"></textarea></div>
                        <div><label class="form-label">آیکون</label><input class="input-kp" dir="ltr" wire:model="item_icon"></div>
                    @elseif ($itemType === 'partner')
                        <div><label class="form-label">نام *</label><input class="input-kp" wire:model="item_name"></div>
                        <div><label class="form-label">وب‌سایت</label><input class="input-kp" dir="ltr" wire:model="item_website"></div>
                        <div><label class="form-label">توضیح کوتاه</label><input class="input-kp" wire:model="item_description"></div>
                        <div>
                            <label class="form-label">لوگو</label>
                            @if ($item_existing_image)<img src="{{ asset('storage/'.$item_existing_image) }}" class="mb-2 h-12 object-contain" alt="">@endif
                            <input type="file" wire:model="item_image" accept="image/*">
                        </div>
                    @elseif ($itemType === 'team')
                        <div><label class="form-label">نام *</label><input class="input-kp" wire:model="item_name"></div>
                        <div><label class="form-label">سمت *</label><input class="input-kp" wire:model="item_role"></div>
                        <div><label class="form-label">واحد سازمانی</label><input class="input-kp" wire:model="item_department" placeholder="مدیریت / فنی / پشتیبانی"></div>
                        <div><label class="form-label">بیوگرافی</label><textarea class="input-kp" rows="3" wire:model="item_bio"></textarea></div>
                        <div class="kp-spf__row">
                            <div><label class="form-label">ایمیل</label><input class="input-kp" dir="ltr" wire:model="item_email"></div>
                            <div><label class="form-label">تلفن</label><input class="input-kp" dir="ltr" wire:model="item_phone"></div>
                        </div>
                        <div class="kp-spf__row">
                            <div><label class="form-label">لینکدین</label><input class="input-kp" dir="ltr" wire:model="item_linkedin" placeholder="https://linkedin.com/in/..."></div>
                            <div><label class="form-label">تلگرام</label><input class="input-kp" dir="ltr" wire:model="item_telegram" placeholder="https://t.me/..."></div>
                        </div>
                        <div><label class="form-label">اینستاگرام</label><input class="input-kp" dir="ltr" wire:model="item_instagram" placeholder="https://instagram.com/..."></div>
                        <div class="kp-spf__row">
                            <div>
                                <label class="form-label">مدیر مستقیم (چارت)</label>
                                <select class="input-kp select-kp" wire:model="item_parent_id">
                                    <option value="">بدون مدیر (سطح بالا)</option>
                                    @foreach ($teamMembers as $m)
                                        @if ($editingItemId !== $m->id)
                                            <option value="{{ $m->id }}">{{ $m->name }} — {{ $m->role_title }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="form-label">سطح چارت (۱ تا ۵)</label><input type="number" min="1" max="5" class="input-kp" wire:model="item_level"></div>
                        </div>
                        <div>
                            <label class="form-label">عکس</label>
                            @if ($item_existing_image)<img src="{{ asset('storage/'.$item_existing_image) }}" class="mb-2 h-14 w-14 rounded-full object-cover" alt="">@endif
                            <input type="file" wire:model="item_image" accept="image/*">
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="item_show_in_chart"><span>نمایش در چارت سازمانی</span></label>
                    @elseif ($itemType === 'milestone')
                        <div><label class="form-label">سال / برچسب زمانی *</label><input class="input-kp" wire:model="item_year" placeholder="۱۳۹۸"></div>
                        <div><label class="form-label">عنوان *</label><input class="input-kp" wire:model="item_title"></div>
                        <div><label class="form-label">توضیح</label><textarea class="input-kp" rows="3" wire:model="item_description"></textarea></div>
                        <div><label class="form-label">آیکون (Font Awesome)</label><input class="input-kp" dir="ltr" wire:model="item_icon" placeholder="fas fa-rocket"></div>
                    @endif

                    <div class="kp-spf__row">
                        <div><label class="form-label">ترتیب</label><input type="number" class="input-kp" wire:model="item_sort" min="0"></div>
                        <label class="flex items-end gap-2 text-sm pb-2"><input type="checkbox" wire:model="item_active"><span>فعال</span></label>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn-kp-secondary" wire:click="closeItemForm">انصراف</button>
                    <button type="button" class="btn-kp-primary" wire:click="saveItem">ذخیره</button>
                </div>
            </div>
        </div>
    @endif
</div>
