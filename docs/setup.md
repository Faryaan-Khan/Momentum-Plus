# Set up Momentum+

## Run it locally

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.2 or newer.

1. Clone the repo into the XAMPP web folder:

   ```sh
   git clone https://github.com/Faryaan-Khan/Momentum-Plus.git C:/xampp/htdocs/momentum-plus
   ```

2. Start Apache and MySQL in the XAMPP Control Panel.
3. Import `database/schema.sql` in [phpMyAdmin](http://localhost/phpmyadmin).
4. Open http://localhost/momentum-plus/

The default settings match XAMPP. To use another database, set `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` and, for an encrypted connection, `DB_SSL_CA`.

## Run it with Docker

The image listens on port 10000 and needs a MySQL database.

```sh
docker build -t momentum .
docker run -p 10000:10000 -e DB_HOST=... -e DB_USER=... -e DB_PASSWORD=... momentum
```

## Emails

Emails go through [Brevo](https://www.brevo.com). Set `BREVO_API_KEY` and `MAIL_FROM`, and `SITE_URL` if the site does not run on Render. Without them, sign-up works without confirming the email.

## Google login

1. Create an OAuth client of type "Web application" in the [Google Cloud console](https://console.cloud.google.com/auth/clients).
2. Add your address followed by `/php/google.php` as an authorized redirect URI, for example `http://localhost/momentum-plus/php/google.php`.
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` as environment variables. Without them, the button says Google login is not set up yet.

## Updating an older database

Run the lines for every version after yours, once and in order.

```sql
-- v0.2
ALTER TABLE Users MODIFY DOB DATE NULL, ADD COLUMN GoogleID VARCHAR(255) NULL UNIQUE;
-- v0.3
ALTER TABLE Users ADD COLUMN Gender VARCHAR(20) NULL, ADD COLUMN Avatar VARCHAR(10) NOT NULL DEFAULT 'default', ADD COLUMN Photo MEDIUMBLOB NULL;
```

For v0.10, run `database/schema.sql` again. It adds the new tables and leaves the ones you have alone. Everyone has to log in once more.

## Tests

Every pull request builds the Docker image and tests sign-up, login, emails, saving, privacy between users, the account lock and common attacks against MySQL 8. To run the same tests against an empty database:

```sh
php tests/streaks.php
php tests/google.php
sh tests/login.sh http://localhost/momentum-plus
```

`tests/security.sh` expects the settings of the live site, so run it against the Docker image:

```sh
sh tests/security.sh http://localhost:10000
```

`tests/email.sh` needs the pretend mail service in `tests/mailbox.php`. Its first lines say how to start both.

`tests/browsers.js` uses the whole site like a person would, in the engines of Safari, Firefox and Chrome:

```sh
npm install --no-save playwright && npx playwright install
node tests/browsers.js http://localhost:10000
```
