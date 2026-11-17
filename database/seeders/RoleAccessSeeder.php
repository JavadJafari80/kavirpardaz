<?php

namespace Database\Seeders;

use App\Models\AdminSubsection;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAccessSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::all()->keyBy('role_type');

        $accessMap = [
            'admin' => 'all',
            'support' => [
                'داشبورد',
                'لیست کاربران',
                'افزودن کاربر',
            ],
        ];

        $allSubsections = AdminSubsection::all();

        foreach ($accessMap as $roleType => $subsectionNames) {
            $role = $roles->get($roleType);

            if (! $role) {
                $this->command->warn("نقش {$roleType} پیدا نشد، رد شد.");

                continue;
            }

            if ($subsectionNames === 'all') {
                foreach ($allSubsections as $subsection) {
                    $subsection->roles()->syncWithoutDetaching([$role->id]);
                }
            } else {
                foreach ($allSubsections as $subsection) {
                    if (in_array($subsection->name, $subsectionNames, true)) {
                        $subsection->roles()->syncWithoutDetaching([$role->id]);
                    }
                }
            }
        }

        $this->command->info('Role accesses seeded successfully.');
    }
}
