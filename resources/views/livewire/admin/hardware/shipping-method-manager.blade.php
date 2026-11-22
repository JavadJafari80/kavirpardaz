@section('title', 'روش‌های ارسال')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">روش‌های ارسال</h4></div>
        <button class="btn-kp-primary" wire:click="openForm()">روش جدید</button></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>نام</th><th>کد</th><th>نوع</th><th>پایه</th><th>فعال</th><th></th></tr></thead><tbody>
        @forelse($methods as $m)
            <tr>
                <td>{{ $m->name }}</td><td>{{ $m->code }}</td><td>{{ $m->type }}</td>
                <td>{{ number_format((float)$m->base_price) }}</td>
                <td>{{ $m->is_active ? 'بله' : 'خیر' }}</td>
                <td>
                    <button class="kp-icon-btn" wire:click="openForm({{ $m->id }})"><i class="fas fa-pen"></i></button>
                    <button class="kp-icon-btn" wire:click="delete({{ $m->id }})" wire:confirm="حذف؟"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        @empty<tr><td colspan="6">روشی ثبت نشده.</td></tr>@endforelse
    </tbody></table></div>
</div>
@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm"><div class="kp-modal"><div class="kp-modal-header"><h5>{{ $editingId?'ویرایش':'روش ارسال' }}</h5><button wire:click="closeForm">&times;</button></div>
<div class="kp-modal-body">
    <input class="form-control mb-2" wire:model="name" placeholder="نام">
    <input class="form-control mb-2" wire:model="code" placeholder="کد">
    <select class="form-control mb-2" wire:model="type"><option value="courier">پیک</option><option value="post">پست</option><option value="pickup">حضوری</option></select>
    <input class="form-control mb-2" wire:model="basePrice" placeholder="هزینه پایه">
    <input class="form-control mb-2" wire:model="pricePerKg" placeholder="هزینه هر کیلو">
    <label><input type="checkbox" wire:model="isActive"> فعال</label>
</div>
<div class="kp-modal-footer"><button class="btn-kp-primary" wire:click="save">ذخیره</button></div></div></div>
@endif
