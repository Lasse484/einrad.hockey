<?php

namespace unit;

use App\Turnier\Service\TurnierFeedService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TurnierFeedServiceTest extends TestCase
{
    public static function provideLogs(): array
    {
        return [
            ["Datum:  -> 03.10.2026\nTurniername:  -> Cup\nArt:  -> I\nAusrichter:  -> Team X\nBlock:  -> BC", 'neu'],
            ["Auf Setzliste: Team X (BC)", 'anmeldung'],
            ["Warteliste: 3. Team X", 'anmeldung'],
            ["Von Warteliste auf Setzliste: Team X", 'anmeldung'],
            ["Abmeldung: Team X von der setzliste", 'abmeldung'],
            ["Phase: warte -> setz\nTurnierplätze werden verlost.", 'losung'],
            ["Block: BC -> ABCDEF", 'block'],
            ["Turnier wurde abgesagt: Zu wenige Ligateams", 'abgesagt'],
            ["Spieltag: 3 -> 4", null],
        ];
    }

    #[DataProvider('provideLogs')]
    public function testKategorisiere(string $log, ?string $erwartet): void
    {
        $this->assertSame($erwartet, TurnierFeedService::kategorisiere($log));
    }

    public function testBeschreibeBlockwechsel(): void
    {
        $this->assertSame('Turnierblock geändert: BC -> ABCDEF', TurnierFeedService::beschreibe('block', "Phase: x\nBlock: BC -> ABCDEF"));
    }

    public function testLosungMitBlockwechselInBeidenKategorien(): void
    {
        $this->assertSame(['losung', 'block'], TurnierFeedService::kategorien("Phase: warte -> setz\nTurnierplätze werden verlost.\nBlock: F -> EF"));
    }
}
