<?php

namespace unit;

use App\Team\Entity\Team;
use App\Turnier\Entity\Turnieranmeldung;
use App\Turnierbericht\Service\TurnierberichtValidator;
use PHPUnit\Framework\TestCase;

class TurnierberichtValidatorTest extends TestCase
{
    private function anmeldung(string $name): Turnieranmeldung
    {
        $team = $this->createStub(Team::class);
        $team->method('getName')->willReturn($name);
        $anmeldung = $this->createStub(Turnieranmeldung::class);
        $anmeldung->method('getTeam')->willReturn($team);
        return $anmeldung;
    }

    public function testValidTurnierTeamAkzeptiertTeamsDerSetzliste(): void
    {
        $setzliste = [$this->anmeldung('Ligateam'), $this->anmeldung('Gastteam*')];

        $this->assertTrue(TurnierberichtValidator::validTurnierTeam($setzliste, 'Ligateam'));
        // Nichtligateams dürfen ebenfalls Zeitstrafen erhalten (#420)
        $this->assertTrue(TurnierberichtValidator::validTurnierTeam($setzliste, 'Gastteam*'));
        $this->assertTrue(TurnierberichtValidator::validTurnierTeam($setzliste, ' ligateam '));
    }

    public function testValidTurnierTeamLehntFremdeTeamsAb(): void
    {
        $setzliste = [$this->anmeldung('Ligateam')];

        $this->assertFalse(TurnierberichtValidator::validTurnierTeam($setzliste, 'Anderes Team'));
        $this->assertFalse(TurnierberichtValidator::validTurnierTeam($setzliste, ''));
    }
}
