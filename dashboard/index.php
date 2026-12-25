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
$activities = load_activities($userID, add_days($today, -6));
$minutes = minutes_per_day($activities);
$entry = $log[$day] ?? [];

$streak = $habits ? max(array_column($habits, 'streak')) : 0;
$best = $habits ? max(array_column($habits, 'best')) : 0;
$badges = count_badges($habits);
$logged = array_sum(array_map(fn($habit) => count(array_keys($habit['log'], 'done')), $habits));
$stats = [
    ['Active habits', count($habits), 'blue', icon('star')],
    ['Habits logged', $logged, 'amber', icon('check')],
];

$recent = last_days($today, 13);
$score = percent($habits, $recent);
$before = percent($habits, last_days(add_days($today, -13), 13));
[$done, $due] = day_score($habits, $day);

$week = last_days($today, 7);
$range = ($_GET['sleep'] ?? '') === '30' ? 30 : 7;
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
$moves = array_map(fn($date) => $minutes[$date] ?? 0, $week);
$spark = array_map(fn($i, $value) => [$i * 50, 55 - 50 * $value / max(1, ...$moves)], array_keys($moves), $moves);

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

// Tips for the categories that need them most
$weak = $habits;
usort($weak, fn($a, $b) => percent([$a], $week) <=> percent([$b], $week));
$tips = array_slice(array_unique(array_column($weak, 'Category')), 0, 5);

