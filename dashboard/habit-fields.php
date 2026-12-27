<?php // The category, name and ideas of a habit, in the box on My Habits and in the pop-up. dress() in script.js opens and colours it ?>
<div class="cats" role="radiogroup" aria-label="Category">
    <?php foreach (CATEGORIES as $category => $color): ?>
    <label class="<?= $color ?>" data-icon="<?= CATEGORY_ICONS[$category] ?>"><input type="radio" name="category" value="<?= $category ?>" required><?= gem(CATEGORY_ICONS[$category]) ?><?= $category ?></label>
    <?php endforeach ?>
</div>
<div class="fold"><div>
    <div class="line" data-words="<?= e(json_encode(HABIT_WORDS)) ?>"><?= gem('tasks') ?><input name="name" required pattern=".*\S.*" maxlength="100" autocomplete="off" aria-label="Habit name" placeholder="Name it, or tap an idea"><button class="send" type="submit">Add habit</button></div>
    <div class="ideas">
        <?php foreach (IDEAS as $category => $ideas) foreach ($ideas as $idea): ?>
        <button type="button" data-idea="<?= $category ?>" aria-pressed="false" hidden><?= gem(habit_icon($idea, $category)) ?><span><?= $idea ?></span></button>
        <?php endforeach ?>
    </div>
</div></div>
