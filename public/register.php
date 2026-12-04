<?php
require __DIR__ . '/../src/bootstrap.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (Auth::user()) {
    redirect($next);
}
$errors = [];
$username = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = (string)($_POST['username'] ?? '');
    $email = (string)($_POST['email'] ?? '');
    $errors = Auth::register($username, $email, (string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''));
    if (!$errors) {
        flash('success', 'Account created. You are logged in.');
        redirect($next);
    }
}
page_header('Sign up', 'register.php');
?>
<section class="auth-card">
    <h1>Create an account</h1>
    <?php if ($errors): ?>
        <div class="flash error"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="<?= h(url('register.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= h($next) ?>">
        <label>Username
            <input type="text" name="username" value="<?= h($username) ?>" pattern="[A-Za-z0-9_]{3,30}" maxlength="30"
                   autocomplete="username" required autofocus>
            <small>3–30 letters, numbers or underscores.</small>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= h($email) ?>" maxlength="254" autocomplete="email" required>
        </label>
        <label>Password
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            <small>At least 8 characters.</small>
        </label>
        <label>Confirm password
            <input type="password" name="confirm" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <button type="submit" class="btn full">Sign up</button>
    </form>
    <p class="hint">Already have an account? <a href="<?= h(url('login.php?next=' . urlencode($next))) ?>">Log in</a></p>
</section>
<?php page_footer();
