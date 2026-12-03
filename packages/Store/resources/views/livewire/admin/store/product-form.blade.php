@php
    use Packages\Store\Models\StoreProduct;

    $tabs = [
        'general' => ['label' => 'عمومی', 'icon' => 'fas fa-info-circle', 'hint' => 'نام، دسته و توضیحات'],
        'pricing' => ['label' => 'قیمت‌گذاری', 'icon' => 'fas fa-tags', 'hint' => 'قیمت عادی و فروش ویژه'],
        'inventory' => ['label' => 'موجودی', 'icon' => 'fas fa-warehouse', 'hint' => 'انبار و آستانه هشدار'],
        'attributes' => ['label' => 'ویژگی‌ها', 'icon' => 'fas fa-list-ul', 'hint' => 'مشخصات فنی قابل فیلتر'],
        'variations' => ['label' => 'تنوع‌ها', 'icon' => 'fas fa-layer-group', 'hint' => 'SKU و موجودی تنوع'],
        'images' => ['label' => 'تصاویر', 'icon' => 'fas fa-images', 'hint' => 'گالری و تصویر اصلی'],
        'seo' => ['label' => 'سئو', 'icon' => 'fas fa-search', 'hint' => 'عنوان و توضیحات متا'],
    ];

    $flatCategories = [];
    foreach ($categoryTree as $root) {
        $flatCategories[$root['id']] = $root['name'];
        foreach ($root['children'] ?? [] as $child) {
            $flatCategories[$child['id']] = $root['name'].' / '.$child['name'];
        }
    }

    $publishLabels = [
        StoreProduct::PUBLISH_DRAFT => 'پیش‌نویس',
        StoreProduct::PUBLISH_PUBLISHED => 'منتشرشده',
        StoreProduct::PUBLISH_DISABLED => 'غیرفعال',
    ];

    $effectivePrice = ($salePrice !== '' && (float) $salePrice > 0 && (float) $salePrice < (float) $regularPrice)
        ? (float) $salePrice
        : (float) $regularPrice;
@endphp

