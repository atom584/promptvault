<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$sitePage = 'features';
$siteTitle = 'Features · PromptVault';
$siteDesc = 'Company workspaces, projects, automatic prompts, favorites, instant search, custom ordering and separate client and admin dashboards.';
$plans = subscription_plans();

require __DIR__ . '/includes/site_header.php';
?>
<main id="main-content">

    <section class="page-hero">
        <div class="site-container page-hero-inner">
            <span class="site-kicker"><i data-lucide="layout-grid"></i> Features</span>
            <h1>Built to keep your AI conversations usable</h1>
            <p>PromptVault does a few things exceptionally well: it organizes every chat link, launches it with the right prompt already copied, and stays out of your way.</p>
            <div class="hero-actions">
                <a class="p-btn p-btn-primary" href="<?= e(site_url('pricing.php')) ?>">See pricing <i data-lucide="arrow-right"></i></a>
                <a class="p-btn p-btn-ghost" href="<?= e(site_url('login.php')) ?>">Client login</a>
            </div>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <div class="detail-block reveal">
                <div class="detail-grid">
                    <div class="detail-copy">
                        <span class="site-kicker"><i data-lucide="building-2"></i> Organize</span>
                        <h2>Company → Project → Chat</h2>
                        <p>Structure your AI work the way your business actually runs. Every company holds its own projects, and every project holds its saved chat links.</p>
                        <p>The sidebar lists your companies with live chat counts. Click a company to see only its conversations, or expand the dropdown to jump straight into a project.</p>
                    </div>
                    <div class="detail-list">
                        <div class="detail-item">
                            <span class="detail-item-icon fi-blue"><i data-lucide="building-2"></i></span>
                            <div><strong>Company profiles</strong><span>Custom icon, colour or uploaded logo for each workspace.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-green"><i data-lucide="folder-kanban"></i></span>
                            <div><strong>Projects</strong><span>Group chats under a project; add new projects right from the filter bar.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-gold"><i data-lucide="star"></i></span>
                            <div><strong>Favorites</strong><span>Star priority conversations and reach them from a dedicated view.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-red"><i data-lucide="grip-vertical"></i></span>
                            <div><strong>Custom order</strong><span>Drag handles reorder companies and chat rows exactly how you like.</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-block reveal">
                <div class="detail-grid">
                    <div class="detail-copy">
                        <span class="site-kicker site-kicker-green"><i data-lucide="sparkles"></i> Save &amp; launch</span>
                        <h2>A ready prompt every time you open a chat</h2>
                        <p>Each saved chat generates a short assistant prompt from its name and description. Click the chat name or the Open button and PromptVault copies that prompt to your clipboard while opening the conversation in a new tab.</p>
                        <p>A small confirmation sheet appears with the copied prompt, so you can paste it right away or copy it again.</p>
                    </div>
                    <div class="detail-list" id="platforms">
                        <div class="detail-item">
                            <span class="detail-item-icon fi-green"><i data-lucide="bot"></i></span>
                            <div><strong>ChatGPT links</strong><span>Save any chatgpt.com conversation, custom GPT or shared chat.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-blue"><i data-lucide="gem"></i></span>
                            <div><strong>Gemini links</strong><span>Keep your Google Gemini conversations beside the rest.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-red"><i data-lucide="link-2"></i></span>
                            <div><strong>Custom AI tools</strong><span>Claude, Perplexity, Copilot — name the platform and save the URL.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-gold"><i data-lucide="clipboard-check"></i></span>
                            <div><strong>One-click copy</strong><span>Copy any chat link, or the generated prompt, again whenever needed.</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-block reveal">
                <div class="detail-grid">
                    <div class="detail-copy">
                        <span class="site-kicker site-kicker-gold"><i data-lucide="search"></i> Find anything fast</span>
                        <h2>Search, filter and sort without digging</h2>
                        <p>The command palette opens with <strong>Ctrl K</strong> and searches across chat names, descriptions, URLs, companies and projects. Narrow a long list with company, project and platform filters, then sort it the way you think.</p>
                    </div>
                    <div class="detail-list">
                        <div class="detail-item">
                            <span class="detail-item-icon fi-blue"><i data-lucide="search"></i></span>
                            <div><strong>Instant search</strong><span>Ctrl K palette jumps straight to any saved chat.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-green"><i data-lucide="list-filter"></i></span>
                            <div><strong>Filter bar</strong><span>Company, project, platform and favorites in one compact row.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-gold"><i data-lucide="arrow-up-down"></i></span>
                            <div><strong>Flexible sorting</strong><span>Custom order, newest, oldest, name A–Z or company A–Z.</span></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-icon fi-red"><i data-lucide="rows-3"></i></span>
                            <div><strong>Paged rows</strong><span>Dense, scannable rows keep big libraries manageable.</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="site-section site-section-alt">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker"><i data-lucide="users-round"></i> Roles &amp; access</span>
                <h2>Separate logins for clients and administrators</h2>
                <p>Two portals, two dashboards, one shared workspace — each role only sees what it should.</p>
            </div>

            <div class="split-grid">
                <article class="split-card reveal">
                    <span class="split-badge"><i data-lucide="pen-line"></i> Client portal</span>
                    <h3>Client login &amp; workspace dashboard</h3>
                    <p>Clients sign in at <strong>login.php</strong> to reach their own prompt workspace.</p>
                    <ul class="check-list">
                        <li><i data-lucide="circle-check"></i> Compact list dashboard with filter bar and pagination</li>
                        <li><i data-lucide="circle-check"></i> Company dropdown in the sidebar with drag-handle ordering</li>
                        <li><i data-lucide="circle-check"></i> Add, edit, delete and favorite chat links</li>
                        <li><i data-lucide="circle-check"></i> Prompt auto-copied when a chat opens</li>
                        <li><i data-lucide="circle-check"></i> Plan, renewal date and status shown in the dashboard</li>
                    </ul>
                </article>

                <article class="split-card is-admin reveal">
                    <span class="split-badge"><i data-lucide="shield-check"></i> Admin portal</span>
                    <h3>Admin login &amp; client console</h3>
                    <p>Administrators sign in at <strong>admin-login.php</strong> to run the subscription side.</p>
                    <ul class="check-list">
                        <li><i data-lucide="circle-check"></i> Client list with plan chips and status pills</li>
                        <li><i data-lucide="circle-check"></i> Add or edit clients: name, username, email, password</li>
                        <li><i data-lucide="circle-check"></i> Set plan, status and renewal date</li>
                        <li><i data-lucide="circle-check"></i> Suspend or reactivate a client in one click</li>
                        <li><i data-lucide="circle-check"></i> Subscription totals: active, trial, suspended, expired</li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    <section class="site-section">
        <div class="site-container">
            <div class="site-head reveal">
                <span class="site-kicker site-kicker-green"><i data-lucide="shield-check"></i> Security &amp; access control</span>
                <h2>Safe by default</h2>
                <p>PromptVault is built with the boring-but-important protections so your workspace stays yours.</p>
            </div>
            <div class="feature-grid">
                <article class="feature-card reveal">
                    <span class="feature-icon fi-blue"><i data-lucide="lock-keyhole"></i></span>
                    <h3>Hashed passwords</h3>
                    <p>Passwords are stored with modern one-way hashing and rehashed automatically when needed.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-green"><i data-lucide="shield-alert"></i></span>
                    <h3>Brute-force lockout</h3>
                    <p>Repeated failed sign-ins temporarily lock the account and IP for ten minutes.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-gold"><i data-lucide="key-round"></i></span>
                    <h3>Remember-me tokens</h3>
                    <p>Optional 30-day sessions use single-use tokens that rotate on every visit.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-red"><i data-lucide="user-x"></i></span>
                    <h3>Subscription gate</h3>
                    <p>Suspended or expired clients are blocked at sign-in — and signed out if their access lapses mid-session.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-blue"><i data-lucide="door-closed"></i></span>
                    <h3>Role-checked portals</h3>
                    <p>Client credentials are refused on the admin page and vice versa, so each role lands on the right dashboard.</p>
                </article>
                <article class="feature-card reveal">
                    <span class="feature-icon fi-green"><i data-lucide="file-check-2"></i></span>
                    <h3>CSRF protection</h3>
                    <p>Every form and API action is protected with per-session tokens.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="site-section site-section-tight">
        <div class="site-container">
            <div class="cta-band reveal">
                <div>
                    <h2>See PromptVault with your own chats</h2>
                    <p>Pick a plan and the administrator will set up your client workspace.</p>
                </div>
                <div class="cta-actions">
                    <a class="p-btn p-btn-light p-btn-lg" href="<?= e(site_url('pricing.php')) ?>">View pricing</a>
                    <a class="p-btn p-btn-outline-light p-btn-lg" href="<?= e(site_url('contact.php')) ?>">Contact us</a>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
