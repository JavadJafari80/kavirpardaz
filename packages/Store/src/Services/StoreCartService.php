<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreCart;
use Packages\Store\Models\StoreCartItem;
use Packages\Store\Models\StoreProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreCartService
{
    public function __construct(
        private StorePricingService $pricing,
        private StoreInventoryService $inventory,
    ) {}

    public function resolveCart(Request $request, ?User $user = null): StoreCart
    {
        $user ??= $request->user();

        if ($user) {
            $cart = StoreCart::firstOrCreate(['user_id' => $user->id], [
                'expires_at' => now()->addDays(30),
            ]);

            return $cart;
        }

        $token = $request->session()->get('store_cart_token');
        if (! $token) {
            $token = Str::random(40);
            $request->session()->put('store_cart_token', $token);
        }

        return StoreCart::firstOrCreate(
            ['guest_token' => $token],
            ['expires_at' => now()->addDays(14)]
        );
    }

    public function mergeGuestIntoUser(Request $request, User $user): void
    {
        $token = $request->session()->get('store_cart_token');
        if (! $token) {
            return;
        }

        $guest = StoreCart::where('guest_token', $token)->with('items')->first();
        if (! $guest || $guest->items->isEmpty()) {
            return;
        }

        $userCart = $this->resolveCart($request, $user);

        foreach ($guest->items as $item) {
            $existing = $userCart->items()
                ->where('product_id', $item->product_id)
                ->where(function ($q) use ($item) {
                    $item->variation_id
                        ? $q->where('variation_id', $item->variation_id)
                        : $q->whereNull('variation_id');
                })
                ->first();

            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $item->quantity]);
            } else {
                $userCart->items()->create($item->only([
                    'product_id', 'variation_id', 'quantity', 'display_unit_price',
                ]));
            }
        }

        $guest->items()->delete();
        $guest->delete();
        $request->session()->forget('store_cart_token');
    }

    public function addItem(StoreCart $cart, int $productId, int $qty = 1, ?int $variationId = null): StoreCartItem
    {
        $qty = max(1, $qty);
        $product = StoreProduct::findOrFail($productId);

        if (! $product->isPurchasable()) {
            throw ValidationException::withMessages(['product' => 'این محصول قابل خرید نیست.']);
        }

        $variation = $variationId
            ? $product->variations()->whereKey($variationId)->first()
            : null;

        if ($variationId && ! $variation) {
            throw ValidationException::withMessages(['product' => 'گزینه انتخاب‌شده معتبر نیست.']);
        }

        $unit = $this->pricing->unitPriceFor($product, $variation);
        if ((float) $unit <= 0) {
            throw ValidationException::withMessages([
                'product' => 'این محصول قیمت مشخصی ندارد و قابل افزودن به سبد نیست؛ از استعلام قیمت استفاده کنید.',
            ]);
        }

        $this->inventory->assertSellable($product, $qty, $variationId);

        $item = $cart->items()
            ->where('product_id', $productId)
            ->where(function ($q) use ($variationId) {
                $variationId
                    ? $q->where('variation_id', $variationId)
                    : $q->whereNull('variation_id');
            })
            ->first();

        if ($item) {
            $newQty = $item->quantity + $qty;
            $this->inventory->assertSellable($product, $newQty, $variationId);
            $item->update([
                'quantity' => $newQty,
                'display_unit_price' => $unit,
            ]);

            return $item->fresh();
        }

        return $cart->items()->create([
            'product_id' => $productId,
            'variation_id' => $variationId,
            'quantity' => $qty,
            'display_unit_price' => $unit,
        ]);
    }

    public function updateQuantity(StoreCart $cart, int $itemId, int $qty): void
    {
        $item = $cart->items()->whereKey($itemId)->firstOrFail();
        if ($qty <= 0) {
            $item->delete();

            return;
        }

        $this->inventory->assertSellable($item->product, $qty, $item->variation_id);
        $unit = $this->pricing->unitPriceFor($item->product, $item->variation);
        $item->update(['quantity' => $qty, 'display_unit_price' => $unit]);
    }

    public function removeItem(StoreCart $cart, int $itemId): void
    {
        $cart->items()->whereKey($itemId)->delete();
    }

    public function totals(StoreCart $cart): array
    {
        $cart->load(['items.product', 'items.variation']);

        return $this->pricing->calculateCartLines($cart->items);
    }

    public function itemCount(StoreCart $cart): int
    {
        return (int) $cart->items()->sum('quantity');
    }

    public function clear(StoreCart $cart): void
    {
        $cart->items()->delete();
    }
}
