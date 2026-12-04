-- Poké Team Builder: reference data tables (MySQL 8 / MariaDB 10.5+).
-- Run order: 01_ref_schema.sql -> 02_ref_data.sql -> 03_app_schema.sql
-- Create and select the database first, e.g.
--   CREATE DATABASE poke_team_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   USE poke_team_builder;

SET NAMES utf8mb4;

CREATE TABLE ref_type_lookup (
    type_id   INT PRIMARY KEY,                      -- explicit ids (standard type-chart order)
    type_name VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_type_effectiveness (
    attacking_type_id INT NOT NULL,
    defending_type_id INT NOT NULL,
    multiplier DECIMAL(3,2) NOT NULL,
    PRIMARY KEY (attacking_type_id, defending_type_id),
    FOREIGN KEY (attacking_type_id) REFERENCES ref_type_lookup(type_id),
    FOREIGN KEY (defending_type_id) REFERENCES ref_type_lookup(type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_natures (
    nature_id INT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE,
    increased_stat VARCHAR(10),
    decreased_stat VARCHAR(10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_abilities (
    ability_id INT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    effect VARCHAR(500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_moves (
    move_id INT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    type_id INT,
    damage_class VARCHAR(10),
    power INT,
    accuracy INT,
    pp INT,
    priority INT,
    effect VARCHAR(500),
    FOREIGN KEY (type_id) REFERENCES ref_type_lookup(type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_item_category (
    category_id INT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_held_items (
    item_id INT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    category_id INT,
    cost INT,
    fling_power INT,
    effect VARCHAR(500),
    FOREIGN KEY (category_id) REFERENCES ref_item_category(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_pokemon (
    pokemon_id INT PRIMARY KEY,
    dex_number INT NOT NULL,
    name VARCHAR(60) NOT NULL,
    generation VARCHAR(5),                          -- roman numeral, 'I' .. 'IX'
    form_type VARCHAR(10),                          -- NULL = default form; mega, gmax, alola, galar, hisui, paldea, form
    ability_1_id INT,
    ability_2_id INT,
    hidden_ability_id INT,
    sprite_url VARCHAR(255),
    in_champions TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (ability_1_id) REFERENCES ref_abilities(ability_id),
    FOREIGN KEY (ability_2_id) REFERENCES ref_abilities(ability_id),
    FOREIGN KEY (hidden_ability_id) REFERENCES ref_abilities(ability_id),
    INDEX IX_pokemon_dex_number (dex_number),
    INDEX IX_pokemon_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_pokemon_types (
    pokemon_id INT NOT NULL,
    type_id INT NOT NULL,
    PRIMARY KEY (pokemon_id, type_id),
    INDEX IX_pokemon_types_type (type_id),
    FOREIGN KEY (pokemon_id) REFERENCES ref_pokemon(pokemon_id) ON DELETE CASCADE,
    FOREIGN KEY (type_id) REFERENCES ref_type_lookup(type_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_base_stats (
    pokemon_id INT PRIMARY KEY,
    hp INT, attack INT, defense INT,
    sp_atk INT, sp_def INT, speed INT,
    base_stat_total INT,
    FOREIGN KEY (pokemon_id) REFERENCES ref_pokemon(pokemon_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_evolutions (
    from_pokemon_id INT NOT NULL,
    to_pokemon_id INT NOT NULL,
    evolution_trigger VARCHAR(30),
    details VARCHAR(300),
    PRIMARY KEY (from_pokemon_id, to_pokemon_id),
    FOREIGN KEY (from_pokemon_id) REFERENCES ref_pokemon(pokemon_id),
    FOREIGN KEY (to_pokemon_id) REFERENCES ref_pokemon(pokemon_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ref_pokemon_moves (
    pokemon_id INT NOT NULL,
    move_id INT NOT NULL,
    learn_method VARCHAR(30) NOT NULL,
    level_learned INT,
    PRIMARY KEY (pokemon_id, move_id, learn_method),
    INDEX IX_pokemon_moves_move (move_id),
    FOREIGN KEY (pokemon_id) REFERENCES ref_pokemon(pokemon_id) ON DELETE CASCADE,
    FOREIGN KEY (move_id) REFERENCES ref_moves(move_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An item listed here may only be held by these Pokémon (or by other forms sharing their dex number).
CREATE TABLE ref_item_pokemon_restriction (
    item_id INT NOT NULL,
    pokemon_id INT NOT NULL,
    PRIMARY KEY (item_id, pokemon_id),
    FOREIGN KEY (item_id) REFERENCES ref_held_items(item_id) ON DELETE CASCADE,
    FOREIGN KEY (pokemon_id) REFERENCES ref_pokemon(pokemon_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
