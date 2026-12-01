<?php

use App\Turnier\Bot\LigaBot;
use App\Turnier\Service\FristenService;
use App\Turnier\Repository\TurnierRepository;
use App\Turnierbericht\Repository\TurnierberichtRepository;
use App\Spielplan\Service\SpielplanService;
use App\Team\Service\FreilosService;
use App\Tabelle\Service\TabelleService;
use App\Turnier\Service\TurnierService;
use App\Turnier\Service\TurnierValidator;
use App\Turnierbericht\Service\TurnierberichtService;

$turnier = $spielplan->getTurnier();

// Besteht die Berechtigung das Turnier zu bearbeiten?
// Alle teilnehmenden Teams dürfen Spielergebnisse eintragen, abschicken darf nur der Ausrichter (#301).
$ist_ausrichter = Helper::$ligacenter
    || ($_SESSION['logins']['team']['id'] ?? 0) == $turnier->getAusrichter()->id();
if (!Helper::$ligacenter) { // Ligacenter darf alles.
    if (
        Helper::$teamcenter
        && !$ist_ausrichter
        && !array_key_exists($_SESSION['logins']['team']['id'] ?? 0, $spielplan->getTeamliste())
    ) {
        Html::error("Nur teilnehmende Teams können Spielergebnisse eintragen");
        Helper::reload("/liga/spielplan.php", '?turnier_id=' . $turnier_id);
    }

    // Wird das Turnierergebnis rechtzeitig eingetragen?
    if (FristenService::ergebnisEintragung($turnier) < new DateTimeImmutable()) {
        Html::error("Bitte wende dich an den Ligaausschuss um Ergebnisse nachträglich zu verändern.");
        Helper::reload("/liga/spielplan.php", '?turnier_id=' . $turnier_id);
    }
}

$to_int = static fn($wert) => is_numeric($wert) ? (int) $wert : null;

if (isset($_POST["tore_speichern"])) {
    // Neu eingetragene Tore speichern
    $letztes_spiel_id = null; // Nach dem Neuladen wird zum zuletzt bearbeiteten Spiel gescrollt (#132)
    foreach ($spielplan->getSpiele() as $spiel_id => $spiel) {
        if (
            (string) $spiel->getToreA() === ($_POST["tore_a"][$spiel_id] ?? '')
            && (string) $spiel->getToreB() === ($_POST["tore_b"][$spiel_id] ?? '')
            && (string) $spiel->getPenaltyA() === ($_POST["penalty_a"][$spiel_id] ?? '')
            && (string) $spiel->getPenaltyB() === ($_POST["penalty_b"][$spiel_id] ?? '')
            && (string) $spiel->getHalbzeitA() === ($_POST["halbzeit_a"][$spiel_id] ?? '')
            && (string) $spiel->getHalbzeitB() === ($_POST["halbzeit_b"][$spiel_id] ?? '')
        ) {
            continue;
        }
        SpielplanService::speichereTore(
            $turnier,
            $spiel_id,
            $to_int($_POST["tore_a"][$spiel_id] ?? ''),
            $to_int($_POST["tore_b"][$spiel_id] ?? ''),
            $to_int($_POST["penalty_a"][$spiel_id] ?? ''),
            $to_int($_POST["penalty_b"][$spiel_id] ?? ''),
            $to_int($_POST["halbzeit_a"][$spiel_id] ?? ''),
            $to_int($_POST["halbzeit_b"][$spiel_id] ?? ''),
        );
        // Plausibilität des optionalen Halbzeitstands (#152)
        foreach (['a', 'b'] as $seite) {
            $hz = $to_int($_POST["halbzeit_$seite"][$spiel_id] ?? '');
            $end = $to_int($_POST["tore_$seite"][$spiel_id] ?? '');
            if ($hz !== null && $end !== null && $hz > $end) {
                Html::notice("Spiel $spiel_id: Der Halbzeitstand ist höher als der Endstand. Bitte prüfen.");
                break;
            }
        }
        $letztes_spiel_id = $spiel_id;
        Discord::tickerUpdate([
            'teamname_a' => $spiel->getTeamnameA(),
            'teamname_b' => $spiel->getTeamnameB(),
            'tore_a' => $_POST["tore_a"][$spiel_id] ?? '',
            'tore_b' => $_POST["tore_b"][$spiel_id] ?? '',
            'penalty_a' => $_POST["penalty_a"][$spiel_id] ?? '',
            'penalty_b' => $_POST["penalty_b"][$spiel_id] ?? '',
        ]);
    }

    Html::info("Spielergebnisse wurden gespeichert.");
    Helper::reload(get: "?turnier_id=" . $turnier_id . ($letztes_spiel_id !== null ? "#spiel_" . $letztes_spiel_id : ""));
}

