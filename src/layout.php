<?php
declare(strict_types=1);

function page_header(string $title, string $active = '', array $scripts = []): void
{
    $user = Auth::user();
    $nav = [
        'index.php' => 'New draft',
        'teams.php' => 'Saved teams',
    ];
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> · Poké Team Builder</title>
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
    <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
    <meta name="base-url" content="<?= h(rtrim($GLOBALS['config']['base_url'] ?? '', '/')) ?>">
    <?php foreach ($scripts as $s): ?>
        <script src="<?= h(url('assets/js/' . $s)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= h(url('index.php')) ?>">Poké Team Builder</a>
    <nav>
        <?php foreach ($nav as $href => $label): ?>
            <a href="<?= h(url($href)) ?>"<?= $active === $href ? ' class="active"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
        <?php if ($user): ?>
            <span class="who"><?= h($user['username']) ?></span>
            <form method="post" action="<?= h(url('logout.php')) ?>" class="inline">
                <?= csrf_field() ?><button type="submit" class="link">Log out</button>
            </form>
        <?php else: ?>
            <a href="<?= h(url('login.php')) ?>"<?= $active === 'login.php' ? ' class="active"' : '' ?>>Log in</a>
            <a href="<?= h(url('register.php')) ?>">Sign up</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php foreach (take_flashes() as $f): ?>
    <div class="flash <?= h($f['type']) ?>"><?= h($f['message']) ?></div>
<?php endforeach;
}

function page_footer(): void
{
    ?>
</main>
<footer class="site-footer">
    Ian Gardner, Jaden Stokes. Data from PokéAPI.
</footer>
</body>
</html>
<?php
}

function type_badges(array $types): string
{
    return implode('', array_map(fn($t) => '<span class="type t-' . h($t) . '">' . h($t) . '</span>', $types));
}
