<?php
declare(strict_types=1);

/**
 * The draft lives in the PHP session, so the browser can't reroll or pick a Pokémon it wasn't offered.
 *
 * $_SESSION['draft'] = [
 *   'mode' => 'champions' | 'I'..'IX',
 *   'random_abilities' => bool,
 *   'team'  => [ ['pokemon_id' => int, 'ability_id' => ?int], ... ]   // up to 6
 *   'offer' => [ ['pokemon_id' => int, 'ability_id' => ?int], ... ]   // the 3 current choices
 * ]
 */
final class Draft
{
    public const TEAM_SIZE = 6;
    public const CHOICES = 3;

    public static function current(): ?array
    {
        return $_SESSION['draft'] ?? null;
    }

    public static function start(string $mode, bool $randomAbilities): void
    {
        if (!Pokedex::isValidMode($mode)) {
            throw new InvalidArgumentException('Unknown game.');
        }
        $_SESSION['draft'] = ['mode' => $mode, 'random_abilities' => $randomAbilities, 'team' => [], 'offer' => []];
        $_SESSION['draft']['offer'] = self::rollOffer($_SESSION['draft']);
    }

    public static function clear(): void
    {
        unset($_SESSION['draft']);
    }

    public static function isComplete(?array $d = null): bool
    {
        $d ??= self::current();
        return $d !== null && count($d['team']) >= self::TEAM_SIZE;
    }

    /** Add offer[$index] to the team and roll the next three. */
    public static function pick(int $index): void
    {
        $d = self::current();
        if ($d === null) {
            throw new RuntimeException('No draft in progress.');
        }
        if (self::isComplete($d)) {
            throw new RuntimeException('Your team is already full.');
        }
        if (!isset($d['offer'][$index])) {
            throw new InvalidArgumentException('That choice is not available.');
        }
        $d['team'][] = $d['offer'][$index];
        $d['offer'] = self::isComplete($d) ? [] : self::rollOffer($d);
        $_SESSION['draft'] = $d;
    }

    /** Three random Pokémon from the pool, none sharing a dex number with each other or with the team. */
    private static function rollOffer(array $d): array
    {
        $taken = [];
        $teamCards = Pokedex::cards(array_column($d['team'], 'pokemon_id'));
        foreach ($teamCards as $c) {
            $taken[$c['dex_number']] = true;
        }
        $pool = array_values(array_filter(Pokedex::draftPool($d['mode']),
            fn($p) => !isset($taken[(int)$p['dex_number']])));

        $offer = [];
        while (count($offer) < self::CHOICES && $pool) {
            $i = random_int(0, count($pool) - 1);
            $pick = $pool[$i];
            $dex = (int)$pick['dex_number'];
            $pool = array_values(array_filter($pool, fn($p) => (int)$p['dex_number'] !== $dex));
            $abilityId = null;
            if ($d['random_abilities']) {
                $legal = Pokedex::legalAbilityIds((int)$pick['pokemon_id']);
                $abilityId = $legal ? $legal[random_int(0, count($legal) - 1)] : null;
            }
            $offer[] = ['pokemon_id' => (int)$pick['pokemon_id'], 'ability_id' => $abilityId];
        }
        return $offer;
    }

    /** Everything the draft page needs, with full cards instead of bare ids. */
    public static function view(): ?array
    {
        $d = self::current();
        if ($d === null) {
            return null;
        }
        $ids = array_merge(array_column($d['team'], 'pokemon_id'), array_column($d['offer'], 'pokemon_id'));
        $cards = Pokedex::cards($ids);
        $abilityNames = Pokedex::abilitiesById(array_filter(array_merge(
            array_column($d['team'], 'ability_id'), array_column($d['offer'], 'ability_id'))));
        $expand = function (array $entry) use ($cards, $abilityNames) {
            $c = $cards[$entry['pokemon_id']];
            $c['rolled_ability'] = $entry['ability_id'] !== null ? ($abilityNames[$entry['ability_id']] ?? null) : null;
            return $c;
        };
        return [
            'mode' => $d['mode'],
            'mode_title' => Pokedex::MODES[$d['mode']]['title'],
            'random_abilities' => $d['random_abilities'],
            'round' => min(count($d['team']) + 1, self::TEAM_SIZE),
            'team_size' => self::TEAM_SIZE,
            'complete' => self::isComplete($d),
            'team' => array_map($expand, $d['team']),
            'offer' => array_map($expand, $d['offer']),
        ];
    }
}
