<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerProfile;
use Packages\Marketing\Services\MarketerRegistrationService;
use Livewire\Component;
use Livewire\WithPagination;

class MarketersList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public ?int $actingId = null;

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function suspend(int $id, MarketerRegistrationService $registration): void
    {
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $profile = MarketerProfile::query()->findOrFail($id);
        $registration->suspend($profile, auth()->user(), $this->reason);
        $this->reason = '';
        $this->actingId = null;
        session()->flash('success', 'بازاریاب تعلیق شد.');
    }

    public function reactivate(int $id, MarketerRegistrationService $registration): void
    {
        $profile = MarketerProfile::query()->findOrFail($id);
        $updated = $registration->reactivate($profile, auth()->user());

        if ($updated->status === MarketerProfile::STATUS_APPROVED) {
            session()->flash('success', 'حساب بازاریاب مجدداً فعال شد.');
        } else {
            session()->flash(
                'success',
                'فعال‌سازی مستقیم انجام نشد. وضعیت به «'.$updated->statusLabel().'» بازگشت؛ تکمیل فرآیند قرارداد الزامی است.'
            );
        }
    }

    public function render()
    {
        $query = MarketerProfile::query()
            ->with('user')
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('user', function ($u) use ($term) {
                    $u->where('name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->orderByDesc('id');

        return view('livewire.admin.marketer.marketers-list', [
            'marketers' => $query->paginate(20),
            'statuses' => MarketerProfile::STATUSES,
        ])->layout('admin.layouts.master');
    }
}