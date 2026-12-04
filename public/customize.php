<?php
// Customize team. Without ?team_id it customizes the finished draft; with ?team_id it edits a saved team.
// The page is built by assets/js/customize.js from the JSON embedded below; moves load from api/pokemon.php.
require __DIR__ . '/../src/bootstrap.php';

$teamId = filter_input(INPUT_GET, 'team_id', FILTER_VALIDATE_INT) ?: null;
$user = Auth::user();

if ($teamId !== null) {
    $user = Auth::requireLogin('customize.php?team_id=' . $teamId);
    $team = TeamRepository::get($teamId, $user['user_id']);
    if ($team === null) {
        flash('error', 'That team was not found.');
        redirect('teams.php');
    }
    $mode = $team['game_mode'];
    $random = (bool)$team['random_abilities'];
    $members = $team['members'];
    $teamName = $team['team_name'];
} else {
    $draft = Draft::current();
    if (!Draft::isComplete($draft)) {
        flash('info', $draft ? 'Finish your draft first.' : 'Start a draft first.');
        redirect($draft ? 'draft.php' : 'index.php');
    }
    $mode = $draft['mode'];
    $random = (bool)$draft['random_abilities'];
    $teamName = 'My ' . Pokedex::MODES[$mode]['title'] . ' team';
    $members = [];
    foreach ($draft['team'] as $i => $e) {
        $legal = Pokedex::legalAbilityIds($e['pokemon_id']);
        $members[] = [
            'slot' => $i + 1,
            'pokemon_id' => $e['pokemon_id'],
            'ability_id' => $e['ability_id'] ?? ($legal[0] ?? null),
            'item_id' => null,
            'nature_id' => null,
            'moves' => [null, null, null, null],
            'level' => 50,
            'ivs' => array_fill_keys(TeamValidator::STATS, 31),
            'evs' => array_fill_keys(TeamValidator::STATS, 0),
        ];
    }
}

$cards = Pokedex::cards(array_column($members, 'pokemon_id'));
foreach ($members as &$m) {
    $m['card'] = $cards[$m['pokemon_id']];
}
unset($m);

$data = [
    'team_id' => $teamId,
    'team_name' => $teamName,
    'mode_title' => Pokedex::MODES[$mode]['title'],
    'random_abilities' => $random,
    'logged_in' => $user !== null,
    'members' => $members,
    'natures' => Pokedex::natures(),
    'items' => Pokedex::items(),
];

page_header($teamId ? 'Edit team' : 'Customize team', '', ['common.js', 'customize.js']);
?>
<div class="customize-head">
    <div>
        <p class="eyebrow"><?= h($data['mode_title']) ?><?= $random ? ' · random abilities (locked)' : '' ?></p>
        <label class="team-name">
            <span class="sr-only">Team name</span>
            <input id="team-name" type="text" maxlength="50" required value="<?= h($teamName) ?>">
        </label>
    </div>
    <div class="actions">
        <?php if ($teamId): ?><a class="link" href="<?= h(url('team.php?id=' . $teamId)) ?>">Cancel</a><?php endif; ?>
        <button id="save-team" type="button" class="btn">Save team</button>
    </div>
</div>
<?php if (!$user): ?>
    <p class="callout subtle">You can customize without an account. You'll be asked to log in or sign up when you save, and your changes will be kept.</p>
<?php endif; ?>
<div id="save-errors" class="flash error" hidden></div>

<div class="customize-layout">
    <ol id="member-tabs" class="member-tabs"></ol>
    <section id="member-editor" class="member-editor" aria-live="polite"></section>
</div>

<script type="application/json" id="team-data"><?= json_for_script($data) ?></script>
<?php page_footer();
