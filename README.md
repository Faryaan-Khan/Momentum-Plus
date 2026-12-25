# Momentum+

A habit tracker with a soft, neumorphic interface, built with PHP and MySQL.

[![Tests](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml/badge.svg)](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml)
[![Release](https://img.shields.io/github/v/release/Faryaan-Khan/Momentum-Plus?include_prereleases&label=release&color=3d4468)](https://github.com/Faryaan-Khan/Momentum-Plus/releases)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777bb4?logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479a1?logo=mysql&logoColor=white)

![Momentum+ login and sign-up pages](docs/banner.png)

> **In active development.** Sign-up and login work today. The dashboard design is in place and shows sample data until the backend is connected.

![Momentum+ dashboard with sample data](docs/dashboard.png)

## Features

| Feature | Status |
|---|---|
| Sign-up, login and logout | Ready |
| Setup for hosting on Render | Ready, [not online yet](https://github.com/Faryaan-Khan/Momentum-Plus/issues/5) |
| Dashboard | Design ready, [real data next](https://github.com/Faryaan-Khan/Momentum-Plus/issues/4) |
| Habits, daily check-ins and streaks | [Planned](https://github.com/Faryaan-Khan/Momentum-Plus/issues/4) |
| Mood, sleep, water and fitness logs | [Planned](https://github.com/Faryaan-Khan/Momentum-Plus/issues/4) |
| Badges and recommendations | [Planned](https://github.com/Faryaan-Khan/Momentum-Plus/issues/4) |

### Account security

- Passwords are stored as hashes, never as plain text.
- Every query that takes user input is a prepared statement.
- Five wrong passwords lock an account for 15 minutes.
- The session ID is renewed at login.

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
| `dashboard/` | Dashboard page, styles, animations and logo |
| `config/` | Database connection |
| `database/` | Table definitions |
| `tests/` | Sign-up and login test |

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

## Tests

Every pull request builds the Docker image and tests sign-up, login, the dashboard and the account lock against MySQL 8. To run the same test against an empty database:

```sh
sh tests/login.sh http://localhost/momentum-plus
```

## Project history

| Date | What happened |
|---|---|
| January 2026 | First prototype, built as a group project: [v0.0.1](https://github.com/Faryaan-Khan/Momentum-Plus/releases/tag/v0.0.1) |
| By March 2026 | New login, sign-up and dashboard design by Faryaan Khan, and this repo created |
| December 2026 | Login, sign-up and dashboard published here, with tests and hosting setup |
| Next | v0.1.0: the dashboard with real data, online |

## Credits

Momentum+ began as a university group project by Hammad Hassan, Fathima Wazna Mohamed Sarafathulla, Faryaan Khan Boodhoo and Maria Saibaa. The v0.0.1 code comes from that project: [imhammad/momentum-plus](https://github.com/imhammad/momentum-plus).

This version is designed and maintained by [Faryaan Khan](https://github.com/Faryaan-Khan).

- Login and sign-up pages designed by Faryaan Khan, starting from the neumorphism form in [Colorlib login-forms](https://github.com/puikinsh/login-forms) by Aigars Silkalns. The sign-up fields, date picker, extra styling and PHP connection were added for Momentum+.
- Date picker from [Neumorphism UI](https://github.com/themesberg/neumorphism-ui-bootstrap) by Themesberg (MIT).
