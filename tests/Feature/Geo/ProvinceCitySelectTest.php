<?php

namespace Tests\Feature\Geo;

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Account\Http\Livewire\ProfileForm;
use Tests\TestCase;

class ProvinceCitySelectTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_form_cascades_province_to_city_and_stores_city_name(): void
    {
        $province = Province::query()->create(['name' => 'خراسان رضوی']);
        $city = City::query()->create(['name' => 'مشهد', 'province_id' => $province->id]);
        City::query()->create(['name' => 'نیشابور', 'province_id' => $province->id]);
        City::query()->create([
            'name' => 'تهران',
            'province_id' => Province::query()->create(['name' => 'تهران'])->id,
        ]);

        $user = User::factory()->create(['city' => null]);

        Livewire::actingAs($user)
            ->test(ProfileForm::class)
            ->set('provinceId', $province->id)
            ->assertSet('cityId', null)
            ->assertSet('city', '')
            ->set('cityId', $city->id)
            ->assertSet('city', 'مشهد')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('مشهد', $user->fresh()->city);
    }

    public function test_changing_province_clears_previous_city(): void
    {
        $p1 = Province::query()->create(['name' => 'استان یک']);
        $p2 = Province::query()->create(['name' => 'استان دو']);
        $c1 = City::query()->create(['name' => 'شهر یک', 'province_id' => $p1->id]);
        City::query()->create(['name' => 'شهر دو', 'province_id' => $p2->id]);

        $user = User::factory()->create(['city' => 'شهر یک']);

        Livewire::actingAs($user)
            ->test(ProfileForm::class)
            ->assertSet('provinceId', $p1->id)
            ->assertSet('cityId', $c1->id)
            ->set('provinceId', $p2->id)
            ->assertSet('cityId', null)
            ->assertSet('city', '');
    }
}
