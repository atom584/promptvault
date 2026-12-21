<?php
/**
 * Projects overview: one compact row per project, in company order.
 *
 * @var array $stats
 * @var array $user
 */

$projects = get_projects_with_counts($ownerId, $workspaceScope);
$totalProjects = count($projects);
$chatListPage = 'dashboard';
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">Project folders</span>
        <h2>Projects keep every chat in its place.</h2>
        <p>Each project lives under a company and holds its own chats. Open a project to see just its conversation links.</p>
    </div>
    <?php if (!empty($canManageCompanies)): ?>
    <button type="button" class="btn btn-primary btn-lg-ish" data-bs-toggle="modal" data-bs-target="#projectModal" data-mode="create">
        <i data-lucide="plus"></i> Add Project
    </button>
    <?php endif; ?>
</div>

<div class="list-head">
    <div>
        <h2 class="section-title">All projects</h2>
        <p class="section-sub">
            <?php if ($totalProjects === 0): ?>
                No projects to show.
            <?php else: ?>
                Showing <strong><?= $totalProjects ?></strong> <?= $totalProjects === 1 ? 'project' : 'projects' ?> across <strong><?= (int) $stats['companies'] ?></strong> <?= (int) $stats['companies'] === 1 ? 'company' : 'companies' ?>.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (!$projects): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="folder-kanban"></i></span>
            <h3>No projects yet</h3>
            <?php if (!empty($canManageCompanies)): ?>
                <p>Add a project under a company, then assign chat links to it.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectModal" data-mode="create">
                    <i data-lucide="plus"></i> Add your first project
                </button>
            <?php else: ?>
                <p>No projects are shared with you yet. Your workspace owner will add them here.</p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="chat-list project-list">
        <?php foreach ($projects as $project):
            $pid = (int) $project['id'];
            $cid = (int) $project['company_id'];
            $count = (int) $project['chat_count'];
            $projectHref = dashboard_url($chatListPage, ['project' => $pid]);
            $companyMini = [
                'icon' => $project['company_icon'] ?? 'building-2',
                'color' => $project['company_color'] ?? 'blue',
                'logo_path' => $project['company_logo_path'] ?? null,
            ];
        ?>
            <article class="chat-row project-row" data-project-id="<?= $pid ?>">
                <div class="chat-platform">
                    <span class="platform-tile tone-project"><i data-lucide="folder-kanban"></i></span>
                </div>

                <div class="chat-main">
                    <div class="chat-name-row">
                        <a class="chat-name" href="<?= e($projectHref) ?>" title="Open <?= e($project['name']) ?> chats">
                            <span><?= e($project['name']) ?></span>
                            <i data-lucide="arrow-up-right"></i>
                        </a>
                    </div>
                    <div class="chat-meta">
                        <a class="company-chip" href="<?= e(dashboard_url($chatListPage, ['company' => $cid])) ?>" title="View chats for <?= e($project['company_name']) ?>">
                            <?= render_company_avatar($companyMini, 'xs') ?>
                            <span><?= e($project['company_name']) ?></span>
                        </a>
                        <span class="meta-dot"></span>
                        <span class="meta-item">
                            <i data-lucide="message-square-text"></i> <?= $count ?> <?= $count === 1 ? 'chat' : 'chats' ?>
                        </span>
                    </div>
                </div>

                <div class="chat-actions">
                    <?php if (!empty($canManageCompanies)): ?>
                        <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#projectModal" data-mode="edit" data-id="<?= $pid ?>" aria-label="Edit <?= e($project['name']) ?>" title="Edit project">
                            <i data-lucide="pencil"></i>
                        </button>
                        <button type="button" class="icon-btn icon-btn-danger" data-action="delete-project" data-id="<?= $pid ?>" data-name="<?= e($project['name']) ?>" data-chats="<?= $count ?>" aria-label="Delete <?= e($project['name']) ?>" title="Delete project">
                            <i data-lucide="trash-2"></i>
                        </button>
                    <?php endif; ?>
                    <a class="btn btn-open-chat" href="<?= e($projectHref) ?>" title="Open <?= e($project['name']) ?> chats">
                        <span>Open chats</span>
                        <i data-lucide="arrow-up-right"></i>
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
