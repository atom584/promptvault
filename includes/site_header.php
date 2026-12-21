<?php
/** @var string $sitePage */
/** @var string $siteTitle */
/** @var string $siteDesc */

$sitePage = $sitePage ?? 'home';
$siteTitle = $siteTitle ?? 'PromptVault';
$siteDesc = $siteDesc ?? 'PromptVault keeps every ChatGPT, Gemini and custom AI chat link organized by company and project — with the prompt copied automatically when you open a chat.';
$siteNav = [
    'home' => ['Home', 'home.php'],
    'features' => ['Features', 'features.php'],
    'pricing' => ['Pricing', 'pricing.php'],
    'contact' => ['Contact', 'contact.php'],
];
$brandName = (string) app_config('app_name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($siteTitle) ?></title>
    <meta name="description" content="<?= e($siteDesc) ?>">
    <meta property="og:title" content="<?= e($siteTitle) ?>">
    <meta property="og:description" content="<?= e($siteDesc) ?>">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/img/logo.svg')) ?>">
    <link rel="preload" href="<?= e(site_url('assets/fonts/plus-jakarta-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(site_url('assets/css/site.css')) ?>?v=<?= (int) @filemtime(dirname(__DIR__) . '/assets/css/site.css') ?>">
</head>
<body class="site-body" data-site-page="<?= e($sitePage) ?>">
<a class="site-skip" href="#main-content">Skip to content</a>

<header class="site-header">
    <div class="site-container site-header-inner">
        <a class="site-brand" href="<?= e(site_url('home.php')) ?>" aria-label="<?= e($brandName) ?> home">
            <img src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="40" height="40">
            <span class="site-brand-name">Prompt<span>Vault</span></span>
        </a>

        <nav class="site-nav" id="siteNav" aria-label="Main navigation">
            <?php foreach ($siteNav as $key => [$label, $href]): ?>
                <a href="<?= e(site_url($href)) ?>"<?= $sitePage === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="site-actions">
            <a class="p-btn p-btn-ghost p-btn-sm" href="<?= e(site_url('login.php')) ?>">
                <i data-lucide="log-in"></i> Client login
            </a>
            <a class="p-btn p-btn-primary p-btn-sm" href="<?= e(site_url('pricing.php')) ?>">Get started</a>
            <button type="button" class="site-nav-toggle" data-site-nav-toggle aria-label="Open menu" aria-expanded="false" aria-controls="siteNav">
                <i data-lucide="menu"></i>
            </button>
        </div>
    </div>
</header>
