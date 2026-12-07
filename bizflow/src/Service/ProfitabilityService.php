<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\OrderItem;
use App\Model\PricingResult;

/** All monetary calculations use integer cents; only percentages are floating point. */
final class ProfitabilityService
{
    public function parseMoneyToCents(string $value): int
    {
        $value = trim(str_replace(',', '.', $value));
        if (!preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/D', $value)) {
            throw new \InvalidArgumentException('Введите денежное значение с точностью не более двух знаков.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = str_pad($fraction, 2, '0');
        $wholeInt = (int) $whole;
        if ($wholeInt > intdiv(PHP_INT_MAX - (int) $fraction, 100)) {
            throw new \InvalidArgumentException('Сумма слишком велика.');
        }
        $cents = $wholeInt * 100 + (int) $fraction;
        if ($cents > 1_000_000_000_000) {
            throw new \InvalidArgumentException('Сумма превышает допустимый предел 10 млрд ₽.');
        }
        return $cents;
    }

    /** @return array<string, int|float|null|array<string, int|float|null>> */
    public function simulate(int $plannedVolume, int $unitPriceCents, int $unitCostCents, float $discountPercent): array
    {
        if ($plannedVolume < 1 || $plannedVolume > 1_000_000) {
            throw new \InvalidArgumentException('Планируемый объём должен быть от 1 до 1 000 000 единиц.');
        }
        if ($unitPriceCents < 1 || $unitCostCents < 0 || $unitCostCents > $unitPriceCents) {
            throw new \InvalidArgumentException('Цена должна быть больше нуля, а себестоимость — от нуля до цены.');
        }
        if (!is_finite($discountPercent) || $discountPercent < 0 || $discountPercent > 100) {
            throw new \InvalidArgumentException('Скидка должна быть от 0 до 100 процентов.');
        }

        $unitDiscountCents = (int) round($unitPriceCents * $discountPercent / 100, 0, PHP_ROUND_HALF_UP);
        $discountedUnitRevenue = max(0, $unitPriceCents - $unitDiscountCents);
        $baselineRevenue = $plannedVolume * $unitPriceCents;
        $discountedRevenue = $plannedVolume * $discountedUnitRevenue;
        $cost = $plannedVolume * $unitCostCents;
        $baselineProfit = $baselineRevenue - $cost;
        $discountedProfit = $discountedRevenue - $cost;
        $discountAmount = $baselineRevenue - $discountedRevenue;
        $discountedUnitProfit = $discountedUnitRevenue - $unitCostCents;
        $requiredVolume = null;
        $additionalVolume = null;
        $growthPercent = null;

        if ($baselineProfit <= 0) {
            $requiredVolume = $plannedVolume;
            $additionalVolume = 0;
            $growthPercent = 0.0;
        } elseif ($discountedUnitProfit > 0) {
            $requiredVolume = intdiv($baselineProfit + $discountedUnitProfit - 1, $discountedUnitProfit);
            $additionalVolume = max(0, $requiredVolume - $plannedVolume);
            $growthPercent = ($additionalVolume / $plannedVolume) * 100;
        }

        return [
            'baseline' => [
                'revenue_cents' => $baselineRevenue,
                'discount_cents' => 0,
                'cost_cents' => $cost,
                'gross_profit_cents' => $baselineProfit,
                'gross_margin_percent' => $baselineRevenue > 0 ? ($baselineProfit / $baselineRevenue) * 100 : 0.0,
            ],
            'discounted' => [
                'revenue_cents' => $discountedRevenue,
                'discount_cents' => $discountAmount,
                'cost_cents' => $cost,
                'gross_profit_cents' => $discountedProfit,
                'gross_margin_percent' => $discountedRevenue > 0 ? ($discountedProfit / $discountedRevenue) * 100 : 0.0,
            ],
            'required_volume' => $requiredVolume,
            'additional_volume' => $additionalVolume,
            'required_growth_percent' => $growthPercent,
            'discounted_unit_profit_cents' => $discountedUnitProfit,
        ];
    }

    /** @param iterable<OrderItem> $items @return array<string, int|float> */
    public function calculateOrder(PricingResult $pricing, iterable $items): array
    {
        $cost = 0;
        foreach ($items as $item) {
            $cost += $item->getLineCostCents();
        }
        $revenue = $pricing->finalCents;
        $profit = $revenue - $cost;
        return [
            'subtotal_cents' => $pricing->subtotalCents,
            'discount_cents' => $pricing->discountCents,
            'revenue_cents' => $revenue,
            'cost_cents' => $cost,
            'gross_profit_cents' => $profit,
            'gross_margin_percent' => $revenue > 0 ? ($profit / $revenue) * 100 : 0.0,
        ];
    }
}
