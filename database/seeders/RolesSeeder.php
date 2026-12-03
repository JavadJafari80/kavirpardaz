<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'role_name' => 'مدیر کل',
                'role_type' => 'admin',
            ],
            [
                'role_name' => 'پشتیبان',
                'role_type' => 'support',
            ],
            [
                'role_name' => 'کاربر عادی',
                'role_type' => 'user',
            ],
            [
                'role_name' => 'بازاریاب',
                'role_type' => 'marketer',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['role_type' => $role['role_type']],
                ['role_name' => $role['role_name']]
            );
        }
    }
}
