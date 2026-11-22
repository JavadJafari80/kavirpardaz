<?php

namespace App\Support\SoftwareDocuments;

/**
 * DTO مالی قفل‌شده — قالب فقط نمایش را کنترل می‌کند، نه اعداد.
 */
final class SoftwareDocumentData
{
    /**
     * @param  array<string, mixed>  $seller
     * @param  array<string, mixed>  $buyer
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $totals
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public readonly string $documentType,
        public readonly string $serial,
        public readonly ?string $issuedAt,
        public readonly ?string $validUntil,
        public readonly array $seller,
        public readonly array $buyer,
        public readonly array $lines,
        public readonly array $totals,
        public readonly array $meta,
        public readonly ?string $documentTerms = null,
    ) {}

    public function toArray(): array
    {
        return [
            'document_type' => $this->documentType,
            'serial' => $this->serial,
            'issued_at' => $this->issuedAt,
            'valid_until' => $this->validUntil,
            'seller' => $this->seller,
            'buyer' => $this->buyer,
            'lines' => $this->lines,
            'totals' => $this->totals,
            'meta' => $this->meta,
            'document_terms' => $this->documentTerms,
        ];
    }
}
