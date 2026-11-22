<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('channel', 32)->default('legacy')->after('quote_number')->index();
            $table->string('software_family', 32)->nullable()->after('channel')->index();
            $table->string('pricing_plan_slug')->nullable()->after('software_family');
            $table->string('customer_national_id', 20)->nullable()->after('customer_address');
            $table->text('internal_notes')->nullable()->after('terms');
            $table->text('customer_notes')->nullable()->after('internal_notes');
            $table->decimal('manual_discount_amount', 15, 2)->default(0)->after('discount_amount');
            $table->json('selection_snapshot')->nullable()->after('document_template_snapshot');
            $table->string('public_token_hash', 64)->nullable()->unique()->after('selection_snapshot');
            $table->timestamp('link_revoked_at')->nullable()->after('public_token_hash');
            $table->timestamp('issued_at')->nullable()->after('link_revoked_at');
            $table->timestamp('viewed_at')->nullable()->after('issued_at');
            $table->timestamp('payment_started_at')->nullable()->after('viewed_at');
            $table->string('sms_status', 32)->nullable()->after('payment_started_at')->index();
            $table->unsignedInteger('sms_attempts')->default(0)->after('sms_status');
            $table->timestamp('sms_sent_at')->nullable()->after('sms_attempts');
            $table->text('sms_last_error')->nullable()->after('sms_sent_at');
        });

        Schema::create('quote_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('quotes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 64);
            $table->string('message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['quote_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_events');

        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn([
                'channel',
                'software_family',
                'pricing_plan_slug',
                'customer_national_id',
                'internal_notes',
                'customer_notes',
                'manual_discount_amount',
                'selection_snapshot',
                'public_token_hash',
                'link_revoked_at',
                'issued_at',
                'viewed_at',
                'payment_started_at',
                'sms_status',
                'sms_attempts',
                'sms_sent_at',
                'sms_last_error',
            ]);
        });
    }
};
