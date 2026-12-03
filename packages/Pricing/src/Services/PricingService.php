<?php

namespace Packages\Pricing\Services;

use Packages\Catalog\Models\Discount;
use Packages\Catalog\Models\PriceList;
use Packages\Catalog\Models\Product;
use Packages\Catalog\Models\ProductPackage;
use Packages\Catalog\Models\ProductPrice;
use Packages\Sales\Models\Quote;
use Packages\Sales\Models\QuoteItem;
use Packages\Catalog\Models\TaxRate;
use Packages\Catalog\Services\ProductDependencyService;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public const SCALE = 2;

    /**
     * Resolve the authoritative sell price for a product on a given date.
     * Never accepts prices from the client.
     *
     * @return array{amount: string, source: string, price_list_id: int|null}
     */
    public function resolveProductPrice(int $productId, ?string $priceListSlug = null, $date = null): array
    {
        $product = Product::find($productId);

        if (! $product || ! $product->is_active) {
            return ['amount' => '0.00', 'source' => 'base_price', 'price_list_id' => null];
        }

        $date = $date ?? today();
        $priceList = null;

        if ($priceListSlug) {
            $priceList = PriceList::where('slug', $priceListSlug)->where('is_active', true)->first();
        }

        if (! $priceList) {
            $priceList = PriceList::active()->default()->first();
        }

        $price = null;

        if ($priceList) {
            $price = ProductPrice::forProduct($productId)
                ->where('price_list_id', $priceList->id)
                ->effectiveOn($date)
                ->orderBy('effective_from', 'desc')
                ->first();
        }

        if (! $price) {
            $price = ProductPrice::forProduct($productId)
                ->effectiveOn($date)
                ->orderBy('effective_from', 'desc')
                ->first();
        }

        if ($price) {
            return [
                'amount' => (string) bcadd($price->amount, '0', self::SCALE),
                'source' => 'price_list',
                'price_list_id' => $priceList?->id,
            ];
        }

        return [
            'amount' => (string) bcadd((string) $product->base_price, '0', self::SCALE),
            'source' => 'base_price',
            'price_list_id' => null,
        ];
    }

    /**
     * Fully validate and calculate a quote calculation from raw input.
     * Every price, quantity, discount and tax is re-verified against the database.
     *
     * @param  array{
     *   items: array{product_id: int, quantity: int}[],
     *   discount_code?: string|null,
     *   package_ids?: int[],
     *   tax_rate_id?: int|null,
     *   date?: string|null
     * } $input
     * @param  array{authorized_by: int|null}  $authorization  Manual discount authorization (user id).
     * @return array{subtotal: string, discount_amount: string, tax_amount: string, total: string, items: array, discounts: array, taxes: array}
     *
     * @throws ValidationException
     */
    public function calculate(array $input, array $authorization = []): array
    {
        $date = $input['date'] ?? today();
        $itemsInput = $input['items'] ?? [];

        if (! is_array($itemsInput) || count($itemsInput) === 0) {
            throw ValidationException::withMessages([
                'items' => 'حداقل یک محصول انتخاب شده باشد.',
            ]);
        }

        $selections = [];
        foreach ($itemsInput as $item) {
            $selections[(int) ($item['product_id'] ?? 0)] = (int) ($item['quantity'] ?? 0);
        }

        app(ProductDependencyService::class)->validateSelection($selections);

        $validatedItems = [];
        $subtotal = '0';

        foreach ($itemsInput as $index => $raw) {
            $productId = (int) ($raw['product_id'] ?? 0);
            $quantity = (int) ($raw['quantity'] ?? 0);

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'تعداد محصول باید بزرگتر از صفر باشد.',
                ]);
            }

            $product = Product::where('id', $productId)->where('is_active', true)->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => "محصول با شناسه {$productId} یافت نشد یا غیرفعال است.",
                ]);
            }

            $price = $this->resolveProductPrice($productId, null, $date);
            $unitPrice = $price['amount'];
            $lineTotal = bcmul($unitPrice, (string) $quantity, self::SCALE);

            $packageSurcharge = $this->packageSurchargeForProduct($productId, (array) ($input['package_ids'] ?? []), $quantity);
            $lineTotal = bcadd($lineTotal, $packageSurcharge, self::SCALE);

            $validatedItems[] = [
                'product_id' => $productId,
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'package_surcharge' => $packageSurcharge,
                'line_total' => $lineTotal,
                'price_source' => $price['source'],
            ];

            $subtotal = bcadd($subtotal, $lineTotal, self::SCALE);
        }

        $discountAmount = '0.00';
        $discountInfo = [];
        $discountCode = $input['discount_code'] ?? null;

        if ($discountCode) {
            $discount = Discount::where('code', $discountCode)
                ->where('is_active', true)
                ->effectiveOn($date)
                ->first();

            if (! $discount) {
                throw ValidationException::withMessages([
                    'discount_code' => 'کد تخفیف معتبر یا فعال نیست.',
                ]);
            }

            if (! $discount->isApplicableTo($subtotal)) {
                throw ValidationException::withMessages([
                    'discount_code' => 'مبلغ سفارش برای استفاده از این تخفیف کافی نیست.',
                ]);
            }

            if (! $discount->hasUsageRemaining()) {
                throw ValidationException::withMessages([
                    'discount_code' => 'محدودیت استفاده از این کد تخفیف به پایان رسیده است.',
                ]);
            }

            if ($discount->requires_authorization && empty($authorization['authorized_by'])) {
                throw ValidationException::withMessages([
                    'discount_code' => 'این تخفیف نیازمند تایید دستی مدیر است.',
                ]);
            }

            if ($discount->type === 'percentage') {
                $raw = bcdiv(bcmul($subtotal, (string) $discount->value, self::SCALE), '100', self::SCALE);
                $discountAmount = $this->applyMaxDiscount($raw, $discount);
            } else {
                $discountAmount = bccomp((string) $discount->value, $subtotal, 2) > 0 ? $subtotal : (string) $discount->value;
                $discountAmount = $this->applyMaxDiscount($discountAmount, $discount);
            }

            $discountInfo = [
                'id' => $discount->id,
                'code' => $discount->code,
                'type' => $discount->type,
                'value' => (string) $discount->value,
                'amount' => $discountAmount,
                'requires_authorization' => (bool) $discount->requires_authorization,
                'authorized_by' => $discount->requires_authorization ? ($authorization['authorized_by'] ?? null) : null,
            ];
        }

        $taxAmount = '0';
        $taxInfo = [];
        $taxRateId = $input['tax_rate_id'] ?? null;

        if ($taxRateId) {
            $taxRate = TaxRate::where('id', $taxRateId)
                ->where('is_active', true)
                ->effectiveOn($date)
                ->first();

            if ($taxRate) {
                $taxable = bcsub($subtotal, $discountAmount, self::SCALE);
                $taxAmount = bcdiv(bcmul($taxable, (string) $taxRate->rate, self::SCALE), '100', self::SCALE);
                $taxInfo = [
                    'id' => $taxRate->id,
                    'name' => $taxRate->name,
                    'rate' => (string) $taxRate->rate,
                    'amount' => $taxAmount,
                ];
            }
        }

        $total = bcadd(bcsub($subtotal, $discountAmount, self::SCALE), $taxAmount, self::SCALE);

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'items' => array_values($validatedItems),
            'discounts' => $discountInfo ? [$discountInfo] : [],
            'taxes' => $taxInfo ? [$taxInfo] : [],
        ];
    }

    /**
     * Create an immutable quote with price snapshots inside a transaction.
     *
     * @param  array{
     *   customer_name?: string,
     *   customer_phone?: string,
     *   customer_email?: string,
     *   status?: string,
     *   valid_until?: string|null,
     *   items: array,
     *   discount_code?: string|null,
     *   tax_rate_id?: int|null,
     *   package_ids?: int[],
     *   authorized_by?: int|null
     * } $data
     *
     * @throws ValidationException
     */
    public function createQuote(array $data, User $creator): Quote
    {
        return DB::transaction(function () use ($data, $creator) {
            $calculation = $this->calculate([
                'items' => $data['items'] ?? [],
                'discount_code' => $data['discount_code'] ?? null,
                'package_ids' => $data['package_ids'] ?? [],
                'tax_rate_id' => $data['tax_rate_id'] ?? null,
            ], [
                'authorized_by' => $data['authorized_by'] ?? null,
            ]);

            if (! empty($calculation['discounts'])) {
                $discountInfo = $calculation['discounts'][0];

                if (! empty($discountInfo['requires_authorization']) && empty($discountInfo['authorized_by'])) {
                    throw ValidationException::withMessages([
                        'authorized_by' => 'تأیید دستی مدیر برای این تخفیف الزامی است.',
                    ]);
                }
            }

            $discount = null;

            if (! empty($calculation['discounts'][0]['code'])) {
                $discount = Discount::where('code', $calculation['discounts'][0]['code'])->first();
            }

            $quote = Quote::create([
                'quote_number' => $this->generateQuoteNumber(),
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'subtotal' => $calculation['subtotal'],
                'discount_amount' => $calculation['discount_amount'],
                'tax_amount' => $calculation['tax_amount'],
                'total_amount' => $calculation['total'],
                'valid_until' => $data['valid_until'] ?? null,
                'authorized_by' => $calculation['discounts'][0]['authorized_by'] ?? null,
                'created_by' => $creator->id,
            ]);

            foreach ($calculation['items'] as $item) {
                QuoteItem::create([
                    'quote_id' => $quote->id,
                    'product_id' => $item['product_id'],
                    'product_name_snapshot' => $item['product']->name,
                    'sku_snapshot' => $item['product']->sku,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => '0.00',
                    'line_total' => $item['line_total'],
                ]);
            }

            if ($discount && $discount->usage_limit !== null) {
                $discount->increment('used_count');
            }

            ActivityLogger::log(
                'create',
                'سند قیمت‌گذاری شماره '.$quote->quote_number.' — مبلغ کل '.$quote->total_amount,
                'pricing',
                $quote
            );

            return $quote->load('items');
        });
    }

    public function getPriceHistory(int $productId): \Illuminate\Database\Eloquent\Collection
    {
        return ProductPrice::forProduct($productId)
            ->with('priceList')
            ->orderBy('effective_from', 'desc')
            ->get();
    }

    private function packageSurchargeForProduct(int $productId, array $packageIds, int $quantity): string
    {
        if (empty($packageIds)) {
            return '0.00';
        }

        $surcharge = '0.00';

        foreach ($packageIds as $packageId) {
            $package = ProductPackage::where('id', $packageId)->where('is_active', true)->first();

            if (! $package) {
                continue;
            }

            $item = $package->products()->wherePivot('product_id', $productId)->first();

            if (! $item) {
                continue;
            }

            $qty = (int) ($item->pivot->quantity ?? 1);
            $surcharge = bcadd($surcharge, bcmul((string) $package->price, (string) max(1, (int) ($quantity / $qty)), self::SCALE), self::SCALE);
        }

        return $surcharge;
    }

    private function applyMaxDiscount(string $amount, Discount $discount): string
    {
        if ($discount->max_discount_amount === null) {
            return $amount;
        }

        return bccomp($amount, (string) $discount->max_discount_amount, 2) > 0
            ? (string) $discount->max_discount_amount
            : $amount;
    }

    private function generateQuoteNumber(): string
    {
        return self::generateQuoteNumberStatic();
    }

    public static function generateQuoteNumberPublic(): string
    {
        return self::generateQuoteNumberStatic();
    }

    private static function generateQuoteNumberStatic(): string
    {
        $prefix = 'Q-';
        $date = now()->format('Ymd');

        do {
            $number = $prefix.$date.'-'.strtoupper(\App\Helpers\GeneralHelper::generateRandomCode(6, 'alphanumeric'));
        } while (Quote::where('quote_number', $number)->exists());

        return $number;
    }
}
