<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'ادمین',
                'email' => 'admin@admin.com',
                'password' => Hash::make('admin123'),
                'email_verified_at' => Carbon::now(),
                'gender' => 'male',
                'phone' => '09123456789',
            ],
            [
                'name' => 'کاربر عادی',
                'email' => 'user@example.com',
                'password' => Hash::make('user123'),
                'email_verified_at' => Carbon::now(),
                'gender' => 'male',
                'phone' => '09129876543',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
