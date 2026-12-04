<?php
declare(strict_types=1);

/**
 * Checks a team sent from the customize page before it is saved.
 * The database only checks ranges; this checks the Pokémon rules the database can't
 * (legal ability, learnable moves, item restrictions, species fixed by the draft).
 */
final class TeamValidator
{
    public const STATS = ['hp', 'atk', 'def', 'spa', 'spd', 'spe'];

    /** @var string[] */
    public array $errors = [];

    /**
     * @param array $input     decoded JSON: ['team_name' => string, 'members' => [...]]
     * @param array $expected  per slot (1-based): ['pokemon_id' => int, 'locked_ability_id' => ?int]
     * @return array|null      cleaned team ready for TeamRepository, or null with $this->errors filled
     */
    public function validate(array $input, array $expected): ?array
    {
        $name = trim((string)($input['team_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50) {
            $this->errors[] = 'Team name must be 1–50 characters.';
        }
        $members = $input['members'] ?? null;
        if (!is_array($members) || count($members) !== count($expected)) {
            $this->errors[] = 'The team must have exactly ' . count($expected) . ' Pokémon.';
            return null;
        }

        $clean = [];
        $natureIds = array_column(Pokedex::natures(), 'nature_id');
        foreach (array_values($members) as $i => $m) {
            $slot = $i + 1;
            $exp = $expected[$slot];
            $label = "Slot $slot";
            if (!is_array($m) || (int)($m['pokemon_id'] ?? 0) !== $exp['pokemon_id']) {
                $this->errors[] = "$label: Pokémon doesn't match your draft.";
                continue;
            }
            $pid = $exp['pokemon_id'];

            $ability = self::intOrNull($m['ability_id'] ?? null);
            if ($exp['locked_ability_id'] !== null) {
                if ($ability !== $exp['locked_ability_id']) {
                    $this->errors[] = "$label: this team uses random abilities, so the ability can't be changed.";
                }
            } elseif ($ability === null || !in_array($ability, Pokedex::legalAbilityIds($pid), true)) {
                $this->errors[] = "$label: choose one of this Pokémon's abilities.";
            }

            $item = self::intOrNull($m['item_id'] ?? null);
            if ($item !== null && !Pokedex::itemAllowed($item, $pid)) {
                $this->errors[] = "$label: that item can't be held by this Pokémon.";
            }

            $nature = self::intOrNull($m['nature_id'] ?? null);
            if ($nature !== null && !in_array($nature, $natureIds, true)) {
                $this->errors[] = "$label: unknown nature.";
            }

            $moves = array_values(array_filter(array_map([self::class, 'intOrNull'], (array)($m['moves'] ?? [])),
                fn($v) => $v !== null));
            if (count($moves) < 1 || count($moves) > 4) {
                $this->errors[] = "$label: choose 1 to 4 moves.";
            } elseif (count(array_unique($moves)) !== count($moves)) {
                $this->errors[] = "$label: the same move is chosen twice.";
            } else {
                $illegal = array_diff($moves, Pokedex::legalMoveIds($pid));
                if ($illegal) {
                    $this->errors[] = "$label: " . count($illegal) . ' move(s) this Pokémon can\'t learn.';
                }
            }

            $level = (int)($m['level'] ?? 50);
            if ($level < 1 || $level > 100) {
                $this->errors[] = "$label: level must be 1–100.";
            }

            $ivs = [];
            $evs = [];
            foreach (self::STATS as $s) {
                $iv = (int)($m['ivs'][$s] ?? 31);
                $ev = (int)($m['evs'][$s] ?? 0);
                if ($iv < 0 || $iv > 31) {
                    $this->errors[] = "$label: IVs must be 0–31.";
                }
                if ($ev < 0 || $ev > 252) {
                    $this->errors[] = "$label: each EV must be 0–252.";
                }
                $ivs[$s] = $iv;
                $evs[$s] = $ev;
            }
            if (array_sum($evs) > 510) {
                $this->errors[] = "$label: EVs add up to " . array_sum($evs) . '; the maximum is 510.';
            }

            $clean[] = [
                'slot' => $slot, 'pokemon_id' => $pid, 'ability_id' => $ability, 'item_id' => $item,
                'nature_id' => $nature, 'moves' => array_pad($moves, 4, null), 'level' => $level,
                'ivs' => $ivs, 'evs' => $evs,
            ];
        }
        $this->errors = array_values(array_unique($this->errors));
        return $this->errors ? null : ['team_name' => $name, 'members' => $clean];
    }

    private static function intOrNull(mixed $v): ?int
    {
        if ($v === null || $v === '' || !is_numeric($v)) {
            return null;
        }
        return (int)$v;
    }
}
