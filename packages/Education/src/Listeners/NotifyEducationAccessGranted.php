<?php

namespace Packages\Education\Listeners;

use App\Jobs\SendSmsPatternJob;
use App\Services\Account\AccountService;
use Packages\Education\Events\EducationAccessGranted;
use Packages\Education\Support\EducationSource;

class NotifyEducationAccessGranted
{
    public function handle(EducationAccessGranted $event): void
    {
        $entitlement = $event->entitlement->loadMissing('user');
        $user = $entitlement->user;
        if (! $user) {
            return;
        }

        $title = $entitlement->notes ?: EducationSource::label((string) $entitlement->source);

        try {
            app(AccountService::class)->notifyUser(
                $user,
                'education_access',
                'دسترسی آموزش فعال شد',
                'دسترسی شما به آموزش ثبت شد: '.$title,
                [
                    'entitlement_id' => $entitlement->id,
                    'source' => $entitlement->source,
                ]
            );
        } catch (\Throwable $e) {
            report($e);
        }

        if (! $user->phone) {
            return;
        }

        try {
            SendSmsPatternJob::dispatch(
                'education.access_granted',
                (string) $user->phone,
                ['TITLE' => $title],
                ['dedupe_key' => 'education-access:'.$entitlement->id, 'dedupe_seconds' => 3600]
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
