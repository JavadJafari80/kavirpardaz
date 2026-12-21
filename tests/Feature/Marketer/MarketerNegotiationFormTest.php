<?php

namespace Tests\Feature\Marketer;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Packages\Marketing\Http\Livewire\Panel\CustomersIndex;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Services\MarketerNegotiationService;
use Tests\TestCase;

class MarketerNegotiationFormTest extends TestCase
{
    use RefreshDatabase;

    private User $marketer;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['role_name' => 'بازاریاب', 'role_type' => 'marketer']);
        $this->marketer = $this->makeApprovedMarketer('09121116601');
        $this->other = $this->makeApprovedMarketer('09121116602');
    }

    public function test_negotiations_page_loads_existing_jalali_picker_assets(): void
    {
        $this->actingAs($this->marketer)
            ->get(route('marketer.negotiations'))
            ->assertOk()
            ->assertSee('kp-jalali-picker.js', false)
            ->assertSee('kp-amount-input.js', false);
    }

    public function test_create_form_keeps_readonly_jalali_date_and_amount_formatter(): void
    {
        Livewire::actingAs($this->marketer)
            ->test(CustomersIndex::class)
            ->call('openCreateForm')
            ->assertSee('تاریخ مذاکره', false)
            ->assertSeeHtml('readonly')
            ->assertSeeHtml('data-kp-amount')
            ->assertSeeHtml('negotiation_date');
    }

    public function test_complete_save_creates_exactly_one_negotiation(): void
    {
        $this->fillValidForm()
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false)
            ->assertSee('مذاکره جدید ثبت شد.');

        $this->assertSame(1, MarketerNegotiation::query()->where('marketer_user_id', $this->marketer->id)->count());

        $negotiation = MarketerNegotiation::query()->where('marketer_user_id', $this->marketer->id)->firstOrFail();
        $this->assertSame('1000000.00', (string) $negotiation->estimated_amount);
        $this->assertSame(now()->toDateString(), optional($negotiation->negotiation_date)?->format('Y-m-d'));
        $this->assertSame(1, $negotiation->companies()->count());
    }

    public function test_formatted_amount_is_stored_without_separators(): void
    {
        $this->fillValidForm(['estimated_amount' => '1,500,000,000'])
            ->call('save')
            ->assertHasNoErrors();

        $negotiation = MarketerNegotiation::query()->where('marketer_user_id', $this->marketer->id)->firstOrFail();
        $this->assertSame('1500000000.00', (string) $negotiation->estimated_amount);
        $this->assertSame(1, MarketerNegotiation::query()->count());
    }

    public function test_missing_customer_name_shows_validation_error_and_keeps_input(): void
    {
        $this->fillValidForm(['first_name' => '', 'last_name' => 'حفظ‌شده'])
            ->call('save')
            ->assertHasErrors(['first_name' => 'required'])
            ->assertSee('نام مشتری الزامی است.')
            ->assertSet('last_name', 'حفظ‌شده')
            ->assertSet('showForm', true);

        $this->assertSame(0, MarketerNegotiation::query()->count());
    }

    public function test_missing_date_shows_validation_error(): void
    {
        $this->fillValidForm(['negotiation_date' => ''])
            ->call('save')
            ->assertHasErrors(['negotiation_date' => 'required'])
            ->assertSee('تاریخ مذاکره الزامی است.')
            ->assertSet('first_name', 'رضا')
            ->assertSet('showForm', true);

        $this->assertSame(0, MarketerNegotiation::query()->count());
    }

    public function test_invalid_date_shows_validation_error(): void
    {
        $this->fillValidForm(['negotiation_date' => 'not-a-date'])
            ->call('save')
            ->assertHasErrors(['negotiation_date' => 'date'])
            ->assertSee('تاریخ مذاکره نامعتبر است.')
            ->assertSet('showForm', true);

        $this->assertSame(0, MarketerNegotiation::query()->count());
    }

    public function test_invalid_amount_shows_validation_error(): void
    {
        $this->fillValidForm(['estimated_amount' => 'abc'])
            ->call('save')
            ->assertHasErrors(['estimated_amount'])
            ->assertSee('مبلغ احتمالی باید یک عدد معتبر باشد.')
            ->assertSet('first_name', 'رضا')
            ->assertSet('showForm', true);

        $this->assertSame(0, MarketerNegotiation::query()->count());
    }

    public function test_missing_company_shows_validation_error(): void
    {
        Livewire::actingAs($this->marketer)
            ->test(CustomersIndex::class)
            ->call('openCreateForm')
            ->set('first_name', 'رضا')
            ->set('companies', [['name' => '', 'company_national_id' => '', 'registration_code' => '', 'economic_code' => '', 'address' => '', 'postal_code' => '', 'phone' => '']])
            ->call('save')
            ->assertHasErrors(['companies'])
            ->assertSee('حداقل یک شرکت اضافه یا انتخاب کنید.')
            ->assertSet('first_name', 'رضا')
            ->assertSet('showForm', true);
    }

    public function test_repeated_identical_submit_does_not_create_duplicate(): void
    {
        Cache::flush();

        $component = $this->fillValidForm();
        $component->call('save')->assertHasNoErrors();

        $this->assertSame(1, MarketerNegotiation::query()->count());

        $this->fillValidForm()
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, MarketerNegotiation::query()->count());
    }

    public function test_database_error_shows_message_and_is_logged(): void
    {
        Log::spy();

        $this->partialMock(MarketerNegotiationService::class, function ($mock) {
            $mock->shouldReceive('create')->once()->andThrow(new \RuntimeException('simulated db failure'));
        });

        $this->fillValidForm()
            ->call('save')
            ->assertHasErrors(['form'])
            ->assertSee('ذخیره مذاکره با خطا مواجه شد. لطفاً دوباره تلاش کنید.')
            ->assertSet('first_name', 'رضا')
            ->assertSet('showForm', true);

        Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context) {
            return $message === 'marketer.negotiation_save_failed'
                && ($context['message'] ?? null) === 'simulated db failure';
        })->once();

        $this->assertSame(0, MarketerNegotiation::query()->count());
    }

    public function test_other_marketer_cannot_edit_foreign_negotiation(): void
    {
        $negotiation = app(MarketerNegotiationService::class)->create(
            $this->marketer,
            ['first_name' => 'مالک', 'mobile' => '09123336601'],
            ['negotiation_date' => now()->toDateString()],
            [['name' => 'شرکت مالک']],
        );

        Livewire::actingAs($this->other)
            ->test(CustomersIndex::class)
            ->call('openEditForm', $negotiation->id)
            ->assertForbidden();
    }

    public function test_service_create_for_new_customer_inserts_one_negotiation(): void
    {
        app(MarketerNegotiationService::class)->create(
            $this->marketer,
            ['first_name' => 'یکتا', 'mobile' => '09123336602'],
            ['estimated_amount' => '25000000', 'negotiation_date' => now()->toDateString()],
            [['name' => 'شرکت یکتا']],
        );

        $this->assertSame(1, MarketerNegotiation::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fillValidForm(array $overrides = [])
    {
        $payload = array_merge([
            'first_name' => 'رضا',
            'last_name' => 'محمدی',
            'mobile' => '09123336600',
            'estimated_amount' => '1,000,000',
            'negotiation_date' => now()->toDateString(),
            'notes' => 'جلسه اول',
            'companies' => [[
                'name' => 'شرکت آزمون',
                'company_national_id' => '',
                'registration_code' => '',
                'economic_code' => '',
                'address' => '',
                'postal_code' => '',
                'phone' => '',
            ]],
        ], $overrides);

        $component = Livewire::actingAs($this->marketer)
            ->test(CustomersIndex::class)
            ->call('openCreateForm');

        foreach ($payload as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    private function makeApprovedMarketer(string $phone): User
    {
        $user = User::factory()->create(['phone' => $phone]);
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => Role::where('role_type', 'marketer')->first()->id,
        ]);
        MarketerProfile::create([
            'user_id' => $user->id,
            'status' => MarketerProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        return $user;
    }
}
