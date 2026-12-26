<?php
include 'start.php';
include 'awards.php';
$title = 'Dashboard';
$day = $_GET['day'] ?? $today;
if (!valid_day($day, $today)) {
    $day = $today;
}
$habits = load_habits($userID, $today);
$log = load_days($userID, min($day, add_days($today, -29)));
$activities = load_activities($userID, add_days($today, -29));
$minutes = minutes_per_day($activities);
$entry = $log[$day] ?? [];

$streak = $habits ? max(array_column($habits, 'streak')) : 0;
$best = $habits ? max(array_column($habits, 'best')) : 0;
$badges = count_badges($habits);
$logged = array_sum(array_map(fn($habit) => count(array_keys($habit['log'], 'done')), $habits));
// label, number, colour, the page a click opens, how long its animation takes in ms, picture, edge
$stats = [
    ['Active habits', count($habits), 'blue', 'habits.php', 1750, file_get_contents('active.svg'), 'vine'],
    ['Habits logged', $logged, 'amber', 'log.php', 2650, '<span class="emblem book"><img src="book.svg" alt=""><img class="sheet" src="book-spread.svg" alt="">' . str_repeat('<i></i>', 7) . '<span><img src="book-inside.svg" alt=""><img src="book-cover.svg" alt=""></span></span>', 'gilt'],
];

$recent = last_days($today, 30);
$score = percent($habits, $recent);
$before = percent($habits, last_days(add_days($today, -30), 30));
[$done, $due] = day_score($habits, $day);

$week = last_days($today, 7);
// The choice stays until you log out
$range = $_SESSION['sleep'] = ($_GET['sleep'] ?? $_SESSION['sleep'] ?? 7) == 30 ? 30 : 7;
$nights = last_days($today, $range);
$slept = [];
foreach ($nights as $date) {
    if (isset($log[$date]['SleepHours'])) {
        $slept[$date] = (float) $log[$date]['SleepHours'];
    }
}
$top = chart_top($slept);
$sleep = [];
foreach ($nights as $i => $date) {
    if (isset($slept[$date])) {
        $sleep[] = [($i + 0.5) / $range * 100, 100 - 100 * $slept[$date] / $top];
    }
}
// The graphs of mood, water and steps. Each has its own days to show, like sleep
$scenes = [
    'feels' => ['Mood', 'How You Felt', 'mood', fn($value) => MOODS[(int) round($value)]],
    'sips' => ['WaterLitres', 'Water Drunk', 'water', fn($value) => round($value, 2) . ' L'],
    'strides' => ['Steps', 'Daily Steps', 'steps', fn($value) => number_format($value)],
];
$active = array_sum(array_intersect_key($minutes, array_flip($week)));
$span = $_SESSION['active'] = ($_GET['active'] ?? $_SESSION['active'] ?? 7) == 30 ? 30 : 7;
$climb = array_intersect_key($minutes, array_flip(last_days($today, $span)));
$summit = 60 * max(1, (int) ceil(max([0, ...$climb]) / 60));

// Closest badge first
$goals = [];
foreach ($habits as $habit) {
    if ($next = next_badge($habit)) {
        // Today counts too when the habit is still open
        $wait = $next[2] - (isset($habit['log'][$today]) ? 0 : 1);
        $goals[] = ['habit' => $habit, 'badge' => $next[0], 'days' => $next[1], 'left' => $next[2], 'date' => add_days($today, $wait)];
    }
}
usort($goals, fn($a, $b) => $a['left'] <=> $b['left']);

$events = array_map(fn($activity) => [$activity['Day'], $activity['Name'], 'Exercise', $activity['Minutes'] . ' min', ...EXERCISE_ICONS[strtolower($activity['Name'])] ?? ['rose', 'heart']], $activities);
foreach ($habits as $habit) {
    foreach (array_slice(array_keys($habit['log'], 'done'), -5) as $date) {
        $events[] = [$date, $habit['Name'], $habit['Category'], 'Done', CATEGORIES[$habit['Category']], CATEGORY_ICONS[$habit['Category']]];
    }
}
usort($events, fn($a, $b) => $b[0] <=> $a[0]);
$feed = [];
foreach (array_slice($events, 0, 20) as $event) {
    $feed[$event[0]][] = $event;
}

