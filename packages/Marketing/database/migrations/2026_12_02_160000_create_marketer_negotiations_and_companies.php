<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('company_national_id', 20)->nullable();
            $table->string('company_national_id_hash', 64)->nullable()->index();
            $table->string('registration_code', 50)->nullable();
            $table->string('economic_code', 50)->nullable();
            $table->string('economic_code_hash', 64)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('company_national_id');
            $table->index('economic_code');
        });

        Schema::create('marketer_negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 40)->default('new')->index();
            $table->unsignedTinyInteger('purchase_probability')->nullable();
            $table->decimal('estimated_amount', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->date('negotiation_date')->nullable();
            $table->foreignId('interested_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('source', 40)->nullable()->index();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['marketer_user_id', 'status']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('marketer_negotiation_company', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negotiation_id')->constrained('marketer_negotiations')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['negotiation_id', 'company_id']);
        });

        Schema::table('marketer_orders', function (Blueprint $table) {
            $table->foreignId('negotiation_id')->nullable()->after('customer_id')->constrained('marketer_negotiations')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->after('negotiation_id')->constrained('companies')->nullOnDelete();
            $table->index(['negotiation_id', 'status']);
            $table->index(['company_id', 'status']);
        });

        Schema::table('marketer_customer_activities', function (Blueprint $table) {
            $table->foreignId('negotiation_id')->nullable()->after('customer_id')->constrained('marketer_negotiations')->nullOnDelete();
            $table->index(['negotiation_id', 'activity_date']);
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('marketer_customer_activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('negotiation_id');
        });

        Schema::table('marketer_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('negotiation_id');
            $table->dropConstrainedForeignId('company_id');
        });

        Schema::dropIfExists('marketer_negotiation_company');
        Schema::dropIfExists('marketer_negotiations');
        Schema::dropIfExists('companies');
    }

    private function backfill(): void
    {
        $customers = DB::table('customers')
            ->whereNull('deleted_at')
            ->where(function ($q) {
                $q->whereNotNull('marketer_user_id')
                    ->orWhere('source', 'marketer')
                    ->orWhereNotNull('negotiation_status');
            })
            ->orderBy('id')
            ->get();

        foreach ($customers as $customer) {
            if (! $customer->marketer_user_id) {
                continue;
            }

            $negotiationId = DB::table('marketer_negotiations')->insertGetId([
                'customer_id' => $customer->id,
                'marketer_user_id' => $customer->marketer_user_id,
                'status' => $customer->negotiation_status ?: 'new',
                'purchase_probability' => $customer->purchase_probability,
                'estimated_amount' => $customer->estimated_amount,
                'notes' => $customer->negotiation_notes,
                'negotiation_date' => $customer->negotiation_date,
                'interested_product_id' => $customer->interested_product_id,
                'source' => $customer->source ?: 'marketer',
                'lead_id' => $customer->lead_id,
                'created_at' => $customer->created_at ?? now(),
                'updated_at' => $customer->updated_at ?? now(),
            ]);

            $companyId = null;
            $hasCompany = filled($customer->company_name)
                || filled($customer->company_national_id)
                || filled($customer->economic_code)
                || filled($customer->registration_code)
                || filled($customer->company_address);

            if ($hasCompany) {
                $companyId = $this->findOrCreateCompany($customer);
                DB::table('marketer_negotiation_company')->insert([
                    'negotiation_id' => $negotiationId,
                    'company_id' => $companyId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('marketer_orders')
                ->where('customer_id', $customer->id)
                ->whereNull('negotiation_id')
                ->update([
                    'negotiation_id' => $negotiationId,
                    'company_id' => $companyId,
                ]);

            DB::table('marketer_customer_activities')
                ->where('customer_id', $customer->id)
                ->whereNull('negotiation_id')
                ->update(['negotiation_id' => $negotiationId]);
        }
    }

    private function findOrCreateCompany(object $customer): int
    {
        $hash = $customer->company_national_id_hash ?? null;
        if ($hash) {
            $existing = DB::table('companies')
                ->where('company_national_id_hash', $hash)
                ->whereNull('deleted_at')
                ->value('id');
            if ($existing) {
                return (int) $existing;
            }
        }

        $economicHash = $customer->economic_code_hash ?? null;
        if ($economicHash && filled($customer->economic_code)) {
            $existing = DB::table('companies')
                ->where('economic_code_hash', $economicHash)
                ->whereNull('deleted_at')
                ->value('id');
            if ($existing) {
                return (int) $existing;
            }
        }

        return (int) DB::table('companies')->insertGetId([
            'name' => $customer->company_name ?: ('شرکت مشتری #'.$customer->id),
            'company_national_id' => $customer->company_national_id,
            'company_national_id_hash' => $customer->company_national_id_hash,
            'registration_code' => $customer->registration_code,
            'economic_code' => $customer->economic_code,
            'economic_code_hash' => $customer->economic_code_hash,
            'address' => $customer->company_address,
            'postal_code' => $customer->company_postal_code,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
