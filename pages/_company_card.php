<?php
/**
 * Company card partial.
 *
 * @var array $company
 * @var array $chats
 * @var string $cardContext
 */
$cid = (int) $company['id'];
$chatCount = (int) $company['chat_count'];
$favCount = (int) $company['favorite_count'];
$description = trim((string) ($company['description'] ?? ''));
$chats = $chats ?? [];
?>
<article class="company-card" data-company-card="<?= $cid ?>">
    <div class="company-card-top">
        <?= render_company_avatar($company, 'lg') ?>
        <div class="company-card-info">
            <h3 class="company-card-name"><?= e($company['name']) ?></h3>
            <p class="company-card-desc<?= $description === '' ? ' is-empty' : '' ?>">
                <?= $description !== '' ? e($description) : 'No description added yet.' ?>
            </p>
        </div>
        <div class="company-card-tools">
            <?php if (!empty($canManageCompanies)): ?>
            <button type="button" class="icon-btn icon-btn-sm" data-bs-toggle="modal" data-bs-target="#companyModal" data-mode="edit" data-id="<?= $cid ?>" aria-label="Edit <?= e($company['name']) ?>" title="Edit company">
                <i data-lucide="pencil"></i>
            </button>
            <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-action="delete-company" data-id="<?= $cid ?>" data-name="<?= e($company['name']) ?>" data-chats="<?= $chatCount ?>" aria-label="Delete <?= e($company['name']) ?>" title="Delete company">
                <i data-lucide="trash-2"></i>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="company-card-pills">
        <span class="pill pill-blue">
            <i data-lucide="message-square-text"></i>
            <strong><?= $chatCount ?></strong> <?= $chatCount === 1 ? 'chat' : 'chats' ?>
        </span>
        <span class="pill pill-gold">
            <i data-lucide="star"></i>
            <strong><?= $favCount ?></strong> <?= $favCount === 1 ? 'favorite' : 'favorites' ?>
        </span>
        <span class="pill pill-plain">
            <i data-lucide="calendar"></i>
            Since <?= e(format_date($company['created_at'], 'M Y')) ?>
        </span>
    </div>

    <?php if ($chats): ?>
        <button type="button" class="company-toggle" data-company-expand aria-expanded="false" aria-controls="company-chats-<?= $cid ?>">
            <span class="company-toggle-label">Show chat links</span>
            <span class="company-toggle-count"><?= count($chats) ?></span>
            <i data-lucide="chevron-down" class="company-toggle-chevron"></i>
        </button>
        <div class="company-chats-wrap" id="company-chats-<?= $cid ?>">
            <div class="company-chats-inner">
                <div class="company-chats-list">
                    <?php foreach ($chats as $chat):
                        $pm = platform_meta((string) $chat['platform'], $chat['custom_platform'] ?? null);
                    ?>
                        <div class="company-chat">
                            <?= render_platform_tile((string) $chat['platform'], $chat['custom_platform'] ?? null, 'sm') ?>
                            <div class="company-chat-main">
                                <a class="company-chat-name" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="Open in a new tab" data-prompt="<?= e(chat_prompt($chat)) ?>" data-chat-name="<?= e($chat['name']) ?>">
                                    <?= e($chat['name']) ?>
                                </a>
                                <span class="company-chat-meta">
                                    <?= e($pm['label']) ?>
                                    <span class="meta-dot"></span>
                                    Added <?= e(format_date($chat['created_at'], 'M j, Y')) ?>
                                </span>
                            </div>
                            <?php if ((int) $chat['is_favorite'] === 1): ?>
                                <span class="company-chat-star" title="Favorite"><i data-lucide="star"></i></span>
                            <?php endif; ?>
                            <button type="button" class="icon-btn icon-btn-sm" data-copy-url data-url="<?= e($chat['url']) ?>" aria-label="Copy link for <?= e($chat['name']) ?>" title="Copy link">
                                <i data-lucide="copy"></i>
                            </button>
                            <a class="icon-btn icon-btn-sm icon-btn-open" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Open <?= e($chat['name']) ?> in a new tab" title="Open chat" data-prompt="<?= e(chat_prompt($chat)) ?>" data-chat-name="<?= e($chat['name']) ?>">
                                <i data-lucide="arrow-up-right"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="company-no-chats">
            <span class="company-no-chats-icon"><i data-lucide="message-square-plus"></i></span>
            <span><?= !empty($canManageChats) ? 'No chat links yet. Add the first one for this company.' : 'No chat links in this company yet.' ?></span>
        </div>
    <?php endif; ?>

    <div class="company-card-foot">
        <?php if (!empty($canManageChats)): ?>
        <button type="button" class="btn btn-soft-primary btn-sm" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="create" data-company-id="<?= $cid ?>">
            <i data-lucide="plus"></i> Add chat
        </button>
        <?php endif; ?>
        <a class="text-link" href="<?= e(dashboard_url('chats', ['company' => $cid])) ?>">
            View all chats <i data-lucide="arrow-right"></i>
        </a>
    </div>
</article>
