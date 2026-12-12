@push('styles')
    @vite('resources/css/public/affiliate.css')
@endpush

<div class="kpa-page kpa-affiliate">
    <div class="kpa-affiliate-wrap">
        <section class="kpa-affiliate-hero">
            <h1>وضعیت درخواست همکاری</h1>
        </section>

        @if (session()->has('success'))
            <div class="kpa-affiliate-card" style="border-color:#86efac;background:#f0fdf4;margin-bottom:1rem">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="kpa-affiliate-card" style="border-color:#fecaca;background:#fef2f2;margin-bottom:1rem">
                <ul>@foreach ($errors->all() as $error)<li class="kpa-affiliate-error">{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="kpa-affiliate-card">
            @if (! $profile)
                <p>درخواستی ثبت نشده است.</p>
                <a href="{{ route('affiliate.start') }}" class="kpa-affiliate-btn" style="margin-top:1rem">ثبت‌نام</a>
            @else
                <p style="margin-top:0">
                    وضعیت:
                    <strong>{{ $profile->statusLabel() }}</strong>
                </p>

                @if (in_array($profile->status, [
                    \Packages\Marketing\Models\MarketerProfile::STATUS_GENERAL_CONTRACT_PENDING,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_REGISTERED,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_PENDING,
                ], true) || (! $profile->general_contract_accepted_at && ! in_array($profile->status, [
                    \Packages\Marketing\Models\MarketerProfile::STATUS_REJECTED,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_CANCELLED,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_SUSPENDED,
                ], true)))
                    <div style="margin-top:1.25rem">
                        <h3 style="margin:0 0 .75rem">تکمیل اطلاعات قرارداد</h3>
                        @if (! $completeness['complete'])
                            <p class="kpa-affiliate-hint">موارد ناقص: {{ implode('، ', $completeness['missing']) }}</p>
                        @endif
                        <div class="grid" style="display:grid;gap:.75rem">
                            <input type="text" wire:model="name" placeholder="نام" class="kpa-affiliate-input">
                            <input type="text" wire:model="last_name" placeholder="نام خانوادگی" class="kpa-affiliate-input">
                            <input type="text" wire:model="father_name" placeholder="نام پدر" class="kpa-affiliate-input">
                            <input type="text" wire:model="national_id" placeholder="شماره ملی" class="kpa-affiliate-input" dir="ltr">
                            <x-forms.province-city-select
                                :provinces="$provinces"
                                :cities="$cities"
                                :province-id="$provinceId"
                                :nested="true"
                                error-class="kpa-affiliate-error"
                            />
                            <textarea wire:model="address" placeholder="نشانی محل سکونت" class="kpa-affiliate-input" rows="3"></textarea>
                            <input type="text" wire:model="iban" placeholder="شماره شبا (IR...)" class="kpa-affiliate-input" dir="ltr">
                            <input type="text" wire:model="bank_account_holder" placeholder="نام صاحب حساب" class="kpa-affiliate-input">
                            <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.9rem;line-height:1.7">
                                <input type="checkbox" wire:model="iban_ownership_confirmed">
                                <span>تعهد می‌کنم شماره شبای واردشده متعلق به خودم است.</span>
                            </label>
                            <button type="button" wire:click="saveProfile" class="kpa-affiliate-btn">ذخیره اطلاعات</button>
                        </div>
                    </div>

                    @if ($contractHtml)
                        <div style="margin-top:1.5rem">
                            <h3>قرارداد عمومی همکاری</h3>
                            <div class="kpa-affiliate-card" style="max-height:420px;overflow:auto;background:#fafafa">
                                {!! $contractHtml !!}
                            </div>
                            @if ($activeContractId)
                                <a href="{{ route('affiliate.contracts.pdf', $activeContractId) }}" class="kpa-affiliate-btn" style="margin-top:.75rem;display:inline-flex" target="_blank">دریافت PDF</a>
                            @endif
                            <button type="button" wire:click="acceptGeneral" class="kpa-affiliate-btn" style="margin-top:.75rem"
                                wire:confirm="آیا متن قرارداد عمومی را می‌پذیرید؟">پذیرش قرارداد عمومی</button>
                        </div>
                    @endif
                @elseif (in_array($profile->status, [
                    \Packages\Marketing\Models\MarketerProfile::STATUS_AWAITING_CONTACT,
                    \Packages\Marketing\Models\MarketerProfile::STATUS_NEGOTIATING,
                ], true))
                    <p style="color:#5b6b66;line-height:1.8">
                        درخواست شما ثبت شد و کارشناسان شرکت برای هماهنگی با شما تماس خواهند گرفت.
                    </p>
                    <p class="kpa-affiliate-hint">می‌توانید در صورت نیاز اطلاعات خود را اصلاح کنید.</p>
                    <div style="margin-top:1rem;display:grid;gap:.75rem">
                        <input type="text" wire:model="address" placeholder="نشانی" class="kpa-affiliate-input">
                        <input type="text" wire:model="iban" placeholder="شبا" class="kpa-affiliate-input" dir="ltr">
                        <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.9rem">
                            <input type="checkbox" wire:model="iban_ownership_confirmed">
                            <span>تأیید تعلق شبا به خودم</span>
                        </label>
                        <button type="button" wire:click="saveProfile" class="kpa-affiliate-btn">به‌روزرسانی اطلاعات</button>
                    </div>
                @elseif ($profile->status === \Packages\Marketing\Models\MarketerProfile::STATUS_FINAL_CONTRACT_PENDING)
                    <h3>قرارداد نهایی و پیوست نرخ‌ها</h3>
                    <div class="kpa-affiliate-card" style="max-height:480px;overflow:auto;background:#fafafa">
                        {!! $contractHtml !!}
                    </div>
                    @if ($activeContractId)
                        <a href="{{ route('affiliate.contracts.pdf', $activeContractId) }}" class="kpa-affiliate-btn" style="margin-top:.75rem;display:inline-flex" target="_blank">دریافت PDF</a>
                    @endif
                    <button type="button" wire:click="acceptFinal" class="kpa-affiliate-btn" style="margin-top:.75rem"
                        wire:confirm="قرارداد نهایی و نرخ‌های توافق‌شده را می‌پذیرید؟">پذیرش قرارداد نهایی</button>
                    <div style="margin-top:1rem">
                        <textarea wire:model="reviewReason" class="kpa-affiliate-input" rows="3" placeholder="در صورت ایراد، توضیح دهید"></textarea>
                        <button type="button" wire:click="requestReview" class="kpa-affiliate-btn" style="margin-top:.5rem;background:#64748b">درخواست بررسی مجدد</button>
                    </div>
                @elseif ($profile->status === \Packages\Marketing\Models\MarketerProfile::STATUS_MANAGER_APPROVAL_PENDING)
                    <p style="color:#5b6b66;line-height:1.8">
                        قرارداد نهایی پذیرفته شد و در انتظار تأیید نهایی مدیر است. تا قبل از تأیید، دسترسی عملیاتی فعال نیست.
                    </p>
                    @if ($activeContractId)
                        <a href="{{ route('affiliate.contracts.pdf', $activeContractId) }}" class="kpa-affiliate-btn" style="margin-top:.75rem;display:inline-flex" target="_blank">مشاهده PDF قرارداد</a>
                    @endif
                @elseif (in_array($profile->status, [\Packages\Marketing\Models\MarketerProfile::STATUS_REJECTED, \Packages\Marketing\Models\MarketerProfile::STATUS_SUSPENDED, \Packages\Marketing\Models\MarketerProfile::STATUS_CANCELLED], true))
                    @if ($profile->status_reason)
                        <p class="kpa-affiliate-error">دلیل: {{ $profile->status_reason }}</p>
                    @endif
                @endif

                <p class="kpa-affiliate-hint">تاریخ ثبت: {{ optional($profile->created_at)->format('Y/m/d H:i') }}</p>
            @endif
        </div>
    </div>
</div>
