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
    <script src="blossom.js" defer></script>
    <script src="script.js" defer></script>
    <script src="fire.js" defer></script>
    <noscript><style>#preloader { display: none !important; }</style></noscript>
</head>
<body>
<?php if (isset($road)): // The journeys start with the side menu closed. On phones it always does ?>
<script>if (matchMedia('(min-width: 901px)').matches) document.body.classList.add('toggled');</script>
<?php endif ?>
<svg hidden>
    <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/></symbol>
    <symbol id="icon-list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 2v5M16 2v5"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 21v-6M10 21V11M16 21v-8M22 21H2M3 9l6-5 5 4 7-6"/></symbol>
    <symbol id="icon-trophy" viewBox="0 0 24 24"><path d="M7 3h10v7a5 5 0 0 1-10 0zM7 5H3c0 4 2 6 4 6M17 5h4c0 4-2 6-4 6M12 15v5M8 21h8"/></symbol>
    <symbol id="icon-star" viewBox="0 0 24 24"><path d="m12 2 3 7 7 .6-5.300 4.700 1.600 7.200L12 17.600 5.700 21.500l1.600-7.200L2 9.600 9 9z"/></symbol>
    <symbol id="icon-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.500"/><path d="m8 12 3 3 5-6"/></symbol>
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 22h4"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></symbol>
    <symbol id="icon-mood-1" viewBox="0 0 24 24"><path d="M4.500 9c.8 1.600 3.200 1.600 4 0M15.500 9c.8 1.600 3.200 1.600 4 0M7.500 18c2-3.600 7-3.600 9 0"/></symbol>
    <symbol id="icon-mood-2" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M8 17c2-2 6-2 8 0"/></symbol>
    <symbol id="icon-mood-3" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M8 16h8"/></symbol>
    <symbol id="icon-mood-4" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M7.500 14.500c2 3 7 3 9 0"/></symbol>
    <symbol id="icon-mood-5" viewBox="0 0 24 24"><path d="M4.500 9.500c.8-2 3.200-2 4 0M15.500 9.500c.8-2 3.200-2 4 0M6.500 13.500h11c0 6.500-11 6.500-11 0z"/></symbol>
    <symbol id="icon-run" viewBox="0 0 24 24"><circle cx="15.5" cy="4" r="2.2" fill="currentColor" stroke="none"/><path d="M13.5 8.5 10.5 14l3.5 2.5-1 5M10.5 14l-2 3.5h-4M13.5 8.5 9 8l-2.5 3.5M13.5 8.5 16 12h3.5"/></symbol>
    <symbol id="icon-walk" viewBox="0 0 24 24"><circle cx="12.5" cy="3.8" r="2.2" fill="currentColor" stroke="none"/><path d="M12 8.3V14l3 3 1 4.5M12 14l-1.2 4L8 21.5M12 8.5 8.5 11v3M12 8.5l3 3 2.5 1"/></symbol>
    <symbol id="icon-cycle" viewBox="0 0 24 24"><circle cx="15.5" cy="4" r="2" fill="currentColor" stroke="none"/><circle cx="5.5" cy="17" r="3.7"/><circle cx="18.5" cy="17" r="3.7"/><path d="M12 17.5V14l-3-2.5L13 8l2.5 3H19"/></symbol>
    <symbol id="icon-swim" viewBox="0 0 24 24"><circle cx="18" cy="10" r="2.2" fill="currentColor" stroke="none"/><path d="m5 14 6.5-3.5L8.5 7l5-1.8M11.5 10.5 14.5 13.5M2.5 19c1.6-1.5 3.2-1.5 4.75 0s3.2 1.5 4.75 0 3.2-1.5 4.75 0 3.2 1.5 4.75 0"/></symbol>
    <symbol id="icon-yoga" viewBox="0 0 24 24"><circle cx="12" cy="4.5" r="2.3" fill="currentColor" stroke="none"/><path d="M12 9.5V15M12 9.8 7.8 12.5 4.5 16M12 9.8l4.2 2.7 3.3 3.5"/><path fill="currentColor" d="M12 15.5c-3 .3-6 2-7 4.5h14c-1-2.5-4-4.2-7-4.5z"/></symbol>
    <symbol id="icon-ball" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path fill="currentColor" d="m12 8.3 3.6 2.6-1.4 4.2H9.8l-1.4-4.2z"/><path d="M12 8.3V3.5M15.6 10.9l4.6-1.6M14.2 15.1l2.8 4M9.8 15.1l-2.8 4M8.4 10.9 3.8 9.3"/></symbol>
    <symbol id="icon-weights" viewBox="0 0 24 24"><path d="M8 12h8"/><g fill="currentColor" stroke="none"><rect x="5.4" y="6" width="3.4" height="12" rx="1.4"/><rect x="15.2" y="6" width="3.4" height="12" rx="1.4"/><rect x="2" y="8.8" width="2.5" height="6.4" rx="1.1"/><rect x="19.5" y="8.8" width="2.5" height="6.4" rx="1.1"/></g></symbol>
    <symbol id="icon-book" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M11.3 6.8C9 5.2 6 4.8 2.5 5v13.3c3.5-.2 6.5.2 8.8 1.7zM12.7 6.8C15 5.2 18 4.8 21.5 5v13.3c-3.5-.2-6.5.2-8.8 1.7z"/></symbol>
    <symbol id="icon-moon" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M20.5 14.8A9 9 0 1 1 9.2 3.5a7.3 7.3 0 0 0 11.3 11.3z"/></symbol>
    <symbol id="icon-food" viewBox="0 0 24 24"><path d="M7 11v10M4 3v5a3 3 0 0 0 6 0V3M7 3v7"/><path fill="currentColor" d="M18 21V3c-2.6 1.5-4 5-4 10.5h4"/></symbol>
    <symbol id="icon-lotus" viewBox="0 0 24 24"><g fill="currentColor" stroke="none"><path d="M12 4c3 3.6 3 10 0 14.5C9 14 9 7.6 12 4z"/><path d="M2.5 9.5c4.5.3 7 3.5 8 9.5-5 0-8-3.5-8-9.5zM21.5 9.5c-4.5.3-7 3.5-8 9.5 5 0 8-3.5 8-9.5z" opacity=".75"/></g></symbol>
    <symbol id="icon-heart" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M12 20.5C5 15.8 2.5 12.2 2.5 8.7A5 5 0 0 1 12 6.6a5 5 0 0 1 9.5 2.1c0 3.5-2.5 7.1-9.5 11.8z"/></symbol>
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/></symbol>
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
            <h1 class="display <?= strlen($title) > 15 ? 'long-title' : '' ?>"><?= $title ?></h1>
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
