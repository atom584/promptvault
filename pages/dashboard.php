<?php
/** @var array $user */
/** @var array $stats */

$recentChats = get_chats(['sort' => 'newest', 'limit' => 5]);
$companies = get_companies_with_counts();
$chatsByCompany = get_chats_grouped_by_company();

$totalChats = max(1, $stats['chats']);
$pct = static fn(int $part): int => (int) round(($part / $totalChats) * 100);
$companiesWithChats = count(array_filter($companies, static fn(array $c): bool => $c['chat_count'] > 0));

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) $user['display_name']))[0] ?: (string) $user['display_name'];

$segChat = $stats['chats'] > 0 ? round(($stats['chatgpt'] / $stats['chats']) * 100, 2) : 0;
$segGem = $stats['chats'] > 0 ? round($segChat + (($stats['gemini'] / $stats['chats']) * 100), 2) : 0;
$donutStyle = $stats['chats'] > 0
    ? sprintf(
        'background: conic-gradient(var(--chart-chatgpt) 0%% %.2f%%, var(--chart-gemini) %.2f%% %.2f%%, var(--chart-custom) %.2f%% 100%%);',
        $segChat,
        $segChat,
        $segGem,
        $segGem
    )
    : 'background: var(--surface-3);';

$platformLegend = [
    ['label' => 'ChatGPT', 'count' => $stats['chatgpt'], 'tone' => 'chatgpt', 'pct' => $pct($stats['chatgpt'])],
    ['label' => 'Gemini', 'count' => $stats['gemini'], 'tone' => 'gemini', 'pct' => $pct($stats['gemini'])],
    ['label' => 'Custom AI', 'count' => $stats['custom'], 'tone' => 'custom', 'pct' => $pct($stats['custom'])],
];
?>

<!-- Hero + quick actions -->
<section class="dash-hero">
    <span class="hero-orb hero-orb-1" aria-hidden="true"></span>
    <span class="hero-orb hero-orb-2" aria-hidden="true"></span>
    <span class="hero-ring" aria-hidden="true"></span>

    <div class="hero-copy">
        <span class="hero-eyebrow"><span class="hero-pulse"></span> Workspace overview</span>
        <h2><?= e($greeting) ?>, <?= e($firstName) ?>.</h2>
        <p>
            You have <strong><?= (int) $stats['chats'] ?> AI <?= $stats['chats'] === 1 ? 'conversation' : 'conversations' ?></strong>
            saved across <strong><?= (int) $stats['companies'] ?> <?= $stats['companies'] === 1 ? 'company' : 'companies' ?></strong>.
            Pick up right where you left off.
        </p>
        <div class="hero-actions">
            <button type="button" class="btn btn-hero-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                <i data-lucide="plus"></i> Add AI Chat
            </button>
            <a class="btn btn-hero-ghost" href="<?= e(dashboard_url('chats')) ?>">
                Browse all chats <i data-lucide="arrow-right"></i>
            </a>
        </div>
    </div>

    <div class="hero-quick">
        <div class="hero-quick-head">
            <span>Quick actions</span>
            <span class="hero-quick-badge"><i data-lucide="zap"></i> One click</span>
        </div>
        <div class="hero-quick-grid">
            <button type="button" class="quick-tile" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                <span class="quick-icon q-blue"><i data-lucide="building-2"></i></span>
                <span class="quick-text"><strong>Add Company</strong><small>New workspace</small></span>
                <i data-lucide="plus" class="quick-go"></i>
            </button>
            <button type="button" class="quick-tile" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                <span class="quick-icon q-red"><i data-lucide="message-square-plus"></i></span>
                <span class="quick-text"><strong>Add AI Chat</strong><small>Save a link</small></span>
                <i data-lucide="plus" class="quick-go"></i>
            </button>
            <button type="button" class="quick-tile" data-open-search>
                <span class="quick-icon q-indigo"><i data-lucide="search"></i></span>
                <span class="quick-text"><strong>Search Chats</strong><small>Jump to a link</small></span>
                <i data-lucide="arrow-up-right" class="quick-go"></i>
            </button>
            <a class="quick-tile" href="<?= e(dashboard_url('chats')) ?>">
                <span class="quick-icon q-teal"><i data-lucide="layout-grid"></i></span>
                <span class="quick-text"><strong>View All Chats</strong><small><?= (int) $stats['chats'] ?> saved links</small></span>
                <i data-lucide="arrow-right" class="quick-go"></i>
            </a>
        </div>
    </div>
