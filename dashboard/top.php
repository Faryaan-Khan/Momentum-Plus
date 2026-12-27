<?php
// Expects start.php, $title and $habits
$name = trim($user['FirstName'] . ' ' . $user['LastName']);
$pages = ['./' => ['grid', 'Dashboard'], 'habits.php' => ['list', 'My Habits'], 'log.php' => ['calendar', 'Daily Log'], 'fitness.php' => ['chart', 'Fitness'], 'rewards.php' => ['trophy', 'Rewards']];
[$openNotes, $pastNotes] = notifications($habits, $today);
include_once 'find.php';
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
    <?php // Night mode is off until its colours are redone, page by page. To switch it on again: delete the two "disabled" on its buttons below,
          // and put this in a script here, before anything is drawn: if (localStorage.getItem('theme') === 'dark') document.documentElement.dataset.theme = 'dark' ?>
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="style.css">
    <script src="blossom.js" defer></script>
    <script src="script.js" defer></script>
    <script src="fire.js" defer></script>
    <noscript><style>#preloader { display: none !important; }</style></noscript>
</head>
<body>
<?php // The side menu is open on the first page of a visit, then every page starts with it closed. The journeys and phones always do ?>
<script>
    if (matchMedia('(min-width: 901px)').matches && (<?= isset($road) ? 'true' : "sessionStorage.getItem('entered')" ?>)) document.body.classList.add('toggled');
    sessionStorage.setItem('entered', 'yes');
