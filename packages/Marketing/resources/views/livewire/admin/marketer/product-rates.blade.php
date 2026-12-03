@section('title', 'نرخ پایه پورسانت محصولات')

<div class="kp-crm-root">
    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm p-4">
        <div class="kp-page-header mb-4">
            <h4 class="kp-page-title">نرخ پایه پورسانت (محصول)</h4>
        </div>
        <input type="search" wire:model.live.debounce.400ms="search" class="border rounded-lg px-3 py-2 text-sm mb-4 w-full max-w-md" placeholder="جستجوی محصول…">

        <table class="w-full text-sm text-right">
            <thead class="border-b text-kp-text-500">
                <tr>
                    <th class="py-2">محصول</th>
                    <th>نرخ فعلی (٪)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    @php $rate = $rates->get($product->id); @endphp
                    <tr class="border-b border-slate-50">
                        <td class="py-2">{{ $product->name }}</td>
                        <td>{{ $rate?->rate_percent ?? '—' }}</td>
                        <td>
                            <button type="button" class="btn-kp-ghost btn-sm" wire:click="edit({{ $product->id }})">ویرایش</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $products->links() }}</div>

        @if ($editingProductId)
            <form wire:submit="save" class="mt-6 p-4 border rounded-xl bg-slate-50 max-w-md space-y-2">
                <h5 class="font-semibold">ویرایش نرخ محصول #{{ $editingProductId }}</h5>
                <input type="number" step="0.01" min="0" max="100" wire:model="rate_percent" class="border rounded-lg px-3 py-2 w-full text-sm" placeholder="درصد">
                @error('rate_percent') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="is_active"> فعال
                </label>
                <button type="submit" class="btn-kp-primary btn-sm">ذخیره</button>
            </form>
        @endif
    </div>
</div>