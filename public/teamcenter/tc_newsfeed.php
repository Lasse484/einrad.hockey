<?php
/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LOGIK////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
use App\Turnier\Service\TurnierFeedService;

require_once '../../init.php';
require_once '../../logic/session_team.logic.php'; //Auth

// Filter: aus dem Formular übernehmen und für die Sitzung merken, Standard = alle Kategorien (#175)
if (isset($_GET['filter'])) {
    $_SESSION['tc_newsfeed_filter'] = array_values(array_intersect(
        array_keys(TurnierFeedService::KATEGORIEN),
        (array) ($_GET['kategorie'] ?? []),
    ));
}
$filter = $_SESSION['tc_newsfeed_filter'] ?? array_keys(TurnierFeedService::KATEGORIEN);
$tage = 30;
$feed = TurnierFeedService::feed($filter, $tage);

/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LAYOUT///////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
Html::$titel = "News-Feed | Teamcenter";
include '../../templates/header.tmp.php'; ?>

<h1 class="w3-text-primary"><?= Html::icon('dynamic_feed', tag: 'h1') ?> News-Feed</h1>
<p class="w3-text-grey">Was in den letzten <?= $tage ?> Tagen bei den Turnieren der Saison passiert ist.</p>

<form method="get" class="w3-panel w3-card w3-padding">
    <input type="hidden" name="filter" value="1">
    <div class="w3-row">
        <?php foreach (TurnierFeedService::KATEGORIEN as $kategorie => $beschriftung) { ?>
            <div class="w3-col s12 m6 l4">
                <input type="checkbox" class="w3-check" name="kategorie[]" value="<?= $kategorie ?>"
                       id="kat_<?= $kategorie ?>" <?= in_array($kategorie, $filter, true) ? 'checked' : '' ?>>
                <label for="kat_<?= $kategorie ?>" style="cursor: pointer">
                    <?= Html::icon(TurnierFeedService::ICONS[$kategorie]) ?> <?= $beschriftung ?>
                </label>
            </div>
        <?php } // end foreach?>
    </div>
    <p><button type="submit" class="w3-button w3-tertiary"><?= Html::icon('filter_list') ?> Filtern</button></p>
</form>

<?php if (empty($feed)) { ?>
    <p class="w3-text-grey"><i>Keine Einträge für die gewählten Filter.</i></p>
<?php } else { ?>
    <ul class="w3-ul w3-card">
        <?php foreach ($feed as $eintrag) { ?>
            <li>
                <span class="w3-text-primary"><?= Html::icon(TurnierFeedService::ICONS[$eintrag['kategorie']]) ?></span>
                <span class="w3-small w3-text-grey"><?= date('d.m.Y H:i', strtotime((string) $eintrag['zeit'])) ?></span>
                <br>
                <?= e($eintrag['text']) ?> –
                <?php if ($eintrag['turnier_id'] !== null) { ?>
                    <?= Html::link('../liga/turnier_details.php?turnier_id=' . $eintrag['turnier_id'], $eintrag['turnier']) ?>
                <?php } else { ?>
                    <?= e($eintrag['turnier']) ?>
                <?php } // endif?>
            </li>
        <?php } // end foreach?>
    </ul>
<?php } // endif?>

<?php include '../../templates/footer.tmp.php'; ?>