//Turnierergebnisse speichern
if (isset($_POST["turnierergebnis_speichern"])) {

    if (!$ist_ausrichter) {
        Html::error("Nur der Ausrichter kann das Turnierergebnis an den Ligaausschuss übermitteln.");
        Helper::reload(get: "?turnier_id=" . $turnier_id);
    }

    // Sind alle Spiele gespielt und kein Penalty offen?
    if (!$spielplan->istTurnierBeendet()) {
        Html::error("Es sind noch Spiel- oder Penaltyergebnisse offen. Turnierergebnisse wurden nicht übermittelt.");
        $error = true;
    }

    // Testen ob Turnier tabellentechnisch eingetragen werden darf.
    if (!TurnierValidator::isErgebnisEintragbar($turnier)) {
        Html::error("Turnierergebnis kann nicht eingetragen werden. Kontaktiere bitte den Ligaausschuss.");
        $error = true;
    }

    // Testen ob Zweite Runde Penaltys gespielt werden müssen
    if ($spielplan->isOutOfScope()) {
        Html::error("Es muss noch eine zweite Runde Penaltys gespielt werden.");
        $error = true;
    }

    if (!($error ?? false)) {
        TurnierService::setErgebnisse($turnier, $spielplan->toErgebnisTabelle());
        TurnierRepository::get()->speichern($turnier);
        Html::info("Das Turnierergebnis wurde dem Ligaausschuss übermittelt und wird jetzt in den Ligatabellen angezeigt.");
        $spieltag = $turnier->getSpieltag();
        if (TabelleService::isSpieltagBeendet($spieltag)) {
            LigaBot::blockWechsel();
        }
        FreilosService::handleAusgerichtetesTurnierFreilos($turnier);
        FreilosService::handleFreilosRecycling($turnier);
        Helper::reload(get: "?turnier_id=" . $turnier_id);
    }

}

// Hinweis Kaderkontrolle und Turnierreport
$turnier_bericht = TurnierberichtRepository::get()->bericht($turnier_id);
if ($turnier_bericht === null || !TurnierberichtService::isKaderChecked($turnier_bericht)) {
    Html::info("Bitte kontrolliert die Teamkader und setzt im "
            . Html::link('../teamcenter/tc_turnier_report.php?turnier_id='
            . $turnier_id, 'Turnierreport') . " das entsprechende Häkchen.", esc: false);
}

if (!$spielplan->validatePenaltyErgebnisse()) {
    Html::error("Achtung: Es liegen falsch eingetragene Penaltyergebnisse vor.");
}

// Gibt es eine Diskrepanz zwischen Turnierergebnis und in der Datenbank hinterlegtem Turnierergebnis?
$error = false;
$vgl_data = TurnierService::getErgebnisByPlatz($turnier);
if (!empty($vgl_data)) {
    if (
        !$spielplan->istTurnierBeendet()
        || count($vgl_data) != $spielplan->getAnzahlTeams()
    ) {
        $error = true;
    } elseif ($turnier->getArt() != 'final') {
        foreach ($spielplan->getPlatzierungstabelle() as $ergebnis) {
            if (($vgl_data[$ergebnis->platz] ?? null)?->getErgebnis() != $ergebnis->ligapunkte) {
                $error = true;
            }
        }
    }
    if ($error) {
        Html::notice("Turnierergebnis stimmt nicht mit dem in der Datenbank hinterlegtem Ergebnis überein.");
    }
}

if (
    FreilosService::isAusrichterFreilosBerechtigt($turnier)
) {
    if (FreilosService::hasAusrichterFreilosForAusgerichtetesTurnier($turnier)) {
        HTML::info("Für dieses Turnier habt ihr mit Ergebniseintragung ein Freilos erhalten.");
    } else {
        HTML::notice("Für dieses Turnier erhaltet ihr mit Ergebniseintragung ein Freilos.");
    }
}
