<?php
declare(strict_types=1);

/** Saved teams in app_teams / app_team_members. Every method takes the user id so nobody can touch another user's team. */
final class TeamRepository
{
    private const STAT_COLS = ['hp', 'atk', 'def', 'spa', 'spd', 'spe'];

    public static function listForUser(int $userId): array
    {
        $teams = Database::all(
            'SELECT team_id, team_name, game_mode, random_abilities, created_at, updated_at
             FROM app_teams WHERE user_id = ? ORDER BY updated_at DESC, team_id DESC',
            [$userId]
        );
        if (!$teams) {
            return [];
        }
        $ids = array_column($teams, 'team_id');
        $members = Database::all(
            'SELECT team_id, slot, pokemon_id FROM app_team_members WHERE team_id IN (' .
            Database::placeholders($ids) . ') ORDER BY team_id, slot',
            $ids
        );
        $cards = Pokedex::cards(array_column($members, 'pokemon_id'));
        $byTeam = [];
        foreach ($members as $m) {
            $byTeam[(int)$m['team_id']][] = $cards[(int)$m['pokemon_id']] ?? null;
        }
        foreach ($teams as &$t) {
            $t['members'] = array_values(array_filter($byTeam[(int)$t['team_id']] ?? []));
        }
        return $teams;
    }

    /** Full team with names resolved, or null if it doesn't exist or isn't this user's. */
    public static function get(int $teamId, int $userId): ?array
    {
        $team = Database::one(
            'SELECT team_id, team_name, game_mode, random_abilities, created_at, updated_at
             FROM app_teams WHERE team_id = ? AND user_id = ?',
            [$teamId, $userId]
        );
        if ($team === null) {
            return null;
        }
        $rows = Database::all('SELECT * FROM app_team_members WHERE team_id = ? ORDER BY slot', [$teamId]);
        $team['members'] = array_map(function ($r) {
            $m = [
                'slot' => (int)$r['slot'],
                'pokemon_id' => (int)$r['pokemon_id'],
                'ability_id' => $r['ability_id'] === null ? null : (int)$r['ability_id'],
                'item_id' => $r['held_item_id'] === null ? null : (int)$r['held_item_id'],
                'nature_id' => $r['nature_id'] === null ? null : (int)$r['nature_id'],
                'moves' => array_map(fn($k) => $r[$k] === null ? null : (int)$r[$k],
                    ['move_1_id', 'move_2_id', 'move_3_id', 'move_4_id']),
                'level' => (int)$r['level'],
                'ivs' => [],
                'evs' => [],
            ];
            foreach (self::STAT_COLS as $s) {
                $m['ivs'][$s] = (int)$r["iv_$s"];
                $m['evs'][$s] = (int)$r["ev_$s"];
            }
            return $m;
        }, $rows);
        return $team;
    }

