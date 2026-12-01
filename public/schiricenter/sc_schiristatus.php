<?php
/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LOGIK////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
use App\Spieler\Repository\SpielerRepository;
use App\Team\Repository\TeamRepository;
use App\Team\Service\FreilosService;

require_once '../../init.php';
require_once '../../logic/session_sa.logic.php'; //Auth (Schiri- und Ligaausschuss)

// Spielerauswahl (Liste aller Spieler mit Team)
require_once '../../logic/la_spieler_waehlen.logic.php';

// Der Schiriausschuss darf nur den Schiristatus ändern; Name, Jahrgang und Team sind nur sichtbar (#407)
if (isset($_POST['schiristatus_aendern'], $spieler)) {
    $schiri = ($_POST['schiri'] ?? '') === "" ? null : (int) $_POST['schiri'];
    $erlaubt = [null, Config::SAISON, Config::SAISON + 1, Config::SAISON + 2];
    if (!in_array($schiri, $erlaubt, true)) {
        Html::error("Ungültige Saison für den Schiristatus.");
        Helper::reload(get: "?spieler_id=" . $spieler->getSpielerId());
    }
    $junior = isset($_POST['junior']) ? 'Ja' : null;

    $spieler->setSchiri($schiri)->setJunior($junior);
    SpielerRepository::get()->speichern($spieler);
    Html::info("Schiristatus von " . $spieler->getName() . " wurde gespeichert.");

    $team = $spieler->getTeam();
    if ($team !== null && FreilosService::handleSchiriFreilos($team)) {
        TeamRepository::get()->speichern($team);
        Html::info("Das Team " . $team->getName() . " hat ein Schirifreilos erhalten.");
    }
    Helper::reload(get: "?spieler_id=" . $spieler->getSpielerId());
}

/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LAYOUT///////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
Html::$titel = "Schiristatus | Schiricenter";
include '../../templates/header.tmp.php'; ?>

<h1 class="w3-text-primary">Schiristatus eintragen</h1>
<?php include '../../templates/la_spieler_waehlen.tmp.php'; ?>

<?php if (isset($spieler)) { ?>
    <form class="w3-card-4 w3-panel" method="post">
        <h3 class="w3-text-primary"><?= e($spieler->getName()) ?></h3>
        <table class="w3-table">
            <tr><td class="w3-text-grey">Vorname</td><td><?= e($spieler->getVorname()) ?></td></tr>
            <tr><td class="w3-text-grey">Nachname</td><td><?= e($spieler->getNachname()) ?></td></tr>
            <tr><td class="w3-text-grey">Jahrgang</td><td><?= e($spieler->getJahrgang()) ?></td></tr>
            <tr><td class="w3-text-grey">Team</td><td><?= e($spieler->getTeam()?->getName() ?? 'kein Team') ?></td></tr>
        </table>
        <p class="w3-small w3-text-grey">
            Fehlerhafte Spielerdaten bitte an den Ligaausschuss melden; sie können hier nicht geändert werden.
        </p>
        <p>
            <label class="w3-text-primary" for="schiri">Schiri gültig bis</label>
            <select class="w3-input w3-border w3-border-primary" id="schiri" name="schiri" style="max-width: 400px">
                <?php foreach ([Config::SAISON + 2, Config::SAISON + 1, Config::SAISON] as $saison) { ?>
                    <option value="<?= $saison ?>" <?= $spieler->getSchiri() === $saison ? 'selected' : '' ?>>
                        Saison <?= Html::get_saison_string($saison) ?>
                    </option>
                <?php } // end foreach?>
                <option value="" <?= $spieler->getSchiri() === null ? 'selected' : '' ?>>kein Schiri</option>
            </select>
        </p>
        <p>
            <input type="checkbox" class="w3-check" id="junior" name="junior" <?= $spieler->getJunior() === 'Ja' ? 'checked' : '' ?>>
            <label for="junior"><i>Junior-Schiedsrichter</i></label>
        </p>
        <p>
            <button type="submit" name="schiristatus_aendern" class="w3-button w3-tertiary">
                <?= Html::icon('save') ?> Schiristatus speichern
            </button>
        </p>
    </form>
<?php } // endif?>

<?php include '../../templates/footer.tmp.php'; ?>
