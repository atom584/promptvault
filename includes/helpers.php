<?php
declare(strict_types=1);

function app_config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['app_config'] ?? [];
    if ($key === null) {
        return $config;
    }
    return array_key_exists($key, $config) ? $config[$key] : $default;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL relative to the app root (honours APP_URL when configured). */
function site_url(string $path = ''): string
{
    $base = (string) app_config('app_url', '');
    $path = ltrim($path, '/');
    if ($base === '') {
        return $path === '' ? './' : $path;
    }
    return $base . '/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . site_url($path));
    exit;
}

/** Only allow redirects back into this dashboard. */
function safe_return_target(?string $target): string
{
    $target = trim((string) $target);
    if ($target === '' || str_contains($target, '://') || str_starts_with($target, '//')) {
        return 'index.php';
    }
    if (!preg_match('/^index\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $target)) {
        return 'index.php';
    }
    return $target;
}

/* --------------------------------------------------------------------------
 * CSRF + flash messages
 * ------------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/* --------------------------------------------------------------------------
 * Domain vocabularies + presentation
 * ------------------------------------------------------------------------ */

function company_icons(): array
{
    return [
        'building-2' => 'Office building',
        'briefcase' => 'Briefcase',
        'house' => 'House',
        'rocket' => 'Rocket',
        'code-2' => 'Code',
        'megaphone' => 'Megaphone',
        'shopping-bag' => 'Shopping bag',
        'stethoscope' => 'Healthcare',
        'graduation-cap' => 'Education',
        'utensils' => 'Restaurant',
        'plane' => 'Travel',
        'scale' => 'Legal',
        'palette' => 'Creative',
        'wrench' => 'Services',
        'globe-2' => 'Global',
        'layers' => 'Agency',
        'bar-chart-3' => 'Consulting',
        'handshake' => 'Partnership',
        'dumbbell' => 'Fitness',
        'camera' => 'Media',
        'car' => 'Automotive',
        'lightbulb' => 'Startup',
    ];
}

function company_colors(): array
{
    return [
        'blue' => 'Royal blue',
        'navy' => 'Navy',
        'red' => 'Brand red',
        'teal' => 'Teal',
        'violet' => 'Violet',
        'amber' => 'Amber',
        'emerald' => 'Emerald',
        'rose' => 'Rose',
        'slate' => 'Slate',
    ];
}

function platform_keys(): array
{
    return ['chatgpt', 'gemini', 'custom'];
}

function platform_meta(string $platform, ?string $custom = null): array
{
    $custom = trim((string) $custom);

    return match ($platform) {
        'chatgpt' => [
            'key' => 'chatgpt',
            'label' => 'ChatGPT',
            'short' => 'ChatGPT',
            'icon' => 'bot',
            'tone' => 'chatgpt',
        ],
        'gemini' => [
            'key' => 'gemini',
            'label' => 'Gemini',
            'short' => 'Gemini',
            'icon' => 'gem',
            'tone' => 'gemini',
        ],
        default => [
            'key' => 'custom',
            'label' => $custom !== '' ? $custom : 'Custom AI',
            'short' => $custom !== '' ? $custom : 'Custom',
            'icon' => 'link-2',
            'tone' => 'custom',
        ],
    };
}

function company_logo_url(?string $logoPath): ?string
{
    $logoPath = trim((string) $logoPath);
    if ($logoPath === '' || !str_starts_with($logoPath, 'uploads/logos/')) {
        return null;
    }
    if (str_contains($logoPath, '..') || !preg_match('#^uploads/logos/[A-Za-z0-9._-]+$#', $logoPath)) {
        return null;
    }
    $full = dirname(__DIR__) . '/' . $logoPath;
    return is_file($full) ? site_url($logoPath) : null;
}

function company_avatar_color(string $color): string
{
    return array_key_exists($color, company_colors()) ? $color : 'blue';
}

function company_avatar_icon(string $icon): string
{
    return array_key_exists($icon, company_icons()) ? $icon : 'building-2';
}

/** @param array<string,mixed> $company */
function render_company_avatar(array $company, string $size = 'md'): string
{
    $sizeClass = 'company-avatar-' . preg_replace('/[^a-z]/', '', $size);
    $logo = company_logo_url($company['logo_path'] ?? null);

    if ($logo !== null) {
        return '<span class="company-avatar ' . e($sizeClass) . ' has-logo">'
            . '<img src="' . e($logo) . '" alt="" loading="lazy"></span>';
    }

    $color = company_avatar_color((string) ($company['color'] ?? 'blue'));
    $icon = company_avatar_icon((string) ($company['icon'] ?? 'building-2'));

    return '<span class="company-avatar ' . e($sizeClass) . ' color-' . e($color) . '">'
        . '<i data-lucide="' . e($icon) . '"></i></span>';
}

function render_platform_tile(string $platform, ?string $custom = null, string $size = ''): string
{
    $meta = platform_meta($platform, $custom);
    $sizeClass = $size !== '' ? ' platform-tile-' . preg_replace('/[^a-z]/', '', $size) : '';
    return '<span class="platform-tile tone-' . e($meta['tone']) . e($sizeClass) . '" title="' . e($meta['label']) . '">'
        . '<i data-lucide="' . e($meta['icon']) . '"></i></span>';
}

function initials(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if ($name === '') {
        return 'PV';
    }
    $parts = preg_split('/\s+/u', $name) ?: [];
    if (count($parts) === 1) {
        return strtoupper(mb_substr($parts[0], 0, 2));
    }
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

function format_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . 'd ago';
    }
    return date(date('Y', $ts) === date('Y') ? 'M j' : 'M j, Y', $ts);
}

