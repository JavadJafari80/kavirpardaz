<?php

namespace Packages\Store\Http\Livewire\Admin;

use Packages\Store\Models\StoreProductReview;
use Packages\Store\Services\StoreReviewService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewList extends Component
{
    use WithPagination;

    public string $status = '';

    public function setStatus(int $id, string $status, StoreReviewService $service): void
    {
        $service->moderate(StoreProductReview::findOrFail($id), $status, Auth::user());
        session()->flash('success', 'وضعیت نظر به‌روز شد.');
    }

    public function render()
    {
        $reviews = StoreProductReview::query()
            ->with('product')
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.store.review-list', compact('reviews'))
            ->layout('admin.layouts.master');
    }
}
