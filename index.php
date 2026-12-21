<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$pageMeta = [
    'dashboard' => ['Dashboard', "Here's what's happening across your prompt workspace."],
    'team' => ['Team', 'Invite people to use your companies and chats, with access you choose.'],
    'companies' => ['Companies', 'Group your AI workspaces by company.'],
    'projects' => ['Projects', 'Group chat links into projects under each company.'],
    'chats' => ['All AI Chats', 'Every conversation link in one place.'],
    'favorites' => ['Favorites', 'Your pinned conversations, ready when you are.'],
    'recent' => ['Recently Added', 'The latest links added to your workspace.'],
    'settings' => ['Settings', 'Profile, appearance and security.'],
];

$role = (string) ($user['role'] ?? '');
$isAdmin = $role === 'admin';
$isMember = $role === 'member';
$isManager = $role === 'manager';
$page = (string) ($_GET['page'] ?? 'dashboard');
if (!array_key_exists($page, $pageMeta)) {
    $page = 'dashboard';
}

if ($isAdmin) {
    // The admin console only manages clients & subscriptions; workspace pages belong to clients.
    if (!in_array($page, ['dashboard', 'settings'], true)) {
        $page = 'dashboard';
    }
    $pageMeta['dashboard'] = ['Clients', 'Manage client accounts, subscription plans and access.'];
} elseif ($isMember) {
    // Team members use the workspace only; they can never open the team manager.
    if (!in_array($page, ['dashboard', 'companies', 'projects', 'chats', 'favorites', 'recent', 'settings'], true)) {
        $page = 'dashboard';
    }
} elseif ($page === 'dashboard') {
    $pageMeta['dashboard'][1] = 'Every saved AI chat in one scannable list.';
}

[$pageTitle, $pageSubtitle] = $pageMeta[$page];

$workspace = workspace_context($user);
$ownerId = (int) $workspace['owner_id'];
$workspaceScope = $workspace['scope'];
$canManageChats = !empty($workspace['can_manage_chats']);
$canManageCompanies = !empty($workspace['can_manage_companies']);
$canManageTeam = $isManager;
$workspaceOwner = workspace_owner($user);
$teamMembers = [];

if ($isAdmin) {
    $stats = ['companies' => 0, 'projects' => 0, 'chats' => 0, 'chatgpt' => 0, 'gemini' => 0, 'custom' => 0, 'favorites' => 0];
    $sidebarCompanies = [];
    $companyOptions = [];
    $projectOptions = [];
    $activeProjectId = 0;
    $activeProject = null;
} else {
    $stats = get_stats($ownerId, $workspaceScope);
    $sidebarCompanies = get_sidebar_companies($ownerId, $workspaceScope);
    $companyOptions = get_company_options($ownerId, $workspaceScope);
    $projectOptions = get_project_options($ownerId, 0, $workspaceScope);
    $activeProjectId = max(0, (int) ($_GET['project'] ?? 0));
    $activeProject = $activeProjectId > 0 ? get_project_row($activeProjectId, $ownerId, $workspaceScope) : null;
    if ($activeProjectId > 0 && !$activeProject) {
        $activeProjectId = 0;
    }
    if ($page === 'team' && $canManageTeam) {
        $teamMembers = get_team_members($ownerId);
    }
}
$flashes = pull_flashes();

$view = in_array($page, ['favorites', 'recent'], true) ? 'chats' : $page;

require __DIR__ . '/includes/header.php';
require __DIR__ . '/pages/' . $view . '.php';
require __DIR__ . '/includes/footer.php';
