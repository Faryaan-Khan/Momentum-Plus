<?php
// The fire and the medal, for the dashboard and the profile: the details, and the small picture that opens them in a pop-up

// Give $best to show the highest streak ever instead of the running one
function fire_details($streak, $today, $best = null) {
    $days = $best ?? $streak;
    [$level, $name, $next, $left, $bar] = fire($days);
    $note = $next ? "$left more " . ($left === 1 ? 'day' : 'days') . " for $next" : 'This is the highest fire';
    if ($best) {
        [$left, $bar] = record($streak, $best);
        $note = $left ? "$left more " . ($left === 1 ? 'day' : 'days') . ' to beat it' : "You're on it right now";
    }
    $long = long_time($days, $today);
    ?>
                        <img class="fire" src="fire-<?= $level ?>.svg" alt="">
                        <h3><?= $name ?? 'No fire yet' ?></h3>
                        <p><?= $days ? "<b>$days</b> " . ($days === 1 ? 'day' : 'days') . ($best ? ', your highest ever' : ' in a row') : 'Do a habit today to light it' ?></p>
                        <?= $long ? "<p>That's $long</p>" : '' ?>
                        <div class="bar <?= $level ? "fire$level" : 'none' ?>" style="--value:<?= $bar ?>"></div>
                        <small><?= $note ?></small>
<?php }

function fire_card($label, $streak, $today, $best = null) {
    [$level, $name] = fire($best ?? $streak);
    $id = $best === null ? 'streak' : 'best';
    ?>
                <div class="achievement <?= $level ? "fire$level" : 'none' ?>">
                    <button type="button" aria-expanded="false" aria-describedby="<?= $id ?>"><img class="fire" src="fire-<?= $level ?>.svg" alt="<?= $name ?? 'No fire yet' ?>"><?= $label ?></button>
                    <div class="popup award" id="<?= $id ?>" role="tooltip">
                        <?php fire_details($streak, $today, $best) ?>
                    </div>
                </div>
<?php }

function medal_details(array $habits) {
    $badges = count_badges($habits);
    [$medal, $next, $left, $bar] = medal($habits);
    $metal = strtolower($medal ?? 'none');
    ?>
                        <img class="medal" src="medal-<?= $metal ?>.svg" alt="">
                        <h3><?= $medal ?? 'No medal yet' ?></h3>
                        <?= $medal ? '<p>' . (!$next && $bar === 1 ? 'Maxed at ' . GOLD_MAX : 'Earned with ' . MEDAL_NEEDS) . ' ' . MEDALS[$medal] . 's</p>' : '' ?>
                        <p><b><?= $badges ?></b> active <?= $badges === 1 ? 'badge' : 'badges' ?></p>
                        <div class="bar <?= $metal ?>" style="--value:<?= $bar ?>"></div>
                        <small><?= $next ? $left : 'This is the highest medal' ?></small>
<?php }

// The medal as a coin that can spin
// ?coin and ?hang load the picture twice, because one shared picture would restart its sparkles on every frame
function coin($medal) {
    $file = 'medal-' . strtolower($medal ?? 'none') . '.svg';
    $alt = $medal ?? 'No medal yet';
    return "<span class=\"coin\"><img src=\"$file?hang#hang\" alt=\"\"><span><img src=\"$file?coin#coin\" alt=\"$alt\">" . str_repeat('<i></i>', 7) . "<img src=\"$file?coin#coin\" alt=\"\"></span></span>";
}

function medal_card(array $habits) {
    $medal = medal($habits)[0];
    ?>
                <div class="achievement <?= strtolower($medal ?? 'none') ?>">
                    <button type="button" aria-expanded="false" aria-describedby="achievement"><?= coin($medal) ?>Achievement</button>
                    <div class="popup award" id="achievement" role="tooltip">
                        <?php medal_details($habits) ?>
                    </div>
                </div>
<?php }

// The two boxes on top of the dashboard. A click opens their road
function road_box($link, $class, $frame, $picture, $name, $count, $text, $bar) { ?>
        <a class="card award achievement <?= $class ?>" id="box-<?= basename($link, '.php') ?>" href="<?= $link ?>"><?= $frame ?><?= $picture ?><h3><?= $name ?></h3><p><strong data-count><?= $count ?></strong> <?= $text ?></p><div class="bar <?= $class ?>" style="--value:<?= $bar ?>"></div></a>
<?php }

function fire_box($streak) {
    [$level, $name, , , $bar] = fire($streak);
    road_box('fires.php', $level ? "fire$level" : 'none', "<canvas class=\"frame flames\" data-level=\"$level\" aria-hidden=\"true\"></canvas>", "<img class=\"fire\" src=\"fire-$level.svg\" alt=\"\">", $name ?? 'No fire yet', $streak, 'day streak', $bar);
}

function medal_box(array $habits) {
    [$medal, , , $bar] = medal($habits);
    $badges = count_badges($habits);
    road_box('medals.php', strtolower($medal ?? 'none'), file_get_contents('frame-' . strtolower($medal ?? 'bronze') . '.svg'), coin($medal), $medal ?? 'No medal yet', $badges, 'active ' . ($badges === 1 ? 'badge' : 'badges'), $bar);
}
