@section('title', 'نظرات محصولات')
<div class="p-4">
    <div class="kp-page-header"><div><h4 class="kp-page-title">نظرات محصولات</h4></div></div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    <select class="form-control mb-3 w-auto" wire:model.live="status">
        <option value="">همه</option>
        <option value="pending">در انتظار</option>
        <option value="approved">تأییدشده</option>
        <option value="rejected">ردشده</option>
    </select>
    <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>محصول</th><th>امتیاز</th><th>عنوان</th><th>وضعیت</th><th></th></tr></thead><tbody>
        @forelse($reviews as $r)
            <tr>
                <td>{{ $r->product?->name }}</td>
                <td>{{ $r->rating }}</td>
                <td>{{ $r->title }}<br><small>{{ \Illuminate\Support\Str::limit($r->body, 80) }}</small></td>
                <td>{{ $r->status }}</td>
                <td class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-success" wire:click="setStatus({{ $r->id }}, 'approved')">تأیید</button>
                    <button class="btn btn-sm btn-outline-danger" wire:click="setStatus({{ $r->id }}, 'rejected')">رد</button>
                </td>
            </tr>
        @empty<tr><td colspan="5">نظری نیست.</td></tr>@endforelse
    </tbody></table></div>
    {{ $reviews->links() }}
</div>
