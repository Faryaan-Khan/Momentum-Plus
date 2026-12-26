<?php
include 'start.php';
$title = 'Fitness';
$habits = load_habits($userID, $today);
$from = add_days($today, -29);
$activities = load_activities($userID, $from);
$minutes = minutes_per_day($activities);
$steps = array_column(load_days($userID, $from), 'Steps', 'Day');
$week = last_days($today, 7);
$weekMinutes = array_sum(array_intersect_key($minutes, array_flip($week)));
$weekSteps = array_filter(array_intersect_key($steps, array_flip($week)));
// label, number, colour, picture, edge
$stats = [
    ['Minutes this week', $weekMinutes, 'blue', 'watch', 'dial'],
    ['Activities in 30 days', count($activities), 'amber', 'bell', 'rope'],
    ['Steps this week', array_sum($weekSteps), 'red', 'shoe', 'steps'],
    ['Steps a day', $weekSteps ? (int) round(array_sum($weekSteps) / count($weekSteps)) : 0, 'sky', 'gauge', 'pulse'],
];
$most = max(1, ...array_map(fn($day) => $minutes[$day] ?? 0, $week));
include 'top.php';

foreach ($stats as [$label, $value, $color, $picture, $frame]): ?>
        <section class="card award <?= $color ?>"><?php readfile("frame-$frame.svg") ?><span class="emblem"><img src="fit-<?= $picture ?>.svg" alt=""></span><strong data-count <?= $value > 9999 ? 'class="long"' : '' ?>><?= $value ?></strong><p><?= $label ?></p></section>
        <?php endforeach ?>

        <section class="card wide">
            <h2>Log an Activity</h2>
            <form class="fields" data-form novalidate>
                <input type="hidden" name="action" value="activity">
                <div class="pick">
                    <label>Activity<input name="name" required pattern=".*\S.*" maxlength="50" placeholder="Pick one or type your own" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="names"></label>
                    <div class="pop"><ul id="names" role="listbox" aria-label="Activities">
                        <?php foreach (activity_names($userID) as $key => $type): [$color, $picture] = EXERCISE_ICONS[$key] ?? ['rose', 'heart'] ?>
                        <li class="<?= $color ?>" id="name-<?= md5($key) ?>" role="option"><?= icon($picture) ?><b><?= e($type) ?></b></li>
                        <?php endforeach ?>
                    </ul></div>
                </div>
                <div class="count">
                    <label>Minutes<input name="minutes" inputmode="numeric" autocomplete="off" required pattern="0*[1-9]\d*" data-min="1" data-max="1440" data-decimals="0" value="30"></label>
                    <button type="button" data-add="5" aria-label="5 minutes more"></button>
                    <button type="button" data-add="-5" aria-label="5 minutes less"></button>
                </div>
                <div class="pick">
                    <label>Day<input type="date" name="day" readonly aria-expanded="false" min="<?= $from ?>" max="<?= $today ?>" value="<?= $today ?>"></label>
                    <div class="pop calendar" role="group" aria-label="Choose a day"></div>
                </div>
                <button class="btn" type="submit">Add</button>
            </form>
            <p>Log your steps on the <a href="./#Steps">dashboard</a>.</p>
        </section>

        <section class="card wide">
            <h2>Activity Minutes</h2>
            <div class="bars">
                <?php foreach ($week as $day): $value = $minutes[$day] ?? 0; ?>
                <div title="<?= $value ?> minutes"><span><i style="height:<?= 100 * $value / $most ?>%"></i></span><?= date('D', strtotime($day)) ?><br><small><?= $value ?></small></div>
                <?php endforeach ?>
            </div>
        </section>

        <section class="card full">
            <h2>Last 30 Days</h2>
            <ul class="plain">
                <?php foreach ($activities as $activity): ?>
                <li class="row" data-search><span><b><?= e($activity['Name']) ?></b> <?= $activity['Minutes'] ?> minutes<br><small><?= day_name($activity['Day'], $today) ?></small></span>
                <button class="text danger" type="button" aria-label="Delete <?= e($activity['Name']) ?>" data-confirm="Delete this activity?" <?= saves(['action' => 'delete_activity', 'id' => $activity['ActivityID']]) ?>>Delete</button></li>
                <?php endforeach ?>
            </ul>
            <?php if (!$activities): ?><p class="empty">No activities yet.</p><?php endif ?>
        </section>
<?php include 'bottom.php' ?>
