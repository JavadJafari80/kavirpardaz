<?php

namespace App\Support\SoftwareDocuments;

/**
 * Maps ModulePricingService calculation lines into persisted quote/order item fields.
 *
 * unit_price is stored as the list (pre-discount) unit so invoices can show
 * درصد تخفیف and مبلغ تخفیف alongside the net line total.
 */
final class CalculationItemMapper
{
    /**
     * @param  array<string, mixed>  $item
     * @return array{
     *     quantity: int,
     *     unit_price: string,
     *     discount_percent: int,
     *     discount_amount: string,
     *     line_total: string
     * }
     */
    public static function toPersistedAmounts(array $item): array
    {
        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $effectiveUnit = self::money($item['unit_price'] ?? '0');
        $listUnit = self::money($item['list_price'] ?? $item['unit_price'] ?? '0');

        if (bccomp($listUnit, $effectiveUnit, 2) < 0) {
            $listUnit = $effectiveUnit;
        }

        $discountPercent = max(0, min(100, (int) ($item['discount_percent'] ?? 0)));

        if ($discountPercent === 0 && bccomp($listUnit, $effectiveUnit, 2) > 0) {
            $discountPercent = (int) round((float) bcmul(bcdiv(bcsub($listUnit, $effectiveUnit, 4), $listUnit, 6), '100', 2));
            $discountPercent = max(0, min(100, $discountPercent));
        }

        $discountAmount = bcmul(bcsub($listUnit, $effectiveUnit, 2), (string) $quantity, 2);
        $lineTotal = array_key_exists('line_total', $item)
            ? self::money($item['line_total'])
            : bcmul($effectiveUnit, (string) $quantity, 2);

        return [
            'quantity' => $quantity,
            'unit_price' => $listUnit,
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'line_total' => $lineTotal,
        ];
    }

    private static function money(mixed $value): string
    {
        return (string) bcadd((string) ($value ?? '0'), '0', 2);
    }
}
