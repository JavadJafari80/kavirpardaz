<?php

namespace App\Livewire\Admin\Hardware;

use App\Models\Hardware\HwProductReview;
use App\Services\Hardware\HardwareReviewService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewList extends Component
{
    use WithPagination;

    public string $status = '';

    public function setStatus(int $id, string $status, HardwareReviewService $service): void
    {
        $service->moderate(HwProductReview::findOrFail($id), $status, Auth::user());
        session()->flash('success', 'وضعیت نظر به‌روز شد.');
    }

    public function render()
    {
        $reviews = HwProductReview::query()
            ->with('product')
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(20);

        return view('livewire.admin.hardware.review-list', compact('reviews'))
            ->extends('admin.layouts.master')->section('main');
    }
}
