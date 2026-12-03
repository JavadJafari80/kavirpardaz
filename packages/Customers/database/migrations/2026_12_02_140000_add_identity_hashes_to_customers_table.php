<?php

use App\Services\Security\SensitiveIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('national_id_hash', 64)->nullable()->after('national_id');
            $table->string('company_national_id_hash', 64)->nullable()->after('company_national_id');
            $table->string('economic_code_hash', 64)->nullable()->after('economic_code');

            $table->index('national_id_hash');
            $table->index('company_national_id_hash');
            $table->index('economic_code_hash');
        });

        // Dual-write blind indexes for existing plaintext rows (no destructive rewrite).
        DB::table('customers')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('customers')->where('id', $row->id)->update([
                    'national_id_hash' => SensitiveIdentity::hash($row->national_id),
                    'company_national_id_hash' => SensitiveIdentity::hash($row->company_national_id ?? null),
                    'economic_code_hash' => SensitiveIdentity::hash($row->economic_code ?? null),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['national_id_hash']);
            $table->dropIndex(['company_national_id_hash']);
            $table->dropIndex(['economic_code_hash']);
            $table->dropColumn(['national_id_hash', 'company_national_id_hash', 'economic_code_hash']);
        });
    }
};