$events = array_map(fn($activity) => [$activity['Day'], $activity['Name'], $activity['Minutes'] . ' minutes', 'sky'], $activities);
foreach ($habits as $habit) {
    foreach (array_slice(array_keys($habit['log'], 'done'), -5) as $date) {
        $events[] = [$date, 'Completed', $habit['Name'], CATEGORIES[$habit['Category']]];
    }
}
usort($events, fn($a, $b) => $b[0] <=> $a[0]);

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
        <section class="card metric" style="--scene: url(glass-mood-<?= $sky ?>.svg); --cast: <?= ['#4d3d80', '#77539f', '#8f559c', '#a54a92', '#b04a86'][$sky - 1] ?>">
            <h2><img src="glass-mood-<?= $sky ?>-icon.svg" alt="">Mood</h2>
            <div class="moods">
                <?php foreach (MOODS as $level => $label): $on = ($entry['Mood'] ?? 0) == $level; ?>
                <button type="button" id="mood<?= $level ?>" title="<?= $label ?>" aria-label="<?= $label ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" <?= saves(['action' => 'day', 'field' => 'Mood', 'value' => $on ? '' : $level, 'day' => $day]) ?>><?= icon("mood-$level") ?></button>
                <?php endforeach ?>
            </div>
        </section>
        <?php foreach ([['Sleep', 'SleepHours', 'hours', 0.5], ['Water', 'WaterLitres', 'litres', 0.25], ['Steps', 'Steps', 'steps', 500]] as [$label, $field, $unit, $step]): $name = strtolower($label); [$max, $decimals] = DAY_LIMITS[$field]; ?>
        <section class="card metric <?= $name ?>-glass">
            <h2><img src="glass-<?= $name ?>-icon.svg" alt=""><?= $label ?></h2>
            <div class="stepper">
                <button type="button" id="<?= $field ?>-less" aria-label="Less <?= $name ?>" data-add="-<?= $step ?>">&minus;</button>
                <label><input id="<?= $field ?>" inputmode="<?= $decimals ? 'decimal' : 'numeric' ?>" autocomplete="off" aria-description="0 to <?= $max ?>" data-max="<?= $max ?>" data-decimals="<?= $decimals ?>" placeholder="0" value="<?= isset($entry[$field]) ? (float) $entry[$field] : '' ?>" <?= saves(['action' => 'day', 'field' => $field, 'day' => $day]) ?>><?= $unit ?></label>
                <button type="button" id="<?= $field ?>-more" aria-label="More <?= $name ?>" data-add="<?= $step ?>">+</button>
            </div>
        </section>
        <?php endforeach ?>

        <?php if (!$habits) include 'starters.php' ?>

        <?php foreach ($stats as [$label, $value, $color, $picture]): ?>
        <section class="card award <?= $color ?>"><?= $picture ?><strong data-count><?= $value ?></strong><p><?= $label ?></p></section>
        <?php endforeach ?>
        <?php fire_box($streak) ?>
        <?php medal_box($habits) ?>

        <section class="card wide column fill">
            <h2>Habits Completed</h2>
            <p class="headline"><b><?= $score ?? 0 ?>%</b>
                <?php if ($before !== null): ?><?php if ($score > $before): ?><i class="up"></i><?php endif ?> <?= $score > $before ? 'up from' : ($score < $before ? 'down from' : 'same as') ?> <?= $before ?>% in the 13 days before
                <?php else: ?> in the last 13 days<?php endif ?></p>
            <div class="bars">
                <?php foreach ($recent as $date): $value = percent($habits, [$date]) ?? 0; ?>
                <a href="?day=<?= $date ?>" title="<?= day_name($date, $today) . ": $value%" ?>" aria-label="<?= day_name($date, $today) . ": $value%" ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><span><i style="height:<?= $value ?>%"></i></span><?= substr($date, 8) ?></a>
                <?php endforeach ?>
            </div>
        </section>

        <section class="card wide">
            <div class="row"><h2>Hours Slept</h2>
                <nav class="ranges" aria-label="Days to show">
                    <?php foreach ([7, 30] as $days): ?><a href="?day=<?= $day ?>&amp;sleep=<?= $days ?>" id="sleep<?= $days ?>" data-swap <?= $days === $range ? 'aria-current="true"' : '' ?>><?= $days ?> days</a><?php endforeach ?>
                </nav>
            </div>
            <?php if ($slept): ?>
            <p class="headline"><b><?= round(array_sum($slept) / count($slept), 1) ?> h</b> a night on average</p>
            <div class="graph <?= $range > 7 ? 'long' : '' ?>">
                <?php foreach ([4, 3, 2, 1, 0] as $line): ?><span class="level" style="--y:<?= $line / 4 ?>"><?= $top * $line / 4 ?></span><?php endforeach ?>
                <div class="plot">
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        <linearGradient id="under" x2="0" y2="1"><stop stop-color="#bc00ff" stop-opacity=".28"/><stop offset="1" stop-color="#bc00ff" stop-opacity="0"/></linearGradient>
                        <?php $path = curve($sleep) ?>
                        <path fill="url(#under)" d="<?= $path . 'V100H' . $sleep[0][0] ?>z"/><path class="trace" d="<?= $path ?>"/>
                    </svg>
                    <?php foreach ($nights as $date): $hours = $slept[$date] ?? null; $text = $hours === null ? 'Not logged' : "$hours h" ?>
                    <a href="?day=<?= $date ?>&amp;sleep=<?= $range ?>" id="night<?= $date ?>" data-swap <?= $hours === null ? '' : 'class="point" style="--y:' . $hours / $top . '"' ?> aria-label="<?= day_name($date, $today) . ": $text" ?>" <?= $date === $day ? 'aria-current="date"' : '' ?>><span><b><?= $text ?></b><?= date('D j M', strtotime($date)) ?></span><small><?= date($range > 7 ? 'j' : 'D', strtotime($date)) ?></small></a>
                    <?php endforeach ?>
                </div>
            </div>
            <?php else: ?>
            <p class="empty">Log your sleep to see your graph.</p>
            <?php endif ?>
        </section>

        <div class="column wide">
            <div class="pair">
                <section class="card center target">
                    <h2><?= $day === $today ? "Today's Target" : 'Target' ?></h2>
                    <div class="ring" style="--value:<?= $due ? $done / $due : 0 ?>">
                        <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50"/><circle class="value" cx="60" cy="60" r="50" pathLength="1"/></svg>
                        <b><?= $due ? round(100 * $done / $due) : 0 ?>%</b>
                    </div>
                    <p><?= $due ? ($done === $due ? 'All done, well done!' : "$done of $due habits done") : 'Nothing due' ?></p>
                </section>
                <section class="card">
                    <div class="row"><h2>Activity Minutes</h2><b class="big"><?= array_sum($moves) ?></b></div>
                    <?php if (array_sum($moves)): ?>
                    <svg class="line spark" viewBox="0 0 300 60" preserveAspectRatio="none" role="img" aria-label="Activity minutes in the last 7 days"><path class="curve" pathLength="1" d="<?= curve($spark) ?>"/></svg>
                    <?php else: ?>
                    <p><a href="fitness.php">Log an activity</a></p>
                    <?php endif ?>
                </section>
                <section class="card row">
                    <?php if ($goals): $goal = $goals[0]; ?>
                    <div class="ring small" style="--value:<?= $goal['habit']['streak'] / $goal['days'] ?>"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50"/><circle class="value" cx="60" cy="60" r="50" pathLength="1"/></svg><b><?= round(100 * $goal['habit']['streak'] / $goal['days']) ?>%</b></div>
                    <p class="right"><b class="big"><?= $goal['habit']['streak'] . ' / ' . $goal['days'] ?></b><br>Days to <?= $goal['badge'] ?></p>
                    <?php else: ?>
                    <p><?= $habits ? 'You earned every badge!' : 'Add a habit to start earning badges.' ?></p>
                    <?php endif ?>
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
            <section class="card">
                <h2>Recommendations</h2>
                <?php foreach ($tips as $category): ?>
                <article class="tip"><span class="round"><?= icon('star') ?></span><div><h3><?= $category ?></h3><p><?= e(TIPS[$category][date('z') % 2]) ?></p></div></article>
                <?php endforeach ?>
                <?php if (!$tips): ?><p class="empty">Tips that match your habits will show here.</p><?php endif ?>
            </section>
        </div>

        <div class="column half">
            <section class="card">
                <h2>Upcoming Badges</h2>
                <?php foreach (array_slice($goals, 0, 3) as $goal): ?>
                <article class="goal">
                    <span class="tag"><?= $goal['badge'] ?></span>
                    <h3><?= e($goal['habit']['Name']) ?></h3>
                    <p><?= icon('calendar') . $goal['left'] . ($goal['left'] === 1 ? ' day' : ' days') ?> to go</p>
                    <div><span class="bolt"><?= icon('bolt') ?></span><p>Yours by<b><?= date('j F', strtotime($goal['date'])) ?></b></p></div>
                </article>
                <?php endforeach ?>
                <?php if (!$goals): ?><p class="empty">Your next badges will show here.</p><?php endif ?>
            </section>
            <section class="card">
                <h2>Recent Activity</h2>
                <?php if ($events): ?>
                <ol class="timeline" tabindex="0" aria-label="Recent activity">
                    <?php foreach (array_slice($events, 0, 6) as [$date, $text, $detail, $color]): ?>
                    <li class="<?= $color ?>"><small><?= day_name($date, $today) ?></small><?= e($text) ?> <b><?= e($detail) ?></b></li>
                    <?php endforeach ?>
                </ol>
                <?php else: ?>
                <p class="empty">What you complete will show here.</p>
                <?php endif ?>
            </section>
        </div>

        <div class="column half first">
            <section>
                <?php $late = $day < add_days($today, -LATE_DAYS) ? 'disabled' : '' ?>
                <div class="todo-head"><div><h2><?= $day === $today ? "Today's Habits" : 'Habits' ?></h2><p><?= $day === $today ? 'Tick them off as you go' : day_name($day, $today) . ($late ? ', locked after ' . LATE_DAYS . ' days' : '') ?></p></div><button type="button" aria-label="Add a habit" data-habit="{}">+</button></div>
                <ul>
                    <?php foreach ($habits as $id => $habit): $status = $habit['log'][$day] ?? ''; $save = ['action' => 'log', 'id' => $id, 'day' => $day]; ?>
                    <li class="habit <?= CATEGORIES[$habit['Category']] . ' ' . $status ?>" data-search>
                        <label for="habit<?= $id ?>"><small><?= $habit['Category'] ?></small><span><?= e($habit['Name']) ?></span></label>
                        <button type="button" id="skip<?= $id ?>" title="Skipping keeps your streak" aria-pressed="<?= $status === 'skipped' ? 'true' : 'false' ?>" aria-label="Skip <?= e($habit['Name']) ?>" <?= saves($save + ['value' => $status === 'skipped' ? '' : 'skipped']) ?> <?= $late ?>>Skip</button>
                        <input type="checkbox" id="habit<?= $id ?>" <?= $status === 'done' ? 'checked' : '' ?> <?= saves($save) ?> <?= $late ?>>
                    </li>
                    <?php endforeach ?>
                </ul>
                <?php if (!$habits): ?><p class="empty">No habits yet.</p><?php endif ?>
            </section>
            <?php [$medal, $next, $left] = medal($habits); $metal = strtolower($medal ?? 'none') ?>
            <section class="card center badge">
                <img class="medal" src="medal-<?= $metal ?>.svg" alt="">
                <h2><?= $badges ? "$badges active " . ($badges === 1 ? 'badge' : 'badges') : ($medal ? "$medal unlocked" : "No active badges yet") ?></h2>
                <p><?= $next ? $left : 'Diamond, the highest' ?></p>
                <a class="btn <?= $metal ?>" href="rewards.php"><?= $badges ? 'See Badges' : 'Earn Badges' ?></a>
            </section>
        </div>
<?php include 'bottom.php' ?>
