<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Encrypted payloads exceed legacy varchar lengths.
        // Drop indexes that MySQL forbids on unbound TEXT before widening.

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'national_id')) {
            $this->dropIndexIfExists('users', 'users_national_id_index');
            Schema::table('users', function (Blueprint $table) {
                $table->text('national_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('marketer_profiles')) {
            $this->dropIndexIfExists('marketer_profiles', 'marketer_profiles_national_id_index');

            Schema::table('marketer_profiles', function (Blueprint $table) {
                if (Schema::hasColumn('marketer_profiles', 'national_id')) {
                    $table->text('national_id')->nullable()->change();
                }
                if (Schema::hasColumn('marketer_profiles', 'iban')) {
                    $table->text('iban')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('marketer_payout_requests') && Schema::hasColumn('marketer_payout_requests', 'iban')) {
            Schema::table('marketer_payout_requests', function (Blueprint $table) {
                $table->text('iban')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive: do not shrink TEXT back to varchar (would truncate ciphertext).
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // SQLite: attempt drop; ignore if missing.
            try {
                Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                    $blueprint->dropIndex($indexName);
                });
            } catch (\Throwable) {
                // ignore
            }

            return;
        }

        $exists = collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]))->isNotEmpty();
        if ($exists) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
                $blueprint->dropIndex($indexName);
            });
        }
    }
};
