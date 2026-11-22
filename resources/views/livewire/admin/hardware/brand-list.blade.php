@section('title', 'برندها | فروشگاه سخت‌افزار')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">برندها</h4></div>
        <button type="button" wire:click="openForm()" class="btn-kp-primary"><i class="fas fa-plus"></i> برند جدید</button></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    <input type="search" class="form-control mb-3" wire:model.live.debounce.300ms="search" placeholder="جستجوی برند">
    <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>#</th><th>نام</th><th>نامک</th><th>محصولات</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>
    @forelse($brands as $b)
        <tr><td>{{ $b->id }}</td><td>{{ $b->name }}</td><td>{{ $b->slug }}</td><td>{{ $b->products_count }}</td>
        <td>{{ $b->is_active ? 'فعال' : 'غیرفعال' }}</td>
        <td>
            <button class="kp-icon-btn" wire:click="openForm({{ $b->id }})"><i class="fas fa-pen"></i></button>
            <button class="kp-icon-btn" wire:click="delete({{ $b->id }})" wire:confirm="حذف شود؟"><i class="fas fa-trash"></i></button>
        </td></tr>
    @empty<tr><td colspan="6">برندی ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div>
    {{ $brands->links() }}
</div>
@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm"><div class="kp-modal"><div class="kp-modal-header"><h5>{{ $editingId ? 'ویرایش برند' : 'برند جدید' }}</h5><button wire:click="closeForm">&times;</button></div>
<div class="kp-modal-body">
<input class="form-control mb-2" wire:model="name" placeholder="نام"><input class="form-control mb-2" wire:model="slug" placeholder="نامک">
<textarea class="form-control mb-2" wire:model="description" placeholder="توضیحات"></textarea>
<input class="form-control mb-2" wire:model="website" placeholder="وب‌سایت">
<input class="form-control mb-2" type="file" wire:model="logo">
<label class="d-block"><input type="checkbox" wire:model="isActive"> فعال</label>
@error('name')<div class="text-danger">{{ $message }}</div>@enderror
</div>
<div class="kp-modal-footer"><button class="btn-kp-primary" wire:click="save">ذخیره</button></div></div></div>
@endif
