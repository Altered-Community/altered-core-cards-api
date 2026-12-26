<?php

namespace App\Tests\Unit\Model;

use App\Model\CardName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CardNameTest extends TestCase
{
    #[DataProvider('names')]
    public function testResolve(?string $incoming, ?string $current, ?string $fallback, ?string $expected): void
    {
        self::assertSame($expected, CardName::resolve(['name' => $incoming, 'fallbackName' => $fallback], $current));
    }

    /** @return iterable<string, array{?string, ?string, ?string, ?string}> */
    public static function names(): iterable
    {
        yield 'usable incoming name wins' => ['Troie', 'Old', 'Troy', 'Troie'];
        yield 'empty name keeps stored one' => ['', 'Troya', 'Troy', 'Troya'];
        yield 'empty name falls back to English' => ['', null, 'Troy', 'Troy'];
        yield 'placeholders are replaced' => ['#N/A', '#N/A', 'Foiler', 'Foiler'];
        yield 'nothing usable leaves the input' => ['', null, null, ''];
    }
}
