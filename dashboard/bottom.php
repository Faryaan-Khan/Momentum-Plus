    </main>
    <footer>Designed by <a href="https://github.com/Faryaan-Khan">Faryaan Khan</a> 2026</footer>
</div>

<dialog id="habit-form" aria-labelledby="habit-title">
    <form novalidate>
        <h2 id="habit-title">New Habit</h2>
        <input type="hidden" name="action" value="habit">
        <input type="hidden" name="id">
        <label>Habit name<input name="name" required pattern=".*\S.*" maxlength="100"></label>
        <div class="pick">
            <label>Category<input name="category" readonly value="<?= array_key_first(CATEGORIES) ?>" role="combobox" aria-expanded="false" aria-controls="categories"></label>
            <div class="pop"><ul id="categories" role="listbox" aria-label="Categories">
                <?php foreach (CATEGORIES as $category => $color): ?>
                <li class="<?= $color ?>" id="category-<?= $category ?>" role="option"><?= icon(CATEGORY_ICONS[$category]) ?><b><?= $category ?></b></li>
                <?php endforeach ?>
            </ul></div>
        </div>
        <div class="row"><button class="btn" type="button" data-close-dialog>Cancel</button><button class="btn" type="submit">Save</button></div>
    </form>
</dialog>
<dialog id="sure" role="alertdialog" aria-labelledby="sure-title" aria-describedby="sure-about">
    <h2 id="sure-title"></h2>
    <p id="sure-about"></p>
    <div class="row"><button class="btn" type="button" data-close-dialog>Cancel</button><button class="btn danger" type="button" id="yes">Delete</button></div>
</dialog>
<div id="toast" role="alert"></div>
</body>
</html>
