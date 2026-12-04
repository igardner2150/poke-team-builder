-- Poké Team Builder: user-owned data. Run AFTER 01_ref_schema.sql and 02_ref_data.sql.
-- Foreign keys into ref_ tables have no cascade, so reloading reference data can never delete a saved team.
-- CHECK constraints are enforced by MySQL 8.0.16+ and MariaDB 10.2+; the PHP code validates the same rules.

SET NAMES utf8mb4;

CREATE TABLE app_users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,            -- password_hash() output, never the password
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE app_teams (
    team_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    team_name VARCHAR(50) NOT NULL,
    game_mode VARCHAR(10) NOT NULL,                 -- 'champions' or a generation 'I'..'IX'
    random_abilities TINYINT(1) NOT NULL DEFAULT 0, -- abilities were rolled in the draft and are locked
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY UQ_team_name (user_id, team_name),
    FOREIGN KEY (user_id) REFERENCES app_users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE app_team_members (
    team_id INT NOT NULL,
    slot TINYINT NOT NULL,
    pokemon_id INT NOT NULL,
    held_item_id INT,
    ability_id INT,
    nature_id INT,
    move_1_id INT,
    move_2_id INT,
    move_3_id INT,
    move_4_id INT,
    level TINYINT NOT NULL DEFAULT 50,
    iv_hp TINYINT NOT NULL DEFAULT 31, iv_atk TINYINT NOT NULL DEFAULT 31, iv_def TINYINT NOT NULL DEFAULT 31,
    iv_spa TINYINT NOT NULL DEFAULT 31, iv_spd TINYINT NOT NULL DEFAULT 31, iv_spe TINYINT NOT NULL DEFAULT 31,
    ev_hp SMALLINT NOT NULL DEFAULT 0, ev_atk SMALLINT NOT NULL DEFAULT 0, ev_def SMALLINT NOT NULL DEFAULT 0,
    ev_spa SMALLINT NOT NULL DEFAULT 0, ev_spd SMALLINT NOT NULL DEFAULT 0, ev_spe SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (team_id, slot),
    CONSTRAINT CK_slot  CHECK (slot BETWEEN 1 AND 6),
    CONSTRAINT CK_level CHECK (level BETWEEN 1 AND 100),
    CONSTRAINT CK_ivs   CHECK (iv_hp BETWEEN 0 AND 31 AND iv_atk BETWEEN 0 AND 31 AND iv_def BETWEEN 0 AND 31
                           AND iv_spa BETWEEN 0 AND 31 AND iv_spd BETWEEN 0 AND 31 AND iv_spe BETWEEN 0 AND 31),
    CONSTRAINT CK_evs   CHECK (ev_hp BETWEEN 0 AND 252 AND ev_atk BETWEEN 0 AND 252 AND ev_def BETWEEN 0 AND 252
                           AND ev_spa BETWEEN 0 AND 252 AND ev_spd BETWEEN 0 AND 252 AND ev_spe BETWEEN 0 AND 252),
    CONSTRAINT CK_ev_total CHECK (ev_hp + ev_atk + ev_def + ev_spa + ev_spd + ev_spe <= 510),
    FOREIGN KEY (team_id) REFERENCES app_teams(team_id) ON DELETE CASCADE,
    FOREIGN KEY (pokemon_id) REFERENCES ref_pokemon(pokemon_id),
    FOREIGN KEY (held_item_id) REFERENCES ref_held_items(item_id),
    FOREIGN KEY (ability_id) REFERENCES ref_abilities(ability_id),
    FOREIGN KEY (nature_id) REFERENCES ref_natures(nature_id),
    FOREIGN KEY (move_1_id) REFERENCES ref_moves(move_id),
    FOREIGN KEY (move_2_id) REFERENCES ref_moves(move_id),
    FOREIGN KEY (move_3_id) REFERENCES ref_moves(move_id),
    FOREIGN KEY (move_4_id) REFERENCES ref_moves(move_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- The database can't check that the chosen ability/moves/item are legal for that Pokémon;
-- src/TeamValidator.php does that against ref_pokemon, ref_pokemon_moves and ref_item_pokemon_restriction.
