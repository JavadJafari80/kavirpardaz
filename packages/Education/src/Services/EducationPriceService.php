<?php

namespace Packages\Education\Services;

use Packages\Education\Contracts\Sellable;

class EducationPriceService
{
    public function current(Sellable $item): string
    {
        if ($item->isFree()) {
            return '0.00';
        }

        if ($item->salePrice() !== null && $this->saleWindowOpen($item)) {
            return $item->salePrice();
        }

        return $item->listPrice();
    }

    public function purchasable(Sellable $item): bool
    {
        if (! $item->isPubliclyListed() || $item->isFree() || ! $item->saleEnabled() || $item->priceOnRequest()) {
            return false;
        }

        return true;
    }

    private function saleWindowOpen(Sellable $item): bool
    {
        if (! method_exists($item, 'saleIsActive')) {
            return true;
        }

        return $item->saleIsActive();
    }
}
