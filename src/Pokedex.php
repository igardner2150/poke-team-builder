<?php
declare(strict_types=1);

/** Read-only queries against the ref_ tables. */
final class Pokedex
{
    public const GENERATIONS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'];

    /** Game modes shown on the game select page. */
    public const MODES = [
        'champions' => ['title' => 'Pokémon Champions', 'games' => 'Champions roster, Mega Evolution'],
        'I'    => ['title' => 'Generation I',    'games' => 'Red, Blue, Yellow'],
        'II'   => ['title' => 'Generation II',   'games' => 'Gold, Silver, Crystal'],
        'III'  => ['title' => 'Generation III',  'games' => 'Ruby, Sapphire, Emerald'],
        'IV'   => ['title' => 'Generation IV',   'games' => 'Diamond, Pearl, Platinum'],
        'V'    => ['title' => 'Generation V',    'games' => 'Black, White, B2/W2'],
        'VI'   => ['title' => 'Generation VI',   'games' => 'X, Y, ORAS'],
        'VII'  => ['title' => 'Generation VII',  'games' => 'Sun, Moon, USUM'],
        'VIII' => ['title' => 'Generation VIII', 'games' => 'Sword, Shield, Legends: Arceus'],
        'IX'   => ['title' => 'Generation IX',   'games' => 'Scarlet, Violet'],
    ];

    /** Champions forms that only exist mid-battle, so they can't be drafted directly. */
    private const BATTLE_ONLY_FORMS = [
        10013, 10014, 10015,   // Castform Sunny / Rainy / Snowy
        10026,                 // Aegislash Blade
        10187,                 // Morpeko Hangry
        10256,                 // Palafin Hero
    ];

    public static function isValidMode(string $mode): bool
    {
        return array_key_exists($mode, self::MODES);
    }

