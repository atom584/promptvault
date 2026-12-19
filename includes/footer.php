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

<!-- Add / Edit Chat -->
<div class="modal fade" id="chatModal" tabindex="-1" aria-labelledby="chatModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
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
                        <button type="button" class="btn btn-sm btn-primary ms-auto" id="chatGoCompanyBtn">Add company first</button>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-7">
                            <label class="form-label" for="chatName">Chat name <span class="req">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="chatName" name="name" maxlength="160" placeholder="e.g. Facebook Ads Strategy" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="chatCompany">Company <span class="req">*</span></label>
                            <select class="form-select form-select-lg" id="chatCompany" name="company_id" required>
                                <option value="">Select company</option>
                                <?php foreach (($companyOptions ?? []) as $company): ?>
                                    <option value="<?= (int) $company['id'] ?>"><?= e($company['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" data-error-for="company_id"></div>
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

                        <div class="col-12">
                            <div class="favorite-switch">
                                <span class="favorite-switch-icon"><i data-lucide="star"></i></span>
                                <div class="favorite-switch-text">
                                    <strong>Mark as favorite</strong>
                                    <small>Pin this chat to the Favorites page for quick access.</small>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="chatFavorite" name="is_favorite" value="1">
                                    <label class="visually-hidden" for="chatFavorite">Mark as favorite</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light-soft" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-submit" id="chatSubmit">
                        <i data-lucide="check"></i><span>Save chat</span>
                    </button>
                </div>
            </form>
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

<script>
window.PROMPT_APP = <?= json_encode([
    'csrf' => csrf_token(),
    'api' => site_url('api.php'),
    'loginUrl' => site_url('login.php'),
    'page' => $page,
    'flashes' => $flashes ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= e(site_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/js/app.js')) ?>"></script>
</body>
</html>
