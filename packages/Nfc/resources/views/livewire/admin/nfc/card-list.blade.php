@php use App\Helpers\FormatHelper; @endphp
@section('title', 'مدیریت کارت‌ها | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'مدیریت کارت‌ها'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">مدیریت کارت‌ها</h4>
                <p class="kp-page-subtitle">ساخت، ویرایش، فعال‌سازی و لینک عمومی کارت‌ها</p>
            </div>
            <a href="{{ route('nfc.admin.cards.create') }}" class="btn-kp-primary">
                <i class="fas fa-plus"></i> کارت جدید
            </a>
        </div>

        <div class="p-4">
            @include('livewire.admin.nfc.partials.flash')

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3 border-b border-slate-100 pb-4 mb-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">جستجو</label>
                    <input type="text" class="w-full input-kp" wire:model.live.debounce.300ms="search" placeholder="عنوان، کد، اسلاگ یا نام...">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-kp-text-500">وضعیت</label>
                    <select class="w-full input-kp select-kp" wire:model.live="status">
                        <option value="">همه وضعیت‌ها</option>
                        <option value="active">فعال</option>
                        <option value="inactive">غیرفعال</option>
                    </select>
                </div>
            </div>

            @if ($cards->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-id-card empty-icon"></i>
                    <h3>کارتی یافت نشد</h3>
                    <p>فیلترها را تغییر دهید یا کارت جدیدی ایجاد کنید.</p>
                    <a href="{{ route('nfc.admin.cards.create') }}" class="btn-kp-primary btn-kp-sm mt-2">
                        <i class="fas fa-plus"></i> کارت جدید
                    </a>
                </div>
            @else
                <div class="kp-table-toolbar mb-3">
                    <span class="kp-table-count">{{ FormatHelper::faNum($cards->total()) }} کارت</span>
                </div>
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>کارت</th>
                                <th style="width:120px;">کد</th>
                                <th>لینک</th>
                                <th style="width:100px;">بازدید</th>
                                <th style="width:110px;">وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cards as $card)
                                <tr wire:key="nfc-card-{{ $card->id }}">
                                    <td>
                                        <div class="kp-cell-title">{{ $card->admin_title }}</div>
                                        <span class="kp-cell-sub">{{ $card->fullName() }}</span>
                                    </td>
                                    <td class="kp-cell-muted"><span dir="ltr">{{ $card->code }}</span></td>
                                    <td>
                                        <a class="kp-order-link" href="{{ $card->publicUrl() }}" target="_blank" rel="noopener" dir="ltr">{{ $card->slug }}</a>
                                    </td>
                                    <td class="kp-cell-num">{{ FormatHelper::faNum($card->visits_count) }}</td>
                                    <td>
                                        <span class="badge-kp {{ $card->is_active ? 'badge-kp-success' : 'badge-kp-inactive' }}">
                                            {{ $card->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                        @if ($card->expires_at)
                                            <span class="kp-cell-sub">انقضا {{ fa_date($card->expires_at) }}</span>
                                        @endif
                                    </td>
                                    <td class="kp-col-actions">
                                        <div class="kp-row-actions">
                                            <a class="kp-icon-btn kp-icon-btn--view" href="{{ $card->publicUrl() }}" target="_blank" rel="noopener" title="مشاهده کارت" aria-label="مشاهده کارت">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button type="button" class="kp-icon-btn kp-icon-btn--copy" title="کپی لینک" aria-label="کپی لینک" onclick="navigator.clipboard.writeText(@js($card->publicUrl()))">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                            <a class="kp-icon-btn kp-icon-btn--edit" href="{{ route('nfc.admin.cards.edit', $card) }}" title="ویرایش" aria-label="ویرایش">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a class="kp-icon-btn kp-icon-btn--view" href="{{ route('nfc.admin.cards.show', $card) }}" title="گزارش" aria-label="گزارش">
                                                <i class="fas fa-chart-line"></i>
                                            </a>
                                            <button type="button" class="kp-icon-btn" wire:click="toggle({{ $card->id }})" title="{{ $card->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}" aria-label="تغییر وضعیت">
                                                <i class="fas {{ $card->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $cards->links() }}</div>
            @endif
        </div>
    </div>
</div>
