<footer class="site-footer">
    <div class="site-container">
        <div class="site-footer-grid">
            <div class="site-footer-brand-col">
                <a class="site-footer-brand" href="<?= e(site_url('home.php')) ?>">
                    <img src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="38" height="38">
                    <strong>Prompt<em>Vault</em></strong>
                </a>
                <p class="site-footer-blurb">
                    The subscription-based home for every AI conversation link — grouped by company and project, with prompts copied automatically when you open a chat.
                </p>
                <a class="p-btn p-btn-light p-btn-sm" href="<?= e(site_url('pricing.php')) ?>">
                    <i data-lucide="sparkles"></i> See plans &amp; pricing
                </a>
            </div>

            <div class="site-footer-col">
                <h4>Product</h4>
                <a href="<?= e(site_url('home.php')) ?>">Home</a>
                <a href="<?= e(site_url('features.php')) ?>">Features</a>
                <a href="<?= e(site_url('pricing.php')) ?>">Pricing</a>
                <a href="<?= e(site_url('contact.php')) ?>">Contact</a>
            </div>

            <div class="site-footer-col">
                <h4>Sign in</h4>
                <a href="<?= e(site_url('login.php')) ?>">Client login</a>
                <a href="<?= e(site_url('admin-login.php')) ?>">Admin login</a>
            </div>

            <div class="site-footer-col">
                <h4>Platforms</h4>
                <a href="<?= e(site_url('features.php')) ?>#platforms">ChatGPT</a>
                <a href="<?= e(site_url('features.php')) ?>#platforms">Gemini</a>
                <a href="<?= e(site_url('features.php')) ?>#platforms">Custom AI links</a>
            </div>
        </div>

        <div class="site-footer-bottom">
            <span>© <?= date('Y') ?> <?= e((string) app_config('app_name')) ?> · <?= e((string) app_config('app_tagline')) ?></span>
            <span>
                <a href="<?= e(site_url('login.php')) ?>">Client login</a> ·
                <a href="<?= e(site_url('admin-login.php')) ?>">Admin login</a>
            </span>
        </div>
    </div>
</footer>

<script src="<?= e(site_url('assets/vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/js/site.js')) ?>?v=<?= (int) @filemtime(dirname(__DIR__) . '/assets/js/site.js') ?>"></script>
</body>
</html>
