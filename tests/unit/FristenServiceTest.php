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

    /**
     * Ursprünglicher Algorithmus des Cronjobs: Spielplan erstellen, wenn höchstens noch ein Dienstag
     * zwischen dem (ggf. um einen Tag verschobenen) aktuellen Datum und dem Turnier liegt.
     */
    private static function alterCronjobAlgorithmus(int $datum_turnier, int $aktuelles_datum): bool
    {
        if (date("N", $aktuelles_datum) == 2) {
            $aktuelles_datum = strtotime("+1 day", $aktuelles_datum);
        }
        $dienstag_counter = 0;
        while ($aktuelles_datum < $datum_turnier) {
            if (date("N", $aktuelles_datum) == 2) {
                $dienstag_counter++;
                if ($dienstag_counter > 1) {
                    return false;
                }
            }
            $aktuelles_datum = strtotime("+1 day", $aktuelles_datum);
        }
        return true;
    }

    public function testSpielplanErstellungEntsprichtAltemCronjob(): void
    {
        $turnierdatum = new DateTime('2026-11-30');
        for ($t = 0; $t < 14; $t++) {
            $turnier = $this->createStub(Turnier::class);
            $turnier->method('getDatum')->willReturn(clone $turnierdatum);
            $frist = FristenService::spielplanErstellung($turnier);

            // Cronjob läuft nachts um 03:00 Uhr an den 21 Tagen vor dem Turnier
            for ($d = 21; $d >= 1; $d--) {
                $jetzt = (new \DateTimeImmutable($turnierdatum->format('Y-m-d') . ' 03:00'))->modify("-$d days");
                $this->assertSame(
                    self::alterCronjobAlgorithmus($turnierdatum->getTimestamp(), $jetzt->getTimestamp()),
                    $frist <= $jetzt,
                    'Turnier ' . $turnierdatum->format('D Y-m-d') . ', Cronjob ' . $jetzt->format('D Y-m-d'),
                );
            }
            $turnierdatum->modify('+1 day');
        }
    }

    public function testSpieltagBeginnIstMittwoch(): void
    {
        foreach (['2026-12-05' => '2026-12-02', '2026-12-08' => '2026-12-02', '2026-12-09' => '2026-12-09'] as $datum => $mittwoch) {
            $turnier = $this->createStub(Turnier::class);
            $turnier->method('getDatum')->willReturn(new DateTime($datum));
            $this->assertSame($mittwoch, FristenService::spieltagBeginn($turnier)->format('Y-m-d'));
        }
    }
}
