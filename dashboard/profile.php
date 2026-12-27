<?php
include 'start.php';
include 'awards.php';
include '../php/mail.php';
$title = 'Profile';
$habits = load_habits($userID, $today);
$age = $user['DOB'] ? date_diff(date_create($user['DOB']), date_create($today))->y : null;
$streak = $habits ? max(array_column($habits, 'streak')) : 0;
include 'top.php';
?>
        <section class="card wide center">
            <?= avatar($user, null, 'large') ?>
            <h2><?= e($name) ?></h2>
            <p><?= e($user['Email']) ?></p>
            <div class="facts">
                <p><b><?= $age ?? '-' ?></b>Age</p>
                <?php fire_card('Streak', $streak, $today) ?>
                <?php medal_card($habits) ?>
            </div>
            <h3 class="pick-title" id="picture">Choose your picture</h3>
            <div class="picks">
                <?php foreach (AVATARS as $choice => $label): ?>
                <?= $choice === 'boy' ? '<div class="strip">' : '' ?>
                <button type="button" id="who-<?= $choice ?>" aria-pressed="<?= $user['Avatar'] === $choice ? 'true' : 'false' ?>" <?= saves(['action' => 'avatar', 'value' => $choice]) ?>><?= avatar($user, $choice) . $label ?></button>
                <?php endforeach ?>
                </div>
                <label class="pick <?= $user['Avatar'] === 'photo' ? 'on' : '' ?>"><?= $user['Avatar'] === 'photo' ? avatar($user) : '<span class="avatar">+</span>' ?>Your own<input type="file" id="photo" accept="image/*" data-photo="<?= PHOTO_SIZE ?>"></label>
            </div>
        </section>

        <section class="card wide" id="details">
            <h2>Your Details</h2>
            <form class="fields even" novalidate data-done="Your details are saved.">
                <input type="hidden" name="action" value="profile">
                <label>First name<input name="name" required maxlength="50" autocomplete="given-name" value="<?= e($user['FirstName']) ?>"></label>
                <label>Last name<input name="last" maxlength="50" autocomplete="family-name" value="<?= e($user['LastName']) ?>"></label>
                <label>Date of birth<input type="date" name="dob" max="<?= $today ?>" autocomplete="bday" value="<?= $user['DOB'] ?>"></label>
                <label>Gender<select name="gender"><option value="">Prefer not to say</option><?php foreach (GENDERS as $gender): ?><option <?= $user['Gender'] === $gender ? 'selected' : '' ?>><?= $gender ?></option><?php endforeach ?></select></label>
                <button class="btn" type="submit">Save</button>
            </form>
        </section>

        <section class="card wide half" id="email-box">
            <h2>Email</h2>
            <?php if ($user['HasPassword']): ?>
            <form class="fields even" novalidate data-done="<?= canMail() ? 'Open the link we sent to your new email.' : 'Your email is changed.' ?>">
                <input type="hidden" name="action" value="email">
                <label>Email address<input type="email" name="email" required maxlength="100" autocomplete="email" data-own="<?= e($user['Email']) ?>" value="<?= e($user['Email']) ?>"></label>
                <label>Current password<input type="password" name="password" required autocomplete="current-password"></label>
                <button class="btn" type="submit">Change email</button>
            </form>
            <?php else: ?>
            <p class="empty">You log in with Google. Set a password first to change your email.</p>
            <?php endif ?>
        </section>

        <section class="card wide half" id="password-box">
            <h2>Password</h2>
            <form class="fields even" novalidate data-done="Your password is changed.">
                <input type="hidden" name="action" value="password">
                <?php if ($user['HasPassword']): ?>
                <label class="across">Current password<input type="password" name="password" required autocomplete="current-password"></label>
                <?php endif ?>
                <label>New password<input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
                <label>Repeat new password<input type="password" name="repeat" required minlength="6" autocomplete="new-password"></label>
                <button class="btn" type="submit"><?= $user['HasPassword'] ? 'Change' : 'Set' ?> password</button>
            </form>
        </section>

        <section class="card wide" id="leave">
            <h2>Delete Account</h2>
            <p class="empty">This removes your account and everything you logged. See what we save in the <a href="../html/privacy.html">terms and privacy policy</a>.</p>
            <button class="btn danger" type="button" data-opens="goodbye">Delete account</button>
        </section>
        <dialog id="goodbye" role="alertdialog" aria-labelledby="goodbye-title" aria-describedby="goodbye-about">
            <form class="even" novalidate>
                <h2 id="goodbye-title">Delete your account?</h2>
                <p id="goodbye-about">Your habits, streaks, badges and all your days will be gone for good. This cannot be undone.</p>
                <input type="hidden" name="action" value="delete_account">
                <?php if ($user['HasPassword']): ?>
                <label>Current password<input type="password" name="password" required autocomplete="current-password"></label>
                <?php else: ?>
                <label>Type your email to confirm<input type="email" name="confirm" required autocomplete="off" placeholder="<?= e($user['Email']) ?>"></label>
                <?php endif ?>
                <div class="row"><button class="btn" type="button" data-close-dialog>Cancel</button><button class="btn danger" type="submit">Delete</button></div>
            </form>
        </dialog>
<?php include 'bottom.php' ?>
