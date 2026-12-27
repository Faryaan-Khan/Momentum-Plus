<?php
// Functions only, so tests can load this file without a database.

const BADGES = ['Bronze' => 7, 'Silver' => 30, 'Gold' => 90];
// Profile medal => what it takes 5 of. Only streaks still running count, and a habit gives each badge once
const MEDALS = ['Bronze' => 'habit', 'Silver' => 'Bronze badge', 'Gold' => 'Silver badge', 'Diamond' => 'Gold badge'];
const MEDAL_NEEDS = 5;
// After the highest medal and fire, their bars keep filling up to here
const GOLD_MAX = 20;
const STREAK_MAX = 1000;
// Fire next to the streak => days in a row it needs. The gaps grow, so every new fire is an event
// The stops on the fire road. Every fire is one of them
// Active minutes a week that health experts advise for adults
const WEEK_MINUTES = 150;
const FIRE_STOPS = [1, 2, 3, 4, 5, 6, 7, 10, 14, 21, 30, 45, 60, 80, 100, 150, 200, 250, 300, 350, 400, 450, 500];
const FIRES = ['Spark' => 1, 'Flame' => 7, 'Blaze' => 30, 'Inferno' => 100, 'Nova' => 250, 'Eternal' => 500];
// Habits can be ticked today and this many days back. Below 7, or Bronze could be earned in one go
const LATE_DAYS = 3;
// More than anyone needs. It stops one account from filling the database
const MOST_HABITS = 100;
// Category => its class in style.css, which holds its colours and photo. The photos are CC0, from stocksnap.io
const CATEGORIES = ['Fitness' => 'fitness', 'Study' => 'study', 'Sleep' => 'sleep', 'Nutrition' => 'nutrition', 'Mindfulness' => 'mindfulness', 'Productivity' => 'productivity'];
// The small pictures in Recent Activity and the notifications. An exercise that is not here gets a heart
const CATEGORY_ICONS = ['Fitness' => 'weights', 'Study' => 'book', 'Sleep' => 'moon', 'Nutrition' => 'food', 'Mindfulness' => 'lotus', 'Productivity' => 'tasks'];
const EXERCISE_ICONS = ['running' => ['coral', 'run'], 'walking' => ['clay', 'walk'], 'cycling' => ['teal', 'cycle'], 'swimming' => ['sky', 'swim'], 'yoga' => ['iris', 'yoga'], 'gym' => ['slate', 'kettlebell'], 'football' => ['lime', 'ball']];
const MOODS = [1 => 'Awful', 'Bad', 'Okay', 'Good', 'Great'];
// The most a day can hold, and how many decimals the database keeps
const DAY_LIMITS = ['SleepHours' => [24, 1, 'hours of sleep'], 'WaterLitres' => [10, 2, 'litres of water'], 'Steps' => [60000, 0, 'steps']];
const GENDERS = ['Female', 'Male', 'Other'];
// Saved name => label. Everyone but Simple has a picture in people/
const AVATARS = ['default' => 'Simple', 'boy' => 'Leo', 'girl' => 'Mia', 'omar' => 'Omar', 'amara' => 'Amara', 'kenji' => 'Kenji', 'sofia' => 'Sofia', 'walter' => 'Walter', 'rose' => 'Rose', 'bruno' => 'Bruno', 'priya' => 'Priya', 'finn' => 'Finn', 'layla' => 'Layla', 'diego' => 'Diego', 'grace' => 'Grace', 'zoe' => 'Zoe', 'nora' => 'Nora'];
const PHOTO_SIZE = 256;
// The first idea of each category is also a starter on the dashboard
const IDEAS = [
    'Fitness' => ['Walk for 30 minutes', 'Go for a run', 'Swim twice a week'],
    'Study' => ['Read 10 pages', 'Review my notes', 'Practise a language'],
    'Sleep' => ['In bed by 11 pm', 'No phone in bed', 'Up at 7 am'],
    'Nutrition' => ['Drink 2 litres of water', 'Eat two fruits', 'Cook at home'],
    'Mindfulness' => ['Meditate for 10 minutes', 'Write in my journal', 'Yoga before breakfast'],
    'Productivity' => ['Plan tomorrow', 'Clear my inbox', 'One hour of deep work'],
];
// Icon => the words in a habit's name that pick it. script.js uses them too, so only what PHP and JavaScript both know
const HABIT_WORDS = ['drop' => 'water|drink|lit(re|er)', 'walk' => 'walk|steps', 'run' => '\\brun|\\bjog', 'swim' => 'swim', 'cycle' => 'cycl|bike', 'yoga' => 'yoga|stretch', 'ball' => 'football'];

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES);
}

