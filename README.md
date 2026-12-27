# Momentum+

A habit tracker with a soft, neumorphic interface, built with PHP and MySQL.

[![Tests](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml/badge.svg)](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml)
[![Release](https://img.shields.io/github/v/release/Faryaan-Khan/Momentum-Plus?include_prereleases&label=release&color=3d4468)](https://github.com/Faryaan-Khan/Momentum-Plus/releases)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777bb4?logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479a1?logo=mysql&logoColor=white)

![Momentum+ login and sign-up pages](docs/banner.png)

> **In active development.** Everything below works today when you run it locally. The next step is putting it online.

**[Try the components](https://faryaan-khan.github.io/Momentum-Plus/demo/)** in your browser, or see [every page and component](docs/README.md) in the gallery.

![Momentum+ dashboard](docs/dashboard.png)

![My Habits: a photo for each category, the last seven days and the streak](docs/gallery/habit-boxes.png)

![Habits Completed: every day is a blossom tree, taller when more habits were done](docs/gallery/garden.png)

![Active Minutes: every day is a mountain, higher with more minutes](docs/gallery/mountains.png)

![Water Drunk: an underwater lagoon where every day is a jellyfish, higher with more water](docs/gallery/water.png)

![Daily Steps: footprints walk over desert dunes from day to day](docs/gallery/steps.png)

![The Streak Journey, with the user's picture just past Inferno](docs/fire-road.png)

## Features

| Feature | Status |
|---|---|
| Sign-up, login and logout | Ready |
| Google login | Built, needs its keys (see [Google login](#google-login)) |
| Setup for hosting on Render | Ready, [not online yet](https://github.com/Faryaan-Khan/Momentum-Plus/issues/5) |
| Dashboard with a glass globe for today, a stadium for your week, and a graph for everything: a garden, mountains, a night sky, lanterns, a lagoon and a walk over the dunes | Ready |
| Notifications for habits, badges and weekly results | Ready |
| Search that finds your habits, activities and every part of every page | Ready |
| Profile with 16 pictures or your own, details, email and password | Ready |
| Confirming your email at sign-up, and a link when you forget your password | Ready, switched on with the live site |
| Habits: pick a category, tap an idea or type your own, then tick off or skip | Ready |
| Mood, sleep, water and steps, saved in one tap | Ready |
| Filling in days you forgot (habits up to 3 days back) | Ready |
| Fitness log with a smartwatch for your minutes, its own calendar and a list that remembers your activities | Ready |
| What you do most comes first in your lists | Ready |
| Works without a mouse, with keyboard shortcuts | Ready |
| Night mode | Being redone, so its button is off for now |
| Streaks, and Bronze, Silver and Gold badges | Ready |
| Six streak fires and four medals, each with a journey that shows how far you are | Ready |

### Account security

- Passwords are stored as hashes, never as plain text.
- Every query that takes user input is a prepared statement.
- Five wrong passwords lock an account for 15 minutes.
- The session ID is renewed at login, and a new password logs out every other device.
- Trying many passwords or emails from one place is slowed down.
- Links in emails work once, for a short time, and are stored as hashes.
- The live site tells browsers to run only its own scripts, so code that someone sneaks into a page does nothing.
- Google login opens an existing password account only after its password was entered once.
- Each user can only see and change their own data, and a test checks it.

## How it works

```mermaid
flowchart TB
    A[Browser<br>HTML, CSS, JavaScript] -->|form data| B[PHP 8.2 on Apache]
    B -->|JSON reply| A
    B <-->|prepared statements| C[(MySQL)]
```

| Folder | Contents |
|---|---|
| `html/` | Pages, styles and form checks |
| `php/` | Sign-up, login and logout |
| `dashboard/` | Dashboard, habits, daily log, fitness, rewards, notifications and profile pages |
| `config/` | Database connection |
| `database/` | Table definitions |
| `demo/` | Page to try the components, published on GitHub Pages |
| `docs/` | Screenshots and the [gallery](docs/README.md) |
| `tests/` | Site and streak tests |

## Run it locally

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.2.

1. Clone the repo into the XAMPP web folder:

   ```sh
   git clone https://github.com/Faryaan-Khan/Momentum-Plus.git C:/xampp/htdocs/momentum-plus
   ```

2. Start Apache and MySQL in the XAMPP Control Panel.
3. Import `database/schema.sql` in [phpMyAdmin](http://localhost/phpmyadmin).
4. Open http://localhost/momentum-plus/

The default settings match XAMPP. To use another database, set `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` and, for an encrypted connection, `DB_SSL_CA`.

Emails go through [Brevo](https://www.brevo.com). Set `BREVO_API_KEY` and `MAIL_FROM`, and `SITE_URL` if the site does not run on Render. Without them, sign-up works without confirming the email.

### Google login

1. Create an OAuth client of type "Web application" in the [Google Cloud console](https://console.cloud.google.com/auth/clients).
2. Add your address followed by `/php/google.php` as an authorized redirect URI, for example `http://localhost/momentum-plus/php/google.php`.
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` as environment variables. Without them, the button says Google login is not set up yet.

### Updating an older database

Run the lines for every version after yours, once and in order.

```sql
-- v0.2
ALTER TABLE Users MODIFY DOB DATE NULL, ADD COLUMN GoogleID VARCHAR(255) NULL UNIQUE;
-- v0.3
ALTER TABLE Users ADD COLUMN Gender VARCHAR(20) NULL, ADD COLUMN Avatar VARCHAR(10) NOT NULL DEFAULT 'default', ADD COLUMN Photo MEDIUMBLOB NULL;
```

For v0.10, run `database/schema.sql` again. It adds the new tables and leaves the ones you have alone. Everyone has to log in once more.

## Tests

Every pull request builds the Docker image and tests sign-up, login, saving, privacy between users, the account lock and common attacks against MySQL 8. To run the same tests against an empty database:

```sh
php tests/streaks.php
php tests/google.php
sh tests/login.sh http://localhost/momentum-plus
```

`tests/security.sh` expects the settings of the live site, so run it against the Docker image:

```sh
sh tests/security.sh http://localhost:10000
```

## Project history

| Date | What happened |
|---|---|
| January 2026 | First prototype, built as a group project: [v0.0.1](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.0.1) |
| By March 2026 | New login, sign-up and dashboard design by Faryaan Khan, and this repo created |
| December 2026 | Login, sign-up and dashboard published here, with tests and hosting setup |
| December 2026 | The full habit tracker: [v0.1.0](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.1.0) |
| December 2026 | Better login and sign-up: [v0.2](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.2) |
| December 2026 | Notifications and profile: [v0.3](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.3) |
| December 2026 | Metal and diamond badges, and a nicer profile: [v0.4](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.4) |
| December 2026 | Streak fires, medals and their roads: [v0.5](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.5) |
| December 2026 | A living dashboard: [v0.6](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.6) |
| December 2026 | A stadium, mountains and a new Fitness page: [v0.7](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.7) |
| December 2026 | A lagoon, a desert walk, lanterns and a smartwatch: [v0.8](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.8) |
| December 2026 | Habits with photos, a search for everything and keyboard shortcuts: [v0.9](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.9) |
| Next | v1.0: all design changes and the live site |

### Versions

| [v0.0.1](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.0.1): first prototype | [v0.1.0](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.1.0): the habit tracker | [v0.2](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.2): better login | [v0.3](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.3): profile | [v0.4](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.4): metal badges | [v0.5](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.5): fires and roads | [v0.6](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.6): living dashboard | [v0.7](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.7): stadium and mountains | [v0.8](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.8): lagoon and desert | [v0.9](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.9): photo habits |
|---|---|---|---|---|---|---|---|---|---|
| <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.0.1/docs/v0.0.1-prototype-login.png" alt="The orange login page of v0.0.1" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.1.0/docs/dashboard.png" alt="The purple dashboard of v0.1.0" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.2/docs/login.png" alt="The login and sign-up pages of v0.2" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.3/docs/profile.png" alt="The profile page of v0.3" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.4/docs/rewards.png" alt="The Rewards page of v0.4" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.5/docs/dashboard.png" alt="The dashboard of v0.5 with a purple fire and a silver medal" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.6/docs/dashboard.png" alt="The dashboard of v0.6 with glass boxes and a globe of blossom" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.7/docs/gallery/dashboard.png" alt="The dashboard of v0.7 with a globe of blossom next to a stadium" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.8/docs/gallery/water.png" alt="The water graph of v0.8: jellyfish in a lagoon" width="400"> | <img src="https://github.com/Faryaan-Khan/Momentum-Plus/raw/v0.9/docs/gallery/habits.png" alt="My Habits of v0.9, with a photo for each category" width="400"> |

## Credits

Momentum+ began as a university group project by Hammad Hassan, Fathima Wazna Mohamed Sarafathulla, Faryaan Khan Boodhoo and Maria Saibaa. The v0.0.1 code comes from that project: [imhammad/momentum-plus](https://github.com/imhammad/momentum-plus).

This version is designed and maintained by [Faryaan Khan](https://github.com/Faryaan-Khan).

- Login and sign-up pages designed by Faryaan Khan, starting from the neumorphism form in [Colorlib login-forms](https://github.com/puikinsh/login-forms) by Aigars Silkalns. The sign-up fields, date picker, extra styling and PHP connection were added for Momentum+.
- Date picker from [Neumorphism UI](https://github.com/themesberg/neumorphism-ui-bootstrap) by Themesberg (MIT).

The habit photos are CC0, from StockSnap: [water](https://stocksnap.io/photo/glass-water-SVHF6MUWVZ) by Krzysztof Puszczyński, [food](https://stocksnap.io/photo/apple-fruit-HBYTKRWJZB) by The World is a Stage, [fitness](https://stocksnap.io/photo/hiking-hikers-820A2B4E00) by David Marcu, [study](https://stocksnap.io/photo/books-reading-CN63QSUO8C) by Aaron Burden, [sleep](https://stocksnap.io/photo/moon-night-DVJ8TI7H1H) by Free Nature Stock, [lotus](https://stocksnap.io/photo/flowers-nature-BBJRN5PXFN) by Tj Holowaychuk, [plan](https://stocksnap.io/photo/writing-hand-2FRRD2PUVA) by Kristin Hardwick.
