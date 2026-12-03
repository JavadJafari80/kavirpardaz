<?php

namespace Packages\Customers\Services;

use Packages\Customers\Models\Lead;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public function create(array $data): Lead
    {
        $mobile = $data['mobile'] ?? null;
        $email = $data['email'] ?? null;

        if ($mobile) {
            $mobile = \App\Helpers\GeneralHelper::persianToEnglishNumbers($mobile);
            $mobile = preg_replace('/[^0-9]/', '', $mobile);
        }

        $existing = Lead::whereNull('deleted_at')
            ->when($mobile, fn ($q) => $q->orWhere('mobile', $mobile))
            ->when($email, fn ($q) => $q->orWhere('email', $email))
            ->first();

        if ($existing) {
            if ($existing->status === Lead::STATUS_NEW) {
                $existing->update([
                    'internal_notes' => trim(($existing->internal_notes ?? '')."\n---\n".($data['internal_notes'] ?? '')),
                    'updated_at' => now(),
                ]);
            }

            return $existing;
        }

        return DB::transaction(function () use ($data, $mobile, $email) {
            return Lead::create([
                'full_name' => $data['full_name'],
                'company_name' => $data['company_name'] ?? null,
                'mobile' => $mobile,
                'email' => $email,
                'national_id' => $data['national_id'] ?? null,
                'source' => $data['source'] ?? Lead::SOURCE_WEBSITE,
                'status' => $data['status'] ?? Lead::STATUS_NEW,
                'priority' => $data['priority'] ?? Lead::PRIORITY_MEDIUM,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'interested_service' => $data['interested_service'] ?? null,
                'estimated_value' => $data['estimated_value'] ?? 0,
                'follow_up_date' => $data['follow_up_date'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
            ]);
        });
    }

    public function assign(Lead $lead, ?int $userId): Lead
    {
        $lead->update(['assigned_user_id' => $userId]);

        return $lead->fresh();
    }

    public function changeStatus(Lead $lead, string $status): Lead
    {
        $lead->update(['status' => $status]);

        return $lead->fresh();
    }
}
