<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('marketer_profiles')) {
            Schema::table('marketer_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('marketer_profiles', 'father_name')) {
                    $table->string('father_name', 100)->nullable()->after('national_id');
                }
                if (! Schema::hasColumn('marketer_profiles', 'national_id_hash')) {
                    $table->string('national_id_hash', 64)->nullable()->index()->after('national_id');
                }
                if (! Schema::hasColumn('marketer_profiles', 'iban_ownership_confirmed')) {
                    $table->boolean('iban_ownership_confirmed')->default(false)->after('iban');
                }
                if (! Schema::hasColumn('marketer_profiles', 'iban_ownership_confirmed_at')) {
                    $table->timestamp('iban_ownership_confirmed_at')->nullable()->after('iban_ownership_confirmed');
                }
                if (! Schema::hasColumn('marketer_profiles', 'assigned_agent_id')) {
                    $table->foreignId('assigned_agent_id')->nullable()->after('reviewed_by')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('marketer_profiles', 'last_follow_up_at')) {
                    $table->timestamp('last_follow_up_at')->nullable()->after('assigned_agent_id');
                }
                if (! Schema::hasColumn('marketer_profiles', 'follow_up_notes')) {
                    $table->text('follow_up_notes')->nullable()->after('last_follow_up_at');
                }
                if (! Schema::hasColumn('marketer_profiles', 'profile_completed_at')) {
                    $table->timestamp('profile_completed_at')->nullable()->after('terms_accepted_at');
                }
                if (! Schema::hasColumn('marketer_profiles', 'general_contract_accepted_at')) {
                    $table->timestamp('general_contract_accepted_at')->nullable()->after('profile_completed_at');
                }
                if (! Schema::hasColumn('marketer_profiles', 'final_contract_accepted_at')) {
                    $table->timestamp('final_contract_accepted_at')->nullable()->after('general_contract_accepted_at');
                }
            });
        }

        if (Schema::hasTable('marketer_commission_rates') && ! Schema::hasColumn('marketer_commission_rates', 'cooperation_status')) {
            Schema::table('marketer_commission_rates', function (Blueprint $table) {
                $table->string('cooperation_status', 20)->default('agreed')->after('rate_percent');
                $table->index(['marketer_user_id', 'cooperation_status'], 'mcr_user_coop_status_idx');
            });
        }

        if (! Schema::hasTable('marketer_contract_templates')) {
            Schema::create('marketer_contract_templates', function (Blueprint $table) {
                $table->id();
                $table->string('type', 40)->index();
                $table->unsignedInteger('version');
                $table->string('title', 200);
                $table->longText('body_html');
                $table->boolean('is_active')->default(false)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['type', 'version']);
            });
        }

        if (! Schema::hasTable('marketer_contracts')) {
            Schema::create('marketer_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('marketer_profile_id')->constrained('marketer_profiles')->cascadeOnDelete();
                $table->string('type', 20)->index();
                $table->string('contract_number', 40)->unique();
                $table->foreignId('template_id')->nullable()->constrained('marketer_contract_templates')->nullOnDelete();
                $table->unsignedInteger('template_version')->nullable();
                $table->string('status', 30)->default('issued')->index();
                $table->json('company_snapshot')->nullable();
                $table->json('marketer_snapshot')->nullable();
                $table->json('rates_snapshot')->nullable();
                $table->longText('body_html');
                $table->string('body_hash', 64);
                $table->string('pdf_path')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('issued_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
                $table->index(['marketer_user_id', 'type', 'status'], 'mc_user_type_status_idx');
            });
        }

        if (! Schema::hasTable('marketer_contract_acceptances')) {
            Schema::create('marketer_contract_acceptances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('marketer_contract_id')->constrained('marketer_contracts')->restrictOnDelete();
                $table->foreignId('marketer_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('contract_type', 20);
                $table->string('contract_number', 40);
                $table->unsignedInteger('template_version')->nullable();
                $table->string('body_hash', 64);
                $table->json('company_snapshot')->nullable();
                $table->json('marketer_snapshot')->nullable();
                $table->json('rates_snapshot')->nullable();
                $table->longText('body_html');
                $table->string('status', 20)->default('accepted');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('accepted_at');
                $table->timestamps();
                $table->unique(['marketer_contract_id', 'marketer_user_id'], 'mca_contract_user_unique');
                $table->index(['marketer_user_id', 'contract_type'], 'mca_user_type_idx');
            });
        }

        if (! Schema::hasTable('marketer_application_notes')) {
            Schema::create('marketer_application_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('marketer_profile_id')->constrained('marketer_profiles')->cascadeOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->string('type', 30)->default('note');
                $table->text('body');
                $table->timestamps();
                $table->index(['marketer_profile_id', 'created_at']);
            });
        }

        $this->backfillStatusesAndHashes();
        $this->seedDefaultCompanySettings();
    }

    public function down(): void
    {
        Schema::dropIfExists('marketer_application_notes');
        Schema::dropIfExists('marketer_contract_acceptances');
        Schema::dropIfExists('marketer_contracts');
        Schema::dropIfExists('marketer_contract_templates');

        if (Schema::hasColumn('marketer_commission_rates', 'cooperation_status')) {
            Schema::table('marketer_commission_rates', function (Blueprint $table) {
                $table->dropIndex('mcr_user_coop_status_idx');
                $table->dropColumn('cooperation_status');
            });
        }

        if (Schema::hasTable('marketer_profiles')) {
            Schema::table('marketer_profiles', function (Blueprint $table) {
                if (Schema::hasColumn('marketer_profiles', 'assigned_agent_id')) {
                    $table->dropConstrainedForeignId('assigned_agent_id');
                }
                foreach ([
                    'father_name',
                    'national_id_hash',
                    'iban_ownership_confirmed',
                    'iban_ownership_confirmed_at',
                    'last_follow_up_at',
                    'follow_up_notes',
                    'profile_completed_at',
                    'general_contract_accepted_at',
                    'final_contract_accepted_at',
                ] as $column) {
                    if (Schema::hasColumn('marketer_profiles', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    private function backfillStatusesAndHashes(): void
    {
        if (! Schema::hasTable('marketer_profiles')) {
            return;
        }

        $profiles = DB::table('marketer_profiles')->orderBy('id')->get();
        foreach ($profiles as $profile) {
            $updates = [];

            if (! empty($profile->national_id) && empty($profile->national_id_hash ?? null)) {
                $digits = preg_replace('/\D+/', '', (string) $profile->national_id);
                if ($digits !== '') {
                    $key = (string) config('app.key');
                    if (str_starts_with($key, 'base64:')) {
                        $key = base64_decode(substr($key, 7)) ?: $key;
                    }
                    $updates['national_id_hash'] = hash_hmac('sha256', $digits, $key);
                }
            }

            if (($profile->status ?? null) === 'pending') {
                if (! empty($profile->terms_accepted)) {
                    $updates['status'] = 'awaiting_contact';
                    if (empty($profile->general_contract_accepted_at ?? null)) {
                        $updates['general_contract_accepted_at'] = $profile->terms_accepted_at ?? now();
                    }
                } else {
                    $updates['status'] = 'general_contract_pending';
                }
            }

            if ($updates !== []) {
                DB::table('marketer_profiles')->where('id', $profile->id)->update($updates);
            }
        }

        if (Schema::hasColumn('marketer_commission_rates', 'cooperation_status')) {
            DB::table('marketer_commission_rates')
                ->where(function ($q) {
                    $q->whereNull('cooperation_status')->orWhere('cooperation_status', '');
                })
                ->update(['cooperation_status' => 'agreed']);
        }
    }

    private function seedDefaultCompanySettings(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'marketer_contract.company_name' => 'شرکت کویر پرداز ارگ',
            'marketer_contract.registration_number' => '',
            'marketer_contract.national_id' => '',
            'marketer_contract.representative_name' => '',
            'marketer_contract.representative_title' => '',
            'marketer_contract.address' => '',
            'marketer_contract.phone' => '',
            'marketer_contract.settlement_terms' => 'پرداخت پورسانت مطابق نرخ‌های توافق‌شده در پیوست اختصاصی و پس از تأیید نهایی سفارش انجام می‌شود.',
        ];

        foreach ($defaults as $key => $value) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'type' => 'string',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
