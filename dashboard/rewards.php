<?php
include 'start.php';
$title = 'Rewards';
$habits = load_habits($userID, $today);
include 'top.php';

if (!$habits) include 'starters.php';
?>
        <?php if ($habits): ?>
        <div class="row full picked">
            <p class="notice" aria-live="polite">Badges from <b>all your habits</b></p>
            <button class="btn" type="button" data-streak-all hidden>Show all habits</button>
        </div>
        <?php endif ?>
        <div class="trio full">
            <?php $closest = $habits ? max(array_column($habits, 'streak')) : 0;
            foreach (BADGES as $badge => $days):
                $earned = count(array_filter($habits, fn($habit) => $habit['best'] >= $days)); ?>
            <section class="card center badge<?= $earned ? '' : ' locked' ?>" id="<?= strtolower($badge) ?>" data-days="<?= $days ?>">
                <img class="medal" src="medal-<?= strtolower($badge) ?>.svg" alt="">
                <h2><?= $badge ?></h2>
                <p>Keep a habit for <?= $days ?> days in a row</p>
                <p class="earned"><b>Earned with <?= $earned . ($earned === 1 ? ' habit' : ' habits') ?></b></p>
                <div class="bar <?= strtolower($badge) ?>" style="--value:<?= min(1, $closest / $days) ?>"></div>
                <p class="left"><?= min($closest, $days) ?> of <?= $days ?> days</p>
            </section>
            <?php endforeach ?>
        </div>

        <?php if ($habits): ?>
        <section class="card full" id="streaks">
            <h2>Your Streaks</h2>
            <p>Select a habit to see its badges.</p>
            <ul class="plain streaks">
                <?php uasort($habits, fn($a, $b) => [$b['streak'], $b['best']] <=> [$a['streak'], $a['best']]);
                foreach ($habits as $id => $habit): $next = next_badge($habit); ?>
                <li>
                    <button type="button" id="streak<?= $id ?>" aria-pressed="false" data-streak="<?= $habit['streak'] ?>" data-best="<?= $habit['best'] ?>">
                        <span class="row"><b><?= e($habit['Name']) ?></b><span><?= $habit['streak'] ?> now, <?= $habit['best'] ?> best</span></span>
                        <span class="bar <?= strtolower($next[0] ?? 'Gold') ?>" style="--value:<?= $next ? $habit['streak'] / $next[1] : 1 ?>"></span>
                        <small><?= $next ? "$next[2] " . ($next[2] === 1 ? 'day' : 'days') . " to $next[0]" : 'All badges earned' ?></small>
                    </button>
                </li>
                <?php endforeach ?>
            </ul>
        </section>
        <?php endif ?>
<?php include 'bottom.php' ?>
