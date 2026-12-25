<?php
// Expects start.php, $title and $habits
$name = trim($user['FirstName'] . ' ' . $user['LastName']);
$pages = ['./' => ['grid', 'Dashboard'], 'habits.php' => ['list', 'My Habits'], 'log.php' => ['calendar', 'Daily Log'], 'fitness.php' => ['chart', 'Fitness'], 'rewards.php' => ['trophy', 'Rewards']];
[$openNotes, $pastNotes] = notifications($habits, $today);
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
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 22h4"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></symbol>
    <symbol id="icon-smile" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M7 14c2 4 8 4 10 0M9 9h.010M15 9h.010"/></symbol>
    <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20 14A9 9 0 1 1 10 4a7 7 0 0 0 10 10z"/></symbol>
    <symbol id="icon-drop" viewBox="0 0 24 24"><path d="M12 2s7 8 7 13a7 7 0 0 1-14 0c0-5 7-13 7-13z"/></symbol>
    <symbol id="icon-shoe" viewBox="0 0 24 24"><path d="M3 7v11h18v-3c0-2-6-2-9-8-3 2-6 2-9 0zM3 14h18"/></symbol>
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/></symbol>
    <symbol id="face-boy" viewBox="0 0 64 64">
        <path d="M0 0h64v64H0z" fill="#ffb84d"/><path d="M9 66c0-13 10-19 23-19s23 6 23 19z" fill="#4906a0"/><path d="M27 38h10v9a5 5 0 0 1-10 0z" fill="#e6ab84"/>
        <circle cx="19.500" cy="29" r="3" fill="#f0bd98"/><circle cx="44.500" cy="29" r="3" fill="#f0bd98"/><path d="M20 24c0-8 5-12 12-12s12 4 12 12v5c0 8-6 14-12 14s-12-6-12-14z" fill="#f7cda9"/>
        <path d="M18 27c-2-12 5-19 15-19 9 0 15 7 13 19-2-2-3-5-3-8-7 2-14 1-19-2-3 2-4 6-6 10z" fill="#2d2340"/><circle cx="27" cy="29" r="1.600" fill="#2d2340"/><circle cx="37" cy="29" r="1.600" fill="#2d2340"/>
        <path d="M28 35.500c2 2.500 6 2.500 8 0" fill="none" stroke="#b5654a" stroke-width="1.600" stroke-linecap="round"/>
    </symbol>
    <symbol id="face-girl" viewBox="0 0 64 64">
        <path d="M0 0h64v64H0z" fill="#cdb0ff"/><path d="M15 50c-3-12-2-42 17-42s20 30 17 42c-8 4-26 4-34 0z" fill="#4a2a22"/><path d="M9 66c0-13 10-18 23-18s23 5 23 18z" fill="#bc00ff"/><path d="M27 38h10v9a5 5 0 0 1-10 0z" fill="#e6ab84"/>
        <path d="M20 25c0-8 5-12 12-12s12 4 12 12v4c0 8-6 14-12 14s-12-6-12-14z" fill="#f7cda9"/><path d="M19 29c-1-11 4-18 13-18s14 7 13 18c-3-3-5-6-6-10-5 4-13 5-17 4-1 2-2 4-3 6z" fill="#4a2a22"/>
        <circle cx="27" cy="29.500" r="1.600" fill="#2d2340"/><circle cx="37" cy="29.500" r="1.600" fill="#2d2340"/><path d="M28 35.500c2 2.500 6 2.500 8 0" fill="none" stroke="#b5485a" stroke-width="1.600" stroke-linecap="round"/>
    </symbol>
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
        <details class="dropdown" id="bell-menu" data-live>
            <summary aria-label="Notifications, <?= count($openNotes) ?> to do"><span class="round"><?= icon('bell') ?></span><?php if ($openNotes): ?><span class="count-badge"><?= count($openNotes) ?></span><?php endif ?></summary>
            <div class="menu-panel">
                <h2>Notifications</h2>
                <?php foreach (array_slice([...$openNotes, ...$pastNotes], 0, 4) as $note) echo note($note) ?>
                <?php if (!$openNotes && !$pastNotes): ?><p>All done for today.</p><?php endif ?>
                <a class="see-all" href="notifications.php">See all notifications</a>
            </div>
        </details>
        <details class="dropdown profile" id="profile-menu" data-live>
            <summary><?= avatar($user) ?><span class="who"><b><?= e($name) ?></b><small>Active User</small></span></summary>
            <div class="menu-panel">
                <a href="profile.php"><?= icon('user') ?>Profile</a>
                <a href="notifications.php"><?= icon('bell') ?>Notifications</a>
                <a href="../php/logout.php"><?= icon('logout') ?>Log out</a>
            </div>
        </details>
        </div>
    </header>

    <main id="main" data-live>
