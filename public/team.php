<?php
// Read-only view of one saved team, with final stats and a Pokémon Showdown export.
require __DIR__ . '/../src/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$user = Auth::requireLogin('team.php?id=' . $id);
$team = TeamRepository::get($id, $user['user_id']);
if ($team === null) {
    flash('error', 'That team was not found.');
    redirect('teams.php');
}
$team = TeamRepository::describe($team);
$labels = ['hp' => 'HP', 'atk' => 'Atk', 'def' => 'Def', 'spa' => 'SpA', 'spd' => 'SpD', 'spe' => 'Spe'];

page_header($team['team_name'], 'teams.php', ['common.js']);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">
            <?= h(Pokedex::MODES[$team['game_mode']]['title'] ?? $team['game_mode']) ?>
            <?= $team['random_abilities'] ? ' · random abilities' : '' ?>
        </p>
        <h1><?= h($team['team_name']) ?></h1>
    </div>
    <div class="actions">
        <a class="btn" href="<?= h(url('teams.php')) ?>">All teams</a>
        <a class="btn" href="<?= h(url('customize.php?team_id=' . (int)$team['team_id'])) ?>">Edit</a>
    </div>
</div>

<div class="team-view">
    <?php foreach ($team['members'] as $m):
        $c = $m['card'];
        $stats = calc_stats($c['stats'], $m['ivs'], $m['evs'], $m['level'], $m['nature']);
        ?>
        <article class="member-card">
            <header>
                <img src="<?= h($c['sprite_url']) ?>" alt="" loading="lazy">
                <div>
                    <h2><?= h($c['name']) ?></h2>
                    <div><?= type_badges($c['types']) ?></div>
                    <p class="hint">Lv. <?= (int)$m['level'] ?><?= $m['nature'] ? ' · ' . h($m['nature']['name']) : '' ?></p>
                </div>
            </header>
            <dl class="facts">
                <dt>Ability</dt><dd><?= h($m['ability'] ?? '—') ?></dd>
                <dt>Item</dt><dd><?= h($m['item'] ?? '—') ?></dd>
            </dl>
            <ul class="move-list">
                <?php foreach ($m['move_list'] as $mv): ?>
                    <li><span class="type-dot t-<?= h($mv['type'] ?? 'normal') ?>"></span><?= h($mv['name']) ?></li>
                <?php endforeach; ?>
            </ul>
            <table class="stat-table">
                <thead><tr><th></th><?php foreach ($labels as $l): ?><th><?= $l ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <tr><th>IV</th><?php foreach ($labels as $k => $l): ?><td><?= (int)$m['ivs'][$k] ?></td><?php endforeach; ?></tr>
                <tr><th>EV</th><?php foreach ($labels as $k => $l): ?><td><?= (int)$m['evs'][$k] ?></td><?php endforeach; ?></tr>
                <tr class="total"><th>Stat</th><?php foreach ($labels as $k => $l): ?><td><?= (int)$stats[$k] ?></td><?php endforeach; ?></tr>
                </tbody>
            </table>
        </article>
    <?php endforeach; ?>
</div>

<section class="export">
    <div class="page-head">
        <h2>Showdown export</h2>
        <button type="button" class="btn js-copy" data-target="showdown">Copy</button>
    </div>
    <textarea id="showdown" readonly rows="12"><?= h(TeamRepository::showdownText($team)) ?></textarea>
</section>
<?php page_footer();
