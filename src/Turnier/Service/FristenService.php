<?php

namespace App\Turnier\Service;

use App\Team\Entity\Team;
use App\Turnier\Entity\Turnier;
use App\Turnierbericht\Service\TurnierberichtService;
use DateTimeImmutable;
use Env;

/**
 * Bündelt die Fristen rund um ein Turnier als DateTimeImmutable (#86, Schritt zu #374).
 */
class FristenService
{
    /**
     * Beginn des Spieltags eines Turniers: der Mittwoch vor dem Wochenende (#374).
     * Turniere am Montag/Dienstag gehören zum Spieltag des vorherigen Wochenendes.
     *
     * Δ = (Wochentag − Mittwoch + 7) mod 7 Tage zurück.
     */
    public static function spieltagBeginn(Turnier $turnier): DateTimeImmutable
    {
        $datum = DateTimeImmutable::createFromMutable($turnier->getDatum())->setTime(0, 0);
        $delta = ((int) $datum->format('N') - 3 + 7) % 7;
        return $datum->modify("-$delta days");
    }

    /**
     * Ab diesem Zeitpunkt erstellt der Cronjob den Spielplan: der Dienstag acht Tage vor Spieltagsbeginn.
     * Entspricht der früheren Regel "höchstens noch ein Dienstag bis zum Turnier".
     */
    public static function spielplanErstellung(Turnier $turnier): DateTimeImmutable
    {
        return self::spieltagBeginn($turnier)->modify('-8 days');
    }

    /**
     * Losung / Übergang von der Warte- in die Setzphase.
     */
    public static function losung(Turnier $turnier): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . TurnierService::warteToSetzUnix($turnier)))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /**
     * Letzter Zeitpunkt, um sich ohne Strafe abzumelden.
     */
    public static function abmeldung(Turnier $turnier): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . (TurnierService::getAbmeldeFristUnix($turnier) - 1)))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /**
     * Frist für die Ergebniseintragung durch den Ausrichter: der Montag nach dem Turnier, 18:00 Uhr.
     */
    public static function ergebnisEintragung(Turnier $turnier): DateTimeImmutable
    {
        $datum = DateTimeImmutable::createFromMutable($turnier->getDatum())->setTime(0, 0);
        $tageBisMontag = 8 - (int) $datum->format('N');
        return $datum->modify("+$tageBisMontag days")->setTime(18, 0);
    }

    /**
     * Frist für den Turnierreport.
     */
    public static function turnierreport(Turnier $turnier): DateTimeImmutable
    {
        return TurnierberichtService::getBearbeitungFrist($turnier);
    }

    /**
     * Anstehende Fristen eines Teams für seine Anmeldungen und ausgerichteten Turniere, nach Datum sortiert.
     *
     * @return array<int, array{frist: DateTimeImmutable, text: string, turnier: Turnier, link: string}>
     */
    public static function anstehendeFristen(Team $team, ?DateTimeImmutable $jetzt = null, string $zeitraum = '+8 weeks'): array
    {
        $jetzt ??= new DateTimeImmutable();
        $bis = $jetzt->modify($zeitraum);
        $fristen = [];

        $add = static function (DateTimeImmutable $frist, string $text, Turnier $turnier, string $link) use (&$fristen, $jetzt, $bis) {
            if ($frist >= $jetzt && $frist <= $bis) {
                $fristen[] = ['frist' => $frist, 'text' => $text, 'turnier' => $turnier, 'link' => $link];
            }
        };

        $details = static fn(Turnier $t) => Env::BASE_URL . '/liga/turnier_details.php?turnier_id=' . $t->id();

        foreach ($team->getTurniereListe() as $anmeldung) {
            $turnier = $anmeldung->getTurnier();
            if ($turnier->isCanceled() || $turnier->getAusrichter()->id() === $team->id()) {
                continue;
            }
            if ($turnier->isWartePhase()) {
                $add(self::losung($turnier), 'Losung der Setzliste', $turnier, $details($turnier));
            }
            if ($turnier->isWartePhase() || $turnier->isSetzPhase()) {
                $add(self::abmeldung($turnier), 'Abmeldung ohne Strafe möglich bis', $turnier, $details($turnier));
            }
        }

        foreach ($team->getAusgerichteteTurniere() as $turnier) {
            if ($turnier->isCanceled() || $turnier->isErgebnisPhase()) {
                continue;
            }
            if ($turnier->isWartePhase()) {
                $add(self::losung($turnier), 'Losung der Setzliste (eigenes Turnier)', $turnier, $details($turnier));
            }
            $add(
                self::ergebnisEintragung($turnier),
                'Turnierergebnis an den Ligaausschuss übermitteln',
                $turnier,
                Env::BASE_URL . '/teamcenter/tc_spielplan.php?turnier_id=' . $turnier->id(),
            );
            $add(
                self::turnierreport($turnier),
                'Turnierreport ausfüllen',
                $turnier,
                Env::BASE_URL . '/teamcenter/tc_turnier_report.php?turnier_id=' . $turnier->id(),
            );
        }

        usort($fristen, static fn($a, $b) => $a['frist'] <=> $b['frist']);
        return $fristen;
    }
}
