#!/bin/sh
# Tries to get in, in ways that must not work. Only ever run it on your own test copy.
# Usage: tests/security.sh http://localhost:10000   (after login.sh, adds two accounts)
set -eu
BASE=$1
R=$(date +%s)
no() { case "$2" in *"$1"*) echo "FAILED: found '$1' in '$2'"; exit 1 ;; *) echo "ok: $3" ;; esac; }
yes() { case "$2" in *"$1"*) echo "ok: $3" ;; *) echo "FAILED, $3: wanted '$1', got '$2'"; exit 1 ;; esac; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
post() { f=$1; shift; curl -s "$@" "$BASE/php/$f.php"; }
login() { curl -s -c - -o /dev/null -d "email=$1&pwd=$2${3:-}" "$BASE/php/login.php" | awk '$6 == "PHPSESSID" { print $7 }'; }
save() { s=$1; shift; curl -s -b "PHPSESSID=$s; tz=UTC" -H 'X-Momentum: 1' "$@" "$BASE/dashboard/save.php"; }
page() { curl -s -b "PHPSESSID=$1; tz=UTC" "$BASE/dashboard/$2"; }

N="fname=Ann&dob=15/08/2000"
yes 'real date' "$(post register -d "fname=A&dob=31/02/2000&pwd=123456&email=a$R@example.com")" 'a day that does not exist is refused'
yes 'valid email' "$(post register -d "$N&pwd=123456&email=nonsense")" 'a wrong email is refused'
yes 'no spaces' "$(post register -d "$N&pwd=12%2034567&email=a$R@example.com")" 'a password with a space is refused'
yes 'shorter' "$(post register -d "$N&pwd=$(printf '%080d' 1)&email=a$R@example.com")" 'a password the hash would cut off is refused'
yes 'required' "$(post register -d "fname=%20&dob=15/08/2000&pwd=123456&email=a$R@example.com")" 'an empty name is refused'
yes 'Not allowed' "$(post register -d "$N&pwd[]=123456&email=a$R@example.com")" 'a list instead of a text is refused'
yes 'Not allowed' "$(post register -d "$N%00&pwd=123456&email=a$R@example.com")" 'a hidden zero character is refused'
yes 'Not allowed' "$(post login -d 'email[]=a&pwd[]=b')" 'a list at login is refused'
yes 'Not allowed' "$(post login -H 'Sec-Fetch-Site: cross-site' -d 'email=a&pwd=b')" 'another website cannot log someone in'
yes 'true' "$(post register -d "$N&pwd=123456&email=Ann$R@Example.com")" 'an account for the attacks'
yes 'true' "$(post register -d "$N&pwd=123456&email=eve$R@example.com")" 'an account for the attacker'
yes 'already' "$(post register -d "$N&pwd=123456&email=ANN$R@example.COM")" 'the same email in capitals is the same account'
yes 'Invalid' "$(post login --data-urlencode "email=ann$R@example.com' OR '1'='1" -d 'pwd=x')" 'SQL in the email does nothing'

A=$(login "ann$R@example.com" 123456)
EVE=$(login "eve$R@example.com" 123456)
save "$A" -d 'action=habit&name=Secret&category=Study' >/dev/null
ID=$(page "$A" habits.php | grep -o 'id="manage[0-9]*' | head -1 | tr -dc 0-9)
save "$EVE" -d "action=log&id=$ID&value=done" >/dev/null
save "$EVE" -d "action=habit&id=$ID&name=Stolen&category=Study" >/dev/null
save "$EVE" -d "action=delete_habit&id=$ID" >/dev/null
yes 'Secret' "$(page "$A" habits.php)" 'nobody can rename or delete the habit of someone else'
yes '0 of 1 habits done' "$(page "$A" '')" 'nobody can tick the habit of someone else'
no 'Secret' "$(page "$EVE" '')" 'nobody can see the habit of someone else'
save "$A" -d 'action=activity&name=Private run&minutes=5' >/dev/null
RUN=$(page "$A" fitness.php | grep -o 'id="activity[0-9]*' | head -1 | tr -dc 0-9)
save "$EVE" -d "action=delete_activity&id=$RUN" >/dev/null
yes 'Private run' "$(page "$A" fitness.php)" 'nobody can delete the activity of someone else'
save "$EVE" -d "action=profile&name=Eve&UserID=1&Email=x@example.com&Password=x" >/dev/null
yes "eve$R@example.com" "$(page "$EVE" profile.php)" 'extra fields in a form change nothing'
yes 'already uses' "$(save "$EVE" -d "action=email&email=ANN$R@example.com&password=123456")" 'nobody can take the email of someone else'
yes 'Pick today' "$(save "$A" -d "action=day&field=Mood&value=5&day=2999-01-01")" 'a day in the future is refused'
save "$A" --data-urlencode 'name="><script>alert(1)</script>' -d 'action=habit&category=Study' >/dev/null
for p in '' habits.php rewards.php notifications.php; do no '<script>alert' "$(page "$A" "$p")" "code in a name is not run on /$p"; done
yes 'did not save' "$(save "$A" --data-urlencode 'field=Mood=1,UserID' -d 'action=day&value=5')" 'SQL in a field name is refused'
yes 'did not save' "$(save "$A" -d 'action=habit&name[]=x&category=Study')" 'a list in a form is refused'
yes 'did not save' "$(save "$A" --data-binary 'action=habit&name=%ff%fe&category=Study')" 'broken letters are refused'
no 'Warning' "$(page "$A" '?day[]=1&sleep[]=1')" 'a strange address does not show errors'
yes 'did not work' "$(save "$A" -F action=photo -F "photo=@$0")" 'a file that is no picture is refused'
yes 'Not allowed' "$(curl -s -b "PHPSESSID=$A" -d 'action=habit&name=x&category=Study' "$BASE/dashboard/save.php")" 'another website cannot save'

