<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfc_card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->json('design');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('nfc_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('slug', 120)->unique();
            $table->string('admin_title');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('display_name')->nullable();
            $table->string('job_title')->nullable();
            $table->string('company_name')->nullable();
            $table->string('profile_image')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('short_bio', 500)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('extension', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('website')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('telegram')->nullable();
            $table->string('instagram')->nullable();
            $table->string('location_url', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('extra_info')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('owner_mobile', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('nfc_card_templates')->nullOnDelete();
            $table->boolean('payment_enabled')->default(false);
            $table->json('payment_settings')->nullable();
            $table->json('sms_settings')->nullable();
            $table->unsignedInteger('visits_count')->default(0);
            $table->timestamp('last_visited_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'expires_at']);
            $table->index('user_id');
            $table->index('owner_mobile');
        });

        Schema::create('nfc_card_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_card_id')->unique()->constrained('nfc_cards')->cascadeOnDelete();
            $table->string('template_slug', 80)->nullable();
            $table->string('primary_color', 20)->default('#076E57');
            $table->string('secondary_color', 20)->default('#042530');
            $table->string('gradient_start', 20)->default('#0B8A6A');
            $table->string('gradient_end', 20)->default('#042530');
            $table->unsignedSmallInteger('gradient_angle')->default(145);
            $table->string('text_color', 20)->default('#FFFFFF');
            $table->string('muted_text_color', 20)->default('#D7EFE6');
            $table->string('page_background', 20)->default('#F4F7F5');
            $table->string('button_color', 20)->default('#076E57');
            $table->string('icon_color', 20)->default('#076E57');
            $table->string('border_color', 20)->default('#E4EEE9');
            $table->string('surface_color', 20)->default('#FFFFFF');
            $table->string('background_image')->nullable();
            $table->unsignedSmallInteger('corner_radius')->default(28);
            $table->unsignedTinyInteger('shadow_strength')->default(2);
            $table->unsignedSmallInteger('logo_size')->default(42);
            $table->string('logo_position', 20)->default('right');
            $table->boolean('show_profile')->default(false);
            $table->boolean('show_phone')->default(true);
            $table->boolean('show_company')->default(true);
            $table->boolean('show_job_title')->default(true);
            $table->boolean('show_nfc_badge')->default(true);
            $table->boolean('show_pattern')->default(true);
            $table->string('theme_mode', 10)->default('dark');
            $table->timestamps();
        });

        Schema::create('nfc_card_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_card_id')->constrained('nfc_cards')->cascadeOnDelete();
            $table->string('action_key', 40);
            $table->string('label');
            $table->string('icon', 40)->default('link');
            $table->string('color', 20)->nullable();
            $table->string('url', 500)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_custom')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['nfc_card_id', 'sort_order']);
        });

        Schema::create('nfc_card_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_card_id')->constrained('nfc_cards')->cascadeOnDelete();
            $table->string('source', 20)->default('direct');
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('visited_at');

            $table->index(['nfc_card_id', 'visited_at']);
            $table->index(['nfc_card_id', 'source']);
        });

        Schema::create('nfc_card_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_card_id')->constrained('nfc_cards')->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->json('meta')->nullable();
            $table->timestamp('created_at');

            $table->index(['nfc_card_id', 'event_type']);
        });

        Schema::create('nfc_payments', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_reference', 64)->unique();
            $table->string('receipt_token', 64)->unique();
            $table->string('receipt_code', 32)->unique();
            $table->foreignId('nfc_card_id')->constrained('nfc_cards')->restrictOnDelete();
            $table->string('payment_source', 20)->default('nfc');
            $table->string('card_code', 32);
            $table->string('card_name');
            $table->string('owner_name');
            $table->foreignId('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payer_name');
            $table->string('payer_mobile', 20);
            $table->unsignedBigInteger('amount');
            $table->string('currency', 8)->default('IRT');
            $table->string('source_currency', 8)->nullable();
            $table->unsignedBigInteger('gateway_amount')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('gateway', 30)->nullable();
            $table->string('gateway_transaction_id', 80)->nullable();
            $table->string('ref_id', 80)->nullable();
            $table->string('tracking_code', 80)->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('failure_reason', 500)->nullable();
            $table->json('verify_response')->nullable();
            $table->string('payer_sms_status', 20)->default('pending');
            $table->string('owner_sms_status', 20)->default('pending');
            $table->string('admin_sms_status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['nfc_card_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('payer_mobile');
            $table->index('tracking_code');
            $table->index('gateway_transaction_id');
        });

        Schema::create('nfc_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_payment_id')->constrained('nfc_payments')->cascadeOnDelete();
            $table->string('recipient_type', 20);
            $table->string('mobile', 20);
            $table->string('event_key', 80);
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['nfc_payment_id', 'recipient_type']);
        });

        Schema::create('nfc_card_slug_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfc_card_id')->constrained('nfc_cards')->cascadeOnDelete();
            $table->string('old_slug', 120)->unique();
            $table->string('new_slug', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfc_card_slug_histories');
        Schema::dropIfExists('nfc_notifications');
        Schema::dropIfExists('nfc_payments');
        Schema::dropIfExists('nfc_card_events');
        Schema::dropIfExists('nfc_card_visits');
        Schema::dropIfExists('nfc_card_actions');
        Schema::dropIfExists('nfc_card_designs');
        Schema::dropIfExists('nfc_cards');
        Schema::dropIfExists('nfc_card_templates');
    }
};