function truncate_text(string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length - 1)) . '…';
}

/* --------------------------------------------------------------------------
 * Input cleanup
 * ------------------------------------------------------------------------ */

function clean_text(mixed $value, int $maxLength): string
{
    $value = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
    return mb_substr($value, 0, $maxLength);
}

function clean_multiline(mixed $value, int $maxLength): string
{
    $value = str_replace(["\r\n", "\r"], "\n", (string) $value);
    $value = trim(preg_replace("/[ \t]+/u", ' ', $value) ?? '');
    return mb_substr($value, 0, $maxLength);
}

function normalize_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (!preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
        $url = 'https://' . $url;
    }
    if (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return null;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = (string) ($parts['host'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return null;
    }
    return $url;
}

function like_escape(string $value): string
{
    return addcslashes($value, '%_\\');
}

function to_bool(mixed $value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    return in_array(strtolower((string) $value), ['1', 'true', 'on', 'yes'], true);
}

/** Build a dashboard URL with query parameters. */
function dashboard_url(string $page, array $params = []): string
{
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '');
    $query = ['page' => $page] + $params;
    return 'index.php?' . http_build_query($query);
}

/* --------------------------------------------------------------------------
 * Subscription plans
 * ------------------------------------------------------------------------ */

/** @return array<string,array<string,mixed>> */
function subscription_plans(): array
{
    return [
        'starter' => [
            'label' => 'Starter',
            'price' => 9,
            'tagline' => 'For solo founders getting organized.',
            'features' => [
                '1 workspace owner',
                'Up to 3 companies',
                'Up to 50 chat links',
                'Favorites & instant search',
                'Auto prompt on open',
            ],
        ],
        'professional' => [
            'label' => 'Professional',
            'price' => 19,
            'tagline' => 'For growing teams and agencies.',
            'popular' => true,
            'features' => [
                'Everything in Starter',
                'Unlimited companies & projects',
                'Unlimited chat links',
                'Custom AI platform links',
                'Priority email support',
            ],
        ],
        'business' => [
            'label' => 'Business',
            'price' => 39,
            'tagline' => 'For companies running many brands.',
            'features' => [
                'Everything in Professional',
                'Multiple client workspaces',
                'Dedicated onboarding call',
                'Subscription manager dashboard',
                'Priority support, 24h reply',
            ],
        ],
    ];
}

/** @return array<string,string> */
function subscription_statuses(): array
{
    return [
        'active' => 'Active',
        'trial' => 'Trial',
        'suspended' => 'Suspended',
        'expired' => 'Expired',
    ];
}

/** Effective subscription status: a past renewal date makes an active plan expired. */
function subscription_effective_status(array $user): string
{
    $status = (string) ($user['subscription_status'] ?? 'active');
    if (!array_key_exists($status, subscription_statuses())) {
        $status = 'active';
    }
    if ($status === 'active' || $status === 'trial') {
        $ends = (string) ($user['subscription_ends_at'] ?? '');
        if ($ends !== '' && $ends < date('Y-m-d')) {
            return 'expired';
        }
    }
    return $status;
}

/** Null when a client may use the app, otherwise the reason login is blocked. */
function subscription_block_reason(array $user): ?string
{
    $status = subscription_effective_status($user);
    if ($status === 'active' || $status === 'trial') {
        return null;
    }
    $plan = subscription_plans()[(string) ($user['plan'] ?? 'starter')]['label'] ?? 'subscription';
    if ($status === 'suspended') {
        return 'Your ' . $plan . ' subscription is suspended. Please contact the administrator to restore access.';
    }
    return 'Your ' . $plan . ' subscription has expired. Please contact the administrator to renew it.';
}

