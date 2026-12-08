<?php

namespace Packages\Store\Http\Livewire\Public;

use Packages\Store\Http\Livewire\Public\Concerns\DispatchesStoreCartUpdates;
use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreWishlist;
use Packages\Store\Services\StoreCartService;
use Packages\Store\Services\StoreReviewService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProductShow extends Component
{
    use DispatchesStoreCartUpdates;

    public StoreProduct $product;

    public int $qty = 1;

    public ?int $variationId = null;

    public string $reviewTitle = '';

    public string $reviewBody = '';

    public int $rating = 5;

    public bool $showReviewSheet = false;

    public function mount(string $slug): void
    {
        $this->product = StoreProduct::query()
            ->shopVisible()
            ->where('slug', $slug)
            ->with([
                'brand', 'images', 'categories',
                'variations' => fn ($q) => $q->where('is_active', true),
                'attributeValues.attribute', 'attributeValues.value',
                'relatedProducts.primaryImage',
                'approvedReviews',
            ])
            ->firstOrFail();

        $firstVariation = $this->product->variations->first();
        if ($firstVariation) {
            $this->variationId = $firstVariation->id;
        }
    }

    public function selectVariation(int $variationId): void
    {
        $exists = $this->product->variations->contains('id', $variationId);
        if ($exists) {
            $this->variationId = $variationId;
        }
    }

    public function addToCart(StoreCartService $carts, ?int $productId = null): void
    {
        $cart = $carts->resolveCart(request());
        $id = $productId ?: $this->product->id;
        $qty = $productId ? 1 : max(1, $this->qty);
        $variationId = $productId ? null : $this->variationId;
        $carts->addItem($cart, $id, $qty, $variationId);
        $this->broadcastStoreCartUpdated();
        session()->flash('success', 'به سبد خرید اضافه شد.');
    }

    public function toggleWishlist(): void
    {
        $user = Auth::user();
        if (! $user) {
            $this->redirect(route('login'));

            return;
        }

        $existing = StoreWishlist::where('user_id', $user->id)->where('product_id', $this->product->id)->first();
        if ($existing) {
            $existing->delete();
            session()->flash('success', 'از علاقه‌مندی‌ها حذف شد.');
        } else {
            StoreWishlist::create(['user_id' => $user->id, 'product_id' => $this->product->id]);
            session()->flash('success', 'به علاقه‌مندی‌ها اضافه شد.');
        }
    }

    public function openReviewSheet(): void
    {
        $this->showReviewSheet = true;
    }

    public function closeReviewSheet(): void
    {
        $this->showReviewSheet = false;
    }

    public function setRating(int $value): void
    {
        $this->rating = max(1, min(5, $value));
    }

    public function submitReview(StoreReviewService $reviews): void
    {
        $reviews->submit($this->product, [
            'rating' => $this->rating,
            'title' => $this->reviewTitle,
            'body' => $this->reviewBody,
            'author_name' => Auth::user()?->name,
        ], Auth::user());

        $this->reset(['reviewTitle', 'reviewBody']);
        $this->rating = 5;
        $this->showReviewSheet = false;
        session()->flash('success', 'نظر شما ثبت شد و پس از تأیید ادمین نمایش داده می‌شود.');
    }

    public function render()
    {
        // Always reload approved-only reviews: Livewire rehydrates $product without
        // mount eager-loads, so a plain reviews() relation would leak pending items.
        $this->product->unsetRelation('approvedReviews');
        $this->product->load('approvedReviews');

        $similar = StoreProduct::shopVisible()
            ->where('id', '!=', $this->product->id)
            ->where('brand_id', $this->product->brand_id)
            ->limit(4)
            ->with('primaryImage')
            ->get();

        $inWishlist = Auth::check()
            && StoreWishlist::where('user_id', Auth::id())->where('product_id', $this->product->id)->exists();

        $descriptionHtml = app(\Packages\Store\Services\StoreProductService::class)
            ->publicHtml($this->product->description);

        $approvedReviews = $this->product->approvedReviews;

        return view('livewire.public.shop.product-show', compact('similar', 'inWishlist', 'descriptionHtml', 'approvedReviews'))
            ->layout('layouts.public');
    }
}
