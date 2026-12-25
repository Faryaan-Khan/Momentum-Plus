<?php
// The fire and the medal with their pop-ups, for the dashboard and the profile
// Give $best to show the highest streak ever instead of the running one
function fire_card($label, $streak, $today, $best = null) {
    $days = $best ?? $streak;
    [$level, $name, $next, $left, $bar] = fire($days);
    $name ??= 'No fire yet';
    $color = $level ? "fire$level" : 'none';
    $note = $next ? "$left more " . ($left === 1 ? 'day' : 'days') . " for $next" : 'This is the highest fire';
    if ($best) {
        [$left, $bar] = record($streak, $best);
        $note = $left ? "$left more " . ($left === 1 ? 'day' : 'days') . ' to beat it' : "You're on it right now";
    }
    $long = long_time($days, $today);
    $id = $best === null ? 'streak' : 'best';
    ?>
                <div class="achievement <?= $color ?>">
                    <button type="button" aria-expanded="false" aria-describedby="<?= $id ?>"><img class="fire" src="fire-<?= $level ?>.svg" alt="<?= $name ?>"><?= $label ?></button>
                    <div class="popup" id="<?= $id ?>" role="tooltip">
                        <img class="fire" src="fire-<?= $level ?>.svg" alt="">
                        <h3><?= $name ?></h3>
                        <p><?= $days ? "<b>$days</b> " . ($days === 1 ? 'day' : 'days') . ($best ? ', your highest ever' : ' in a row') : 'Do a habit today to light it' ?></p>
                        <?= $long ? "<p>That's $long</p>" : '' ?>
                        <div class="bar <?= $color ?>" style="--value:<?= $bar ?>"></div>
                        <small><?= $note ?></small>
                    </div>
                </div>
<?php }

function medal_card(array $habits) {
    $badges = count_badges($habits);
    [$medal, $next, $left, $bar] = medal($habits);
    $metal = strtolower($medal ?? 'none');
    // ?coin and ?hang load the picture twice, because one shared picture would restart its sparkles on every frame
    ?>
                <div class="achievement <?= $metal ?>">
                    <button type="button" aria-expanded="false" aria-describedby="achievement"><span class="coin"><img src="medal-<?= $metal ?>.svg?hang#hang" alt=""><span><img src="medal-<?= $metal ?>.svg?coin#coin" alt="<?= $medal ?? 'No medal yet' ?>"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><img src="medal-<?= $metal ?>.svg?coin#coin" alt=""></span></span>Achievement</button>
                    <div class="popup" id="achievement" role="tooltip">
                        <img class="medal" src="medal-<?= $metal ?>.svg" alt="">
                        <h3><?= $medal ?? 'No medal yet' ?></h3>
                        <?= $medal ? '<p>' . (!$next && $bar === 1 ? 'Maxed at ' . GOLD_MAX : 'Earned with ' . MEDAL_NEEDS) . ' ' . MEDALS[$medal] . 's</p>' : '' ?>
                        <p><b><?= $badges ?></b> active <?= $badges === 1 ? 'badge' : 'badges' ?></p>
                        <div class="bar <?= $metal ?>" style="--value:<?= $bar ?>"></div>
                        <small><?= $next ? $left : 'This is the highest medal' ?></small>
                    </div>
                </div>
<?php }
