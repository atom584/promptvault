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
        'manager' => 'Client',
        'member' => 'Team Member',
        default => 'Member',
    };
}

/** The account whose subscription and workspace a user acts in (self, or the owner for team members). */
function workspace_owner(array $user): array
{
    if (($user['role'] ?? '') !== 'member') {
        return $user;
    }
    $owner = !empty($user['owner_id']) ? find_user_by_id((int) $user['owner_id']) : null;
    if (!$owner || ($owner['role'] ?? '') !== 'manager') {
        return [
            'display_name' => 'Workspace',
            'role' => 'manager',
            'plan' => 'starter',
            'subscription_status' => 'suspended',
            'subscription_ends_at' => null,
        ];
    }
    return $owner;
}

/**
 * What the current user may see and do in the workspace.
 *
 * @return array{owner_id:int,company_ids:?array<int,int>,project_ids:?array<int,int>,chat_ids:?array<int,int>,scope:?array<string,array<int,int>>,is_member:bool,can_manage_chats:bool,can_manage_companies:bool}
 */
function workspace_context(array $user): array
{
    if (($user['role'] ?? '') === 'member') {
        $perms = member_permission_keys($user);
        $scope = get_member_workspace_scope((int) $user['id']);
        return [
            'owner_id' => (int) ($user['owner_id'] ?? 0),
            'company_ids' => $scope['companies'],
            'project_ids' => $scope['projects'],
            'chat_ids' => $scope['chats'],
            'scope' => $scope,
            'is_member' => true,
            'can_manage_chats' => in_array('chats.manage', $perms, true),
            'can_manage_companies' => in_array('companies.manage', $perms, true),
        ];
    }
    return [
        'owner_id' => (int) $user['id'],
        'company_ids' => null,
        'project_ids' => null,
        'chat_ids' => null,
        'scope' => null,
        'is_member' => false,
        'can_manage_chats' => true,
        'can_manage_companies' => true,
    ];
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
        $loginUrl = ($_COOKIE['pv_last_portal'] ?? '') === 'admin' ? 'admin-login.php' : 'login.php';
        $safeTarget = safe_return_target($target);
        if ($safeTarget !== 'index.php') {
            $loginUrl .= '?redirect=' . rawurlencode($safeTarget);
        }
        redirect($loginUrl);
    }
    if (($user['role'] ?? '') !== 'admin' && subscription_block_reason(workspace_owner($user)) !== null) {
        logout_user();
        redirect('login.php?blocked=1');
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
function attempt_login(string $username, string $password, bool $remember, ?string $portal = null): array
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

    $role = (string) ($user['role'] ?? 'manager');
    if ($portal === 'admin' && $role !== 'admin') {
        return ['ok' => false, 'error' => 'This is a client account. Please sign in on the client login page.'];
    }
    if ($portal === 'client' && $role === 'admin') {
        return ['ok' => false, 'error' => 'This is the client login. Administrators should sign in on the admin login page.'];
    }
    if ($role === 'member') {
        $owner = workspace_owner($user);
        if (subscription_block_reason($owner) !== null) {
            return ['ok' => false, 'error' => 'Your team workspace is unavailable because the workspace subscription is suspended or expired. Please contact your workspace owner.'];
        }
    } elseif ($role !== 'admin') {
        $blocked = subscription_block_reason($user);
        if ($blocked !== null) {
            return ['ok' => false, 'error' => $blocked];
        }
    }

    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }

    $clear = db()->prepare('DELETE FROM login_attempts WHERE ip = ? OR username = ?');
    $clear->execute([$ip, $username]);

    login_user($user, $remember);

    // Remember which portal was used so an expired session returns to the same login page.
    setcookie('pv_last_portal', $portal === 'admin' ? 'admin' : 'client', [
        'expires' => time() + 30 * 86400,
        'path' => '/',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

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
