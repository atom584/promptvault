<?php
/**
 * Handles All AI Chats, Favorites and Recently Added.
 *
 * @var string $page  chats | favorites | recent
 * @var array $stats
 * @var array $projectOptions
 * @var int $activeProjectId
 * @var array|null $activeProject
 */

$mode = in_array($page, ['favorites', 'recent'], true) ? $page : 'chats';

$q = trim((string) ($_GET['q'] ?? ''));
$companyFilter = max(0, (int) ($_GET['company'] ?? 0));
$platformFilter = (string) ($_GET['platform'] ?? '');
if (!in_array($platformFilter, platform_keys(), true)) {
    $platformFilter = '';
}

$projectFilter = (int) ($activeProjectId ?? 0);
$activeProjectRow = $activeProject ?? null;
if ($projectFilter > 0 && $activeProjectRow) {
    $projectCompanyId = (int) $activeProjectRow['company_id'];
    if ($companyFilter > 0 && $companyFilter !== $projectCompanyId) {
        $projectFilter = 0;
        $activeProjectRow = null;
    } else {
        $companyFilter = $projectCompanyId;
    }
} else {
    $projectFilter = 0;
    $activeProjectRow = null;
}
$selectedProjectName = $activeProjectRow ? (string) $activeProjectRow['name'] : '';

$sortOptions = [
    'custom' => 'Custom order',
    'newest' => 'Newest first',
    'oldest' => 'Oldest first',
    'name' => 'Name A–Z',
    'company' => 'Company A–Z',
];
$sort = (string) ($_GET['sort'] ?? 'custom');
if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'custom';
}
if ($mode === 'recent') {
    $sort = 'newest';
}

$filters = ['q' => $q, 'platform' => $platformFilter, 'sort' => $sort];
if ($companyFilter > 0) {
    $filters['company'] = $companyFilter;
}
if ($projectFilter > 0) {
    $filters['project'] = $projectFilter;
}
if ($mode === 'favorites') {
    $filters['favorite'] = true;
}

$perPage = 8;
$requestedPage = max(1, (int) ($_GET['p'] ?? 1));
$totalChats = count_chats($filters, $ownerId, $workspaceScope);

if ($mode === 'recent') {
    $filters['limit'] = 15;
    $filters['offset'] = 0;
    $chats = get_chats($filters, $ownerId, $workspaceScope);
    $totalPages = 1;
    $currentPage = 1;
    $showingFrom = $totalChats > 0 ? 1 : 0;
    $showingTo = count($chats);
} else {
    $totalPages = max(1, (int) ceil($totalChats / $perPage));
    $currentPage = min($requestedPage, $totalPages);
    $filters['limit'] = $perPage;
    $filters['offset'] = ($currentPage - 1) * $perPage;
    $chats = get_chats($filters, $ownerId, $workspaceScope);
    $showingFrom = $totalChats > 0 ? $filters['offset'] + 1 : 0;
    $showingTo = $filters['offset'] + count($chats);
}

$activeFilters = $q !== '' || $companyFilter > 0 || $projectFilter > 0 || $platformFilter !== '' || ($mode !== 'recent' && $sort !== 'custom');
$selectedCompanyName = '';
$selectedCompanyRow = null;
foreach ($companyOptions as $co) {
    if ((int) $co['id'] === $companyFilter) {
        $selectedCompanyName = (string) $co['name'];
        $selectedCompanyRow = $co;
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
if ($projectFilter > 0) {
    $baseParams['project'] = $projectFilter;
}
if ($platformFilter !== '') {
    $baseParams['platform'] = $platformFilter;
}
if ($mode !== 'recent' && $sort !== 'custom') {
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
    <?php if (!empty($canManageChats)): ?>
    <button type="button" class="btn btn-primary btn-lg-ish" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create" data-company-id="<?= $companyFilter > 0 ? $companyFilter : '' ?>" data-project-id="<?= $projectFilter > 0 ? $projectFilter : '' ?>">
        <i data-lucide="plus"></i> Add AI Chat
    </button>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_chat_filters.php'; ?>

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
                <?php if ($projectFilter > 0 && $selectedProjectName !== ''): ?>
                    in <strong><?= e($selectedProjectName) ?></strong><?php if ($companyFilter > 0 && $selectedCompanyName !== ''): ?> · <?= e($selectedCompanyName) ?><?php endif; ?>
                <?php elseif ($companyFilter > 0 && $selectedCompanyName !== ''): ?>
                    in <strong><?= e($selectedCompanyName) ?></strong>
                <?php endif; ?>
            <?php endif; ?>
        </p>
    </div>

    <?php if (($companyFilter > 0 && $selectedCompanyName !== '') || ($projectFilter > 0 && $selectedProjectName !== '')): ?>
        <div class="filter-chips">
            <?php if ($companyFilter > 0 && $selectedCompanyName !== ''): ?>
                <a class="company-filter-chip" href="<?= e(dashboard_url($page, array_diff_key($baseParams, ['company' => true, 'project' => true]))) ?>">
                    <?= render_company_avatar($selectedCompanyRow ?? ['icon' => 'building-2', 'color' => 'blue', 'logo_path' => null], 'xs') ?>
                    <span><?= e($selectedCompanyName) ?></span>
                    <i data-lucide="x"></i>
                </a>
            <?php endif; ?>
            <?php if ($projectFilter > 0 && $selectedProjectName !== ''): ?>
                <a class="company-filter-chip project-filter-chip" href="<?= e(dashboard_url($page, array_diff_key($baseParams, ['project' => true]))) ?>">
                    <i data-lucide="folder"></i>
                    <span><?= e($selectedProjectName) ?></span>
                    <i data-lucide="x"></i>
                </a>
            <?php endif; ?>
        </div>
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
                    <?php if (!empty($canManageChats)): ?>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                            <i data-lucide="plus"></i> Add AI Chat
                        </button>
                    <?php endif; ?>
                    <?php if ($mode === 'favorites'): ?>
                        <a class="btn btn-light-soft" href="<?= e(dashboard_url('chats')) ?>">Browse all chats</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <?php $chatDragEnabled = $mode !== 'recent' && $sort === 'custom' && !empty($canManageChats); ?>
    <div class="chat-list">
        <?php foreach ($chats as $chat): ?>
            <?php require __DIR__ . '/_chat_row.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php if ($mode !== 'recent' && $totalPages > 1): ?>
        <?php require __DIR__ . '/_chat_pagination.php'; ?>
    <?php endif; ?>
<?php endif; ?>
