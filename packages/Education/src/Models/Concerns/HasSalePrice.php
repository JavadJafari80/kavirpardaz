<?php

namespace Packages\Education\Models\Concerns;

trait HasSalePrice
{
    public function isFree(): bool
    {
        return (bool) $this->is_free;
    }

    public function saleEnabled(): bool
    {
        return (bool) $this->sale_enabled;
    }

    public function priceOnRequest(): bool
    {
        return (bool) $this->price_on_request;
    }

    public function listPrice(): string
    {
        return bcadd((string) ($this->price ?? 0), '0', 2);
    }

    public function salePrice(): ?string
    {
        if ($this->sale_price === null || $this->sale_price === '') {
            return null;
        }

        return bcadd((string) $this->sale_price, '0', 2);
    }

    public function saleIsActive(): bool
    {
        if ($this->salePrice() === null) {
            return false;
        }

        $now = now();
        if ($this->sale_starts_at && $this->sale_starts_at->gt($now)) {
            return false;
        }
        if ($this->sale_ends_at && $this->sale_ends_at->lt($now)) {
            return false;
        }

        return true;
    }

    protected function saleCasts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_free' => 'boolean',
            'sale_enabled' => 'boolean',
            'price_on_request' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
