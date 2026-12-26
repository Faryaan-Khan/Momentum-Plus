<?php
include 'start.php';
$title = 'Notifications';
$habits = load_habits($userID, $today);
include 'top.php';

foreach (['To Do' => $openNotes, 'Earlier' => $pastNotes] as $heading => $notes): ?>
        <section class="card wide notes" id="<?= strtolower(strtr($heading, ' ', '-')) ?>">
            <h2><?= $heading ?></h2>
            <div class="note-list"><?php foreach ($notes as $note): ?><?= note($note) ?><?php endforeach ?></div>
            <?php if (!$notes): ?><p class="empty"><?= $heading === 'To Do' ? 'All done for today.' : 'Badges and weekly results will show up here.' ?></p><?php endif ?>
        </section>
<?php endforeach;
include 'bottom.php';
