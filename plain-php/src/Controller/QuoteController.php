<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Money;
use App\Http\Request;
use App\Http\Response;
use App\Service\QuoteCalculator;
use InvalidArgumentException;

final readonly class QuoteController
{
    public function __construct(private QuoteCalculator $calculator)
    {
    }

    public function calculate(Request $request): Response
    {
        $quantityRaw = $request->queryString('qty');
        $priceRaw = $request->queryString('price');
        $discountRaw = $request->queryString('discount');

        if ($quantityRaw === null || !preg_match('/^[1-9]\d*$/', $quantityRaw)) {
            throw new InvalidArgumentException('Параметр qty обязателен и должен быть целым числом больше нуля.');
        }

        if ($priceRaw === null) {
            throw new InvalidArgumentException('Параметр price обязателен.');
        }

        if ($discountRaw === null || !preg_match('/^(0|[1-9]\d*)$/', $discountRaw)) {
            throw new InvalidArgumentException('Параметр discount обязателен и должен быть целым числом.');
        }

        $quote = $this->calculator->calculate(
            (int) $quantityRaw,
            Money::fromDecimal($priceRaw),
            (int) $discountRaw
        );

        $rows = [
            'Количество' => (string) $quote->quantity,
            'Цена за единицу' => $quote->unitPrice->format(),
            'Скидка' => $quote->discountPercent . '%',
            'Сумма до скидки' => $quote->subtotal->format(),
            'Размер скидки' => $quote->discountAmount->format(),
            'Итого' => $quote->total->format(),
        ];

        $html = '<h1>Расчёт стоимости</h1><table border="1" cellpadding="8"><tbody>';

        foreach ($rows as $label => $value) {
            $html .= '<tr><th>' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</th><td>' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
        }

        $html .= '</tbody></table><p><a href="/">На главную</a></p>';

        return Response::html($html);
    }
}