</section>

<!-- Stats -->
<section class="stats-grid" aria-label="Workspace totals">
    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-blue"><i data-lucide="building-2"></i></span>
            <span class="stat-chip">Workspaces</span>
        </div>
        <div class="stat-value"><?= (int) $stats['companies'] ?></div>
        <div class="stat-label">Total Companies</div>
        <div class="stat-foot"><?= $companiesWithChats ?> with saved chats</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-navy"><i data-lucide="message-square-text"></i></span>
            <span class="stat-chip">All links</span>
        </div>
        <div class="stat-value"><?= (int) $stats['chats'] ?></div>
        <div class="stat-label">Total AI Chats</div>
        <div class="stat-foot">Across <?= (int) $stats['companies'] ?> <?= $stats['companies'] === 1 ? 'company' : 'companies' ?></div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-chatgpt"><i data-lucide="bot"></i></span>
            <span class="stat-chip"><?= $pct($stats['chatgpt']) ?>% of links</span>
        </div>
        <div class="stat-value"><?= (int) $stats['chatgpt'] ?></div>
        <div class="stat-label">Total ChatGPT Links</div>
        <div class="stat-foot">OpenAI conversations</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-gemini"><i data-lucide="gem"></i></span>
            <span class="stat-chip"><?= $pct($stats['gemini']) ?>% of links</span>
        </div>
        <div class="stat-value"><?= (int) $stats['gemini'] ?></div>
        <div class="stat-label">Total Gemini Links</div>
        <div class="stat-foot">Google Gemini conversations</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-gold"><i data-lucide="star"></i></span>
            <span class="stat-chip"><?= $pct($stats['favorites']) ?>% pinned</span>
        </div>
        <div class="stat-value"><?= (int) $stats['favorites'] ?></div>
        <div class="stat-label">Total Favorites</div>
        <div class="stat-foot">Pinned for quick access</div>
    </article>
</section>

