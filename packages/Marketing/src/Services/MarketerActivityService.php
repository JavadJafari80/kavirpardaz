<?php

namespace Packages\Marketing\Services;

use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerCustomerActivity;
use Packages\Marketing\Models\MarketerNegotiation;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Validation\ValidationException;

class MarketerActivityService
{
    public function __construct(private MarketerCustomerService $customers) {}

    /**
     * @param  array{type: string, activity_date: string, description: string}  $data
     */
    public function record(Customer $customer, User $marketer, array $data): MarketerCustomerActivity
    {
        $this->customers->assertApprovedMarketer($marketer);
        $this->customers->assertOwns($customer, $marketer);

        if (! isset(MarketerCustomerActivity::TYPES[$data['type'] ?? ''])) {
            throw ValidationException::withMessages(['type' => 'نوع فعالیت نامعتبر است.']);
        }

        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '') {
            throw ValidationException::withMessages(['description' => 'توضیح فعالیت الزامی است.']);
        }

        $negotiationId = $data['negotiation_id'] ?? MarketerNegotiation::query()
            ->where('customer_id', $customer->id)
            ->where('marketer_user_id', $marketer->id)
            ->orderByDesc('id')
            ->value('id');

        $activity = MarketerCustomerActivity::query()->create([
            'customer_id' => $customer->id,
            'negotiation_id' => $negotiationId,
            'marketer_user_id' => $marketer->id,
            'type' => $data['type'],
            'activity_date' => $data['activity_date'] ?? now()->toDateString(),
            'description' => $description,
            'created_by' => $marketer->id,
        ]);

        ActivityLogger::log(
            'marketer.activity',
            'ثبت فعالیت مذاکره',
            'marketer',
            $customer,
            ['activity_id' => $activity->id, 'type' => $activity->type]
        );

        return $activity;
    }
}
