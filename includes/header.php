<?php
/** @var string $page */
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var array $user */
/** @var array $stats */
/** @var array $sidebarCompanies */
/** @var int $activeProjectId */
/** @var array|null $activeProject */

$activeCompanyId = (int) ($_GET['company'] ?? 0);
if ($activeCompanyId === 0 && !empty($activeProjectId) && !empty($activeProject['company_id'])) {
    $activeCompanyId = (int) $activeProject['company_id'];
}
$userInitials = initials((string) $user['display_name']);
$isAdmin = ($user['role'] ?? '') === 'admin';
$isMemberRole = ($user['role'] ?? '') === 'member';
$isManagerRole = ($user['role'] ?? '') === 'manager';
$clientStats = $isAdmin ? get_client_stats() : null;
$teamCount = $isManagerRole ? count(get_team_members((int) $user['id'])) : 0;
$workspaceNav = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => dashboard_url('dashboard')],
    ['key' => 'companies', 'label' => 'Companies', 'icon' => 'building-2', 'href' => dashboard_url('companies'), 'badge' => $stats['companies']],
    ['key' => 'projects', 'label' => 'Projects', 'icon' => 'folder-kanban', 'href' => dashboard_url('projects'), 'badge' => $stats['projects']],
    ['key' => 'chats', 'label' => 'All AI Chats', 'icon' => 'message-square-text', 'href' => dashboard_url('chats'), 'badge' => $stats['chats']],
    ['key' => 'favorites', 'label' => 'Favorites', 'icon' => 'star', 'href' => dashboard_url('favorites'), 'badge' => $stats['favorites']],
    ['key' => 'recent', 'label' => 'Recently Added', 'icon' => 'clock', 'href' => dashboard_url('recent')],
];
if ($isManagerRole) {
    array_splice($workspaceNav, 1, 0, [[
        'key' => 'team',
        'label' => 'Team',
        'icon' => 'users',
        'href' => dashboard_url('team'),
        'badge' => $teamCount,
    ]]);
}
$navItems = $isAdmin
    ? [
        ['key' => 'dashboard', 'label' => 'Clients', 'icon' => 'users-round', 'href' => dashboard_url('dashboard'), 'badge' => $clientStats['total'] ?? 0],
    ]
    : $workspaceNav;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle) ?> · <?= e((string) app_config('app_name')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/img/logo.svg')) ?>">
    <script>
        (function () {
            try {
                var pref = localStorage.getItem('pv-theme') || 'light';
                if (pref === 'system') {
                    pref = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', pref);
                document.documentElement.setAttribute('data-bs-theme', pref);
            } catch (e) {}
        })();
    </script>
    <link rel="preload" href="<?= e(site_url('assets/fonts/plus-jakarta-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(site_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/style.css')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="app-body" data-page="<?= e($page) ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="app-shell">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <div class="sidebar-head">
            <a class="brand" href="<?= e(dashboard_url('dashboard')) ?>" aria-label="<?= e((string) app_config('app_name')) ?> home">
                <img class="brand-logo" src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="44" height="44">
                <span class="brand-text">
                    <span class="brand-name">Prompt<span>Vault</span></span>
                    <span class="brand-sub">AI Prompt Manager</span>
                </span>
            </a>
            <button type="button" class="icon-btn sidebar-close-btn" data-sidebar-close aria-label="Close navigation">
                <i data-lucide="x"></i>
            </button>
            <button type="button" class="icon-btn sidebar-collapse-btn" data-sidebar-collapse aria-label="Collapse sidebar" title="Collapse sidebar">
                <i data-lucide="panel-left-close" class="collapse-icon-close"></i>
                <i data-lucide="panel-left-open" class="collapse-icon-open"></i>
            </button>
        </div>

        <div class="sidebar-scroll" id="sidebarScroll">
            <nav class="side-nav" aria-label="Workspace">
                <p class="side-label"><?= $isAdmin ? 'Console' : 'Workspace' ?></p>
                <?php foreach ($navItems as $item): ?>
                    <?php if ($item['key'] === 'companies'): ?>
                        <?php $companiesOpen = $page === 'companies' || $activeCompanyId > 0; ?>
                        <div class="side-dropdown<?= $companiesOpen ? ' is-open' : '' ?>" id="sideCompaniesMenu">
                            <div class="side-link side-dropdown-head<?= $page === 'companies' ? ' is-active' : '' ?>">
                                <a class="side-dropdown-main" href="<?= e($item['href']) ?>"<?= $page === 'companies' ? ' aria-current="page"' : '' ?>>
                                    <span class="side-link-icon"><i data-lucide="<?= e($item['icon']) ?>"></i></span>
                                    <span class="side-link-label"><?= e($item['label']) ?></span>
                                    <span class="side-badge"><?= (int) $item['badge'] ?></span>
                                </a>
                                <button type="button" class="side-dropdown-toggle" data-companies-toggle aria-expanded="<?= $companiesOpen ? 'true' : 'false' ?>" aria-controls="sideCompaniesPanel" aria-label="Show or hide companies" title="Show or hide companies">
                                    <i data-lucide="chevron-down" class="side-chevron"></i>
                                </button>
                            </div>
                            <div class="side-dropdown-panel" id="sideCompaniesPanel">
                                <div class="side-dropdown-inner">
                                    <?php if (!$sidebarCompanies): ?>
                                        <div class="side-empty-card">
                                            <?php if (!empty($canManageCompanies)): ?>
                                                <p>No companies yet. Add your first one to start organizing chats.</p>
                                                <button type="button" class="btn btn-sm btn-soft-primary w-100" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                                                    <i data-lucide="plus"></i> Add company
                                                </button>
                                            <?php else: ?>
                                                <p>No companies are shared with you yet. Ask your workspace owner for access.</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="side-companies" id="sidebarCompanies">
                                            <?php foreach ($sidebarCompanies as $company):
                                                $cid = (int) $company['id'];
                                                $chatPages = ['dashboard', 'chats', 'favorites', 'recent'];
                                                $isCompanyActive = $activeCompanyId === $cid && in_array($page, $chatPages, true);
                                                $companyHref = $isAdmin
                                                    ? dashboard_url('chats', ['company' => $cid])
                                                    : dashboard_url('dashboard', ['company' => $cid]);
                                            ?>
                                                <div class="side-company-group" data-company-id="<?= $cid ?>">
                                                    <div class="side-company-row<?= $isCompanyActive ? ' is-active' : '' ?>" data-company-id="<?= $cid ?>">
                                                        <a class="side-company-main" href="<?= e($companyHref) ?>" title="Open <?= e($company['name']) ?> chats"<?= $isCompanyActive ? ' aria-current="page"' : '' ?>>
                                                            <?= render_company_avatar($company, 'sm') ?>
                                                            <span class="side-company-name"><?= e($company['name']) ?></span>
                                                            <span class="side-count"><?= (int) $company['chat_count'] ?></span>
                                                        </a>
                                                        <?php if (!empty($canManageCompanies)): ?>
                                                            <button type="button" class="side-drag-handle" data-company-drag aria-label="Drag to reorder <?= e($company['name']) ?>" title="Drag to reorder">
                                                                <i data-lucide="grip-vertical"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if (!empty($canManageCompanies)): ?>
                                            <button type="button" class="side-add-company" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                                                <i data-lucide="plus"></i> Add company
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a class="side-link<?= $page === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $page === $item['key'] ? ' aria-current="page"' : '' ?>>
                            <span class="side-link-icon"><i data-lucide="<?= e($item['icon']) ?>"></i></span>
                            <span class="side-link-label"><?= e($item['label']) ?></span>
                            <?php if (isset($item['badge'])): ?>
                                <span class="side-badge"><?= (int) $item['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <nav class="side-nav side-nav-general" aria-label="General">
                <p class="side-label">General</p>
                <a class="side-link<?= $page === 'settings' ? ' is-active' : '' ?>" href="<?= e(dashboard_url('settings')) ?>"<?= $page === 'settings' ? ' aria-current="page"' : '' ?>>
                    <span class="side-link-icon"><i data-lucide="settings"></i></span>
                    <span class="side-link-label">Settings</span>
                </a>
                <form method="post" action="logout.php" class="side-logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="side-link side-link-logout">
                        <span class="side-link-icon"><i data-lucide="log-out"></i></span>
                        <span class="side-link-label">Logout</span>
                    </button>
                </form>
            </nav>
        </div>

        <div class="sidebar-foot">
            <?php if ($isAdmin): ?>
                <button type="button" class="sidebar-cta" data-bs-toggle="modal" data-bs-target="#clientModal" data-mode="create">
                    <span class="sidebar-cta-icon"><i data-lucide="user-plus"></i></span>
                    <span class="sidebar-cta-text">
                        <strong>New Client</strong>
                        <small>Add a subscriber</small>
                    </span>
                    <i data-lucide="arrow-up-right" class="sidebar-cta-arrow"></i>
                </button>
                <a class="sidebar-site-link" href="<?= e(site_url('home.php')) ?>">
                    <i data-lucide="globe"></i> View website
                </a>
            <?php elseif (!empty($canManageChats)): ?>
                <button type="button" class="sidebar-cta" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                    <span class="sidebar-cta-icon"><i data-lucide="plus"></i></span>
                    <span class="sidebar-cta-text">
                        <strong>New AI Chat</strong>
                        <small>Save a conversation link</small>
                    </span>
                    <i data-lucide="arrow-up-right" class="sidebar-cta-arrow"></i>
                </button>
            <?php endif; ?>
        </div>
    </aside>

    <div class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn mobile-menu-btn" data-sidebar-open aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">
                    <i data-lucide="menu"></i>
                </button>
                <div class="topbar-titles">
                    <h1><?= e($pageTitle) ?></h1>
                    <p><?= e($pageSubtitle) ?></p>
                </div>
            </div>

            <div class="topbar-actions">
                <?php if (!$isAdmin): ?>
                    <button type="button" class="search-trigger" data-open-search aria-label="Search chats">
                        <i data-lucide="search"></i>
                        <span class="search-trigger-text">Search chats…</span>
                        <kbd>Ctrl K</kbd>
                    </button>
                    <button type="button" class="icon-btn search-mobile-btn" data-open-search aria-label="Search chats">
                        <i data-lucide="search"></i>
                    </button>
                <?php endif; ?>
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Switch to dark theme" title="Switch theme">
                    <i data-lucide="moon" class="theme-icon-moon"></i>
                    <i data-lucide="sun" class="theme-icon-sun"></i>
                </button>
                <div class="dropdown">
                    <button type="button" class="profile-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Open profile menu">
                        <span class="profile-avatar"><?= e($userInitials) ?></span>
                        <span class="profile-meta">
                            <strong><?= e($user['display_name']) ?></strong>
                            <small><?= e(role_label((string) $user['role'])) ?></small>
                        </span>
                        <i data-lucide="chevron-down" class="profile-chevron"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end profile-menu">
                        <li class="profile-menu-head">
                            <span class="profile-avatar profile-avatar-sm"><?= e($userInitials) ?></span>
                            <div>
                                <strong><?= e($user['display_name']) ?></strong>
                                <small><?= e((string) ($user['email'] ?? $user['username'])) ?></small>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= e(dashboard_url('settings')) ?>">
                                <i data-lucide="settings"></i> Account settings
                            </a>
                        </li>
                        <?php if (!$isAdmin): ?>
                        <li>
                            <button type="button" class="dropdown-item" data-open-search>
                                <i data-lucide="search"></i> Search chats
                            </button>
                        </li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="logout.php">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item dropdown-item-danger">
                                    <i data-lucide="log-out"></i> Sign out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="page-content" id="main-content">
