@section('title', 'قالب‌های طراحی | '.Packages\Settings\Helpers\SettingsHelper::get('site_title'))

<div class="kp-store-root">
    @include('livewire.admin.nfc.partials.page-head', ['crumb' => 'قالب‌های طراحی'])

    <div class="border border-slate-200 bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="kp-page-header">
            <div>
                <div class="kp-store-eyebrow"><i class="fas fa-id-card"></i> کارت‌های هوشمند NFC</div>
                <h4 class="kp-page-title">قالب‌های طراحی</h4>
                <p class="kp-page-subtitle">قالب‌های آماده ظاهر کارت را فعال یا غیرفعال کنید</p>
            </div>
        </div>
        <div class="p-4">
            @include('livewire.admin.nfc.partials.flash')

            @if ($templates->isEmpty())
                <div class="empty-state-kp">
                    <i class="fas fa-palette empty-icon"></i>
                    <h3>قالبی ثبت نشده</h3>
                    <p>پس از اجرای سیدر ماژول، قالب‌های آماده اینجا نمایش داده می‌شوند.</p>
                </div>
            @else
                <div class="kp-table-wrap">
                    <table class="table-kp">
                        <thead>
                            <tr>
                                <th>قالب</th>
                                <th>شناسه</th>
                                <th>وضعیت</th>
                                <th class="kp-col-actions">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($templates as $template)
                                @php $design = $template->design ?? []; @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="width:28px;height:28px;border-radius:8px;background:linear-gradient(145deg, {{ $design['gradient_start'] ?? '#0E9A74' }}, {{ $design['gradient_end'] ?? '#04382C' }});border:1px solid #E5E9E4;"></span>
                                            <div>
                                                <div class="kp-cell-title">{{ $template->name }}</div>
                                                <span class="kp-cell-sub">{{ $template->name_en }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="kp-cell-muted"><span dir="ltr">{{ $template->slug }}</span></td>
                                    <td>
                                        <span class="badge-kp {{ $template->is_active ? 'badge-kp-success' : 'badge-kp-inactive' }}">
                                            {{ $template->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                    <td class="kp-col-actions">
                                        <button type="button" class="btn-kp-ghost btn-kp-sm" wire:click="toggle({{ $template->id }})">
                                            {{ $template->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
