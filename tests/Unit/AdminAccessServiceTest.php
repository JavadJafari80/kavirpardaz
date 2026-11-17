<?php

namespace Tests\Unit;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_exact_subsection_path(): void
    {
        [$user, $subsection] = $this->makeUserWithSubsection('/admin/users');

        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/users'));
    }

    public function test_user_can_access_child_routes_of_subsection(): void
    {
        [$user] = $this->makeUserWithSubsection('/admin/users');

        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/users/5/edit'));
        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/users/create'));
    }

    public function test_user_cannot_access_unrelated_admin_paths(): void
    {
        [$user] = $this->makeUserWithSubsection('/admin/users');

        $this->assertFalse(AdminAccessService::userCanAccessPath($user, 'admin/setting'));
        $this->assertFalse(AdminAccessService::userCanAccessPath($user, 'admin/roles'));
    }

    public function test_specific_subsection_does_not_grant_sibling_paths(): void
    {
        [$user] = $this->makeUserWithSubsection('/admin/users/create');

        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/users/create'));
        $this->assertFalse(AdminAccessService::userCanAccessPath($user, 'admin/users'));
        $this->assertFalse(AdminAccessService::userCanAccessPath($user, 'admin/users/2/edit'));
    }

    public function test_settings_path_alias_grants_access_for_legacy_link(): void
    {
        [$user] = $this->makeUserWithSubsection('/admin/setting');

        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/settings'));
        $this->assertTrue(AdminAccessService::userCanAccessPath($user, 'admin/setting'));
    }

    private function makeUserWithSubsection(string $link): array
    {
        $role = Role::create([
            'role_name' => 'تست',
            'role_type' => 'support',
        ]);

        $section = AdminSection::create([
            'name' => 'تست',
            'icon' => 'fas fa-gauge-high',
        ]);

        $subsection = AdminSubsection::create([
            'name' => 'زیرمنوی تست',
            'link' => $link,
            'icon' => 'fas fa-link',
            'section_id' => $section->id,
        ]);

        $subsection->roles()->attach($role->id);

        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return [$user->fresh('roles'), $subsection];
    }
}
