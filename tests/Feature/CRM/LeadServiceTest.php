<?php

namespace Tests\Feature\CRM;

use Packages\Customers\Models\Lead;
use App\Models\User;
use Packages\Customers\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_creation_persists(): void
    {
        $service = app(LeadService::class);
        $lead = $service->create([
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'email' => 'ali@example.com',
            'source' => Lead::SOURCE_WEBSITE,
        ]);

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'status' => Lead::STATUS_NEW,
        ]);
    }

    public function test_duplicate_lead_by_mobile_is_merged(): void
    {
        $service = app(LeadService::class);
        $first = $service->create([
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'source' => Lead::SOURCE_WEBSITE,
        ]);

        $second = $service->create([
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'source' => Lead::SOURCE_DEMO,
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Lead::count());
    }

    public function test_persian_numbers_are_normalized(): void
    {
        $service = app(LeadService::class);
        $lead = $service->create([
            'full_name' => 'حسین رضایی',
            'mobile' => '۰۹۱۲۳۴۵۶۷۸۹',
            'source' => Lead::SOURCE_MANUAL,
        ]);

        $this->assertSame('09123456789', $lead->mobile);
    }

    public function test_lead_assignment(): void
    {
        $lead = Lead::create([
            'full_name' => 'مریم احمدی',
            'mobile' => '09121111111',
            'source' => Lead::SOURCE_WEBSITE,
        ]);

        $user = User::factory()->create();
        $service = app(LeadService::class);
        $service->assign($lead, $user->id);

        $this->assertSame($user->id, $lead->fresh()->assigned_user_id);
    }

    public function test_lead_status_change(): void
    {
        $lead = Lead::create([
            'full_name' => 'جواد اکبری',
            'mobile' => '09122222222',
            'source' => Lead::SOURCE_WEBSITE,
        ]);

        $service = app(LeadService::class);
        $service->changeStatus($lead, Lead::STATUS_CONTACTED);

        $this->assertSame(Lead::STATUS_CONTACTED, $lead->fresh()->status);
    }
}
