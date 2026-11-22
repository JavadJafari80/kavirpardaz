<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Backward-compatible alias — prefer SmsSystemSeeder on deploy.
 */
class SmsPatternSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SmsSystemSeeder::class);
    }
}
