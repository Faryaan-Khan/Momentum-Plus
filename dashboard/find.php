<?php
// Everything the search can find: title, where it is, link, picture, colour, and other words people may type.
// The part after # is the id or name of what the page scrolls to. tests/login.sh checks that all of them exist
function finds(array $habits, array $activities, $today) {
    $finds = [
        // The first ones are also the suggestions
        ['Dashboard', 'Page', './', 'grid', 'purple', 'home start overview'],
        ['My Habits', 'Page', 'habits.php', 'list', 'purple', 'edit rename delete list'],
        ['Daily Log', 'Page', 'log.php', 'calendar', 'purple', 'history diary past'],
        ['Fitness', 'Page', 'fitness.php', 'chart', 'purple', 'exercise sport workout training'],
        ['Rewards', 'Page', 'rewards.php', 'trophy', 'purple', 'badges prizes'],
        ['New Habit', 'Add a habit', '#habit-form', 'tasks', 'green', 'create start'],
        ['Log an Activity', 'Fitness', 'fitness.php#log', 'run', 'coral', 'add exercise sport workout ' . implode(' ', array_keys(EXERCISE_ICONS))],
        ['Streak Journey', 'Page', 'fires.php', 'flame', 'coral', 'fire fires road map days in a row'],
        ['Achievement Journey', 'Page', 'medals.php', 'trophy', 'amber', 'medal medals milestone road map'],
        ['Profile', 'Page', 'profile.php', 'user', 'sky', 'account settings'],

        ['Mood', 'Dashboard', './#mood1', 'mood-4', 'pink', 'feeling ' . implode(' ', MOODS)],
        ['Sleep', 'Dashboard', './#SleepHours', 'moon', 'iris', 'hours slept bed'],
        ['Water', 'Dashboard', './#WaterLitres', 'drop', 'sky', 'litres drink'],
        ['Steps', 'Dashboard', './#Steps', 'walk', 'coral', 'walked walking'],
        ['How You Felt', 'Mood graph', './#feels', 'mood-4', 'pink', 'chart average'],
        ['Hours Slept', 'Sleep graph', './#nights', 'moon', 'iris', 'chart average night'],
        ['Water Drunk', 'Water graph', './#sips', 'drop', 'sky', 'chart average litres lagoon'],
        ['Daily Steps', 'Steps graph', './#strides', 'walk', 'coral', 'chart average desert'],
        ["Today's Habits", 'Dashboard', './#todo', 'tasks', 'purple', 'tick done skip to do'],
        ['Active habits', 'Dashboard', './#active-habits', 'list', 'blue', 'number count'],
        ['Habits logged', 'Dashboard', './#habits-logged', 'book', 'amber', 'number count completed'],
        ['Day streak', 'Dashboard', './#box-fires', 'flame', 'coral', 'fire current'],
        ['Active badges', 'Dashboard', './#box-medals', 'trophy', 'slate', 'medal number count'],
        ["Today's Target", 'Dashboard', './#target', 'chart', 'green', 'percent progress globe goal'],
        ['Habits Completed', "Today's Target graph", './#blooms', 'chart', 'green', 'chart garden tree blossom'],
        ['Activity Minutes', 'Dashboard', './#run', 'run', 'amber', 'weekly goal exercise stadium'],
        ['Active Minutes', 'Activity Minutes graph', './#trail', 'run', 'amber', 'chart mountains exercise'],
        ['Upcoming Badges', 'Dashboard', './#upcoming', 'trophy', 'amber', 'next goals'],
        ['See Badges', 'Dashboard', './#badges', 'trophy', 'slate', 'medal earn'],
        ['Recent Activity', 'Dashboard', './#recent', 'calendar', 'rose', 'latest last'],
        ['Current streak', 'Dashboard', './#streak', 'flame', 'coral', 'fire'],
        ['Best streak', 'Dashboard', './#best', 'flame', 'coral', 'fire highest record'],
        ['Achievement', 'Dashboard', './#achievement', 'trophy', 'amber', 'medal milestone'],

        ['Last 30 Days', 'Daily Log', 'log.php#days', 'calendar', 'purple', 'month table history'],
        ['Minutes this week', 'Fitness', 'fitness.php#fit-watch', 'chart', 'blue', 'exercise stopwatch'],
        ['Activities in 30 days', 'Fitness', 'fitness.php#fit-bell', 'kettlebell', 'amber', 'exercise number count month'],
        ['Steps this week', 'Fitness', 'fitness.php#fit-shoe', 'walk', 'slate', 'walked'],
        ['Steps a day', 'Fitness', 'fitness.php#fit-gauge', 'walk', 'sky', 'average'],
        ['Activity', 'Log an Activity', 'fitness.php#name', 'run', 'coral', 'exercise sport kind'],
        ['Minutes', 'Log an Activity', 'fitness.php#minutes', 'run', 'coral', 'time duration'],
        ['Day', 'Log an Activity', 'fitness.php#day', 'calendar', 'coral', 'date'],
        ['Activity Minutes', 'Smartwatch on Fitness', 'fitness.php#watch', 'heart', 'coral', 'clock circles most active'],
        ['Last 30 Days', 'Activities on Fitness', 'fitness.php#history', 'calendar', 'coral', 'month history delete'],

        ['Your Streaks', 'Rewards', 'rewards.php#streaks', 'flame', 'coral', 'days in a row'],
        ['Notifications', 'Page', 'notifications.php', 'bell', 'rose', 'messages alerts reminders'],
        ['To Do', 'Notifications', 'notifications.php#to-do', 'bell', 'rose', 'open today'],
        ['Earlier', 'Notifications', 'notifications.php#earlier', 'bell', 'rose', 'past'],
        ['Choose your picture', 'Profile', 'profile.php#picture', 'user', 'sky', 'photo avatar image own upload'],
        ['Your Details', 'Profile', 'profile.php#details', 'user', 'sky', 'personal information'],
        ['First name', 'Profile', 'profile.php#name', 'user', 'sky', ''],
        ['Last name', 'Profile', 'profile.php#last', 'user', 'sky', 'surname'],
        ['Date of birth', 'Profile', 'profile.php#dob', 'calendar', 'sky', 'birthday age'],
        ['Gender', 'Profile', 'profile.php#gender', 'user', 'sky', ''],
        ['Email', 'Profile', 'profile.php#email-box', 'user', 'sky', 'mail address change'],
        ['Password', 'Profile', 'profile.php#password-box', 'user', 'sky', 'change security'],
        ['Delete Account', 'Profile', 'profile.php#leave', 'user', 'sky', 'remove erase close data privacy terms'],
    ];
    foreach (BADGES as $badge => $days) $finds[] = ["$badge badge", 'Rewards', 'rewards.php#' . strtolower($badge), 'trophy', 'amber', "$days days in a row"];
    foreach (FIRES as $name => $days) $finds[] = [$name, 'Streak Journey', 'fires.php#stop' . array_search($days, FIRE_STOPS), 'flame', 'coral', "fire $days day streak"];
    foreach (array_keys(MEDALS) as $i => $medal) $finds[] = ["$medal medal", 'Achievement Journey', 'medals.php#stop' . (($i + 1) * MEDAL_NEEDS - 1), 'trophy', 'amber', 'achievement'];
    foreach ($habits as $id => $habit) {
        $look = [CATEGORY_ICONS[$habit['Category']], CATEGORIES[$habit['Category']], $habit['Category']];
        $finds[] = [$habit['Name'], 'My Habits', "habits.php#manage$id", ...$look];
        $finds[] = [$habit['Name'], "Today's Habits", "./#habit$id", ...$look];
        $finds[] = [$habit['Name'], 'Your Streaks', "rewards.php#streak$id", ...$look];
    }
    // The newest of each kind
    foreach (array_reverse($activities) as $activity) $latest[mb_strtolower($activity['Name'])] = $activity;
    foreach ($latest ?? [] as $key => $activity) {
        [$color, $picture] = EXERCISE_ICONS[$key] ?? ['rose', 'heart'];
        $finds[] = [$activity['Name'], 'Last 30 Days, ' . day_name($activity['Day'], $today), "fitness.php#activity$activity[ActivityID]", $picture, $color, 'exercise activity'];
    }
    foreach (array_reverse(last_days($today, 30)) as $day) $finds[] = [day_name($day, $today), 'Open this day', "./?day=$day", 'calendar', 'purple', date('l j F Y', strtotime($day))];
    $finds[] = ['Log out', 'Leave Momentum+', '../php/logout.php', 'logout', 'slate', 'sign off exit'];
    return $finds;
}

// A function, so its names stay out of the page's way
function find_list(array $finds) {
    foreach ($finds as $i => [$name, $where, $link, $picture, $color, $words]): ?>
                <li class="<?= $color ?>" id="find<?= $i ?>" role="option" data-link="<?= $link ?>" data-words="<?= e($words) ?>"><?= icon($picture) ?><p><b><?= e($name) ?></b><small><?= e($where) ?></small></p></li>
<?php endforeach;
}
