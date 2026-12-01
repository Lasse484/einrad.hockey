<?php
/**
 * Einblendbares Panel mit allen wichtigen Links zu einem Turnier (#154).
 * Wird auf den Turnier-Bearbeiten-Seiten im Ligacenter und (für den Ausrichter) im Teamcenter eingebunden.
 *
 * Erwartet $turnier (App\Turnier\Entity\Turnier) oder $spielplan (App\Spielplan\Model\Spielplan).
 */

use App\Turnier\Service\TurnierLinks;
use App\Turnier\Service\TurnierSnippets;

$panel_turnier = $turnier ?? $turnierEntity ?? (isset($spielplan) ? $spielplan->getTurnier() : null);
if (!$panel_turnier instanceof \App\Turnier\Entity\Turnier) {
    $panel_turnier = null;
}
$panel_links = [];
if ($panel_turnier !== null) {
    if (Helper::$ligacenter) {
        $panel_links = TurnierLinks::getLinksFuerLa($panel_turnier);
    } elseif (($_SESSION['logins']['team']['id'] ?? 0) === $panel_turnier->getAusrichter()->id()) {
        $panel_links = TurnierLinks::getLinksFuerAusrichter($panel_turnier);
    }
}
?>
<?php if (!empty($panel_links)) { ?>
    <details class="w3-panel w3-card w3-leftbar w3-border-primary w3-padding pdf-hide">
        <summary style="cursor: pointer" class="w3-text-primary">
            <?= Html::icon('link') ?>
            <b>Links zum Turnier:</b> <?= TurnierSnippets::datumOrtBlock($panel_turnier) ?>
        </summary>
        <div class="w3-row w3-margin-top">
            <?php foreach ($panel_links as $link) { ?>
                <div class="w3-col l4 m6 s12 w3-padding-small"><?= $link ?></div>
            <?php } // end foreach?>
        </div>
    </details>
<?php } // endif?>
