<?php
/**
 * List-style dashboard shown to the non-admin (client) account.
 *
 * @var array  $user
 * @var array  $stats
 * @var array  $companyOptions
 * @var array  $projectOptions
 * @var int    $activeProjectId
 * @var array|null $activeProject
 * @var string $page
 */

$mode = 'chats';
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

$filters = ['q' => $q, 'platform' => $platformFilter, 'sort' => $sort];
if ($companyFilter > 0) {
    $filters['company'] = $companyFilter;
}
if ($projectFilter > 0) {
    $filters['project'] = $projectFilter;
}

$perPage = 10;
$requestedPage = max(1, (int) ($_GET['p'] ?? 1));
$totalChats = count_chats($filters, $ownerId, $workspaceScope);
$totalPages = max(1, (int) ceil($totalChats / $perPage));
$currentPage = min($requestedPage, $totalPages);
$filters['limit'] = $perPage;
$filters['offset'] = ($currentPage - 1) * $perPage;
$chats = get_chats($filters, $ownerId, $workspaceScope);
$showingFrom = $totalChats > 0 ? $filters['offset'] + 1 : 0;
$showingTo = $filters['offset'] + count($chats);

$activeFilters = $q !== '' || $companyFilter > 0 || $projectFilter > 0 || $platformFilter !== '' || $sort !== 'custom';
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
if ($sort !== 'custom') {
    $baseParams['sort'] = $sort;
}

$pageUrl = static function (int $target) use ($page, $baseParams): string {
    $params = $baseParams;
    if ($target > 1) {
        $params['p'] = $target;
    }
    return dashboard_url($page, $params);
};

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) $user['display_name']))[0] ?: (string) $user['display_name'];
$clientInfo = present_client($workspaceOwner);
?>

<div class="dash-bar">
    <div class="dash-bar-text">
        <h2><?= e($greeting) ?>, <?= e($firstName) ?>.</h2>
        <p>
            <strong><?= (int) $stats['chats'] ?> AI <?= $stats['chats'] === 1 ? 'conversation' : 'conversations' ?></strong>
            across <strong><?= (int) $stats['companies'] ?> <?= $stats['companies'] === 1 ? 'company' : 'companies' ?></strong>
            <span class="dash-plan-chip plan-<?= e($clientInfo['plan']) ?>"><?= e($clientInfo['plan_label']) ?></span>
            <span class="status-pill status-<?= e($clientInfo['status']) ?>"><?= e($clientInfo['status_label']) ?></span>
            <?php if ($clientInfo['ends_label'] !== ''): ?>
                <span class="dash-plan-renew">Renews <?= e($clientInfo['ends_label']) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <?php if (!empty($canManageChats)): ?>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create" data-company-id="<?= $companyFilter > 0 ? $companyFilter : '' ?>" data-project-id="<?= $projectFilter > 0 ? $projectFilter : '' ?>">
        <i data-lucide="plus"></i> Add AI Chat
    </button>
    <?php endif; ?>
</div>

<?php $compactFilters = true; ?>
<?php require __DIR__ . '/_chat_filters.php'; ?>

<div class="list-head is-compact">
    <div>
        <h2 class="section-title"><?= $activeFilters ? 'Filtered chats' : 'All saved chats' ?></h2>
        <p class="section-sub">
            <?php if ($totalChats === 0): ?>
                No chat links to show.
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
                <span class="empty-icon"><i data-lucide="message-square-text"></i></span>
                <h3>No chat links yet</h3>
                <?php if (!empty($canManageChats)): ?>
                    <p>Save your first AI conversation link and it will appear here.</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create">
                        <i data-lucide="plus"></i> Add AI Chat
                    </button>
                <?php else: ?>
                    <p>No chat links are shared with you yet. Your workspace owner will add them here.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <?php $chatDragEnabled = $sort === 'custom' && !empty($canManageChats); ?>
    <div class="chat-list">
        <?php foreach ($chats as $chat): ?>
            <?php require __DIR__ . '/_chat_row.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <?php require __DIR__ . '/_chat_pagination.php'; ?>
    <?php endif; ?>
<?php endif; ?>
