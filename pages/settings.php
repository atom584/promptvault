<?php
/** @var array $user */
/** @var array $stats */

$profile = find_user_by_id((int) $user['id']) ?: $user;
$showDemo = (bool) app_config('show_demo_credentials', false);
$appEnv = (string) app_config('app_env', 'local');
$memberSince = format_date($profile['created_at'] ?? null, 'F Y');
?>

<div class="page-intro">
    <div>
        <span class="eyebrow">Workspace preferences</span>
        <h2>Make PromptVault feel like yours.</h2>
        <p>Update your profile, choose how the dashboard looks and keep your account secure.</p>
    </div>
</div>

<div class="settings-grid">
    <div class="settings-col">
        <!-- Profile -->
        <section class="panel settings-card">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">
                        <span class="panel-title-icon tone-blue"><i data-lucide="user-round"></i></span>
                        Profile
                    </h2>
                    <p class="panel-sub">This name appears in the top bar and on your workspace.</p>
                </div>
                <span class="role-badge"><i data-lucide="shield-check"></i> <?= e(role_label((string) $profile['role'])) ?></span>
            </div>

            <div class="profile-summary">
                <span class="profile-avatar profile-avatar-xl"><?= e(initials((string) $profile['display_name'])) ?></span>
                <div class="profile-summary-text">
                    <strong><?= e($profile['display_name']) ?></strong>
                    <small>@<?= e($profile['username']) ?><?= $memberSince !== '—' ? ' · Member since ' . e($memberSince) : '' ?></small>
                </div>
            </div>

            <form id="profileForm" class="settings-form" novalidate>
                <div class="form-banner form-banner-error d-none" id="profileFormError" role="alert">
                    <i data-lucide="circle-alert"></i><span></span>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="profileDisplayName">Display name <span class="req">*</span></label>
                        <input type="text" class="form-control" id="profileDisplayName" name="display_name" maxlength="100" value="<?= e($profile['display_name']) ?>" autocomplete="name" required>
                        <div class="invalid-feedback" data-error-for="display_name"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="profileUsername">Username <span class="req">*</span></label>
                        <input type="text" class="form-control" id="profileUsername" name="username" maxlength="30" value="<?= e($profile['username']) ?>" autocomplete="username" required>
                        <div class="form-hint mt-1">3–30 letters, numbers, dots, dashes or underscores.</div>
                        <div class="invalid-feedback" data-error-for="username"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="profileEmail">Email <span class="optional">Optional</span></label>
                        <input type="email" class="form-control" id="profileEmail" name="email" maxlength="190" value="<?= e((string) ($profile['email'] ?? '')) ?>" placeholder="you@company.com" autocomplete="email">
                        <div class="invalid-feedback" data-error-for="email"></div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="profileSubmit">
                        <i data-lucide="check"></i><span>Save changes</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Password -->
        <section class="panel settings-card">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">
                        <span class="panel-title-icon tone-red"><i data-lucide="lock-keyhole"></i></span>
                        Change password
                    </h2>
                    <p class="panel-sub">Use at least 8 characters with a letter and a number.</p>
                </div>
            </div>

            <form id="passwordForm" class="settings-form" novalidate autocomplete="off">
                <div class="form-banner form-banner-error d-none" id="passwordFormError" role="alert">
                    <i data-lucide="circle-alert"></i><span></span>
                </div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="currentPassword">Current password <span class="req">*</span></label>
                        <div class="input-with-icon input-with-trail">
                            <i data-lucide="lock-keyhole"></i>
                            <input type="password" class="form-control" id="currentPassword" name="current_password" autocomplete="current-password" required>
                            <button type="button" class="input-trail" data-toggle-password="#currentPassword" aria-label="Show current password">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" data-error-for="current_password"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="newPassword">New password <span class="req">*</span></label>
                        <div class="input-with-icon input-with-trail">
                            <i data-lucide="key-round"></i>
                            <input type="password" class="form-control" id="newPassword" name="new_password" autocomplete="new-password" required>
                            <button type="button" class="input-trail" data-toggle-password="#newPassword" aria-label="Show new password">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" data-error-for="new_password"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="confirmPassword">Confirm new password <span class="req">*</span></label>
                        <div class="input-with-icon input-with-trail">
                            <i data-lucide="key-round"></i>
                            <input type="password" class="form-control" id="confirmPassword" name="new_password_confirm" autocomplete="new-password" required>
                            <button type="button" class="input-trail" data-toggle-password="#confirmPassword" aria-label="Show password confirmation">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" data-error-for="new_password_confirm"></div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="passwordSubmit">
                        <i data-lucide="shield-check"></i><span>Update password</span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <div class="settings-col">
        <!-- Appearance -->
        <section class="panel settings-card">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">
                        <span class="panel-title-icon tone-indigo"><i data-lucide="palette"></i></span>
                        Appearance
                    </h2>
                    <p class="panel-sub">Choose how PromptVault looks. Saved on this device.</p>
                </div>
            </div>

            <div class="theme-options" id="themeOptions" role="radiogroup" aria-label="Theme">
                <label class="theme-option" data-theme-option="light">
                    <input type="radio" name="theme_preference" value="light">
                    <span class="theme-preview theme-preview-light" aria-hidden="true">
                        <span class="tp-side"></span>
                        <span class="tp-main">
                            <span class="tp-bar"></span>
                            <span class="tp-cards"><i></i><i></i><i></i></span>
                        </span>
                    </span>
                    <span class="theme-option-body">
                        <span><strong>Light</strong><small>Bright, clean and focused</small></span>
                        <span class="theme-option-check"><i data-lucide="check"></i></span>
                    </span>
                </label>

                <label class="theme-option" data-theme-option="dark">
                    <input type="radio" name="theme_preference" value="dark">
                    <span class="theme-preview theme-preview-dark" aria-hidden="true">
                        <span class="tp-side"></span>
                        <span class="tp-main">
                            <span class="tp-bar"></span>
                            <span class="tp-cards"><i></i><i></i><i></i></span>
                        </span>
                    </span>
                    <span class="theme-option-body">
                        <span><strong>Dark</strong><small>Easy on the eyes at night</small></span>
                        <span class="theme-option-check"><i data-lucide="check"></i></span>
                    </span>
                </label>

                <label class="theme-option" data-theme-option="system">
                    <input type="radio" name="theme_preference" value="system">
                    <span class="theme-preview theme-preview-system" aria-hidden="true">
                        <span class="tp-side"></span>
                        <span class="tp-main">
                            <span class="tp-bar"></span>
                            <span class="tp-cards"><i></i><i></i><i></i></span>
                        </span>
                    </span>
                    <span class="theme-option-body">
                        <span><strong>System</strong><small>Follow your device setting</small></span>
                        <span class="theme-option-check"><i data-lucide="check"></i></span>
                    </span>
                </label>
            </div>

            <div class="theme-note">
                <i data-lucide="info"></i>
                <span>Theme changes apply instantly to the login page and every dashboard page.</span>
            </div>
        </section>

        <!-- Workspace snapshot -->
        <section class="panel settings-card">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title">
                        <span class="panel-title-icon tone-teal"><i data-lucide="database"></i></span>
                        Workspace
                    </h2>
                    <p class="panel-sub">A quick snapshot of your PromptVault data.</p>
                </div>
            </div>

            <div class="workspace-stats">
                <div><strong><?= (int) $stats['companies'] ?></strong><span>Companies</span></div>
                <div><strong><?= (int) $stats['chats'] ?></strong><span>AI Chats</span></div>
                <div><strong><?= (int) $stats['favorites'] ?></strong><span>Favorites</span></div>
                <div><strong><?= (int) $stats['custom'] ?></strong><span>Custom AI</span></div>
            </div>

            <div class="workspace-rows">
                <div><span><i data-lucide="shield-check"></i> Session protection</span><strong>CSRF + HttpOnly cookies</strong></div>
                <div><span><i data-lucide="key-round"></i> Password hashing</span><strong>bcrypt</strong></div>
                <div><span><i data-lucide="server"></i> Environment</span><strong><?= e(ucfirst($appEnv)) ?></strong></div>
                <div><span><i data-lucide="clock"></i> Timezone</span><strong><?= e((string) app_config('timezone', 'UTC')) ?></strong></div>
            </div>
        </section>

        <!-- Demo status -->
        <section class="demo-status-card<?= $showDemo ? ' is-on' : ' is-off' ?>">
            <span class="demo-status-icon"><i data-lucide="<?= $showDemo ? 'info' : 'shield-check' ?>"></i></span>
            <div>
                <h3>Demo quick-fill is <?= $showDemo ? 'enabled' : 'disabled' ?></h3>
                <?php if ($showDemo): ?>
                    <p>Login info cards are visible on the sign-in page for this environment. Before going live, set <code>APP_ENV=production</code> (or <code>SHOW_DEMO_CREDENTIALS=false</code>) and change the demo passwords.</p>
                <?php else: ?>
                    <p>Login info cards are hidden on the sign-in page for this environment.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
