@section('title', 'دسته‌بندی سخت‌افزار')

<div class="p-4">
    <div class="kp-page-header">
        <div><h4 class="kp-page-title">دسته‌بندی‌های سخت‌افزار</h4></div>
        <button type="button" class="btn-kp-primary" wire:click="openForm()"><i class="fas fa-plus"></i> دسته جدید</button>
    </div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="kp-flash-item error mb-3">{{ session('error') }}</div>@endif

    <div class="kp-table-wrap">
        <table class="table-kp">
            <thead><tr><th>#</th><th>نام</th><th>نامک</th><th>والد</th><th>وضعیت</th><th>عملیات</th></tr></thead>
            <tbody>
            @php $walk = function ($nodes, $depth = 0) use (&$walk) {
                foreach ($nodes as $cat) {
                    echo '<tr><td>'.$cat['id'].'</td><td>'.str_repeat('— ', $depth).e($cat['name']).'</td><td>'.e($cat['slug']).'</td><td>'.e($cat['parent_id'] ?? '—').'</td><td>'.($cat['is_active'] ? 'فعال' : 'غیرفعال').'</td><td>
                    <button type="button" class="kp-icon-btn" wire:click="openForm('.$cat['id'].')"><i class="fas fa-pen"></i></button>
                    <button type="button" class="kp-icon-btn" wire:click="delete('.$cat['id'].')" wire:confirm="حذف؟"><i class="fas fa-trash"></i></button>
                    </td></tr>';
                    if (!empty($cat['children'])) { $walk($cat['children'], $depth + 1); }
                }
            }; $walk($tree); @endphp
            @if(empty($tree))
                <tr><td colspan="6">دسته‌ای ثبت نشده است.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>

@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm">
    <div class="kp-modal">
        <div class="kp-modal-header"><h5>{{ $editingId ? 'ویرایش دسته' : 'دسته جدید' }}</h5><button type="button" wire:click="closeForm">&times;</button></div>
        <div class="kp-modal-body">
            <input class="form-control mb-2" wire:model="name" placeholder="نام">
            <input class="form-control mb-2" wire:model="slug" placeholder="نامک">
            <select class="form-control mb-2" wire:model="parentId">
                <option value="">بدون والد</option>
                @foreach($flat as $c)
                    @if($editingId !== $c->id)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endif
                @endforeach
            </select>
            <textarea class="form-control mb-2" wire:model="description" placeholder="توضیحات"></textarea>
            <input class="form-control mb-2" wire:model="sortOrder" placeholder="ترتیب">
            <label><input type="checkbox" wire:model="isActive"> فعال</label>
            @error('name')<div class="text-danger">{{ $message }}</div>@enderror
            @error('parent_id')<div class="text-danger">{{ $message }}</div>@enderror
        </div>
        <div class="kp-modal-footer"><button type="button" class="btn-kp-primary" wire:click="save">ذخیره</button></div>
    </div>
</div>
@endif
