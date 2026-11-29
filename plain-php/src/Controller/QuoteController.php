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

        // При первом открытии /quote показываем форму без попытки выполнить расчёт.
        if ($quantityRaw === null && $priceRaw === null && $discountRaw === null) {
            return Response::html($this->renderPage($this->renderForm()));
        }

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

        $resultHtml = '<section class="card"><h2>Результат расчёта</h2>'
            . '<div class="table-scroll"><table><tbody>';

        foreach ($rows as $label => $value) {
            $resultHtml .= '<tr><th scope="row">' . $this->escape($label)
                . '</th><td>' . $this->escape($value) . '</td></tr>';
        }

        $resultHtml .= '</tbody></table></div></section>';
        $formHtml = $this->renderForm($quantityRaw, $priceRaw, $discountRaw);

        return Response::html($this->renderPage($formHtml . $resultHtml));
    }

    private function renderForm(string $quantity = '10', string $price = '12.50', string $discount = '7'): string
    {
        return '<section class="card">'
            . '<h1>Расчёт стоимости заказа</h1>'
            . '<p>Укажите параметры заказа. Цена за единицу вводится в рублях; расчёт внутри приложения выполняется в целых копейках.</p>'
            . '<form class="form-grid" action="/quote" method="get">'
            . '<div class="field"><label for="qty">Количество</label>'
            . '<input id="qty" name="qty" type="number" min="1" step="1" required value="' . $this->escape($quantity) . '"></div>'
            . '<div class="field"><label for="price">Цена за единицу, руб.</label>'
            . '<input id="price" name="price" type="number" min="0.01" step="0.01" required value="' . $this->escape($price) . '"></div>'
            . '<div class="field"><label for="discount">Скидка, %</label>'
            . '<input id="discount" name="discount" type="number" min="0" max="50" step="1" required value="' . $this->escape($discount) . '"></div>'
            . '<div class="actions"><button type="submit">Рассчитать стоимость</button></div>'
            . '</form></section>';
    }

    private function renderPage(string $content): string
    {
        return '<!doctype html><html lang="ru"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Расчёт стоимости — BizFlow</title>'
            . '<link rel="stylesheet" href="/css/quote.css"></head><body>'
            . '<header class="site-header"><div class="container site-header__inner">'
            . '<a class="brand" href="/">BizFlow</a><nav aria-label="Основная навигация">'
            . '<ul class="menu"><li><a href="/">Главная</a></li><li><a href="/customers">Клиенты</a></li></ul>'
            . '</nav></div></header><main class="container">'
            . $content
            . '<p><a href="/">Вернуться на главную</a></p></main>'
            . '<footer class="container site-footer">Учебное приложение BizFlow · расчёт стоимости</footer>'
            . '</body></html>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
