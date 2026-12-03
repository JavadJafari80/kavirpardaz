<?php

namespace Packages\Store\Services;

use Packages\Store\Models\StoreProduct;
use Packages\Store\Models\StoreProductReview;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class StoreReviewService
{
    public function submit(StoreProduct $product, array $data, ?User $user = null): StoreProductReview
    {
        $rating = (int) ($data['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages(['rating' => 'امتیاز باید بین ۱ تا ۵ باشد.']);
        }

        $body = trim((string) ($data['body'] ?? ''));
        if (mb_strlen($body) < 3) {
            throw ValidationException::withMessages(['body' => 'متن نظر کوتاه است.']);
        }

        return StoreProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'author_name' => $user?->name ?: ($data['author_name'] ?? 'مهمان'),
            'rating' => $rating,
            'title' => $data['title'] ?? null,
            'body' => $body,
            'status' => 'pending',
        ]);
    }

    public function moderate(StoreProductReview $review, string $status, $user): StoreProductReview
    {
        app(StoreAccessService::class)->assertCanAccess($user, 'admin/store/reviews');

        if (! in_array($status, ['approved', 'rejected', 'pending'], true)) {
            throw ValidationException::withMessages(['status' => 'وضعیت نامعتبر است.']);
        }

        $review->update(['status' => $status]);

        return $review->fresh();
    }
}
