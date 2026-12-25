<section class="card full center">
    <h2>Start with one or two habits</h2>
    <p>Tap one to add it, or make your own.</p>
    <div class="chips">
        <?php foreach (STARTERS as $starter => $category): ?>
        <button class="btn" type="button" <?= saves(['action' => 'habit', 'name' => $starter, 'category' => $category]) ?>>+ <?= $starter ?></button>
        <?php endforeach ?>
        <button class="btn" type="button" data-habit="{}">Make my own</button>
    </div>
</section>
