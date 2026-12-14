<?php

namespace Packages\Education\Services;

use App\Models\User;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;

class EducationFulfillmentService
{
    public function __construct(
        private EducationAccessService $access,
        private EducationCatalog $catalog,
        private SoftwarePurchaseIntegrationService $software,
    ) {}

    public function syncOrder(Order $order): void
    {
        if (in_array($order->status, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)
            || $order->payment_status === Order::PAYMENT_REFUNDED) {
            $this->access->revokeOrder($order, 'لغو یا بازگشت سفارش '.$order->order_number);

            return;
        }

        $paid = $order->payment_status === Order::PAYMENT_PAID
            || in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED], true);
        if (! $paid) {
            return;
        }

        if (($order->snapshot['kind'] ?? null) === 'education') {
            $this->grantEducationOrder($order);

            return;
        }

        $this->software->grantFromOrder($order);
    }

    private function grantEducationOrder(Order $order): void
    {
        $user = $order->user_id ? User::query()->find($order->user_id) : null;
        $type = (string) ($order->snapshot['target_type'] ?? '');
        $id = (int) ($order->snapshot['target_id'] ?? 0);
        if (! $user || $id <= 0) {
            return;
        }

        if (($order->snapshot['purchase_type'] ?? null) === EducationCourseBundleService::PURCHASE_TYPE) {
            $this->grantCourseBundle($order, $user);

            return;
        }

        $sellable = $this->catalog->find($type, $id);
        if (! $sellable) {
            return;
        }

        $metadata = [];
        $canDownload = true;
        if ($type === 'bundle') {
            $bundle = Bundle::query()->with('modules')->find($id);
            $metadata['module_ids'] = $bundle?->modules->pluck('id')->map(fn ($moduleId) => (int) $moduleId)->all() ?? [];
        }
        if ($type === 'video') {
            $video = Video::query()->find($id);
            $canDownload = (bool) ($video?->allow_download);
        }

        $this->access->grant(
            $user,
            $type,
            $id,
            EducationSource::forTarget($type),
            (int) $order->id,
            true,
            $canDownload,
            null,
            null,
            null,
            'خرید آموزش، سفارش '.$order->order_number,
            $metadata,
        );

    }

    /**
     * Grants only the module ids frozen on the order. Later modules of the
     * course are not included, and a course-level grant is never created.
     */
    private function grantCourseBundle(Order $order, User $user): void
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'intval',
            (array) ($order->snapshot['module_ids'] ?? [])
        ))));
        $courseId = (int) ($order->snapshot['target_id'] ?? 0);

        foreach ($ids as $moduleId) {
            if (! Module::query()->whereKey($moduleId)->exists()) {
                continue;
            }

            $this->access->grant(
                $user,
                'module',
                $moduleId,
                EducationSource::COURSE_BUNDLE,
                (int) $order->id,
                true,
                true,
                null,
                null,
                null,
                'خرید یکجای دوره، سفارش '.$order->order_number,
                [
                    'purchase_type' => EducationCourseBundleService::PURCHASE_TYPE,
                    'course_id' => $courseId,
                ],
            );
        }
    }
}