FIXED=plantedplantedplantedplanted0001
yes 'login.html' "$(curl -s -o /dev/null -w '%{redirect_url}' -b "PHPSESSID=$FIXED" "$BASE/dashboard/")" 'an invented session is not logged in'
NEW=$(curl -s -c - -o /dev/null -b "PHPSESSID=$FIXED" -d "email=ann$R@example.com&pwd=123456" "$BASE/php/login.php")
no "$FIXED" "$NEW" 'a planted session is replaced at login'
yes '#HttpOnly' "$NEW" 'scripts cannot read the session cookie'
B=$(login "ann$R@example.com" 123456 '&remember=on')
A=$(save "$A" -c - -d 'action=password&password=123456&new=654321&repeat=654321' | awk '$6 == "PHPSESSID" { print $7 }')
yes '200' "$(code -b "PHPSESSID=$A; tz=UTC" "$BASE/dashboard/")" 'the device that changed the password stays logged in'
yes '302' "$(code -b "PHPSESSID=$B; tz=UTC" "$BASE/dashboard/")" 'a new password logs out the other devices'
curl -s -b "PHPSESSID=$EVE" "$BASE/php/logout.php" >/dev/null
yes '302' "$(code -b "PHPSESSID=$EVE" "$BASE/dashboard/")" 'after logging out the old cookie is worthless'

# Deleting an account
C=$(login "ann$R@example.com" 654321)
yes 'not right' "$(save "$A" -d 'action=delete_account&password=wrong')" 'an account is not deleted without its password'
yes 'not right' "$(save "$A" -d "action=delete_account&confirm=ann$R@example.com")" 'the email alone does not delete an account with a password'
yes 'Not allowed' "$(curl -s -b "PHPSESSID=$A" -d 'action=delete_account&password=654321' "$BASE/dashboard/save.php")" 'another website cannot delete an account'
yes 'Secret' "$(page "$A" habits.php)" 'and the habits are still there'
yes 'login.html?deleted' "$(save "$A" -o /dev/null -w '%{redirect_url}' -d 'action=delete_account&password=654321')" 'with the password it is deleted'
yes '302' "$(code -b "PHPSESSID=$A; tz=UTC" "$BASE/dashboard/")" 'which ends the login here'
yes '302' "$(code -b "PHPSESSID=$C; tz=UTC" "$BASE/dashboard/")" 'and on the other devices'
yes 'Invalid' "$(post login -d "email=ann$R@example.com&pwd=654321")" 'the account does not open anymore'
yes 'true' "$(post register -d "$N&pwd=123456&email=ann$R@example.com")" 'the email can sign up again'
A=$(login "ann$R@example.com" 123456)
no 'Secret' "$(page "$A" habits.php)" 'and starts with nothing'

# Twelve guesses at the same moment: only five are looked at
OUT=$(mktemp -d)
for i in 1 2 3 4 5 6 7 8 9 10 11 12; do post login -d "email=eve$R@example.com&pwd=wrong$i" > "$OUT/$i" & done; wait
[ "$(cat "$OUT"/* | grep -o 'Invalid' | wc -l)" -eq 5 ] && echo 'ok: many guesses at once do not get around the lock' || { echo 'FAILED: the lock let through:'; cat "$OUT"/*; exit 1; }
yes 'Too many' "$(post login -d "email=eve$R@example.com&pwd=123456")" 'after five wrong passwords even the right one waits'
rm -r "$OUT"

H=$(curl -s -D - -o /dev/null "$BASE/html/login.html")
for h in "script-src 'self'" "frame-ancestors 'none'" nosniff 'Strict-Transport-Security'; do yes "$h" "$H" "header $h"; done
yes '403' "$(code "$BASE/config/db.php")" 'the settings are closed'
for f in dashboard/top.php dashboard/data.php dashboard/start.php php/functions.php php/mail.php; do yes '403' "$(code "$BASE/$f")" "$f does not open on its own"; done
no 'Index of' "$(curl -s "$BASE/dashboard/people/")" 'folders are not listed'
C=$(code "$BASE/database/schema.sql"); [ "$C" = 404 ] || echo "note: database/ is served here ($C). The live image does not contain it"
for i in $(seq 1 65); do C=$(code -d '{"email":"x@example.com"}' "$BASE/php/valmail.php"); done
yes '429' "$C" 'trying out a list of emails is stopped'