function icon($name) {
    return "<svg class=\"icon\" aria-hidden=\"true\"><use href=\"#icon-$name\"/></svg>";
}

// The round emblem of a habit
function gem($name) {
    return '<span class="gem">' . icon($name) . '</span>';
}

function habit_icon($name, $category) {
    foreach (HABIT_WORDS as $icon => $words) {
        if (preg_match("/$words/i", $name)) {
            return $icon;
        }
    }
    return CATEGORY_ICONS[$category];
}

function avatar(array $user, $choice = null, $class = '') {
    $choice ??= $user['Avatar'];
    $picture = match ($choice) {
        'photo' => "<img src=\"photo.php?v={$user['PhotoVersion']}\" alt=\"\">",
        'default' => icon('user'),
        default => "<img src=\"people/$choice.svg\" alt=\"\">",
    };
    return "<span class=\"avatar $class\">$picture</span>";
}

function note(array $note) {
    [$icon, $color, $text, $detail, $link] = $note;
    return "<a class=\"note $color\" href=\"$link\">" . icon($icon) . '<span>' . e($text) . '<small>' . e($detail) . '</small></span></a>';
}

// The address of a style or script changes when the file does, so browsers can keep it for good
function fresh($file) {
    return "$file?v=" . filemtime(__DIR__ . "/$file");
}

// Clicking an element with this attribute sends the values to save.php
function saves(array $values) {
    return 'data-save="' . e(json_encode($values)) . '"';
}

function add_days($day, $days) {
    return date('Y-m-d', strtotime("$day $days days"));
}

function valid_day($day, $today, $from = '2000-01-01') {
    $date = is_string($day) && !str_contains($day, "\0") ? DateTime::createFromFormat('!Y-m-d', $day) : false;
    return $date && $date->format('Y-m-d') === $day && $day >= $from && $day <= $today;
}

// Says what is wrong with a mood, sleep, water or steps value; an empty one clears it
function day_problem($field, $value) {
    if ($field === 'Mood') {
        return $value === '' || (is_string($value) && preg_match('/^[1-5]$/D', $value)) ? '' : 'Pick one of the five moods.';
    }
    if (!isset(DAY_LIMITS[$field])) {
        return 'That did not save. Please try again.';
    }
    [$max, $decimals, $unit] = DAY_LIMITS[$field];
    $number = $decimals ? "/^\d+(\.\d{1,$decimals})?$/D" : '/^\d+$/D';
    return $value === '' || (is_string($value) && preg_match($number, $value) && $value <= $max) ? '' : 'Enter 0 to ' . number_format($max) . " $unit.";
}

function day_name($day, $today) {
    return match ($day) {
        $today => 'Today',
        add_days($today, -1) => 'Yesterday',
        default => date('j F', strtotime($day)),
    };
}

