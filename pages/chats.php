<?php
/**
 * Handles All AI Chats, Favorites and Recently Added.
 *
 * @var string $page  chats | favorites | recent
 * @var array $stats
 */

$mode = in_array($page, ['favorites', 'recent'], true) ? $page : 'chats';

$q = trim((string) ($_GET['q'] ?? ''));
$companyFilter = max(0, (int) ($_GET['company'] ?? 0));
$platformFilter = (string) ($_GET['platform'] ?? '');
if (!in_array($platformFilter, platform_keys(), true)) {
    $platformFilter = '';
}

$sortOptions = [
    'newest' => 'Newest first',
    'oldest' => 'Oldest first',
    'name' => 'Name A–Z',
    'company' => 'Company A–Z',
];
$sort = (string) ($_GET['sort'] ?? 'newest');
if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'newest';
}
if ($mode === 'recent') {
    $sort = 'newest';
}

$filters = ['q' => $q, 'platform' => $platformFilter, 'sort' => $sort];
if ($companyFilter > 0) {
    $filters['company'] = $companyFilter;
}
if ($mode === 'favorites') {
    $filters['favorite'] = true;
}

$perPage = 8;
$requestedPage = max(1, (int) ($_GET['p'] ?? 1));
$totalChats = count_chats($filters);

if ($mode === 'recent') {
    $filters['limit'] = 15;
    $filters['offset'] = 0;
    $chats = get_chats($filters);
    $totalPages = 1;
    $currentPage = 1;
    $showingFrom = $totalChats > 0 ? 1 : 0;
    $showingTo = count($chats);
} else {
    $totalPages = max(1, (int) ceil($totalChats / $perPage));
    $currentPage = min($requestedPage, $totalPages);
    $filters['limit'] = $perPage;
    $filters['offset'] = ($currentPage - 1) * $perPage;
    $chats = get_chats($filters);
    $showingFrom = $totalChats > 0 ? $filters['offset'] + 1 : 0;
    $showingTo = $filters['offset'] + count($chats);
}

$activeFilters = $q !== '' || $companyFilter > 0 || $platformFilter !== '' || ($mode !== 'recent' && $sort !== 'newest');
$selectedCompanyName = '';
foreach ($companyOptions as $co) {
    if ((int) $co['id'] === $companyFilter) {
        $selectedCompanyName = (string) $co['name'];
        break;
    }
}

$baseParams = [];
if ($q !== '') {
    $baseParams['q'] = $q;
}
if ($companyFilter > 0) {
    $baseParams['company'] = $companyFilter;
}
if ($platformFilter !== '') {
    $baseParams['platform'] = $platformFilter;
}
if ($mode !== 'recent' && $sort !== 'newest') {
    $baseParams['sort'] = $sort;
}

$pageUrl = static function (int $target) use ($page, $baseParams): string {
    $params = $baseParams;
    if ($target > 1) {
        $params['p'] = $target;
    }
    return dashboard_url($page, $params);
};

$introCopy = match ($mode) {
    'favorites' => [
        'eyebrow' => 'Pinned conversations',
        'title' => 'Your favorites, always within reach.',
        'text' => 'Star the AI conversations you return to most and they will stay pinned here.',
        'empty_icon' => 'star',
        'empty_title' => 'No favorites yet',
        'empty_text' => 'Open any chat and tap the star icon to pin it here for one-click access.',
    ],
    'recent' => [
        'eyebrow' => 'Fresh links',
        'title' => 'Pick up your newest conversations.',
        'text' => 'The 15 most recently added AI chat links across all of your companies.',
        'empty_icon' => 'clock',
        'empty_title' => 'Nothing added yet',
        'empty_text' => 'New chat links will appear here as soon as you add them.',
    ],
    default => [
        'eyebrow' => 'Conversation library',
        'title' => 'Every AI chat, one tidy library.',
        'text' => 'Search, filter and open any saved ChatGPT, Gemini or custom AI link in a new tab.',
        'empty_icon' => 'message-square-text',
        'empty_title' => 'No chat links yet',
        'empty_text' => 'Save your first AI conversation link and it will appear here.',
    ],
};
?>

<div class="page-intro">
    <div>
        <span class="eyebrow"><?= e($introCopy['eyebrow']) ?></span>
        <h2><?= e($introCopy['title']) ?></h2>
        <p><?= e($introCopy['text']) ?></p>
    </div>
    <button type="button" class="btn btn-primary btn-lg-ish" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create" data-company-id="<?= $companyFilter > 0 ? $companyFilter : '' ?>">
        <i data-lucide="plus"></i> Add AI Chat
    </button>
</div>

