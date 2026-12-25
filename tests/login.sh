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
expect '&lt;b&gt;Test' "$(curl -s -b "PHPSESSID=$SESSION" "$BASE/dashboard/")"

save() { curl -s -b "PHPSESSID=$SESSION" -H 'X-Momentum: 1' -d "$1" "$BASE/dashboard/save.php"; }
page() { curl -s -b "PHPSESSID=$SESSION" "$BASE/dashboard/$1"; }
expect 'Not allowed' "$(curl -s -b "PHPSESSID=$SESSION" -d 'action=habit&name=Run&category=Fitness' "$BASE/dashboard/save.php")"
save 'action=habit&name=<i>Run&category=Fitness'
expect '&lt;i&gt;Run' "$(page habits.php)"
expect 'aria-label="Yesterday"' "$(page habits.php)"
expect '0 of 1 habits done' "$(page '')"
save 'action=log&id=1&value=done'
expect 'All done' "$(page '')"
expect 'earlier day' "$(save 'action=log&id=1&value=done&day=2999-01-01')"
save 'action=day&field=Mood&value=5'
save 'action=day&field=SleepHours&value=7.5'
expect '7.5 h' "$(page log.php)"
expect 'does not look right' "$(save 'action=day&field=SleepHours&value=25')"
save 'action=activity&name=Yoga&minutes=45'
expect 'Yoga' "$(page fitness.php)"
expect '1 of 7 days' "$(page rewards.php)"

# Another user must not see or change these
OWNER=$SESSION
SESSION=$(curl -s -c - -o /dev/null -d 'fname=Other&email=o@example.com&dob=15/08/2000&pwd=123456' "$BASE/php/register.php" | awk '$6 == "PHPSESSID" { print $7 }')
save 'action=log&id=1&value='
save 'action=habit&id=1&name=Stolen&category=Study'
save 'action=delete_habit&id=1'
save 'action=delete_activity&id=1'
expect 'Start with one' "$(page '')"
SESSION=$OWNER
expect 'All done' "$(page '')"
expect '&lt;i&gt;Run' "$(page habits.php)"
expect 'Yoga' "$(page fitness.php)"
save 'action=delete_habit&id=1'
expect 'Start with one' "$(page habits.php)"

for _ in 1 2 3 4 5; do expect 'Invalid' "$(post login 'email=t@example.com&pwd=wrong')"; done
expect 'Too many' "$(post login 'email=t@example.com&pwd=123456')"
