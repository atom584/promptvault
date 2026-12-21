        </main>

        <footer class="app-footer">
            <span>© <?= date('Y') ?> <?= e((string) app_config('app_name')) ?> · <?= e((string) app_config('app_tagline')) ?></span>
            <span class="footer-dot" aria-hidden="true">•</span>
            <span>Every AI conversation, one calm place.</span>
        </footer>
    </div><!-- /.app-main -->
</div><!-- /.app-shell -->

<!-- Add / Edit Company -->
<div class="modal fade" id="companyModal" tabindex="-1" aria-labelledby="companyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content pv-modal">
            <form id="companyForm" novalidate enctype="multipart/form-data">
                <div class="modal-header">
                    <div class="modal-heading">
                        <span class="modal-icon"><i data-lucide="building-2"></i></span>
                        <div>
                            <h2 class="modal-title" id="companyModalTitle">Add company</h2>
                            <p class="modal-subtitle" id="companyModalSubtitle">Create a workspace for one of your businesses.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="id" id="companyId" value="">
                    <input type="hidden" name="icon" id="companyIcon" value="building-2">
                    <input type="hidden" name="color" id="companyColor" value="blue">
                    <input type="hidden" name="remove_logo" id="removeLogoFlag" value="0">

                    <div class="form-banner form-banner-error d-none" id="companyFormError" role="alert">
                        <i data-lucide="circle-alert"></i><span></span>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <label class="form-label" for="companyName">Company name <span class="req">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="companyName" name="name" maxlength="150" placeholder="e.g. TabarakAllah Properties" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>
                        <div class="col-lg-5">
                            <span class="form-label d-block">Live preview</span>
                            <div class="company-preview">
                                <span id="companyPreviewAvatar"><?= render_company_avatar(['icon' => 'building-2', 'color' => 'blue', 'logo_path' => null], 'lg') ?></span>
                                <div class="company-preview-text">
                                    <strong id="companyPreviewName">New company</strong>
                                    <small id="companyPreviewMeta">Company card preview</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="companyDescription">Description <span class="optional">Optional</span></label>
                            <textarea class="form-control" id="companyDescription" name="description" rows="2" maxlength="500" placeholder="A short note about this company or how you use AI for it."></textarea>
                            <div class="invalid-feedback" data-error-for="description"></div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="form-label mb-0">Brand color</span>
                                <span class="form-hint">Used for the icon tile</span>
                            </div>
                            <div class="color-swatches" id="companyColors" role="radiogroup" aria-label="Brand color">
                                <?php foreach (company_colors() as $key => $label): ?>
                                    <button type="button" class="color-swatch color-<?= e($key) ?><?= $key === 'blue' ? ' is-active' : '' ?>" data-color="<?= e($key) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" aria-pressed="<?= $key === 'blue' ? 'true' : 'false' ?>">
                                        <i data-lucide="check"></i>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback" data-error-for="color"></div>
                        </div>

                        <div class="col-12">
                            <span class="form-label d-block">Or pick an icon</span>
                            <div class="icon-picker" id="companyIcons" role="radiogroup" aria-label="Company icon">
                                <?php foreach (company_icons() as $key => $label): ?>
                                    <button type="button" class="icon-option<?= $key === 'building-2' ? ' is-active' : '' ?>" data-icon="<?= e($key) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" aria-pressed="<?= $key === 'building-2' ? 'true' : 'false' ?>">
                                        <i data-lucide="<?= e($key) ?>"></i>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback" data-error-for="icon"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="companyLogo">Logo image <span class="optional">Optional · overrides the icon</span></label>
                            <label class="logo-drop" for="companyLogo">
                                <input type="file" class="logo-drop-input" id="companyLogo" name="logo" accept="image/png,image/jpeg,image/webp,image/gif">
                                <span class="logo-drop-icon"><i data-lucide="image-plus"></i></span>
                                <span class="logo-drop-text">
                                    <strong id="logoFileName">Choose a logo image</strong>
                                    <small>PNG, JPG, WEBP or GIF · max 2 MB</small>
                                </span>
                                <span class="logo-drop-action">Browse</span>
                            </label>
                            <div class="d-flex align-items-center gap-3 mt-2 flex-wrap">
                                <div class="invalid-feedback d-block m-0" data-error-for="logo"></div>
                                <button type="button" class="btn btn-link btn-sm text-danger p-0 d-none" id="removeLogoBtn">
                                    <i data-lucide="trash-2"></i> Remove current logo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="companySubmit">
                        <i data-lucide="check"></i><span>Save company</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Project -->
