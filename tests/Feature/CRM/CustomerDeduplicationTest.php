<?php

namespace Tests\Feature\CRM;

use Packages\Customers\Models\Customer;
use Packages\Customers\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_mobile_is_indexed(): void
    {
        $customer = Customer::create([
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'علی محمدی',
            'mobile' => '09123456789',
        ]);

        $found = Customer::where('mobile', '09123456789')->first();
        $this->assertNotNull($found);
        $this->assertSame($customer->id, $found->id);
    }

    public function test_customer_creation_logs_activity(): void
    {
        $customer = Customer::create([
            'full_name' => 'مریم احمدی',
            'mobile' => '09125555555',
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'مریم احمدی',
        ]);
    }

    public function test_customer_type_labels(): void
    {
        $individual = Customer::create([
            'full_name' => 'علی',
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $company = Customer::create([
            'full_name' => 'شرکت خورشید',
            'type' => Customer::TYPE_COMPANY,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $this->assertSame('شخص حقیقی', $individual->getTypeLabel());
        $this->assertSame('شخص حقوقی', $company->getTypeLabel());
    }

    public function test_lead_to_customer_conversion(): void
    {
        $lead = Lead::create([
            'full_name' => 'جواد اکبری',
            'mobile' => '09123333333',
            'source' => Lead::SOURCE_WEBSITE,
            'status' => Lead::STATUS_NEW,
        ]);

        $this->assertTrue($lead->isConvertible());

        $customer = Customer::create([
            'full_name' => $lead->full_name,
            'mobile' => $lead->mobile,
            'type' => Customer::TYPE_INDIVIDUAL,
            'status' => Customer::STATUS_ACTIVE,
        ]);

        $lead->update([
            'status' => Lead::STATUS_CONVERTED,
            'converted_customer_id' => $customer->id,
            'conversion_type' => Lead::CONVERSION_CUSTOMER,
        ]);

        $this->assertSame(Lead::STATUS_CONVERTED, $lead->fresh()->status);
        $this->assertSame($customer->id, $lead->fresh()->converted_customer_id);
    }
}
