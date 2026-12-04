<?php
declare(strict_types=1);

/** Escape text for HTML output. Use on every value that came from the database or the user. */
function h(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a link relative to the site's base URL. */
function url(string $path = ''): string
{
    return rtrim($GLOBALS['config']['base_url'] ?? '', '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** 'speed-boost' -> 'Speed Boost'. Reference data stores PokéAPI slugs for moves, abilities and natures. */
function pretty(?string $slug): string
{
    if ($slug === null || $slug === '') {
        return '';
    }
    return ucwords(str_replace('-', ' ', $slug));
}

/**
 * Actual stats from base stats, IVs, EVs, level and nature (standard formula since Gen III).
 * $base/$ivs/$evs are keyed hp, atk, def, spa, spd, spe. $nature has 'plus'/'minus' as stored in ref_natures.
 */
function calc_stats(array $base, array $ivs, array $evs, int $level, ?array $nature): array
{
    $natureKey = ['attack' => 'atk', 'defense' => 'def', 'sp_atk' => 'spa', 'sp_def' => 'spd', 'speed' => 'spe'];
    // Neutral natures (Hardy, Docile, ...) have no raised/lowered stat, so plus/minus are null.
    $plus = isset($nature['plus']) ? ($natureKey[$nature['plus']] ?? null) : null;
    $minus = isset($nature['minus']) ? ($natureKey[$nature['minus']] ?? null) : null;
    $out = [];
    foreach (['hp', 'atk', 'def', 'spa', 'spd', 'spe'] as $s) {
        $core = intdiv((2 * $base[$s] + $ivs[$s] + intdiv($evs[$s], 4)) * $level, 100);
        if ($s === 'hp') {
            $out[$s] = $base[$s] === 1 ? 1 : $core + $level + 10;   // Shedinja always has 1 HP
        } else {
            $mult = $s === $plus ? 1.1 : ($s === $minus ? 0.9 : 1.0);
            $out[$s] = (int)floor(($core + 5) * $mult);
        }
    }
    return $out;
}

// ---------- CSRF ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Checks the token from a form field or the X-CSRF-Token header (used by fetch()). */
function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

// ---------- flash messages (shown once on the next page) ----------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- JSON API helpers ----------

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): never
{
    json_response(['ok' => false, 'error' => $message] + $extra, $status);
}

/** Decode a JSON request body; for POST endpoints also checks the CSRF header. */
function read_json_body(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('POST required.', 405);
    }
    if (!csrf_valid()) {
        json_error('Your session expired. Reload the page and try again.', 400);
    }
    $raw = file_get_contents('php://input', false, null, 0, 200_000);
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        json_error('Request body must be JSON.');
    }
    return $data;
}

/** Only allow redirects to our own pages after login, never to another site. */
function safe_next(?string $next, string $default = 'teams.php'): string
{
    if ($next !== null && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&]*)?$/', $next)) {
        return $next;
    }
    return $default;
}

/** Embed data for page scripts. JSON_HEX_* makes it safe inside a <script> tag. */
function json_for_script(mixed $data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
