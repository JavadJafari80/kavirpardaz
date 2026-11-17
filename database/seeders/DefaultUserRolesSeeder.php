<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DefaultUserRolesSeeder extends Seeder
{
    public function run(): void
    {
        $assignments = [
            'admin@admin.com' => 'admin',
            'user@example.com' => 'user',
        ];

        foreach ($assignments as $email => $roleType) {
            $user = User::where('email', $email)->first();
            $role = Role::where('role_type', $roleType)->first();

            if ($user && $role) {
                $user->roles()->sync([$role->id]);
            }
        }
    }
}