// [streak now, best streak, day each badge was earned]
// Skipped days do not break a streak, and today still has time to be done.
function streaks(array $log, $today) {
    $run = $best = 0;
    $earned = [];
    // Counted in UTC seconds, which is much faster than working with dates. This runs for every day of every habit
    $last = strtotime("$today UTC");
    for ($time = $log ? strtotime(min(array_keys($log)) . ' UTC') : $last; $time <= $last; $time += 86400) {
        $day = gmdate('Y-m-d', $time);
        $status = $log[$day] ?? null;
        if ($status === 'done') {
            $best = max($best, ++$run);
            if ($badge = array_search($run, BADGES)) {
                $earned[$badge] ??= $day;
            }
        } elseif (!$status && $day !== $today) {
            $run = 0;
        }
    }
    return [$run, $best, $earned];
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
    $done = array_sum(array_column($scores, 0));
    // 100% only when everything is done, so 99.9% stays 99%
    return $due ? ($done < $due ? min(99, (int) round(100 * $done / $due)) : 100) : null;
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

// [things to do now, what happened before], worked out from the habits, so nothing extra is stored
function notifications(array $habits, $today) {
    if (!$habits) {
        return [[['star', 'purple', 'Welcome to Momentum+', 'Add your first habit to begin.', './']], []];
    }
    $yesterday = add_days($today, -1);
    $open = $past = [];
    $missed = 0;
    foreach ($habits as $habit) {
        if (!isset($habit['log'][$today])) {
            $next = next_badge($habit);
            $detail = match (true) {
                $next && $next[2] === 1 => "Do it today to earn $next[0]",
                $habit['streak'] > 0 => "Keep your {$habit['streak']} day streak",
                default => 'Not done yet today',
            };
            $open[] = [CATEGORY_ICONS[$habit['Category']], CATEGORIES[$habit['Category']], $habit['Name'], $detail, './'];
        }
        $missed += $habit['CreatedOn'] <= $yesterday && !isset($habit['log'][$yesterday]);
        foreach ($habit['earned'] as $badge => $day) {
            $past[] = [$day, ['trophy', 'amber', "You earned $badge", "{$habit['Name']}, " . day_name($day, $today), 'rewards.php']];
        }
    }
    if ($missed) {
        $open[] = ['calendar', 'red', 'Yesterday is not complete', "Tick or skip $missed " . ($missed === 1 ? 'habit' : 'habits'), "./?day=$yesterday"];
    }
    $monday = date('Y-m-d', strtotime('monday this week', strtotime($today)));
    foreach ([0, -7, -14, -21] as $ago) {
        $day = add_days($monday, $ago);
        $score = percent($habits, last_days(add_days($day, -1), 7));
        if ($score !== null) {
            $past[] = [$day, ['chart', 'blue', "You completed $score% of your habits", 'Week of ' . date('j F', strtotime("$day -7 days")), 'log.php']];
        }
    }
    usort($past, fn($a, $b) => $b[0] <=> $a[0]);
    return [$open, array_column($past, 1)];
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

// The top of a chart's scale: the first multiple of 4 steps that fits every value, so its five lines are whole steps
function chart_top(array $values, $step = 1) {
    return 4 * $step * max(1, (int) ceil(max([0, ...$values]) / 4 / $step));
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
        [$habit['streak'], $habit['best'], $habit['earned']] = streaks($habit['log'], $today);
    }
    return $habits;
}

// The habits done most in the 30 days before this day come first. The day itself does not count,
// so nothing moves while you are ticking
function often_first(array $habits, $day) {
    $before = array_flip(last_days(add_days($day, -1), 30));
    $times = array_map(fn($habit) => count(array_keys(array_intersect_key($habit['log'], $before), 'done')), $habits);
    uksort($habits, fn($a, $b) => $times[$b] <=> $times[$a]);
    return $habits;
}

function load_days($userID, $from) {
    return array_column(query('SELECT * FROM DayLogs WHERE UserID = ? AND Day >= ?', $userID, $from)->fetch_all(MYSQLI_ASSOC), null, 'Day');
}

function load_activities($userID, $from) {
    return query('SELECT * FROM Activities WHERE UserID = ? AND Day >= ? ORDER BY Day DESC, ActivityID DESC', $userID, $from)->fetch_all(MYSQLI_ASSOC);
}

// Every activity they ever logged, then the usual ones. What they logged most since $from comes first,
// and the latest when that is equal. Gym and gym are the same
function activity_names($userID, $from) {
    $own = query('SELECT Name FROM Activities WHERE UserID = ? GROUP BY Name ORDER BY SUM(Day >= ?) DESC, MAX(ActivityID) DESC', $userID, $from)->fetch_all();
    $names = [];
    foreach ([...array_column($own, 0), ...array_map('ucfirst', array_keys(EXERCISE_ICONS))] as $name) $names += [mb_strtolower($name) => $name];
    return $names;
}

// How long each activity usually takes: the minutes logged most, or the latest when that is equal. Expects the latest first
function usual_minutes(array $activities) {
    $times = [];
    foreach ($activities as $activity) $times[mb_strtolower($activity['Name'])][] = $activity['Minutes'];
    return array_map(function ($minutes) {
        $counts = array_count_values($minutes);
        return array_search(max($counts), $counts);
    }, $times);
}

function minutes_per_day(array $activities) {
    $minutes = [];
    foreach ($activities as $activity) {
        $minutes[$activity['Day']] = ($minutes[$activity['Day']] ?? 0) + $activity['Minutes'];
    }
    return $minutes;
}

// [medal now, next medal, what is still needed for it, how full its bar is from 0 to 1]
function medal(array $habits) {
    $now = null;
    $counts = medal_counts($habits);
    foreach (MEDALS as $name => $unit) {
        $count = $counts[$name];
        $left = MEDAL_NEEDS - $count;
        if ($left > 0) {
            return [$now, $name, "$left more $unit" . ($left === 1 ? '' : 's') . " for $name", $count / MEDAL_NEEDS];
        }
        $now = $name;
    }
    return [$now, null, '', min(1, $count / GOLD_MAX)];
}

// How many habits or badges count for each medal
function medal_counts(array $habits) {
    return array_map(fn($unit) => count(array_filter($habits, fn($habit) => $habit['streak'] >= (BADGES[strtok($unit, ' ')] ?? 1))), MEDALS);
}

// Where someone is on a road: -1 before the first stop, 0 on it, 1.5 halfway from the second to the third
function road_place($value, array $stops) {
    foreach ($stops as $i => $stop) {
        if ($value < $stop) {
            $last = $stops[$i - 1] ?? 0;
            return $i - 1 + ($value - $last) / ($stop - $last);
        }
    }
    return count($stops) - 1;
}

// The medal road has MEDAL_NEEDS stops for each medal
function medal_place(array $habits) {
    $place = -1;
    foreach (medal_counts($habits) as $count) {
        $place += min($count, MEDAL_NEEDS);
        if ($count < MEDAL_NEEDS) break;
    }
    return $place;
}

// [level from 0 to 6, name of the fire, name of the next one, days to go, how full its bar is from 0 to 1]
function fire($streak) {
    $level = count(array_filter(FIRES, fn($days) => $streak >= $days));
    $names = array_keys(FIRES);
    $next = $names[$level] ?? null;
    return [$level, $names[$level - 1] ?? null, $next, $next ? FIRES[$next] - $streak : 0, min(1, $streak / ($next ? FIRES[$next] : STREAK_MAX))];
}

// [days to go to beat the highest streak, 0 while it is the running one, and how full its bar is from 0 to 1]
function record($streak, $best) {
    return $streak >= $best ? [0, 1] : [$best + 1 - $streak, $streak / ($best + 1)];
}

// "3 months and 4 days", or "1 year and 2 months". Empty below a month
function long_time($days, $today) {
    $time = date_diff(date_create(add_days($today, -$days)), date_create($today));
    $parts = $time->y ? ['year' => $time->y, 'month' => $time->m] : ['month' => $time->m, 'day' => $time->d];
    if (!reset($parts)) return '';
    $parts = array_filter($parts);
    return implode(' and ', array_map(fn($unit, $count) => "$count $unit" . ($count === 1 ? '' : 's'), array_keys($parts), $parts));
}

// Active badges: the ones whose streak is still running
function count_badges(array $habits) {
    return array_sum(array_map(fn($habit) => count(array_filter(BADGES, fn($days) => $habit['streak'] >= $days)), $habits));
}
