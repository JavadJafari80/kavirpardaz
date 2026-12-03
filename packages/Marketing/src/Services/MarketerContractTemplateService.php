<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\MarketerContractTemplate;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarketerContractTemplateService
{
    public function activeGeneral(): ?MarketerContractTemplate
    {
        return MarketerContractTemplate::query()
            ->where('type', MarketerContractTemplate::TYPE_GENERAL)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->first();
    }

    public function ensureDefaultGeneral(?User $actor = null): MarketerContractTemplate
    {
        $active = $this->activeGeneral();
        if ($active) {
            return $active;
        }

        return $this->publishGeneral(
            'قرارداد عمومی همکاری در فروش',
            $this->defaultGeneralBody(),
            $actor
        );
    }

    public function publishGeneral(string $title, string $bodyHtml, ?User $actor = null): MarketerContractTemplate
    {
        $title = trim($title);
        $bodyHtml = trim($bodyHtml);
        if ($title === '' || $bodyHtml === '') {
            throw ValidationException::withMessages([
                'body_html' => 'عنوان و متن قرارداد عمومی الزامی است.',
            ]);
        }

        if ($this->bodyContainsCommissionNumbers($bodyHtml)) {
            throw ValidationException::withMessages([
                'body_html' => 'متن قرارداد عمومی نباید شامل درصد یا مبلغ پورسانت باشد.',
            ]);
        }

        return DB::transaction(function () use ($title, $bodyHtml, $actor) {
            $nextVersion = (int) MarketerContractTemplate::query()
                ->where('type', MarketerContractTemplate::TYPE_GENERAL)
                ->max('version') + 1;

            MarketerContractTemplate::query()
                ->where('type', MarketerContractTemplate::TYPE_GENERAL)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $template = MarketerContractTemplate::query()->create([
                'type' => MarketerContractTemplate::TYPE_GENERAL,
                'version' => max(1, $nextVersion),
                'title' => $title,
                'body_html' => $bodyHtml,
                'is_active' => true,
                'created_by' => $actor?->id,
                'published_at' => now(),
            ]);

            ActivityLogger::log(
                'marketer.contract_template_publish',
                'انتشار نسخه جدید قرارداد عمومی',
                'marketer',
                $template,
                ['version' => $template->version, 'actor_id' => $actor?->id]
            );

            return $template;
        });
    }

    public function bodyContainsCommissionNumbers(string $html): bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Explicit percent amounts or toman/rial money patterns commonly used for commissions.
        if (preg_match('/\d+\s*%/', $text)) {
            return true;
        }
        if (preg_match('/پورسانت\s*\d+/u', $text)) {
            return true;
        }

        return false;
    }

    public function defaultGeneralBody(): string
    {
        return <<<'HTML'
<h2>ماده ۱ ـ مشخصات طرفین</h2>
<p><strong>۱-۱. طرف اول (شرکت):</strong></p>
<p>شرکت {{company_name}} به شماره ثبت {{registration_number}} و شناسه ملی {{company_national_id}} به نمایندگی آقای/خانم {{representative_name}} به سمت {{representative_title}}، به نشانی {{company_address}} و شماره تماس {{company_phone}} که از این پس در قرارداد «شرکت» نامیده می‌شود.</p>
<p><strong>۱-۲. طرف دوم (بازاریاب):</strong></p>
<p>آقای/خانم {{marketer_full_name}} فرزند {{father_name}} به شماره ملی {{national_id}}، شماره موبایل {{mobile}}، نشانی {{marketer_address}} و شماره شبای بانکی متعلق به خود {{iban}} که از این پس در قرارداد «بازاریاب» نامیده می‌شود.</p>

<h2>ماده ۲ ـ موضوع قرارداد و حدود همکاری</h2>
<p>موضوع این قرارداد، همکاری بازاریاب در معرفی مشتریان بالقوه، ثبت مذاکره و پیگیری فرآیند فروش محصولات نرم‌افزاری شرکت در چارچوب قوانین و دستورالعمل‌های اعلامی شرکت است.</p>

<h2>ماده ۳ ـ وظایف و تعهدات بازاریاب</h2>
<p>بازاریاب موظف است اطلاعات صحیح ارائه دهد، از هرگونه وعده خارج از اختیار خودداری کند، مشتری را صرفاً از طریق سامانه ثبت کند و اصول حرفه‌ای و اخلاقی را رعایت نماید.</p>

<h2>ماده ۴ ـ تعهدات شرکت</h2>
<p>شرکت نسبت به بررسی درخواست‌ها، پشتیبانی متعارف از فرآیند همکاری و پرداخت پورسانت مطابق پیوست اختصاصی هر بازاریاب اقدام می‌کند.</p>

<h2>ماده ۵ ـ معرفی مشتری و ثبت مذاکره</h2>
<p>معرفی مشتری و ثبت مذاکره صرفاً از طریق پنل بازاریاب معتبر است و مالکیت پیگیری مطابق قواعد داخلی شرکت تعیین می‌شود.</p>

<h2>ماده ۶ ـ شرایط ثبت، بررسی و تأیید سفارش</h2>
<p>سفارش پس از ثبت توسط بازاریاب بررسی می‌شود و صرفاً پس از تأیید شرکت قطعی تلقی می‌گردد. شرکت می‌تواند سفارش ناقص یا مغایر را رد کند.</p>

<h2>ماده ۷ ـ اصول محاسبه و پرداخت پورسانت</h2>
<p>نرخ پورسانت هر محصول به‌صورت جداگانه مورد توافق طرفین قرار می‌گیرد و در پیوست اختصاصی قرارداد درج خواهد شد. در قرارداد عمومی هیچ درصد یا مبلغ پورسانتی درج نمی‌شود.</p>

<h2>ماده ۸ ـ محرمانگی اطلاعات و عدم سوءاستفاده</h2>
<p>بازاریاب متعهد به حفظ محرمانگی اطلاعات تجاری، قیمت‌ها، مشتریان و مستندات شرکت است و حق افشا یا استفاده غیرمجاز ندارد.</p>

<h2>ماده ۹ ـ حفظ اطلاعات مشتریان و اطلاعات تجاری شرکت</h2>
<p>اطلاعات مشتریان و داده‌های تجاری متعلق به شرکت است و پس از خاتمه همکاری نیز تعهد محرمانگی برقرار می‌ماند.</p>

<h2>ماده ۱۰ ـ رفتار حرفه‌ای و محدودیت‌های همکاری</h2>
<p>بازاریاب از رقابت نامشروع، ارائه اطلاعات نادرست و هرگونه اقدامی که به اعتبار شرکت لطمه بزند خودداری می‌کند.</p>

<h2>ماده ۱۱ ـ مدت قرارداد</h2>
<p>این قرارداد از تاریخ پذیرش طرفین تا زمان فسخ یا خاتمه همکاری مطابق مفاد آن معتبر است.</p>

<h2>ماده ۱۲ ـ فسخ و خاتمه همکاری</h2>
<p>هر یک از طرفین می‌توانند با اعلام کتبی/سامانه‌ای و مطابق رویه داخلی، همکاری را خاتمه دهند. حقوق مکتسبه تا زمان فسخ محفوظ است.</p>

<h2>ماده ۱۳ ـ حل اختلاف</h2>
<p>اختلافات ابتدا از طریق مذاکره حسن‌نیت حل می‌شود و در صورت عدم توافق، مراجع صالح قانونی محل اقامتگاه شرکت صالح خواهند بود.</p>

<h2>ماده ۱۴ ـ سایر شرایط</h2>
<p>هرگونه الحاقیه یا تغییر، پس از صدور نسخه جدید و پذیرش طرفین معتبر است و نسخه‌های پذیرفته‌شده قبلی برای همان دوره اعتبار خود محفوظ می‌مانند.</p>
HTML;
    }
}
