@section('title', 'کوپن‌های سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">کوپن‌ها</h4></div>
        <button class="btn-kp-primary" wire:click="openForm()">کوپن جدید</button></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>کد</th><th>نوع</th><th>مقدار</th><th>مصرف</th><th>فعال</th><th></th></tr></thead><tbody>
        @forelse($coupons as $c)
            <tr>
                <td dir="ltr">{{ $c->code }}</td>
                <td>{{ $c->type }}</td>
                <td>{{ $c->value }}</td>
                <td>{{ $c->used_count }} / {{ $c->usage_limit ?? '∞' }}</td>
                <td>{{ $c->is_active ? 'بله' : 'خیر' }}</td>
                <td>
                    <button class="kp-icon-btn" wire:click="openForm({{ $c->id }})"><i class="fas fa-pen"></i></button>
                    <button class="kp-icon-btn" wire:click="delete({{ $c->id }})" wire:confirm="حذف؟"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        @empty<tr><td colspan="6">کوپنی نیست.</td></tr>@endforelse
    </tbody></table></div>
</div>
@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm"><div class="kp-modal"><div class="kp-modal-header"><h5>{{ $editingId?'ویرایش':'کوپن جدید' }}</h5><button wire:click="closeForm">&times;</button></div>
<div class="kp-modal-body">
    <input class="form-control mb-2" wire:model="code" placeholder="کد">
    <select class="form-control mb-2" wire:model="type"><option value="percent">درصدی</option><option value="fixed">مبلغی</option></select>
    <input class="form-control mb-2" wire:model="value" placeholder="مقدار">
    <input class="form-control mb-2" wire:model="minOrderAmount" placeholder="حداقل سفارش">
    <input class="form-control mb-2" wire:model="maxDiscountAmount" placeholder="سقف تخفیف">
    <input class="form-control mb-2" wire:model="usageLimit" placeholder="سقف مصرف">
    <div class="mb-2"><x-jalali-picker time class="form-control" wire:model="startsAt" /></div>
    <div class="mb-2"><x-jalali-picker time class="form-control" wire:model="endsAt" /></div>
    <label><input type="checkbox" wire:model="isActive"> فعال</label>
</div>
<div class="kp-modal-footer"><button class="btn-kp-primary" wire:click="save">ذخیره</button></div></div></div>
@endif
