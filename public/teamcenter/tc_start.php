<?php
/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LOGIK////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
use App\Turnier\Service\FristenService;
use App\Turnier\Service\TurnierSnippets;

require_once '../../init.php';
require_once '../../logic/session_team.logic.php'; //auth

$panels = Nav::get_tc_start();

// Anstehende Fristen der eigenen Turniere (#86)
$fristen = FristenService::anstehendeFristen($teamEntity);

Html::info("In euren " . Html::link(Env::BASE_URL . "/teamcenter/tc_teamdaten.php", "Teamdaten")
    . " könnt ihr mögliche Bonus-Freilose für frühzeitig gesetzte Freilose und angemeldete Turniere sehen.", esc: false);
/////////////////////////////////////////////////////////////////////////////
////////////////////////////////////LAYOUT///////////////////////////////////
/////////////////////////////////////////////////////////////////////////////
include '../../templates/header.tmp.php'; ?>

<h1 class='w3-center w3-text-primary'>Hallo <?= e($_SESSION['logins']['team']['name']) ?>!</h1>

<?php if (!empty($fristen)) { ?>
    <div class="w3-panel w3-card w3-leftbar w3-border-primary">
        <h3 class="w3-text-primary"><?= Html::icon('event') ?> Eure nächsten Fristen</h3>
        <ul class="w3-ul">
            <?php foreach (array_slice($fristen, 0, 6) as $frist) { ?>
                <li>
                    <b><?= $frist['frist']->format('d.m.Y, H:i') ?> Uhr</b> –
                    <?= e($frist['text']) ?>:
                    <a href="<?= e($frist['link']) ?>" class="w3-hover-text-secondary">
                        <?= TurnierSnippets::datumOrtBlock($frist['turnier']) ?>
                    </a>
                </li>
            <?php } // end foreach?>
        </ul>
    </div>
<?php } // endif?>
<div class="flex-container">
    <?php foreach ($panels as $panel): ?>
        <a class="no flex-item <?= $panel[2] ?> w3-round-xlarge w3-hover-opacity" href="<?= $panel[0] ?>">
            <?= $panel[1] ?>
        </a>
    <?php endforeach; ?>
</div>

<?php include '../../templates/footer.tmp.php'; ?>