<div class="panel filter-panel">
    <form method="get" action="index.php" class="filter-bar" id="chatFilters">
        <input type="hidden" name="page" value="<?= e($page) ?>">

        <div class="search-field filter-search">
            <i data-lucide="search"></i>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search chats, companies, descriptions…" aria-label="Search chats">
            <button type="submit" class="btn btn-primary filter-search-btn">Search</button>
        </div>

        <div class="filter-select">
            <i data-lucide="building-2"></i>
            <select name="company" data-auto-submit aria-label="Filter by company">
                <option value="">All companies</option>
                <?php foreach ($companyOptions as $co): ?>
                    <option value="<?= (int) $co['id'] ?>"<?= (int) $co['id'] === $companyFilter ? ' selected' : '' ?>><?= e($co['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-select">
            <i data-lucide="layers"></i>
            <select name="platform" data-auto-submit aria-label="Filter by AI platform">
                <option value="">All platforms</option>
                <option value="chatgpt"<?= $platformFilter === 'chatgpt' ? ' selected' : '' ?>>ChatGPT</option>
                <option value="gemini"<?= $platformFilter === 'gemini' ? ' selected' : '' ?>>Gemini</option>
                <option value="custom"<?= $platformFilter === 'custom' ? ' selected' : '' ?>>Custom</option>
            </select>
        </div>

        <?php if ($mode !== 'recent'): ?>
            <div class="filter-select">
                <i data-lucide="arrow-down-up"></i>
                <select name="sort" data-auto-submit aria-label="Sort chats">
                    <?php foreach ($sortOptions as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <?php if ($activeFilters): ?>
            <a class="btn btn-light-soft filter-clear" href="<?= e(dashboard_url($page)) ?>">
                <i data-lucide="rotate-ccw"></i> Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="list-head">
    <div>
        <h2 class="section-title">
            <?php if ($activeFilters): ?>
                Filtered chats
            <?php elseif ($mode === 'favorites'): ?>
                Favorite chats
            <?php elseif ($mode === 'recent'): ?>
                Latest additions
            <?php else: ?>
                All saved chats
            <?php endif; ?>
        </h2>
        <p class="section-sub">
            <?php if ($totalChats === 0): ?>
                No chat links to show.
            <?php elseif ($mode === 'recent'): ?>
                Showing the <strong><?= $showingTo ?></strong> most recent <?= $showingTo === 1 ? 'chat' : 'chats' ?><?= $activeFilters ? ' matching your filters' : '' ?>.
            <?php else: ?>
                Showing <strong><?= $showingFrom ?>–<?= $showingTo ?></strong> of <strong><?= $totalChats ?></strong> <?= $totalChats === 1 ? 'chat' : 'chats' ?>
                <?php if ($companyFilter > 0 && $selectedCompanyName !== ''): ?>
                    in <strong><?= e($selectedCompanyName) ?></strong>
                <?php endif; ?>
            <?php endif; ?>
        </p>
    </div>

    <?php if ($companyFilter > 0 && $selectedCompanyName !== ''): ?>
        <a class="company-filter-chip" href="<?= e(dashboard_url($page, array_diff_key($baseParams, ['company' => true]))) ?>">
            <?= render_company_avatar(['icon' => 'building-2', 'color' => 'blue', 'logo_path' => null], 'xs') ?>
            <span><?= e($selectedCompanyName) ?></span>
            <i data-lucide="x"></i>
        </a>
    <?php endif; ?>
</div>

<?php if (!$chats): ?>
    <div class="panel">
        <div class="empty-state">
            <?php if ($activeFilters): ?>
                <span class="empty-icon"><i data-lucide="search-x"></i></span>
                <h3>No chats match your filters</h3>
                <p>Try a different keyword, company or platform — or reset the filters to see every chat again.</p>
                <a class="btn btn-primary" href="<?= e(dashboard_url($page)) ?>"><i data-lucide="rotate-ccw"></i> Clear all filters</a>
            <?php else: ?>
                <span class="empty-icon"><i data-lucide="<?= e($introCopy['empty_icon']) ?>"></i></span>
                <h3><?= e($introCopy['empty_title']) ?></h3>
                <p><?= e($introCopy['empty_text']) ?></p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                        <i data-lucide="plus"></i> Add AI Chat
                    </button>
                    <?php if ($mode === 'favorites'): ?>
                        <a class="btn btn-light-soft" href="<?= e(dashboard_url('chats')) ?>">Browse all chats</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="chat-list">
        <?php foreach ($chats as $chat):
            $pm = platform_meta((string) $chat['platform'], $chat['custom_platform'] ?? null);
            $companyMini = [
                'icon' => $chat['company_icon'],
                'color' => $chat['company_color'],
                'logo_path' => $chat['company_logo_path'],
            ];
            $isFav = (int) $chat['is_favorite'] === 1;
            $desc = trim((string) ($chat['description'] ?? ''));
        ?>
            <article class="chat-row" data-chat-id="<?= (int) $chat['id'] ?>">
                <div class="chat-platform">
                    <?= render_platform_tile((string) $chat['platform'], $chat['custom_platform'] ?? null) ?>
                </div>

                <div class="chat-main">
                    <div class="chat-name-row">
                        <a class="chat-name" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="Open in a new tab">
                            <span><?= e($chat['name']) ?></span>
                            <i data-lucide="arrow-up-right"></i>
                        </a>
                        <?php if ($isFav): ?>
                            <span class="fav-tag"><i data-lucide="star"></i> Favorite</span>
                        <?php endif; ?>
                    </div>

                    <p class="chat-desc<?= $desc === '' ? ' is-empty' : '' ?>">
                        <?= $desc !== '' ? e($desc) : 'No description added.' ?>
                    </p>

                    <div class="chat-meta">
                        <a class="company-chip" href="<?= e(dashboard_url('chats', ['company' => (int) $chat['company_id']])) ?>" title="View chats for <?= e($chat['company_name']) ?>">
                            <?= render_company_avatar($companyMini, 'xs') ?>
                            <span><?= e($chat['company_name']) ?></span>
                        </a>
                        <span class="meta-dot"></span>
                        <span class="meta-item">
                            <i data-lucide="<?= e($pm['icon']) ?>"></i> <?= e($pm['label']) ?>
                        </span>
                        <span class="meta-dot"></span>
                        <span class="meta-item" title="<?= e(format_date($chat['created_at'], 'M j, Y · g:i A')) ?>">
                            <i data-lucide="calendar"></i> Added <?= e(format_date($chat['created_at'], 'M j, Y')) ?>
                        </span>
                    </div>
                </div>

                <div class="chat-actions">
                    <button type="button" class="icon-btn fav-btn<?= $isFav ? ' is-active' : '' ?>" data-action="toggle-favorite" data-id="<?= (int) $chat['id'] ?>" aria-label="<?= $isFav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>" title="<?= $isFav ? 'Remove from favorites' : 'Add to favorites' ?>">
                        <i data-lucide="star"></i>
                    </button>
                    <button type="button" class="icon-btn" data-copy-url data-url="<?= e($chat['url']) ?>" aria-label="Copy URL for <?= e($chat['name']) ?>" title="Copy URL">
                        <i data-lucide="copy"></i>
                    </button>
                    <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="edit" data-id="<?= (int) $chat['id'] ?>" aria-label="Edit <?= e($chat['name']) ?>" title="Edit chat">
                        <i data-lucide="pencil"></i>
                    </button>
                    <button type="button" class="icon-btn icon-btn-danger" data-action="delete-chat" data-id="<?= (int) $chat['id'] ?>" data-name="<?= e($chat['name']) ?>" aria-label="Delete <?= e($chat['name']) ?>" title="Delete chat">
                        <i data-lucide="trash-2"></i>
                    </button>
                    <a class="btn btn-open-chat" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="Open in a new tab">
                        <span>Open</span>
                        <i data-lucide="arrow-up-right"></i>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($mode !== 'recent' && $totalPages > 1): ?>
        <nav class="pagination-bar" aria-label="Chat pages">
            <?php if ($currentPage > 1): ?>
                <a class="page-btn page-btn-nav" href="<?= e($pageUrl($currentPage - 1)) ?>" aria-label="Previous page"><i data-lucide="chevron-left"></i> Previous</a>
            <?php else: ?>
                <span class="page-btn page-btn-nav is-disabled" aria-disabled="true"><i data-lucide="chevron-left"></i> Previous</span>
            <?php endif; ?>

            <div class="page-numbers">
                <?php
                $start = max(1, min($currentPage - 2, $totalPages - 4));
                $end = min($totalPages, $start + 4);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i === $currentPage): ?>
                        <span class="page-btn is-current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a class="page-btn" href="<?= e($pageUrl($i)) ?>" aria-label="Page <?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <?php if ($currentPage < $totalPages): ?>
                <a class="page-btn page-btn-nav" href="<?= e($pageUrl($currentPage + 1)) ?>">Next <i data-lucide="chevron-right"></i></a>
            <?php else: ?>
                <span class="page-btn page-btn-nav is-disabled" aria-disabled="true">Next <i data-lucide="chevron-right"></i></span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