// A graph that opens with a click on its box. Left open, it is there again when you come back, before the page is drawn
function peek(string $graph, string $label): void { ?>
<button type="button" class="peek" aria-label="<?= $label ?>" aria-expanded="false" aria-controls="<?= $graph ?>"></button>
<?php }
function opened(string $graph): void { ?>
<script>
    if (sessionStorage.getItem('<?= $graph ?>')) {
        document.body.classList.add('<?= $graph ?>');
        document.querySelector('[aria-controls=<?= $graph ?>]').setAttribute('aria-expanded', 'true');
    }
</script>
<?php }

include 'top.php';
?>
        <nav class="notice day" aria-label="Choose a day">
            <a href="?day=<?= add_days($day, -1) ?>" aria-label="Day before">&lsaquo;</a>
            <b><?= day_name($day, $today) ?></b>
            <?php if ($day < $today): ?>
            <a href="?day=<?= add_days($day, 1) ?>" aria-label="Day after">&rsaquo;</a>
            <a class="back" href="./">Back to today</a>
            <?php endif ?>
        </nav>

        <?php $sky = $entry['Mood'] ?? 0 ?: 4 ?>
        <section class="card metric mood-glass" style="--scene: url(glass-mood-<?= $sky ?>.svg); --cast: <?= ['#4d3d80', '#77539f', '#8f559c', '#a54a92', '#b04a86'][$sky - 1] ?>">
            <h2><img src="glass-mood-<?= $sky ?>-icon.svg" alt="">Mood</h2>
            <?php peek('feels', 'Mood graph') ?>
            <div class="moods">
                <?php foreach (MOODS as $level => $label): $on = ($entry['Mood'] ?? 0) == $level; ?>
                <button type="button" id="mood<?= $level ?>" title="<?= $label ?>" aria-label="<?= $label ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" <?= saves(['action' => 'day', 'field' => 'Mood', 'value' => $on ? '' : $level, 'day' => $day]) ?>><?= icon("mood-$level") ?></button>
                <?php endforeach ?>
            </div>
        </section>
        <?php foreach ([['Sleep', 'SleepHours', 'hours', 0.5], ['Water', 'WaterLitres', 'litres', 0.25], ['Steps', 'Steps', 'steps', 500]] as [$label, $field, $unit, $step]): $kind = strtolower($label); [$max, $decimals] = DAY_LIMITS[$field]; ?>
        <section class="card metric <?= $kind ?>-glass">
            <h2><img src="glass-<?= $kind ?>-icon.svg" alt=""><?= $label ?></h2>
            <?php peek(...['sleep' => ['nights', 'Hours slept graph'], 'water' => ['sips', 'Water graph'], 'steps' => ['strides', 'Steps graph']][$kind]) ?>
            <div class="stepper">
                <button type="button" id="<?= $field ?>-less" aria-label="Less <?= $kind ?>" data-add="-<?= $step ?>">&minus;</button>
                <label><input id="<?= $field ?>" inputmode="<?= $decimals ? 'decimal' : 'numeric' ?>" autocomplete="off" aria-description="0 to <?= $max ?>" data-max="<?= $max ?>" data-decimals="<?= $decimals ?>" placeholder="0" value="<?= isset($entry[$field]) ? (float) $entry[$field] : '' ?>" <?= saves(['action' => 'day', 'field' => $field, 'day' => $day]) ?>><?= $unit ?></label>
                <button type="button" id="<?= $field ?>-more" aria-label="More <?= $kind ?>" data-add="<?= $step ?>">+</button>
            </div>
        </section>
        <?php endforeach ?>

        <?php $when = $day < add_days($today, -1) ? 'on ' . day_name($day, $today) : strtolower(day_name($day, $today)) ?>
        <?php opened('nights') ?>
        <section class="card full night" id="nights">
            <button type="button" class="sideways back" aria-label="Show mood instead"></button>
            <button type="button" class="sideways" aria-label="Show water instead"></button>
            <div class="heaven" aria-hidden="true"><div><?php readfile('shimmer.html') ?></div><b></b></div>
            <div class="row"><h2>Hours Slept</h2>
                <nav class="ranges" aria-label="Days to show">
                    <?php foreach ([7, 30] as $days): ?><a href="?day=<?= $day ?>&amp;sleep=<?= $days ?>" id="sleep<?= $days ?>" data-swap <?= $days === $range ? 'aria-current="true"' : '' ?>><?= $days ?> days</a><?php endforeach ?>
                </nav>
            </div>
            <?php if ($slept): ?>
            <div class="sums">
                <p class="headline"><b><?= round(array_sum($slept) / count($slept), 1) ?> h</b> a night on average</p>
                <p class="headline"><?= isset($entry['SleepHours']) ? '<b>' . (float) $entry['SleepHours'] . ' h</b>' : 'Not logged' ?> <?= $when ?></p>
            </div>
            <div class="graph <?= $range > 7 ? 'long' : '' ?>">
                <?php foreach ([4, 3, 2, 1, 0] as $line): ?><span class="level" style="--y:<?= $line / 4 ?>"><?= $top * $line / 4 ?></span><?php endforeach ?>
                <div class="plot">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        <?php $path = curve($sleep) ?>
                        <linearGradient id="under" x2="0" y2="1"><stop stop-color="#fff" stop-opacity=".26"/><stop offset="1" stop-color="#fff" stop-opacity=".03"/></linearGradient>
                        <path fill="url(#under)" d="<?= $path . 'V100H' . $sleep[0][0] ?>z"/><path class="trace" d="<?= $path ?>"/>
                    </svg>
                    <?php foreach ($nights as $date): $hours = $slept[$date] ?? null; $text = $hours === null ? 'Not logged' : "$hours h" ?>
                    <a href="?day=<?= $date ?>&amp;sleep=<?= $range ?>" id="night<?= $date ?>" data-swap <?= $hours === null ? '' : 'class="point" style="--y:' . $hours / $top . ';--pace:' . 4 + array_search($date, $nights) * 23 % 60 / 10 . 's"' ?> aria-label="<?= day_name($date, $today) . ": $text" ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><span><b><?= $text ?></b><?= date('D j M', strtotime($date)) ?></span><small><?= date($range > 7 ? 'j' : 'D', strtotime($date)) ?></small></a>
                    <?php endforeach ?>
                </div>
            </div>
            <?php else: ?>
            <p class="empty">Log your sleep to see your graph.</p>
            <?php endif ?>
        </section>
        <?php // --y is how high a day stands, from 0 to 1. Mood: a lantern that floats. Water: a jellyfish that swims in a lagoon, drawn by swim(). Steps: a walk over the dunes, drawn by walk() ?>
        <?php foreach ($scenes as $id => [$field, $title, $kind, $format]): opened($id);
            $range = $_SESSION[$kind] = ($_GET[$kind] ?? $_SESSION[$kind] ?? 7) == 30 ? 30 : 7;
            $dates = last_days($today, $range);
            $values = array_filter(array_map(fn($date) => $log[$date][$field] ?? null, array_combine($dates, $dates)), fn($value) => $value !== null);
            $top = chart_top($values, $kind === 'steps' ? 500 : 1) ?>
        <section class="card full vista <?= $kind ?>-vista" id="<?= $id ?>">
            <?php if ($kind !== 'mood'): ?><button type="button" class="sideways back" aria-label="Show <?= $kind === 'water' ? 'sleep' : 'water' ?> instead"></button><?php endif ?>
            <?php if ($kind !== 'steps'): ?><button type="button" class="sideways" aria-label="Show <?= $kind === 'mood' ? 'sleep' : 'steps' ?> instead"></button><?php endif ?>
            <?= ['water' => '<div class="lagoon" aria-hidden="true"><canvas></canvas></div>', 'steps' => '<div class="sand" aria-hidden="true"></div>'][$kind] ?? '' ?>
            <div class="row"><h2><?= $title ?></h2>
                <nav class="ranges" aria-label="Days to show">
                    <?php foreach ([7, 30] as $days): ?><a href="?day=<?= $day ?>&amp;<?= $kind ?>=<?= $days ?>" id="<?= $kind . $days ?>" data-swap <?= $days === $range ? 'aria-current="true"' : '' ?>><?= $days ?> days</a><?php endforeach ?>
                </nav>
            </div>
            <?php if ($values): ?>
            <div class="sums">
                <p class="headline"><b><?= $format(array_sum($values) / count($values)) ?></b> <?= $kind === 'mood' ? 'on average' : 'a day on average' ?></p>
                <p class="headline"><?= isset($entry[$field]) ? '<b>' . $format($entry[$field]) . '</b>' : 'Not logged' ?> <?= $when ?></p>
            </div>
            <div class="graph">
                <?php foreach ([4, 3, 2, 1, 0] as $line): ?><span class="level" style="--y:<?= $kind === 'mood' ? $line / 5 + .1 : $line / 4 ?>"><?= $kind === 'mood' ? icon('mood-' . $line + 1) : ($kind === 'steps' && $line ? $top * $line / 4000 . 'k' : $top * $line / 4) ?></span><?php endforeach ?>
                <?= $range > 7 ? "<div class=\"reel\" id=\"$kind-reel\" tabindex=\"-1\">" : '' ?><div class="plot"><?= $kind === 'steps' ? '<canvas aria-hidden="true"></canvas><canvas aria-hidden="true"></canvas>' : '' ?>
                    <?php foreach ($dates as $i => $date): $value = $values[$date] ?? null; $text = $value === null ? 'Not logged' : $format($value) . ($kind === 'steps' ? ' steps' : '') ?>
                    <a href="?day=<?= $date ?>" id="<?= $kind . $date ?>" data-swap draggable="false" <?= $value === null ? '' : 'class="logged"' ?> style="--y:<?= $value === null ? 0 : ($kind === 'mood' ? $value / 5 - .1 : round($value / $top, 3)) ?>" aria-label="<?= day_name($date, $today) . ": $text" ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><?php if ($kind === 'mood' && $value): ?><i class="mark" style="--pace:<?= 5 + $i * 23 % 40 / 10 ?>s;background-image:url(lanterns.svg#m<?= $value ?>)"></i><?php endif ?><span><b><?= $text ?></b><?= date('D j M', strtotime($date)) ?></span><small><?= date($range <= 7 ? 'D' : (substr($date, -2) === '01' ? 'j M' : 'j'), strtotime($date)) ?></small></a>
                    <?php endforeach ?>
                </div><?= $range > 7 ? '</div>' : '' ?>
            </div>
            <?php else: ?>
            <p class="empty">Log your <?= $kind ?> to see your graph.</p>
            <?php endif ?>
        </section>
        <?php endforeach ?>

        <?php if (!$habits) include 'starters.php' ?>

        <?php $late = $day < add_days($today, -LATE_DAYS) ? 'disabled' : '' ?>
        <section class="card full" id="todo">
            <div class="todo-head"><h2><?= $day === $today ? "Today's Habits" : 'Habits' ?></h2><p><?= $due ? "$done of $due done" : '' ?><?= $late ? ', locked after ' . LATE_DAYS . ' days' : '' ?></p><button type="button" class="round" aria-label="Add a habit" data-habit="{}"></button></div>
            <?php if ($habits): ?>
            <ul class="todos" id="todos">
                <?php foreach (often_first($habits, $day) as $id => $habit): $status = $habit['log'][$day] ?? ''; $save = ['action' => 'log', 'id' => $id, 'day' => $day]; ?>
                <li class="habit <?= CATEGORIES[$habit['Category']] . ' ' . $status ?>">
                    <?= gem(CATEGORY_ICONS[$habit['Category']]) ?>
                    <label for="habit<?= $id ?>"><small><?= $habit['Category'] ?></small><span><?= e($habit['Name']) ?></span></label>
                    <button type="button" id="skip<?= $id ?>" title="Skipping keeps your streak" aria-pressed="<?= $status === 'skipped' ? 'true' : 'false' ?>" aria-label="Skip <?= e($habit['Name']) ?>" <?= saves($save + ['value' => $status === 'skipped' ? '' : 'skipped']) ?> <?= $late ?>>Skip</button>
                    <input type="checkbox" id="habit<?= $id ?>" <?= $status === 'done' ? 'checked' : '' ?> <?= saves($save) ?> <?= $late ?>>
                </li>
                <?php endforeach ?>
            </ul>
            <?php else: ?>
            <p class="empty">No habits yet.</p>
            <?php endif ?>
        </section>

        <?php foreach ($stats as [$label, $value, $color, $link, $wait, $picture, $frame]): ?>
        <a class="card award <?= $color ?>" id="<?= strtolower(strtr($label, ' ', '-')) ?>" href="<?= $link ?>" data-wait="<?= $wait ?>"><?php readfile("frame-$frame.svg") ?><?= $picture ?><strong data-count><?= $value ?></strong><p><?= $label ?></p></a>
        <?php endforeach ?>
        <?php fire_box($streak) ?>
        <?php medal_box($habits) ?>

        <div class="column wide">
            <div class="pair">
                <section class="card center target" id="target">
                    <div class="valley" aria-hidden="true"><?= str_repeat('<i></i>', 11) ?></div>
                    <h2><?= $day === $today ? "Today's Target" : 'Target' ?></h2>
                    <?php peek('blooms', 'Habits completed graph') ?>
                    <div class="ring" style="--value:<?= ($percent = percent($habits, [$day]) ?? 0) / 100 ?>"><canvas aria-hidden="true"></canvas><b><?= $percent ?>%</b></div>
                    <p><?= $due ? ($done === $due ? 'All done, well done!' : "$done of $due habits done") : 'Nothing due' ?></p>
                </section>
                <?php opened('blooms') ?>
                <?php // Every day is a tree: --value is the part of that day's habits that is done. blossom.js draws it ?>
                <section class="card full garden" id="blooms">
                    <button type="button" class="sideways" aria-label="Show active minutes instead"></button>
                    <div class="glade" aria-hidden="true"><b></b><?= str_repeat('<i></i>', 14) ?></div>
                    <h2>Habits Completed</h2>
                    <div class="sums">
                        <p class="headline"><b><?= $score ?? 0 ?>%</b>
                            <?php if ($before !== null): ?><?php if ($score > $before): ?><i class="up"></i><?php endif ?> <?= $score > $before ? 'up from' : ($score < $before ? 'down from' : 'same as') ?> <?= $before ?>% in the 30 days before
                            <?php else: ?> in the last 30 days<?php endif ?></p>
                        <p class="headline"><?= $due ? '<b>' . percent($habits, [$day]) . '%</b>' : 'Nothing to do' ?> <?= $when ?></p>
                    </div>
                    <div class="graph">
                        <?php foreach ([4, 3, 2, 1, 0] as $line): ?><span class="level" style="--y:<?= $line / 4 ?>"><?= 25 * $line ?></span><?php endforeach ?>
                        <div class="reel" id="reel" tabindex="-1"><div class="plot">
                            <?php foreach ($recent as $i => $date): [$did, $had] = day_score($habits, $date); $text = $had ? percent($habits, [$date]) . '%' : 'Nothing to do' ?>
                            <a href="?day=<?= $date ?>" id="tree<?= $date ?>" data-swap draggable="false" aria-label="<?= day_name($date, $today) . ": $text" . ($had ? ", $did of $had habits" : '') ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><?php if ($had): ?><div class="tree" style="--value:<?= round($did / $had, 3) ?>;--i:<?= max(0, $i - 17) ?>"><canvas></canvas></div><?php endif ?><span><b><?= $text ?></b><?= $had ? "$did of $had, " : '' ?><?= date('D j M', strtotime($date)) ?></span><small><?= date(substr($date, -2) === '01' ? 'j M' : 'j', strtotime($date)) ?></small></a>
                            <?php endforeach ?>
                        </div></div>
                    </div>
                </section>
                <?php // One lap of the track is the weekly goal, and --value is how many laps the last 7 days make ?>
                <section class="card center run" id="run">
                    <div class="arena" aria-hidden="true"><?= str_repeat('<i></i>', 9) ?></div>
                    <h2>Activity Minutes</h2>
                    <?php peek('trail', 'Active minutes graph') ?>
                    <div class="lap" style="--value:<?= round($active / WEEK_MINUTES, 3) ?>"><svg viewBox="0 0 800 510" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><defs><path id="lane" pathLength="1" d="M508.9 317.4L527.1 317.4L540.8 316.9L554.1 315.3L566.8 312.7L578.7 309.2L589.5 304.8L599.2 299.6L607.5 293.7L614.5 287.2L620.0 280.2L623.9 272.9L626.4 265.3L627.4 257.6L626.9 249.9L625.0 242.2L621.7 234.8L617.2 227.5L611.6 220.7L604.9 214.2L597.2 208.2L588.7 202.7L579.4 197.7L569.6 193.4L559.2 189.7L548.4 186.6L537.4 184.2L526.1 182.4L514.7 181.4L503.4 181.0L296.6 181.0L285.3 181.4L273.9 182.4L262.6 184.2L251.6 186.6L240.8 189.7L230.4 193.4L220.6 197.7L211.3 202.7L202.8 208.2L195.1 214.2L188.4 220.7L182.8 227.5L178.3 234.8L175.0 242.2L173.1 249.9L172.6 257.6L173.6 265.3L176.1 272.9L180.0 280.2L185.5 287.2L192.5 293.7L200.8 299.6L210.5 304.8L221.3 309.2L233.2 312.7L245.9 315.3L259.2 316.9L272.9 317.4L508.9 317.4"/></defs><use href="#lane" class="glow"/><use href="#lane"/><use href="#lane" class="core"/><use href="#lane" class="glint"/><use href="#lane" class="head glow"/><use href="#lane" class="head"/></svg><b><?= $active ?><small>min</small></b></div>
                    <p><?php if (!$active): ?><a href="fitness.php">Log an activity</a><?php else: ?><?= $active < WEEK_MINUTES ? WEEK_MINUTES - $active . ' more for your weekly ' . WEEK_MINUTES : 'Weekly ' . WEEK_MINUTES . ' reached, well done!' ?><?php endif ?></p>
                </section>
                <?php opened('trail') ?>
                <?php // Every day is a mountain: --y is how high it is, from 0 to 1 ?>
                <section class="card full alps" id="trail">
                    <button type="button" class="sideways back" aria-label="Show habits completed instead"></button>
                    <div class="dawn" aria-hidden="true"><b></b><i></i><i></i><i></i></div>
                    <div class="row"><h2>Active Minutes</h2>
                        <nav class="ranges" aria-label="Days to show">
                            <?php foreach ([7, 30] as $days): ?><a href="?day=<?= $day ?>&amp;active=<?= $days ?>" id="active<?= $days ?>" data-swap <?= $days === $span ? 'aria-current="true"' : '' ?>><?= $days ?> days</a><?php endforeach ?>
                        </nav>
                    </div>
                    <div class="sums">
                        <p class="headline"><b><?= array_sum($climb) ?> min</b> in the last <?= $span ?> days</p>
                        <p class="headline"><b><?= $minutes[$day] ?? 0 ?> min</b> <?= $when ?></p>
                    </div>
                    <div class="graph">
                        <?php foreach ([4, 3, 2, 1, 0] as $line): ?><span class="level" style="--y:<?= $line / 4 ?>"><?= $summit * $line / 4 ?></span><?php endforeach ?>
                        <?= $span > 7 ? '<div class="reel" id="ridge" tabindex="-1">' : '' ?><div class="plot">
                            <?php foreach (last_days($today, $span) as $date): $value = $minutes[$date] ?? 0; $text = $value ? "$value min" : 'Rest day' ?>
                            <a href="?day=<?= $date ?>&amp;active=<?= $span ?>" id="peak<?= $date ?>" data-swap draggable="false" style="--y:<?= round($value / $summit, 3) ?>" aria-label="<?= day_name($date, $today) . ": $text" ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><?= $value ? '<i class="hill"></i>' : '' ?><span><b><?= $text ?></b><?= date('D j M', strtotime($date)) ?></span><small><?= date($span <= 7 ? 'D' : (substr($date, -2) === '01' ? 'j M' : 'j'), strtotime($date)) ?></small></a>
                            <?php endforeach ?>
                        </div><?= $span > 7 ? '</div>' : '' ?>
                    </div>
                </section>
            </div>
            <section class="card center">
                <a class="me" href="profile.php"><?= avatar($user, null, 'large') ?><h2><?= e($name) ?></h2></a>
                <p>Building momentum</p>
                <div class="facts">
                <?php fire_card('Current streak', $streak, $today) ?>
                <?php fire_card('Best streak', $streak, $today, $best) ?>
                <?php medal_card($habits) ?>
                </div>
            </section>
        </div>

        <div class="column half">
            <section class="card" id="upcoming">
                <h2>Upcoming Badges</h2>
                <?php if ($goals): ?>
                <div class="goals" id="goals" tabindex="0" role="region" aria-label="Upcoming badges">
                <?php foreach ($goals as $goal): $metal = strtolower($goal['badge']) ?>
                <article class="goal">
                    <span class="tag <?= $metal ?>"><?= $goal['badge'] ?></span>
                    <h3><?= e($goal['habit']['Name']) ?></h3>
                    <p><?= icon('calendar') . $goal['left'] . ($goal['left'] === 1 ? ' day' : ' days') ?> to go</p>
                    <div><img src="medal-<?= $metal ?>.svg" alt=""><p>Yours by<b><?= date('j F', strtotime($goal['date'])) ?></b></p></div>
                </article>
                <?php endforeach ?>
                </div>
                <?php else: ?>
                <p class="empty">Your next badges will show here.</p>
                <?php endif ?>
            </section>
        </div>

        <div class="column half">
            <?php [$medal, $next, $left] = medal($habits); $metal = strtolower($medal ?? 'none') ?>
            <section class="card center badge" id="badges">
                <img class="medal" src="medal-<?= $metal ?>.svg" alt="">
                <h2><?= $badges ? "$badges active " . ($badges === 1 ? 'badge' : 'badges') : ($medal ? "$medal unlocked" : "No active badges yet") ?></h2>
                <p><?= $next ? $left : 'Diamond, the highest' ?></p>
                <a class="btn <?= $metal ?>" href="rewards.php"><?= $badges ? 'See Badges' : 'Earn Badges' ?></a>
            </section>
            <section class="card" id="recent">
                <h2><a class="more" href="fitness.php#history">Recent Activity</a></h2>
                <?php if ($feed): ?>
                <div class="timeline" id="timeline" tabindex="0" role="region" aria-label="Recent activity">
                    <?php foreach ($feed as $date => $rows): ?>
                    <h3><?= day_name($date, $today) ?></h3>
                    <ul>
                        <?php foreach ($rows as [, $name, $kind, $detail, $color, $picture]): ?>
                        <li class="<?= $color ?>"><?= icon($picture) ?><p><b><?= e($name) ?></b><small><?= $kind ?></small></p><span><?= $detail ?></span></li>
                        <?php endforeach ?>
                    </ul>
                    <?php endforeach ?>
                </div>
                <?php else: ?>
                <p class="empty">What you complete will show here.</p>
                <?php endif ?>
            </section>
        </div>
<?php include 'bottom.php' ?>
