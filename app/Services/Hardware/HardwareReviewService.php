<?php

namespace App\Services\Hardware;

use App\Models\Hardware\HwProduct;
use App\Models\Hardware\HwProductReview;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class HardwareReviewService
{
    public function submit(HwProduct $product, array $data, ?User $user = null): HwProductReview
    {
        $rating = (int) ($data['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages(['rating' => 'امتیاز باید بین ۱ تا ۵ باشد.']);
        }

        $body = trim((string) ($data['body'] ?? ''));
        if (mb_strlen($body) < 3) {
            throw ValidationException::withMessages(['body' => 'متن نظر کوتاه است.']);
        }

        return HwProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'author_name' => $user?->name ?: ($data['author_name'] ?? 'مهمان'),
            'rating' => $rating,
            'title' => $data['title'] ?? null,
            'body' => $body,
            'status' => 'pending',
        ]);
    }

    public function moderate(HwProductReview $review, string $status, $user): HwProductReview
    {
        app(HardwareAccessService::class)->assertCanAccess($user, 'admin/hardware/reviews');

        if (! in_array($status, ['approved', 'rejected', 'pending'], true)) {
            throw ValidationException::withMessages(['status' => 'وضعیت نامعتبر است.']);
        }

        $review->update(['status' => $status]);

        return $review->fresh();
    }
}
