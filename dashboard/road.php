<?php
// The winding road of fires.php and medals.php. Stop 0 is at the bottom, and $place says how far the user is
// These three must match art-scripts/roads.py, which draws the scenery, and the CSS
const STEP = 84;
const BOTTOM = 130;
const TOP = 330;
$height = BOTTOM + TOP + (count($stops) - 1) * STEP;
$line = [];
for ($i = -1.6; $i <= count($stops) - 1; $i += .1) {
    $line[] = round(160 + 95 * sin($i * .9), 1) . ' ' . round($height - BOTTOM - $i * STEP, 1);
}
$line = 'M' . implode('L', $line);
// The picture walks up from the last fire or medal
$from = -1;
$last = null;
foreach ($stops as $i => $stop) {
    if ($stop['name'] && $i <= $place) {
        $last = $i;
        if ($i < $place || $i + 1 === count($stops)) $from = $i;
    }
}
if ($from == $place) $from = $place - 2;
// The picture floats above a fire or medal, above a number, or right on the road between two stops
$lift = $place != floor($place) || $place < 0 ? 4 : ($stops[(int) $place]['name'] ? 54 : 18);
include 'top.php';
?>
        <section class="card road <?= $road ?>" style="--height:<?= $height ?>px;--from:<?= $from ?>;--to:<?= round($place, 3) ?>">
            <div class="map">
                <div class="fog" style="--i:<?= min(count($stops) + 2, $place + 2) ?>"></div>
                <div class="embers" aria-hidden="true"><?= str_repeat('<i></i>', 16) ?></div>
                <svg width="320" height="<?= $height ?>" aria-hidden="true">
                    <linearGradient id="colours" gradientUnits="userSpaceOnUse" x2="0" y1="<?= $height ?>" y2="0">
                        <?php foreach ($stops as $i => $stop): ?><stop class="achievement <?= $stop['class'] ?>" offset="<?= round((BOTTOM + $i * STEP) / $height, 4) ?>"/><?php endforeach ?>

                    </linearGradient>
                    <path stroke="url(#colours)" d="<?= $line ?>"/>
                </svg>
                <svg class="walked" width="320" height="<?= $height ?>" aria-hidden="true"><path stroke="url(#colours)" d="<?= $line ?>"/></svg>
                <?php foreach ($stops as $i => $stop): ?>
                <div class="achievement stop <?= $stop['class'] . ($stop['name'] ? ' main' : '') . ($i <= $place ? ' done' : '') . ($i === $last ? ' last' : '') . ($i < 3 ? ' low' : '') ?>" style="--i:<?= $i ?>">
                    <button type="button" aria-expanded="false" aria-describedby="stop<?= $i ?>"><?= $stop['picture'] ?><span><?= $stop['name'] ?? $stop['label'] ?></span></button>
                    <div class="popup award" id="stop<?= $i ?>" role="tooltip"><?= $stop['name'] ? "<h3>{$stop['name']}</h3>" : '' ?><p><?= $stop['text'] ?></p><small><?= $stop['note'] ?></small></div>
                </div>
                <?php endforeach ?>
                <div class="walker" style="--lift:<?= $lift ?>px"><?= avatar($user) ?></div>
                <i id="here" style="--i:<?= $place ?>"></i>
            </div>
        </section>
<?php include 'bottom.php' ?>
