<?php

namespace App\Turnierbericht\Service;

use App\Spieler\Entity\Spieler;
use App\Tabelle\Service\TabelleService;
use App\Team\Entity\Team;
use App\Turnier\Entity\Turnier;
use Config;

/**
 * Prüfungen für Spielerausleihen nach Ligamodus 2.2.5 (#422).
 */
class SpielerausleiheService
{
    /** Mindestabstand in der Rangtabelle zwischen aufnehmendem und abgebendem Team (Ligamodus 2.2.5 Nr. 1) */
    public const MIN_RANG_ABSTAND = 5;

    /**
     * Darf das aufnehmende Team vom abgebenden Team ausleihen (Rang-/Blockregeln, Ligamodus 2.2.5 Nr. 1–3)?
     * Rang und Block beziehen sich auf den Spieltag des Turniers.
     */
    public static function istRangErlaubt(?int $rangAuf, ?string $blockAuf, ?int $rangAb, ?string $blockAb): bool
    {
        // 3. Trainerregel: Teams im F-Block dürfen von allen Ligateams ausleihen
        if ($blockAuf === 'F') {
            return true;
        }

        // 2. Teams im EF-Block dürfen aus dem gleichen oder einem tieferen Block ausleihen
        if ($blockAuf === 'EF' && in_array($blockAb, ['EF', 'F'], true)) {
            return true;
        }

        // 1. Das abgebende Team muss mindestens fünf Plätze hinter dem aufnehmenden Team stehen
        if ($rangAuf === null || $rangAb === null) {
            return false;
        }
        return $rangAb - $rangAuf >= self::MIN_RANG_ABSTAND;
    }

    /**
     * Steht der Spieler (als "Vorname N." oder vollständiger Name) im aktuellen Kader des Teams?
     */
    public static function istImKader(Team $team, string $spielerName): bool
    {
        $gesucht = mb_strtolower(trim($spielerName));
        /** @var Spieler $spieler */
        foreach ($team->getKaderAktuell() as $spieler) {
            if (
                mb_strtolower($spieler->getName(fullName: false)) === $gesucht
                || mb_strtolower($spieler->getName()) === $gesucht
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Gibt alle Gründe zurück, aus denen die Ausleihe nicht erlaubt ist. Leer = erlaubt.
     *
     * @return string[]
     */
    public static function pruefe(Turnier $turnier, Team $teamAuf, Team $teamAb, string $spielerName): array
    {
        $fehler = [];

        if ($turnier->isFinalTurnier()) {
            return ["Auf Finalturnieren ist eine Spielerausleihe nicht erlaubt."];
        }

        if ($teamAuf->id() === $teamAb->id()) {
            $fehler[] = "Aufnehmendes und abgebendes Team dürfen nicht identisch sein.";
        }

        if (!$teamAb->isLigaTeam()) {
            $fehler[] = "Spieler können nur von Ligateams ausgeliehen werden.";
        } elseif (!self::istImKader($teamAb, $spielerName)) {
            $fehler[] = "Der Spieler steht nicht im aktuellen Kader von " . $teamAb->getName() . ".";
        }

        // Nichtligateams dürfen jeden Spieler ausleihen
        if ($teamAuf->isLigaTeam()) {
            $spieltag = ($turnier->getSpieltag() ?? TabelleService::getAktuellenSpieltag()) - 1;
            $rangAuf = TabelleService::getTeamRang($teamAuf->id(), $spieltag);
            $rangAb = TabelleService::getTeamRang($teamAb->id(), $spieltag);
            if (!self::istRangErlaubt(
                $rangAuf,
                TabelleService::rangToBlock($rangAuf),
                $rangAb,
                TabelleService::rangToBlock($rangAb),
            )) {
                $fehler[] = "Das abgebende Team (Platz " . ($rangAb ?? '?') . ") muss mindestens "
                    . self::MIN_RANG_ABSTAND . " Plätze hinter dem aufnehmenden Team (Platz " . ($rangAuf ?? '?')
                    . ") in der Rangtabelle stehen (Ausnahmen: EF- und F-Block).";
            }

            // 5. In jedem aufnehmenden Team darf nur ein Ausleihspieler je Turnier spielen
            foreach ($turnier->getLeihen() as $leihe) {
                if (mb_strtolower($leihe->getTeamAuf()) === mb_strtolower((string) $teamAuf->getName())) {
                    $fehler[] = $teamAuf->getName() . " hat für dieses Turnier bereits einen Ausleihspieler.";
                    break;
                }
            }
        }

        return $fehler;
    }

    /**
     * Optionen für die Spielerauswahl: "Vorname N. | Teamname" aller Spieler aktiver Ligateams.
     *
     * @param Team[] $ligateams
     * @return string[]
     */
    public static function spielerOptionen(iterable $ligateams): array
    {
        $optionen = [];
        foreach ($ligateams as $team) {
            foreach ($team->getKaderAktuell() as $spieler) {
                $optionen[] = $spieler->getName(fullName: false) . ' | ' . $team->getName();
            }
        }
        sort($optionen, \SORT_NATURAL | \SORT_FLAG_CASE);
        return $optionen;
    }

    /**
     * Zerlegt eine Auswahl "Vorname N. | Teamname" in [Spielername, Teamname|null].
     *
     * @return array{0: string, 1: ?string}
     */
    public static function parseSpielerOption(string $eingabe): array
    {
        $teile = explode(' | ', $eingabe, 2);
        return [trim($teile[0]), isset($teile[1]) ? trim($teile[1]) : null];
    }
}
