<?php
/** @var string $page */
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var array $user */
/** @var array $stats */
/** @var array $sidebarCompanies */

$activeCompanyId = (int) ($_GET['company'] ?? 0);
$userInitials = initials((string) $user['display_name']);
$navItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => dashboard_url('dashboard')],
    ['key' => 'companies', 'label' => 'Companies', 'icon' => 'building-2', 'href' => dashboard_url('companies'), 'badge' => $stats['companies']],
    ['key' => 'chats', 'label' => 'All AI Chats', 'icon' => 'message-square-text', 'href' => dashboard_url('chats'), 'badge' => $stats['chats']],
    ['key' => 'favorites', 'label' => 'Favorites', 'icon' => 'star', 'href' => dashboard_url('favorites'), 'badge' => $stats['favorites']],
    ['key' => 'recent', 'label' => 'Recently Added', 'icon' => 'clock', 'href' => dashboard_url('recent')],
];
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
    <link rel="stylesheet" href="<?= e(site_url('assets/css/style.css')) ?>">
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
                <p class="side-label">Workspace</p>
                <?php foreach ($navItems as $item): ?>
                    <a class="side-link<?= $page === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $page === $item['key'] ? ' aria-current="page"' : '' ?>>
                        <span class="side-link-icon"><i data-lucide="<?= e($item['icon']) ?>"></i></span>
                        <span class="side-link-label"><?= e($item['label']) ?></span>
                        <?php if (isset($item['badge'])): ?>
                            <span class="side-badge"><?= (int) $item['badge'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="side-companies-section">
                <div class="side-label-row">
                    <p class="side-label">Companies</p>
                    <button type="button" class="side-mini-btn" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create" aria-label="Add company" title="Add company">
                        <i data-lucide="plus"></i>
                    </button>
                </div>

                <?php if (!$sidebarCompanies): ?>
                    <div class="side-empty-card">
                        <p>No companies yet. Add your first one to start organizing chats.</p>
                        <button type="button" class="btn btn-sm btn-soft-primary w-100" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                            <i data-lucide="plus"></i> Add company
                        </button>
                    </div>
                <?php else: ?>
                    <div class="side-companies" id="sidebarCompanies">
                        <?php foreach ($sidebarCompanies as $company):
                            $cid = (int) $company['id'];
                            $isOpen = $activeCompanyId === $cid;
                        ?>
                            <div class="side-company<?= $isOpen ? ' is-open' : '' ?>" data-company-id="<?= $cid ?>">
                                <button type="button" class="side-company-toggle" data-company-toggle aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-controls="side-company-panel-<?= $cid ?>" title="<?= e($company['name']) ?>">
                                    <?= render_company_avatar($company, 'sm') ?>
                                    <span class="side-company-name"><?= e($company['name']) ?></span>
                                    <span class="side-count"><?= (int) $company['chat_count'] ?></span>
                                    <i data-lucide="chevron-down" class="side-chevron"></i>
                                </button>
                                <div class="side-company-panel" id="side-company-panel-<?= $cid ?>">
                                    <div class="side-company-inner">
                                        <?php if (!$company['chats']): ?>
                                            <div class="side-empty">
                                                <span>No chat links yet.</span>
                                                <button type="button" class="side-inline-add" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create" data-company-id="<?= $cid ?>">
                                                    <i data-lucide="plus"></i> Add first chat
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($company['chats'] as $chat):
                                                $pm = platform_meta((string) $chat['platform'], $chat['custom_platform'] ?? null);
                                            ?>
                                                <a class="side-chat" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($chat['name']) ?> — opens in a new tab">
                                                    <span class="side-chat-icon tone-<?= e($pm['tone']) ?>"><i data-lucide="<?= e($pm['icon']) ?>"></i></span>
                                                    <span class="side-chat-name"><?= e($chat['name']) ?></span>
                                                    <?php if ((int) $chat['is_favorite'] === 1): ?>
                                                        <i data-lucide="star" class="side-chat-star" aria-label="Favorite"></i>
                                                    <?php endif; ?>
                                                    <i data-lucide="arrow-up-right" class="side-chat-go"></i>
                                                </a>
                                            <?php endforeach; ?>
                                            <a class="side-company-link" href="<?= e(dashboard_url('chats', ['company' => $cid])) ?>">
                                                View all <?= (int) $company['chat_count'] ?> chats
                                                <i data-lucide="arrow-right"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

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
            <button type="button" class="sidebar-cta" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                <span class="sidebar-cta-icon"><i data-lucide="plus"></i></span>
                <span class="sidebar-cta-text">
                    <strong>New AI Chat</strong>
                    <small>Save a conversation link</small>
                </span>
                <i data-lucide="arrow-up-right" class="sidebar-cta-arrow"></i>
            </button>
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
                <button type="button" class="search-trigger" data-open-search aria-label="Search chats">
                    <i data-lucide="search"></i>
                    <span class="search-trigger-text">Search chats…</span>
                    <kbd>Ctrl K</kbd>
                </button>
                <button type="button" class="icon-btn search-mobile-btn" data-open-search aria-label="Search chats">
                    <i data-lucide="search"></i>
                </button>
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
                        <li>
                            <button type="button" class="dropdown-item" data-open-search>
                                <i data-lucide="search"></i> Search chats
                            </button>
                        </li>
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
