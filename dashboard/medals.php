<?php
include 'start.php';
include 'awards.php';
$title = 'Medals';
$habits = load_habits($userID, $today);
$badges = count_badges($habits);
[$medal, $nextMedal, $left] = medal($habits);

$counts = medal_counts($habits);
$place = medal_place($habits);
$stops = [];
$before = null;
foreach (MEDALS as $name => $unit) {
    for ($k = 1; $k <= MEDAL_NEEDS; $k++) {
        $more = $k - $counts[$name];
        $big = $k === MEDAL_NEEDS;
        $stops[] = [
            'class' => strtolower($name),
            'label' => $k,
            'name' => $big ? $name : null,
            'picture' => $big ? coin($name) : '',
            'text' => "<b>$k</b> $unit" . ($k === 1 ? '' : 's'),
            'note' => count($stops) <= $place ? 'Done' : ($more > 0 ? "$more more $unit" . ($more === 1 ? '' : 's') : "Earn $before first"),
        ];
    }
    $before = $name;
}
$road = 'medals';
$picture = '<img src="medal-' . strtolower($medal ?? 'none') . '.svg" alt="">';
$now = $medal ?? 'No medal yet';
$text = "$badges active " . ($badges === 1 ? 'badge' : 'badges');
$goal = $nextMedal ? $left : 'This is the highest medal';
include 'road.php';
