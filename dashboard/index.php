<?php
session_start();
if (!isset($_SESSION['userID'])) {
    header('Location: ../html/login.html');
    exit;
}

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES);
}

function icon($name) {
    return "<svg class=\"icon\" aria-hidden=\"true\"><use href=\"#$name\"/></svg>";
}

$first = $_SESSION['user']['FirstName'];
$name = trim($first . ' ' . $_SESSION['user']['LastName']);
$initial = mb_strtoupper(mb_substr($first, 0, 1));

// Sample data: replace with database queries when the backend is connected.
$stats = [
    ['Active habits', 5, 'blue', 'star'],
    ['Habits logged', 214, 'amber', 'check'],
    ['Day streak', 12, 'red', 'bolt'],
    ['Badges earned', 3, 'sky', 'trophy'],
];
$days = ['06' => 40, '07' => 60, '08' => 80, '09' => 80, '10' => 60, '11' => 60, '12' => 40, '13' => 60, '14' => 60, '15' => 100, '16' => 80, '17' => 100, '18' => 60];
$habits = [
    ['Fitness', 'Go for a 30 minute run', 'amber', true],
    ['Study', 'Read 10 pages', 'purple', true],
    ['Mindfulness', 'Meditate for 10 minutes', 'pink', false],
    ['Nutrition', 'Drink 2 litres of water', 'blue', true],
    ['Sleep', 'In bed by 11 pm', 'red', false],
];
$goals = [
    ['Fitness', '30 day running streak', 'Started 8 December', '6 January'],
    ['Study', 'Finish two books', 'Started 1 December', '31 December'],
    ['Sleep', 'Sleep 8 hours for a week', 'Started 20 December', '27 December'],
];
$tips = [
    ['Fitness', 'Lay out your running shoes the night before, so starting is easier.'],
    ['Study', 'Read at the same time every day. The time becomes your reminder.'],
    ['Sleep', 'Put your phone away 30 minutes before bed.'],
    ['Nutrition', 'Keep a full water bottle on your desk where you can see it.'],
    ['Mindfulness', 'Start with two minutes. A short session still counts.'],
];
$activity = [
    ['10 minutes ago', 'Completed', 'Read 10 pages', 'purple'],
    ['20 minutes ago', 'Logged water:', '1.5 litres', 'sky'],
    ['2 hours ago', 'Completed', 'Go for a 30 minute run', 'red'],
    ['Yesterday', 'Earned a badge:', 'Bronze, 7 days', 'green'],
    ['Yesterday', 'Logged mood:', 'Happy', 'amber'],
];
$wellbeing = [
    ['Mood', 'smile', '#7a3fc4', 'Happy', 'Today', 'Happy', 'This week'],
    ['Sleep', 'moon', '#3444d5', '7.5 h', 'Last night', '7.2 h', 'Average'],
    ['Water', 'drop', '#0077b5', '1.5 L', 'Today', '1.9 L', 'Average'],
    ['Steps', 'shoe', '#a90d1d', '6,240', 'Today', '7,105', 'Average'],
];
$messages = [
    ['Weekly summary is ready', 'Today, 9:00 am'],
    ['Welcome to Momentum+', 'Yesterday, 4:30 pm'],
];
$alerts = [
    ['You are on a 12 day streak', 'Today, 8:00 am'],
    ['Reminder: log your sleep', 'Today, 7:30 am'],
    ['You earned a Bronze badge', 'Yesterday, 6:15 pm'],
];
$done = count(array_filter(array_column($habits, 3)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Momentum+</title>
    <link rel="icon" href="logo.svg">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
    <noscript><style>#preloader { display: none !important; }</style></noscript>
</head>
<body>
<svg hidden>
    <symbol id="grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/></symbol>
    <symbol id="list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/></symbol>
    <symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 2v5M16 2v5"/></symbol>
    <symbol id="chart" viewBox="0 0 24 24"><path d="M4 21v-6M10 21V11M16 21v-8M22 21H2M3 9l6-5 5 4 7-6"/></symbol>
    <symbol id="trophy" viewBox="0 0 24 24"><path d="M7 3h10v7a5 5 0 0 1-10 0zM7 5H3c0 4 2 6 4 6M17 5h4c0 4-2 6-4 6M12 15v5M8 21h8"/></symbol>
    <symbol id="star" viewBox="0 0 24 24"><path d="m12 2 3 7 7 .6-5.300 4.700 1.600 7.200L12 17.600 5.700 21.500l1.600-7.200L2 9.600 9 9z"/></symbol>
    <symbol id="check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.500"/><path d="m8 12 3 3 5-6"/></symbol>
    <symbol id="bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 10-13h-7z"/></symbol>
    <symbol id="mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></symbol>
    <symbol id="bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 22h4"/></symbol>
    <symbol id="search" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></symbol>
    <symbol id="smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M7 14c2 4 8 4 10 0M9 9h.010M15 9h.010"/></symbol>
    <symbol id="moon" viewBox="0 0 24 24"><path d="M20 14A9 9 0 1 1 10 4a7 7 0 0 0 10 10z"/></symbol>
    <symbol id="drop" viewBox="0 0 24 24"><path d="M12 2s7 8 7 13a7 7 0 0 1-14 0c0-5 7-13 7-13z"/></symbol>
    <symbol id="shoe" viewBox="0 0 24 24"><path d="M3 7v11h18v-3c0-2-6-2-9-8-3 2-6 2-9 0zM3 14h18"/></symbol>
    <symbol id="logout" viewBox="0 0 24 24"><path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/></symbol>
</svg>

<div id="preloader" aria-hidden="true"><i></i><i></i><i></i></div>

<aside class="sidebar" id="sidebar">
    <a class="brand" href="./" aria-label="Momentum+"><img src="logo.svg" alt="" width="46" height="46"><span aria-hidden="true">omentum+</span></a>
    <button class="btn" type="button" data-open-dialog>+ New Habit</button>
    <nav aria-label="Main">
        <a href="./" aria-current="page"><?= icon('grid') ?>Dashboard</a>
        <?php foreach (['list' => 'My Habits', 'calendar' => 'Daily Log', 'chart' => 'Fitness', 'trophy' => 'Rewards'] as $icon => $label): ?>
        <span class="soon"><?= icon($icon) . $label ?><small>Soon</small></span>
        <?php endforeach ?>
    </nav>
</aside>

<div class="page">
    <header>
        <button class="menu" type="button" aria-label="Toggle menu" aria-controls="sidebar"><i></i><i></i><i></i></button>
        <h1 class="display">Dashboard</h1>
        <label class="search"><?= icon('search') ?><input type="search" id="search" placeholder="Search today's habits" aria-label="Search today's habits"></label>
        <?php foreach ([['Messages', 'mail', $messages], ['Notifications', 'bell', $alerts]] as [$label, $icon, $items]): ?>
        <details class="dropdown">
            <summary aria-label="<?= $label . ', ' . count($items) ?> new"><span class="round"><?= icon($icon) ?></span><span class="count-badge"><?= count($items) ?></span></summary>
            <div class="menu-panel">
                <h2><?= $label ?></h2>
                <?php foreach ($items as [$text, $time]): ?>
                <p><?= $text ?><small><?= $time ?></small></p>
                <?php endforeach ?>
            </div>
        </details>
        <?php endforeach ?>
        <details class="dropdown profile">
            <summary><span class="avatar"><?= e($initial) ?></span><span class="who"><b><?= e($name) ?></b><small>Active User</small></span></summary>
            <div class="menu-panel"><a href="../php/logout.php"><?= icon('logout') ?>Log out</a></div>
        </details>
    </header>

    <main>
        <p class="notice">You are seeing sample data. Your own habits will show here soon.</p>

        <?php foreach ($stats as [$label, $value, $color, $icon]): ?>
        <section class="card stat <?= $color ?>">
            <div><strong data-count><?= $value ?></strong><span><?= $label ?></span></div><?= icon($icon) ?>
        </section>
        <?php endforeach ?>

        <section class="card wide">
            <h2>Habits Completed</h2>
            <p class="headline"><b>71%</b><i class="up"></i> up from 64% last month</p>
            <div class="bars" role="img" aria-label="Habits completed each day from 6 to 18 December, between 40 and 100 percent">
                <?php foreach ($days as $day => $percent): ?>
                <div title="<?= $percent ?>%"><span><i style="height:<?= $percent ?>%"></i></span><?= $day ?></div>
                <?php endforeach ?>
            </div>
        </section>

        <section class="card half">
            <h2>Hours Slept</h2>
            <svg class="line" viewBox="0 0 300 190" role="img" aria-label="Average hours slept: August 6.5, September 7, October 6.5, November 7.5, December 7">
                <path class="gridlines" d="M10 10H290M10 50H290M10 90H290M10 130H290"/>
                <path class="curve" pathLength="1" d="M15 110C50 110 50 75 82 75S115 110 150 110S185 40 218 40S250 75 285 75"/>
                <text x="15" y="175">Aug</text><text x="82" y="175">Sep</text><text x="150" y="175">Oct</text><text x="218" y="175">Nov</text><text x="285" y="175">Dec</text>
            </svg>
        </section>

        <section class="card half center">
            <h2>Today's Target</h2>
            <div class="ring" id="ring" style="--value:<?= $done / count($habits) ?>">
                <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50"/><circle class="value" cx="60" cy="60" r="50" pathLength="1"/></svg>
                <b id="percent"><?= round(100 * $done / count($habits)) ?>%</b>
            </div>
            <p id="summary" aria-live="polite"><?= $done ?> of <?= count($habits) ?> habits done</p>
        </section>

        <div class="column wide">
            <div class="pair">
                <section class="card">
                    <div class="row"><h2>Activity Minutes</h2><b class="big">185</b></div>
                    <svg class="line spark" viewBox="0 0 300 60" preserveAspectRatio="none" aria-hidden="true"><path class="curve" pathLength="1" d="M0 45C30 45 30 20 60 20S90 40 120 40S150 10 180 10S210 35 240 35S270 15 300 15"/></svg>
                </section>
                <section class="card row">
                    <div class="ring small" style="--value:.4"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50"/><circle class="value" cx="60" cy="60" r="50" pathLength="1"/></svg><b>40%</b></div>
                    <p class="right"><b class="big">12 / 30</b><br>Days to Silver</p>
                </section>
            </div>
            <section class="card center">
                <span class="avatar large"><?= e($initial) ?></span>
                <h2><?= e($name) ?></h2>
                <p>Building momentum</p>
                <div class="facts"><p><b>12</b>Current streak</p><p><b>21</b>Best streak</p><p><b>3</b>Badges</p></div>
            </section>
            <section class="card">
                <h2>Recommendations</h2>
                <?php foreach ($tips as [$category, $text]): ?>
                <article class="tip"><span class="round"><?= icon('star') ?></span><div><h3><?= $category ?></h3><p><?= $text ?></p></div></article>
                <?php endforeach ?>
            </section>
        </div>

        <div class="column half">
            <section class="card">
                <h2>Upcoming Goals</h2>
                <?php foreach ($goals as [$category, $title, $started, $deadline]): ?>
                <article class="goal">
                    <span class="tag"><?= $category ?></span>
                    <h3><?= $title ?></h3>
                    <p><?= icon('calendar') . $started ?></p>
                    <div><span class="bolt"><?= icon('bolt') ?></span><p>Deadline<b><?= $deadline ?></b></p></div>
                </article>
                <?php endforeach ?>
            </section>
            <section class="card">
                <h2>Recent Activity</h2>
                <ol class="timeline" tabindex="0" aria-label="Recent activity">
                    <?php foreach ($activity as [$time, $text, $detail, $color]): ?>
                    <li class="<?= $color ?>"><small><?= $time ?></small><?= $text ?> <b><?= $detail ?></b></li>
                    <?php endforeach ?>
                </ol>
            </section>
        </div>

        <div class="column half">
            <section>
                <div class="todo-head"><div><h2>Today's Habits</h2><p>Tick them off as you go</p></div><button type="button" aria-label="Add a habit" data-open-dialog>+</button></div>
                <ul id="habits">
                    <?php foreach ($habits as [$category, $title, $color, $checked]): ?>
                    <li class="habit <?= $color ?>"><label><span><small><?= $category ?></small><?= $title ?></span><input type="checkbox" <?= $checked ? 'checked' : '' ?>></label></li>
                    <?php endforeach ?>
                </ul>
            </section>
            <section class="card center badge">
                <?= icon('trophy') ?>
                <h2>Bronze badge</h2>
                <p>You kept a habit for 7 days. Reach 30 days for Silver.</p>
            </section>
        </div>

        <?php foreach ($wellbeing as [$label, $icon, $color, $now, $when, $average, $period]): ?>
        <section class="card metric">
            <h2 style="background:<?= $color ?>"><?= icon($icon) . $label ?></h2>
            <p><b><?= $now ?></b><?= $when ?></p><p><b><?= $average ?></b><?= $period ?></p>
        </section>
        <?php endforeach ?>
    </main>
    <footer>Designed by <a href="https://github.com/Faryaan-Khan">Faryaan Khan</a> 2026</footer>
</div>

<dialog id="new-habit" aria-labelledby="new-habit-title">
    <form method="dialog">
        <h2 id="new-habit-title">New Habit</h2>
        <label>Habit name<input name="title" required maxlength="100"></label>
        <label>Category<select name="category"><option>Fitness<option>Study<option>Sleep<option>Nutrition<option>Mindfulness</select></label>
        <p>Preview only: this habit disappears when you reload the page.</p>
        <div class="row"><button class="btn" type="button" data-close-dialog>Cancel</button><button class="btn" type="submit">Create</button></div>
    </form>
</dialog>
</body>
</html>
