<?php
// Usage: php tests/streaks.php
include __DIR__ . '/../dashboard/data.php';

function same($expected, $actual, $what) {
    if ($expected !== $actual) {
        echo "FAILED: $what: " . json_encode($actual) . "\n";
        exit(1);
    }
    echo "ok: $what\n";
}

$log = fn(...$days) => array_fill_keys($days, 'done');
$run = fn(...$given) => array_slice(streaks(...$given), 0, 2);
same([0, 0], $run([], '2026-03-10'), 'no logs');
same([2, 2], $run($log('2026-02-28', '2026-03-01'), '2026-03-02'), 'open today keeps the streak, across months');
same([0, 2], $run($log('2026-02-28', '2026-03-01'), '2026-03-03'), 'a missed day ends the streak');
same([2, 2], $run($log('2026-03-01', '2026-03-03') + ['2026-03-02' => 'skipped'], '2026-03-03'), 'a skipped day keeps the streak');

$habit = fn($log) => ['CreatedOn' => '2026-03-02', 'log' => $log];
same([1, 2], day_score([$habit($log('2026-03-02')), $habit([])], '2026-03-02'), 'one of two done');
same([0, 0], day_score([$habit([])], '2026-03-01'), 'not due before it was created');
same(null, percent([$habit(['2026-03-02' => 'skipped'])], ['2026-03-02']), 'skipped is not due');
$some = fn($done, $all) => percent(array_map(fn($i) => $habit($i < $done ? $log('2026-03-02') : []), range(0, $all - 1)), ['2026-03-02']);
same([0, 1, 28, 29, 99, 100], [$some(4, 1000), $some(5, 1000), $some(282, 1000), $some(287, 1000), $some(999, 1000), $some(1000, 1000)], 'rounds to a whole %, but 100% only when all are done');

$three = [4 => $habit($log('2026-03-01')), 5 => $habit($log('2026-03-01', '2026-03-02')), 6 => $habit($log('2026-01-01', '2026-01-02', '2026-01-03')), 7 => $habit($log('2026-03-02', '2026-03-10'))];
same([5, 4, 7, 6], array_keys(often_first($three, '2026-03-10')), 'most done in 30 days first, not counting the day itself or long ago');

$did = fn($name, $minutes) => ['Name' => $name, 'Minutes' => $minutes];
same(['gym' => 20, 'yoga' => 45], usual_minutes([$did('Gym', 20), $did('Yoga', 10), $did('yoga', 45), $did('Yoga', 45), $did('gym', 60)]), 'usual minutes: the most common, or the latest');

same(['Bronze', 7, 1], next_badge(['streak' => 6, 'best' => 6]), 'one day to Bronze');
same(['Silver', 30, 23], next_badge(['streak' => 7, 'best' => 7]), 'Bronze earned at 7');
same(null, next_badge(['streak' => 0, 'best' => 90]), 'every badge earned');

// 2026-03-08 is a Sunday
$run6 = ['Name' => 'Run', 'Category' => 'Fitness', 'CreatedOn' => '2026-03-02', 'log' => $log(...last_days('2026-03-07', 6))];
$notes = function ($habit, $today) {
    [$habit['streak'], $habit['best'], $habit['earned']] = streaks($habit['log'], $today);
    return array_map(fn($notes) => array_column($notes, 3, 2), notifications([$habit], $today));
};
same([['Run' => 'Do it today to earn Bronze'], []], $notes($run6, '2026-03-08'), 'one day before a badge');
$run6['log'] += $log('2026-03-08');
same([['Run' => 'Keep your 7 day streak'], ['You completed 100% of your habits' => 'Week of 2 March', 'You earned Bronze' => 'Run, Yesterday']], $notes($run6, '2026-03-09'), 'badge and last week');
same('Tick or skip 1 habit', $notes($run6, '2026-03-10')[0]['Yesterday is not complete'], 'yesterday missed');
same('Welcome to Momentum+', notifications([], '2026-03-10')[0][0][2], 'a new user is welcomed');

