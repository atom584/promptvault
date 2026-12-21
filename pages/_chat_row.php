<?php
/**
 * Single chat row for the list pages and the client dashboard.
 *
 * @var array $chat
 */
$pm = platform_meta((string) $chat['platform'], $chat['custom_platform'] ?? null);
$companyMini = [
    'icon' => $chat['company_icon'],
    'color' => $chat['company_color'],
    'logo_path' => $chat['company_logo_path'],
];
$isFav = (int) $chat['is_favorite'] === 1;
$desc = trim((string) ($chat['description'] ?? ''));
$projectName = trim((string) ($chat['project_name'] ?? ''));
$projectLinkPage = ($user['role'] ?? '') === 'admin' ? 'chats' : 'dashboard';
?>
<article class="chat-row" data-chat-id="<?= (int) $chat['id'] ?>">
    <div class="chat-platform">
        <?= render_platform_tile((string) $chat['platform'], $chat['custom_platform'] ?? null) ?>
    </div>

    <div class="chat-main">
        <div class="chat-name-row">
            <a class="chat-name" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="Open in a new tab" data-prompt="<?= e(chat_prompt($chat)) ?>" data-chat-name="<?= e($chat['name']) ?>">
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
            <?php if ($projectName !== ''): ?>
                <a class="project-chip" href="<?= e(dashboard_url($projectLinkPage, ['project' => (int) $chat['project_id']])) ?>" title="View chats in <?= e($projectName) ?>">
                    <i data-lucide="folder"></i>
                    <span><?= e($projectName) ?></span>
                </a>
            <?php endif; ?>
            <span class="meta-dot"></span>
            <span class="meta-item">
                <i data-lucide="<?= e($pm['icon']) ?>"></i> <?= e($pm['label']) ?>
            </span>
            <span class="meta-dot"></span>
            <span class="meta-item chat-meta-date" title="<?= e(format_date($chat['created_at'], 'M j, Y · g:i A')) ?>">
                <i data-lucide="calendar"></i> Added <?= e(format_date($chat['created_at'], 'M j, Y')) ?>
            </span>
        </div>
    </div>

    <div class="chat-actions">
        <?php if (!empty($canManageChats)): ?>
        <button type="button" class="icon-btn fav-btn<?= $isFav ? ' is-active' : '' ?>" data-action="toggle-favorite" data-id="<?= (int) $chat['id'] ?>" aria-label="<?= $isFav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>" title="<?= $isFav ? 'Remove from favorites' : 'Add to favorites' ?>">
            <i data-lucide="star"></i>
        </button>
        <?php endif; ?>
        <button type="button" class="icon-btn" data-copy-url data-url="<?= e($chat['url']) ?>" aria-label="Copy URL for <?= e($chat['name']) ?>" title="Copy URL">
            <i data-lucide="copy"></i>
        </button>
        <?php if (!empty($canManageChats)): ?>
        <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#chatModal" data-mode="edit" data-id="<?= (int) $chat['id'] ?>" aria-label="Edit <?= e($chat['name']) ?>" title="Edit chat">
            <i data-lucide="pencil"></i>
        </button>
        <button type="button" class="icon-btn icon-btn-danger" data-action="delete-chat" data-id="<?= (int) $chat['id'] ?>" data-name="<?= e($chat['name']) ?>" aria-label="Delete <?= e($chat['name']) ?>" title="Delete chat">
            <i data-lucide="trash-2"></i>
        </button>
        <?php endif; ?>
        <a class="btn btn-open-chat" href="<?= e($chat['url']) ?>" target="_blank" rel="noopener noreferrer" title="Open in a new tab" data-prompt="<?= e(chat_prompt($chat)) ?>" data-chat-name="<?= e($chat['name']) ?>">
            <span>Open</span>
            <i data-lucide="arrow-up-right"></i>
        </a>
        <?php if (!empty($chatDragEnabled)): ?>
            <button type="button" class="chat-drag-handle" data-chat-drag aria-label="Drag to reorder <?= e($chat['name']) ?>" title="Drag to reorder">
                <i data-lucide="grip-vertical"></i>
            </button>
        <?php endif; ?>
    </div>
</article>
