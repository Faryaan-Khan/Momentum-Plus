<?php
include 'start.php';
$title = 'My Habits';
$habits = load_habits($userID, $today);
$week = last_days($today, 7);
include 'top.php';

if (!$habits) include 'starters.php';
else { ?>
        <button type="button" class="card wide add" data-habit="{}"><span></span><b>Add a habit</b></button>
<?php } ?>
        <?php foreach (often_first($habits, $today) as $id => $habit): $score = percent([$habit], last_days($today, 30)); ?>
        <section class="card wide manage <?= CATEGORIES[$habit['Category']] ?>" id="manage<?= $id ?>" data-search>
            <div class="row">
                <div><small><?= $habit['Category'] ?></small><h2><?= e($habit['Name']) ?></h2></div>
                <p class="right"><b class="big"><?= $habit['streak'] ?></b><br>day streak</p>
            </div>
            <div class="week">
                <?php foreach ($week as $date): $status = $habit['log'][$date] ?? ''; ?>
                <button type="button" id="d<?= $id . $date ?>" class="<?= $status ?>" aria-pressed="<?= $status === 'done' ? 'true' : 'false' ?>" aria-label="<?= day_name($date, $today) . ($status === 'skipped' ? ', skipped' : '') ?>" <?= saves(['action' => 'log', 'id' => $id, 'day' => $date, 'value' => $status === 'done' ? '' : 'done']) ?> <?= $date < add_days($today, -LATE_DAYS) ? 'disabled title="Too late to change"' : '' ?>><?= date('D', strtotime($date)) ?></button>
                <?php endforeach ?>
            </div>
            <div class="row">
                <p>Best <b><?= $habit['best'] ?></b> &middot; Last 30 days <b><?= $score ?? 0 ?>%</b></p>
                <p><button class="text" type="button" data-habit="<?= e(json_encode(['id' => $id, 'name' => $habit['Name'], 'category' => $habit['Category']])) ?>">Edit</button>
                <button class="text danger" type="button" data-confirm="Delete this habit?" data-about="&quot;<?= e($habit['Name']) ?>&quot; and all of its history will be gone." <?= saves(['action' => 'delete_habit', 'id' => $id]) ?>>Delete</button></p>
            </div>
        </section>
        <?php endforeach ?>
<?php include 'bottom.php' ?>
