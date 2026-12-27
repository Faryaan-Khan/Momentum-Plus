#!/bin/sh
# Signing up, forgetting a password and changing an email, each through a link in an email. Only for your own test copy.
# Usage: MAILBOX=/tmp/mail.json tests/email.sh http://localhost:10000   (needs tests/mailbox.php and a site with
#        BREVO_API_KEY=test MAIL_FROM=site@example.com SITE_URL=https://momentum.test MAIL_API=http://127.0.0.1:9099)
set -eu
BASE=$1
R=$(date +%s)
DIR=$(mktemp -d)
yes() { case "$2" in *"$1"*) echo "ok: $3" ;; *) echo "FAILED, $3: wanted '$1', got '$2'"; exit 1 ;; esac; }
# Every test has its own address, so the limits for one address do not add up
as() { who=$1; f=$2; shift 2; curl -s -b "$DIR/$who" -c "$DIR/$who" -H "CF-Connecting-IP: $who-$R" "$@" "$BASE/php/$f.php"; }
token() { php -r 'preg_match("/#([0-9a-f]{64})/", json_decode(file_get_contents(getenv("MAILBOX")), true)["textContent"], $m); echo $m[1] ?? "";'; }
home() { curl -s -o /dev/null -w '%{http_code}' -b "$DIR/$1" "$BASE/dashboard/"; }
save() { who=$1; shift; curl -s -b "$DIR/$who" -c "$DIR/$who" -H "CF-Connecting-IP: $who-$R" -H 'X-Momentum: 1' "$@" "$BASE/dashboard/save.php"; }

ANN="ann$R@mail.test"
NEW="fname=Ann&dob=15/08/2000&pwd=first-pass"
yes 'confirm.html' "$(as ann register -d "$NEW&email=$ANN")" 'a new account has to be confirmed'
yes '302' "$(home ann)" 'the dashboard stays closed until then'
yes 'Invalid' "$(as ann login -d "email=$ANN&pwd=first-pass")" 'login stays closed until then'
yes '"waiting":true' "$(as ann valmail -d "{\"email\":\"$ANN\"}")" 'the login page knows that an email is waiting'
yes 'https://momentum.test/html/confirm.html#' "$(cat "$MAILBOX" | tr -d '\\')" 'the link goes to the real site'
T=$(token)
yes '"password":true' "$(as phone confirm -d "token=$T")" 'another device has to enter the password'
yes 'not the password' "$(as phone confirm -d "token=$T&pwd=wrong")" 'a wrong password there is refused'
yes 'dashboard' "$(as ann confirm -d "token=$T")" 'the same browser opens the account with one click'
yes '200' "$(home ann)" 'and is logged in'
yes 'already used' "$(as ann confirm -d "token=$T")" 'the link works once'
yes 'already registered' "$(as eve register -d "$NEW&email=$ANN")" 'a taken email is refused'

as eve register -d "fname=Eve&dob=15/08/2000&pwd=eves-pass&email=bob$R@mail.test" >/dev/null
yes '"password":true' "$(as bob confirm -d "token=$(token)")" 'the owner of an email does not open an account made by a stranger'
as bob register -d "fname=Bob&dob=15/08/2000&pwd=bobs-pass&email=bob$R@mail.test" >/dev/null
yes 'dashboard' "$(as bob confirm -d "token=$(token)")" 'and can still sign up'
yes 'Invalid' "$(as eve login -d "email=bob$R@mail.test&pwd=eves-pass")" 'the password of the stranger does not work'
as phone register -d "fname=Pia&dob=15/08/2000&pwd=pias-pass&email=pia$R@mail.test" >/dev/null
yes 'dashboard' "$(as tablet confirm -d "token=$(token)&pwd=pias-pass")" 'on another device the right password opens the account'

echo '{"textContent":""}' > "$MAILBOX"
yes 'true' "$(as forgetful forgot -d "email=nobody$R@mail.test")" 'an unknown email gets the same answer'
yes '{"textContent":""}' "$(cat "$MAILBOX")" 'but no email'
as forgetful forgot -H 'Host: evil.test' -d "email=$ANN" >/dev/null
yes 'https://momentum.test/html/reset.html#' "$(cat "$MAILBOX" | tr -d '\\')" 'a false host name does not get into the email'
T=$(token)
as forgetful forgot -d "email=$ANN" >/dev/null
T2=$(token)
yes 'already used' "$(as forgetful confirm -d "token=$T")" 'a password link does not confirm an email'
yes 'at least 6' "$(as forgetful reset -d "token=$T&pwd=123")" 'a short password is refused'
yes 'login.html' "$(as forgetful reset -d "token=$T&pwd=second-pass")" 'the link sets a new password'
yes '302' "$(home ann)" 'which logs out the other devices'
yes 'already used' "$(as forgetful reset -d "token=$T&pwd=third-pass")" 'the link works once'
yes 'already used' "$(as forgetful reset -d "token=$T2&pwd=third-pass")" 'an older link stops working too'
yes 'already used' "$(as forgetful reset -d "token=&pwd=third-pass")" 'an empty link does nothing'
yes 'Invalid' "$(as ann login -d "email=$ANN&pwd=first-pass")" 'the old password is refused'
yes 'true' "$(as ann login -d "email=$ANN&pwd=second-pass")" 'the new password works'

save ann -d "action=email&password=second-pass&email=new$R@mail.test"
T=$(token)
yes 'true' "$(as other login -d "email=$ANN&pwd=second-pass")" 'the old email still works before the click'
yes '"login":true' "$(as bob confirm -d "token=$T")" 'nobody else can confirm it'
yes 'profile.php' "$(as ann confirm -d "token=$T")" 'the click changes the email'
yes 'true' "$(as other login -d "email=new$R@mail.test&pwd=second-pass")" 'the new email works'

yes 'could not be sent' "$(as c register -d "$NEW&email=broken@mail.test")" 'a failed email is not hidden'
yes 'Not allowed' "$(as c forgot -H 'Sec-Fetch-Site: cross-site' -d "email=$ANN")" 'another website cannot ask for an email'
for i in 1 2 3 4; do C=$(as "flood$i" forgot -d "email=full$R@mail.test"); done
yes 'Too many' "$C" 'nobody can fill the mailbox of someone else'
rm -r "$DIR"
