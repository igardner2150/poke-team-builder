<?php
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireLogin('teams.php');
$teams = TeamRepository::listForUser($user['user_id']);
page_header('Saved teams', 'teams.php');
?>
<div class="page-head">
    <h1>Saved teams</h1>
    <a class="btn" href="<?= h(url('index.php')) ?>">New draft</a>
</div>

<?php if (!$teams): ?>
    <div class="empty-state">
        <p>You haven't saved a team yet.</p>
        <a class="btn" href="<?= h(url('index.php')) ?>">Draft your first team</a>
    </div>
<?php else: ?>
    <ul class="team-list">
        <?php foreach ($teams as $t): ?>
            <li class="team-row">
                <a class="team-row-main" href="<?= h(url('team.php?id=' . (int)$t['team_id'])) ?>">
                    <span class="team-row-name"><?= h($t['team_name']) ?></span>
                    <span class="hint">
                        <?= h(Pokedex::MODES[$t['game_mode']]['title'] ?? $t['game_mode']) ?>
                        <?= $t['random_abilities'] ? ' · random abilities' : '' ?>
                        · updated <?= h(date('M j, Y', strtotime($t['updated_at']))) ?>
                    </span>
                    <span class="sprite-strip">
                        <?php foreach ($t['members'] as $c): ?>
                            <img src="<?= h($c['sprite_url']) ?>" alt="<?= h($c['name']) ?>" title="<?= h($c['name']) ?>" loading="lazy">
                        <?php endforeach; ?>
                    </span>
                </a>
                <div class="team-row-actions">
                    <a class="btn" href="<?= h(url('customize.php?team_id=' . (int)$t['team_id'])) ?>">Edit</a>
                    <form method="post" action="<?= h(url('team_delete.php')) ?>" class="inline js-confirm"
                          data-confirm="Delete “<?= h($t['team_name']) ?>”? This can't be undone.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="team_id" value="<?= (int)$t['team_id'] ?>">
                        <button type="submit" class="btn danger">Delete</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <script src="<?= h(url('assets/js/common.js')) ?>"></script>
<?php endif;
page_footer();
