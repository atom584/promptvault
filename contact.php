<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$sitePage = 'contact';
$siteTitle = 'Contact · PromptVault';
$siteDesc = 'Get in touch about a PromptVault subscription, a plan change or help with your client workspace.';

$plans = subscription_plans();
$requestedPlan = (string) ($_GET['plan'] ?? '');
$requestedPlanLabel = array_key_exists($requestedPlan, $plans) ? (string) $plans[$requestedPlan]['label'] : '';

$admin = null;
try {
    $admin = db()->query("SELECT display_name, email FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetch() ?: null;
} catch (Throwable $e) {
    $admin = null;
}
$adminName = $admin ? (string) $admin['display_name'] : 'the PromptVault administrator';
$adminEmail = $admin ? trim((string) ($admin['email'] ?? '')) : '';

require __DIR__ . '/includes/site_header.php';
?>
<main id="main-content">

    <section class="page-hero">
        <div class="site-container page-hero-inner">
            <span class="site-kicker"><i data-lucide="mail"></i> Contact</span>
            <h1>Let's get your workspace set up</h1>
            <p>Subscriptions are activated by the PromptVault administrator. Send a message with the plan you want and we will create your client account.</p>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <?php if ($requestedPlanLabel !== ''): ?>
                <div class="contact-note" style="margin: 0 0 20px;">
                    <i data-lucide="sparkles"></i>
                    <span>You selected the <strong><?= e($requestedPlanLabel) ?> plan ($<?= (int) $plans[$requestedPlan]['price'] ?>/month)</strong>. Mention “<?= e($requestedPlanLabel) ?>” in your message so we can set it up right away.</span>
                </div>
            <?php endif; ?>

            <div class="contact-grid">
                <article class="contact-card reveal">
                    <h2>Start a subscription</h2>
                    <p>Email the administrator directly and include the details below. You will receive your client username, a temporary password and your first renewal date.</p>

                    <?php if ($adminEmail !== ''): ?>
                        <a class="contact-email" href="mailto:<?= e($adminEmail) ?>?subject=<?= rawurlencode('PromptVault subscription request' . ($requestedPlanLabel !== '' ? ' — ' . $requestedPlanLabel . ' plan' : '')) ?>">
                            <span class="contact-email-icon"><i data-lucide="mail"></i></span>
                            <span>
                                <strong><?= e($adminName) ?></strong>
                                <small><?= e($adminEmail) ?> · Click to open your email app</small>
                            </span>
                            <span style="margin-left: auto; color: var(--p-blue);"><i data-lucide="arrow-up-right"></i></span>
                        </a>
                    <?php else: ?>
                        <div class="contact-note">
                            <i data-lucide="info"></i>
                            <span>Reach out to your PromptVault administrator to have your client account created.</span>
                        </div>
                    <?php endif; ?>

                    <ul class="contact-steps">
                        <li>
                            <b>1</b>
                            <div><strong>Your business name</strong><span>How your company should appear in the workspace.</span></div>
                        </li>
                        <li>
                            <b>2</b>
                            <div><strong>The plan you want</strong><span>Starter ($9), Professional ($19) or Business ($39) per month.</span></div>
                        </li>
                        <li>
                            <b>3</b>
                            <div><strong>Contact email</strong><span>Where your login details and renewal reminders should be sent.</span></div>
                        </li>
                    </ul>
                </article>

                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <article class="contact-card reveal">
                        <h2>How your account is created</h2>
                        <ul class="contact-steps">
                            <li>
                                <b><i data-lucide="user-plus" style="width:14px;height:14px;"></i></b>
                                <div><strong>Admin creates your client account</strong><span>Your username, password, plan and renewal date are set in the admin console.</span></div>
                            </li>
                            <li>
                                <b><i data-lucide="log-in" style="width:14px;height:14px;"></i></b>
                                <div><strong>You sign in at the client login</strong><span>Use the credentials you receive at the separate client login page.</span></div>
                            </li>
                            <li>
                                <b><i data-lucide="sparkles" style="width:14px;height:14px;"></i></b>
                                <div><strong>Start saving and opening chats</strong><span>Create companies and projects, save links and let the prompt copy itself on open.</span></div>
                            </li>
                        </ul>
                        <div class="contact-note">
                            <i data-lucide="shield-check"></i>
                            <span>Already a client? Sign in at the client portal. Need a password reset or plan change? Ask the administrator.</span>
                        </div>
                    </article>

                    <article class="contact-card reveal">
                        <h2>Quick links</h2>
                        <ul class="contact-steps">
                            <li>
                                <b><i data-lucide="pen-line" style="width:14px;height:14px;"></i></b>
                                <div><strong><a href="<?= e(site_url('login.php')) ?>" style="color: var(--p-blue);">Client login</a></strong><span>For subscribers using their prompt workspace.</span></div>
                            </li>
                            <li>
                                <b><i data-lucide="shield-check" style="width:14px;height:14px;"></i></b>
                                <div><strong><a href="<?= e(site_url('admin-login.php')) ?>" style="color: var(--p-blue);">Admin login</a></strong><span>For administrators managing clients and subscriptions.</span></div>
                            </li>
                            <li>
                                <b><i data-lucide="credit-card" style="width:14px;height:14px;"></i></b>
                                <div><strong><a href="<?= e(site_url('pricing.php')) ?>" style="color: var(--p-blue);">Plans &amp; pricing</a></strong><span>Compare Starter, Professional and Business.</span></div>
                            </li>
                        </ul>
                    </article>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
