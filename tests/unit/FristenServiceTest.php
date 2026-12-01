<?php

namespace unit;

use App\Turnier\Entity\Turnier;
use App\Turnier\Service\FristenService;
use DateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FristenServiceTest extends TestCase
{
    public static function provideErgebnisFristen(): array
    {
        return [
            'Samstag'  => ['2026-12-05', '2026-12-07 18:00'],
            'Sonntag'  => ['2026-12-06', '2026-12-07 18:00'],
            'Montag'   => ['2026-12-07', '2026-12-14 18:00'],
            'Freitag'  => ['2026-12-04', '2026-12-07 18:00'],
        ];
    }

    #[DataProvider('provideErgebnisFristen')]
    public function testErgebnisEintragung(string $datum, string $erwartet): void
    {
        $turnier = $this->createStub(Turnier::class);
        $turnier->method('getDatum')->willReturn(new DateTime($datum));

        $this->assertSame($erwartet, FristenService::ergebnisEintragung($turnier)->format('Y-m-d H:i'));
    }

    public static function provideLosung(): array
    {
        // Ligamodus 4.1.2: Die Setzphase beginnt am Samstag vier Wochen vor dem Spieltag
        return [
            'Samstagsturnier'  => ['2027-02-13', '2027-01-16'],
            'Sonntagsturnier'  => ['2027-02-14', '2027-01-16'],
            'Montagsturnier'   => ['2027-02-15', '2027-01-16'],
            'Mittwochsturnier' => ['2027-02-17', '2027-01-23'],
        ];
    }

    #[DataProvider('provideLosung')]
    public function testLosungAmSamstagVierWochenVorDemSpieltag(string $datum, string $samstag): void
    {
        $turnier = $this->createStub(Turnier::class);
        $turnier->method('getDatum')->willReturn(new DateTime($datum));

        $this->assertSame($samstag . ' 00:00', FristenService::losung($turnier)->format('Y-m-d H:i'));
    }
}