    /**
     * Every Pokémon that can be offered in a draft for this mode, as rows of pokemon_id + dex_number.
     *  - champions: the Champions roster, minus Megas (you get those by holding the Mega Stone) and battle-only forms.
     *  - generation N: fully evolved (or single-stage) Pokémon introduced in Gen I..N, including regional forms.
     */
    public static function draftPool(string $mode): array
    {
        if ($mode === 'champions') {
            $exclude = self::BATTLE_ONLY_FORMS;
            return Database::all(
                "SELECT pokemon_id, dex_number FROM ref_pokemon
                 WHERE in_champions = 1 AND (form_type IS NULL OR form_type <> 'mega')
                   AND pokemon_id NOT IN (" . Database::placeholders($exclude) . ')',
                $exclude
            );
        }
        $gens = array_slice(self::GENERATIONS, 0, array_search($mode, self::GENERATIONS, true) + 1);
        return Database::all(
            "SELECT pokemon_id, dex_number FROM ref_pokemon
             WHERE generation IN (" . Database::placeholders($gens) . ")
               AND (form_type IS NULL OR form_type IN ('alola', 'galar', 'hisui', 'paldea'))
               AND pokemon_id NOT IN (SELECT from_pokemon_id FROM ref_evolutions)",
            $gens
        );
    }

    public static function inPool(string $mode, int $pokemonId): bool
    {
        foreach (self::draftPool($mode) as $row) {
            if ((int)$row['pokemon_id'] === $pokemonId) {
                return true;
            }
        }
        return false;
    }

    /** Short summary used on draft cards and team lists. Keyed by pokemon_id. */
    public static function cards(array $pokemonIds): array
    {
        $pokemonIds = array_values(array_unique(array_map('intval', $pokemonIds)));
        if (!$pokemonIds) {
            return [];
        }
        $in = Database::placeholders($pokemonIds);
        $rows = Database::all(
            "SELECT p.pokemon_id, p.dex_number, p.name, p.generation, p.form_type, p.sprite_url,
                    p.ability_1_id, p.ability_2_id, p.hidden_ability_id,
                    b.hp, b.attack, b.defense, b.sp_atk, b.sp_def, b.speed, b.base_stat_total
             FROM ref_pokemon p LEFT JOIN ref_base_stats b ON b.pokemon_id = p.pokemon_id
             WHERE p.pokemon_id IN ($in)",
            $pokemonIds
        );
        $types = Database::all(
            "SELECT pt.pokemon_id, t.type_name FROM ref_pokemon_types pt
             JOIN ref_type_lookup t ON t.type_id = pt.type_id
             WHERE pt.pokemon_id IN ($in) ORDER BY pt.pokemon_id, t.type_id",
            $pokemonIds
        );
        $abilityIds = [];
        foreach ($rows as $r) {
            foreach (['ability_1_id', 'ability_2_id', 'hidden_ability_id'] as $k) {
                if ($r[$k] !== null) {
                    $abilityIds[] = (int)$r[$k];
                }
            }
        }
        $abilities = self::abilitiesById($abilityIds);

        $out = [];
        foreach ($rows as $r) {
            $id = (int)$r['pokemon_id'];
            $abil = [];
            foreach (['ability_1_id' => false, 'ability_2_id' => false, 'hidden_ability_id' => true] as $k => $hidden) {
                $aid = $r[$k] === null ? null : (int)$r[$k];
                if ($aid !== null && isset($abilities[$aid]) && !isset($abil[$aid])) {
                    $abil[$aid] = $abilities[$aid] + ['hidden' => $hidden];
                }
            }
            $out[$id] = [
                'pokemon_id' => $id,
                'dex_number' => (int)$r['dex_number'],
                'name'       => $r['name'],
                'generation' => $r['generation'],
                'sprite_url' => $r['sprite_url'],
                'types'      => [],
                'abilities'  => array_values($abil),
                'stats'      => [
                    'hp' => (int)$r['hp'], 'atk' => (int)$r['attack'], 'def' => (int)$r['defense'],
                    'spa' => (int)$r['sp_atk'], 'spd' => (int)$r['sp_def'], 'spe' => (int)$r['speed'],
                ],
                'bst'        => (int)$r['base_stat_total'],
            ];
        }
        foreach ($types as $t) {
            $out[(int)$t['pokemon_id']]['types'][] = $t['type_name'];
        }
        return $out;
    }

    public static function card(int $pokemonId): ?array
    {
        return self::cards([$pokemonId])[$pokemonId] ?? null;
    }

    /** @return array<int, array{ability_id:int, name:string, effect:?string}> */
    public static function abilitiesById(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if (!$ids) {
            return [];
        }
        $out = [];
        foreach (Database::all('SELECT ability_id, name, effect FROM ref_abilities WHERE ability_id IN (' .
                     Database::placeholders($ids) . ')', $ids) as $a) {
            $out[(int)$a['ability_id']] = ['ability_id' => (int)$a['ability_id'], 'name' => pretty($a['name']), 'effect' => $a['effect']];
        }
        return $out;
    }

    /** The ability ids this Pokémon can legally have. */
    public static function legalAbilityIds(int $pokemonId): array
    {
        $r = Database::one('SELECT ability_1_id, ability_2_id, hidden_ability_id FROM ref_pokemon WHERE pokemon_id = ?', [$pokemonId]);
        if (!$r) {
            return [];
        }
        return array_values(array_unique(array_map('intval', array_filter(
            [$r['ability_1_id'], $r['ability_2_id'], $r['hidden_ability_id']], fn($v) => $v !== null))));
    }

    /**
     * Which pokemon_id's learnset to use. Most forms have their own; if a form has none, use the species' default form.
     */
    public static function learnsetOwner(int $pokemonId): int
    {
        if (Database::one('SELECT 1 FROM ref_pokemon_moves WHERE pokemon_id = ? LIMIT 1', [$pokemonId])) {
            return $pokemonId;
        }
        $r = Database::one('SELECT dex_number FROM ref_pokemon WHERE pokemon_id = ?', [$pokemonId]);
        return $r ? (int)$r['dex_number'] : $pokemonId;
    }

    public static function legalMoves(int $pokemonId): array
    {
        $owner = self::learnsetOwner($pokemonId);
        $rows = Database::all(
            "SELECT DISTINCT m.move_id, m.name, t.type_name, m.damage_class, m.power, m.accuracy, m.pp, m.priority, m.effect
             FROM ref_pokemon_moves pm
             JOIN ref_moves m ON m.move_id = pm.move_id
             LEFT JOIN ref_type_lookup t ON t.type_id = m.type_id
             WHERE pm.pokemon_id = ?
             ORDER BY m.name",
            [$owner]
        );
        return array_map(fn($m) => [
            'move_id' => (int)$m['move_id'],
            'name' => pretty($m['name']),
            'type' => $m['type_name'],
            'category' => $m['damage_class'],
            'power' => $m['power'] === null ? null : (int)$m['power'],
            'accuracy' => $m['accuracy'] === null ? null : (int)$m['accuracy'],
            'pp' => $m['pp'] === null ? null : (int)$m['pp'],
            'priority' => (int)$m['priority'],
            'effect' => $m['effect'],
        ], $rows);
    }

    public static function legalMoveIds(int $pokemonId): array
    {
        return array_map('intval', array_column(Database::all(
            'SELECT DISTINCT move_id FROM ref_pokemon_moves WHERE pokemon_id = ?',
            [self::learnsetOwner($pokemonId)]
        ), 'move_id'));
    }

    public static function natures(): array
    {
        return array_map(fn($n) => [
            'nature_id' => (int)$n['nature_id'],
            'name' => pretty($n['name']),
            'plus' => $n['increased_stat'],
            'minus' => $n['decreased_stat'],
        ], Database::all('SELECT nature_id, name, increased_stat, decreased_stat FROM ref_natures ORDER BY name'));
    }

    /**
     * Every held item, with the dex numbers that may hold it (empty = anyone).
     * A restriction on one form (e.g. Charizardite X -> Mega Charizard X) allows every form with that dex number.
     */
    public static function items(): array
    {
        $items = Database::all(
            'SELECT i.item_id, i.name, i.effect, c.category_name
             FROM ref_held_items i LEFT JOIN ref_item_category c ON c.category_id = i.category_id
             ORDER BY i.name'
        );
        $restrict = [];
        foreach (Database::all(
            'SELECT DISTINCT r.item_id, p.dex_number FROM ref_item_pokemon_restriction r
             JOIN ref_pokemon p ON p.pokemon_id = r.pokemon_id'
        ) as $r) {
            $restrict[(int)$r['item_id']][] = (int)$r['dex_number'];
        }
        return array_map(fn($i) => [
            'item_id' => (int)$i['item_id'],
            'name' => $i['name'],
            'category' => pretty($i['category_name']),
            'effect' => $i['effect'],
            'only_dex' => $restrict[(int)$i['item_id']] ?? [],
        ], $items);
    }

    public static function itemAllowed(int $itemId, int $pokemonId): bool
    {
        if (!Database::one('SELECT 1 FROM ref_held_items WHERE item_id = ?', [$itemId])) {
            return false;
        }
        $restricted = Database::all('SELECT pokemon_id FROM ref_item_pokemon_restriction WHERE item_id = ?', [$itemId]);
        if (!$restricted) {
            return true;
        }
        return (bool)Database::one(
            'SELECT 1 FROM ref_item_pokemon_restriction r
             JOIN ref_pokemon holder ON holder.pokemon_id = ?
             JOIN ref_pokemon allowed ON allowed.pokemon_id = r.pokemon_id
             WHERE r.item_id = ? AND allowed.dex_number = holder.dex_number',
            [$pokemonId, $itemId]
        );
    }
}
