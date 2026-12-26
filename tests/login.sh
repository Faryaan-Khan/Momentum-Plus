#!/bin/sh
# Usage: tests/login.sh http://localhost:10000   (needs an empty database)
set -eu
post() { curl -s -d "$2" "$BASE/php/$1.php"; }
expect() { case "$2" in *"$1"*) echo "ok: $1" ;; *) echo "FAILED: wanted '$1', got '$2'"; exit 1 ;; esac; }
BASE=$1
NEW="fname=<b>Test&email=t@example.com&dob=15/08/2000"

expect 'html/login.html' "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/")"
expect 'at least 6' "$(post register "$NEW&pwd=12345")"
expect 'dashboard' "$(post register "$NEW&pwd=123456")"
expect 'already registered' "$(post register "$NEW&pwd=123456")"
expect '"success":true' "$(post login 'email=t@example.com&pwd=123456')"
expect '"exists":true' "$(curl -s -d '{"email":"t@example.com"}' "$BASE/php/valmail.php")"
expect '"exists":false' "$(curl -s -d '{"email":"new@example.com"}' "$BASE/php/valmail.php")"

expect 'html/login.html' "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/dashboard/")"
expect 'google=' "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/php/google.php?code=fake&state=fake")"
SESSION=$(curl -s -c - -o /dev/null -d 'email=t@example.com&pwd=123456' "$BASE/php/login.php" | awk '$6 == "PHPSESSID" { print $7 }')
expect '&lt;b&gt;Test' "$(curl -s -b "PHPSESSID=$SESSION; tz=UTC" "$BASE/dashboard/")"
expect '<h2>&lt;b&gt;Test</h2>' "$(curl -s -b "PHPSESSID=$SESSION; tz=UTC" "$BASE/dashboard/")"

save() { curl -s -b "PHPSESSID=$SESSION; tz=UTC" -H 'X-Momentum: 1' -d "$1" "$BASE/dashboard/save.php"; }
page() { curl -s -b "PHPSESSID=$SESSION; tz=UTC" "$BASE/dashboard/$1"; }
expect 'Not allowed' "$(curl -s -b "PHPSESSID=$SESSION; tz=UTC" -d 'action=habit&name=Run&category=Fitness' "$BASE/dashboard/save.php")"
save 'action=habit&name=<i>Run&category=Fitness'
expect '&lt;i&gt;Run' "$(page habits.php)"
expect 'aria-label="Yesterday"' "$(page habits.php)"
expect '0 of 1 habits done' "$(page '')"
save 'action=log&id=1&value=done'
expect 'All done' "$(page '')"
ago() { date -u -d "-$1 days" +%F; }
save "action=log&id=1&value=done&day=$(ago 2)"
expect 'All done' "$(page "?day=$(ago 2)")"
expect 'last 3 days' "$(save "action=log&id=1&value=done&day=$(ago 5)")"
expect 'disabled' "$(page "?day=$(ago 5)")"
expect 'earlier day' "$(save 'action=log&id=1&value=done&day=2999-01-01')"
save 'action=day&field=Mood&value=5'
expect 'lanterns.svg#m5' "$(page '')"
expect 'Log your water' "$(page '')"
save 'action=day&field=WaterLitres&value=2'
expect 'id="water-reel"' "$(page '?water=30')"
save 'action=day&field=SleepHours&value=7.5'
expect '7.5 h' "$(page log.php)"
expect '0 to 24 hours' "$(save 'action=day&field=SleepHours&value=25')"
expect '0 to 24 hours' "$(save 'action=day&field=SleepHours&value=7.55')"
expect '0 to 10 litres' "$(save 'action=day&field=WaterLitres&value=-1')"
expect '0 to 60,000 steps' "$(save 'action=day&field=Steps&value=abc')"
expect '0 to 60,000 steps' "$(save 'action=day&field=Steps&value=60001')"
expect '0 to 60,000 steps' "$(save 'action=day&field=Steps&value=12.5')"
expect '0 to 60,000 steps' "$(save 'action=day&field=Steps&value=1e3')"
expect '0 to 60,000 steps' "$(save 'action=day&field=Steps&value[]=5')"
expect 'five moods' "$(save 'action=day&field=Mood&value=0')"
expect '7.5 h' "$(page log.php)"
save 'action=activity&name=Yoga&minutes=45'
expect 'Yoga' "$(page fitness.php)"
# An activity can be up to 30 days old. A day of slack, because the test and the site can disagree on today
expect 'last 30 days' "$(save 'action=activity&name=Yoga&minutes=45&day=2005-05-01')"
expect 'last 30 days' "$(save "action=activity&name=Yoga&minutes=45&day=$(date -u -d '-31 days' +%F)")"
expect 'saved' "saved$(save "action=activity&name=Yoga&minutes=45&day=$(date -u -d '-28 days' +%F)")"
# All activities of a day together fit in its 24 hours
expect 'minutes left' "$(save 'action=activity&name=Yoga&minutes=1440')"
expect 'between 1 and 1440' "$(save 'action=activity&name=Yoga&minutes=10000')"
# A typed activity joins the list, once
save 'action=activity&name=Boxing&minutes=20'
save 'action=activity&name=boxing&minutes=20'
expect 'listed 1 time' "listed $(page fitness.php | grep -A99 'id="names"' | grep -ic '<b>boxing</b></li>') time"
save 'action=activity&name=Yoga&minutes=20'
save 'action=activity&name=Rowing&minutes=20'
expect 'Yoga' "$(page fitness.php | grep -A1 'id="names"')"
expect '1 of 7 days' "$(page rewards.php)"
expect '6 more days' "$(page fires.php)"
expect '4 more habits' "$(page medals.php)"
expect 'data-streak="1"' "$(page rewards.php)"

