<?php
declare(strict_types=1);

/**
 * PromptVault installer / seeder.
 *
 * Usage:
 *   php database/install.php            Create database + tables and seed if empty.
 *   php database/install.php --fresh    Drop the app database first, then reinstall (destructive).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This installer can only be run from the command line.\n");
}

$config = require __DIR__ . '/../config/config.php';
$db = $config['db'];
$fresh = in_array('--fresh', $argv ?? [], true);

if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $db['name'])) {
    fwrite(STDERR, "Invalid database name in config.\n");
    exit(1);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], (int) $db['port']),
        (string) $db['user'],
        (string) $db['pass'],
        $options
    );

    if ($fresh) {
        $pdo->exec('DROP DATABASE IF EXISTS `' . $db['name'] . '`');
        echo "Dropped existing database `{$db['name']}`.\n";
    }

    $pdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . $db['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $pdo->exec('USE `' . $db['name'] . '`');

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Could not read database/schema.sql');
    }

    $statements = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
    echo "Schema ready.\n";

    /* ----------------------------- Users ----------------------------- */
    $users = [
        [
            'username' => 'admin',
            'display_name' => 'Ashik Mahmud',
            'email' => 'admin@promptvault.local',
            'password' => 'Admin@123',
            'role' => 'admin',
            'plan' => 'business',
            'subscription_status' => 'active',
            'subscription_ends_at' => null,
        ],
        [
            'username' => 'manager',
            'display_name' => 'Nusrat Jahan',
            'email' => 'manager@promptvault.local',
            'password' => 'Manager@123',
            'role' => 'manager',
            'plan' => 'professional',
            'subscription_status' => 'active',
            'subscription_ends_at' => date('Y-m-d', time() + 30 * 86400),
        ],
    ];

    $checkUser = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $insertUser = $pdo->prepare(
        'INSERT INTO users (username, display_name, email, password_hash, role, plan, subscription_status, subscription_ends_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $createdUsers = 0;
    foreach ($users as $user) {
        $checkUser->execute([$user['username']]);
        if ($checkUser->fetchColumn()) {
            continue;
        }
        $insertUser->execute([
            $user['username'],
            $user['display_name'],
            $user['email'],
            password_hash($user['password'], PASSWORD_DEFAULT),
            $user['role'],
            $user['plan'],
            $user['subscription_status'],
            $user['subscription_ends_at'],
        ]);
        $createdUsers++;
    }
    echo "Users: {$createdUsers} created.\n";

    /* --------------------------- Demo data --------------------------- */
    $companyCount = (int) $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn();

    if ($companyCount === 0) {
        $companies = [
            [
                'name' => 'TabarakAllah Properties',
                'description' => 'Real estate marketing, listings and property advisory prompts.',
                'icon' => 'building-2',
                'color' => 'blue',
                'days_old' => 18,
                'chats' => [
                    ['Content Creation', 'chatgpt', null, 'https://chatgpt.com/', 'Draft property descriptions, reel scripts and weekly content ideas.', 1, 0, 3],
                    ['Facebook Ads Strategy', 'chatgpt', null, 'https://chatgpt.com/', 'Plan lead-generation campaigns, audiences and ad copy for new listings.', 1, 1, 5],
                    ['Website Development', 'gemini', null, 'https://gemini.google.com/app', 'Landing page copy, SEO structure and bug-fix research.', 0, 2, 2],
                    ['SEO & Marketing', 'gemini', null, 'https://gemini.google.com/app', 'Local SEO keywords, blog outlines and Google Business posts.', 1, 3, 4],
                    ['General Business Assistant', 'custom', 'Claude', 'https://claude.ai/new', 'Day-to-day strategy, emails and decision support.', 0, 5, 1],
                ],
            ],
            [
                'name' => 'Atom Web Services',
                'description' => 'Web development agency prompts for client work and agency growth.',
                'icon' => 'code-2',
                'color' => 'navy',
                'days_old' => 21,
                'chats' => [
                    ['Client Management', 'chatgpt', null, 'https://chatgpt.com/', 'Proposals, scope documents and clear client update emails.', 1, 0, 6],
                    ['Web Development', 'custom', 'Claude', 'https://claude.ai/new', 'Debug tricky issues, review code and plan new features.', 0, 1, 2],
                    ['Digital Marketing', 'chatgpt', null, 'https://chatgpt.com/', 'Campaign calendars, lead magnets and outreach sequences.', 0, 2, 7],
                    ['SEO Strategy', 'gemini', null, 'https://gemini.google.com/app', 'Technical audits, content clusters and ranking plans.', 0, 4, 3],
                    ['Business Planning', 'gemini', null, 'https://gemini.google.com/app', 'Pricing, service packaging and quarterly roadmaps.', 0, 6, 5],
                ],
            ],
            [
                'name' => 'Fumaha Properties',
                'description' => 'Property marketing and social content for the sales team.',
                'icon' => 'house',
                'color' => 'red',
                'days_old' => 14,
                'chats' => [
                    ['Property Marketing', 'chatgpt', null, 'https://chatgpt.com/', 'Launch campaigns and brochures for new projects.', 1, 0, 1],
                    ['Social Media Content', 'gemini', null, 'https://gemini.google.com/app', 'Post captions, carousel ideas and short-video hooks.', 0, 1, 9],
                    ['Website Management', 'custom', 'Perplexity', 'https://www.perplexity.ai/', 'Market research and competitor website scans.', 0, 3, 2],
                ],
            ],
        ];

        $ownerId = (int) $pdo->query("SELECT id FROM users WHERE username = 'manager' LIMIT 1")->fetchColumn();
        $insertCompany = $pdo->prepare(
            'INSERT INTO companies (user_id, name, description, icon, color, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertChat = $pdo->prepare(
            'INSERT INTO chats (company_id, project_id, name, platform, custom_platform, url, description, is_favorite, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $now = time();
        $pdo->beginTransaction();
        $chatTotal = 0;

        foreach ($companies as $company) {
            $insertCompany->execute([
                $ownerId,
                $company['name'],
                $company['description'],
                $company['icon'],
                $company['color'],
                date('Y-m-d H:i:s', $now - $company['days_old'] * 86400),
            ]);
            $companyId = (int) $pdo->lastInsertId();

            foreach ($company['chats'] as [$name, $platform, $custom, $url, $description, $favorite, $daysAgo, $hoursAgo]) {
                $created = $now - $daysAgo * 86400 - $hoursAgo * 3600 - 17 * 60;
                $chatTotal++;
                $insertChat->execute([
                    $companyId,
                    null,
                    $name,
                    $platform,
                    $custom,
                    $url,
                    $description,
                    $favorite,
                    $chatTotal,
                    date('Y-m-d H:i:s', $created),
                ]);
            }
        }

        $pdo->commit();
        echo "Demo data: " . count($companies) . " companies, {$chatTotal} chats created.\n";
    } else {
        echo "Companies already exist ({$companyCount}); demo data skipped.\n";
    }

    echo "\nPromptVault is ready.\n";
    echo "  URL:          http://localhost/Prompt%20Manger/ (or your virtual host)\n";
    echo "  Website:      home.php\n";
    echo "  Admin login:  admin-login.php  (admin / Admin@123)\n";
    echo "  Client login: login.php        (manager / Manager@123)\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . "\n");
    exit(1);
}