</script>
<svg hidden>
    <symbol id="icon-home" viewBox="0 0 24 24"><path d="M3 11.500 12 4l9 7.500M5.500 9.500V20h13V9.500M10 20v-5.500h4V20"/></symbol>
    <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/></symbol>
    <symbol id="icon-list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect style="fill: var(--frost, none)" x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 2v5M16 2v5"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M4 21v-6M10 21V11M16 21v-8M22 21H2M3 9l6-5 5 4 7-6"/></symbol>
    <symbol id="icon-trophy" viewBox="0 0 24 24"><path style="fill: var(--frost, none)" d="M7 3h10v7a5 5 0 0 1-10 0zM7 5H3c0 4 2 6 4 6M17 5h4c0 4-2 6-4 6M12 15v5M8 21h8"/></symbol>
    <symbol id="icon-star" viewBox="0 0 24 24"><path style="fill: var(--frost, none)" d="m12 2 3 7 7 .6-5.300 4.700 1.600 7.200L12 17.600 5.700 21.500l1.600-7.200L2 9.600 9 9z"/></symbol>
    <symbol id="icon-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.500"/><path d="m8 12 3 3 5-6"/></symbol>
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 22h4"/></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 7 7"/></symbol>
    <symbol id="icon-mood-1" viewBox="0 0 24 24"><path d="M4.500 9c.8 1.600 3.200 1.600 4 0M15.500 9c.8 1.600 3.200 1.600 4 0M7.500 18c2-3.600 7-3.600 9 0"/></symbol>
    <symbol id="icon-mood-2" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M8 17c2-2 6-2 8 0"/></symbol>
    <symbol id="icon-mood-3" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M8 16h8"/></symbol>
    <symbol id="icon-mood-4" viewBox="0 0 24 24"><path d="M7.500 7.500v2M16.500 7.500v2M7.500 14.500c2 3 7 3 9 0"/></symbol>
    <symbol id="icon-mood-5" viewBox="0 0 24 24"><path d="M4.500 9.500c.8-2 3.200-2 4 0M15.500 9.500c.8-2 3.200-2 4 0M6.500 13.500h11c0 6.500-11 6.500-11 0z"/></symbol>
    <symbol id="icon-walk" viewBox="0 0 24 24"><g fill="currentColor" fill-opacity=".5" stroke-width="4" transform="scale(.375)"><g transform="translate(20 42) rotate(14)"><path d="M0-15C6-15 8-9 7-3C6 1 5 3 5 5H-5C-5 3-7 0-7-5C-7-11-5-15 0-15zM-4.6 8.5H4.8C5 14 3.5 17 0 17S-4.8 14-4.6 8.5z"/></g><g transform="translate(43 22) rotate(14) scale(-1 1)"><path d="M0-15C6-15 8-9 7-3C6 1 5 3 5 5H-5C-5 3-7 0-7-5C-7-11-5-15 0-15zM-4.6 8.5H4.8C5 14 3.5 17 0 17S-4.8 14-4.6 8.5z"/></g></g></symbol>
    <symbol id="icon-cycle" viewBox="0 0 24 24"><circle cx="5.5" cy="16" r="4" fill="currentColor" fill-opacity=".5"/><circle cx="18.5" cy="16" r="4" fill="currentColor" fill-opacity=".5"/><path d="m5.5 16 3.9-5.5h7L11 16zM11 16 8.6 8M7 8h3.4M18.5 16 15.4 6h2.9"/></symbol>
    <symbol id="icon-weights" viewBox="0 0 24 24"><path d="M9.5 12h5"/><g fill="currentColor" fill-opacity=".5"><rect x="5.5" y="5" width="4" height="14" rx="1.6"/><rect x="14.5" y="5" width="4" height="14" rx="1.6"/><rect x="2" y="8.5" width="3.5" height="7" rx="1.3"/><rect x="18.5" y="8.5" width="3.5" height="7" rx="1.3"/></g></symbol>
    <symbol id="icon-book" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M12 6.8C9.5 4.9 6 4.4 2.2 4.6v13.7c3.8-.2 7.3.3 9.8 2.2 2.5-1.9 6-2.4 9.8-2.2V4.6C18 4.4 14.5 4.9 12 6.8z"/><path d="M12 6.8v13.7M5.5 9c1.3 0 2.5.2 3.5.6M18.5 9c-1.3 0-2.5.2-3.5.6"/></symbol>
    <symbol id="icon-moon" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M18.5 16A8.7 8.7 0 1 1 10.5 3.5 7.2 7.2 0 0 0 18.5 16z"/><path fill="currentColor" stroke="none" d="M18 2.5q0 4 4 4-4 0-4 4 0-4-4-4 4 0 4-4z"/></symbol>
    <symbol id="icon-food" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M12 8C10 6.3 3.5 6.4 3.5 13c0 4.5 3 8.5 5.5 8.5 1.2 0 2-.6 3-.6s1.8.6 3 .6c2.5 0 5.5-4 5.5-8.5C20.5 6.4 14 6.3 12 8z"/><path d="M12 8c0-2.3.9-4.2 3-5.5M6.5 12.5c.1-1.2.7-2 1.7-2.4"/></symbol>
    <symbol id="icon-lotus" viewBox="0 0 24 24"><g fill="currentColor" fill-opacity=".5"><path d="M2 11c4.7-.2 8.5 2.8 10 8.5C7 20.3 3 17 2 11zM22 11c-4.7-.2-8.5 2.8-10 8.5 5 .8 9-2.5 10-8.5z"/><path d="M6.5 6.5c3.4 1.7 5.5 6 5.5 13-4.3-2-6.5-7-5.5-13zM17.5 6.5c-3.4 1.7-5.5 6-5.5 13 4.3-2 6.5-7 5.5-13z"/><path d="M12 3.5c3 4 3 11 0 16-3-5-3-12 0-16z"/></g></symbol>
    <symbol id="icon-tasks" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M8.5 4.5H7A2.5 2.5 0 0 0 4.5 7v12A2.5 2.5 0 0 0 7 21.5h10a2.5 2.5 0 0 0 2.5-2.5V7A2.5 2.5 0 0 0 17 4.5h-1.5"/><rect x="8.5" y="2.5" width="7" height="4" rx="1.5" fill="currentColor"/><path d="m8.5 14 2.5 2.5 4.5-5"/></symbol>
    <symbol id="icon-heart" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M12 20.5C5 15.8 2.5 12.2 2.5 8.7A5 5 0 0 1 12 6.6a5 5 0 0 1 9.5 2.1c0 3.5-2.5 7.1-9.5 11.8z"/><path d="M5.5 9c0-1.3.8-2.2 2-2.3"/></symbol>
    <symbol id="icon-run" viewBox="0 0 24 24"><g transform="translate(0 1)"><path fill="currentColor" fill-opacity=".5" stroke-width="1.3" d="M2 13.8C1.7 11.9 2.2 9.8 2.6 8.3 2.9 7.3 4.2 7 4.8 8c.5.9 1 1.4 2 1.4C7.7 9.4 8.4 9 8.9 8.3 8.3 7.2 8.6 6 9.7 5.7c1.3.2 2.5 1.2 3.9 2.3l3.5 2.7c1.2.5 2.7.4 4 .7.9.2 1.4 1 1.4 2.1l-3 1.7H8z"/><path fill="currentColor" stroke="none" d="M1.7 13.2c2.3-.2 4.5.1 6.7.7 4.3 1 8.3.6 11.5-.6l2.7-1.2c.7 1.9-.5 3.5-2.5 4.3-1.5.6-3.2.8-5 .8H11.5c-.9 0-1.5-.9-2.5-.9s-1.5.9-2.5.9H4c-1.9 0-3.1-1.7-2.3-4z"/><path stroke-width="1.1" d="m11.3 8.7 1.5-1.2M13 10l1.5-1.2M14.7 11.3l1.5-1.2M2.8 10.5c2 .1 3.6 1.3 4.6 3M8.5 11.3l3.2 2.6M10.7 10.8l3.4 3"/></g></symbol>
    <symbol id="icon-swim" viewBox="0 0 24 24"><circle cx="18.3" cy="10.8" r="2.5" fill="currentColor" stroke="none"/><path stroke-width="2.6" d="M3 14.3 12.3 10 9 5.9l5.5-1.8"/><path stroke-width="1.7" d="M2 17.3c1.7-1.5 3.3-1.5 5 0s3.3 1.5 5 0 3.3-1.5 5 0 3.3 1.5 5 0M4.5 21.3c1.3-1 2.5-1 3.8 0s2.5 1 3.7 0 2.5-1 3.7 0 2.5 1 3.8 0"/></symbol>
    <symbol id="icon-yoga" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2.5" fill="currentColor" stroke="none"/><path fill="currentColor" stroke="none" d="M9.3 8.2h5.4c.7 0 1.1.5 1 1.2L14.8 16H9.2L8.3 9.4c-.1-.7.3-1.2 1-1.2z"/><path stroke-width="1.9" d="M9.2 9.2 6.2 13l-3 3.3M14.8 9.2l3 3.8 3 3.3"/><path stroke-width="2.8" d="M9.8 16.3 4 19.3c4.5.9 8.5.8 12 0M14.2 16.3l5.8 3c-1.3.3-2.6.5-4 .6"/></symbol>
    <symbol id="icon-ball" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="M12.3 8.6L12.3 7.7L12.3 7L12.3 6.2L12.3 5.5L13 5.2L13.8 4.9L14.5 4.7L15.2 4.6L16 5L16.7 5.5L17.4 6.1L18.1 6.7L18.1 7.4L18.2 8.1L18.1 8.9L18.1 9.7L17.4 9.9L16.7 10.1L16 10.4L15.2 10.6L14.5 10.1L13.8 9.6L13 9zM11.7 8.6L11.7 7.7L11.7 7L11.7 6.2L11.7 5.5L11 5.2L10.2 4.9L9.5 4.7L8.8 4.6L8 5L7.3 5.5L6.6 6.1L5.9 6.7L5.9 7.4L5.8 8.1L5.9 8.9L5.9 9.7L6.6 9.9L7.3 10.1L8 10.4L8.8 10.6L9.5 10.1L10.2 9.6L11 9zM15.4 11.2L16.1 11L16.9 10.7L17.6 10.5L18.2 10.3L18.8 10.9L19.3 11.5L19.7 12.1L20 12.7L19.9 13.6L19.6 14.5L19.3 15.3L18.9 16.1L18.3 16.4L17.6 16.7L16.8 16.9L16.1 17L15.7 16.5L15.2 15.9L14.8 15.3L14.3 14.6L14.6 13.8L14.9 12.9L15.1 12.1zM13.8 15L14.3 15.6L14.7 16.3L15.2 16.9L15.6 17.4L15.2 18.1L14.7 18.8L14.3 19.3L13.8 19.9L12.9 20L12 20L11.1 20L10.2 19.9L9.7 19.3L9.3 18.8L8.8 18.1L8.4 17.4L8.8 16.9L9.3 16.3L9.7 15.6L10.2 15L11.1 15L12 15L12.9 15zM9.7 14.6L9.2 15.3L8.8 15.9L8.3 16.5L7.9 17L7.2 16.9L6.4 16.7L5.7 16.4L5.1 16.1L4.7 15.3L4.4 14.5L4.1 13.6L4 12.7L4.3 12.1L4.7 11.5L5.2 10.9L5.8 10.3L6.4 10.5L7.1 10.7L7.9 11L8.6 11.2L8.9 12.1L9.1 12.9L9.4 13.8zM15.4 4.3L16.1 4.8L16.9 5.3L17.6 5.8L18.2 6.4L18.8 6.5L19.3 6.6L19.7 6.8L20 7L19.9 6.6L19.6 6.1L19.5 6.1L15.3 3L15.2 3L14.8 2.9L14.3 2.8L14.6 3.1L14.9 3.4L15.1 3.9zM8.6 4.3L7.9 4.8L7.1 5.3L6.4 5.8L5.8 6.4L5.2 6.5L4.7 6.6L4.3 6.8L4 7L4.1 6.6L4.4 6.1L4.5 6.1L8.7 3L8.8 3L9.2 2.9L9.7 2.8L9.4 3.1L9.1 3.4L8.9 3.9zM10.2 2.7L9.7 2.7L9.4 2.8L14.6 2.8L14.3 2.7L13.8 2.7L12.9 2.5L12 2.5L11.1 2.5zM20.3 12.8L20.2 13.7L19.9 14.6L19.6 15.4L19.2 16.2L19.3 16.7L19.4 17.2L19.3 17.7L19.2 18.1L19.6 17.8L19.9 17.4L20 17.3L21.6 12.4L21.6 12.3L21.6 11.8L21.4 11.3L21.3 11.7L21 12.1L20.7 12.5zM20.3 7.4L20.2 7L20 6.7L21.6 11.6L21.6 11.3L21.4 10.8L21.3 9.9L21 9.1L20.7 8.2zM13.8 20.2L12.9 20.3L12 20.3L11.1 20.3L10.2 20.2L9.7 20.4L9.3 20.6L8.8 20.7L8.4 20.8L8.8 21L9.3 21.2L9.4 21.2L14.6 21.2L14.7 21.2L15.2 21L15.6 20.8L15.2 20.7L14.7 20.6L14.3 20.4zM16.1 20.6L15.7 20.9L15.3 21L19.5 17.9L19.3 18.2L18.9 18.5L18.3 19.1L17.6 19.7L16.8 20.2zM4.8 16.2L4.4 15.4L4.1 14.6L3.8 13.7L3.7 12.8L3.3 12.5L3 12.1L2.7 11.7L2.6 11.3L2.4 11.8L2.4 12.3L2.4 12.4L4 17.3L4.1 17.4L4.4 17.8L4.8 18.1L4.7 17.7L4.6 17.2L4.7 16.7zM7.9 20.6L8.3 20.9L8.7 21L4.5 17.9L4.7 18.2L5.1 18.5L5.7 19.1L6.4 19.7L7.2 20.2zM2.6 10.8L2.4 11.3L2.4 11.6L4 6.7L3.8 7L3.7 7.4L3.3 8.2L3 9.1L2.7 9.9z"/><circle cx="12" cy="12" r="9.8" stroke-width="1"/></symbol>
    <symbol id="icon-kettlebell" viewBox="0 0 24 24"><path stroke-width="2.4" d="M8.3 10.5 7.4 5.3c-.3-1.7.5-2.8 2.2-2.8h4.8c1.7 0 2.5 1.1 2.2 2.8l-.9 5.2"/><path fill="currentColor" fill-opacity=".5" d="M12 8.5c4.3 0 7 2.8 7 6.6 0 2.6-1.2 4.8-3 6.4H8c-1.8-1.6-3-3.8-3-6.4 0-3.8 2.7-6.6 7-6.6z"/><path d="M8 15c.1-1.7 1-2.8 2.5-3.2"/></symbol>
    <symbol id="icon-drop" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M12 2.5c3.600 4.700 6.500 8.200 6.500 12a6.500 6.500 0 0 1-13 0c0-3.800 2.900-7.300 6.500-12z"/><path d="M8.800 14.800c.1 1.700 1.100 2.900 2.700 3.300"/></symbol>
    <symbol id="icon-tick" viewBox="0 0 24 24"><path d="m5 12.500 4.500 4.500L19 7.500"/></symbol>
    <symbol id="icon-dash" viewBox="0 0 24 24"><path d="M7 12h10"/></symbol>
    <symbol id="icon-pen" viewBox="0 0 24 24"><path d="M4 20l1-4.500L16 4.500a2.100 2.100 0 0 1 3 0l.5.5a2.100 2.100 0 0 1 0 3L8.500 19zM14 6.500l3.500 3.500"/></symbol>
    <symbol id="icon-flame" viewBox="0 0 24 24"><path fill="currentColor" fill-opacity=".5" d="M12.500 2c.6 4.200 6.500 6.300 6.500 12.300A7 7 0 0 1 12 21.500a7 7 0 0 1-7-7.200c0-2.700 1.300-4.500 2.800-6.100.4 1.500 1 2.300 2 2.800C9.500 7.500 10.300 4.300 12.500 2z"/><path fill="currentColor" stroke="none" d="M12.200 12.500c.3 1.900 2.500 2.500 2.500 5a2.700 2.700 0 0 1-5.400 0c0-2 1.900-2.700 2.900-5z"/></symbol>
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/></symbol>
    <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/></symbol>
