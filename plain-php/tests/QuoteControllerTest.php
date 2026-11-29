<?php

declare(strict_types=1);

namespace Tests;

use App\Controller\QuoteController;
use App\Http\Request;
use App\Service\QuoteCalculator;
use PHPUnit\Framework\TestCase;

final class QuoteControllerTest extends TestCase
{
    public function testOpeningQuoteRouteDisplaysHtmlForm(): void
    {
        $controller = new QuoteController(new QuoteCalculator());
        $response = $controller->calculate(new Request('GET', '/quote', []));

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('action="/quote" method="get"', $response->body);
        self::assertStringContainsString('name="qty"', $response->body);
        self::assertStringContainsString('name="price"', $response->body);
        self::assertStringContainsString('Цена за единицу, руб.', $response->body);
        self::assertStringNotContainsString('Результат расчёта', $response->body);
    }

    public function testQuoteFormDisplaysActualCalculatorResult(): void
    {
        $controller = new QuoteController(new QuoteCalculator());
        $response = $controller->calculate(new Request('GET', '/quote', [
            'qty' => '10',
            'price' => '12.50',
            'discount' => '7',
        ]));

        self::assertSame(200, $response->statusCode);
        self::assertStringContainsString('Результат расчёта', $response->body);
        self::assertStringContainsString('116,25 ₽', $response->body);
    }
}
