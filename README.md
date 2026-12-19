# PromptVault — AI Prompt Manager

A modern, responsive dashboard for keeping every company's AI conversation links (ChatGPT, Gemini and custom platforms) organized in one place.

Built with **PHP 8.3**, **MySQL 8**, **Bootstrap 5.3** and **Lucide** icons. All frontend assets are bundled locally (no CDN needed at runtime).

## Features

- **Secure sign-in** — username/password login, show/hide password, remember me (30 days), login throttling, session hardening, CSRF protection. Dark / Light / System theme toggle.
- **Demo quick-fill cards** — click a card on the login page to fill the username and password automatically. Disable in production (see below).
- **Dashboard overview** — totals for companies, chats, ChatGPT links, Gemini links and favorites, platform mix chart, recently added chats, company cards with expandable chat lists and quick actions.
- **Sidebar** — collapsible on desktop, slide-in drawer on mobile, every company expands to show its chats, remembered between visits.
- **Company management** — add, edit, delete; optional logo upload (PNG, JPG, WEBP, GIF ≤ 2 MB) or colored icon tile, optional description.
- **AI chat link management** — name, platform (ChatGPT / Gemini / Custom), URL, description, company, favorite flag. Add, edit, delete, copy URL, open in a new tab, search, filter by company / platform / favorites / recently added, sort and paginate.
- **Command-palette search** — press `Ctrl/⌘ + K` (or `/`) anywhere to search chats and open a link in a new tab with the keyboard.
- **Settings** — update profile, change password, choose theme.
- **Dark & light themes** with no flash of incorrect theme.

## Requirements

- PHP 8.1+ with `pdo_mysql`, `fileinfo`, `session`
- MySQL 8 (or MariaDB 10.5+)
- Apache/Nginx or PHP's built-in server

## Installation

1. Copy the project to your web root (for Laragon: `C:\laragon\www\Prompt Manger`).
2. Configure the database if the defaults don't match. Either edit `config/config.php` or copy `config/config.local.example.php` to `config/config.local.php` and uncomment the values you need.
3. Create the database, tables, demo accounts and sample data:

   ```bash
   php database/install.php --fresh
   ```

   `--fresh` drops and recreates the app database; omit it for a non-destructive run (creates tables/users/seed only when missing).

4. Open the app:
   - Laragon: `http://localhost/Prompt%20Manger/`
   - Built-in server: `php -S 127.0.0.1:8000 -t .` then `http://127.0.0.1:8000/`
   - One-click preview: double-click `preview.cmd` — it starts a hidden PHP server on `127.0.0.1:8099` if needed and opens the app in Chrome. `scripts/serve-hidden.vbs` starts just the server (a shortcut to it is placed in the Windows Startup folder so the preview URL is always ready after login).

## Demo accounts

| Role              | Username  | Password      |
| ----------------- | --------- | ------------- |
| Administrator     | `admin`   | `Admin@123`   |
| Content Manager   | `manager` | `Manager@123` |

Sample data seeded: **TabarakAllah Properties** (5 chats), **Atom Web Services** (5 chats), **Fumaha Properties** (3 chats).

## Configuration

Defaults live in `config/config.php`. Environment variables (or `config/config.local.php`) override them:

| Setting                   | Env var                   | Default         |
| ------------------------- | ------------------------- | --------------- |
| Environment               | `APP_ENV`                 | `local`         |
| Public URL                | `APP_URL`                 | auto            |
| Database host / port      | `DB_HOST` / `DB_PORT`     | `127.0.0.1` / `3306` |
| Database name             | `DB_NAME`                 | `prompt_manager` |
| Database user / password  | `DB_USER` / `DB_PASS`     | `root` / (empty) |
| Demo quick-fill cards     | `SHOW_DEMO_CREDENTIALS`   | on unless `APP_ENV=production` |

### Disabling demo credentials in production

Set `APP_ENV=production` (or `SHOW_DEMO_CREDENTIALS=false`) in the environment or in `config/config.local.php`:

```php
return [
    'app_env' => 'production',
    'show_demo_credentials' => false,
];
```

The login page then hides the demo quick-fill cards and credential hints. **Change the seeded account passwords before going live** (Settings → Security).

### Uploads

Company logos are stored in `uploads/logos/`. Make sure that folder is writable by the web server. Uploads are validated as real images, limited to 2 MB / 5000×5000 px, and the bundled `uploads/.htaccess` blocks script execution inside the folder.

## Project structure

```
index.php              Front controller: auth guard, routing (dashboard/companies/chats/settings), shared view data
login.php / logout.php Authentication pages
api.php                JSON API (CSRF protected): companies, chats, favorites, search, profile, password
config/                App + DB configuration and local override example
database/              schema.sql and CLI installer/seeder
includes/              bootstrap, db, auth/session, helpers, repository, layout header/footer
pages/                 Dashboard, companies, chats, settings views + company card partial
assets/css/            style.css (app + themes + responsive), login.css
assets/js/             app.js (dashboard interactions), login.js
assets/img/logo.svg    PromptVault logo (red, white & blue)
assets/vendor/         Bootstrap 5.3.3, Lucide 0.468.0
uploads/logos/         Uploaded company logos
```

## Security notes

- PDO prepared statements everywhere; output escaped with `e()`.
- CSRF token required on every state-changing request (forms and `X-CSRF-Token` API header).
- Passwords hashed with `PASSWORD_DEFAULT`; session IDs regenerated on login; cookies are `HttpOnly` and `SameSite=Lax`.
- Login throttling after repeated failed attempts.
- Uploads checked with `getimagesize` + `finfo` and stored with generated names.
