<?php

namespace Packages\Education\Contracts;

interface Sellable
{
    public function educationType(): string;

    public function educationId(): int;

    public function educationTitle(): string;

    public function isFree(): bool;

    public function saleEnabled(): bool;

    public function priceOnRequest(): bool;

    public function listPrice(): string;

    public function salePrice(): ?string;

    public function isPubliclyListed(): bool;
}
