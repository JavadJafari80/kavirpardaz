@section('title', 'محصولات سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

@php
    $stockLabels = [
        'in_stock' => ['badge-kp-success', 'موجود'],
        'out_of_stock' => ['badge-kp-danger', 'ناموجود'],
        'on_backorder' => ['badge-kp-warning', 'پیش‌سفارش'],
    ];
@endphp

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'محصولات', 'crumb' => 'محصولات'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">محصولات سخت‌افزار</h4>
                <p class="kp-page-subtitle">مدیریت کاتالوگ سخت‌افزار مستقل از نرم‌افزار</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn-kp-ghost" wire:click="exportCsv">
                    <i class="fas fa-file-csv"></i> خروجی CSV
                </button>
                <a href="{{ route('store.products.create') }}" class="btn-kp-primary">
                    <i class="fas fa-plus"></i> محصول جدید
                </a>
            </div>
        </div>

        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="نام، SKU، نامک...">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">برند</label>
                    <select class="w-full input-kp select-kp" wire:model.live="brandId">
                        <option value="">همه برندها</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">دسته‌بندی</label>
                    <select class="w-full input-kp select-kp" wire:model.live="categoryId">
                        <option value="">همه دسته‌ها</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت انتشار</label>
                    <select class="w-full input-kp select-kp" wire:model.live="publish">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="draft">پیش‌نویس</option>
                        <option value="published">منتشرشده</option>
                        <option value="disabled">غیرفعال</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-kp-text-600 mb-2">
                        <input type="checkbox" wire:model.live="onSale" class="rounded border-slate-300">
                        فقط تخفیف‌دار
                    </label>
                </div>
            </div>

            <div class="kp-table-toolbar mb-3">
                <span class="kp-table-count">{{ $products->total() }} محصول</span>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="bulkDisable" @disabled(empty($selected))>
                        <i class="fas fa-ban"></i> غیرفعال گروهی
                    </button>
                    <button type="button" class="btn-kp-ghost btn-kp-sm" style="color:var(--kp-danger,#B84B42)" wire:click="bulkDelete" wire:confirm="حذف گروهی انجام شود؟" @disabled(empty($selected))>
                        <i class="fas fa-trash"></i> حذف گروهی
                    </button>
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-box-open empty-icon"></i>
                    <h3>محصولی یافت نشد</h3>
                    <p>فیلترها را تغییر دهید یا محصول جدیدی ایجاد کنید.</p>
                    <a href="{{ route('store.products.create') }}" class="btn-kp-primary btn-kp-sm mt-2">
                        <i class="fas fa-plus"></i> محصول جدید
                    </a>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th style="width:44px;"></th>
                                <th>محصول</th>
                                <th style="width:120px;">SKU</th>
                                <th style="width:120px;">برند</th>
                                <th style="width:140px;">قیمت</th>
                                <th style="width:140px;">موجودی</th>
                                <th style="width:110px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $p)
                                @php
                                    $pub = match ($p->publish_status) {
                                        'published' => ['badge-kp-success', 'منتشرشده'],
                                        'disabled' => ['badge-kp-inactive', 'غیرفعال'],
                                        default => ['badge-kp-warning', 'پیش‌نویس'],
                                    };
                                    $stock = $stockLabels[$p->stock_status] ?? ['badge-kp-neutral', $p->stock_status];
                                @endphp
                                <tr wire:key="store-product-{{ $p->id }}">
                                    <td>
                                        <input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" aria-label="انتخاب {{ $p->name }}">
                                    </td>
                                    <td>
                                        <div class="kp-product-cell">
                                            <div class="kp-product-thumb">
                                                @if ($p->primaryImage)
                                                    <img src="{{ asset('storage/'.$p->primaryImage->path) }}" alt="" loading="lazy">
                                                @else
                                                    <i class="fas fa-microchip"></i>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <div class="kp-cell-title kp-cell-truncate">{{ $p->name }}</div>
                                                <span class="kp-cell-sub">{{ $p->slug }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="kp-cell-muted"><span dir="ltr">{{ $p->sku ?: '—' }}</span></td>
                                    <td class="kp-cell-muted">{{ $p->brand?->name ?: '—' }}</td>
                                    <td>
                                        @if ($p->saleIsActive())
                                            <span class="price-kp-crossed d-block" style="font-size:.78rem">{{ number_format((float) $p->regular_price) }}</span>
                                            <span class="price-kp price-kp-gold" style="font-size:.95rem">{{ number_format((float) $p->sale_price) }}</span>
                                            <small class="kp-cell-muted">تومان</small>
                                        @else
                                            <span class="kp-cell-num">{{ number_format((float) $p->regular_price) }} <small>تومان</small></span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="kp-stock">
                                            <span class="kp-stock__qty">{{ $p->stock_qty }}</span>
                                            <span class="badge-kp {{ $stock[0] }}">{{ $stock[1] }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-kp {{ $pub[0] }}">{{ $pub[1] }}</span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <a class="kp-icon-btn kp-icon-btn--edit" href="{{ route('store.products.edit', $p) }}" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--copy" wire:click="duplicate({{ $p->id }})" title="کپی" aria-label="کپی">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            @if ($p->publish_status === 'published' && $p->slug)
                                                <a class="kp-icon-btn kp-icon-btn--view" target="_blank" rel="noopener" href="{{ route('shop.product', $p->slug) }}" title="مشاهده در سایت" aria-label="مشاهده">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endif
                                            <button type="button" class="kp-icon-btn kp-icon-btn--delete" wire:click="delete({{ $p->id }})" wire:confirm="حذف/آرشیو «{{ $p->name }}» انجام شود؟" title="حذف" aria-label="حذف">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
