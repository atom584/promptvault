<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$config = app_config();
$errors = [];
$username = '';
$remember = false;
$loggedOut = isset($_GET['logged_out']);

$redirectTarget = safe_return_target($_POST['redirect'] ?? $_GET['redirect'] ?? 'index.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $remember = !empty($_POST['remember']);

    if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    } elseif ($username === '' || (string) ($_POST['password'] ?? '') === '') {
        $errors[] = 'Please enter both your username and password.';
    } else {
        $result = attempt_login($username, (string) $_POST['password'], $remember);
        if ($result['ok']) {
            redirect($redirectTarget);
        }
        $errors[] = (string) ($result['error'] ?? 'Unable to sign in. Please try again.');
    }
}

$showDemo = (bool) ($config['show_demo_credentials'] ?? false);
$demoAccounts = $showDemo ? ($config['demo_accounts'] ?? []) : [];
$loginAction = 'login.php' . ($redirectTarget !== 'index.php' ? '?redirect=' . rawurlencode($redirectTarget) : '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Sign in · <?= e((string) $config['app_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/img/logo.svg')) ?>">
    <script>
        (function () {
            try {
                var pref = localStorage.getItem('pv-theme') || 'light';
                if (pref === 'system') {
                    pref = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', pref);
                document.documentElement.setAttribute('data-bs-theme', pref);
            } catch (e) {}
        })();
    </script>
    <link rel="preload" href="<?= e(site_url('assets/fonts/plus-jakarta-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(site_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(site_url('assets/css/login.css')) ?>">
</head>
<body class="login-body" data-page="login">
<a class="skip-link" href="#loginForm">Skip to sign in</a>

<div class="login-bg" aria-hidden="true">
    <span class="login-blob login-blob-blue"></span>
    <span class="login-blob login-blob-red"></span>
    <span class="login-blob login-blob-sky"></span>
    <span class="login-grid"></span>
</div>

<header class="login-top">
    <a class="login-brand" href="login.php" aria-label="<?= e((string) $config['app_name']) ?> sign in">
        <img src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="44" height="44">
        <span class="login-brand-name">Prompt<span>Vault</span></span>
    </a>
    <div class="login-top-right">
        <span class="login-top-tag"><i data-lucide="shield-check"></i> Secure workspace</span>
        <button type="button" class="icon-btn theme-toggle login-theme-toggle" data-theme-toggle aria-label="Switch to dark theme" title="Switch theme">
            <i data-lucide="moon" class="theme-icon-moon"></i>
            <i data-lucide="sun" class="theme-icon-sun"></i>
        </button>
    </div>
</header>

<main class="login-shell">
    <!-- Brand showcase -->
    <section class="login-showcase" aria-label="About PromptVault">
        <div class="showcase-copy">
            <span class="showcase-eyebrow"><span class="pulse-dot"></span> AI Prompt Manager</span>
            <h1>Every AI conversation,<br><span class="accent-word">beautifully organized.</span></h1>
            <p class="showcase-lead">
                Keep ChatGPT, Gemini and custom AI chat links grouped by company — and jump back into any conversation in one click.
            </p>

            <ul class="showcase-points">
                <li>
                    <span class="point-icon"><i data-lucide="building-2"></i></span>
                    <div><strong>Group by company</strong><span>Give every business its own tidy workspace.</span></div>
                </li>
                <li>
                    <span class="point-icon"><i data-lucide="star"></i></span>
                    <div><strong>Pin your favorites</strong><span>Keep priority prompts one click away.</span></div>
                </li>
                <li>
                    <span class="point-icon"><i data-lucide="arrow-up-right"></i></span>
                    <div><strong>Open instantly</strong><span>Launch any saved conversation in a new tab.</span></div>
                </li>
            </ul>
        </div>

        <div class="showcase-visual" aria-hidden="true">
            <div class="showcase-window">
                <div class="sw-top">
                    <span class="sw-dots"><i></i><i></i><i></i></span>
                    <span class="sw-title"><img src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="22" height="22"> PromptVault</span>
                    <span class="sw-chip">13 chats saved</span>
                </div>
                <div class="sw-body">
                    <div class="sw-company">
                        <span class="sw-company-avatar"><i data-lucide="building-2"></i></span>
                        <div><strong>TabarakAllah Properties</strong><small>5 chat links · 2 favorites</small></div>
                        <span class="sw-count">5</span>
                    </div>
                    <div class="sw-chat">
                        <span class="platform-tile platform-tile-sm tone-chatgpt"><i data-lucide="bot"></i></span>
                        <span class="sw-chat-name">Content Creation</span>
                        <span class="sw-star"><i data-lucide="star"></i></span>
                        <span class="sw-open">Open <i data-lucide="arrow-up-right"></i></span>
                    </div>
                    <div class="sw-chat">
                        <span class="platform-tile platform-tile-sm tone-gemini"><i data-lucide="gem"></i></span>
                        <span class="sw-chat-name">SEO &amp; Marketing</span>
                        <span class="sw-star"><i data-lucide="star"></i></span>
                        <span class="sw-open">Open <i data-lucide="arrow-up-right"></i></span>
                    </div>
                    <div class="sw-chat">
                        <span class="platform-tile platform-tile-sm tone-custom"><i data-lucide="link-2"></i></span>
                        <span class="sw-chat-name">General Business Assistant</span>
                        <span class="sw-open">Open <i data-lucide="arrow-up-right"></i></span>
                    </div>
                </div>
            </div>

            <span class="float-card float-card-blue">
                <span class="float-icon"><i data-lucide="star"></i></span>
                <span><strong>5 favorites</strong><small>Pinned for quick access</small></span>
            </span>
            <span class="float-card float-card-red">
                <span class="float-icon"><i data-lucide="building-2"></i></span>
                <span><strong>3 companies</strong><small>One calm workspace</small></span>
            </span>
        </div>
    </section>

    <!-- Sign in -->
    <section class="login-panel">
        <div class="login-card">
            <div class="login-card-head">
                <div class="login-card-mobile-brand">
                    <img src="<?= e(site_url('assets/img/logo.svg')) ?>" alt="" width="46" height="46">
                    <span>Prompt<span>Vault</span></span>
                </div>
                <span class="login-kicker">Welcome back</span>
                <h2>Sign in to your workspace</h2>
                <p>Your AI conversations are waiting for you.</p>
            </div>

            <?php if ($loggedOut && !$errors): ?>
                <div class="form-banner form-banner-success" role="status">
                    <i data-lucide="circle-check"></i>
                    <span>You have been signed out securely. See you soon!</span>
                </div>
            <?php endif; ?>

            <?php foreach ($errors as $error): ?>
                <div class="form-banner form-banner-error login-error" role="alert">
                    <i data-lucide="circle-alert"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(site_url($loginAction)) ?>" id="loginForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

                <div class="login-field">
                    <label class="form-label" for="username">Username</label>
                    <div class="input-with-icon">
                        <i data-lucide="user-round"></i>
                        <input type="text" class="form-control form-control-lg" id="username" name="username" value="<?= e($username) ?>" placeholder="Enter your username" autocomplete="username" autocapitalize="none" spellcheck="false" required<?= $username === '' ? ' autofocus' : '' ?>>
                    </div>
                </div>

                <div class="login-field">
                    <div class="label-row">
                        <label class="form-label" for="password">Password</label>
                        <button type="button" class="text-link-btn" data-toggle-password="#password" aria-label="Show password" aria-pressed="false">
                            <i data-lucide="eye"></i><span>Show</span>
                        </button>
                    </div>
                    <div class="input-with-icon">
                        <i data-lucide="lock-keyhole"></i>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required<?= $username !== '' ? ' autofocus' : '' ?>>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-check">
                        <input type="checkbox" name="remember" value="1"<?= $remember ? ' checked' : '' ?>>
                        <span class="check-box"><i data-lucide="check"></i></span>
                        <span>Remember me for 30 days</span>
                    </label>
                    <span class="login-secure-note"><i data-lucide="shield-check"></i> Encrypted session</span>
                </div>

                <button type="submit" class="btn-login" id="loginSubmit">
                    <span>Sign in</span>
                    <i data-lucide="arrow-right"></i>
                </button>
            </form>

            <?php if ($demoAccounts): ?>
                <div class="demo-login" id="demoLogin">
                    <div class="demo-head">
                        <span><i data-lucide="sparkles"></i> Demo accounts</span>
                        <small>Click a card to fill the form</small>
                    </div>
                    <div class="demo-grid">
                        <?php foreach ($demoAccounts as $account):
                            $accent = in_array($account['color'] ?? '', ['blue', 'red'], true) ? $account['color'] : 'blue';
                        ?>
                            <button type="button"
                                    class="demo-card"
                                    data-demo-card
                                    data-demo-username="<?= e($account['username']) ?>"
                                    data-demo-password="<?= e($account['password']) ?>"
                                    aria-label="Fill demo credentials for <?= e($account['label']) ?>">
                                <span class="demo-icon tone-<?= e($accent) ?>"><i data-lucide="<?= e($account['icon']) ?>"></i></span>
                                <span class="demo-text">
                                    <strong><?= e($account['label']) ?></strong>
                                    <span class="demo-creds"><code><?= e($account['username']) ?></code><span class="demo-dot"></span><code><?= e($account['password']) ?></code></span>
                                    <small><?= e($account['role']) ?></small>
                                </span>
                                <span class="demo-use">Use <i data-lucide="corner-down-left"></i></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <p class="login-footnote">
                <i data-lucide="shield-check"></i>
                Protected with secure sessions, CSRF tokens and hashed passwords.
            </p>
        </div>
    </section>
</main>

<footer class="login-footer">
    © <?= date('Y') ?> PromptVault · AI Prompt Manager
</footer>

<script src="<?= e(site_url('assets/vendor/lucide/lucide.min.js')) ?>"></script>
<script src="<?= e(site_url('assets/js/login.js')) ?>"></script>
</body>
</html>
