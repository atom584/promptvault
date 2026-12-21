<?php
/**
 * Team access page (workspace owner only).
 *
 * @var array $teamMembers
 * @var array $companyOptions
 */

$permissionMeta = team_permissions();
$companyById = [];
foreach (($companyOptions ?? []) as $co) {
    $companyById[(int) $co['id']] = $co;
}
$memberCount = count($teamMembers);
?>

<div class="dash-bar">
    <div class="dash-bar-text">
        <h2>Team access</h2>
        <p>
            <strong><?= $memberCount ?> <?= $memberCount === 1 ? 'team member' : 'team members' ?></strong>
            · Invite people to use your companies and chats, and tick what each person can do.
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#memberModal" data-mode="create">
        <i data-lucide="user-plus"></i> Add member
    </button>
</div>

<section class="panel client-panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Team members</h2>
            <p class="panel-sub">Each member signs in on the client login page with the username and password you set here.</p>
        </div>
        <span class="panel-tag"><i data-lucide="users"></i> Shared access</span>
    </div>

    <?php if (!$teamMembers): ?>
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="users"></i></span>
            <h3>No team members yet</h3>
            <p>Add someone to your team, tick the companies they can open, then tick the projects and chats they can use.</p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#memberModal" data-mode="create">
                <i data-lucide="user-plus"></i> Add your first member
            </button>
        </div>
    <?php else: ?>
        <div class="client-list">
            <?php foreach ($teamMembers as $memberRow):
                $m = present_member($memberRow);
                $memberCompanies = get_member_company_ids($m['id']);
            ?>
                <div class="client-row team-row" data-member-id="<?= (int) $m['id'] ?>">
                    <span class="client-avatar"><?= e($m['initials']) ?></span>
                    <div class="client-main">
                        <div class="client-name-line">
                            <strong class="client-name"><?= e($m['display_name']) ?></strong>
                            <?php if ($m['permissions']): ?>
                                <?php foreach ($m['permissions'] as $permKey): ?>
                                    <span class="perm-chip perm-chip-manage">
                                        <i data-lucide="check"></i> <?= e($permissionMeta[$permKey]['label'] ?? $permKey) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="perm-chip perm-chip-view"><i data-lucide="eye"></i> View only</span>
                            <?php endif; ?>
                        </div>
                        <div class="client-sub">
                            <span>@<?= e($m['username']) ?></span>
                            <?php if ($m['email'] !== ''): ?>
                                <span class="meta-dot"></span>
                                <span><?= e($m['email']) ?></span>
                            <?php endif; ?>
                            <span class="meta-dot"></span>
                            <span>Joined <?= e($m['created_at']) ?></span>
                        </div>
                        <div class="member-companies">
                            <?php foreach ($memberCompanies as $cid): ?>
                                <?php if (isset($companyById[$cid])): $co = $companyById[$cid]; ?>
                                    <span class="team-company-chip">
                                        <?= render_company_avatar($co, 'xs') ?>
                                        <span><?= e((string) $co['name']) ?></span>
                                    </span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="client-actions">
                        <button type="button" class="icon-btn icon-btn-sm" data-bs-toggle="modal" data-bs-target="#memberModal" data-mode="edit" data-id="<?= (int) $m['id'] ?>" aria-label="Edit <?= e($m['display_name']) ?>" title="Edit member">
                            <i data-lucide="pencil"></i>
                        </button>
                        <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-action="delete-member" data-id="<?= (int) $m['id'] ?>" data-name="<?= e($m['display_name']) ?>" aria-label="Remove <?= e($m['display_name']) ?>" title="Remove member">
                            <i data-lucide="trash-2"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel team-note-panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">How team access works</h2>
            <p class="panel-sub">A quick reminder of what your team members can see and do.</p>
        </div>
    </div>
    <ul class="team-note-list">
        <li><i data-lucide="log-in"></i> Team members sign in on the <strong>client login page</strong> with the username and password you give them.</li>
        <li><i data-lucide="building-2"></i> Ticking a company opens its project and chat list — the member only sees the projects and chats you tick inside it.</li>
        <li><i data-lucide="check-check"></i> Untick every permission for <strong>view-only</strong> access. Tick permissions to let them add, edit or delete.</li>
        <li><i data-lucide="shield"></i> Your subscription controls team access: if it is suspended or expired, members cannot sign in either.</li>
    </ul>
</section>
