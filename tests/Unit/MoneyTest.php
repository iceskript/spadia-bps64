<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_money_without_losing_decimal_precision(): void
    {
        $this->assertSame(12345, Money::toCents('123.45'));
        $this->assertSame('123.45', Money::fromCents(12345));
        $this->assertSame('-1.05', Money::fromCents(-105));
    }

    public function test_it_rejects_more_than_two_decimal_places(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toCents('1.234');
    }
}
