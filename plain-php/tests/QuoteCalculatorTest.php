<?php

declare(strict_types=1);

namespace Tests;

use App\Domain\Money;
use App\Service\QuoteCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuoteCalculatorTest extends TestCase
{
    private QuoteCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new QuoteCalculator();
    }

    public function testRegularCalculation(): void
    {
        $quote = $this->calculator->calculate(10, Money::fromDecimal('1250'), 7);

        self::assertSame(1_250_000, $quote->subtotal->kopecks);
        self::assertSame(87_500, $quote->discountAmount->kopecks);
        self::assertSame(1_162_500, $quote->total->kopecks);
    }

    public function testZeroDiscount(): void
    {
        $quote = $this->calculator->calculate(2, Money::fromDecimal('10.50'), 0);

        self::assertSame(2_100, $quote->subtotal->kopecks);
        self::assertSame(0, $quote->discountAmount->kopecks);
        self::assertSame(2_100, $quote->total->kopecks);
    }

    public function testMaximumDiscount(): void
    {
        $quote = $this->calculator->calculate(1, Money::fromDecimal('100'), 50);

        self::assertSame(5_000, $quote->discountAmount->kopecks);
        self::assertSame(5_000, $quote->total->kopecks);
    }

    public function testDiscountRoundsHalfUpToOneKopeck(): void
    {
        $quote = $this->calculator->calculate(1, Money::fromKopecks(1), 50);

        self::assertSame(1, $quote->discountAmount->kopecks);
        self::assertSame(0, $quote->total->kopecks);
    }

    #[DataProvider('invalidArgumentsProvider')]
    public function testInvalidArgumentsAreRejected(int $quantity, int $priceKopecks, int $discount): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate($quantity, Money::fromKopecks($priceKopecks), $discount);
    }

    public static function invalidArgumentsProvider(): array
    {
        return [
            'zero quantity' => [0, 100, 5],
            'negative quantity' => [-1, 100, 5],
            'zero price' => [1, 0, 5],
            'negative price cannot be constructed' => [1, -100, 5],
            'negative discount' => [1, 100, -1],
            'discount above limit' => [1, 100, 51],
        ];
    }

    public function testMoneyParserRejectsMoreThanTwoDecimalPlaces(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromDecimal('12.345');
    }
}
