<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ماژول مشاوره — جداول مستقل رزرو جلسات مشاوره آنلاین.
 * پرداخت از زیرساخت موجود Orders/Payments استفاده می‌کند و فقط
 * consultation_reservations.order_id به آن اشاره می‌کند.
 */
return new class extends Migration
{
    public function up(): void
    {
        // موضوعات مشاوره — کاملاً قابل مدیریت از پنل
        Schema::create('consultation_topics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon')->default('fas fa-comments');
            $table->unsignedInteger('suggested_duration_minutes')->nullable();
            $table->unsignedBigInteger('base_price')->nullable(); // تومان — اختیاری
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // انواع برگزاری: تلفنی / آنلاین / حضوری
        Schema::create('consultation_meeting_types', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // phone | online | in_person
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('settings')->nullable(); // allowed_duration_ids, meeting_link, address, call_direction
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // مدت‌های قابل تعریف جلسه
        Schema::create('consultation_durations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('minutes')->unique();
            $table->string('title')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // موتور قیمت‌گذاری — قوانین امن (بدون eval)
        Schema::create('consultation_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('rule_type'); // combo | duration | meeting_type | topic | topic_surcharge | discount
            $table->foreignId('match_duration_id')->nullable()->constrained(table: 'consultation_durations', indexName: 'cpr_duration_fk')->nullOnDelete();
            $table->foreignId('match_meeting_type_id')->nullable()->constrained(table: 'consultation_meeting_types', indexName: 'cpr_meeting_type_fk')->nullOnDelete();
            $table->foreignId('match_topic_id')->nullable()->constrained(table: 'consultation_topics', indexName: 'cpr_topic_fk')->nullOnDelete();
            $table->json('match_topics')->nullable(); // ترکیب دقیق موضوعات برای قانون ترکیبی
            $table->unsignedBigInteger('amount')->default(0); // تومان یا درصد
            $table->string('amount_type', 20)->default('fixed'); // fixed | percent
            $table->unsignedInteger('priority')->default(100); // عدد کوچک‌تر = اولویت بالاتر
            $table->dateTime('effective_from')->nullable();
            $table->dateTime('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // برنامه کاری هفتگی — چند بازه مستقل برای هر روز
        Schema::create('consultation_working_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week'); // Carbon: 0=یکشنبه … 6=شنبه
            $table->string('start_time', 5); // H:i
            $table->string('end_time', 5);
            $table->unsignedInteger('capacity')->default(1);
            $table->unsignedInteger('buffer_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // مشاوران — نسخه اول یک مشاور فعال، آماده توسعه (قبل از جداولی که FK دارند)
        Schema::create('consultation_consultants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->foreignId('user_id')->nullable()->constrained(table: 'users', indexName: 'cc_user_fk')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // تعطیلات / مسدودسازی تاریخ یا ساعت / مرخصی مشاور
        Schema::create('consultation_blocked_slots', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->default('block'); // holiday | block | leave
            $table->date('date');
            $table->string('start_time', 5)->nullable(); // خالی = کل روز
            $table->string('end_time', 5)->nullable();
            $table->foreignId('consultant_id')->nullable()->constrained(table: 'consultation_consultants', indexName: 'cbs_consultant_fk')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained(table: 'users', indexName: 'cbs_user_fk')->nullOnDelete();
            $table->timestamps();
        });

        // رزروها — قلب ماژول
        Schema::create('consultation_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_number')->unique();
            $table->foreignId('consultant_id')->nullable()->constrained(table: 'consultation_consultants', indexName: 'cr_consultant_fk')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained(table: 'customers', indexName: 'cr_customer_fk')->nullOnDelete();
            // snapshot مشخصات مشتری
            $table->string('first_name');
            $table->string('last_name');
            $table->string('mobile', 15);
            $table->string('company_name')->nullable();
            $table->string('business_type')->nullable();
            $table->string('city')->nullable();
            $table->string('job_title')->nullable();
            $table->string('email')->nullable();
            $table->text('customer_note')->nullable();
            // جلسه
            $table->foreignId('meeting_type_id')->constrained(table: 'consultation_meeting_types', indexName: 'cr_meeting_type_fk');
            $table->unsignedInteger('duration_minutes');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('timezone', 50)->default('Asia/Tehran');
            // قیمت — snapshot از موتور قیمت‌گذاری
            $table->unsignedBigInteger('amount_base')->default(0);
            $table->unsignedBigInteger('amount_surcharge')->default(0);
            $table->unsignedBigInteger('amount_discount')->default(0);
            $table->unsignedBigInteger('amount_total')->default(0);
            $table->json('pricing_snapshot')->nullable();
            // وضعیت و پرداخت
            $table->string('status', 30)->default('pending_payment');
            $table->foreignId('order_id')->nullable()->constrained(table: 'orders', indexName: 'cr_order_fk')->nullOnDelete();
            $table->dateTime('payment_deadline_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            // مدیریت جلسه
            $table->string('meeting_link')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('result_note')->nullable();
            $table->string('source', 20)->default('website'); // website | admin
            $table->foreignId('user_id')->nullable()->constrained(table: 'users', indexName: 'cr_user_fk')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'starts_at']);
            $table->index('mobile');
        });

        Schema::create('consultation_reservation_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained(table: 'consultation_reservations', indexName: 'crt_reservation_fk')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained(table: 'consultation_topics', indexName: 'crt_topic_fk')->cascadeOnDelete();
            $table->string('title_snapshot');
            $table->unsignedBigInteger('price_snapshot')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // تاریخچه وضعیت‌ها
        Schema::create('consultation_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained(table: 'consultation_reservations', indexName: 'csh_reservation_fk')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained(table: 'users', indexName: 'csh_user_fk')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // لاگ اطلاع‌رسانی — آماده اتصال به پنل پیامکی
        Schema::create('consultation_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->nullable()->constrained(table: 'consultation_reservations', indexName: 'cnl_reservation_fk')->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('channel', 30);
            $table->string('status', 20); // sent | failed | skipped
            $table->string('recipient', 60)->nullable();
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_notification_logs');
        Schema::dropIfExists('consultation_status_histories');
        Schema::dropIfExists('consultation_reservation_topics');
        Schema::dropIfExists('consultation_reservations');
        Schema::dropIfExists('consultation_consultants');
        Schema::dropIfExists('consultation_blocked_slots');
        Schema::dropIfExists('consultation_working_hours');
        Schema::dropIfExists('consultation_pricing_rules');
        Schema::dropIfExists('consultation_durations');
        Schema::dropIfExists('consultation_meeting_types');
        Schema::dropIfExists('consultation_topics');
    }
};
