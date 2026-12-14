<?php

namespace Packages\Education\Http\Livewire\Admin;

use App\Models\User;
use Livewire\Component;
use Packages\Education\Http\Livewire\Concerns\GuardsEducationAdmin;
use Packages\Education\Models\Entitlement;
use Packages\Education\Services\EducationAccessService;
use Packages\Education\Services\SoftwarePurchaseIntegrationService;
use Packages\Education\Support\EducationSource;

class AccessManager extends Component
{
    use GuardsEducationAdmin;

    public string $search = '';

    public ?int $userId = null;

    public string $subjectType = 'course';

    public $subjectId = '';

    public bool $canStream = true;

    public bool $canDownload = false;

    public $endsAt = '';

    public string $reason = '';

    public function grant(EducationAccessService $access): void
    {
        $data = $this->validate([
            'userId' => 'required|integer|exists:users,id',
            'subjectType' => 'required|in:video,chapter,module,course,bundle',
            'subjectId' => 'required|integer|min:1',
            'canStream' => 'boolean',
            'canDownload' => 'boolean',
            'endsAt' => 'nullable|date',
            'reason' => 'required|string|max:500',
        ]);
        $access->grant(
            User::query()->findOrFail($data['userId']),
            $data['subjectType'],
            (int) $data['subjectId'],
            EducationSource::ADMIN_GRANT,
            null,
            (bool) $data['canStream'],
            (bool) $data['canDownload'],
            null,
            $data['endsAt'] ?: null,
            auth()->id(),
            $data['reason'],
            [],
            true,
        );
        session()->flash('education_notice', 'دسترسی ثبت شد.');
    }

    public function revoke(int $id, EducationAccessService $access): void
    {
        $this->validate(['reason' => 'required|string|max:500']);
        $access->revoke(Entitlement::query()->findOrFail($id), auth()->user(), $this->reason);
        session()->flash('education_notice', 'دسترسی لغو شد. مجوزهای دیگر این کاربر دست نخورده‌اند.');
    }

    public function syncSoftware(SoftwarePurchaseIntegrationService $software): void
    {
        $count = $software->backfillPaidOrders();
        session()->flash('education_notice', 'همگام‌سازی سفارش‌های پرداخت‌شده انجام شد. تعداد بررسی: '.$count);
    }

    public function render()
    {
        $users = User::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone', 'email']);

        $grants = Entitlement::query()
            ->with(['user:id,name,phone', 'events' => fn ($query) => $query->latest('id')->limit(5)])
            ->when($this->userId, fn ($query) => $query->where('user_id', $this->userId))
            ->latest('id')
            ->paginate(20);

        return view('education::admin.access', [
            'users' => $users,
            'grants' => $grants,
        ])->layout('admin.layouts.master');
    }
}
