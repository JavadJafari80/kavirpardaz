<?php

namespace Packages\Marketing\Http\Livewire\Panel;

use Packages\Marketing\Models\Company;
use Packages\Marketing\Models\MarketerNegotiation;
use Packages\Marketing\Models\MarketerOrder;
use Packages\Catalog\Models\Product;
use Packages\Marketing\Services\MarketerNegotiationService;
use Packages\Marketing\Services\MarketerOrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;

#[Title('ثبت سفارش | پنل بازاریاب')]
class OrderCreate extends MarketerPage
{
    public int $step = 1;

    public bool $isEditMode = false;

    public ?MarketerOrder $order = null;

    public ?int $negotiationId = null;

    public ?int $companyId = null;

    public ?int $productId = null;

    public string $marketerNotes = '';

    public bool $selectionReady = false;

    public array $calculation = [];

    public string $planSlug = '';

    public function mount(
        MarketerNegotiationService $negotiations,
        MarketerOrderService $orders,
        ?MarketerNegotiation $negotiation = null,
        ?MarketerOrder $order = null,
    ): void {
        if ($order) {
            $this->isEditMode = true;
            try {
                $this->order = $orders->prepareForMarketerEdit($order, auth()->user());
            } catch (ValidationException $e) {
                session()->flash('error', collect($e->errors())->flatten()->first() ?? 'این سفارش قابل ویرایش نیست.');
                $this->redirect(route('marketer.orders.show', $order), navigate: false);

                return;
            }

            $this->negotiationId = (int) $this->order->negotiation_id;
            $this->companyId = (int) $this->order->company_id;
            $this->productId = (int) $this->order->product_id;
            $this->marketerNotes = (string) ($this->order->marketer_notes ?? '');
            $this->step = 4;
            $this->hydrateFromOrder();

            return;
        }

        if ($negotiation) {
            $negotiations->assertOwns($negotiation, auth()->user());
            if ($this->redirectIfNegotiationAlreadyHasOrder($negotiation)) {
                return;
            }
            $this->negotiationId = $negotiation->id;
            $this->step = 2;
            if ($negotiation->companies()->count() === 0) {
                session()->flash('error', 'ابتدا حداقل یک شرکت به این مذاکره اضافه کنید.');
                $this->redirect(route('marketer.negotiations.show', $negotiation), navigate: false);
            }
        }
    }

    public function selectNegotiation(int $id, MarketerNegotiationService $negotiations): void
    {
        $negotiation = MarketerNegotiation::query()->findOrFail($id);
        $negotiations->assertOwns($negotiation, auth()->user());
        if ($this->redirectIfNegotiationAlreadyHasOrder($negotiation)) {
            return;
        }
        $this->negotiationId = $id;
        $this->companyId = null;
        $this->productId = null;
        $this->order = null;

        if ($negotiation->companies()->count() === 0) {
            session()->flash('error', 'این مذاکره شرکتی ندارد. ابتدا شرکت اضافه کنید.');
            $this->redirect(route('marketer.negotiations.show', $negotiation), navigate: false);

            return;
        }

        $this->step = 2;
    }

    public function selectCompany(int $id, MarketerNegotiationService $negotiations): void
    {
        $negotiation = $this->currentNegotiationOrFail();
        $negotiations->assertOwns($negotiation, auth()->user());
        $company = Company::query()->findOrFail($id);
        $negotiations->assertCompanyBelongs($negotiation, $company);

        $this->companyId = $id;
        $this->productId = null;
        $this->order = null;
        $this->step = 3;
    }

    public function selectProduct(int $id, MarketerOrderService $orders): void
    {
        $negotiation = $this->currentNegotiationOrFail();
        $company = $this->currentCompanyOrFail();
        $product = Product::query()->findOrFail($id);

        try {
            $this->order = $orders->findOrCreateDraft(auth()->user(), $negotiation, $company, $product);
            $this->productId = (int) $this->order->product_id;
            $this->companyId = (int) $this->order->company_id;
            $this->marketerNotes = (string) ($this->order->marketer_notes ?? '');
            $this->hydrateFromOrder();
            $this->step = 4;
        } catch (ValidationException $e) {
            $this->addError('productId', collect($e->errors())->flatten()->first() ?? 'امکان ایجاد سفارش نیست.');
        }
    }

    public function goToStep(int $step): void
    {
        if ($this->isEditMode) {
            return;
        }
        if ($step < 1 || $step > 4) {
            return;
        }
        if ($step >= 2 && ! $this->negotiationId) {
            return;
        }
        if ($step >= 3 && ! $this->companyId) {
            return;
        }
        if ($step >= 4 && ! $this->order) {
            return;
        }
        $this->step = $step;
    }

