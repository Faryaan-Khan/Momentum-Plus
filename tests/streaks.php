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
same([0, 0], streaks([], '2026-03-10'), 'no logs');
same([2, 2], streaks($log('2026-02-28', '2026-03-01'), '2026-03-02'), 'open today keeps the streak, across months');
same([0, 2], streaks($log('2026-02-28', '2026-03-01'), '2026-03-03'), 'a missed day ends the streak');
same([2, 2], streaks($log('2026-03-01', '2026-03-03') + ['2026-03-02' => 'skipped'], '2026-03-03'), 'a skipped day keeps the streak');

$habit = fn($log) => ['CreatedOn' => '2026-03-02', 'log' => $log];
same([1, 2], day_score([$habit($log('2026-03-02')), $habit([])], '2026-03-02'), 'one of two done');
same([0, 0], day_score([$habit([])], '2026-03-01'), 'not due before it was created');
same(null, percent([$habit(['2026-03-02' => 'skipped'])], ['2026-03-02']), 'skipped is not due');

same(['Bronze', 7, 1], next_badge(['streak' => 6, 'best' => 6]), 'one day to Bronze');
same(['Silver', 30, 23], next_badge(['streak' => 7, 'best' => 7]), 'Bronze earned at 7');
same(null, next_badge(['streak' => 0, 'best' => 90]), 'every badge earned');

same(false, valid_day('2026-02-30', '2026-03-10'), 'impossible date refused');
same(false, valid_day('2026-03-11', '2026-03-10'), 'future refused');
same(true, valid_day('2026-03-10', '2026-03-10'), 'today accepted');
