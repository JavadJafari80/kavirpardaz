<?php

namespace Packages\Education\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Packages\Education\Models\SoftwareMapping;
use Packages\Education\Support\EducationSource;
use Packages\Sales\Models\Order;

class SoftwarePurchaseIntegrationService
{
    /** @var array<int, true> */
    private array $syncedUsers = [];

    public function __construct(
        private EducationAccessService $access,
        private EducationCatalog $catalog,
    ) {}

    public function grantFromOrder(Order $order): void
    {
        if (($order->snapshot['kind'] ?? null) === 'education') {
            return;
        }

        $buyer = $this->buyer($order);
        if (! $buyer) {
            Log::info('education software grant skipped: no buyer user', ['order_id' => $order->id]);

            return;
        }

        if (($order->snapshot['kind'] ?? null) === 'fixed_software') {
            $this->grantExplicitLink($order, $buyer);

            return;
        }

        $moduleIds = $this->pricingModuleIds($order);
        if ($moduleIds === []) {
            return;
        }

        $mappings = SoftwareMapping::query()
            ->whereIn('pricing_module_id', $moduleIds)
            ->get();

        foreach ($mappings as $mapping) {
            $this->access->grant(
                $buyer,
                'module',
                (int) $mapping->module_id,
                EducationSource::SOFTWARE_PURCHASE,
                (int) $order->id,
                true,
                (bool) config('education.access.software_purchase_can_download', false),
                null,
                null,
                null,
                'دسترسی از سفارش نرم‌افزار '.$order->order_number,
            );
        }
    }

    /**
     * A fixed software product grants nothing unless the order snapshot names
     * one course, bundle, module, chapter, or video. It never opens the catalog.
     */
    private function grantExplicitLink(Order $order, User $buyer): void
    {
        $type = $order->snapshot['education_subject_type'] ?? null;
        $id = (int) ($order->snapshot['education_subject_id'] ?? 0);
        $allowed = ['video', 'chapter', 'module', 'course', 'bundle'];

        if (! is_string($type) || ! in_array($type, $allowed, true) || $id < 1) {
            return;
        }

        if (! $this->catalog->find($type, $id)) {
            return;
        }

        $canDownload = true;
        if ($type === 'video') {
            $video = \Packages\Education\Models\Video::query()->find($id);
            $canDownload = (bool) ($video?->allow_download);
        }

        $this->access->grant(
            $buyer,
            $type,
            $id,
            EducationSource::forTarget($type),
            (int) $order->id,
            true,
            $canDownload,
            null,
            null,
            null,
            'دسترسی متصل به نسخه آموزشی، سفارش '.$order->order_number,
        );
    }

    /**
     * Opens the education modules that are linked, by pricing-module id, to the
     * software this user has already paid for. A later mapping still applies.
     * Refunded and cancelled orders are left untouched.
     */
    public function syncForUser(User $user): void
    {
        if (isset($this->syncedUsers[$user->id])) {
            return;
        }
        $this->syncedUsers[$user->id] = true;

        $phone = trim((string) $user->phone);
        $digits = preg_replace('/\D+/', '', $phone) ?: '';

        Order::query()
            ->with('customer')
            ->where(function ($query) use ($user, $phone, $digits) {
                $query->where('user_id', $user->id);
                if ($phone !== '') {
                    $query->orWhere('buyer_mobile', $phone);
                    if ($digits !== '' && $digits !== $phone) {
                        $query->orWhere('buyer_mobile', $digits);
                    }
                    $query->orWhereHas('customer', function ($customer) use ($phone, $digits) {
                        $customer->where('mobile', $phone);
                        if ($digits !== '' && $digits !== $phone) {
                            $customer->orWhere('mobile', $digits);
                        }
                    });
                }
            })
            ->where(function ($query) {
                $query->where('payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('status', [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED]);
            })
            ->whereNotIn('status', [Order::STATUS_REFUNDED, Order::STATUS_CANCELLED])
            ->where('payment_status', '!=', Order::PAYMENT_REFUNDED)
            ->orderBy('id')
            ->get()
            ->filter(fn (Order $order) => $this->buyer($order)?->id === $user->id)
            ->each(fn (Order $order) => $this->grantFromOrder($order));
    }

    public function backfillPaidOrders(): int
    {
        $count = 0;
        Order::query()
            ->where(function ($query) {
                $query->where('payment_status', Order::PAYMENT_PAID)
                    ->orWhereIn('status', [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED]);
            })
            ->whereNotIn('status', [Order::STATUS_REFUNDED, Order::STATUS_CANCELLED])
            ->where('payment_status', '!=', Order::PAYMENT_REFUNDED)
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $before = $order->id;
                    $this->grantFromOrder($order);
                    $count++;
                    unset($before);
                }
            });

        return $count;
    }

    /**
     * @return list<int>
     */
    public function pricingModuleIds(Order $order): array
    {
        $snapshot = (array) ($order->snapshot ?? []);
        $ids = [];

        foreach ((array) ($snapshot['module_ids'] ?? []) as $id) {
            $ids[] = (int) $id;
        }
        foreach ((array) ($snapshot['modules'] ?? []) as $row) {
            if (is_array($row) && ! empty($row['id']) && ($row['type'] ?? 'module') === 'module') {
                $ids[] = (int) $row['id'];
            }
        }
        foreach ((array) ($snapshot['calculation']['items'] ?? []) as $item) {
            if (is_array($item) && ($item['type'] ?? null) === 'module' && ! empty($item['id'])) {
                $ids[] = (int) $item['id'];
            }
        }

        return array_values(array_unique(array_filter($ids, fn (int $id) => $id > 0)));
    }

    public function buyer(Order $order): ?User
    {
        $mobile = trim((string) ($order->buyer_mobile ?: $order->customer?->mobile));
        if ($mobile !== '') {
            $digits = preg_replace('/\D+/', '', $mobile) ?: '';
            $user = User::query()
                ->where('phone', $mobile)
                ->when($digits !== '' && $digits !== $mobile, fn ($query) => $query->orWhere('phone', $digits))
                ->first();
            if ($user) {
                return $user;
            }
        }

        if ($order->source === Order::SOURCE_CHECKOUT && $order->user_id) {
            return User::query()->find($order->user_id);
        }

        return null;
    }
}
