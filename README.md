# Poké Team Builder

Ian Gardner, Jaden Stokes

Draft a random team of six Pokémon from Pokémon Champions or Generations I–IX. Each round offers
three random Pokémon and you keep one. Then customize each team member's ability, held item, nature,
four moves, level, IVs and EVs, and save the team to your account.

Built with HTML, CSS, JavaScript, JSON, PHP 8 and MySQL.

**Documentation:** [User Manual](docs/USER_MANUAL.md) · [Technical Manual](docs/TECHNICAL_MANUAL.md)

## Pages

| Page | File | What it does |
|---|---|---|
| Game select | `public/index.php` | Pick Champions or a generation, turn random abilities on/off, start the draft |
| Draft | `public/draft.php` + `assets/js/draft.js` | 6 rounds of 3 choices. Picks go to `api/draft.php` as JSON, so the page never reloads |
| Customize team | `public/customize.php` + `assets/js/customize.js` | Ability, item, nature, moves, level, IVs/EVs with live stat totals |
| Login / Register | `public/login.php`, `public/register.php` | Accounts with bcrypt password hashes |
| Saved teams | `public/teams.php`, `public/team.php` | List, view (final stats + Pokémon Showdown export), edit, delete |

JSON endpoints in `public/api/`:

- `GET api/draft.php`: returns the current draft.
- `POST api/draft.php {"action":"pick","index":0..2}`: picks one of the three choices.
- `GET api/pokemon.php?id=N`: returns a Pokémon's types, abilities, base stats and every move it can learn.
- `POST api/team_save.php`: validates the team and saves it (a new team, or an edit if `team_id` is set).

## How the rules are enforced

- **The draft is kept in the PHP session.** The browser only sends "I pick choice 0, 1 or 2," so a
  player can't reroll or add a Pokémon that wasn't offered. The three choices never share a Pokédex
  number with each other or with the team.
- **Draft pools.**
  - *Champions:* uses `in_champions = 1`. Megas are excluded because you get one by holding its
    Mega Stone. Battle-only forms are also excluded: Castform weather forms, Aegislash Blade,
    Morpeko Hangry and Palafin Hero.
  - *Generation N:* every fully evolved or single-stage Pokémon introduced in Gen I through N,
    regional forms included.
- **Random abilities.** Each offered Pokémon gets one of its own abilities at random, and that
  ability stays locked through customizing and editing.
- **Every save is checked in `src/TeamValidator.php`.** These are the rules the database can't check:
  - the Pokémon must match the draft (or the saved team, when editing)
  - the ability must be one of that Pokémon's abilities
  - every move must be in its learnset, with no move listed twice
  - restricted items need a matching Pokédex number, so Charizardite X only works on Charizard
  - IVs 0–31, EVs 0–252 each and 510 in total, level 1–100

  The database `CHECK` constraints repeat the number ranges.
- **Security.**
  - All queries use prepared statements, and all output is escaped with `h()`.
  - Every POST, including `fetch()` calls (sent in the `X-CSRF-Token` header), needs a CSRF token.
  - The session ID changes on login. The session cookie is HttpOnly and SameSite=Lax, and also
    Secure when the site runs on HTTPS.
  - Pages send a strict Content-Security-Policy.
  - Teams are always looked up by `team_id` and `user_id` together, so nobody can open someone
    else's team.
  - After 5 failed logins, the next try has to wait 30 seconds.

## Setup

### 1. Database (MySQL 8.0.16+ or MariaDB 10.5+)

```sql
CREATE DATABASE poke_team_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ptb_app'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON poke_team_builder.* TO 'ptb_app'@'localhost';
```

Load the three scripts **in order**. Run them as an admin user, because the app user can't create tables:

```bash
mysql -u root -p poke_team_builder < database/01_ref_schema.sql
mysql -u root -p poke_team_builder < database/02_ref_data.sql     # ~2.3 MB of PokéAPI data
mysql -u root -p poke_team_builder < database/03_app_schema.sql
```

(phpMyAdmin's default upload limit is 2 MB, so use the `mysql` command for `02_ref_data.sql`.)

Updating reference data later: rerun `02_ref_data.sql`. It upserts and never deletes a Pokémon,
move, item or ability that a saved team uses, so saved teams are safe.

### 2. Configure

```bash
cp config/config.example.php config/config.php   # then edit the password
```

`config/config.php` is in `.gitignore`. Never commit it.

### 3. Run

- **Locally:** `php -S localhost:8000 -t public`, then open http://localhost:8000
- **AWS (Ubuntu + Apache):**
  1. Install Apache, PHP and MySQL: `sudo apt install apache2 php php-mysql mysql-server`.
  2. Point the site's `DocumentRoot` at the `public/` folder. That keeps `src/`, `config/` and
     `database/` unreachable from the web.
  3. Set `debug` to `false` in the config.
  4. Add HTTPS with `certbot --apache` once the domain points at the server.

## Folder layout

```
config/     config.example.php (copy to config.php)
database/   01_ref_schema.sql, 02_ref_data.sql, 03_app_schema.sql
public/     web root: pages, api/, assets/css, assets/js
src/        bootstrap, Database (PDO), Auth, Pokedex (ref queries), Draft, TeamValidator, TeamRepository, layout
tools/      convert_tsql_data.py: turns the SQL Server export into 02_ref_data.sql
```

## Where the data came from

PokéAPI data was exported once to a SQL Server script. `tools/convert_tsql_data.py` converts that
script to MySQL:
- `MERGE` statements become `INSERT ... ON DUPLICATE KEY UPDATE`
- `ref.x` table names become `ref_x`
- trailing spaces are trimmed from the sprite URLs

`champions_roster.txt` is reflected in the `in_champions` column.

```bash
python3 tools/convert_tsql_data.py path/to/pokemon_data.sql database/02_ref_data.sql
```

## Known limits

- Learnsets aren't split by game, so a Gen I team can pick moves from later generations.
  `ref_pokemon_moves` would need a version-group column to fix this.
- Items aren't filtered by game. Mega Stones are matched by Pokédex number, so Alolan Raichu
  can hold Raichunite X/Y.
- Champions teams use the classic IV/EV system, not Champions' own stat points.
