@section('title', 'موجودی سخت‌افزار | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.store.partials.page-head', ['title' => 'موجودی', 'crumb' => 'موجودی'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden mb-4">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-microchip"></i> مدیریت سخت‌افزار</div>
                <h4 class="kp-page-title">موجودی انبار</h4>
                <p class="kp-page-subtitle">تنظیم موجودی، ورود کالا و پایش کم‌موجودی</p>
            </div>
            <a href="{{ route('store.products') }}" class="btn-kp-ghost btn-kp-sm">محصولات</a>
        </div>
        <div class="p-4">
            @include('livewire.admin.store.partials.flash')

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end border border-slate-100 rounded-xl p-3 bg-slate-50/60">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">محصول</label>
                    <select class="w-full input-kp select-kp" wire:model="productId">
                        <option value="">انتخاب محصول</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->sku }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">تعداد</label>
                    <input class="w-full input-kp" wire:model="qty">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">عملیات</label>
                    <select class="w-full input-kp select-kp" wire:model="mode">
                        <option value="set">تنظیم موجودی</option>
                        <option value="receive">ورود انبار</option>
                    </select>
                </div>
                <div>
                    <button type="button" class="btn-kp-primary w-100" wire:click="save">اعمال</button>
                </div>
            </div>

            @if ($lowStock->isNotEmpty())
                <div class="kp-flash-item error mt-4 mb-0" role="alert">
                    <strong>هشدار کم‌موجودی:</strong> {{ $lowStock->pluck('name')->join('، ') }}
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <div class="lg:col-span-3 border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="kp-page-header">
                <div>
                    <h4 class="kp-page-title" style="font-size:1.05rem">موجودی فعلی</h4>
                    <p class="kp-page-subtitle">روی دست، رزرو و قابل فروش</p>
                </div>
            </div>
            <div class="p-4 pt-0">
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>محصول</th>
                                <th style="width:90px;">روی دست</th>
                                <th style="width:80px;">رزرو</th>
                                <th style="width:100px;">قابل فروش</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($stocks as $s)
                                <tr>
                                    <td style="font-weight:600;">{{ $s->product?->name }}</td>
                                    <td>{{ $s->quantity_on_hand }}</td>
                                    <td>{{ $s->quantity_reserved }}</td>
                                    <td style="font-weight:700;">{{ $s->sellable() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">رکوردی نیست.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $stocks->links() }}</div>
            </div>
        </div>

        <div class="lg:col-span-2 border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="kp-page-header">
                <div>
                    <h4 class="kp-page-title" style="font-size:1.05rem">آخرین حرکات</h4>
                    <p class="kp-page-subtitle">ورود، تنظیم و کسر موجودی</p>
                </div>
            </div>
            <div class="p-4 pt-0">
                @forelse ($movements as $m)
                    <div class="border-b border-slate-100 py-2 text-sm">
                        <div style="font-weight:600;">{{ $m->product?->name }}</div>
                        <div class="text-muted">
                            {{ $m->typeLabel() }}
                            <span dir="ltr" style="font-weight:700;color:{{ $m->quantity_delta >= 0 ? '#267152' : '#B84B42' }}">
                                {{ $m->quantity_delta >= 0 ? '+' : '' }}{{ $m->quantity_delta }}
                            </span>
                            @if ($m->quantity_before !== null)
                                <span> — قبل {{ $m->quantity_before }} / بعد {{ $m->quantity_after }}</span>
                            @endif
                            <span> — {{ fa_datetime($m->created_at) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="kp-mini-empty"><i class="fas fa-warehouse"></i><span>حرکتی ثبت نشده.</span></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
