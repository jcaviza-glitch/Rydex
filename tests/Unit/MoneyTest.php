<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_it_formats_pesos(int|float|string|null $amount, string $expected): void
    {
        $this->assertSame($expected, Money::format($amount));
    }

    public static function amounts(): array
    {
        return [
            'integer' => [1250, '₱1,250.00'],
            'decimal string from the database' => ['1250.50', '₱1,250.50'],
            'zero' => [0, '₱0.00'],
            'null' => [null, '₱0.00'],
            'large' => [1234567.891, '₱1,234,567.89'],
            'negative' => [-300, '-₱300.00'],
        ];
    }
}
