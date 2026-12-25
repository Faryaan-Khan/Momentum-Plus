<?php
include 'start.php';
$title = 'Rewards';
$habits = load_habits($userID, $today);
include 'top.php';

if (!$habits) include 'starters.php';
?>
        <div class="trio full">
            <?php foreach (BADGES as $badge => $days):
                $earned = array_filter($habits, fn($habit) => $habit['best'] >= $days);
                $closest = $habits ? max(array_column($habits, 'streak')) : 0; ?>
            <section class="card center badge <?= strtolower($badge) . ($earned ? '' : ' locked') ?>">
                <img class="medal" src="medal-<?= strtolower($badge) ?>.svg" alt="">
                <h2><?= $badge ?></h2>
                <p>Keep a habit for <?= $days ?> days in a row</p>
                <?php if ($earned): ?>
                <p><b>Earned with <?= e(implode(', ', array_column($earned, 'Name'))) ?></b></p>
                <?php else: ?>
                <div class="bar <?= strtolower($badge) ?>" style="--value:<?= min(1, $closest / $days) ?>"></div>
                <p><?= min($closest, $days) ?> of <?= $days ?> days</p>
                <?php endif ?>
            </section>
            <?php endforeach ?>
        </div>

        <?php if ($habits): ?>
        <section class="card full">
            <h2>Your Streaks</h2>
            <ul class="plain">
                <?php foreach ($habits as $habit): $next = next_badge($habit); ?>
                <li data-search>
                    <div class="row"><b><?= e($habit['Name']) ?></b><span><?= $habit['streak'] ?> now, <?= $habit['best'] ?> best</span></div>
                    <div class="bar <?= strtolower($next[0] ?? 'Gold') ?>" style="--value:<?= $next ? $habit['streak'] / $next[1] : 1 ?>"></div>
                    <small><?= $next ? "$next[2] " . ($next[2] === 1 ? 'day' : 'days') . " to $next[0]" : 'All badges earned' ?></small>
                </li>
                <?php endforeach ?>
            </ul>
        </section>
        <?php endif ?>
<?php include 'bottom.php' ?>
