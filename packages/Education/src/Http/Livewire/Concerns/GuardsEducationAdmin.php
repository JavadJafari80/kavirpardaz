<?php

namespace Packages\Education\Http\Livewire\Concerns;

trait GuardsEducationAdmin
{
    public function bootGuardsEducationAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    protected function saleRules(): array
    {
        return [
            'price' => 'nullable|numeric|min:0|max:999999999999',
            'sale_price' => 'nullable|numeric|min:0|max:999999999999',
            'sale_starts_at' => 'nullable|date',
            'sale_ends_at' => 'nullable|date',
            'is_free' => 'boolean',
            'sale_enabled' => 'boolean',
            'price_on_request' => 'boolean',
        ];
    }
}
