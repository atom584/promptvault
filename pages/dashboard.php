<?php
/** @var array $user */
/** @var array $stats */

if (($user['role'] ?? '') !== 'admin') {
    require __DIR__ . '/client_dashboard.php';
    return;
}

$clientStats = get_client_stats();
$clients = get_clients();
$plans = subscription_plans();

$statusTones = [
    'active' => 'green',
    'trial' => 'blue',
    'suspended' => 'red',
    'expired' => 'amber',
];
?>

<div class="dash-bar">
    <div class="dash-bar-text">
        <h2>Clients &amp; subscriptions</h2>
        <p>
            <strong><?= (int) $clientStats['total'] ?> <?= $clientStats['total'] === 1 ? 'client' : 'clients' ?></strong>
            · <strong><?= (int) $clientStats['active'] + (int) $clientStats['trial'] ?> with access</strong>
            <?php if ($clientStats['blocked'] > 0): ?>
                · <strong><?= (int) $clientStats['blocked'] ?> blocked</strong>
            <?php endif; ?>
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clientModal" data-mode="create">
        <i data-lucide="user-plus"></i> Add client
    </button>
</div>

<section class="client-stats" aria-label="Client totals">
    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-blue"><i data-lucide="users-round"></i></span>
            <span class="stat-chip">All accounts</span>
        </div>
        <div class="stat-value"><?= (int) $clientStats['total'] ?></div>
        <div class="stat-label">Total Clients</div>
        <div class="stat-foot">Client workspaces on PromptVault</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-chatgpt"><i data-lucide="circle-check"></i></span>
            <span class="stat-chip">Paid</span>
        </div>
        <div class="stat-value"><?= (int) $clientStats['active'] ?></div>
        <div class="stat-label">Active Subscriptions</div>
        <div class="stat-foot">Full workspace access</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-gemini"><i data-lucide="hourglass"></i></span>
            <span class="stat-chip">Trial</span>
        </div>
        <div class="stat-value"><?= (int) $clientStats['trial'] ?></div>
        <div class="stat-label">On Trial</div>
        <div class="stat-foot">Evaluating before they subscribe</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon tone-red"><i data-lucide="user-x"></i></span>
            <span class="stat-chip">No access</span>
        </div>
        <div class="stat-value"><?= (int) $clientStats['blocked'] ?></div>
        <div class="stat-label">Suspended / Expired</div>
        <div class="stat-foot"><?= (int) $clientStats['suspended'] ?> suspended · <?= (int) $clientStats['expired'] ?> expired</div>
    </article>
</section>

<section class="panel client-panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Client accounts</h2>
            <p class="panel-sub">Create logins, change plans, set renewal dates and control access.</p>
        </div>
        <span class="panel-tag"><i data-lucide="credit-card"></i> Subscriptions</span>
    </div>

    <?php if (!$clients): ?>
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="users-round"></i></span>
            <h3>No clients yet</h3>
            <p>Add your first client account, choose a subscription plan and share the client login page.</p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clientModal" data-mode="create">
                <i data-lucide="user-plus"></i> Add client
            </button>
        </div>
    <?php else: ?>
        <div class="client-list">
            <?php foreach ($clients as $clientRow):
                $c = present_client($clientRow);
                $tone = $statusTones[$c['status']] ?? 'slate';
                $isBlocked = $c['blocked'];
            ?>
                <div class="client-row" data-client-id="<?= (int) $c['id'] ?>">
                    <span class="client-avatar"><?= e($c['initials']) ?></span>
                    <div class="client-main">
                        <div class="client-name-line">
                            <strong class="client-name"><?= e($c['display_name']) ?></strong>
                            <span class="plan-chip plan-<?= e($c['plan']) ?>"><?= e($c['plan_label']) ?></span>
                        </div>
                        <div class="client-sub">
                            <span>@<?= e($c['username']) ?></span>
                            <?php if ($c['email'] !== ''): ?>
                                <span class="meta-dot"></span>
                                <span><?= e($c['email']) ?></span>
                            <?php endif; ?>
                            <span class="meta-dot"></span>
                            <span><?= (int) $c['company_count'] ?> <?= $c['company_count'] === 1 ? 'company' : 'companies' ?> · <?= (int) $c['chat_count'] ?> <?= $c['chat_count'] === 1 ? 'chat' : 'chats' ?></span>
                            <span class="meta-dot"></span>
                            <span>Joined <?= e($c['created_at']) ?></span>
                        </div>
                    </div>
                    <div class="client-billing">
                        <span class="status-pill status-<?= e($c['status']) ?>">
                            <i data-lucide="<?= $c['status'] === 'active' ? 'circle-check' : ($c['status'] === 'trial' ? 'hourglass' : ($c['status'] === 'suspended' ? 'ban' : 'calendar-x')) ?>"></i>
                            <?= e($c['status_label']) ?>
                        </span>
                        <span class="client-renew">
                            <?= $c['ends_label'] !== '' ? 'Renews ' . e($c['ends_label']) : 'No renewal date' ?>
                        </span>
                    </div>
                    <div class="client-actions">
                        <button type="button" class="icon-btn icon-btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal" data-mode="edit" data-id="<?= (int) $c['id'] ?>" aria-label="Edit <?= e($c['display_name']) ?>" title="Edit client">
                            <i data-lucide="pencil"></i>
                        </button>
                        <button type="button" class="icon-btn icon-btn-sm <?= $isBlocked ? '' : 'icon-btn-danger' ?>" data-action="toggle-client-status" data-id="<?= (int) $c['id'] ?>" aria-label="<?= $isBlocked ? 'Activate' : 'Suspend' ?> <?= e($c['display_name']) ?>" title="<?= $isBlocked ? 'Activate client' : 'Suspend client' ?>">
                            <i data-lucide="<?= $isBlocked ? 'user-check' : 'user-x' ?>"></i>
                        </button>
                        <button type="button" class="icon-btn icon-btn-sm icon-btn-danger" data-action="delete-client" data-id="<?= (int) $c['id'] ?>" data-name="<?= e($c['display_name']) ?>" aria-label="Delete <?= e($c['display_name']) ?>" title="Delete client">
                            <i data-lucide="trash-2"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel client-plans-panel">
    <div class="panel-head">
        <div>
            <h2 class="panel-title">Subscription plans</h2>
            <p class="panel-sub">Plans clients see on the public pricing page.</p>
        </div>
        <a class="btn btn-soft-primary btn-sm" href="<?= e(site_url('pricing.php')) ?>" target="_blank" rel="noopener">
            View pricing page <i data-lucide="arrow-up-right"></i>
        </a>
    </div>
    <div class="plan-mini-grid">
        <?php foreach ($plans as $planKey => $plan): ?>
            <div class="plan-mini<?= !empty($plan['popular']) ? ' is-popular' : '' ?>">
                <div class="plan-mini-head">
                    <strong><?= e($plan['label']) ?></strong>
                    <span><b>$<?= (int) $plan['price'] ?></b>/mo</span>
                </div>
                <p><?= e($plan['tagline']) ?></p>
                <small><?= count($plans) > 0 ? (int) count(array_filter($clients, static fn($row): bool => (string) ($row['plan'] ?? '') === $planKey)) : 0 ?> client(s) on this plan</small>
            </div>
        <?php endforeach; ?>
    </div>
</section>
