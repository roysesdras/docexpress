<?php

declare(strict_types=1);

namespace App\Services\Commercial;

final class CalculationService
{
    /**
     * Recalcule intégralement les lignes et totaux côté serveur (100 % PHP).
     *
     * @param list<array<string, mixed>> $rawItems
     * @return array{
     *     items: list<array<string, mixed>>,
     *     subtotal_ht: string,
     *     discount_amount: string,
     *     tax_amount: string,
     *     total_ttc: string
     * }
     */
    public function calculate(array $rawItems, float $globalDiscountRate = 0.0): array
    {
        $globalDiscountRate = max(0.0, min(100.0, $globalDiscountRate));
        $items = [];
        $subtotalBeforeGlobal = '0.00';
        $totalLineDiscount = '0.00';
        $totalTaxBeforeGlobal = '0.00';

        $position = 1;
        foreach ($rawItems as $raw) {
            $name = trim((string) ($raw['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $qty = max(0.0, (float) ($raw['quantity'] ?? 1));
            $unitPrice = max(0.0, (float) ($raw['unit_price'] ?? 0));
            $discountRate = max(0.0, min(100.0, (float) ($raw['discount_rate'] ?? 0)));
            $taxRate = max(0.0, min(100.0, (float) ($raw['tax_rate'] ?? 0)));

            $qtyStr = number_format($qty, 3, '.', '');
            $priceStr = number_format($unitPrice, 2, '.', '');
            $discStr = number_format($discountRate, 2, '.', '');
            $taxStr = number_format($taxRate, 2, '.', '');

            $gross = bcmul($qtyStr, $priceStr, 4);
            $lineDiscount = bcmul($gross, bcdiv($discStr, '100', 6), 4);
            $lineHt = bcsub($gross, $lineDiscount, 4);
            $lineTax = bcmul($lineHt, bcdiv($taxStr, '100', 6), 4);
            $lineTtc = bcadd($lineHt, $lineTax, 4);

            $lineHtRounded = $this->round2($lineHt);
            $lineTtcRounded = $this->round2($lineTtc);
            $lineDiscountRounded = $this->round2($lineDiscount);
            $lineTaxRounded = $this->round2($lineTax);

            $subtotalBeforeGlobal = bcadd($subtotalBeforeGlobal, $lineHtRounded, 2);
            $totalLineDiscount = bcadd($totalLineDiscount, $lineDiscountRounded, 2);
            $totalTaxBeforeGlobal = bcadd($totalTaxBeforeGlobal, $lineTaxRounded, 2);

            $items[] = [
                'position' => $position++,
                'name' => mb_substr($name, 0, 200),
                'description' => trim((string) ($raw['description'] ?? '')) ?: null,
                'quantity' => $qtyStr,
                'unit' => mb_substr(trim((string) ($raw['unit'] ?? 'unité')) ?: 'unité', 0, 40),
                'unit_price' => $priceStr,
                'discount_rate' => $discStr,
                'tax_rate' => $taxStr,
                'line_total_ht' => $lineHtRounded,
                'line_total_ttc' => $lineTtcRounded,
            ];
        }

        // Remise globale optionnelle appliquée proportionnellement sur le HT et la TVA
        $globalRateStr = number_format($globalDiscountRate, 2, '.', '');
        $globalFactor = bcdiv($globalRateStr, '100', 6);
        $globalDiscount = $this->round2(bcmul($subtotalBeforeGlobal, $globalFactor, 4));
        $netSubtotalHt = bcsub($subtotalBeforeGlobal, $globalDiscount, 2);
        $taxReduction = $this->round2(bcmul($totalTaxBeforeGlobal, $globalFactor, 4));
        $netTax = bcsub($totalTaxBeforeGlobal, $taxReduction, 2);
        $totalDiscount = bcadd($totalLineDiscount, $globalDiscount, 2);
        $totalTtc = bcadd($netSubtotalHt, $netTax, 2);

        return [
            'items' => $items,
            'subtotal_ht' => $netSubtotalHt,
            'discount_amount' => $totalDiscount,
            'tax_amount' => $netTax,
            'total_ttc' => $totalTtc,
        ];
    }

    public static function formatMoney(float|string $amount, string $currency = 'XOF'): string
    {
        $num = (float) $amount;
        $decimals = in_array(strtoupper($currency), ['XOF', 'XAF'], true) ? 0 : 2;
        return number_format($num, $decimals, ',', ' ') . ' ' . strtoupper($currency);
    }

    public static function amountInWords(float|string $amount, string $currency = 'XOF'): string
    {
        $code = strtoupper(trim($currency));
        $noCents = in_array($code, ['XOF', 'XAF'], true);
        $value = round((float) $amount, $noCents ? 0 : 2);
        $intPart = (int) floor($value);
        $decPart = $noCents ? 0 : (int) round(($value - $intPart) * 100);

        $formatter = new \NumberFormatter('fr', \NumberFormatter::SPELLOUT);
        $intWords = (string) $formatter->format($intPart);

        [$unitSingular, $unitPlural, $subSingular, $subPlural] = match ($code) {
            'XOF', 'XAF' => ['franc CFA', 'francs CFA', 'centime', 'centimes'],
            'EUR' => ['euro', 'euros', 'centime', 'centimes'],
            'USD' => ['dollar américain', 'dollars américains', 'cent', 'cents'],
            'CAD' => ['dollar canadien', 'dollars canadiens', 'cent', 'cents'],
            'MAD' => ['dirham', 'dirhams', 'centime', 'centimes'],
            'GBP' => ['livre sterling', 'livres sterling', 'penny', 'pence'],
            default => [$code, $code, 'centime', 'centimes'],
        };

        $unit = $intPart <= 1 ? $unitSingular : $unitPlural;
        $phrase = $intWords . ' ' . $unit;

        if ($decPart > 0) {
            $decWords = (string) $formatter->format($decPart);
            $sub = $decPart === 1 ? $subSingular : $subPlural;
            $phrase .= ' et ' . $decWords . ' ' . $sub;
        }

        return mb_strtoupper(mb_substr($phrase, 0, 1)) . mb_substr($phrase, 1);
    }

    private function round2(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
