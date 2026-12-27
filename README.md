<div align="center">

# Momentum+

**Build habits you keep.** A habit tracker with a soft, neumorphic interface and graphs that feel alive.

[![Tests](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml/badge.svg)](https://github.com/Faryaan-Khan/Momentum-Plus/actions/workflows/test.yml)
[![Release](https://img.shields.io/github/v/release/Faryaan-Khan/Momentum-Plus?include_prereleases&label=release&color=3d4468)](https://github.com/Faryaan-Khan/Momentum-Plus/releases)
![PHP 8.2 or newer](https://img.shields.io/badge/PHP-8.2+-777bb4?logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479a1?logo=mysql&logoColor=white)

**[Open Momentum+](https://momentum-plus.onrender.com)** · [Try the demo](https://faryaan-khan.github.io/Momentum-Plus/demo/) · [Gallery](docs/README.md) · [Set it up](docs/setup.md) · [Changelog](CHANGELOG.md) · [Security](SECURITY.md)

![The Momentum+ dashboard](docs/dashboard.png)

</div>

## What it does

- **Habits in one tap.** Tick off, skip or undo, and fill in the days you forgot.
- **Your day at a glance.** Mood, sleep, water, steps and activity, each saved the moment you enter it.
- **Graphs you want to look at.** Habits grow into a garden, workouts into mountains, and water into a lagoon.
- **Rewards that last.** Streak fires, medals and badges, with a journey that shows how far you have come.
- **Everywhere.** Phones, tablets and laptops, with or without a mouse.

| Habits as a garden | Activity as mountains |
|---|---|
| ![Every day is a blossom tree, taller when more habits were done](docs/gallery/garden.png) | ![Every day is a mountain, higher with more minutes](docs/gallery/mountains.png) |
| **Water as a lagoon** | **Steps over the dunes** |
| ![Every day is a jellyfish, higher with more water](docs/gallery/water.png) | ![Footprints walk over desert dunes from day to day](docs/gallery/steps.png) |

![Four pages on a phone: the dashboard, the garden, My Habits and the Streak Journey](docs/phones.png)

More in the [gallery](docs/README.md), with every page and component.

## How it is built

Plain PHP, MySQL, CSS and JavaScript, with no framework and no build step.

```mermaid
flowchart LR
    A[Browser] -->|forms and clicks| B[PHP on Apache]
    B -->|pages and replies| A
    B <-->|prepared statements| C[(MySQL)]
```

| Folder | Contents |
|---|---|
| [`dashboard/`](dashboard) | Every page after login, with its styles, scripts and pictures |
| [`html/`](html) and [`php/`](php) | Login and sign-up: the pages, and what runs behind them |
| [`config/`](config) | Database, logins and the settings of the live server |
| [`database/`](database) | The tables |
| [`tests/`](tests) | Streaks, logins, emails, attacks and browsers |
| [`demo/`](demo) | The demo, published on GitHub Pages |
| [`docs/`](docs) | Gallery and setup guide |

## Run it

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.2 or newer.

```sh
git clone https://github.com/Faryaan-Khan/Momentum-Plus.git C:/xampp/htdocs/momentum-plus
```

Start Apache and MySQL, import `database/schema.sql` in [phpMyAdmin](http://localhost/phpmyadmin), and open http://localhost/momentum-plus/. The [setup guide](docs/setup.md) has the rest: Docker, emails, Google login, updates and tests.

## Tested

Every pull request is checked on a fresh server before it can be merged:

- Logins, emails, saving, streaks and privacy between users
- Common attacks, see [Security](SECURITY.md)
- The whole site in the browser engines of Safari, Firefox and Chrome, at 13 sizes from a small phone to a big screen

## Team

Momentum+ is made by Faryaan Khan Boodhoo, Fathima Wazna Mohamed Sarafathulla, Hammad Hassan and Maria Saibaa. It began as a university group project: [the first version](https://github.com/imhammad/momentum-plus).

<details>
<summary>Work by others that Momentum+ uses</summary>

- The login page started from the neumorphism form in [Colorlib login-forms](https://github.com/puikinsh/login-forms) by Aigars Silkalns.
- Date picker from [Neumorphism UI](https://github.com/themesberg/neumorphism-ui-bootstrap) by Themesberg (MIT).
- The habit photos are CC0, from StockSnap: [water](https://stocksnap.io/photo/glass-water-SVHF6MUWVZ) by Krzysztof Puszczyński, [food](https://stocksnap.io/photo/apple-fruit-HBYTKRWJZB) by The World is a Stage, [fitness](https://stocksnap.io/photo/hiking-hikers-820A2B4E00) by David Marcu, [study](https://stocksnap.io/photo/books-reading-CN63QSUO8C) by Aaron Burden, [sleep](https://stocksnap.io/photo/moon-night-DVJ8TI7H1H) by Free Nature Stock, [lotus](https://stocksnap.io/photo/flowers-nature-BBJRN5PXFN) by Tj Holowaychuk, [plan](https://stocksnap.io/photo/writing-hand-2FRRD2PUVA) by Kristin Hardwick.

</details>
