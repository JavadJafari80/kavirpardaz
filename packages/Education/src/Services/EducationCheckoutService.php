<?php

namespace Packages\Education\Services;

use App\Models\Payment;
use App\Models\User;
use App\Services\Payment\GatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Customers\Models\Customer;
use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Course;
use Packages\Sales\Models\Order;

class EducationCheckoutService
{
    public function __construct(
        private EducationCatalog $catalog,
        private EducationPriceService $prices,
        private EducationAccessService $access,
        private EducationFulfillmentService $fulfillment,
        private EducationCourseBundleService $bundles,
        private GatewayManager $gateways,
    ) {}

    public function placeOrder(User $user, string $type, int $id): Order
    {
        $sellable = $this->catalog->find($type, $id);
        if (! $sellable) {
            throw ValidationException::withMessages(['education' => 'آموزش پیدا نشد.']);
        }
        if (! $this->prices->purchasable($sellable)) {
            throw ValidationException::withMessages(['education' => 'این مورد الان قابل خرید نیست.']);
        }
        if ($this->access->ownsTarget($user, $type, $id)) {
            throw ValidationException::withMessages(['education' => 'این آموزش را از قبل دارید.']);
        }
        if (! $user->phone) {
            throw ValidationException::withMessages(['phone' => 'برای خرید، شماره موبایل را در حساب کاربری تکمیل کنید.']);
        }

        $amount = $this->prices->current($sellable);

        return DB::transaction(function () use ($user, $sellable, $type, $id, $amount) {
            $existing = $this->openOrder($user, $type, $id);
            if ($existing) {
                if ($this->isSettled($existing)) {
                    $this->fulfillment->syncOrder($existing);

                    return $existing;
                }

                return $this->reprice($existing, $sellable, $amount);
            }

            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $user->phone],
                [
                    'full_name' => $user->name ?: 'کاربر آموزش',
                    'type' => Customer::TYPE_INDIVIDUAL,
                    'status' => Customer::STATUS_ACTIVE,
                ]
            );
            if ($customer->trashed()) {
                $customer->restore();
            }

            $order = Order::query()->create([
                'order_number' => $this->orderNumber(),
                'tracking_code' => strtoupper(Str::random(12)),
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'source' => Order::SOURCE_EDUCATION,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $amount,
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => $amount,
                'paid_amount' => '0.00',
                'buyer_name' => $user->name,
                'buyer_mobile' => $user->phone,
                'snapshot' => [
                    'kind' => 'education',
                    'target_type' => $type,
                    'target_id' => $id,
                    'title' => $sellable->educationTitle(),
                    'currency' => 'تومان',
                    'server_amount' => $amount,
                ],
                'internal_notes' => 'سفارش آموزش: '.$sellable->educationTitle(),
            ]);

            $order->items()->create([
                'line_kind' => 'education',
                'product_name_snapshot' => $sellable->educationTitle(),
                'sku_snapshot' => 'EDU-'.$type.'-'.$id,
                'quantity' => 1,
                'unit_price' => $amount,
                'discount_amount' => 0,
                'line_total' => $amount,
                'metadata' => [
                    'education' => [
                        'target_type' => $type,
                        'target_id' => $id,
                    ],
                ],
            ]);

            if (bccomp($amount, '0.00', 2) === 0) {
                $order->update([
                    'status' => Order::STATUS_PAID,
                    'payment_status' => Order::PAYMENT_PAID,
                    'paid_amount' => '0.00',
                    'paid_at' => now(),
                ]);
            }

            return $order->fresh('items');
        });
    }

    public function start(User $user, string $type, int $id)
    {
        try {
            $order = $this->placeOrder($user, $type, $id);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?: 'خرید انجام نشد.';
            if (str_contains((string) $message, 'از قبل')) {
                return redirect()->to($this->destination($type, $id))->with('education_notice', $message);
            }

            throw $exception;
        }

        if ($this->isSettled($order)) {
            return redirect()->to($this->destination($type, $id))->with('education_notice', 'دسترسی آموزش فعال شد.');
        }

        return $this->startPayment($order);
    }

    public function placeCourseBundle(User $user, Course $course): Order
    {
        if (! $course->isPubliclyListed()) {
            throw ValidationException::withMessages(['education' => 'آموزش پیدا نشد.']);
        }
        if (! $user->phone) {
            throw ValidationException::withMessages(['phone' => 'برای خرید، شماره موبایل را در حساب کاربری تکمیل کنید.']);
        }

        $quote = $this->bundles->quote($course, $user);
        if ($quote['status'] === 'inquiry') {
            throw ValidationException::withMessages(['education' => 'تا تعیین قیمت همه ماژول‌ها، خرید یکجای دوره ممکن نیست.']);
        }
        if ($quote['status'] === 'owned') {
            throw ValidationException::withMessages(['education' => 'ماژول‌های قابل خرید این دوره را از قبل دارید.']);
        }
        if ($quote['status'] !== 'ready') {
            throw ValidationException::withMessages(['education' => 'این دوره الان ماژول قابل خریدی ندارد.']);
        }

        return DB::transaction(function () use ($user, $course, $quote) {
            $existing = $this->openBundleOrder($user, (int) $course->id);
            if ($existing) {
                if ($this->isSettled($existing)) {
                    $this->fulfillment->syncOrder($existing);

                    return $existing;
                }

                $quote = $this->bundles->quote($course->fresh(), $user);
                if ($quote['status'] !== 'ready') {
                    throw ValidationException::withMessages(['education' => 'این دوره الان ماژول قابل خریدی ندارد.']);
                }

                return $this->writeBundle($existing, $course, $quote);
            }

            $customer = Customer::withTrashed()->firstOrCreate(
                ['mobile' => $user->phone],
                [
                    'full_name' => $user->name ?: 'کاربر آموزش',
                    'type' => Customer::TYPE_INDIVIDUAL,
                    'status' => Customer::STATUS_ACTIVE,
                ]
            );
            if ($customer->trashed()) {
                $customer->restore();
            }

            $order = Order::query()->create([
                'order_number' => $this->orderNumber(),
                'tracking_code' => strtoupper(Str::random(12)),
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'source' => Order::SOURCE_EDUCATION,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'fulfillment_status' => Order::FULFILLMENT_PENDING,
                'subtotal' => $quote['total'],
                'discount_amount' => '0.00',
                'tax_amount' => '0.00',
                'total_amount' => $quote['total'],
                'paid_amount' => '0.00',
                'buyer_name' => $user->name,
                'buyer_mobile' => $user->phone,
                'snapshot' => $this->bundleSnapshot($course, $quote),
                'internal_notes' => 'خرید یکجای دوره: '.$course->title,
            ]);

            $this->writeBundleItems($order, $quote);

            if (bccomp($quote['total'], '0.00', 2) === 0) {
                $order->update([
                    'status' => Order::STATUS_PAID,
                    'payment_status' => Order::PAYMENT_PAID,
                    'paid_amount' => '0.00',
                    'paid_at' => now(),
                ]);
            }

            return $order->fresh('items');
        });
    }

    public function startCourseBundle(User $user, Course $course)
    {
        try {
            $order = $this->placeCourseBundle($user, $course);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?: 'خرید انجام نشد.';

            return redirect()->to($this->destination('course', (int) $course->id))->with('education_notice', $message);
        }

        if ($this->isSettled($order)) {
            return redirect()->to($this->destination('course', (int) $course->id))->with('education_notice', 'دسترسی آموزش فعال شد.');
        }

        return $this->startPayment($order);
    }

    public function destination(string $type, int $id): string
    {
        $sellable = $this->catalog->find($type, $id);
        if ($sellable instanceof \Packages\Education\Models\Video) {
            return route('education.videos.watch', ['video' => $sellable->slug]);
        }
        if ($sellable instanceof \Packages\Education\Models\Module && $sellable->course) {
            return route('education.courses.show', ['course' => $sellable->course->slug]).'?open='.$sellable->id.'#module-'.$sellable->id;
        }
        if ($sellable instanceof \Packages\Education\Models\Course) {
            return route('education.courses.show', ['course' => $sellable->slug]);
        }

        return route('education.account');
    }

    private function startPayment(Order $order)
    {
        $gatewayName = \App\Services\Payment\PaymentSettings::activeGateway();
        $reference = app(\App\Services\PaymentService::class)->generateReference();

        $payment = DB::transaction(function () use ($order, $gatewayName, $reference) {
            $payment = Payment::query()->create([
                'transaction_reference' => $reference,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'gateway' => $gatewayName,
                'amount' => $order->total_amount,
                'currency' => $order->getCurrency(),
                'status' => Payment::STATUS_PENDING,
            ]);

            if ($order->canTransitionTo(Order::STATUS_PAYMENT_PROCESSING)) {
                $order->update([
                    'status' => Order::STATUS_PAYMENT_PROCESSING,
                    'payment_status' => Order::PAYMENT_UNPAID,
                ]);
            }

            return $payment;
        });

        try {
            $handoff = $this->gateways->forPayment($payment)->createPaymentRequest($payment);
        } catch (\Throwable $e) {
            Log::error('education gateway payment request failed', [
                'order_id' => $order->id,
                'payment' => $payment->transaction_reference,
                'error' => $e->getMessage(),
            ]);
            app(\App\Services\PaymentService::class)->failPayment($payment, 'خطا در ارتباط با درگاه پرداخت.');

            return redirect()->route('checkout.result', [
                'orderNumber' => $order->order_number,
                'trackingCode' => $order->tracking_code,
            ])->withErrors(['payment' => 'خطا در ارتباط با درگاه پرداخت.']);
        }

        if (($handoff['method'] ?? 'GET') === 'POST' && ($handoff['fields'] ?? []) !== []) {
            return response()->view('public.gateway-redirect', [
                'redirectUrl' => $handoff['redirect_url'],
                'fields' => $handoff['fields'],
            ]);
        }

        return redirect()->away($handoff['redirect_url']);
    }

    /**
     * @param  array{modules: list<array{id: int, title: string, amount: string}>, module_ids: list<int>, total: string, count: int, note: string, status: string}  $quote
     * @return array<string, mixed>
     */
    private function bundleSnapshot(Course $course, array $quote): array
    {
        return [
            'kind' => 'education',
            'purchase_type' => EducationCourseBundleService::PURCHASE_TYPE,
            'target_type' => 'course',
            'target_id' => (int) $course->id,
            'title' => $course->educationTitle(),
            'currency' => 'تومان',
            'server_amount' => $quote['total'],
            'base_total' => $quote['base_total'] ?? $quote['total'],
            'discount_percent' => $quote['discount_percent'] ?? null,
            'module_ids' => $quote['module_ids'],
            'modules' => $quote['modules'],
        ];
    }

    /**
     * @param  array{modules: list<array{id: int, title: string, amount: string}>, module_ids: list<int>, total: string, count: int, note: string, status: string}  $quote
     */
    private function writeBundle(Order $order, Course $course, array $quote): Order
    {
        $order->update([
            'subtotal' => $quote['total'],
            'tax_amount' => '0.00',
            'total_amount' => $quote['total'],
            'snapshot' => $this->bundleSnapshot($course, $quote),
        ]);
        $order->items()->delete();
        $this->writeBundleItems($order, $quote);

        return $order->fresh('items');
    }

    /**
     * @param  array{modules: list<array{id: int, title: string, amount: string}>}  $quote
     */
    private function writeBundleItems(Order $order, array $quote): void
    {
        foreach ($quote['modules'] as $line) {
            $order->items()->create([
                'line_kind' => 'education',
                'product_name_snapshot' => $line['title'],
                'sku_snapshot' => 'EDU-module-'.$line['id'],
                'quantity' => 1,
                'unit_price' => $line['amount'],
                'discount_amount' => 0,
                'line_total' => $line['amount'],
                'metadata' => [
                    'education' => [
                        'purchase_type' => EducationCourseBundleService::PURCHASE_TYPE,
                        'target_type' => 'module',
                        'target_id' => $line['id'],
                        'course_id' => (int) ($order->snapshot['target_id'] ?? 0),
                    ],
                ],
            ]);
        }
    }

    private function openBundleOrder(User $user, int $courseId): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('source', Order::SOURCE_EDUCATION)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED])
            ->latest('id')
            ->limit(50)
            ->get()
            ->first(function (Order $order) use ($courseId) {
                return ($order->snapshot['purchase_type'] ?? null) === EducationCourseBundleService::PURCHASE_TYPE
                    && (int) ($order->snapshot['target_id'] ?? 0) === $courseId;
            });
    }

    private function openOrder(User $user, string $type, int $id): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('source', Order::SOURCE_EDUCATION)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED])
            ->latest('id')
            ->limit(50)
            ->get()
            ->first(function (Order $order) use ($type, $id) {
                return ($order->snapshot['target_type'] ?? null) === $type
                    && (int) ($order->snapshot['target_id'] ?? 0) === $id;
            });
    }

    private function reprice(Order $order, Sellable $sellable, string $amount): Order
    {
        $order->update([
            'subtotal' => $amount,
            'total_amount' => $amount,
            'snapshot' => array_merge((array) $order->snapshot, [
                'title' => $sellable->educationTitle(),
                'server_amount' => $amount,
            ]),
        ]);
        $order->items()->first()?->update([
            'unit_price' => $amount,
            'line_total' => $amount,
            'product_name_snapshot' => $sellable->educationTitle(),
        ]);

        return $order->fresh('items');
    }

    private function isSettled(Order $order): bool
    {
        return $order->payment_status === Order::PAYMENT_PAID
            || in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_COMPLETED], true);
    }

    private function orderNumber(): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $number = 'O-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            if (! Order::query()->where('order_number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('امکان تولید شماره سفارش یکتا نبود.');
    }
}
