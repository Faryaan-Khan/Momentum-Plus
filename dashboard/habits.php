<?php
include 'start.php';
$title = 'My Habits';
$habits = load_habits($userID, $today);
$week = last_days($today, 7);
include 'top.php';
?>
        <form class="card full new" id="new" novalidate data-done="Habit added">
            <h2><?= $habits ? 'What do you want to work on?' : 'Start with one or two habits' ?></h2>
            <input type="hidden" name="action" value="habit">
            <?php include 'habit-fields.php' ?>
        </form>
        <?php foreach (often_first($habits, $today) as $id => $habit): $score = percent([$habit], last_days($today, 30)); $icon = habit_icon($habit['Name'], $habit['Category']); ?>
        <section class="card wide manage <?= CATEGORIES[$habit['Category']] . ($icon === 'drop' && $habit['Category'] === 'Nutrition' ? ' water' : '') ?>" id="manage<?= $id ?>">
            <div class="head">
                <?= gem($icon) ?>
                <div><small><?= $habit['Category'] ?></small><h2><?= e($habit['Name']) ?></h2></div>
                <p><img src="fire-<?= fire($habit['streak'])[0] ?>.svg" alt=""><span><b><?= $habit['streak'] ?></b> day streak</span></p>
            </div>
            <div class="tray">
                <div class="beads">
                    <?php $before = ''; foreach ($week as $date): $status = $habit['log'][$date] ?? ''; ?>
                    <button type="button" id="d<?= $id . $date ?>" class="<?= $status . ($status && $before ? ' linked' : '') . ($date === $today ? ' now' : '') ?>" aria-pressed="<?= $status === 'done' ? 'true' : 'false' ?>" aria-label="<?= day_name($date, $today) . ($status === 'skipped' ? ', skipped' : '') ?>" <?= saves(['action' => 'log', 'id' => $id, 'day' => $date, 'value' => $status === 'done' ? '' : 'done']) ?> <?= $date < add_days($today, -LATE_DAYS) ? 'disabled title="Too late to change"' : '' ?>><i><?= icon($status === 'skipped' ? 'dash' : 'tick') ?></i><?= $date === $today ? 'Today' : date('D', strtotime($date)) ?></button>
                    <?php $before = $status; endforeach ?>
                </div>
                <div class="row">
                    <p>Best <b><?= $habit['best'] ?></b> &middot; Last 30 days <b><?= $score ?? 0 ?>%</b></p>
                    <button class="pen" id="pen<?= $id ?>" type="button" aria-label="Change <?= e($habit['Name']) ?>" data-habit="<?= e(json_encode(['id' => $id, 'name' => $habit['Name'], 'category' => $habit['Category']])) ?>"><?= icon('pen') ?></button>
                </div>
            </div>
        </section>
        <?php endforeach ?>
<?php include 'bottom.php' ?>
