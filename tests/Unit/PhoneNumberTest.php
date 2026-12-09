<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_it_normalizes_philippine_mobile_numbers(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    public static function numbers(): array
    {
        return [
            'local with spaces' => ['0917 123 4567', '09171234567'],
            'local with dashes' => ['0917-123-4567', '09171234567'],
            'international with plus' => ['+63 917 123 4567', '09171234567'],
            'international without plus' => ['639171234567', '09171234567'],
            'brackets' => ['(0917) 123 4567', '09171234567'],
            'not a mobile stays as typed' => ['12345', '12345'],
        ];
    }

    public function test_it_formats_for_display(): void
    {
        $this->assertSame('0917 123 4567', PhoneNumber::format('09171234567'));
        $this->assertSame('12345', PhoneNumber::format('12345'));
    }
}
