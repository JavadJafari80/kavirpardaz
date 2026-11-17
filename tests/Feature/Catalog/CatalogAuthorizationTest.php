<?php

namespace Tests\Feature\Catalog;

use App\Models\AdminSection;
use App\Models\AdminSubsection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function actingWithAccess(string $link): User
    {
        $role = Role::create(['role_name' => 'مدیر تست', 'role_type' => 'admin']);

        $section = AdminSection::create(['name' => 'بخش تست', 'icon' => 'fas fa-box']);
        $subsection = AdminSubsection::create([
            'name' => 'زیرمنو تست',
            'link' => $link,
            'icon' => 'fas fa-tag',
            'section_id' => $section->id,
        ]);
        $subsection->roles()->attach($role->id);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    private function actingAdminWithoutAccess(): User
    {
        $role = Role::create(['role_name' => 'مدیر بدون دسترسی', 'role_type' => 'admin']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_catalog_routes_require_role_access(): void
    {
        $routes = [
            '/admin/catalog/products',
            '/admin/catalog/categories',
            '/admin/catalog/attributes',
            '/admin/catalog/packages',
            '/admin/catalog/dependencies',
            '/admin/catalog/prices',
            '/admin/catalog/discounts',
            '/admin/catalog/tax-rates',
            '/admin/catalog/price-history',
            '/admin/catalog/pricing-plans',
        ];

        foreach ($routes as $route) {
            $user = $this->actingWithAccess($route);

            $response = $this->actingAs($user)->get($route);

            $response->assertStatus(200);
        }
    }

    public function test_admin_without_subsection_access_receives_403(): void
    {
        $user = $this->actingAdminWithoutAccess();

        $response = $this->actingAs($user)->get('/admin/catalog/products');

        $response->assertRedirect('/403');
    }

    public function test_unverified_user_cannot_reach_catalog(): void
    {
        $role = Role::create(['role_name' => 'مدیر', 'role_type' => 'admin']);

        $section = AdminSection::create(['name' => 'بخش تست', 'icon' => 'fas fa-box']);
        $subsection = AdminSubsection::create([
            'name' => 'محصولات',
            'link' => '/admin/catalog/products',
            'icon' => 'fas fa-box',
            'section_id' => $section->id,
        ]);
        $subsection->roles()->attach($role->id);

        $user = User::factory()->unverified()->create();
        $user->roles()->attach($role->id);

        $response = $this->actingAs($user)->get('/admin/catalog/products');

        $response->assertStatus(302);
    }
}