</svg>

<div id="preloader" aria-hidden="true"><i></i><i></i><i></i></div>

<a class="skip" href="#main">Skip to the page</a>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="./" aria-label="Momentum+"><img src="logo.png" alt="" width="60" height="60"><span aria-hidden="true">omentum+</span></a>
    <button class="btn" type="button" title="Shortcut: N" aria-keyshortcuts="n" data-habit="{}">+ New Habit</button>
    <nav aria-label="Main">
        <?php foreach ($pages as $link => [$icon, $label]): ?>
        <a href="<?= $link ?>" <?= $label === $title ? 'aria-current="page"' : '' ?>><?= icon($icon) . $label ?></a>
        <?php endforeach ?>
    </nav>
</aside>

<div class="page">
    <header>
        <div class="side">
            <button class="menu" type="button" title="Menu (shortcut: M)" aria-keyshortcuts="m" aria-label="Toggle menu" aria-controls="sidebar"><i></i><i></i><i></i></button>
            <h1 class="display <?= strlen($title) > 15 ? 'long-title' : '' ?>"><?= $title ?></h1>
        </div>
        <div class="pick finder">
            <label class="search"><?= icon('search') ?><input type="search" id="search" title="Shortcut: /" aria-keyshortcuts="/" placeholder="Search everything" aria-label="Search everything" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="finds"></label>
            <div class="pop"><ul id="finds" data-live data-user="<?= $userID ?>" role="listbox" aria-label="Search results">
                <?php find_list(finds($habits, load_activities($userID, add_days($today, -29)), $today)) ?>
            </ul></div>
        </div>
        <div class="side">
        <a class="home" href="./" aria-label="Home, the dashboard" <?= $title === 'Dashboard' ? 'aria-current="page"' : '' ?>><span class="round"><?= icon('home') ?></span></a>
        <button class="theme" type="button" disabled title="Night mode is coming soon" data-theme-switch aria-pressed="false" aria-label="Night mode"><span class="round"><?php $sky = 'bar'; include 'sky.php' ?></span></button>
        <details class="dropdown" id="bell-menu" data-live>
            <summary aria-label="Notifications, <?= count($openNotes) ?> to do"><span class="round"><?= icon('bell') ?></span><?php if ($openNotes): ?><span class="count-badge"><?= count($openNotes) ?></span><?php endif ?></summary>
            <div class="menu-panel">
                <h2>Notifications</h2>
                <div class="note-list" id="note-list"><?php foreach ([...$openNotes, ...$pastNotes] as $note) echo note($note) ?></div>
                <?php if (!$openNotes && !$pastNotes): ?><p>All done for today.</p><?php endif ?>
                <a class="see-all" href="notifications.php">See all notifications</a>
            </div>
        </details>
        <details class="dropdown profile" id="profile-menu" data-live>
            <summary><?= avatar($user) ?><span class="who"><b><?= e($name) ?></b><small>Active User</small></span></summary>
            <div class="menu-panel">
                <a href="profile.php"><?= icon('user') ?>Profile</a>
                <a href="notifications.php"><?= icon('bell') ?>Notifications</a>
                <button class="theme-row" type="button" disabled title="Night mode is coming soon" data-theme-switch aria-pressed="false"><?php $sky = 'row'; include 'sky.php' ?>Night mode</button>
                <a href="../php/logout.php"><?= icon('logout') ?>Log out</a>
            </div>
        </details>
        </div>
    </header>

    <main id="main" tabindex="-1" data-live>