# Notifications and profile
expect 'All done for today' "$(page notifications.php)"
save 'action=avatar&value=omar'
expect 'people/omar.svg' "$(page '')"
expect 'Pick one' "$(save 'action=avatar&value=../omar')"
photo() { curl -s -b "PHPSESSID=$SESSION; tz=UTC" -H 'X-Momentum: 1' -F action=photo -F "photo=@$1" "$BASE/dashboard/save.php"; }
save 'action=profile&name=Ada&last=Bee&gender=Female&dob=2000-02-29'
expect 'value="2000-02-29"' "$(page profile.php)"
expect 'id="achievement"' "$(page profile.php)"
expect 'fire-1.svg' "$(page profile.php)"
expect 'gender does not look right' "$(save 'action=profile&name=Ada&dob=2999-01-01')"
expect 'did not work' "$(photo "$0")"
photo "$(dirname "$0")/photo.jpg"
expect 'same picture' "$(page photo.php | cmp - "$(dirname "$0")/photo.jpg" && echo same picture)"
expect 'not right' "$(save 'action=email&email=new@example.com&password=wrong1')"
expect 'do not match' "$(save 'action=password&password=123456&new=654321&repeat=111111')"

# Another user must not see or change these
OWNER=$SESSION
SESSION=$(curl -s -c - -o /dev/null -d 'fname=Other&email=o@example.com&dob=15/08/2000&pwd=123456' "$BASE/php/register.php" | awk '$6 == "PHPSESSID" { print $7 }')
save 'action=log&id=1&value='
save 'action=habit&id=1&name=Stolen&category=Study'
save 'action=delete_habit&id=1'
save 'action=delete_activity&id=1'
expect 'Start with one' "$(page '')"
expect '404' "$(curl -s -o /dev/null -w '%{http_code}' -b "PHPSESSID=$SESSION; tz=UTC" "$BASE/dashboard/photo.php")"
expect 'already uses' "$(save 'action=email&email=t@example.com&password=123456')"
save 'action=email&email=o2@example.com&password=123456'
SESSION=$(curl -s -c - -o /dev/null -b "PHPSESSID=$SESSION; tz=UTC" -H 'X-Momentum: 1' -d 'action=password&password=123456&new=654321&repeat=654321' "$BASE/dashboard/save.php" | awk '$6 == "PHPSESSID" { print $7 }')
expect 'o2@example.com' "$(page profile.php)"
expect '"success":true' "$(post login 'email=o2@example.com&pwd=654321')"
SESSION=$OWNER
expect 'All done' "$(page '')"
expect '&lt;i&gt;Run' "$(page habits.php)"
expect 'Yoga' "$(page fitness.php)"
# Everything the search offers must exist on its page
LINKS=$(page '' | grep -o 'data-link="[^"]*#[^"]*"' | sed 's/.*="//; s/"$//')
expect 'habits.php#manage1' "$LINKS"
expect 'fitness.php#activity' "$LINKS"
for file in $(echo "$LINKS" | sed 's/#.*//' | sort -u); do
    HTML=$(page "$file")
    for part in $(echo "$LINKS" | grep "^$file#" | sed 's/.*#//'); do
        case "$HTML" in *"id=\"$part\""* | *"name=\"$part\""*) ;; *) expect "$part" "nothing with this name on $file" ;; esac
    done
    echo "ok: search finds its way in $file"
done
save 'action=delete_habit&id=1'
expect 'Start with one' "$(page habits.php)"

# The wrong password on the profile page was the first of five
for _ in 1 2 3 4; do expect 'Invalid' "$(post login 'email=t@example.com&pwd=wrong')"; done
expect 'Too many' "$(post login 'email=t@example.com&pwd=123456')"
