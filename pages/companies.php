<?php
/** @var array $stats */

$search = trim((string) ($_GET['q'] ?? ''));
$companies = get_companies_with_counts($ownerId, $search, $workspaceScope);
$chatsByCompany = get_chats_grouped_by_company($ownerId, $workspaceScope);
$totalCompanies = (int) $stats['companies'];
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">Company workspaces</span>
        <h2>Every company, neatly separated.</h2>
        <?php if (!empty($canManageCompanies)): ?>
            <p>Create a workspace for each business, choose an icon or upload a logo, then keep its AI chat links together.</p>
        <?php else: ?>
            <p>Browse the companies shared with you and their AI chat links.</p>
        <?php endif; ?>
    </div>
    <?php if (!empty($canManageCompanies)): ?>
    <button type="button" class="btn btn-primary btn-lg-ish" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
        <i data-lucide="plus"></i> Add Company
    </button>
    <?php endif; ?>
</div>

<div class="panel filter-panel">
    <form method="get" action="index.php" class="filter-bar filter-bar-simple">
        <input type="hidden" name="page" value="companies">
        <div class="search-field filter-search">
            <i data-lucide="search"></i>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search companies by name or description…" aria-label="Search companies">
            <button type="submit" class="btn btn-primary filter-search-btn">Search</button>
        </div>
        <?php if ($search !== ''): ?>
            <a class="btn btn-light-soft filter-clear" href="<?= e(dashboard_url('companies')) ?>">
                <i data-lucide="rotate-ccw"></i> Reset
            </a>
        <?php endif; ?>
        <div class="filter-summary">
            Showing <strong><?= count($companies) ?></strong> of <strong><?= $totalCompanies ?></strong> <?= $totalCompanies === 1 ? 'company' : 'companies' ?>
        </div>
    </form>
</div>

<?php if (!$companies): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="<?= $search !== '' ? 'search-x' : 'building-2' ?>"></i></span>
            <?php if ($search !== ''): ?>
                <h3>No companies match “<?= e($search) ?>”</h3>
                <p>Try a different name or keyword, or clear the search to see every company.</p>
                <a class="btn btn-primary" href="<?= e(dashboard_url('companies')) ?>"><i data-lucide="rotate-ccw"></i> Clear search</a>
            <?php else: ?>
                <h3>No companies yet</h3>
                <?php if (!empty($canManageCompanies)): ?>
                    <p>Add your first company to start organizing AI conversations by business.</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="create">
                        <i data-lucide="plus"></i> Add your first company
                    </button>
                <?php else: ?>
                    <p>No companies are shared with you yet. Ask your workspace owner for access.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="company-grid">
        <?php
        $cardContext = 'companies';
        foreach ($companies as $company) {
            $chats = $chatsByCompany[(int) $company['id']] ?? [];
            require __DIR__ . '/_company_card.php';
        }
        ?>
    </div>
<?php endif; ?>
