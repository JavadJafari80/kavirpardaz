@section('title', 'محصولات سخت‌افزار')

<div class="p-4">
    <div class="kp-page-header">
        <div><h4 class="kp-page-title">محصولات سخت‌افزار</h4></div>
        <div class="d-flex gap-2">
            <a href="{{ route('hardware.products.create') }}" class="btn-kp-primary">افزودن محصول</a>
            <button class="btn-kp-ghost" wire:click="exportCsv">خروجی CSV</button>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-3"><input class="form-control" wire:model.live.debounce.300ms="search" placeholder="جستجو"></div>
        <div class="col-md-2">
            <select class="form-control" wire:model.live="brandId"><option value="">همه برندها</option>
                @foreach($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-control" wire:model.live="categoryId"><option value="">همه دسته‌ها</option>
                @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-control" wire:model.live="publish">
                <option value="">همه وضعیت‌ها</option>
                <option value="draft">پیش‌نویس</option>
                <option value="published">منتشرشده</option>
                <option value="disabled">غیرفعال</option>
            </select>
        </div>
        <div class="col-md-2"><label class="mt-2"><input type="checkbox" wire:model.live="onSale"> تخفیف‌دار</label></div>
    </div>

    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif

    <div class="mb-2 d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary" wire:click="bulkDisable">غیرفعال گروهی</button>
        <button class="btn btn-sm btn-outline-danger" wire:click="bulkDelete" wire:confirm="حذف گروهی؟">حذف گروهی</button>
    </div>

    <div class="kp-table-wrap">
        <table class="table-kp">
            <thead>
            <tr>
                <th></th><th>تصویر</th><th>عنوان</th><th>SKU</th><th>برند</th><th>قیمت</th><th>موجودی</th><th>وضعیت</th><th>عملیات</th>
            </tr>
            </thead>
            <tbody>
            @foreach($products as $p)
                <tr>
                    <td><input type="checkbox" value="{{ $p->id }}" wire:model="selected"></td>
                    <td>@if($p->primaryImage)<img src="{{ asset('storage/'.$p->primaryImage->path) }}" width="48" height="48" style="object-fit:cover;border-radius:8px">@endif</td>
                    <td>{{ $p->name }}</td>
                    <td>{{ $p->sku }}</td>
                    <td>{{ $p->brand?->name }}</td>
                    <td>
                        @if($p->saleIsActive())
                            <span class="text-muted text-decoration-line-through">{{ number_format($p->regular_price) }}</span>
                            <strong>{{ number_format($p->sale_price) }}</strong>
                        @else
                            {{ number_format($p->regular_price) }}
                        @endif
                    </td>
                    <td>{{ $p->stock_qty }} / {{ $p->stock_status }}</td>
                    <td>{{ $p->publish_status }}</td>
                    <td class="d-flex gap-1">
                        <a class="kp-icon-btn" href="{{ route('hardware.products.edit', $p) }}"><i class="fas fa-pen"></i></a>
                        <button class="kp-icon-btn" wire:click="duplicate({{ $p->id }})"><i class="fas fa-copy"></i></button>
                        @if($p->publish_status === 'published')
                            <a class="kp-icon-btn" target="_blank" href="{{ route('shop.product', $p->slug) }}"><i class="fas fa-eye"></i></a>
                        @endif
                        <button class="kp-icon-btn" wire:click="delete({{ $p->id }})" wire:confirm="حذف؟"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>
