<?php
include 'start.php';
$title = 'Profile';
$habits = load_habits($userID, $today);
$age = $user['DOB'] ? date_diff(date_create($user['DOB']), date_create($today))->y : null;
$streak = $habits ? max(array_column($habits, 'streak')) : 0;
$badges = count_badges($habits);
[$medal, $next, $left] = medal($badges);
include 'top.php';
?>
        <section class="card wide center">
            <?= avatar($user, null, 'large') ?>
            <h2><?= e($name) ?></h2>
            <p><?= e($user['Email']) ?></p>
            <div class="facts">
                <p><b><?= $age ?? '-' ?></b>Age</p>
                <p><b class="<?= $streak ? '' : 'cold' ?>"><img class="fire" src="fire.svg" alt=""><?= $streak ?></b>Day streak</p>
                <p><b class="medal <?= strtolower($medal ?? 'none') ?>"><svg viewBox="0 0 48 60" aria-hidden="true"><path class="ribbon" d="M12 30 5 56l9-4 6 7 6-24zM36 30l7 26-9-4-6 7-6-24z"/><path class="edge" d="m24 1 6 4 7-1 3 7 6 4-1 7 1 7-6 4-3 7-7-1-6 4-6-4-7 1-3-7-6-4 1-7-1-7 6-4 3-7 7 1z"/><circle class="face" cx="24" cy="22" r="14.500"/><path class="shine" d="M24 7.500a14.500 14.500 0 0 0-10.250 24.750l20.500-20.500A14.500 14.500 0 0 0 24 7.500z"/><path class="star" d="m24 12.500 2.900 6 6.600.9-4.800 4.600 1.200 6.500-5.900-3.100-5.900 3.100 1.200-6.500-4.800-4.600 6.600-.9z"/></svg><?= $badges ?></b>Badges<small><?= $next ? "$left more for $next" : 'Diamond, the highest' ?></small></p>
            </div>
            <h3 class="pick-title">Choose your picture</h3>
            <div class="picks">
                <?php foreach (AVATARS as $choice => $label): ?>
                <button type="button" aria-pressed="<?= $user['Avatar'] === $choice ? 'true' : 'false' ?>" <?= saves(['action' => 'avatar', 'value' => $choice]) ?>><?= avatar($user, $choice) . $label ?></button>
                <?php endforeach ?>
                <label class="pick <?= $user['Avatar'] === 'photo' ? 'on' : '' ?>"><?= $user['Avatar'] === 'photo' ? avatar($user) : '<span class="avatar">+</span>' ?>Your own<input type="file" id="photo" accept="image/*" data-photo="<?= PHOTO_SIZE ?>"></label>
            </div>
        </section>

        <section class="card wide">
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

        <section class="card wide half">
            <h2>Email</h2>
            <?php if ($user['HasPassword']): ?>
            <form class="fields even" novalidate data-done="Your email is changed.">
                <input type="hidden" name="action" value="email">
                <label>Email address<input type="email" name="email" required maxlength="100" autocomplete="email" data-own="<?= e($user['Email']) ?>" value="<?= e($user['Email']) ?>"></label>
                <label>Current password<input type="password" name="password" required autocomplete="current-password"></label>
                <button class="btn" type="submit">Change email</button>
            </form>
            <?php else: ?>
            <p class="empty">You log in with Google. Set a password first to change your email.</p>
            <?php endif ?>
        </section>

        <section class="card wide half">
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
<?php include 'bottom.php' ?>
