<?php
/**
 * Search / company / platform / sort bar shared by the chat list pages and the client dashboard.
 *
 * @var string $page
 * @var string $q
 * @var int    $companyFilter
 * @var int    $projectFilter
 * @var string $platformFilter
 * @var string $sort
 * @var array  $sortOptions
 * @var array  $companyOptions
 * @var array  $projectOptions
 * @var bool   $activeFilters
 * @var string $mode
 */
?>
<div class="panel filter-panel<?= !empty($compactFilters) ? ' is-compact' : '' ?>">
    <form method="get" action="index.php" class="filter-bar" id="chatFilters">
        <input type="hidden" name="page" value="<?= e($page) ?>">

        <div class="search-field filter-search">
            <i data-lucide="search"></i>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= !empty($compactFilters) ? 'Search chats…' : 'Search chats, companies, descriptions…' ?>" aria-label="Search chats">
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

        <?php $filterProjects = array_values(array_filter($projectOptions ?? [], static fn(array $pr): bool => $companyFilter === 0 || (int) $pr['company_id'] === $companyFilter)); ?>
        <div class="filter-select">
            <i data-lucide="folder"></i>
            <select name="project" data-auto-submit data-current-value="<?= ($projectFilter ?? 0) > 0 ? (int) $projectFilter : '' ?>" aria-label="Filter by project">
                <option value="">All projects</option>
                <?php foreach ($filterProjects as $pr): ?>
                    <option value="<?= (int) $pr['id'] ?>"<?= (int) $pr['id'] === ($projectFilter ?? 0) ? ' selected' : '' ?>><?= e($companyFilter === 0 ? ((string) $pr['company_name'] . ' · ' . (string) $pr['name']) : (string) $pr['name']) ?></option>
                <?php endforeach; ?>
                <?php if (!empty($canManageCompanies)): ?>
                <option value="__add_project">+ Add project…</option>
                <?php if (!empty($projectOptions)): ?>
                    <option value="__delete_project">− Delete project…</option>
                <?php endif; ?>
                <?php endif; ?>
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
