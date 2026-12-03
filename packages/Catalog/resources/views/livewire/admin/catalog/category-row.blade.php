@php
    $depth = $depth ?? 0;
    $isActive = (bool) ($category['is_active'] ?? false);
    $parentName = $category['parent']['name'] ?? null;
@endphp
<tr>
    <td class="kp-cell-id">{{ $category['id'] }}</td>
    <td>
        <div class="kp-tree-name" style="padding-inline-start: {{ $depth * 20 }}px;">
            @if($depth > 0)
                <i class="fas fa-turn-up kp-tree-branch" style="transform: rotate(90deg);"></i>
            @endif
            <span class="kp-cell-title">{{ $category['name'] }}</span>
        </div>
    </td>
    <td class="kp-cell-muted"><span dir="ltr">{{ $category['slug'] ?? '—' }}</span></td>
    <td class="kp-cell-muted">{{ $parentName ?? 'ریشه' }}</td>
    <td class="kp-cell-id">{{ $category['sort_order'] ?? 0 }}</td>
    <td>
        <span class="badge-kp {{ $isActive ? 'badge-kp-active' : 'badge-kp-inactive' }}">
            {{ $isActive ? 'فعال' : 'غیرفعال' }}
        </span>
    </td>
    <td>
        <div class="kp-row-actions">
            <button type="button"
                    wire:click="openForm({{ $category['id'] }})"
                    class="kp-icon-btn kp-icon-btn--edit"
                    title="ویرایش">
                <i class="fas fa-pen"></i>
            </button>
            <button type="button"
                    wire:click="toggleCategory({{ $category['id'] }})"
                    class="kp-icon-btn kp-icon-btn--toggle"
                    title="{{ $isActive ? 'غیرفعال‌سازی' : 'فعال‌سازی' }}">
                <i class="fas fa-{{ $isActive ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
            </button>
            <button type="button"
                    onclick="return confirm('آیا از حذف این دسته‌بندی مطمئن هستید؟')"
                    wire:click="deleteCategory({{ $category['id'] }})"
                    class="kp-icon-btn kp-icon-btn--delete"
                    title="حذف">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </td>
</tr>
@if(isset($category['children']) && count($category['children']) > 0)
    @foreach($category['children'] as $child)
        @include('livewire.admin.catalog.category-row', ['category' => $child, 'depth' => $depth + 1])
    @endforeach
@endif
