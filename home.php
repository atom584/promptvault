<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$sitePage = 'home';
$siteTitle = 'PromptVault · AI Prompt Manager for teams & clients';
$siteDesc = 'Keep ChatGPT, Gemini and custom AI chat links grouped by company and project. Open any chat and the prompt is copied automatically. Subscription plans for every workspace.';
$plans = subscription_plans();

require __DIR__ . '/includes/site_header.php';
?>
<main id="main-content">

    <!-- Hero -->
    <section class="hero">
        <div class="site-container hero-grid">
            <div class="hero-copy">
                <span class="hero-eyebrow"><i></i> Subscription-based AI prompt workspace</span>
                <h1>Every AI conversation,<br><span class="accent">beautifully organized.</span></h1>
                <p class="hero-lead">
                    PromptVault keeps your ChatGPT, Gemini and custom AI chat links grouped by company and project — and copies a ready-to-use prompt to your clipboard the moment you open a chat.
                </p>
                <div class="hero-actions">
                    <a class="p-btn p-btn-primary p-btn-lg" href="<?= e(site_url('pricing.php')) ?>">
                        <i data-lucide="sparkles"></i> View plans &amp; pricing
                    </a>
                    <a class="p-btn p-btn-ghost p-btn-lg" href="<?= e(site_url('features.php')) ?>">
                        Explore features <i data-lucide="arrow-right"></i>
                    </a>
                </div>
                <ul class="hero-trust">
                    <li><i data-lucide="circle-check"></i> Separate client &amp; admin logins</li>
                    <li><i data-lucide="circle-check"></i> Company → Project → Chat structure</li>
                    <li><i data-lucide="circle-check"></i> Plans from $<?= (int) min(array_column($plans, 'price')) ?>/month</li>
                </ul>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="mock-window">
                    <div class="mock-bar">
                        <span class="mock-dots"><i></i><i></i><i></i></span>
                        <span class="mock-title">PromptVault · My workspace</span>
                        <span class="mock-chip">13 chats saved</span>
                    </div>
                    <div class="mock-body">
                        <div class="mock-company">
                            <span class="mock-co-icon"><i data-lucide="building-2"></i></span>
                            <div><strong>TabarakAllah Properties</strong><small>2 projects · 5 chat links</small></div>
                            <span class="mock-co-count">5</span>
                        </div>
                        <div class="mock-chat">
                            <span class="mock-tile t-gpt"><i data-lucide="bot"></i></span>
                            <span class="mock-chat-name">Content Creation</span>
                            <span class="mock-star"><i data-lucide="star"></i></span>
                            <span class="mock-open">Open <i data-lucide="arrow-up-right"></i></span>
                        </div>
                        <div class="mock-chat">
                            <span class="mock-tile t-gem"><i data-lucide="gem"></i></span>
                            <span class="mock-chat-name">SEO &amp; Marketing</span>
                            <span class="mock-star"><i data-lucide="star"></i></span>
                            <span class="mock-open">Open <i data-lucide="arrow-up-right"></i></span>
                        </div>
                        <div class="mock-chat">
                            <span class="mock-tile t-cus"><i data-lucide="link-2"></i></span>
                            <span class="mock-chat-name">General Business Assistant</span>
                            <span class="mock-open">Open <i data-lucide="arrow-up-right"></i></span>
                        </div>
                    </div>
                </div>
                <div class="prompt-pop">
                    <span class="prompt-pop-icon"><i data-lucide="clipboard-check"></i></span>
                    <span>
                        <strong>Prompt copied automatically</strong>
                        <small>Paste it straight into the chat — or copy it again.</small>
                    </span>
                    <span class="pp-check"><i data-lucide="circle-check"></i></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats strip -->
    <div class="site-container">
        <div class="stat-strip reveal">
            <div class="stat-strip-item">
                <strong>$<?= (int) min(array_column($plans, 'price')) ?>+/mo</strong>
                <span>Starter, Professional and Business plans</span>
            </div>
            <div class="stat-strip-item">
                <strong>3 platforms</strong>
                <span>ChatGPT, Gemini and any custom AI link</span>
            </div>
            <div class="stat-strip-item">
                <strong>Auto prompt</strong>
                <span>Generated from each chat's name and description</span>
            </div>
            <div class="stat-strip-item">
                <strong>2 dashboards</strong>
                <span>One for clients, one for the administrator</span>
            </div>
        </div>
    </div>

    <!-- Features preview -->
    <section class="site-section">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker"><i data-lucide="layout-grid"></i> Everything in one vault</span>
                <h2>A tidy home for every AI conversation</h2>
                <p>Stop hunting through browser tabs and chat history. PromptVault keeps each link where you expect it and gets your prompt ready before you even click.</p>
            </div>

            <div class="feature-grid">
                <article class="feature-card reveal">
                    <span class="feature-icon fi-blue"><i data-lucide="building-2"></i></span>
                    <h3>Company workspaces</h3>
                    <p>Give every business or brand its own workspace with a custom icon, colour or logo. The sidebar lists them all for one-click filtering.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-green"><i data-lucide="folder-kanban"></i></span>
                    <h3>Projects inside companies</h3>
                    <p>Group chats into projects under each company, add new projects as you go, and filter the dashboard by project with a single click.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-gold"><i data-lucide="sparkles"></i></span>
                    <h3>Prompt copied on open</h3>
                    <p>Every chat carries a short prompt built from its name and description. Click Open and it lands on your clipboard while the chat launches in a new tab.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-red"><i data-lucide="star"></i></span>
                    <h3>Favorites &amp; instant search</h3>
                    <p>Pin priority conversations and press <strong>Ctrl K</strong> to find any chat, company or project in a keystroke.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-blue"><i data-lucide="list-filter"></i></span>
                    <h3>Compact, filterable lists</h3>
                    <p>Filter by company, project or platform, choose custom order, newest, oldest or A–Z, and page through large libraries without the clutter.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-green"><i data-lucide="grip-vertical"></i></span>
                    <h3>Drag-handle ordering</h3>
                    <p>Companies and chats sort exactly how you arrange them — grab the handle and drag, no arrows or fiddly menus.</p>
                </article>
            </div>

            <p style="margin: 26px 0 0; text-align: center;">
                <a class="feature-card-link" href="<?= e(site_url('features.php')) ?>" style="font-size: .9rem;">See all features <i data-lucide="arrow-right"></i></a>
            </p>
        </div>
    </section>

    <!-- How it works -->
    <section class="site-section site-section-alt">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker site-kicker-green"><i data-lucide="route"></i> How it works</span>
                <h2>From sign-up to saved prompt in minutes</h2>
                <p>PromptVault is provided on a subscription basis. Choose a plan, get your workspace, and start collecting your AI conversations.</p>
            </div>

            <div class="steps-grid">
                <article class="step-card reveal">
                    <span class="step-num">1</span>
                    <h3>Choose a subscription plan</h3>
                    <p>Pick Starter, Professional or Business. The administrator creates your client account and sets your plan and renewal date.</p>
                </article>
                <article class="step-card reveal">
                    <span class="step-num">2</span>
                    <h3>Sign in &amp; add your links</h3>
                    <p>Open the client login, create companies and projects, and save each ChatGPT, Gemini or custom AI conversation link under them.</p>
                </article>
                <article class="step-card reveal">
                    <span class="step-num">3</span>
                    <h3>Click Open — prompt ready</h3>
                    <p>When you click a saved chat, the short prompt is copied automatically and the conversation opens in a new tab. Paste and go.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- Two dashboards -->
    <section class="site-section">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker site-kicker-gold"><i data-lucide="users-round"></i> Two dedicated dashboards</span>
                <h2>One system, two separate logins</h2>
                <p>Clients manage their own prompts and links. The administrator manages clients, plans and access — each from their own login page and dashboard.</p>
            </div>

            <div class="split-grid">
                <article class="split-card reveal">
                    <span class="split-badge"><i data-lucide="pen-line"></i> Client login</span>
                    <h3>Your prompt workspace</h3>
                    <p>Everything a client needs to collect and launch AI conversations, in one clean, compact dashboard.</p>
                    <ul class="check-list">
                        <li><i data-lucide="circle-check"></i> Companies, projects and saved AI chat links</li>
                        <li><i data-lucide="circle-check"></i> Prompt auto-copied whenever a chat opens</li>
                        <li><i data-lucide="circle-check"></i> Favorites, instant search and custom ordering</li>
                        <li><i data-lucide="circle-check"></i> Plan, renewal date and account status always visible</li>
                    </ul>
                    <div class="split-foot">
                        <a class="p-btn p-btn-primary p-btn-sm" href="<?= e(site_url('login.php')) ?>">Client login <i data-lucide="arrow-right"></i></a>
                    </div>
                </article>

                <article class="split-card is-admin reveal">
                    <span class="split-badge"><i data-lucide="shield-check"></i> Admin login</span>
                    <h3>Client &amp; subscription console</h3>
                    <p>The administrator gets a separate console focused on the business side of PromptVault.</p>
                    <ul class="check-list">
                        <li><i data-lucide="circle-check"></i> Create, edit and delete client accounts</li>
                        <li><i data-lucide="circle-check"></i> Assign Starter, Professional or Business plans</li>
                        <li><i data-lucide="circle-check"></i> Set renewal dates, suspend or restore access in one click</li>
                        <li><i data-lucide="circle-check"></i> Suspended or expired clients are blocked at sign-in</li>
                    </ul>
                    <div class="split-foot">
                        <a class="p-btn p-btn-light p-btn-sm" href="<?= e(site_url('admin-login.php')) ?>">Admin login <i data-lucide="arrow-right"></i></a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- Pricing preview -->
    <section class="site-section site-section-alt">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker"><i data-lucide="credit-card"></i> Simple subscription pricing</span>
                <h2>Plans that grow with your workspace</h2>
                <p>Every plan is billed monthly. The administrator activates your plan and sets the renewal date when your account is created.</p>
            </div>

            <div class="price-grid">
                <?php foreach ($plans as $planKey => $plan): ?>
                    <article class="price-card<?= !empty($plan['popular']) ? ' is-popular' : '' ?> reveal">
                        <?php if (!empty($plan['popular'])): ?>
                            <span class="price-pop">Most popular</span>
                        <?php endif; ?>
                        <h3><?= e($plan['label']) ?></h3>
                        <p class="price-tagline"><?= e($plan['tagline']) ?></p>
                        <div class="price-amount"><b>$<?= (int) $plan['price'] ?></b><span>/ month</span></div>
                        <ul class="price-list">
                            <?php foreach (array_slice($plan['features'], 0, 4) as $feature): ?>
                                <li><i data-lucide="check"></i> <?= e($feature) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <a class="p-btn <?= !empty($plan['popular']) ? 'p-btn-primary' : 'p-btn-ghost' ?>" href="<?= e(site_url('pricing.php')) ?>#plan-<?= e($planKey) ?>">
                            Choose <?= e($plan['label']) ?>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>

            <p class="price-note">Compare every feature on the <a href="<?= e(site_url('pricing.php')) ?>">pricing page</a> or <a href="<?= e(site_url('contact.php')) ?>">contact us</a> to get started.</p>
        </div>
    </section>

    <!-- CTA -->
    <section class="site-section site-section-tight">
        <div class="site-container">
            <div class="cta-band reveal">
                <div>
                    <h2>Ready to bring your AI chats under one roof?</h2>
                    <p>Pick the plan that fits, and the admin console takes care of the rest — accounts, renewals and access.</p>
                </div>
                <div class="cta-actions">
                    <a class="p-btn p-btn-light p-btn-lg" href="<?= e(site_url('pricing.php')) ?>">Get started</a>
                    <a class="p-btn p-btn-outline-light p-btn-lg" href="<?= e(site_url('contact.php')) ?>">Talk to us</a>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
