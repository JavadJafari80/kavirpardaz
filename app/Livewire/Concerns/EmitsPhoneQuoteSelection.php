<?php

namespace App\Livewire\Concerns;

/**
 * When a public calculator runs inside the phone-quote admin wizard
 * (uiMode = phone_quote), selection changes are pushed to the parent
 * instead of redirecting to checkout / instant proforma.
 */
trait EmitsPhoneQuoteSelection
{
    public string $uiMode = 'public';

    public function isPhoneQuoteMode(): bool
    {
        return $this->uiMode === 'phone_quote';
    }

    /**
     * @param  array<int, int>  $moduleIds
     * @param  array<int|string, int|string>  $optionQuantities
     * @param  array<string, mixed>  $calculation
     */
    protected function emitPhoneQuoteSelection(
        string $family,
        string $planSlug,
        array $moduleIds,
        array $optionQuantities,
        ?int $periodMonths,
        array $calculation,
        bool $applyConcurrent = false,
    ): void {
        if (! $this->isPhoneQuoteMode() || $planSlug === '' || empty($calculation['items'])) {
            return;
        }

        $this->dispatch('phone-quote-selection-updated', payload: [
            'family' => $family,
            'plan_slug' => $planSlug,
            'module_ids' => array_values(array_map('intval', $moduleIds)),
            'option_quantities' => collect($optionQuantities)
                ->mapWithKeys(fn ($qty, $id) => [(int) $id => (int) $qty])
                ->all(),
            'period_months' => $periodMonths,
            'apply_concurrent' => $applyConcurrent,
            'calculation' => $calculation,
        ]);
    }
}