<div class="modal fade" id="projectModal" tabindex="-1" aria-labelledby="projectModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pv-modal">
            <form id="projectForm" novalidate>
                <div class="modal-header">
                    <div class="modal-heading">
                        <span class="modal-icon modal-icon-teal"><i data-lucide="folder-kanban"></i></span>
                        <div>
                            <h2 class="modal-title" id="projectModalTitle">Add project</h2>
                            <p class="modal-subtitle" id="projectModalSubtitle">Group related chat links inside a company.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="id" id="projectId" value="">

                    <div class="form-banner form-banner-error d-none" id="projectFormError" role="alert">
                        <i data-lucide="circle-alert"></i><span></span>
                    </div>

                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label" for="projectCompany">Company <span class="req">*</span></label>
                            <select class="form-select form-select-lg" id="projectCompany" name="company_id" required>
                                <option value="">Select company</option>
                                <?php foreach (($companyOptions ?? []) as $company): ?>
                                    <option value="<?= (int) $company['id'] ?>"><?= e($company['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" data-error-for="company_id"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="projectName">Project name <span class="req">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="projectName" name="name" maxlength="150" placeholder="e.g. Facebook Ads, SEO, Website" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="projectSubmit">
                        <i data-lucide="check"></i><span>Save project</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Chat -->
<div class="modal fade" id="chatModal" tabindex="-1" aria-labelledby="chatModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content pv-modal">
            <form id="chatForm" novalidate>
                <div class="modal-header">
                    <div class="modal-heading">
                        <span class="modal-icon modal-icon-red"><i data-lucide="message-square-plus"></i></span>
                        <div>
                            <h2 class="modal-title" id="chatModalTitle">Add AI chat</h2>
                            <p class="modal-subtitle" id="chatModalSubtitle">Save an external conversation link under a company.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="id" id="chatId" value="">

                    <div class="form-banner form-banner-error d-none" id="chatFormError" role="alert">
                        <i data-lucide="circle-alert"></i><span></span>
                    </div>

                    <div class="form-banner form-banner-info d-none" id="chatNoCompany" role="status">
                        <i data-lucide="info"></i>
                        <span>You need a company before adding a chat link.</span>
                        <?php if (!empty($canManageCompanies)): ?>
                            <button type="button" class="btn btn-sm btn-primary ms-auto" id="chatGoCompanyBtn">Add company first</button>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label" for="chatName">Chat name <span class="req">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="chatName" name="name" maxlength="160" placeholder="e.g. Facebook Ads Strategy" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="chatCompany">Company <span class="req">*</span></label>
                            <select class="form-select form-select-lg" id="chatCompany" name="company_id" required>
                                <option value="">Select company</option>
                                <?php foreach (($companyOptions ?? []) as $company): ?>
                                    <option value="<?= (int) $company['id'] ?>"><?= e($company['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" data-error-for="company_id"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="chatProject">Project <span class="req">*</span></label>
                            <select class="form-select form-select-lg" id="chatProject" name="project_id" required>
                                <option value="">Select company first</option>
                            </select>
                            <div class="form-text" id="chatProjectHint" hidden>No projects in this company yet — add one with “+ Add project…” in the project filter on the dashboard.</div>
                            <div class="invalid-feedback" data-error-for="project_id"></div>
                        </div>

                        <div class="col-12">
                            <span class="form-label d-block">AI platform <span class="req">*</span></span>
                            <div class="platform-choices" role="radiogroup" aria-label="AI platform">
                                <label class="platform-choice">
                                    <input type="radio" name="platform" value="chatgpt" checked>
                                    <span class="platform-choice-inner">
                                        <span class="platform-tile tone-chatgpt"><i data-lucide="bot"></i></span>
                                        <span class="platform-choice-text"><strong>ChatGPT</strong><small>chatgpt.com</small></span>
                                        <span class="platform-choice-check"><i data-lucide="check"></i></span>
                                    </span>
                                </label>
                                <label class="platform-choice">
                                    <input type="radio" name="platform" value="gemini">
                                    <span class="platform-choice-inner">
                                        <span class="platform-tile tone-gemini"><i data-lucide="gem"></i></span>
                                        <span class="platform-choice-text"><strong>Gemini</strong><small>gemini.google.com</small></span>
                                        <span class="platform-choice-check"><i data-lucide="check"></i></span>
                                    </span>
                                </label>
                                <label class="platform-choice">
                                    <input type="radio" name="platform" value="custom">
                                    <span class="platform-choice-inner">
                                        <span class="platform-tile tone-custom"><i data-lucide="link-2"></i></span>
                                        <span class="platform-choice-text"><strong>Custom</strong><small>Any other AI tool</small></span>
                                        <span class="platform-choice-check"><i data-lucide="check"></i></span>
                                    </span>
                                </label>
                            </div>
                            <div class="invalid-feedback" data-error-for="platform"></div>
                        </div>

                        <div class="col-12 d-none" id="chatCustomWrap">
                            <label class="form-label" for="chatCustomPlatform">Custom platform name <span class="optional">Optional</span></label>
                            <input type="text" class="form-control" id="chatCustomPlatform" name="custom_platform" maxlength="60" placeholder="e.g. Claude, Perplexity, Microsoft Copilot" autocomplete="off" disabled>
                            <div class="invalid-feedback" data-error-for="custom_platform"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="chatUrl">Chat URL <span class="req">*</span></label>
                            <div class="input-with-icon">
                                <i data-lucide="globe"></i>
                                <input type="text" class="form-control" id="chatUrl" name="url" maxlength="2048" placeholder="https://chatgpt.com/" inputmode="url" autocomplete="off" spellcheck="false" required>
                            </div>
                            <div class="form-hint mt-1">Opens in a new tab. If you omit https://, it is added for you.</div>
                            <div class="invalid-feedback" data-error-for="url"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="chatDescription">Description <span class="optional">Optional</span></label>
                            <textarea class="form-control" id="chatDescription" name="description" rows="2" maxlength="500" placeholder="What do you use this conversation for?"></textarea>
                            <div class="invalid-feedback" data-error-for="description"></div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <label class="chat-favorite" for="chatFavorite">
                        <span class="chat-favorite-icon"><i data-lucide="star"></i></span>
                        <span class="chat-favorite-text">Mark as favorite</span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="chatFavorite" name="is_favorite" value="1" aria-label="Mark as favorite">
                        </span>
                    </label>
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="chatSubmit">
                        <i data-lucide="check"></i><span>Save chat</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$deleteProjects = ($user['role'] ?? '') === 'admin' ? [] : get_projects_with_counts($ownerId, $workspaceScope ?? null);
$projectDeleteParams = $_GET;
unset($projectDeleteParams['page'], $projectDeleteParams['project']);
$projectDeleteRedirect = dashboard_url((string) ($page ?? 'dashboard'), $projectDeleteParams);
?>
<?php if ($deleteProjects && !empty($canManageCompanies)): ?>
<!-- Delete project picker -->
<div class="modal fade" id="projectDeleteModal" tabindex="-1" aria-labelledby="projectDeleteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered confirm-dialog">
        <div class="modal-content pv-modal confirm-modal project-delete-modal">
            <div class="modal-body">
                <span class="confirm-icon"><i data-lucide="trash-2"></i></span>
                <h2 id="projectDeleteTitle">Delete a project?</h2>
                <p>Pick the project to delete. Its chats stay saved under the company.</p>
                <div class="project-delete-list">
                    <?php foreach ($deleteProjects as $dp): $dpCount = (int) ($dp['chat_count'] ?? 0); ?>
                        <button type="button" class="project-delete-row" data-action="delete-project" data-id="<?= (int) $dp['id'] ?>" data-name="<?= e((string) $dp['name']) ?>" data-chats="<?= $dpCount ?>" data-redirect="<?= e($projectDeleteRedirect) ?>">
                            <span class="project-delete-info">
                                <span class="project-delete-name"><?= e((string) $dp['name']) ?></span>
                                <span class="project-delete-meta"><?= e((string) $dp['company_name']) ?> · <?= $dpCount ?> <?= $dpCount === 1 ? 'chat' : 'chats' ?></span>
                            </span>
                            <i data-lucide="trash-2" class="project-delete-icon"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Prompt ready -->
<div class="modal fade" id="promptModal" tabindex="-1" aria-labelledby="promptModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered prompt-dialog">
        <div class="modal-content pv-modal">
            <div class="modal-header">
                <div class="modal-heading">
                    <span class="modal-icon modal-icon-teal"><i data-lucide="sparkles"></i></span>
                    <div>
                        <h2 class="modal-title" id="promptModalTitle">Prompt ready</h2>
                        <p class="modal-subtitle" id="promptModalSubtitle">Copied to your clipboard — paste it straight into the chat.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="promptModalText">Short prompt for <span id="promptModalChatName">this chat</span></label>
                <textarea class="form-control prompt-text" id="promptModalText" rows="4" readonly></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Done</button>
                <button type="button" class="btn btn-primary" id="promptCopyBtn">
                    <i data-lucide="copy"></i><span>Copy again</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Confirm dialog -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered confirm-dialog">
        <div class="modal-content pv-modal confirm-modal">
            <div class="modal-body">
                <span class="confirm-icon"><i data-lucide="trash-2"></i></span>
                <h2 id="confirmTitle">Delete item?</h2>
                <p id="confirmMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Keep it</button>
                <button type="button" class="btn btn-danger-soft" id="confirmActionBtn"><span>Delete</span></button>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Client -->
<?php $clientPlans = subscription_plans(); $clientStatuses = subscription_statuses(); ?>
<div class="modal fade" id="clientModal" tabindex="-1" aria-labelledby="clientModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pv-modal">
            <form id="clientForm" novalidate>
                <div class="modal-header">
                    <div class="modal-heading">
                        <span class="modal-icon modal-icon-teal"><i data-lucide="users-round"></i></span>
                        <div>
                            <h2 class="modal-title" id="clientModalTitle">Add client</h2>
                            <p class="modal-subtitle" id="clientModalSubtitle">Create a client login, subscription and private workspace.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="clientId" value="">
                    <div class="form-banner form-banner-error d-none" id="clientFormError" role="alert">
                        <i data-lucide="circle-alert"></i><span></span>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="clientName">Display name <span class="req">*</span></label>
                            <input type="text" class="form-control" id="clientName" name="display_name" maxlength="100" placeholder="e.g. Nusrat Jahan" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="display_name"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="clientUsername">Username <span class="req">*</span></label>
                            <input type="text" class="form-control" id="clientUsername" name="username" maxlength="30" placeholder="e.g. nusrat" autocomplete="off" autocapitalize="none" spellcheck="false" required>
                            <div class="invalid-feedback" data-error-for="username"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="clientEmail">Email <span class="optional">Optional</span></label>
                            <input type="email" class="form-control" id="clientEmail" name="email" maxlength="190" placeholder="client@email.com" autocomplete="off">
                            <div class="invalid-feedback" data-error-for="email"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="clientPassword">Password <span class="req" id="clientPasswordReq">*</span></label>
                            <input type="password" class="form-control" id="clientPassword" name="password" maxlength="72" placeholder="At least 8 characters with a letter and a number" autocomplete="new-password">
                            <div class="form-text" id="clientPasswordHint">The client signs in with this on the client login page. Their workspace is private to them.</div>
                            <div class="invalid-feedback" data-error-for="password"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="clientPlan">Plan <span class="req">*</span></label>
                            <select class="form-select" id="clientPlan" name="plan" required>
                                <?php foreach ($clientPlans as $planKey => $plan): ?>
                                    <option value="<?= e($planKey) ?>"><?= e((string) $plan['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" data-error-for="plan"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="clientStatus">Status <span class="req">*</span></label>
                            <select class="form-select" id="clientStatus" name="subscription_status" required>
                                <?php foreach ($clientStatuses as $statusKey => $statusLabel): ?>
                                    <option value="<?= e($statusKey) ?>"><?= e($statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" data-error-for="subscription_status"></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="clientEndsAt">Renewal date <span class="optional">Optional</span></label>
                            <input type="date" class="form-control" id="clientEndsAt" name="subscription_ends_at">
                            <div class="invalid-feedback" data-error-for="subscription_ends_at"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="clientSubmit">
                        <i data-lucide="check"></i><span>Save client</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Team Member -->
<?php if (($user['role'] ?? '') === 'manager'): $memberPermissions = team_permissions(); $memberAccessTree = get_company_access_tree((int) $user['id']); ?>
<div class="modal fade" id="memberModal" tabindex="-1" aria-labelledby="memberModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content pv-modal">
            <form id="memberForm" novalidate>
                <div class="modal-header">
                    <div class="modal-heading">
                        <span class="modal-icon"><i data-lucide="user-plus"></i></span>
                        <div>
                            <h2 class="modal-title" id="memberModalTitle">Add team member</h2>
                            <p class="modal-subtitle" id="memberModalSubtitle">Give someone access to your workspace with their own login.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="memberId" value="">
                    <div class="form-banner form-banner-error d-none" id="memberFormError" role="alert">
                        <i data-lucide="circle-alert"></i><span></span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="memberName">Full name <span class="req">*</span></label>
                            <input type="text" class="form-control" id="memberName" name="display_name" maxlength="100" placeholder="e.g. Rahim Uddin" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="display_name"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="memberUsername">Username <span class="req">*</span></label>
                            <input type="text" class="form-control" id="memberUsername" name="username" maxlength="30" placeholder="e.g. rahim" autocomplete="off" autocapitalize="none" spellcheck="false" required>
                            <div class="invalid-feedback" data-error-for="username"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="memberEmail">Email <span class="optional">Optional</span></label>
                            <input type="email" class="form-control" id="memberEmail" name="email" maxlength="190" placeholder="member@email.com" autocomplete="off">
                            <div class="invalid-feedback" data-error-for="email"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="memberPassword">Password <span class="req" id="memberPasswordReq">*</span></label>
                            <input type="password" class="form-control" id="memberPassword" name="password" maxlength="72" placeholder="8+ characters, letter + number" autocomplete="new-password">
                            <div class="form-text" id="memberPasswordHint">They sign in with this on the client login page.</div>
                            <div class="invalid-feedback" data-error-for="password"></div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="form-label mb-0">Permissions</span>
                                <span class="form-hint">Tick what this member can do. Leave all unticked for view-only access.</span>
                            </div>
                            <div class="tick-grid">
                                <?php foreach ($memberPermissions as $permKey => $perm): ?>
                                    <label class="tick-card">
                                        <input type="checkbox" name="permissions[]" value="<?= e($permKey) ?>">
                                        <span class="tick-box"><i data-lucide="check"></i></span>
                                        <span class="tick-text">
                                            <strong><?= e($perm['label']) ?></strong>
                                            <small><?= e($perm['description']) ?></small>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback d-block" data-error-for="permissions"></div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="form-label mb-0">Companies this member can access <span class="req">*</span></span>
                                <span class="form-hint">Tick a company to open its projects and chats, then tick what they can use.</span>
                            </div>
                            <?php if (!empty($companyOptions)): ?>
                                <label class="tick-card tick-card-all" for="memberCompaniesAll">
                                    <input type="checkbox" id="memberCompaniesAll">
                                    <span class="tick-box"><i data-lucide="check"></i></span>
                                    <span class="tick-text">
                                        <strong>All companies</strong>
                                        <small>Select every company, project and chat in your workspace</small>
                                    </span>
                                </label>
                                <div class="company-picker" id="memberCompanies">
                                    <?php foreach ($companyOptions as $company):
                                        $companyId = (int) $company['id'];
                                        $companyProjects = $memberAccessTree['projects'][$companyId] ?? [];
                                        $companyChats = $memberAccessTree['chats'][$companyId] ?? [];
                                        $chatsByProject = [];
                                        $looseChats = [];
                                        foreach ($companyChats as $mc) {
                                            if ($mc['project_id'] > 0) {
                                                $chatsByProject[$mc['project_id']][] = $mc;
                                            } else {
                                                $looseChats[] = $mc;
                                            }
                                        }
                                    ?>
                                    <div class="company-pick" data-company-pick="<?= $companyId ?>">
                                        <label class="tick-card company-pick-card">
                                            <input type="checkbox" name="company_ids[]" value="<?= $companyId ?>">
                                            <span class="tick-box"><i data-lucide="check"></i></span>
                                            <span class="tick-avatar"><?= render_company_avatar($company, 'sm') ?></span>
                                            <span class="tick-text">
                                                <strong><?= e((string) $company['name']) ?></strong>
                                                <small><?= count($companyProjects) ?> <?= count($companyProjects) === 1 ? 'project' : 'projects' ?> · <?= count($companyChats) ?> <?= count($companyChats) === 1 ? 'chat' : 'chats' ?></small>
                                            </span>
                                            <i data-lucide="chevron-down" class="company-pick-chevron"></i>
                                        </label>
                                        <div class="company-scope" data-company-scope="<?= $companyId ?>" hidden>
                                            <?php if (!$companyProjects && !$looseChats): ?>
                                                <p class="company-scope-empty">No projects or chats in this company yet. Create projects and chats under it to give this member specific access.</p>
                                            <?php else: ?>
                                                <div class="company-scope-head">
                                                    <span>Projects &amp; chats in <?= e((string) $company['name']) ?></span>
                                                    <span class="company-scope-hint">Tick what this member can open</span>
                                                </div>
                                                <?php foreach ($companyProjects as $proj):
                                                    $pid = (int) $proj['id'];
                                                    $projChats = $chatsByProject[$pid] ?? [];
                                                ?>
                                                    <div class="scope-project" data-project-group="<?= $pid ?>">
                                                        <label class="tick-card scope-project-card">
                                                            <input type="checkbox" name="project_ids[]" value="<?= $pid ?>" data-project-input data-project-company="<?= $companyId ?>" data-project-has-chats="<?= $projChats ? '1' : '0' ?>">
                                                            <span class="tick-box"><i data-lucide="check"></i></span>
                                                            <span class="scope-icon"><i data-lucide="folder"></i></span>
                                                            <span class="tick-text">
                                                                <strong><?= e((string) $proj['name']) ?></strong>
                                                                <small><?= count($projChats) ?> <?= count($projChats) === 0 ? 'chats' : (count($projChats) === 1 ? 'chat' : 'chats') ?></small>
                                                            </span>
                                                        </label>
                                                        <?php if ($projChats): ?>
                                                            <div class="scope-chats">
                                                                <?php foreach ($projChats as $chat): ?>
                                                                    <label class="tick-card scope-chat-card">
                                                                        <input type="checkbox" name="chat_ids[]" value="<?= (int) $chat['id'] ?>" data-chat-input data-chat-project="<?= $pid ?>" data-chat-company="<?= $companyId ?>">
                                                                        <span class="tick-box"><i data-lucide="check"></i></span>
                                                                        <span class="tick-text"><strong><?= e((string) $chat['name']) ?></strong></span>
                                                                    </label>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                                <?php if ($looseChats): ?>
                                                    <div class="scope-project scope-loose">
                                                        <span class="scope-loose-head">Chats outside any project</span>
                                                        <?php foreach ($looseChats as $chat): ?>
                                                            <label class="tick-card scope-chat-card">
                                                                <input type="checkbox" name="chat_ids[]" value="<?= (int) $chat['id'] ?>" data-chat-input data-chat-project="0" data-chat-company="<?= $companyId ?>">
                                                                <span class="tick-box"><i data-lucide="check"></i></span>
                                                                <span class="tick-text"><strong><?= e((string) $chat['name']) ?></strong></span>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="form-banner form-banner-info">
                                    <i data-lucide="info"></i>
                                    <span>You don't have any companies yet. Create a company first so your team member has something to access.</span>
                                </div>
                            <?php endif; ?>
                            <div class="invalid-feedback d-block" data-error-for="company_ids"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="memberSubmit">
                        <i data-lucide="check"></i><span>Save member</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Global search -->
<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="paletteInput" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-search">
        <div class="modal-content palette">
            <div class="palette-input-wrap">
                <i data-lucide="search"></i>
                <input type="search" id="paletteInput" placeholder="Search chats, companies, platforms…" autocomplete="off" spellcheck="false" aria-label="Search chats" aria-controls="paletteResults">
                <kbd>Esc</kbd>
            </div>
            <div class="palette-meta">
                <span id="paletteHeading">Recent chats</span>
                <span id="paletteCount"></span>
            </div>
            <div class="palette-results" id="paletteResults" role="listbox" aria-label="Search results"></div>
            <div class="palette-foot">
                <span><kbd>↑</kbd><kbd>↓</kbd> Navigate</span>
                <span><kbd>↵</kbd> Open in new tab</span>
                <span class="ms-auto d-none d-sm-inline">Searches every company</span>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

<?php
$appProjects = array_map(
    static fn(array $p): array => [
        'id' => (int) $p['id'],
        'name' => (string) $p['name'],
        'company_id' => (int) $p['company_id'],
        'company_name' => (string) ($p['company_name'] ?? ''),
        'chat_count' => (int) ($p['chat_count'] ?? 0),
    ],
    $deleteProjects
);
?>
<script>
window.PROMPT_APP = <?= json_encode([
    'csrf' => csrf_token(),
    'api' => site_url('api.php'),
    'loginUrl' => site_url('login.php'),
    'page' => $page,
    'flashes' => $flashes ?? [],
    'projects' => $appProjects,
    'canManageChats' => !empty($canManageChats),
    'canManageCompanies' => !empty($canManageCompanies),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= e(site_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/js/app.js')) ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
