<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('status', 30)->default('pending')->index();
            $table->string('national_id', 20)->nullable()->index();
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $table->text('marketing_experience')->nullable();
            $table->boolean('terms_accepted')->default(false);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('iban', 34)->nullable();
            $table->string('bank_account_holder', 150)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->text('status_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('commission_debt', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('marketer_user_id')->nullable()->after('assigned_user_id')->constrained('users')->nullOnDelete();
            $table->string('first_name', 100)->nullable()->after('full_name');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('company_national_id', 20)->nullable()->after('national_id');
            $table->string('registration_code', 50)->nullable()->after('company_national_id');
            $table->string('economic_code', 50)->nullable()->after('registration_code');
            $table->text('company_address')->nullable()->after('address');
            $table->string('company_postal_code', 20)->nullable()->after('company_address');
            $table->unsignedTinyInteger('purchase_probability')->nullable();
            $table->decimal('estimated_amount', 15, 2)->nullable();
            $table->text('negotiation_notes')->nullable();
            $table->date('negotiation_date')->nullable();
            $table->string('negotiation_status', 40)->nullable()->index();
            $table->foreignId('interested_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('source', 40)->nullable()->index();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();

            $table->index('marketer_user_id');
            $table->index('company_national_id');
            $table->index('economic_code');
        });

        Schema::create('customer_ownership_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('from_marketer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_marketer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->timestamps();
        });

        Schema::create('marketer_customer_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);
            $table->date('activity_date');
            $table->text('description');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'activity_date']);
        });

        Schema::create('marketer_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->string('calculator_type', 30)->nullable();
            $table->string('pricing_plan_slug')->nullable();
            $table->json('selection_snapshot')->nullable();
            $table->decimal('base_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('final_amount', 15, 2)->default(0);
            $table->decimal('approved_amount', 15, 2)->nullable();
            $table->text('marketer_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('status_reason')->nullable();
            $table->boolean('is_inquiry')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['marketer_user_id', 'status']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('marketer_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketer_order_id')->constrained('marketer_orders')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('product_commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('products')->cascadeOnDelete();
            $table->decimal('rate_percent', 8, 4);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketer_commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('rate_percent', 8, 4);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['marketer_user_id', 'product_id']);
        });

        Schema::create('marketer_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketer_order_id')->unique()->constrained('marketer_orders')->cascadeOnDelete();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('sale_amount', 15, 2);
            $table->decimal('rate_percent', 8, 4);
            $table->string('rate_source', 30);
            $table->decimal('commission_amount', 15, 2);
            $table->string('status', 30)->default('credited')->index();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('marketer_payout_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('iban', 34);
            $table->string('account_holder', 150);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('status_reason')->nullable();
            $table->string('payment_tracking_code', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->decimal('paid_amount', 15, 2)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reserve_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->foreignId('release_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketer_payout_requests');
        Schema::dropIfExists('marketer_commissions');
        Schema::dropIfExists('marketer_commission_rates');
        Schema::dropIfExists('product_commission_rates');
        Schema::dropIfExists('marketer_order_events');
        Schema::dropIfExists('marketer_orders');
        Schema::dropIfExists('marketer_customer_activities');
        Schema::dropIfExists('customer_ownership_transfers');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('interested_product_id');
            $table->dropConstrainedForeignId('lead_id');
            $table->dropConstrainedForeignId('marketer_user_id');
            $table->dropColumn([
                'first_name',
                'last_name',
                'company_national_id',
                'registration_code',
                'economic_code',
                'company_address',
                'company_postal_code',
                'purchase_probability',
                'estimated_amount',
                'negotiation_notes',
                'negotiation_date',
                'negotiation_status',
                'source',
            ]);
        });

        Schema::dropIfExists('marketer_profiles');
    }
};
