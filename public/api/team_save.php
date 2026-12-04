<?php
// POST api/team_save.php  {"team_id": null|int, "team_name": "...", "members": [ {...} x6 ]}
// New teams must match the draft in the session; edits must keep the saved team's Pokémon.
require __DIR__ . '/../../src/bootstrap.php';

$body = read_json_body();
$user = Auth::user();
if ($user === null) {
    json_error('Log in to save your team.', 401, ['login_url' => url('login.php?next=customize.php')]);
}

$teamId = isset($body['team_id']) && $body['team_id'] !== null ? (int)$body['team_id'] : null;
$expected = [];

if ($teamId === null) {
    $draft = Draft::current();
    if (!Draft::isComplete($draft)) {
        json_error('Finish your draft before saving.', 409);
    }
    $mode = $draft['mode'];
    $random = (bool)$draft['random_abilities'];
    foreach ($draft['team'] as $i => $e) {
        $expected[$i + 1] = ['pokemon_id' => $e['pokemon_id'], 'locked_ability_id' => $random ? $e['ability_id'] : null];
    }
} else {
    $existing = TeamRepository::get($teamId, $user['user_id']);
    if ($existing === null) {
        json_error('Team not found.', 404);
    }
    $mode = $existing['game_mode'];
    $random = (bool)$existing['random_abilities'];
    foreach ($existing['members'] as $m) {
        $expected[$m['slot']] = ['pokemon_id' => $m['pokemon_id'], 'locked_ability_id' => $random ? $m['ability_id'] : null];
    }
}

$v = new TeamValidator();
$clean = $v->validate($body, $expected);
if ($clean === null) {
    json_error('Please fix the problems below.', 422, ['errors' => $v->errors]);
}
if (TeamRepository::nameTaken($user['user_id'], $clean['team_name'], $teamId)) {
    json_error('You already have a team with that name.', 422, ['errors' => ['Choose a different team name.']]);
}

$savedId = TeamRepository::save($user['user_id'], $clean, $mode, $random, $teamId);
if ($teamId === null) {
    Draft::clear();
}
flash('success', 'Saved “' . $clean['team_name'] . '”.');
json_response(['ok' => true, 'team_id' => $savedId, 'redirect' => url('team.php?id=' . $savedId)]);
