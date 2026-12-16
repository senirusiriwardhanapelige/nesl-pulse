# NeSL Pulse prototype (Task 2, Activity A)

PHP 8, SQL (MySQL), HTML and Bootstrap 5. No JavaScript.

## Run it (XAMPP)

1. Copy the `nesl-pulse` folder into `htdocs`.
2. Start Apache and MySQL.
3. In phpMyAdmin, import `database.sql`. It creates the `nesl_pulse` database, the tables and demo data.
4. If your MySQL login is not `root` with no password, change it at the top of `config.php`.
5. Open `http://localhost/nesl-pulse/`.

Demo account: `fan@example.com` with password `NeslPulse2026!`

## What works

- **Create account and log in:** email, password and date of birth checks, age worked out from the date of birth, parent tick box for under 13s, private by default for under 18s, hashed passwords, lock after 5 wrong passwords.
- **Live match:** score counted from match events, commentary and player stats read from the database.
- **High contrast button:** in the nav bar, next to Log out. It switches between the normal theme and a black, white and yellow theme.
- **Follow a team:** logged in fans follow and unfollow teams on the live match page. It is saved in the `follow` table.
- **AI live commentary:** new round wins get a commentary line from Gemini. Use the Simulate a round win buttons to add one.
- **Sponsor report:** log in as sponsor@example.com (same password as the fan account) to see it.
- **Shop:** search, add to basket, stock check, VAT, delivery address checks and saving the order.

## Gemini (Ask about this match)

The Gemini key is set in `config.php`. To use a different key without editing the file, run `export NESL_GEMINI_KEY=your_key_here` in the terminal before starting the site.

## Placeholders

Shop recommendations and the payment page are boxes that describe what they would do. Coaching advice and language settings are not in the prototype.

## Files

| File | Purpose |
|---|---|
| `database.sql` | Tables and demo data |
| `config.php` | Database login and rules (limits, VAT, lock time) |
| `db.php` | Database connection |
| `gemini.php` | Gemini API call |
| `functions.php` | Shared code: page layout, login, basket helpers, orders |
| `sponsor.php` | Anonymous sponsor report (sponsor accounts only) |
| `sponsor_update.sql` | Adds the sponsor tables and demo sponsor to a database made before this version |
| `index.php` | Live match |
| `register.php`, `login.php` | Accounts |
| `shop.php`, `basket.php` | Shop and checkout |
| `assets/` | Bootstrap and the NeSL style |
| `licenses/` | Licences and sources of code taken from other people |

## Code from Task 1

The five functions from the Task 1 AI log are each marked with a one-line comment: `registerUser` and `calculateBasket` in `functions.php`, `generateCommentary` and `checkFanQuestion` in `gemini.php`, and `getSponsorReport` with `renderReportRow` in `sponsor.php`. Code adapted from other people's projects is listed in `licenses/README.md`.