function present_client(array $row): array
{
    $planKey = (string) ($row['plan'] ?? 'starter');
    $plans = subscription_plans();
    $status = subscription_effective_status($row);
    $ends = (string) ($row['subscription_ends_at'] ?? '');

    return [
        'id' => (int) $row['id'],
        'display_name' => (string) $row['display_name'],
        'username' => (string) $row['username'],
        'email' => (string) ($row['email'] ?? ''),
        'plan' => $planKey,
        'plan_label' => (string) ($plans[$planKey]['label'] ?? ucfirst($planKey)),
        'status' => $status,
        'status_label' => subscription_statuses()[$status] ?? ucfirst($status),
        'ends_at' => $ends,
        'ends_label' => $ends !== '' ? format_date($ends, 'M j, Y') : '',
        'initials' => initials((string) $row['display_name']),
        'created_at' => format_date($row['created_at'] ?? null),
        'company_count' => (int) ($row['company_count'] ?? 0),
        'chat_count' => (int) ($row['chat_count'] ?? 0),
        'blocked' => subscription_block_reason($row) !== null,
    ];
}

/** @return array<string,array{label:string,description:string}> */
function team_permissions(): array
{
    return [
        'chats.manage' => [
            'label' => 'Manage chats',
            'description' => 'Add, edit, delete and favorite chat links.',
        ],
        'companies.manage' => [
            'label' => 'Manage companies & projects',
            'description' => 'Add, edit, delete and reorder companies and projects.',
        ],
    ];
}

/** @return array<int,string> */
function member_permission_keys(array $member): array
{
    $decoded = json_decode((string) ($member['permissions'] ?? ''), true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_intersect(array_keys(team_permissions()), $decoded));
}

/** Present a team member row for the team page / JSON API. */
function present_member(array $row, array $companyIds = [], array $projectIds = [], array $chatIds = []): array
{
    $perms = member_permission_keys($row);
    $ids = array_map('intval', $companyIds);

    return [
        'id' => (int) $row['id'],
        'display_name' => (string) $row['display_name'],
        'username' => (string) $row['username'],
        'email' => (string) ($row['email'] ?? ''),
        'initials' => initials((string) $row['display_name']),
        'created_at' => format_date($row['created_at'] ?? null),
        'permissions' => $perms,
        'company_ids' => $ids,
        'project_ids' => array_map('intval', $projectIds),
        'chat_ids' => array_map('intval', $chatIds),
        'company_count' => isset($row['company_count']) ? (int) $row['company_count'] : count($ids),
    ];
}

/** Short starter prompt auto-generated from a chat's name and description. */
function chat_prompt(array $chat): string
{
    $name = trim((string) ($chat['name'] ?? ''));
    $desc = trim((string) preg_replace('/\s+/', ' ', (string) ($chat['description'] ?? '')));
    $prompt = 'Act as my ' . ($name !== '' ? $name : 'AI') . ' assistant.';
    if ($desc !== '') {
        $prompt .= ' Context: ' . rtrim($desc, " .\t\n\r\0\x0B") . '.';
    }
    $prompt .= ' Give concise, practical answers with clear next steps — and ask me for any details you still need.';

    return $prompt;
}

/** Present a joined chat row for the JSON API. */
function present_chat(array $row): array
{
    $meta = platform_meta((string) $row['platform'], $row['custom_platform'] ?? null);

    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'description' => (string) ($row['description'] ?? ''),
        'prompt' => chat_prompt($row),
        'url' => (string) $row['url'],
        'platform' => (string) $row['platform'],
        'platform_label' => $meta['label'],
        'platform_icon' => $meta['icon'],
        'platform_tone' => $meta['tone'],
        'custom_platform' => $row['custom_platform'] !== null ? (string) $row['custom_platform'] : '',
        'is_favorite' => (bool) $row['is_favorite'],
        'project_id' => (int) ($row['project_id'] ?? 0),
        'project_name' => (string) ($row['project_name'] ?? ''),
        'company_id' => (int) $row['company_id'],
        'company_name' => (string) ($row['company_name'] ?? ''),
        'company_icon' => (string) ($row['company_icon'] ?? 'building-2'),
        'company_color' => (string) ($row['company_color'] ?? 'blue'),
        'company_logo_url' => company_logo_url($row['company_logo_path'] ?? null),
        'created_at' => format_date($row['created_at'] ?? null),
        'created_iso' => !empty($row['created_at']) ? date('c', strtotime((string) $row['created_at'])) : '',
        'created_ago' => time_ago($row['created_at'] ?? null),
    ];
}

/** Present a project row for the JSON API. */
function present_project(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'company_id' => (int) $row['company_id'],
        'company_name' => (string) ($row['company_name'] ?? ''),
        'chat_count' => (int) ($row['chat_count'] ?? 0),
    ];
}

/** Present a company row for the JSON API. */
function present_company(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'description' => (string) ($row['description'] ?? ''),
        'icon' => company_avatar_icon((string) ($row['icon'] ?? 'building-2')),
        'color' => company_avatar_color((string) ($row['color'] ?? 'blue')),
        'logo_url' => company_logo_url($row['logo_path'] ?? null),
        'chat_count' => (int) ($row['chat_count'] ?? 0),
        'favorite_count' => (int) ($row['favorite_count'] ?? 0),
    ];
}
