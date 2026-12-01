<?php

namespace App\Turnier\Service;

use Config;
use db;

/**
 * News-Feed für das Teamcenter auf Grundlage des Turnierlogs (#175).
 */
class TurnierFeedService
{
    /** Kategorie => Beschriftung für den Filter */
    public const KATEGORIEN = [
        'neu' => 'Neue Turniere',
        'anmeldung' => 'Anmeldungen',
        'abmeldung' => 'Abmeldungen',
        'block' => 'Block geändert / geöffnet',
        'losung' => 'Losungen',
        'abgesagt' => 'Abgesagte Turniere',
        'geloescht' => 'Gelöschte Turniere',
    ];

    /** Kategorie => Material-Icon */
    public const ICONS = [
        'neu' => 'add_circle',
        'anmeldung' => 'how_to_reg',
        'abmeldung' => 'person_remove',
        'block' => 'lock_open',
        'losung' => 'casino',
        'abgesagt' => 'block',
        'geloescht' => 'delete',
    ];

    /**
     * Alle Feed-Kategorien eines Logeintrags in absteigender Priorität (ein Eintrag kann z. B. Losung und
     * Blockwechsel enthalten).
     *
     * @return string[]
     */
    public static function kategorien(string $logText): array
    {
        $kategorien = [];
        if (str_contains($logText, 'Turnier wurde abgesagt')) {
            $kategorien[] = 'abgesagt';
        }
        if (preg_match('/Ausrichter: +-> /u', $logText)) {
            return array_merge($kategorien, ['neu']); // Anlage enthält auch Block/Phase, das ist kein Wechsel
        }
        if (str_contains($logText, 'Turnierplätze werden verlost')) {
            $kategorien[] = 'losung';
        }
        if (preg_match('/^Block: .+ -> .+$/mu', $logText)) {
            $kategorien[] = 'block';
        }
        if (str_starts_with($logText, 'Abmeldung:')) {
            $kategorien[] = 'abmeldung';
        }
        if (
            str_starts_with($logText, 'Auf Setzliste:')
            || str_starts_with($logText, 'Von Warteliste auf Setzliste:')
            || preg_match('/^Warteliste: \d+\./u', $logText)
        ) {
            $kategorien[] = 'anmeldung';
        }
        return $kategorien;
    }

    /**
     * Wichtigste Feed-Kategorie eines Logeintrags, null = nicht im Feed.
     */
    public static function kategorisiere(string $logText): ?string
    {
        return self::kategorien($logText)[0] ?? null;
    }

    /**
     * Lesbarer Text eines Feed-Eintrags.
     */
    public static function beschreibe(string $kategorie, string $logText): string
    {
        $text = match ($kategorie) {
            'neu' => 'Neues Turnier eingetragen',
            'losung' => 'Die Turnierplätze wurden verlost',
            'block' => 'Turnierblock geändert: ' . (preg_match('/^Block: (.+ -> .+)$/mu', $logText, $m) ? $m[1] : ''),
            'abgesagt' => 'Turnier abgesagt',
            default => strtok($logText, "\n"),
        };
        return trim($text);
    }

    /**
     * @param string[] $kategorien
     * @return array<int, array{zeit: string, kategorie: string, text: string, turnier_id: ?int, turnier: string}>
     */
    public static function feed(array $kategorien, int $tage = 30, int $limit = 100, int $saison = Config::SAISON): array
    {
        $eintraege = [];

        $sql = "
            SELECT turniere_log.turnier_id, turniere_log.zeit, turniere_log.log_text,
                   turniere_liga.datum, turniere_liga.tblock, turniere_details.ort
            FROM turniere_log
            INNER JOIN turniere_liga ON turniere_liga.turnier_id = turniere_log.turnier_id
            LEFT JOIN turniere_details ON turniere_details.turnier_id = turniere_log.turnier_id
            WHERE turniere_liga.saison = ?
            AND turniere_log.zeit >= (NOW() - INTERVAL ? DAY)
            ORDER BY turniere_log.zeit DESC
            LIMIT 2000
        ";
        foreach (db::$db->query($sql, $saison, $tage)->fetch() as $zeile) {
            $passend = array_values(array_intersect(self::kategorien($zeile['log_text']), $kategorien));
            if (empty($passend)) {
                continue;
            }
            $kategorie = $passend[0];
            $eintraege[] = [
                'zeit' => $zeile['zeit'],
                'kategorie' => $kategorie,
                'text' => self::beschreibe($kategorie, $zeile['log_text']),
                'turnier_id' => (int) $zeile['turnier_id'],
                'turnier' => date('d.m.Y', strtotime($zeile['datum'])) . ' ' . $zeile['ort']
                    . ($zeile['tblock'] ? ' (' . $zeile['tblock'] . ')' : ''),
            ];
        }

        if (in_array('geloescht', $kategorien, true)) {
            $sql = "
                SELECT datum, ort, grund
                FROM turniere_geloescht
                WHERE saison = ? AND datum >= (CURDATE() - INTERVAL ? DAY)
            ";
            foreach (db::$db->query($sql, $saison, $tage)->fetch() as $zeile) {
                $eintraege[] = [
                    'zeit' => $zeile['datum'],
                    'kategorie' => 'geloescht',
                    'text' => 'Turnier gelöscht' . ($zeile['grund'] ? ': ' . $zeile['grund'] : ''),
                    'turnier_id' => null,
                    'turnier' => (string) $zeile['ort'],
                ];
            }
        }

        usort($eintraege, static fn($a, $b) => strcmp((string) $b['zeit'], (string) $a['zeit']));
        return array_slice($eintraege, 0, $limit);
    }
}
