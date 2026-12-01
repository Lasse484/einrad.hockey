<?php

namespace unit;

use App\Team\Service\TeamValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TeamKuerzelTest extends TestCase
{
    public static function provideKuerzel(): array
    {
        return [
            ['MUH', true],
            ['WÜL1', true],
            ['AB', false],
            ['ABCDE', false],
            ['A-B', false],
            ['', false],
        ];
    }

    #[DataProvider('provideKuerzel')]
    public function testIsValidKuerzelFormat(string $kuerzel, bool $erwartet): void
    {
        $this->assertSame($erwartet, TeamValidator::isValidKuerzelFormat($kuerzel));
    }

    public function testNormalisiereKuerzel(): void
    {
        $this->assertSame('WÜL', TeamValidator::normalisiereKuerzel(' wü l '));
    }
}
