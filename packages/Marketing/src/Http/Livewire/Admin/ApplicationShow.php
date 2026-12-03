<?php

namespace Packages\Marketing\Http\Livewire\Admin;

use Packages\Marketing\Models\MarketerApplicationNote;
use Packages\Marketing\Models\MarketerCommissionRate;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Models\MarketerProfile;
use Packages\Catalog\Models\Product;
use App\Models\User;
use Packages\Marketing\Services\MarketerContractService;
use Packages\Marketing\Services\MarketerRegistrationService;
use Livewire\Component;

class ApplicationShow extends Component
{
    public MarketerProfile $profile;

    public string $reason = '';

    public string $noteBody = '';

    public string $noteType = 'note';

    public ?int $assigned_agent_id = null;

    public string $workflowStatus = '';

    /** @var array<int, array{product_id:int, cooperation_status:string, rate_percent:string}> */
    public array $rateItems = [];

    public function mount(MarketerProfile $profile): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->profile = $profile->load(['user', 'assignedAgent', 'reviewer', 'applicationNotes.author', 'contracts']);
        $this->assigned_agent_id = $profile->assigned_agent_id;
        $this->workflowStatus = $profile->status;
        $this->loadRateItems();
    }

    public function loadRateItems(): void
    {
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        $this->rateItems = $products->map(function (Product $product) {
            $rate = MarketerCommissionRate::query()
                ->where('marketer_user_id', $this->profile->user_id)
                ->where('product_id', $product->id)
                ->first();

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'cooperation_status' => $rate?->cooperation_status ?? MarketerCommissionRate::COOPERATION_UNSET,
                'rate_percent' => $rate && $rate->cooperation_status === MarketerCommissionRate::COOPERATION_AGREED
                    ? (string) $rate->rate_percent
                    : '',
            ];
        })->values()->all();
    }

    public function assignAgent(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->validate([
            'assigned_agent_id' => 'nullable|exists:users,id',
        ]);

        $this->profile->update([
            'assigned_agent_id' => $this->assigned_agent_id,
            'last_follow_up_at' => now(),
        ]);

        session()->flash('success', 'کارشناس مسئول ذخیره شد.');
        $this->profile->refresh();
    }

    public function addNote(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->validate([
            'noteBody' => 'required|string|min:3|max:2000',
            'noteType' => 'required|in:note,call,status_change',
        ]);

        MarketerApplicationNote::query()->create([
            'marketer_profile_id' => $this->profile->id,
            'created_by' => auth()->id(),
            'type' => $this->noteType,
            'body' => $this->noteBody,
        ]);

        $this->profile->update(['last_follow_up_at' => now()]);
        $this->noteBody = '';
        session()->flash('success', 'یادداشت ثبت شد.');
        $this->profile->load('applicationNotes.author');
    }

    public function changeStatus(MarketerRegistrationService $registration): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $registration->setWorkflowStatus($this->profile, $this->workflowStatus, auth()->user(), $this->reason ?: null);
        $this->reason = '';
        $this->profile->refresh();
        session()->flash('success', 'وضعیت به‌روز شد.');
    }

    public function saveRates(MarketerContractService $contracts): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $contracts->saveProductCooperations($this->profile, $this->rateItems, auth()->user());
        $this->profile->refresh();
        $this->loadRateItems();
        session()->flash('success', 'نرخ‌ها و وضعیت همکاری محصولات ذخیره شد.');
    }

    public function issueFinal(MarketerContractService $contracts): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $contracts->issueFinalContract($this->profile->fresh(['user']), auth()->user());
        $this->profile->refresh()->load('contracts');
        session()->flash('success', 'قرارداد نهایی صادر شد.');
    }

    public function approveFinal(MarketerRegistrationService $registration): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $registration->approve($this->profile->fresh(), auth()->user());
        $this->profile->refresh();
        session()->flash('success', 'حساب بازاریاب فعال شد.');
    }

    public function reject(MarketerRegistrationService $registration): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->validate(['reason' => 'required|string|min:3|max:500']);
        $registration->reject($this->profile, auth()->user(), $this->reason);
        $this->reason = '';
        $this->profile->refresh();
        session()->flash('success', 'درخواست رد شد.');
    }

    public function render()
    {
        $agents = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('role_type', ['admin', 'support']))
            ->orderBy('name')
            ->get(['id', 'name', 'last_name']);

        $general = $this->profile->contracts
            ->where('type', MarketerContract::TYPE_GENERAL)
            ->sortByDesc('id')
            ->first();
        $final = $this->profile->contracts
            ->where('type', MarketerContract::TYPE_FINAL)
            ->sortByDesc('id')
            ->first();

        return view('livewire.admin.marketer.application-show', [
            'agents' => $agents,
            'statuses' => MarketerProfile::STATUSES,
            'generalContract' => $general,
            'finalContract' => $final,
            'completeness' => $this->profile->contractProfileCompleteness(),
        ])->layout('admin.layouts.master');
    }
}