    protected function hydrateFromOrder(): void
    {
        if (! $this->order) {
            return;
        }

        $snapshot = $this->order->selection_snapshot ?? [];
        $this->planSlug = (string) ($snapshot['plan_slug'] ?? $this->order->pricing_plan_slug ?? '');
        $this->calculation = is_array($snapshot['calculation'] ?? null) ? $snapshot['calculation'] : [];
        $this->selectionReady = ! $this->order->is_inquiry
            && $this->planSlug !== ''
            && ! empty($this->calculation['items']);
    }

    #[On('marketer-order-selection-updated')]
    public function onMarketerOrderSelectionUpdated(array $payload, MarketerOrderService $orders): void
    {
        if (! $this->order || $this->order->is_inquiry) {
            return;
        }

        try {
            $this->order = $orders->applyCalculatorSelection($this->order, auth()->user(), $payload);
            $this->hydrateFromOrder();
        } catch (ValidationException $e) {
            $this->addError('order', collect($e->errors())->flatten()->first() ?? 'خطا در ثبت انتخاب.');
        }
    }

    public function saveInquiryNotes(MarketerOrderService $orders): void
    {
        if (! $this->order?->is_inquiry) {
            return;
        }

        $this->validate(['marketerNotes' => 'required|string|min:10|max:5000']);
        $this->order = $orders->applyInquiryNotes($this->order, auth()->user(), $this->marketerNotes);
        session()->flash('success', 'توضیحات استعلام ذخیره شد.');
    }

    public function saveNotes(MarketerOrderService $orders): void
    {
        if (! $this->order) {
            return;
        }

        $this->order = $orders->updateDraftNotes(
            $this->order,
            auth()->user(),
            $this->marketerNotes !== '' ? $this->marketerNotes : null,
        );
        session()->flash('success', 'یادداشت ذخیره شد.');
    }

    public function submit(MarketerOrderService $orders)
    {
        if (! $this->order) {
            $this->addError('order', 'سفارش آماده نیست.');

            return;
        }

        $this->order = $orders->submit($this->order, auth()->user());
        session()->flash('success', 'سفارش برای بررسی ارسال شد.');

        return redirect()->route('marketer.orders.show', $this->order);
    }

    protected function redirectIfNegotiationAlreadyHasOrder(MarketerNegotiation $negotiation): bool
    {
        $existing = $negotiation->latestOrder();
        if (! $existing) {
            return false;
        }

        if ($existing->canMarketerModify()) {
            session()->flash('error', 'برای این مذاکره قبلاً سفارش ثبت شده است. همان سفارش را ادامه دهید.');
            $this->redirect(route('marketer.orders.edit', $existing), navigate: false);

            return true;
        }

        session()->flash('error', 'برای هر مذاکره فقط یک سفارش قابل ثبت است.');
        $this->redirect(route('marketer.negotiations.show', $negotiation), navigate: false);

        return true;
    }

    protected function currentNegotiationOrFail(): MarketerNegotiation
    {
        return MarketerNegotiation::query()->findOrFail((int) $this->negotiationId);
    }

    protected function currentCompanyOrFail(): Company
    {
        return Company::query()->findOrFail((int) $this->companyId);
    }

    public function render()
    {
        $negotiations = MarketerNegotiation::query()
            ->where('marketer_user_id', auth()->id())
            ->whereDoesntHave('orders')
            ->with(['customer', 'companies'])
            ->withCount('companies')
            ->orderByDesc('id')
            ->get();

        $selectedNegotiation = $this->negotiationId
            ? MarketerNegotiation::query()->with(['customer', 'companies'])->find($this->negotiationId)
            : null;

        $products = Product::query()
            ->where('is_active', true)
            ->where('publish_status', Product::PUBLISH_PUBLISHED)
            ->where(function ($q) {
                $q->whereIn('calculator_type', [
                    Product::CALCULATOR_MODULE,
                    Product::CALCULATOR_DASHT,
                    Product::CALCULATOR_CLOUD,
                    Product::CALCULATOR_INQUIRY,
                ])->orWhereIn('slug', array_keys(Product::LANDING_ROUTES));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.marketer.order-create', [
            'negotiations' => $negotiations,
            'selectedNegotiation' => $selectedNegotiation,
            'products' => $products,
            'product' => $this->order?->product,
            'company' => $this->companyId ? Company::query()->find($this->companyId) : null,
        ]);
    }
}
