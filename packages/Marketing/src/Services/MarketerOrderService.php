<?php

namespace Packages\Marketing\Services;

use Packages\Marketing\Models\Company;
use Packages\Customers\Models\Customer;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Marketing\Models\MarketerOrderEvent;
use Packages\Catalog\Models\Product;
use App\Models\User;
use App\Services\ActivityLogger;
use Packages\Sales\Services\CheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketerOrderService
{
    public function __construct(
        private MarketerCustomerService $customers,
        private MarketerNegotiationService $negotiations,
        private CheckoutService $checkout,
    ) {}

    public function createDraft(
        User $marketer,
        MarketerNegotiation $negotiation,
        Company $company,
        Product $product,
    ): MarketerOrder {
        $this->customers->assertApprovedMarketer($marketer);
        $this->negotiations->assertOwns($negotiation, $marketer);
        $this->negotiations->assertCompanyBelongs($negotiation, $company);
        $this->assertProductSellable($product);

        return DB::transaction(function () use ($marketer, $negotiation, $company, $product) {
            MarketerNegotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $this->assertNegotiationCanAcceptOrder($negotiation);

            $isInquiry = $product->isInquiryOnly() || isset(Product::LANDING_ROUTES[$product->slug]);

            $order = MarketerOrder::query()->create([
                'order_number' => $this->nextNumber(),
                'customer_id' => $negotiation->customer_id,
                'negotiation_id' => $negotiation->id,
                'company_id' => $company->id,
                'marketer_user_id' => $marketer->id,
                'product_id' => $product->id,
                'status' => MarketerOrder::STATUS_DRAFT,
                'calculator_type' => $product->calculator_type,
                'is_inquiry' => $isInquiry,
                'base_amount' => '0.00',
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'final_amount' => '0.00',
            ]);

            $this->recordEvent($order, null, MarketerOrder::STATUS_DRAFT, $marketer, 'ایجاد پیش‌نویس');

            return $order;
        });
    }

    /**
     * Legacy helper for older tests/callers that only had customer+product.
     * Uses the customer's latest negotiation and first linked company when available.
     */
    public function createDraftForCustomer(User $marketer, Customer $customer, Product $product): MarketerOrder
    {
        $this->customers->assertApprovedMarketer($marketer);
        $this->customers->assertOwns($customer, $marketer);

        $negotiation = MarketerNegotiation::query()
            ->where('customer_id', $customer->id)
            ->where('marketer_user_id', $marketer->id)
            ->orderByDesc('id')
            ->first();

        if (! $negotiation) {
            throw ValidationException::withMessages([
                'negotiation_id' => 'برای این مشتری مذاکره‌ای یافت نشد.',
            ]);
        }

        $company = $negotiation->companies()->orderBy('companies.id')->first();
        if (! $company) {
            throw ValidationException::withMessages([
                'company_id' => 'برای این مذاکره شرکتی ثبت نشده است.',
            ]);
        }

        return $this->createDraft($marketer, $negotiation, $company, $product);
    }

    /**
     * Resume the negotiation draft when one exists, otherwise create the only allowed order.
     */
    public function findOrCreateDraft(
        User $marketer,
        MarketerNegotiation $negotiation,
        Company $company,
        Product $product,
    ): MarketerOrder {
        $this->customers->assertApprovedMarketer($marketer);
        $this->negotiations->assertOwns($negotiation, $marketer);
        $this->negotiations->assertCompanyBelongs($negotiation, $company);
        $this->assertProductSellable($product);

        return DB::transaction(function () use ($marketer, $negotiation, $company, $product) {
            MarketerNegotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();

            $existing = MarketerOrder::query()
                ->where('negotiation_id', $negotiation->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ((int) $existing->marketer_user_id === (int) $marketer->id && $existing->status === MarketerOrder::STATUS_DRAFT) {
                    return $existing;
                }

                throw ValidationException::withMessages([
                    'negotiation_id' => 'برای هر مذاکره فقط یک سفارش قابل ثبت است.',
                ]);
            }

            return $this->createDraft($marketer, $negotiation, $company, $product);
        });
    }

    /**
     * Prepare an owned order for marketer editing (reopens rejected → draft).
     */
    public function prepareForMarketerEdit(MarketerOrder $order, User $marketer): MarketerOrder
    {
        $this->customers->assertApprovedMarketer($marketer);
        $this->assertOwned($order, $marketer);

        if ($order->status === MarketerOrder::STATUS_REJECTED) {
            return $this->reopenRejected($order, $marketer);
        }

        $this->assertEditable($order, $marketer);

        return $order->fresh(['customer', 'product', 'negotiation', 'company']) ?? $order;
    }

    public function reopenRejected(MarketerOrder $order, User $marketer): MarketerOrder
    {
        $this->assertOwned($order, $marketer);

        return DB::transaction(function () use ($order, $marketer) {
            /** @var MarketerOrder $locked */
            $locked = MarketerOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== MarketerOrder::STATUS_REJECTED) {
                throw ValidationException::withMessages(['order' => 'فقط سفارش ردشده قابل بازگشت به پیش‌نویس است.']);
            }

            $from = $locked->status;
            $locked->update([
                'status' => MarketerOrder::STATUS_DRAFT,
                'status_reason' => null,
                'submitted_at' => null,
                'reviewed_at' => null,
                'reviewed_by' => null,
            ]);

            $this->recordEvent($locked, $from, MarketerOrder::STATUS_DRAFT, $marketer, 'بازگشت به پیش‌نویس پس از رد');

            ActivityLogger::log('marketer.order_reopen', 'بازگشت سفارش ردشده به پیش‌نویس', 'marketer', $locked);

            return $locked->fresh(['customer', 'product', 'negotiation', 'company']);
        });
    }

    /**
     * Apply calculator selection from embedded Livewire (server recomputes prices).
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyCalculatorSelection(MarketerOrder $order, User $marketer, array $payload): MarketerOrder
    {
        $this->assertEditable($order, $marketer);

        if ($order->is_inquiry) {
            throw ValidationException::withMessages(['order' => 'محصول استعلامی ماشین‌حساب ندارد.']);
        }

        // Trust only selection identifiers from the client; never client totals.
        $planSlug = (string) ($payload['plan_slug'] ?? '');
        $moduleIds = array_values(array_map('intval', $payload['module_ids'] ?? []));
        $optionQuantities = collect($payload['option_quantities'] ?? [])
            ->mapWithKeys(fn ($qty, $id) => [(int) $id => (int) $qty])
            ->all();
        $periodMonths = isset($payload['period_months']) ? (int) $payload['period_months'] : null;
        $applyConcurrent = (bool) ($payload['apply_concurrent'] ?? false);
        unset($payload['calculation'], $payload['total'], $payload['final_amount']);

        $context = $this->checkout->buildContext($planSlug, $moduleIds, $optionQuantities, $periodMonths, $applyConcurrent);
        $calculation = $context['calculation'];
        $snapshot = $this->checkout->buildSnapshot($context['plan'], $context['period'], $calculation);

        // Ensure product of the draft matches the selected plan product.
        $planProductId = (int) ($context['plan']->product_id ?? 0);
        if ($planProductId > 0 && $planProductId !== (int) $order->product_id) {
            throw ValidationException::withMessages([
                'plan' => 'طرح انتخاب‌شده متعلق به محصول این سفارش نیست.',
            ]);
        }

        $discountTotal = bcadd(
            bcadd((string) ($calculation['promotion_discount'] ?? 0), (string) ($calculation['concurrent_discount'] ?? 0), 2),
            bcadd((string) ($calculation['period_discount'] ?? 0), (string) ($calculation['discount_amount'] ?? 0), 2),
            2
        );

        $order->update([
            'pricing_plan_slug' => $planSlug,
            'selection_snapshot' => [
                'family' => $payload['family'] ?? $order->calculator_type,
                'plan_slug' => $planSlug,
                'module_ids' => $moduleIds,
                'option_quantities' => $optionQuantities,
                'period_months' => $periodMonths,
                'apply_concurrent' => $applyConcurrent,
                'calculation' => $calculation,
                'checkout_snapshot' => $snapshot,
            ],
            'base_amount' => (string) ($calculation['subtotal'] ?? 0),
            'discount_amount' => $discountTotal,
            'tax_amount' => (string) ($calculation['tax_amount'] ?? 0),
            'final_amount' => (string) ($calculation['total'] ?? 0),
        ]);

        return $order->fresh();
    }

    public function applyInquiryNotes(MarketerOrder $order, User $marketer, string $notes): MarketerOrder
    {
        $this->assertEditable($order, $marketer);

        $order->update([
            'marketer_notes' => trim($notes),
            'selection_snapshot' => [
                'type' => 'inquiry',
                'notes' => trim($notes),
                'product_slug' => $order->product?->slug,
            ],
            'final_amount' => '0.00',
        ]);

        return $order->fresh();
    }

    public function updateDraftNotes(MarketerOrder $order, User $marketer, ?string $notes): MarketerOrder
    {
        $this->assertEditable($order, $marketer);
        $order->update(['marketer_notes' => $notes]);

        return $order->fresh();
    }

    public function submit(MarketerOrder $order, User $marketer): MarketerOrder
    {
        $this->assertEditable($order, $marketer);

        if (! $order->is_inquiry && (empty($order->selection_snapshot) || bccomp((string) $order->final_amount, '0', 2) <= 0)) {
            throw ValidationException::withMessages([
                'order' => 'پیکربندی و مبلغ سفارش باید قبل از ارسال تکمیل شود.',
            ]);
        }

        if ($order->is_inquiry && blank($order->marketer_notes) && empty($order->selection_snapshot)) {
            throw ValidationException::withMessages([
                'order' => 'برای محصول استعلامی توضیحات مذاکره الزامی است.',
            ]);
        }

        return DB::transaction(function () use ($order, $marketer) {
            /** @var MarketerOrder $locked */
            $locked = MarketerOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== MarketerOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages(['order' => 'فقط پیش‌نویس قابل ارسال است.']);
            }

            $from = $locked->status;
            $locked->update([
                'status' => MarketerOrder::STATUS_SUBMITTED,
                'submitted_at' => now(),
            ]);

            $this->recordEvent($locked, $from, MarketerOrder::STATUS_SUBMITTED, $marketer, 'ارسال برای نهایی‌سازی', $locked->selection_snapshot);

            ActivityLogger::log('marketer.order_submit', 'ارسال سفارش بازاریاب', 'marketer', $locked);

            return $locked->fresh();
        });
    }

    public function assertEditable(MarketerOrder $order, User $marketer): void
    {
        $this->customers->assertApprovedMarketer($marketer);
        if ((int) $order->marketer_user_id !== (int) $marketer->id) {
            abort(403);
        }
        if (! $order->isEditableByMarketer()) {
            throw ValidationException::withMessages([
                'order' => 'این سفارش قفل شده و قابل ویرایش نیست.',
            ]);
        }
    }

    public function assertOwned(MarketerOrder $order, User $marketer): void
    {
        if ((int) $order->marketer_user_id !== (int) $marketer->id) {
            abort(403);
        }
    }

    public function recordEvent(
        MarketerOrder $order,
        ?string $from,
        string $to,
        ?User $actor,
        ?string $note = null,
        ?array $snapshot = null,
    ): MarketerOrderEvent {
        return MarketerOrderEvent::query()->create([
            'marketer_order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor?->id,
            'note' => $note,
            'snapshot' => $snapshot,
        ]);
    }

    private function assertProductSellable(Product $product): void
    {
        if (! $product->is_active || $product->publish_status !== Product::PUBLISH_PUBLISHED) {
            throw ValidationException::withMessages(['product_id' => 'محصول قابل فروش نیست.']);
        }
    }

    private function assertNegotiationCanAcceptOrder(MarketerNegotiation $negotiation): void
    {
        $exists = MarketerOrder::query()
            ->where('negotiation_id', $negotiation->id)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'negotiation_id' => 'برای هر مذاکره فقط یک سفارش قابل ثبت است.',
            ]);
        }
    }

    private function nextNumber(): string
    {
        return 'MO-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
    }
}
