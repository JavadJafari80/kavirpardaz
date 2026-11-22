<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normalize pivot table name to snake_case `user_role`.
 *
 * Legacy name `user_Role` breaks on case-sensitive MySQL (typical Linux hosts).
 */
return new class extends Migration
{
    public function up(): void
    {
        $hasCanonical = Schema::hasTable('user_role');
        $hasLegacy = $this->hasTableCaseSensitive('user_Role') && ! $hasCanonical;

        if ($hasLegacy && ! $hasCanonical) {
            Schema::rename('user_Role', 'user_role');
            $hasCanonical = true;
        }

        if (! $hasCanonical) {
            Schema::create('user_role', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamps();

                $table->unique(['user_id', 'role_id']);
                $table->index('role_id');
            });
        }
    }

    public function down(): void
    {
        // Keep canonical snake_case; do not restore mixed-case legacy name.
    }

    private function hasTableCaseSensitive(string $table): bool
    {
        try {
            $database = DB::getDatabaseName();
            $row = DB::selectOne(
                'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1',
                [$database, $table]
            );

            return $row !== null;
        } catch (\Throwable) {
            return Schema::hasTable($table);
        }
    }
};
