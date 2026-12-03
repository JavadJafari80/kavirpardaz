<!--acc-root-->
<div>
@php use App\Helpers\FormatHelper; @endphp

@include('livewire.account.partials.page-head', [
    'title' => 'پشتیبانی و درخواست‌ها',
    'subtitle' => 'کانال‌های ارتباط با پشتیبانی و پیگیری درخواست‌های ثبت‌شده شما',
])

<div style="display:grid;grid-template-columns:1fr 1.3fr;gap:14px;">

    {{-- کانال‌های پشتیبانی — همه واقعی --}}
    <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="acc-card" style="padding:18px 20px;">
            <div style="font-size:13px;font-weight:800;margin-bottom:12px;display:flex;align-items:center;gap:8px;"><i class="fas fa-headset" style="color:#076E57;"></i> راه‌های ارتباطی</div>
            <div style="display:flex;flex-direction:column;gap:9px;">
                @if($supportPhone)
                    <a href="tel:{{ $supportPhone }}" style="display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                        <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#E8F1EE;color:#245F4F;"><i class="fas fa-phone"></i></span>
                        <span><span style="display:block;font-size:12px;font-weight:700;">تماس تلفنی</span><span style="font-size:11px;color:#454C59;direction:ltr;display:block;">{{ FormatHelper::faNum($supportPhone) }}</span></span>
                    </a>
                @endif
                @if($supportEmail)
                    <a href="mailto:{{ $supportEmail }}" style="display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                        <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#F6F0E0;color:#92701F;"><i class="fas fa-envelope"></i></span>
                        <span><span style="display:block;font-size:12px;font-weight:700;">ایمیل پشتیبانی</span><span style="font-size:11px;color:#454C59;direction:ltr;display:block;">{{ $supportEmail }}</span></span>
                    </a>
                @endif
                <a href="{{ route('contact') }}" style="display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                    <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#EDF3F0;color:#076E57;"><i class="fas fa-paper-plane"></i></span>
                    <span><span style="display:block;font-size:12px;font-weight:700;">فرم تماس و درخواست مشاوره</span><span style="font-size:11px;color:#454C59;">درخواست جدید ثبت کنید</span></span>
                </a>
                @if($address)
                    <div style="display:flex;align-items:center;gap:10px;padding:10px 13px;">
                        <span style="display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#EEF0EF;color:#6E7972;"><i class="fas fa-location-dot"></i></span>
                        <span style="font-size:11.5px;color:#454C59;line-height:1.8;">{{ $address }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="acc-card" style="padding:16px 20px;background:#E8F1EE;border-color:#D5E6DE;">
            <div style="font-size:12px;color:#245F4F;line-height:2;">
                <b><i class="fas fa-rocket" style="margin-inline-end:5px;"></i> راه سریع‌تر:</b>
                برای پاسخ تخصصی فوری، <a href="{{ route('consultation.booking') }}" style="color:#042530;font-weight:700;">جلسه مشاوره رزرو کنید</a> و در زمان مقرر مستقیماً با کارشناس صحبت کنید.
            </div>
        </div>
    </div>

    {{-- درخواست‌های ثبت‌شده کاربر --}}
    <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="acc-card">
            <div style="padding:14px 18px 8px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="fas fa-paper-plane" style="color:#076E57;"></i> درخواست‌های ثبت‌شده شما (فرم تماس)</div>
            @if($contactRequests->isEmpty())
                <div class="acc-empty">
                    <i class="fas fa-paper-plane"></i>
                    @if($hasPhone)
                        <span>درخواستی با شماره موبایل شما ثبت نشده است.</span>
                        <a href="{{ route('contact') }}" class="acc-btn acc-btn--primary" style="margin-top:4px;">ثبت درخواست جدید</a>
                    @else
                        <span>شماره موبایل در پروفایل شما ثبت نشده است؛ پس از تکمیل آن، درخواست‌های قبلی شما اینجا نمایش داده می‌شود.</span>
                        <a href="{{ route('account.profile') }}" class="acc-btn acc-btn--primary" style="margin-top:4px;">تکمیل اطلاعات حساب</a>
                    @endif
                </div>
            @else
                <div style="padding:0 12px 12px;display:flex;flex-direction:column;gap:8px;">
                    @foreach($contactRequests as $request)
                        <div style="padding:11px 13px;border:1px solid #EFF2EF;border-radius:10px;">
                            <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap;">
                                <b style="font-size:12px;">{{ $request->interested_service ?: (\Packages\Customers\Models\Lead::SOURCES[$request->source] ?? "درخواست") }}</b>
                                <span class="acc-badge {{ ['new' => 'acc-badge--warning', 'contacted' => 'acc-badge--info', 'qualified' => 'acc-badge--success', 'converted' => 'acc-badge--success', 'lost' => 'acc-badge--danger'][$request->status] ?? 'acc-badge--neutral' }}">{{ \Packages\Customers\Models\Lead::STATUSES[$request->status] ?? $request->status }}</span>
                            </div>
                            @if($request->internal_notes)
                                <div style="font-size:11px;color:#454C59;margin-top:5px;line-height:1.9;">{{ \Illuminate\Support\Str::limit($request->internal_notes, 120) }}</div>
                            @endif
                            <div style="font-size:10px;color:#9AA69D;margin-top:6px;">{{ FormatHelper::faDateTime($request->created_at) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="acc-card">
            <div style="padding:14px 18px 8px;font-size:13px;font-weight:800;display:flex;align-items:center;gap:8px;"><i class="far fa-calendar-check" style="color:#076E57;"></i> جلسات مشاوره شما</div>
            @if($consultations->isEmpty())
                <div class="acc-empty" style="padding:20px;">
                    <i class="far fa-calendar"></i>
                    <span>جلسه مشاوره‌ای رزرو نکرده‌اید.</span>
                    <a href="{{ route('consultation.booking') }}" class="acc-btn acc-btn--gold" style="margin-top:4px;">رزرو جلسه مشاوره</a>
                </div>
            @else
                <div style="padding:0 12px 12px;display:flex;flex-direction:column;gap:8px;">
                    @foreach($consultations as $session)
                        <a href="{{ route('account.consultations.show', $session) }}" style="display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid #EFF2EF;border-radius:10px;text-decoration:none;color:inherit;">
                            <span style="flex:1;min-width:0;">
                                <span style="font-size:12px;font-weight:700;">{{ $session->topics->pluck('title_snapshot')->implode('، ') ?: 'جلسه مشاوره' }}</span>
                                <span style="display:block;font-size:10.5px;color:#454C59;margin-top:2px;">{{ FormatHelper::faDate($session->starts_at) }} — {{ $session->meetingType?->title }}</span>
                            </span>
                            <i class="fas fa-chevron-left" style="font-size:10px;color:#B9C4BC;"></i>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<style>
    @media (max-width: 991.98px) {
        [style*="grid-template-columns:1fr 1.3fr"] { grid-template-columns:1fr !important; }
    }
</style>

</div>
