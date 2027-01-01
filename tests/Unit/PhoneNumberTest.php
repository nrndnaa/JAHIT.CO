<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            ['012-345 6789', '+60123456789'],
            ['+60 12 345 6789', '+60123456789'],
            ['60123456789', '+60123456789'],
            ['123456789', '+60123456789'],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalizes_malaysian_phone_numbers(string $input, string $expected): void
    {
        self::assertSame($expected, PhoneNumber::normalize($input));
    }
}