$with = fn(...$streaks) => array_slice(medal(array_map(fn($days) => ['streak' => $days, 'best' => 90], $streaks)), 0, 3);
same([null, 'Bronze', '5 more habits for Bronze'], $with(), 'a new user');
same([null, 'Bronze', '1 more habit for Bronze'], $with(90, 90, 90, 90, 0), 'a habit never done does not count');
same(['Bronze', 'Silver', '5 more Bronze badges for Silver'], $with(1, 1, 1, 1, 1), 'five habits done once');
same(['Bronze', 'Silver', '1 more Bronze badge for Silver'], $with(7, 7, 7, 7, 6), 'a day before Silver');
same(['Silver', 'Gold', '5 more Silver badges for Gold'], $with(...array_fill(0, 20, 7)), 'many short streaks stay at Silver');
same(['Gold', 'Diamond', '1 more Gold badge for Diamond'], $with(90, 90, 90, 90, 89), 'a day before Diamond');
same(['Diamond', null, ''], $with(90, 90, 90, 90, 90), 'Gold on five habits');

same([0, null, 'Spark', 1], array_slice(fire(0), 0, 4), 'no streak, no fire');
same([1, 'Spark', 'Flame', 1], array_slice(fire(6), 0, 4), 'a day before Flame');
same([2, 'Flame', 'Blaze', 23], array_slice(fire(7), 0, 4), 'Flame starts at 7 days');
same([5, 'Nova', 'Eternal', 1], array_slice(fire(499), 0, 4), 'a day before Eternal');
same([6, 'Eternal', null, 0], array_slice(fire(500), 0, 4), 'the highest fire');
$bar = fn($count, $days) => medal(array_fill(0, $count, ['streak' => $days]))[3];
same([.8, .25, .95, 1, 1], [$bar(4, 90), $bar(5, 90), $bar(19, 90), $bar(20, 90), $bar(21, 90)], 'the Diamond bar fills up to 20 Gold badges');
same([.5, .999, 1, 1], [fire(500)[4], fire(999)[4], fire(1000)[4], fire(1001)[4]], 'the Eternal bar fills up to 1000 days');
same(1, count_badges([['streak' => 7, 'best' => 90], ['streak' => 0, 'best' => 90]]), 'only running streaks give active badges');
same(['default'], array_keys(array_filter(AVATARS, fn($name) => strlen($name) > 10 || !is_file(__DIR__ . "/../dashboard/people/$name.svg"), ARRAY_FILTER_USE_KEY)), 'every person has a picture and a name the database can hold');
same([-1.0, 0.0, 6.0, 6.5, 22.0, 22.0], array_map(fn($days) => round(road_place($days, [...array_slice(FIRE_STOPS, 0, 7), 9, ...array_slice(FIRE_STOPS, 8)]), 2), [0, 1, 7, 8, 500, 900]), 'place on the fire road');
same([], array_diff(FIRES, FIRE_STOPS), 'every fire is on the fire road');
same([-1, 2, 4, 6, 19], array_map(fn($streaks) => medal_place(array_map(fn($streak) => ['streak' => $streak], $streaks)), [[], [1, 1, 3], [1, 1, 1, 1, 1], [9, 9, 1, 1, 1], array_fill(0, 6, 900)]), 'place on the medal road');
same([0, 1], record(9, 9), 'on the highest streak right now');
same([8, 0.2], record(2, 9), 'eight more days beat a highest of nine');
same('', long_time(27, '2026-12-25'), 'under a month only shows days');
same('1 month', long_time(30, '2026-12-25'), 'exactly a month');
same('3 months and 4 days', long_time(95, '2026-12-25'), 'months and days');
same('11 months and 29 days', long_time(364, '2026-12-25'), 'a day before a year');
same('1 year', long_time(365, '2026-12-25'), 'exactly a year');
same('1 year and 1 month', long_time(400, '2026-12-25'), 'years and months');

same(false, valid_day('2026-02-30', '2026-03-10'), 'impossible date refused');
same(false, valid_day('2026-03-11', '2026-03-10'), 'future refused');
same(true, valid_day('2026-03-10', '2026-03-10'), 'today accepted');

same(4, chart_top([]), 'an empty chart still has a scale');
same(8, chart_top([8.0, 2]), 'the highest value may touch the top line');
same(12, chart_top([8.1]), 'just above a line goes to the next one');
same(24, chart_top([2, 4, 24]), 'a full day fits in the chart');
