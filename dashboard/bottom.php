    </main>
    <footer>Designed by <a href="https://github.com/Faryaan-Khan">Faryaan Khan</a> 2026</footer>
</div>

<dialog id="habit-form" aria-labelledby="habit-title">
    <form novalidate>
        <h2 id="habit-title">New Habit</h2>
        <input type="hidden" name="action" value="habit">
        <input type="hidden" name="id">
        <label>Habit name<input name="name" required pattern=".*\S.*" maxlength="100"></label>
        <label>Category<select name="category"><?php foreach (CATEGORIES as $category => $color): ?><option><?= $category ?></option><?php endforeach ?></select></label>
        <div class="row"><button class="btn" type="button" data-close-dialog>Cancel</button><button class="btn" type="submit">Save</button></div>
    </form>
</dialog>
<div id="toast" role="alert"></div>
</body>
</html>
