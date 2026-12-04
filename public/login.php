<?php
require __DIR__ . '/../src/bootstrap.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (Auth::user()) {
    redirect($next);
}
$error = null;
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $login = (string)($_POST['login'] ?? '');
    if (Auth::login($login, (string)($_POST['password'] ?? ''))) {
        flash('success', 'Welcome back, ' . Auth::user()['username'] . '!');
        redirect($next);
    }
    $error = 'Wrong username/email or password. After 5 wrong tries you must wait 30 seconds.';
}
page_header('Log in', 'login.php');
?>
<section class="auth-card">
    <h1>Log in</h1>
    <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
    <form method="post" action="<?= h(url('login.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= h($next) ?>">
        <label>Username or email
            <input type="text" name="login" value="<?= h($login) ?>" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit" class="btn full">Log in</button>
    </form>
    <p class="hint">No account? <a href="<?= h(url('register.php?next=' . urlencode($next))) ?>">Sign up</a></p>
</section>
<?php page_footer();
