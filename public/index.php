<?php
// Game select: pick Champions or a generation, choose whether abilities are random, start the draft.
require __DIR__ . '/../src/bootstrap.php';

$draft = Draft::current();
page_header('Choose a game', 'index.php');
?>
<h1>Choose a game</h1>
<p>Pick one of three random Pokémon each round until your team has six.</p>

<?php if ($draft): ?>
    <div class="callout">
        <div>
            <strong>Draft in progress:</strong> <?= h(Pokedex::MODES[$draft['mode']]['title']) ?>,
            <?= count($draft['team']) ?>/<?= Draft::TEAM_SIZE ?> picked.
        </div>
        <a class="btn" href="<?= h(url(Draft::isComplete($draft) ? 'customize.php' : 'draft.php')) ?>">
            <?= Draft::isComplete($draft) ? 'Customize team' : 'Resume draft' ?>
        </a>
    </div>
<?php endif; ?>

<form method="post" action="<?= h(url('draft.php')) ?>" class="game-select">
    <?= csrf_field() ?>
    <fieldset>
        <legend>Game</legend>
        <div class="mode-grid">
            <?php foreach (Pokedex::MODES as $key => $m): ?>
                <label class="mode-card">
                    <input type="radio" name="mode" value="<?= h($key) ?>" <?= $key === 'champions' ? 'checked' : '' ?> required>
                    <span class="mode-title"><?= h($m['title']) ?></span>
                    <span class="mode-games"><?= h($m['games']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="hint">Generation pools include every fully evolved Pokémon introduced up to that generation, regional forms included.</p>
    </fieldset>

    <label class="toggle">
        <input type="checkbox" name="random_abilities" value="1">
        Randomise abilities
    </label>

    <div class="actions">
        <?php if ($draft): ?><span class="hint">Starting a new draft replaces the one in progress.</span><?php endif; ?>
        <button type="submit" class="btn">Start draft</button>
    </div>
</form>
<?php page_footer();
