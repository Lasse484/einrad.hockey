<?php

namespace App\Turnierbericht\Service;

use App\Team\Repository\TeamRepository;

class TurnierberichtValidator
{
    public static function validTeam(string $teamname): bool
    {
        $team = TeamRepository::get()->findByName($teamname);
        return (bool) $team?->isLigaTeam();
    }

    /**
     * Ist das Team (per Name, wie im Formular angezeigt) auf der Setzliste des Turniers?
     * Nichtligateams sind ausdrücklich erlaubt, da sie auch Zeitstrafen erhalten können (#420).
     *
     * @param iterable<\App\Turnier\Entity\Turnieranmeldung> $setzliste
     */
    public static function validTurnierTeam(iterable $setzliste, string $teamname): bool
    {
        $teamname = trim($teamname);
        foreach ($setzliste as $anmeldung) {
            if (mb_strtolower(trim((string) $anmeldung->getTeam()->getName())) === mb_strtolower($teamname)) {
                return true;
            }
        }
        return false;
    }

    public static function validKaderCheck(string $check): bool
    {
        return in_array($check, ['Ja', 'Nein']);
    }
}
