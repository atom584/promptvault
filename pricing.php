<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$sitePage = 'pricing';
$siteTitle = 'Pricing · PromptVault';
$siteDesc = 'Simple monthly subscription plans for PromptVault: Starter, Professional and Business. Admin-managed client accounts with clear renewal dates.';
$plans = subscription_plans();

require __DIR__ . '/includes/site_header.php';
?>
<main id="main-content">

    <section class="page-hero">
        <div class="site-container page-hero-inner">
            <span class="site-kicker"><i data-lucide="credit-card"></i> Pricing</span>
            <h1>Simple plans, billed monthly</h1>
            <p>Every PromptVault workspace runs on a subscription. Choose the plan that fits your business — the administrator activates it and sets your renewal date.</p>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <div class="price-grid">
                <?php foreach ($plans as $planKey => $plan): ?>
                    <article class="price-card<?= !empty($plan['popular']) ? ' is-popular' : '' ?> reveal" id="plan-<?= e($planKey) ?>">
                        <?php if (!empty($plan['popular'])): ?>
                            <span class="price-pop">Most popular</span>
                        <?php endif; ?>
                        <h3><?= e($plan['label']) ?></h3>
                        <p class="price-tagline"><?= e($plan['tagline']) ?></p>
                        <div class="price-amount"><b>$<?= (int) $plan['price'] ?></b><span>/ month</span></div>
                        <ul class="price-list">
                            <?php foreach ($plan['features'] as $feature): ?>
                                <li><i data-lucide="check"></i> <?= e($feature) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <a class="p-btn <?= !empty($plan['popular']) ? 'p-btn-primary' : 'p-btn-ghost' ?>" href="<?= e(site_url('contact.php')) ?>?plan=<?= e($planKey) ?>">
                            Get <?= e($plan['label']) ?>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="price-note">
                Prices are in US dollars per month. Already have an account? <a href="<?= e(site_url('login.php')) ?>">Sign in to your workspace</a>.
            </p>
        </div>
    </section>

    <section class="site-section site-section-alt">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker site-kicker-green"><i data-lucide="package-check"></i> Included with every plan</span>
                <h2>All the essentials, on every tier</h2>
                <p>No matter which plan you choose, your workspace comes with the full PromptVault experience.</p>
            </div>
            <div class="feature-grid">
                <article class="feature-card reveal">
                    <span class="feature-icon fi-blue"><i data-lucide="building-2"></i></span>
                    <h3>Company &amp; project structure</h3>
                    <p>Organize chats by company and project with custom icons, colours or logos.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-green"><i data-lucide="sparkles"></i></span>
                    <h3>Prompt copied on open</h3>
                    <p>A short prompt is generated from each chat's name and description, and copied when you open it.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-gold"><i data-lucide="star"></i></span>
                    <h3>Favorites &amp; instant search</h3>
                    <p>Pin priority chats and jump to any conversation with Ctrl K.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-red"><i data-lucide="shield-check"></i></span>
                    <h3>Secure client login</h3>
                    <p>Your own login at the client portal, protected with hashed passwords and CSRF tokens.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker"><i data-lucide="circle-help"></i> Questions</span>
                <h2>Pricing &amp; subscription FAQ</h2>
                <p>How plans, renewals and access work in PromptVault.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item reveal" open>
                    <summary>How do I subscribe to a plan?</summary>
                    <p>Choose a plan on this page and contact us with your business name. The administrator creates your client account, assigns the plan and sets your first renewal date. You then sign in through the client login page.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>How is billing handled?</summary>
                    <p>Subscriptions are billed monthly at the plan price shown above. Renewal dates are managed from the admin console, and your current plan and renewal date are always visible at the top of your client dashboard.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>What happens when my subscription expires or is suspended?</summary>
                    <p>Your saved chats and companies stay safe, but access is blocked at sign-in until the administrator restores your subscription. If your access lapses while you are signed in, you are returned to the client login page.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Can I change plans later?</summary>
                    <p>Yes. Ask the administrator to switch your plan — Starter, Professional and Business all use the same workspace, so nothing you have saved is lost.</p>
                </details>
                <details class="faq-item reveal">
                    <summary>Is there a separate login for administrators?</summary>
                    <p>Yes. Clients sign in at the client login page to use the workspace; administrators sign in at the admin login page to manage clients and subscriptions.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="site-section site-section-tight">
        <div class="site-container">
            <div class="cta-band reveal">
                <div>
                    <h2>Not sure which plan fits?</h2>
                    <p>Tell us how many brands and chat links you manage, and we will point you to the right tier.</p>
                </div>
                <div class="cta-actions">
                    <a class="p-btn p-btn-light p-btn-lg" href="<?= e(site_url('contact.php')) ?>">Contact us</a>
                    <a class="p-btn p-btn-outline-light p-btn-lg" href="<?= e(site_url('login.php')) ?>">Client login</a>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
