<?php
declare(strict_types=1);

const REMEMBER_COOKIE = 'promptvault_remember';

function is_https_request(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('promptvault_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'manager' => 'Content Manager',
        default => 'Member',
    };
}

function current_user(bool $refresh = false): ?array
{
    static $resolved = false;
    static $user = null;

    if ($resolved && !$refresh) {
        return $user;
    }

    $resolved = true;
    $user = null;

    if (!empty($_SESSION['user_id'])) {
        $found = find_user_by_id((int) $_SESSION['user_id']);
        if ($found) {
            $user = $found;
            return $user;
        }
        unset($_SESSION['user_id']);
    }

    $remembered = attempt_remember_login();
    if ($remembered) {
        $user = $remembered;
    }

    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $target = $_SERVER['REQUEST_URI'] ?? '';
        // REQUEST_URI includes the app folder; keep only the index.php part when possible.
        $target = basename((string) parse_url($target, PHP_URL_PATH));
        if ($target === 'index.php' && !empty($_SERVER['QUERY_STRING'])) {
            $target .= '?' . $_SERVER['QUERY_STRING'];
        }
        $loginUrl = 'login.php';
        $safeTarget = safe_return_target($target);
        if ($safeTarget !== 'index.php') {
            $loginUrl .= '?redirect=' . rawurlencode($safeTarget);
        }
        redirect($loginUrl);
    }
    return $user;
}

/* --------------------------------------------------------------------------
 * Login / logout
 * ------------------------------------------------------------------------ */

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_lock_seconds(string $username, string $ip): int
{
    $maxAttempts = (int) app_config('login_max_attempts', 6);
    $lockMinutes = (int) app_config('login_lock_minutes', 10);
    $since = date('Y-m-d H:i:s', time() - $lockMinutes * 60);

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS failures, MIN(attempted_at) AS first_at
         FROM login_attempts
         WHERE success = 0 AND attempted_at >= ? AND (ip = ? OR username = ?)'
    );
    $stmt->execute([$since, $ip, $username]);
    $row = $stmt->fetch();

    if ((int) ($row['failures'] ?? 0) < $maxAttempts) {
        return 0;
    }

    $unlockAt = strtotime((string) $row['first_at']) + $lockMinutes * 60;
    return max(1, $unlockAt - time());
}

/**
 * @return array{ok:bool,error?:string}
 */
function attempt_login(string $username, string $password, bool $remember): array
{
    $username = trim($username);
    $ip = client_ip();

    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'Please enter both your username and password.'];
    }

    $lockSeconds = login_lock_seconds($username, $ip);
    if ($lockSeconds > 0) {
        $wait = max(1, (int) ceil($lockSeconds / 60));
        return [
            'ok' => false,
            'error' => 'Too many failed attempts. Please try again in ' . $wait . ' ' . ($wait === 1 ? 'minute' : 'minutes') . '.',
        ];
    }

    // Housekeeping: drop attempts older than one day.
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');

    $user = find_user_by_username($username);
    $hash = $user['password_hash'] ?? password_hash('promptvault-invalid-login-placeholder', PASSWORD_DEFAULT);
    $valid = password_verify($password, $hash) && $user !== null;

    if (!$valid) {
        $stmt = db()->prepare('INSERT INTO login_attempts (username, ip, attempted_at, success) VALUES (?, ?, NOW(), 0)');
        $stmt->execute([mb_substr($username, 0, 190), $ip]);

        return ['ok' => false, 'error' => 'Incorrect username or password. Please try again.'];
    }

    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }

    $clear = db()->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?');
    $clear->execute([$ip, $username]);

    login_user($user, $remember);

    return ['ok' => true];
}

function login_user(array $user, bool $remember, bool $rotateRemember = true): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_secure_session();
    }

    if ($rotateRemember) {
        revoke_current_remember_token();
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['login_at'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    if ($remember) {
        issue_remember_token((int) $user['id']);
    } else {
        clear_remember_cookie();
    }
}

function logout_user(): void
{
    revoke_current_remember_token();
    clear_remember_cookie();

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

/* --------------------------------------------------------------------------
 * Remember-me tokens (selector + hashed validator, rotated on every use)
 * ------------------------------------------------------------------------ */

function set_remember_cookie(string $value, int $expires): void
{
    setcookie(REMEMBER_COOKIE, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_remember_cookie(): void
{
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
    setcookie(REMEMBER_COOKIE, '', [
        'expires' => time() - 42000,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function issue_remember_token(int $userId): void
{
    $days = max(1, (int) app_config('remember_days', 30));
    $expires = time() + $days * 86400;

    db()->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $stmt = db()->prepare(
        'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, created_at)
         VALUES (?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $userId,
        $selector,
        hash('sha256', $validator),
        date('Y-m-d H:i:s', $expires),
    ]);

    set_remember_cookie($selector . ':' . $validator, $expires);
}

function revoke_current_remember_token(): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, ':')) {
        return;
    }
    [$selector] = explode(':', $cookie, 2);
    if (preg_match('/^[a-f0-9]{24}$/', $selector)) {
        $stmt = db()->prepare('DELETE FROM remember_tokens WHERE selector = ?');
        $stmt->execute([$selector]);
    }
}

function attempt_remember_login(): ?array
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !str_contains($cookie, ':')) {
        return null;
    }

    [$selector, $validator] = explode(':', $cookie, 2);
    if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
        clear_remember_cookie();
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM remember_tokens WHERE selector = ? LIMIT 1');
    $stmt->execute([$selector]);
    $token = $stmt->fetch();

    if (!$token) {
        clear_remember_cookie();
        return null;
    }

    $expired = strtotime((string) $token['expires_at']) < time();
    $matches = hash_equals((string) $token['validator_hash'], hash('sha256', $validator));

    // One-time use: the token is removed whether it succeeds or not.
    $delete = db()->prepare('DELETE FROM remember_tokens WHERE id = ?');
    $delete->execute([(int) $token['id']]);

    if ($expired || !$matches) {
        clear_remember_cookie();
        return null;
    }

    $user = find_user_by_id((int) $token['user_id']);
    if (!$user) {
        clear_remember_cookie();
        return null;
    }

    login_user($user, true, false);

    return $user;
}
