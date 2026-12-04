<?php
// Draft page. POST (from the game select form) starts a new draft; GET shows the current one.
// The rounds themselves are handled by assets/js/draft.js talking to api/draft.php, without page reloads.
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $mode = (string)($_POST['mode'] ?? '');
    if (!Pokedex::isValidMode($mode)) {
        flash('error', 'Choose a game first.');
        redirect('index.php');
    }
    Draft::start($mode, !empty($_POST['random_abilities']));
    redirect('draft.php');
}

$view = Draft::view();
if ($view === null) {
    redirect('index.php');
}
page_header('Draft', '', ['common.js', 'draft.js']);
?>
<div class="draft-layout">
    <section>
        <div class="draft-head">
            <div>
                <p class="eyebrow"><?= h($view['mode_title']) ?><?= $view['random_abilities'] ? ' · random abilities' : '' ?></p>
                <h1 id="round-title">Round <?= (int)$view['round'] ?> of <?= (int)$view['team_size'] ?></h1>
            </div>
            <a class="link" href="<?= h(url('index.php')) ?>">Change game</a>
        </div>
        <p id="draft-status" class="hint" aria-live="polite">Choose one Pokémon to add to your team.</p>
        <div id="offer" class="offer-grid"></div>
        <div id="draft-done" class="done-box" hidden>
            <h2>Your team is complete.</h2>
            <p>Next, choose moves, items, natures, IVs and EVs.</p>
            <a class="btn" href="<?= h(url('customize.php')) ?>">Customize team</a>
        </div>
    </section>
    <aside class="team-rail">
        <h2>Your team</h2>
        <ol id="team-slots" class="team-slots"></ol>
    </aside>
</div>
<script type="application/json" id="draft-data"><?= json_for_script($view) ?></script>
<?php page_footer();
