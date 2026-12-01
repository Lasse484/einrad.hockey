<?php

namespace unit;

use App\Turnierbericht\Service\SpielerausleiheService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SpielerausleiheServiceTest extends TestCase
{
    public static function provideRaenge(): array
    {
        return [
            'Beispiel Ligamodus: Platz 20 von Platz 25' => [20, 'BC', 25, 'CD', true],
            'Platz 20 von Platz 24 zu nah'              => [20, 'BC', 24, 'BC', false],
            'Höher platziertes Team als Abgeber'        => [25, 'CD', 20, 'BC', false],
            'EF-Block leiht aus EF'                     => [42, 'EF', 43, 'EF', true],
            'EF-Block leiht aus F'                      => [42, 'EF', 50, 'F', true],
            'EF-Block leiht aus DE zu nah'              => [42, 'EF', 40, 'DE', false],
            'F-Block (Trainerregel) leiht von Platz 1'  => [50, 'F', 1, 'A', true],
            'Ohne Rang nicht erlaubt'                   => [null, null, 30, 'CD', false],
        ];
    }

    #[DataProvider('provideRaenge')]
    public function testIstRangErlaubt(?int $rangAuf, ?string $blockAuf, ?int $rangAb, ?string $blockAb, bool $erwartet): void
    {
        $this->assertSame($erwartet, SpielerausleiheService::istRangErlaubt($rangAuf, $blockAuf, $rangAb, $blockAb));
    }

    public function testParseSpielerOption(): void
    {
        $this->assertSame(['Max M.', 'Team A | B'], SpielerausleiheService::parseSpielerOption('Max M. | Team A | B'));
        $this->assertSame(['Max M.', null], SpielerausleiheService::parseSpielerOption(' Max M. '));
    }
}