@section('title', ($productId ? 'ویرایش محصول' : 'افزودن محصول').' | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-spf">
    <nav class="kp-spf__crumb" aria-label="مسیر">
        <a href="{{ route('store.dashboard') }}">سخت‌افزار</a>
        <span class="sep">/</span>
        <a href="{{ route('store.products') }}">محصولات</a>
        <span class="sep">/</span>
        <span class="current">{{ $productId ? ($name ?: 'ویرایش') : 'محصول جدید' }}</span>
    </nav>

    <header class="kp-spf__header">
        <div class="kp-spf__header-main">
            <div class="kp-spf__eyebrow">
                <i class="fas fa-microchip"></i>
                {{ $productId ? 'ویرایش محصول سخت‌افزار' : 'ایجاد محصول سخت‌افزار' }}
            </div>
            <h1 class="kp-spf__title">{{ $name !== '' ? $name : 'محصول جدید بدون عنوان' }}</h1>
            <p class="kp-spf__sub">هر بخش را جدا تکمیل کنید؛ ذخیره نهایی همه تغییرات را ثبت می‌کند.</p>
        </div>
        <div class="kp-spf__header-actions">
            @if ($productId && $publishStatus === StoreProduct::PUBLISH_PUBLISHED && $product?->slug)
                <a href="{{ route('shop.product', $product->slug) }}" target="_blank" class="btn-kp-ghost btn-kp-sm">
                    <i class="fas fa-external-link-alt"></i> مشاهده در سخت‌افزار
                </a>
            @endif
            <a href="{{ route('store.products') }}" class="btn-kp-ghost btn-kp-sm">بازگشت</a>
        </div>
    </header>

    @include('livewire.admin.store.partials.flash')
    @if ($errors->any())
        <div class="kp-flash-item error mb-3" role="alert">
            <strong>لطفاً این موارد را اصلاح کنید:</strong>
            <ul class="mb-0 mt-1" style="padding-inline-start:1.1rem">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="kp-spf__layout">
        <aside class="kp-spf__nav" aria-label="بخش‌های فرم">
            @foreach ($tabs as $key => $meta)
                <button
                    type="button"
                    class="kp-spf__nav-item {{ $tab === $key ? 'is-active' : '' }}"
                    wire:click="$set('tab', '{{ $key }}')"
                >
                    <span class="kp-spf__nav-icon"><i class="{{ $meta['icon'] }}"></i></span>
                    <span class="kp-spf__nav-text">
                        <strong>{{ $meta['label'] }}</strong>
                        <small>{{ $meta['hint'] }}</small>
                    </span>
                </button>
            @endforeach
        </aside>

        <div class="kp-spf__main">
            <section class="kp-spf__card" wire:key="tab-{{ $tab }}">
                <header class="kp-spf__card-head">
                    <div>
                        <h2>{{ $tabs[$tab]['label'] }}</h2>
                        <p>{{ $tabs[$tab]['hint'] }}</p>
                    </div>
                    <span class="kp-spf__step">{{ array_search($tab, array_keys($tabs), true) + 1 }} / {{ count($tabs) }}</span>
                </header>

                <div class="kp-spf__card-body">
                    @if ($tab === 'general')
                        <div class="kp-spf__field">
                            <label class="form-label">عنوان محصول <span class="req">*</span></label>
                            <input class="input-kp @error('name') field-error @enderror" wire:model.live.debounce.400ms="name" placeholder="مثال: لپ‌تاپ ایسوس TUF F15">
                            @error('name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div class="kp-spf__row">
                            <div class="kp-spf__field">
                                <label class="form-label">نامک (Slug)</label>
                                <input class="input-kp" wire:model="slug" dir="ltr" placeholder="asus-tuf-f15">
                                <p class="form-hint">اگر خالی بماند از عنوان ساخته می‌شود.</p>
                            </div>
                            <div class="kp-spf__field">
                                <label class="form-label">برند</label>
                                <select class="input-kp select-kp" wire:model="brandId">
                                    <option value="">بدون برند</option>
                                    @foreach ($brands as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="kp-spf__row">
                            <div class="kp-spf__field">
                                <label class="form-label">کد کالا (SKU)</label>
                                <input class="input-kp" wire:model="sku" dir="ltr" placeholder="ST-ASUS-001">
                            </div>
                            <div class="kp-spf__field">
                                <label class="form-label">بارکد</label>
                                <input class="input-kp" wire:model="barcode" dir="ltr" placeholder="اختیاری">
                            </div>
                        </div>

                        <div class="kp-spf__field">
                            <label class="form-label">دسته‌بندی‌ها</label>
                            <div class="kp-spf__checks">
                                @forelse ($categoryTree as $root)
                                    <label class="kp-spf__check">
                                        <input type="checkbox" value="{{ $root['id'] }}" wire:model.live="categoryIds">
                                        <span>{{ $root['name'] }}</span>
                                    </label>
                                    @foreach ($root['children'] ?? [] as $child)
                                        <label class="kp-spf__check is-child">
                                            <input type="checkbox" value="{{ $child['id'] }}" wire:model.live="categoryIds">
                                            <span>{{ $child['name'] }}</span>
                                        </label>
                                    @endforeach
                                @empty
                                    <p class="form-hint mb-0">هنوز دسته‌ای تعریف نشده — از منوی دسته‌بندی‌ها بسازید.</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="kp-spf__row">
                            <div class="kp-spf__field">
                                <label class="form-label">دسته اصلی</label>
                                <select class="input-kp select-kp" wire:model="primaryCategoryId">
                                    <option value="">انتخاب کنید</option>
                                    @foreach ($categoryIds as $cid)
                                        <option value="{{ $cid }}">{{ $flatCategories[(int) $cid] ?? ('#'.$cid) }}</option>
                                    @endforeach
                                </select>
                                <p class="form-hint">برای مسیر سخت‌افزار و فیلتر اصلی استفاده می‌شود.</p>
                            </div>
                            <div class="kp-spf__field">
                                <label class="form-label">وضعیت انتشار</label>
                                <select class="input-kp select-kp" wire:model.live="publishStatus">
                                    @foreach ($publishLabels as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="kp-spf__field">
                            <label class="form-label">توضیح کوتاه</label>
                            <textarea class="input-kp" wire:model="shortDescription" rows="2" placeholder="یک یا دو جمله برای کارت محصول"></textarea>
                        </div>

                        <div class="kp-spf__field">
                            <label class="form-label">توضیحات کامل</label>
                            <p class="form-hint mb-2">ویرایشگر متن غنی برای تیتر، لیست، جدول، تصویر، لینک و کد HTML</p>
                            <livewire:components.ck-editor :model="'description'" :value="$description" :key="'store-desc-'.($productId ?? 'new')" />
                        </div>

                        <div class="kp-spf__toggles">
                            <label class="kp-spf__toggle">
                                <input type="checkbox" wire:model.live="showInShop">
                                <span>
                                    <strong>نمایش در سخت‌افزار</strong>
                                    <small>در `/shop` قابل مشاهده باشد</small>
                                </span>
                            </label>
                            <label class="kp-spf__toggle">
                                <input type="checkbox" wire:model.live="isFeatured">
                                <span>
                                    <strong>محصول ویژه</strong>
                                    <small>برجسته‌سازی در لیست</small>
                                </span>
                            </label>
                        </div>
                    @endif

                    @if ($tab === 'pricing')
                        <div class="kp-spf__field">
                            <label class="form-label">قیمت عادی (تومان) <span class="req">*</span></label>
                            <div class="kp-spf__money">
                                <input class="input-kp" wire:model.live.debounce.300ms="regularPrice" inputmode="decimal" placeholder="0">
                                <span>تومان</span>
                            </div>
                        </div>
                        <div class="kp-spf__field">
                            <label class="form-label">قیمت فروش ویژه</label>
                            <div class="kp-spf__money">
                                <input class="input-kp" wire:model.live.debounce.300ms="salePrice" inputmode="decimal" placeholder="خالی = بدون تخفیف">
                                <span>تومان</span>
                            </div>
                            <p class="form-hint">باید کمتر از قیمت عادی باشد.</p>
                        </div>
                        <div class="kp-spf__row">
                            <div class="kp-spf__field">
                                <label class="form-label">شروع فروش ویژه</label>
                                <input type="datetime-local" class="input-kp" wire:model="saleStartsAt">
                            </div>
                            <div class="kp-spf__field">
                                <label class="form-label">پایان فروش ویژه</label>
                                <input type="datetime-local" class="input-kp" wire:model="saleEndsAt">
                            </div>
                        </div>
                        <div class="kp-spf__preview">
                            <span>قیمت نمایشی فعلی</span>
                            <strong>{{ number_format($effectivePrice) }} تومان</strong>
                        </div>
                    @endif

                    @if ($tab === 'inventory')
                        <label class="kp-spf__toggle mb-3">
                            <input type="checkbox" wire:model.live="manageStock">
                            <span>
                                <strong>مدیریت موجودی فعال</strong>
                                <small>موجودی از انبار کسر و رزرو می‌شود</small>
                            </span>
                        </label>

                        <div class="kp-spf__row" @if (! $manageStock) style="opacity:.55;pointer-events:none" @endif>
                            <div class="kp-spf__field">
                                <label class="form-label">تعداد موجودی</label>
                                <input class="input-kp" wire:model.live="stockQty" inputmode="numeric">
                            </div>
                            <div class="kp-spf__field">
                                <label class="form-label">وضعیت موجودی</label>
                                <select class="input-kp select-kp" wire:model="stockStatus">
                                    <option value="in_stock">موجود</option>
                                    <option value="out_of_stock">ناموجود</option>
                                    <option value="on_backorder">پیش‌سفارش</option>
                                </select>
                            </div>
                        </div>

                        <div class="kp-spf__row">
                            <div class="kp-spf__field">
                                <label class="form-label">آستانه هشدار کم‌موجودی</label>
                                <input class="input-kp" wire:model="lowStockThreshold" inputmode="numeric">
                            </div>
                            <div class="kp-spf__field" style="justify-content:end">
                                <label class="kp-spf__toggle" style="margin-top:1.6rem">
                                    <input type="checkbox" wire:model="allowBackorder">
                                    <span>
                                        <strong>اجازه پیش‌سفارش</strong>
                                        <small>خرید حتی با موجودی صفر</small>
                                    </span>
                                </label>
                            </div>
                        </div>
                    @endif

                    @if ($tab === 'attributes')
                        <div class="kp-spf__section-tools">
                            <p class="form-hint mb-0">ویژگی‌هایی مثل رم و ظرفیت برای فیلتر سخت‌افزار.</p>
                            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="addAttributeRow">
                                <i class="fas fa-plus"></i> افزودن ویژگی
                            </button>
                        </div>

                        @forelse ($attributeRows as $i => $row)
                            <div class="kp-spf__attr" wire:key="attr-row-{{ $i }}">
                                <div class="kp-spf__attr-head">
                                    <strong>ویژگی {{ $i + 1 }}</strong>
                                    <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="removeAttributeRow({{ $i }})" title="حذف" aria-label="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <div class="kp-spf__row">
                                    <div class="kp-spf__field">
                                        <label class="form-label">ویژگی</label>
                                        <select class="input-kp select-kp" wire:model.live="attributeRows.{{ $i }}.attribute_id">
                                            <option value="">انتخاب کنید</option>
                                            @foreach ($attributes as $attr)
                                                <option value="{{ $attr->id }}">{{ $attr->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="kp-spf__field">
                                        <label class="form-label">مقدار</label>
                                        @php $selected = $attributes->firstWhere('id', (int) ($row['attribute_id'] ?? 0)); @endphp
                                        @if ($selected && in_array($selected->type, ['select', 'multi_select'], true))
                                            <select class="input-kp select-kp" wire:model="attributeRows.{{ $i }}.attribute_value_id">
                                                <option value="">انتخاب مقدار</option>
                                                @foreach ($selected->values as $val)
                                                    <option value="{{ $val->id }}">{{ $val->value }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input class="input-kp" wire:model="attributeRows.{{ $i }}.custom_value" placeholder="مقدار سفارشی">
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="kp-spf__empty">
                                <i class="fas fa-list-ul"></i>
                                <p>هنوز ویژگی‌ای اضافه نشده.</p>
                                <button type="button" class="btn-kp-primary btn-kp-sm" wire:click="addAttributeRow">اولین ویژگی</button>
                            </div>
                        @endforelse
                    @endif

                    @if ($tab === 'variations')
                        @if (! $productId)
                            <div class="kp-spf__empty">
                                <i class="fas fa-floppy-disk"></i>
                                <p>برای تعریف تنوع، ابتدا محصول را یک‌بار ذخیره کنید.</p>
                                <button type="button" class="btn-kp-primary btn-kp-sm" x-data @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire); await $wire.save()">ذخیره و ادامه</button>
                            </div>
                        @else
                            <div class="kp-spf__var-form">
                                <div class="kp-spf__field"><label class="form-label">برچسب</label><input class="input-kp" wire:model="variationLabel" placeholder="مثلاً ۱۶GB"></div>
                                <div class="kp-spf__field"><label class="form-label">SKU</label><input class="input-kp" wire:model="variationSku" dir="ltr"></div>
                                <div class="kp-spf__field"><label class="form-label">قیمت</label><input class="input-kp" wire:model="variationPrice"></div>
                                <div class="kp-spf__field"><label class="form-label">ویژه</label><input class="input-kp" wire:model="variationSalePrice"></div>
                                <div class="kp-spf__field"><label class="form-label">موجودی</label><input class="input-kp" wire:model="variationStock"></div>
                                <div class="kp-spf__field kp-spf__field--action">
                                    <button type="button" class="btn-kp-primary w-100" wire:click="saveVariation">افزودن تنوع</button>
                                </div>
                            </div>

                            <div class="kp-table-wrap mt-3">
                                <table class="table-kp">
                                    <thead>
                                        <tr><th>برچسب</th><th>SKU</th><th>قیمت</th><th>موجودی</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($variations as $v)
                                            <tr>
                                                <td style="font-weight:600">{{ $v->label }}</td>
                                                <td dir="ltr">{{ $v->sku }}</td>
                                                <td>{{ number_format((float) $v->price) }}</td>
                                                <td>{{ $v->stock_qty }}</td>
                                                <td>
                                                    <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="deleteVariation({{ $v->id }})" wire:confirm="حذف این تنوع؟" title="حذف" aria-label="حذف">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center text-muted py-4">تنوعی ثبت نشده.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif

                    @if ($tab === 'images')
                        @if (! $productId)
                            <div class="kp-spf__empty">
                                <i class="fas fa-images"></i>
                                <p>پس از ذخیره اولیه می‌توانید تصاویر را آپلود کنید.</p>
                                <button type="button" class="btn-kp-primary btn-kp-sm" x-data @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire); await $wire.save()">ذخیره و ادامه</button>
                            </div>
                        @else
                            <div class="kp-spf__upload">
                                <label class="form-label">آپلود تصاویر</label>
                                <input type="file" class="input-kp" wire:model="gallery" multiple accept="image/*">
                                <p class="form-hint">JPG/PNG — پس از انتخاب، با دکمه ذخیره محصول روی دیسک ثبت می‌شوند.</p>
                                <div wire:loading wire:target="gallery" class="form-hint">در حال آماده‌سازی فایل‌ها…</div>
                            </div>

                            <div class="kp-spf__gallery">
                                @forelse ($product?->images ?? [] as $img)
                                    <article class="kp-spf__thumb" wire:key="img-{{ $img->id }}">
                                        <img src="{{ asset('storage/'.$img->path) }}" alt="">
                                        <div class="kp-spf__thumb-actions">
                                            @if ($img->is_primary)
                                                <span class="badge-kp badge-kp-success">اصلی</span>
                                            @else
                                                <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="makePrimary({{ $img->id }})">اصلی</button>
                                            @endif
                                            <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="deleteImage({{ $img->id }})" wire:confirm="حذف تصویر؟">حذف</button>
                                        </div>
                                    </article>
                                @empty
                                    <div class="kp-spf__empty" style="grid-column:1/-1">
                                        <i class="fas fa-camera"></i>
                                        <p>هنوز تصویری آپلود نشده.</p>
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    @endif

                    @if ($tab === 'seo')
                        <div class="kp-spf__field">
                            <label class="form-label">عنوان سئو</label>
                            <input class="input-kp" wire:model.live.debounce.300ms="metaTitle" placeholder="عنوان نمایشی در نتایج جستجو">
                        </div>
                        <div class="kp-spf__field">
                            <label class="form-label">توضیحات متا</label>
                            <textarea class="input-kp" wire:model.live.debounce.300ms="metaDescription" rows="3" placeholder="۱۵۰ تا ۱۶۰ کاراکتر"></textarea>
                        </div>
                        <div class="kp-spf__field">
                            <label class="form-label">Canonical URL</label>
                            <input class="input-kp" wire:model="canonicalUrl" dir="ltr" placeholder="https://...">
                        </div>
                        <div class="kp-spf__seo-preview">
                            <div class="kp-spf__seo-url">{{ $canonicalUrl !== '' ? $canonicalUrl : url('/shop/'.($slug !== '' ? $slug : 'product-slug')) }}</div>
                            <div class="kp-spf__seo-title">{{ $metaTitle !== '' ? $metaTitle : ($name !== '' ? $name : 'عنوان محصول') }}</div>
                            <div class="kp-spf__seo-desc">{{ $metaDescription !== '' ? $metaDescription : 'توضیحات متا اینجا نمایش داده می‌شود.' }}</div>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <aside class="kp-spf__summary">
            <div class="kp-spf__summary-card">
                <h3>خلاصه سریع</h3>
                <dl>
                    <div>
                        <dt>انتشار</dt>
                        <dd>
                            <span class="badge-kp {{ $publishStatus === 'published' ? 'badge-kp-success' : ($publishStatus === 'disabled' ? 'badge-kp-inactive' : 'badge-kp-warning') }}">
                                {{ $publishLabels[$publishStatus] ?? $publishStatus }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>قیمت</dt>
                        <dd>{{ number_format($effectivePrice) }} تومان</dd>
                    </div>
                    <div>
                        <dt>موجودی</dt>
                        <dd>{{ $manageStock ? number_format((int) $stockQty).' عدد' : 'بدون مدیریت' }}</dd>
                    </div>
                    <div>
                        <dt>سخت‌افزار</dt>
                        <dd>{{ $showInShop ? 'نمایش داده می‌شود' : 'مخفی' }}</dd>
                    </div>
                    <div>
                        <dt>دسته‌ها</dt>
                        <dd>{{ count($categoryIds) }} انتخاب‌شده</dd>
                    </div>
                </dl>

                <div class="kp-spf__summary-actions">
                    <button
                        type="button"
                        class="btn-kp-primary w-100"
                        wire:loading.attr="disabled"
                        x-data
                        @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire); await $wire.save()"
                    >
                        <span wire:loading.remove wire:target="save"><i class="fas fa-save"></i> ذخیره محصول</span>
                        <span wire:loading wire:target="save">در حال ذخیره…</span>
                    </button>
                    <a href="{{ route('store.products') }}" class="btn-kp-ghost w-100">انصراف</a>
                </div>
            </div>
        </aside>
    </div>

    <div class="kp-spf__sticky">
        <div class="kp-spf__sticky-inner">
            <div class="kp-spf__sticky-meta">
                <strong>{{ $name !== '' ? $name : 'محصول جدید' }}</strong>
                <span>{{ $tabs[$tab]['label'] }} · {{ $publishLabels[$publishStatus] ?? $publishStatus }}</span>
            </div>
            <div class="kp-spf__sticky-actions">
                <a href="{{ route('store.products') }}" class="btn-kp-ghost">انصراف</a>
                <button
                    type="button"
                    class="btn-kp-primary"
                    wire:loading.attr="disabled"
                    x-data
                    @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire); await $wire.save()"
                >
                    <span wire:loading.remove wire:target="save">ذخیره محصول</span>
                    <span wire:loading wire:target="save">در حال ذخیره…</span>
                </button>
            </div>
        </div>
    </div>
</div>

@script
<script>
    const syncDescription = ({ model, value }) => {
        if (model === 'description') {
            $wire.set('description', value ?? '');
        }
    };

    $wire.on('rich-editor-updated', syncDescription);
    $wire.on('ckeditor-updated', syncDescription);
</script>
@endscript
