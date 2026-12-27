<?php
include 'start.php';
$title = 'Fitness';
$habits = load_habits($userID, $today);
$from = add_days($today, -29);
$activities = load_activities($userID, $from);
$minutes = minutes_per_day($activities);
$usual = usual_minutes($activities);
$steps = array_column(load_days($userID, $from), 'Steps', 'Day');
$week = last_days($today, 7);
$daily = array_intersect_key($minutes, array_flip($week));
$weekMinutes = array_sum($daily);
$weekSteps = array_filter(array_intersect_key($steps, array_flip($week)));
// label, number, colour, picture, edge
$stats = [
    ['Minutes this week', $weekMinutes, 'blue', 'watch', 'dial'],
    ['Activities in 30 days', count($activities), 'amber', 'bell', 'rope'],
    ['Steps this week', array_sum($weekSteps), 'red', 'shoe', 'steps'],
    ['Steps a day', $weekSteps ? (int) round(array_sum($weekSteps) / count($weekSteps)) : 0, 'sky', 'gauge', 'pulse'],
];
$most = $weekMinutes ? array_keys($daily, max($daily))[0] : null;
include 'top.php';

foreach ($stats as [$label, $value, $color, $picture, $frame]): ?>
        <section class="card award <?= $color ?>" id="fit-<?= $picture ?>"><?php readfile("frame-$frame.svg") ?><span class="emblem"><img src="fit-<?= $picture ?>.svg" alt=""></span><strong data-count <?= $value > 9999 ? 'class="long"' : '' ?>><?= $value ?></strong><p><?= $label ?></p></section>
        <?php endforeach ?>

        <section class="card wide" id="log">
            <h2>Log an Activity</h2>
            <form class="fields" data-form novalidate>
                <input type="hidden" name="action" value="activity">
                <div class="pick">
                    <label>Activity<input name="name" required pattern=".*\S.*" maxlength="50" placeholder="Pick one or type your own" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="names"></label>
                    <div class="pop"><ul id="names" role="listbox" aria-label="Activities">
                        <?php foreach (activity_names($userID, $from) as $key => $type): [$color, $picture] = EXERCISE_ICONS[$key] ?? ['rose', 'heart'] ?>
                        <li class="<?= $color ?>" id="name-<?= md5($key) ?>" role="option"<?= isset($usual[$key]) ? " data-minutes=\"$usual[$key]\"" : '' ?>><?= icon($picture) ?><b><?= e($type) ?></b></li>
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

        <?php // Every day is a small clock: a full circle is 60 minutes, and the next hour goes around again. wind() in script.js places them ?>
        <section class="card wide wrist" id="watch">
            <div class="orbit" aria-hidden="true"></div>
            <h2>Activity Minutes</h2>
            <div class="tally">
                <p>This week</p>
                <div class="digits" role="img" aria-label="<?= $weekMinutes ?>"><?php foreach (str_split($weekMinutes) as $i => $digit): ?><span><i style="--d:<?= $digit ?>;--i:<?= $i ?>">0 1 2 3 4 5 6 7 8 9</i></span><?php endforeach ?></div>
                <p><b>minutes</b></p>
            </div>
            <div class="watch">
                <button type="button" class="crown" aria-label="Show 30 days"></button>
                <p><b>Last 7 days</b><time></time></p>
                <ul>
                    <?php foreach (last_days($today, 30) as $day): $value = $minutes[$day] ?? 0; $lap = max(1, (int) ceil($value / 60)) ?>
                    <li class="heat<?= min($lap - 1, 8) ?>" <?= $day === $today ? 'aria-current="date"' : '' ?>><i style="--value:<?= round($value / 60 - $lap + 1, 3) ?>"></i><b <?= $value > 999 ? 'class="long"' : '' ?>><?= $value ?></b><small><?= date('D j', strtotime($day)) ?></small></li>
                    <?php endforeach ?>
                </ul>
            </div>
            <div class="tally">
                <div <?= $most ? '' : 'hidden' ?>>
                    <p>Most active</p>
                    <div class="digits when"><span><?= $most ? date('D', strtotime($most)) : '' ?></span><span><?= $most ? date('j', strtotime($most)) : '' ?></span></div>
                    <p><b><?= $minutes[$most] ?? 0 ?> min</b></p>
                </div>
                <p <?= $most ? 'hidden' : '' ?>>Log an activity to start your first circle.</p>
            </div>
        </section>

        <section class="card full" id="history">
            <h2>Last 30 Days</h2>
            <?php if ($activities): ?>
            <div class="timeline" id="activities" tabindex="0" role="region" aria-label="Activities of the last 30 days">
                <?php foreach (array_unique(array_column($activities, 'Day')) as $day): ?>
                <h3><?= $when = day_name($day, $today) ?></h3>
                <ul>
                    <?php foreach ($activities as $activity): if ($activity['Day'] !== $day) continue; [$color, $picture] = EXERCISE_ICONS[mb_strtolower($activity['Name'])] ?? ['rose', 'heart'] ?>
                    <li class="<?= $color ?>" id="activity<?= $activity['ActivityID'] ?>"><?= icon($picture) ?><p><b><?= e($activity['Name']) ?></b><small><?= $activity['Minutes'] ?> min</small></p>
                    <button class="text danger" type="button" aria-label="Delete <?= e($activity['Name']) ?>" data-confirm="Delete this activity?" data-about="<?= e("$activity[Name] · $activity[Minutes] min · $when") ?>" <?= saves(['action' => 'delete_activity', 'id' => $activity['ActivityID']]) ?>>Delete</button></li>
                    <?php endforeach ?>
                </ul>
                <?php endforeach ?>
            </div>
            <?php else: ?><p class="empty">No activities yet.</p><?php endif ?>
        </section>
<?php include 'bottom.php' ?>
