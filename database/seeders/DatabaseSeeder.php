<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            AdminUsersSeeder::class,
            AdminSectionsSeeder::class,
            RoleAccessSeeder::class,
            DefaultUserRolesSeeder::class,
        ]);
    }
}
