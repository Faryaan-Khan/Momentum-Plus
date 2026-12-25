<?php
include 'start.php';
$title = 'Profile';
$habits = load_habits($userID, $today);
$age = $user['DOB'] ? date_diff(date_create($user['DOB']), date_create($today))->y : null;
$streak = $habits ? max(array_column($habits, 'streak')) : 0;
$badges = count_badges($habits);
[$medal, $next, $left, $medalBar] = medal($habits);
$metal = strtolower($medal ?? 'none');
[$level, $fire, $nextFire, $daysLeft, $fireBar] = fire($streak);
$long = long_time($streak, $today);
include 'top.php';
?>
        <section class="card wide center">
            <?= avatar($user, null, 'large') ?>
            <h2><?= e($name) ?></h2>
            <p><?= e($user['Email']) ?></p>
            <div class="facts">
                <p><b><?= $age ?? '-' ?></b>Age</p>
                <div class="achievement <?= $level ? "fire$level" : 'none' ?>">
                    <button type="button" aria-expanded="false" aria-describedby="streak"><img class="fire" src="fire-<?= $level ?>.svg" alt="<?= $fire ?? 'No fire yet' ?>">Streak</button>
                    <div class="popup" id="streak" role="tooltip">
                        <img class="fire" src="fire-<?= $level ?>.svg" alt="">
                        <h3><?= $fire ?? 'No fire yet' ?></h3>
                        <p><?= $streak ? "<b>$streak</b> " . ($streak === 1 ? 'day' : 'days') . ' in a row' : 'Do a habit today to light it' ?></p>
                        <?= $long ? "<p>That's $long</p>" : '' ?>
                        <div class="bar <?= $level ? "fire$level" : 'none' ?>" style="--value:<?= $fireBar ?>"></div>
                        <small><?= $nextFire ? "$daysLeft more " . ($daysLeft === 1 ? 'day' : 'days') . " for $nextFire" : 'This is the highest fire' ?></small>
                    </div>
                </div>
                <?php // ?coin and ?hang load the picture twice, because one shared picture would restart its sparkles on every frame ?>
                <div class="achievement <?= $metal ?>">
                    <button type="button" aria-expanded="false" aria-describedby="achievement"><span class="coin"><img src="medal-<?= $metal ?>.svg?hang#hang" alt=""><span><img src="medal-<?= $metal ?>.svg?coin#coin" alt="<?= $medal ?? 'No medal yet' ?>"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><img src="medal-<?= $metal ?>.svg?coin#coin" alt=""></span></span>Achievement</button>
                    <div class="popup" id="achievement" role="tooltip">
                        <img class="medal" src="medal-<?= $metal ?>.svg" alt="">
                        <h3><?= $medal ?? 'No medal yet' ?></h3>
                        <?= $medal ? '<p>' . (!$next && $medalBar === 1 ? 'Maxed at ' . GOLD_MAX : 'Earned with ' . MEDAL_NEEDS) . ' ' . MEDALS[$medal] . 's</p>' : '' ?>
                        <p><b><?= $badges ?></b> active <?= $badges === 1 ? 'badge' : 'badges' ?></p>
                        <div class="bar <?= $metal ?>" style="--value:<?= $medalBar ?>"></div>
                        <small><?= $next ? $left : 'This is the highest medal' ?></small>
                    </div>
                </div>
            </div>
            <h3 class="pick-title">Choose your picture</h3>
            <div class="picks">
                <?php foreach (AVATARS as $choice => $label): ?>
                <?= $choice === 'boy' ? '<div class="reel"><button type="button" data-spin="-3" aria-label="Spin back">' . icon('chevron') . '</button><div class="strip">' : '' ?>
                <button type="button" aria-pressed="<?= $user['Avatar'] === $choice ? 'true' : 'false' ?>" <?= saves(['action' => 'avatar', 'value' => $choice]) ?>><?= avatar($user, $choice) . $label ?></button>
                <?php endforeach ?>
                </div><button type="button" data-spin="3" aria-label="Spin on"><?= icon('chevron') ?></button></div>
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
