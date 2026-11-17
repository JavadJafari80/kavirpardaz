<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('full_name')->after('id');
            $table->string('company_name')->nullable()->after('full_name');
            $table->string('mobile', 20)->nullable()->after('company_name');
            $table->string('email')->nullable()->after('mobile');
            $table->string('national_id', 20)->nullable()->after('email');
            $table->string('source')->comment('website, configurator, consultation, demo, manual')->after('national_id');
            $table->string('status')->default('new')->comment('new, contacted, qualified, converted, lost')->after('source');
            $table->string('priority')->default('medium')->comment('low, medium, high, urgent')->after('status');
            $table->unsignedInteger('assigned_user_id')->nullable()->constrained('users')->nullOnDelete()->after('priority');
            $table->unsignedInteger('product_id')->nullable()->constrained('products')->nullOnDelete()->comment('interested product')->after('assigned_user_id');
            $table->string('interested_service')->nullable()->comment('requested service')->after('product_id');
            $table->decimal('estimated_value', 15, 2)->default(0)->after('interested_service');
            $table->date('follow_up_date')->nullable()->after('estimated_value');
            $table->text('internal_notes')->nullable()->after('follow_up_date');
            $table->unsignedInteger('converted_customer_id')->nullable()->constrained('customers')->nullOnDelete()->after('internal_notes');
            $table->unsignedInteger('converted_quote_id')->nullable()->constrained('quotes')->nullOnDelete()->after('converted_customer_id');
            $table->string('conversion_type')->nullable()->comment('customer, quote')->after('converted_quote_id');
            $table->softDeletes()->after('conversion_type');

            $table->index(['status', 'assigned_user_id']);
            $table->index('source');
            $table->index('mobile');
            $table->index('email');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['status', 'assigned_user_id']);
            $table->dropIndex(['source']);
            $table->dropIndex(['mobile']);
            $table->dropIndex(['email']);
            $table->dropIndex(['created_at']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'full_name', 'company_name', 'mobile', 'email', 'national_id', 'source', 'status', 'priority',
                'assigned_user_id', 'product_id', 'interested_service', 'estimated_value', 'follow_up_date',
                'internal_notes', 'converted_customer_id', 'converted_quote_id', 'conversion_type',
            ]);
        });
    }
};
