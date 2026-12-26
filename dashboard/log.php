<?php
include 'start.php';
$title = 'Daily Log';
$habits = load_habits($userID, $today);
$days = array_reverse(last_days($today, 30));
$log = load_days($userID, end($days));
$minutes = minutes_per_day(load_activities($userID, end($days)));
include 'top.php';
?>
        <section class="card full">
            <h2>Last 30 Days</h2>
            <p>Forgot something? Open a day to fill it in. Habits lock after <?= LATE_DAYS ?> days.</p>
            <div class="scroll" tabindex="0" role="region" aria-label="Last 30 days">
                <i class="glide"></i>
                <table>
                    <thead><tr><th>Day<th>Habits<th>Mood<th>Sleep<th>Water<th>Steps<th>Activity</tr></thead>
                    <tbody>
                        <?php foreach ($days as $day): [$done, $due] = day_score($habits, $day); $entry = $log[$day] ?? []; ?>
                        <tr id="day<?= $day ?>" data-search>
                            <th scope="row"><a href="./?day=<?= $day ?>"><?= day_name($day, $today) ?></a></th>
                            <td><?= $due ? "$done of $due" : '&ndash;' ?></td>
                            <td><?= isset($entry['Mood']) ? '<span class="mood">' . MOODS[$entry['Mood']] . icon("mood-{$entry['Mood']}") . '</span>' : '&ndash;' ?></td>
                            <td><?= isset($entry['SleepHours']) ? (float) $entry['SleepHours'] . ' h' : '&ndash;' ?></td>
                            <td><?= isset($entry['WaterLitres']) ? (float) $entry['WaterLitres'] . ' L' : '&ndash;' ?></td>
                            <td><?= isset($entry['Steps']) ? number_format($entry['Steps']) : '&ndash;' ?></td>
                            <td><?= isset($minutes[$day]) ? $minutes[$day] . ' min' : '&ndash;' ?></td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php include 'bottom.php' ?>
