@section('title', 'ویژگی‌های سخت‌افزار')

<div class="p-4">
    <div class="kp-page-header">
        <div><h4 class="kp-page-title">ویژگی‌ها</h4></div>
        <button type="button" class="btn-kp-primary" wire:click="openForm()">ویژگی جدید</button>
    </div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif

    <div class="kp-table-wrap">
        <table class="table-kp">
            <thead><tr><th>نام</th><th>نوع</th><th>مقادیر</th><th>وضعیت</th><th>عملیات</th></tr></thead>
            <tbody>
            @foreach($attributes as $attr)
                <tr>
                    <td>{{ $attr->name }}</td>
                    <td>{{ $types[$attr->type] ?? $attr->type }}</td>
                    <td>{{ $attr->values->count() }}</td>
                    <td>{{ $attr->is_active ? 'فعال' : 'غیرفعال' }}</td>
                    <td>
                        <button class="kp-icon-btn" wire:click="manageValues({{ $attr->id }})"><i class="fas fa-list"></i></button>
                        <button class="kp-icon-btn" wire:click="openForm({{ $attr->id }})"><i class="fas fa-pen"></i></button>
                        <button class="kp-icon-btn" wire:click="delete({{ $attr->id }})" wire:confirm="حذف؟"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@if($showForm)
<div class="kp-modal-overlay" wire:click.self="closeForm"><div class="kp-modal">
    <div class="kp-modal-header"><h5>ویژگی</h5><button wire:click="closeForm">&times;</button></div>
    <div class="kp-modal-body">
        <input class="form-control mb-2" wire:model="name" placeholder="نام">
        <input class="form-control mb-2" wire:model="slug" placeholder="نامک">
        <select class="form-control mb-2" wire:model="type">
            @foreach($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
        <select class="form-control mb-2" wire:model="categoryIds" multiple>
            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
        <label class="d-block"><input type="checkbox" wire:model="isFilterable"> قابل فیلتر</label>
        <label class="d-block"><input type="checkbox" wire:model="showOnProduct"> نمایش در محصول</label>
        <label class="d-block"><input type="checkbox" wire:model="isActive"> فعال</label>
    </div>
    <div class="kp-modal-footer"><button class="btn-kp-primary" wire:click="save">ذخیره</button></div>
</div></div>
@endif

@if($managingValuesFor)
<div class="kp-modal-overlay" wire:click.self="closeValues"><div class="kp-modal">
    <div class="kp-modal-header"><h5>مقادیر ویژگی</h5><button wire:click="closeValues">&times;</button></div>
    <div class="kp-modal-body">
        <div class="d-flex gap-2 mb-3">
            <input class="form-control" wire:model="valueLabel" placeholder="مقدار">
            <input class="form-control" wire:model="valueSlug" placeholder="نامک">
            <button class="btn-kp-primary" wire:click="addValue">افزودن</button>
        </div>
        <ul class="list-group">
            @foreach($valueRows as $val)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $val->value }}</span>
                    <button class="btn btn-sm btn-outline-danger" wire:click="deleteValue({{ $val->id }})">حذف</button>
                </li>
            @endforeach
        </ul>
    </div>
</div></div>
@endif
