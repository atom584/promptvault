<?php
/**
 * Pagination bar shared by the chat list pages and the client dashboard.
 *
 * @var int      $currentPage
 * @var int      $totalPages
 * @var callable $pageUrl
 */
?>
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
