@section('title', 'موجودی سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">موجودی انبار</h4></div></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif

    <div class="border rounded-3 bg-white p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">محصول</label>
                <select class="form-control" wire:model="productId">
                    <option value="">انتخاب</option>
                    @foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">تعداد</label>
                <input class="form-control" wire:model="qty">
            </div>
            <div class="col-md-3">
                <label class="form-label">عملیات</label>
                <select class="form-control" wire:model="mode">
                    <option value="set">تنظیم موجودی</option>
                    <option value="receive">ورود انبار</option>
                </select>
            </div>
            <div class="col-md-3"><button class="btn-kp-primary w-100" wire:click="save">اعمال</button></div>
        </div>
    </div>

    @if($lowStock->isNotEmpty())
        <div class="alert alert-warning mb-3">
            <strong>هشدار کم‌موجودی:</strong>
            {{ $lowStock->pluck('name')->join('، ') }}
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="border rounded-3 bg-white p-3">
                <h5>موجودی فعلی</h5>
                <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>محصول</th><th>روی دست</th><th>رزرو</th><th>قابل فروش</th></tr></thead><tbody>
                    @forelse($stocks as $s)
                        <tr>
                            <td>{{ $s->product?->name }}</td>
                            <td>{{ $s->quantity_on_hand }}</td>
                            <td>{{ $s->quantity_reserved }}</td>
                            <td>{{ $s->sellable() }}</td>
                        </tr>
                    @empty<tr><td colspan="4">رکوردی نیست.</td></tr>@endforelse
                </tbody></table></div>
                {{ $stocks->links() }}
            </div>
        </div>
        <div class="col-lg-5">
            <div class="border rounded-3 bg-white p-3">
                <h5>آخرین حرکات</h5>
                <ul class="list-unstyled mb-0">
                    @forelse($movements as $m)
                        <li class="border-bottom py-2 small">
                            {{ $m->product?->name }} — {{ $m->movement_type }} —
                            <span dir="ltr">{{ $m->quantity_delta }}</span>
                        </li>
                    @empty<li>حرکتی ثبت نشده.</li>@endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
