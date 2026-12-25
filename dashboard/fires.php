<?php
include 'start.php';
include 'awards.php';
$title = 'Fires';
$habits = load_habits($userID, $today);
$streak = $habits ? max(array_column($habits, 'streak')) : 0;
$best = $habits ? max(array_column($habits, 'best')) : 0;
[$level, $fire, $nextFire, $left] = fire($streak);

$place = road_place($streak, FIRE_STOPS);
$stops = [];
foreach (FIRE_STOPS as $i => $days) {
    $name = array_search($days, FIRES) ?: null;
    $more = $days - $streak;
    $stops[] = [
        'class' => 'fire' . fire($days)[0],
        'label' => $days,
        'name' => $name,
        'picture' => $name ? '<img class="fire" src="fire-' . fire($days)[0] . '.svg" alt="">' : '',
        'text' => "<b>$days</b> day streak",
        'note' => $more <= 0 ? 'Done' : ($best >= $days ? 'You were here before' : "$more more " . ($more === 1 ? 'day' : 'days')),
    ];
}
$road = 'fires';
$picture = "<img src=\"fire-$level.svg\" alt=\"\">";
$now = $fire ?? 'No fire yet';
$text = "$streak day streak";
$goal = $nextFire ? "$left more " . ($left === 1 ? 'day' : 'days') . " for $nextFire" : 'This is the highest fire';
include 'road.php';
