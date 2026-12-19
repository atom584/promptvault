<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$pageMeta = [
    'dashboard' => ['Dashboard', "Here's what's happening across your prompt workspace."],
    'companies' => ['Companies', 'Group your AI workspaces by company.'],
    'chats' => ['All AI Chats', 'Every conversation link in one place.'],
    'favorites' => ['Favorites', 'Your pinned conversations, ready when you are.'],
    'recent' => ['Recently Added', 'The latest links added to your workspace.'],
    'settings' => ['Settings', 'Profile, appearance and security.'],
];

$page = (string) ($_GET['page'] ?? 'dashboard');
if (!array_key_exists($page, $pageMeta)) {
    $page = 'dashboard';
}

[$pageTitle, $pageSubtitle] = $pageMeta[$page];

$stats = get_stats();
$sidebarCompanies = get_sidebar_companies();
$companyOptions = get_company_options();
$flashes = pull_flashes();

$view = in_array($page, ['favorites', 'recent'], true) ? 'chats' : $page;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/pages/' . $view . '.php';
require __DIR__ . '/includes/footer.php';
