#!/bin/sh
# Usage: tests/login.sh http://localhost:10000   (needs an empty database)
set -eu
post() { curl -s -d "$2" "$BASE/php/$1.php"; }
expect() { case "$2" in *"$1"*) echo "ok: $1" ;; *) echo "FAILED: wanted '$1', got '$2'"; exit 1 ;; esac; }
BASE=$1
NEW="fname=<b>Test&email=t@example.com&dob=15/08/2000"

expect 'html/login.html' "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/")"
expect 'at least 6' "$(post register "$NEW&pwd=12345")"
expect '"success":true' "$(post register "$NEW&pwd=123456")"
expect 'already registered' "$(post register "$NEW&pwd=123456")"
expect '"success":true' "$(post login 'email=t@example.com&pwd=123456')"

expect 'html/login.html' "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/dashboard/")"
SESSION=$(curl -s -c - -o /dev/null -d 'email=t@example.com&pwd=123456' "$BASE/php/login.php" | awk '$6 == "PHPSESSID" { print $7 }')
expect '&lt;b&gt;Test' "$(curl -s -b "PHPSESSID=$SESSION" "$BASE/dashboard/")"

for _ in 1 2 3 4 5; do expect 'Invalid' "$(post login 'email=t@example.com&pwd=wrong')"; done
expect 'Too many' "$(post login 'email=t@example.com&pwd=123456')"
