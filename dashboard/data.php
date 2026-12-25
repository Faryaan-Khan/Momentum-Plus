<?php
// Functions only, so tests can load this file without a database.

const BADGES = ['Bronze' => 7, 'Silver' => 30, 'Gold' => 90];
const CATEGORIES = ['Fitness' => 'amber', 'Study' => 'purple', 'Sleep' => 'red', 'Nutrition' => 'blue', 'Mindfulness' => 'pink', 'Productivity' => 'green'];
const MOODS = [1 => ['😞', 'Awful'], ['😕', 'Bad'], ['😐', 'Okay'], ['🙂', 'Good'], ['😄', 'Great']];
const STARTERS = ['Drink 2 litres of water' => 'Nutrition', 'Read 10 pages' => 'Study', 'Walk for 30 minutes' => 'Fitness', 'In bed by 11 pm' => 'Sleep', 'Meditate for 10 minutes' => 'Mindfulness', 'Plan tomorrow' => 'Productivity'];
const TIPS = [
    'Fitness' => ['Lay out your shoes the night before, so starting is easier.', 'On a low day, do five minutes. It still counts.'],
    'Study' => ['Study at the same time every day. The time becomes your reminder.', 'Put your phone in another room while you study.'],
    'Sleep' => ['Put your phone away 30 minutes before bed.', 'Get up at the same time every day, even on weekends.'],
    'Nutrition' => ['Keep a full water bottle where you can see it.', 'Prepare tomorrow\'s food tonight.'],
    'Mindfulness' => ['Start with two minutes. A short session still counts.', 'Do it right after something you already do, like brushing your teeth.'],
    'Productivity' => ['Pick one thing that must get done today, and do it first.', 'Work for 25 minutes, then take a 5 minute break.'],
];

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES);
}

function icon($name) {
    return "<svg class=\"icon\" aria-hidden=\"true\"><use href=\"#icon-$name\"/></svg>";
}

// Clicking an element with this attribute sends the values to save.php
function saves(array $values) {
    return 'data-save="' . e(json_encode($values)) . '"';
}

function add_days($day, $days) {
    return date('Y-m-d', strtotime("$day $days days"));
}

function valid_day($day, $today) {
    $date = DateTime::createFromFormat('!Y-m-d', (string) $day);
    return $date && $date->format('Y-m-d') === $day && $day >= '2000-01-01' && $day <= $today;
}

function day_name($day, $today) {
    return match ($day) {
        $today => 'Today',
        add_days($today, -1) => 'Yesterday',
        default => date('j F', strtotime($day)),
    };
}

// Skipped days do not break a streak, and today still has time to be done.
function streaks(array $log, $today) {
    $run = $best = 0;
    for ($day = $log ? min(array_keys($log)) : $today; $day <= $today; $day = add_days($day, 1)) {
        $status = $log[$day] ?? null;
        if ($status === 'done') {
            $best = max($best, ++$run);
        } elseif (!$status && $day !== $today) {
            $run = 0;
        }
    }
    return [$run, $best];
}

// [done, due] for one day. Skipped habits and habits that did not exist yet are not due.
function day_score(array $habits, $day) {
    $done = $due = 0;
    foreach ($habits as $habit) {
        $status = $habit['log'][$day] ?? null;
        $done += $status === 'done';
        $due += $status === 'done' || (!$status && $habit['CreatedOn'] <= $day);
    }
    return [$done, $due];
}

function percent(array $habits, array $days) {
    $scores = array_map(fn($day) => day_score($habits, $day), $days);
    $due = array_sum(array_column($scores, 1));
    return $due ? (int) round(100 * array_sum(array_column($scores, 0)) / $due) : null;
}

// The first badge this habit has not earned: [name, days needed, days to go]
function next_badge(array $habit) {
    foreach (BADGES as $name => $days) {
        if ($habit['best'] < $days) {
            return [$name, $days, $days - $habit['streak']];
        }
    }
    return null;
}

function last_days($today, $count) {
    return array_map(fn($ago) => add_days($today, -$ago), range($count - 1, 0));
}

function curve(array $points) {
    $path = '';
    foreach ($points as $i => [$x, $y]) {
        $middle = $i ? ($points[$i - 1][0] + $x) / 2 : 0;
        $path .= $i ? "C$middle {$points[$i - 1][1]} $middle $y $x $y" : "M$x $y";
    }
    return $path;
}

function query($sql, ...$values) {
    global $conn;
    return $conn->execute_query($sql, $values);
}

// shortcut: loads every log of this user on each page, fine for years of use by one person
function load_habits($userID, $today) {
    $habits = [];
    foreach (query('SELECT * FROM Habits WHERE UserID = ? ORDER BY HabitID', $userID) as $habit) {
        $habits[$habit['HabitID']] = $habit + ['log' => []];
    }
    foreach (query('SELECT l.* FROM HabitLogs l JOIN Habits h USING (HabitID) WHERE h.UserID = ? ORDER BY l.Day', $userID) as $log) {
        $habits[$log['HabitID']]['log'][$log['Day']] = $log['Status'];
    }
    foreach ($habits as &$habit) {
        [$habit['streak'], $habit['best']] = streaks($habit['log'], $today);
    }
    return $habits;
}

function load_days($userID, $from) {
    return array_column(query('SELECT * FROM DayLogs WHERE UserID = ? AND Day >= ?', $userID, $from)->fetch_all(MYSQLI_ASSOC), null, 'Day');
}

function load_activities($userID, $from) {
    return query('SELECT * FROM Activities WHERE UserID = ? AND Day >= ? ORDER BY Day DESC, ActivityID DESC', $userID, $from)->fetch_all(MYSQLI_ASSOC);
}

function minutes_per_day(array $activities) {
    $minutes = [];
    foreach ($activities as $activity) {
        $minutes[$activity['Day']] = ($minutes[$activity['Day']] ?? 0) + $activity['Minutes'];
    }
    return $minutes;
}

function count_badges(array $habits) {
    return array_sum(array_map(fn($habit) => count(array_filter(BADGES, fn($days) => $habit['best'] >= $days)), $habits));
}
