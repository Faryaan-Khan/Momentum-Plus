<?php
// Expects start.php, $title and $habits
$user = $_SESSION['user'];
$name = trim($user['FirstName'] . ' ' . $user['LastName']);
$initial = mb_strtoupper(mb_substr($user['FirstName'], 0, 1));
$pages = ['./' => ['grid', 'Dashboard'], 'habits.php' => ['list', 'My Habits'], 'log.php' => ['calendar', 'Daily Log'], 'fitness.php' => ['chart', 'Fitness'], 'rewards.php' => ['trophy', 'Rewards']];

$alerts = [];
foreach ($habits as $habit) {
    if (!isset($habit['log'][$today])) {
        $alerts[] = [$habit['Name'], $habit['streak'] ? "Keep your {$habit['streak']} day streak" : 'Not done yet today'];
    }
}
$weekScore = percent($habits, last_days($today, 7));
$messages = $weekScore === null
    ? [['Welcome to Momentum+', 'Add your first habit to begin.']]
    : [["You completed $weekScore% of your habits", 'Last 7 days']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> | Momentum+</title>
    <script>
        const zone = 'tz=' + Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (!document.cookie.split('; ').includes(zone)) {
            document.cookie = zone + '; path=/; max-age=31536000; samesite=lax';
            if (document.cookie.includes(zone)) location.reload();
        }
    </script>
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
    <noscript><style>#preloader { display: none !important; }</style></noscript>
</head>
<body>
<svg hidden>
    <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/></symbol>
    <symbol id="icon-list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 2v5M16 2v5"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 21v-6M10 21V11M16 21v-8M22 21H2M3 9l6-5 5 4 7-6"/></symbol>
    <symbol id="icon-trophy" viewBox="0 0 24 24"><path d="M7 3h10v7a5 5 0 0 1-10 0zM7 5H3c0 4 2 6 4 6M17 5h4c0 4-2 6-4 6M12 15v5M8 21h8"/></symbol>
    <symbol id="icon-star" viewBox="0 0 24 24"><path d="m12 2 3 7 7 .6-5.300 4.700 1.600 7.200L12 17.600 5.700 21.500l1.600-7.200L2 9.600 9 9z"/></symbol>
    <symbol id="icon-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.500"/><path d="m8 12 3 3 5-6"/></symbol>
    <symbol id="icon-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 10-13h-7z"/></symbol>
    <symbol id="icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/></symbol>
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 22h4"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></symbol>
    <symbol id="icon-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M7 14c2 4 8 4 10 0M9 9h.010M15 9h.010"/></symbol>
    <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20 14A9 9 0 1 1 10 4a7 7 0 0 0 10 10z"/></symbol>
    <symbol id="icon-drop" viewBox="0 0 24 24"><path d="M12 2s7 8 7 13a7 7 0 0 1-14 0c0-5 7-13 7-13z"/></symbol>
    <symbol id="icon-shoe" viewBox="0 0 24 24"><path d="M3 7v11h18v-3c0-2-6-2-9-8-3 2-6 2-9 0zM3 14h18"/></symbol>
    <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/></symbol>
</svg>

<div id="preloader" aria-hidden="true"><i></i><i></i><i></i></div>

<aside class="sidebar" id="sidebar">
    <a class="brand" href="./" aria-label="Momentum+"><img src="logo.png" alt="" width="60" height="60"><span aria-hidden="true">omentum+</span></a>
    <button class="btn" type="button" data-habit="{}">+ New Habit</button>
    <nav aria-label="Main">
        <?php foreach ($pages as $link => [$icon, $label]): ?>
        <a href="<?= $link ?>" <?= $label === $title ? 'aria-current="page"' : '' ?>><?= icon($icon) . $label ?></a>
        <?php endforeach ?>
    </nav>
</aside>

<div class="page">
    <header>
        <div class="side">
            <button class="menu" type="button" aria-label="Toggle menu" aria-controls="sidebar"><i></i><i></i><i></i></button>
            <h1 class="display"><?= $title ?></h1>
        </div>
        <label class="search"><?= icon('search') ?><input type="search" id="search" placeholder="Search this page" aria-label="Search this page"></label>
        <div class="side">
        <?php foreach ([['Messages', 'mail', $messages], ['Reminders', 'bell', $alerts]] as [$label, $icon, $items]): ?>
        <details class="dropdown" id="<?= $icon ?>-menu" data-live>
            <summary aria-label="<?= $label . ', ' . count($items) ?>"><span class="round"><?= icon($icon) ?></span><?php if ($items): ?><span class="count-badge"><?= count($items) ?></span><?php endif ?></summary>
            <div class="menu-panel">
                <h2><?= $label ?></h2>
                <?php foreach ($items as [$text, $detail]): ?>
                <p><?= e($text) ?><small><?= $detail ?></small></p>
                <?php endforeach ?>
                <?php if (!$items): ?><p>Nothing left for today.</p><?php endif ?>
            </div>
        </details>
        <?php endforeach ?>
        <details class="dropdown profile">
            <summary><span class="avatar"><?= e($initial) ?></span><span class="who"><b><?= e($name) ?></b><small>Active User</small></span></summary>
            <div class="menu-panel"><a href="../php/logout.php"><?= icon('logout') ?>Log out</a></div>
        </details>
        </div>
    </header>

    <main id="main" data-live>