<!-- Recent + platform mix -->
<div class="dash-two-col">
    <section class="panel recent-panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Recently Added Chats</h2>
                <p class="panel-sub">The newest conversation links in your workspace.</p>
            </div>
            <a class="btn btn-soft-primary btn-sm" href="<?= e(dashboard_url('recent')) ?>">
                View all <i data-lucide="arrow-right"></i>
            </a>
        </div>

        <?php if (!$recentChats): ?>
            <div class="empty-state empty-state-compact">
                <span class="empty-icon"><i data-lucide="message-square-plus"></i></span>
                <h3>No chats saved yet</h3>
                <p>Add your first AI conversation link and it will show up here.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                    <i data-lucide="plus"></i> Add AI Chat
                </button>
            </div>
        <?php else: ?>
            <div class="recent-list">
                <?php foreach ($recentChats as $chat):
                    $pm = platform_meta((string) $chat['platform'], $chat['custom_platform'] ?? null);
                ?>
                    <div class="recent-item">
                        <?= render_platform_tile((string) $chat['platform'], $chat['custom_platform'] ?? null) ?>
                        <div class="recent-main">
                            <a class="recent-name" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer">
                                <span><?= e($chat['name']) ?></span>
                                <i data-lucide="arrow-up-right"></i>
                            </a>
                            <div class="recent-sub">
                                <span><?= e($pm['label']) ?></span>
                                <span class="meta-dot"></span>
                                <span><?= e($chat['company_name']) ?></span>
                            </div>
                        </div>
                        <div class="recent-side">
                            <?php if ((int) $chat['is_favorite'] === 1): ?>
                                <span class="recent-star" title="Favorite"><i data-lucide="star"></i></span>
                            <?php endif; ?>
                            <span class="recent-time" title="<?= e(format_date($chat['created_at'], 'M j, Y · g:i A')) ?>"><?= e(time_ago($chat['created_at'])) ?></span>
                            <button type="button" class="icon-btn icon-btn-sm recent-action" data-copy-url data-url="<?= e($chat['url']) ?>" aria-label="Copy link for <?= e($chat['name']) ?>" title="Copy link">
                                <i data-lucide="copy"></i>
                            </button>
                            <button type="button" class="icon-btn icon-btn-sm recent-action" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="edit" data-id="<?= (int) $chat['id'] ?>" aria-label="Edit <?= e($chat['name']) ?>" title="Edit chat">
                                <i data-lucide="pencil"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel mix-panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Platform Mix</h2>
                <p class="panel-sub">Where your saved conversations live.</p>
            </div>
            <span class="panel-tag"><i data-lucide="pie-chart"></i> Overview</span>
        </div>

        <div class="mix-body">
            <div class="donut" style="<?= e($donutStyle) ?>" role="img" aria-label="Platform distribution: <?= (int) $stats['chatgpt'] ?> ChatGPT, <?= (int) $stats['gemini'] ?> Gemini, <?= (int) $stats['custom'] ?> custom">
                <div class="donut-center">
                    <strong><?= (int) $stats['chats'] ?></strong>
                    <span>Total links</span>
                </div>
            </div>
            <div class="mix-legend">
                <?php foreach ($platformLegend as $item): ?>
                    <div class="mix-row">
                        <span class="mix-dot tone-<?= e($item['tone']) ?>"></span>
                        <span class="mix-name"><?= e($item['label']) ?></span>
                        <span class="mix-count"><?= (int) $item['count'] ?></span>
                        <span class="mix-pct"><?= (int) $item['pct'] ?>%</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="mix-callout">
            <span class="mix-callout-icon"><i data-lucide="sparkles"></i></span>
            <p>
                <?php if ($stats['chats'] > 0): ?>
                    <strong><?= $pct($stats['chatgpt'] + $stats['gemini']) ?>%</strong> of your links are on ChatGPT or Gemini.
                    <?= $stats['custom'] > 0 ? 'The other ' . (int) $stats['custom'] . ' use custom AI tools.' : 'No custom tools added yet.' ?>
                <?php else: ?>
                    Add your first chat link to see your platform mix.
                <?php endif; ?>
            </p>
        </div>
    </section>
</div>

<!-- Companies -->
<section class="companies-section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Your Companies</h2>
            <p class="section-sub">Expand any company to launch its saved chat links.</p>
        </div>
        <div class="section-actions">
            <a class="btn btn-light-soft btn-sm d-none d-sm-inline-flex" href="<?= e(dashboard_url('companies')) ?>">
                Manage companies
            </a>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                <i data-lucide="plus"></i> Add Company
            </button>
        </div>
    </div>

    <?php if (!$companies): ?>
        <div class="panel">
            <div class="empty-state">
                <span class="empty-icon"><i data-lucide="building-2"></i></span>
                <h3>No companies yet</h3>
                <p>Create a company workspace, then add your ChatGPT, Gemini or custom AI chat links under it.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                    <i data-lucide="plus"></i> Add your first company
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="company-grid">
            <?php
            $cardContext = 'dashboard';
            foreach ($companies as $company) {
                $chats = $chatsByCompany[(int) $company['id']] ?? [];
                require __DIR__ . '/_company_card.php';
            }
            ?>
        </div>
    <?php endif; ?>
</section>
