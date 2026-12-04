<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        return isset($_SESSION['user_id'])
            ? ['user_id' => (int)$_SESSION['user_id'], 'username' => (string)$_SESSION['username']]
            : null;
    }

    public static function requireLogin(string $next): array
    {
        $u = self::user();
        if ($u === null) {
            flash('info', 'Log in to see that page.');
            redirect('login.php?next=' . urlencode($next));
        }
        return $u;
    }

    /** @return string[] list of problems; empty means the account was created and the user is logged in */
    public static function register(string $username, string $email, string $password, string $confirm): array
    {
        $errors = [];
        $username = trim($username);
        $email = trim($email);
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3–30 letters, numbers or underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Password must be 8–72 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
        if ($errors) {
            return $errors;
        }
        if (Database::one('SELECT 1 FROM app_users WHERE username = ?', [$username])) {
            return ['That username is taken.'];
        }
        if (Database::one('SELECT 1 FROM app_users WHERE email = ?', [$email])) {
            return ['An account with that email already exists.'];
        }
        Database::exec(
            'INSERT INTO app_users (username, email, password_hash) VALUES (?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        self::startSession((int)Database::get()->lastInsertId(), $username);
        return [];
    }

    public static function login(string $login, string $password): bool
    {
        // Slow down guessing: after 5 failures in this session, wait 30 seconds between tries.
        $fails = $_SESSION['login_fails'] ?? 0;
        if ($fails >= 5 && time() - ($_SESSION['login_last_fail'] ?? 0) < 30) {
            return false;
        }
        $row = Database::one(
            'SELECT user_id, username, password_hash FROM app_users WHERE username = ? OR email = ?',
            [trim($login), trim($login)]
        );
        if ($row === null || !password_verify($password, $row['password_hash'])) {
            $_SESSION['login_fails'] = $fails + 1;
            $_SESSION['login_last_fail'] = time();
            return false;
        }
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            Database::exec('UPDATE app_users SET password_hash = ? WHERE user_id = ?',
                [password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
        }
        unset($_SESSION['login_fails'], $_SESSION['login_last_fail']);
        self::startSession((int)$row['user_id'], $row['username']);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    private static function startSession(int $userId, string $username): void
    {
        session_regenerate_id(true);    // new session id on login stops session fixation
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
    }
}
