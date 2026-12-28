<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_without_floats(): void
    {
        $this->assertSame(115, Money::toKobo('1.15'));
        $this->assertSame(1010, Money::toKobo('10.1'));
        $this->assertSame(500, Money::toKobo('5'));
        $this->assertSame('₦1,234,567.05', Money::format(123456705));
        $this->assertSame('-₦0.50', Money::format(-50));
    }

    #[DataProvider('badAmounts')]
    public function test_it_rejects_bad_amounts(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toKobo($amount);
    }

    public static function badAmounts(): array
    {
        return [[''], ['-1'], ['1.234'], ['1e3'], ['1,000'], ["5\n"], ['1000000000']];
    }
}
