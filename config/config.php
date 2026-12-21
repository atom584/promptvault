<?php
declare(strict_types=1);

$appEnv = getenv('APP_ENV') ?: 'local';
$showDemoEnv = getenv('SHOW_DEMO_CREDENTIALS');

$config = [
    'app_name' => 'PromptVault',
    'app_tagline' => 'AI Prompt Manager',
    'app_env' => $appEnv,
    'app_url' => rtrim((string) (getenv('APP_URL') ?: ''), '/'),
    'timezone' => 'Asia/Dhaka',

    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'prompt_manager',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
    ],

    // Demo quick-fill cards stay on in local/development and turn off automatically when APP_ENV=production.
    'show_demo_credentials' => $showDemoEnv !== false
        ? filter_var($showDemoEnv, FILTER_VALIDATE_BOOLEAN)
        : $appEnv !== 'production',

    'demo_accounts' => [
        [
            'label' => 'Admin',
            'role' => 'Manages clients & subscriptions',
            'username' => 'admin',
            'password' => 'Admin@123',
            'icon' => 'shield-check',
            'color' => 'blue',
            'portal' => 'admin',
        ],
        [
            'label' => 'Client',
            'role' => 'Uses the prompt workspace',
            'username' => 'manager',
            'password' => 'Manager@123',
            'icon' => 'pen-line',
            'color' => 'red',
            'portal' => 'client',
        ],
    ],

    'remember_days' => 30,
    'max_upload_bytes' => 2 * 1024 * 1024,
    'login_max_attempts' => 6,
    'login_lock_minutes' => 10,
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
