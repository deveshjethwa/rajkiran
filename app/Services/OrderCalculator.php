<?php

namespace App\Services;

use App\Enums\TaxType;
use App\Support\Money;

/**
 * Pure order total calculation. All arithmetic happens in paise.
 */
class OrderCalculator
{
    /**
     * @param  list<array{quantity: int|string, stitching_charge?: float|string|null, material_charge?: float|string|null, extra_charge?: float|string|null}>  $items
     * @return array{
     *     items: list<array{line_total: float}>,
     *     items_total: float, stitching_total: float, material_total: float, additional_charges: float,
     *     discount_amount: float, taxable_amount: float, cgst_rate: float, sgst_rate: float, igst_rate: float,
     *     cgst_amount: float, sgst_amount: float, igst_amount: float, total: float
     * }
     */
    public function calculate(
        array $items,
        float|string|null $additionalCharges = 0,
        string $discountType = 'flat',
        float|string|null $discountValue = 0,
        TaxType $taxType = TaxType::None,
        float|string $gstRate = 0,
    ): array {
        $lines = [];
        $itemsTotal = 0;
        $stitchingTotal = 0;
        $materialTotal = 0;

        foreach ($items as $item) {
            $quantity = max(1, (int) $item['quantity']);
            $stitching = Money::toPaise($item['stitching_charge'] ?? 0) * $quantity;
            $material = Money::toPaise($item['material_charge'] ?? 0) * $quantity;
            $extra = Money::toPaise($item['extra_charge'] ?? 0) * $quantity;
            $line = $stitching + $material + $extra;

            $stitchingTotal += $stitching;
            $materialTotal += $material + $extra;
            $itemsTotal += $line;
            $lines[] = ['line_total' => Money::fromPaise($line)];
        }

        $additional = max(0, Money::toPaise($additionalCharges));
        $gross = $itemsTotal + $additional;

        $discount = $discountType === 'percent'
            ? Money::percentOf($gross, min(100, max(0, (float) $discountValue)))
            : Money::toPaise($discountValue);
        $discount = min(max(0, $discount), $gross);

        $taxable = $gross - $discount;

        $rate = max(0, (float) $gstRate);
        $cgstRate = $sgstRate = $igstRate = 0.0;
        $cgst = $sgst = $igst = 0;

        if ($taxType === TaxType::IntraState && $rate > 0) {
            $cgstRate = $sgstRate = round($rate / 2, 2);
            $cgst = Money::percentOf($taxable, $cgstRate);
            $sgst = Money::percentOf($taxable, $sgstRate);
        } elseif ($taxType === TaxType::InterState && $rate > 0) {
            $igstRate = round($rate, 2);
            $igst = Money::percentOf($taxable, $igstRate);
        }

        return [
            'items' => $lines,
            'items_total' => Money::fromPaise($itemsTotal),
            'stitching_total' => Money::fromPaise($stitchingTotal),
            'material_total' => Money::fromPaise($materialTotal),
            'additional_charges' => Money::fromPaise($additional),
            'discount_amount' => Money::fromPaise($discount),
            'taxable_amount' => Money::fromPaise($taxable),
            'cgst_rate' => $cgstRate,
            'sgst_rate' => $sgstRate,
            'igst_rate' => $igstRate,
            'cgst_amount' => Money::fromPaise($cgst),
            'sgst_amount' => Money::fromPaise($sgst),
            'igst_amount' => Money::fromPaise($igst),
            'total' => Money::fromPaise($taxable + $cgst + $sgst + $igst),
        ];
    }
}