    /** Adds display names (Pokémon card, ability, item, nature, moves) for the read-only team page. */
    public static function describe(array $team): array
    {
        $members = $team['members'];
        $cards = Pokedex::cards(array_column($members, 'pokemon_id'));
        $abilities = Pokedex::abilitiesById(array_filter(array_column($members, 'ability_id')));
        $moveIds = array_values(array_filter(array_merge(...array_column($members, 'moves'))));
        $moves = [];
        if ($moveIds) {
            foreach (Database::all('SELECT m.move_id, m.name, t.type_name FROM ref_moves m
                     LEFT JOIN ref_type_lookup t ON t.type_id = m.type_id WHERE m.move_id IN (' .
                     Database::placeholders($moveIds) . ')', $moveIds) as $mv) {
                $moves[(int)$mv['move_id']] = ['name' => pretty($mv['name']), 'type' => $mv['type_name']];
            }
        }
        $items = array_column(Pokedex::items(), null, 'item_id');
        $natures = array_column(Pokedex::natures(), null, 'nature_id');
        foreach ($team['members'] as &$m) {
            $m['card'] = $cards[$m['pokemon_id']] ?? null;
            $m['ability'] = $m['ability_id'] ? ($abilities[$m['ability_id']]['name'] ?? null) : null;
            $m['item'] = $m['item_id'] ? ($items[$m['item_id']]['name'] ?? null) : null;
            $m['nature'] = $m['nature_id'] ? ($natures[$m['nature_id']] ?? null) : null;
            $m['move_list'] = array_values(array_map(fn($id) => $moves[$id] ?? ['name' => '?', 'type' => null],
                array_filter($m['moves'])));
        }
        return $team;
    }

    public static function nameTaken(int $userId, string $name, ?int $exceptTeamId = null): bool
    {
        return (bool)Database::one(
            'SELECT 1 FROM app_teams WHERE user_id = ? AND team_name = ? AND team_id <> ?',
            [$userId, $name, $exceptTeamId ?? 0]
        );
    }

    /**
     * Insert a new team ($teamId null) or replace an existing one's name and members.
     * Runs in a transaction so a failure never leaves half a team.
     */
    public static function save(int $userId, array $clean, string $mode, bool $randomAbilities, ?int $teamId = null): int
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            if ($teamId === null) {
                Database::exec(
                    'INSERT INTO app_teams (user_id, team_name, game_mode, random_abilities) VALUES (?, ?, ?, ?)',
                    [$userId, $clean['team_name'], $mode, $randomAbilities ? 1 : 0]
                );
                $teamId = (int)$pdo->lastInsertId();
            } else {
                $n = Database::exec(
                    'UPDATE app_teams SET team_name = ?, updated_at = CURRENT_TIMESTAMP WHERE team_id = ? AND user_id = ?',
                    [$clean['team_name'], $teamId, $userId]
                );
                if ($n === 0 && !Database::one('SELECT 1 FROM app_teams WHERE team_id = ? AND user_id = ?', [$teamId, $userId])) {
                    throw new RuntimeException('Team not found.');
                }
                Database::exec('DELETE FROM app_team_members WHERE team_id = ?', [$teamId]);
            }

            $cols = ['team_id', 'slot', 'pokemon_id', 'held_item_id', 'ability_id', 'nature_id',
                'move_1_id', 'move_2_id', 'move_3_id', 'move_4_id', 'level'];
            foreach (self::STAT_COLS as $s) {
                $cols[] = "iv_$s";
            }
            foreach (self::STAT_COLS as $s) {
                $cols[] = "ev_$s";
            }
            $st = $pdo->prepare('INSERT INTO app_team_members (' . implode(', ', $cols) . ') VALUES (' .
                Database::placeholders($cols) . ')');
            foreach ($clean['members'] as $m) {
                $vals = [$teamId, $m['slot'], $m['pokemon_id'], $m['item_id'], $m['ability_id'], $m['nature_id'],
                    ...$m['moves'], $m['level']];
                foreach (self::STAT_COLS as $s) {
                    $vals[] = $m['ivs'][$s];
                }
                foreach (self::STAT_COLS as $s) {
                    $vals[] = $m['evs'][$s];
                }
                $st->execute($vals);
            }
            $pdo->commit();
            return $teamId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function delete(int $teamId, int $userId): bool
    {
        return Database::exec('DELETE FROM app_teams WHERE team_id = ? AND user_id = ?', [$teamId, $userId]) > 0;
    }

    /** Pokémon Showdown import/export text, so a team can be pasted straight into Showdown. */
    public static function showdownText(array $described): string
    {
        $labels = ['hp' => 'HP', 'atk' => 'Atk', 'def' => 'Def', 'spa' => 'SpA', 'spd' => 'SpD', 'spe' => 'Spe'];
        $out = [];
        foreach ($described['members'] as $m) {
            $name = $m['card']['name'] ?? '?';
            $lines = [$name . ($m['item'] ? ' @ ' . $m['item'] : '')];
            if ($m['ability']) {
                $lines[] = 'Ability: ' . $m['ability'];
            }
            if ($m['level'] !== 100) {
                $lines[] = 'Level: ' . $m['level'];
            }
            $evs = [];
            $ivs = [];
            foreach ($labels as $k => $l) {
                if ($m['evs'][$k] > 0) {
                    $evs[] = $m['evs'][$k] . " $l";
                }
                if ($m['ivs'][$k] !== 31) {
                    $ivs[] = $m['ivs'][$k] . " $l";
                }
            }
            if ($evs) {
                $lines[] = 'EVs: ' . implode(' / ', $evs);
            }
            if ($m['nature']) {
                $lines[] = $m['nature']['name'] . ' Nature';
            }
            if ($ivs) {
                $lines[] = 'IVs: ' . implode(' / ', $ivs);
            }
            foreach ($m['move_list'] as $mv) {
                $lines[] = '- ' . $mv['name'];
            }
            $out[] = implode("\n", $lines);
        }
        return implode("\n\n", $out) . "\n";
    }
}
