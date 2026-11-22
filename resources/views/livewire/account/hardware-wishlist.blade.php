<!--acc-root-->
<div>
@include('livewire.account.partials.page-head', [
    'title' => 'علاقه‌مندی‌های سخت‌افزار',
    'subtitle' => 'محصولاتی که برای خرید بعدی ذخیره کرده‌اید',
])

<div class="acc-card">
    @if($items->isEmpty())
        <div style="padding:28px 18px;text-align:center;color:#758078">
            <div style="font-size:1.5rem;margin-bottom:.65rem;color:#C8A24A"><i class="far fa-heart"></i></div>
            لیست علاقه‌مندی خالی است.
            <div style="margin-top:12px">
                <a href="{{ route('shop.index') }}" class="acc-btn acc-btn--primary">مشاهده سخت‌افزار</a>
            </div>
        </div>
    @else
        <div style="display:grid;gap:10px;padding:14px 18px">
            @foreach($items as $item)
                <div style="display:flex;align-items:center;gap:12px;padding:10px;border:1px solid #EFF2EF;border-radius:10px">
                    @if($item->product?->primaryImage)
                        <img src="{{ asset('storage/'.$item->product->primaryImage->path) }}" width="56" height="56" alt="" style="object-fit:cover;border-radius:8px">
                    @endif
                    <div style="flex:1;min-width:0">
                        <a href="{{ route('shop.product', $item->product->slug) }}" class="acc-link">{{ $item->product->name }}</a>
                        <div style="font-size:12px;color:#758078">{{ $item->product->brand?->name }}</div>
                    </div>
                    <div style="font-weight:700;white-space:nowrap">{{ number_format((float)$item->product->effectiveUnitPrice()) }}</div>
                    <button type="button" class="acc-btn acc-btn--ghost" wire:click="remove({{ $item->product_id }})">حذف</button>
                </div>
            @endforeach
        </div>
    @endif
</div>
</div>
