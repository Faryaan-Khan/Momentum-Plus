    </main>
    <footer>Designed by <a href="https://github.com/Faryaan-Khan">Faryaan Khan</a> 2026</footer>
</div>

<dialog id="habit-form" aria-labelledby="habit-title">
    <form novalidate>
        <h2 id="habit-title"></h2>
        <input type="hidden" name="action" value="habit">
        <input type="hidden" name="id">
        <?php include 'habit-fields.php' ?>
        <div class="row"><button class="btn danger" type="button" data-confirm="Delete this habit?">Delete</button><button class="btn" type="button" data-close-dialog>Cancel</button></div>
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
