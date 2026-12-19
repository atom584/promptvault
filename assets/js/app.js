(function () {
    'use strict';

    var APP = window.PROMPT_APP || {};
    var bootstrap = window.bootstrap || null;
    var body = document.body;

    var THEME_KEY = 'pv-theme';
    var FLASH_KEY = 'pv-flash';
    var SIDEBAR_KEY = 'pv-sidebar-collapsed';
    var SIDEBAR_COMPANIES_KEY = 'pv-sidebar-companies';
    var MAX_LOGO_BYTES = 2 * 1024 * 1024;

    /* ------------------------------------------------------------------
     * Small helpers
     * ------------------------------------------------------------------ */

    function $(selector, root) {
        return (root || document).querySelector(selector);
    }

    function $$(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function storageGet(key) {
        try { return window.localStorage.getItem(key); } catch (e) { return null; }
    }

    function storageSet(key, value) {
        try { window.localStorage.setItem(key, value); } catch (e) { /* unavailable */ }
    }

    function sessionGet(key) {
        try { return window.sessionStorage.getItem(key); } catch (e) { return null; }
    }

    function sessionSet(key, value) {
        try { window.sessionStorage.setItem(key, value); } catch (e) { /* unavailable */ }
    }

    function sessionRemove(key) {
        try { window.sessionStorage.removeItem(key); } catch (e) { /* unavailable */ }
    }

    function toPascal(name) {
        return String(name).split('-').map(function (part) {
            return part.charAt(0).toUpperCase() + part.slice(1);
        }).join('');
    }

    function hydrateIcons(root) {
        if (!root || !window.lucide || typeof window.lucide.createElement !== 'function') {
            return;
        }
        var icons = window.lucide.icons || {};
        $$('i[data-lucide]', root).forEach(function (el) {
            var name = el.getAttribute('data-lucide');
            if (!name) {
                return;
            }
            var node = icons[toPascal(name)] || icons[name];
            if (!node) {
                return;
            }
            var svg;
            try {
                svg = window.lucide.createElement(node);
            } catch (e) {
                return;
            }
            Array.prototype.forEach.call(el.attributes, function (attr) {
                if (attr.name === 'data-lucide') {
                    return;
                }
                if (attr.name === 'class') {
                    var extra = attr.value.trim();
                    if (extra) {
                        svg.setAttribute('class', ((svg.getAttribute('class') || '') + ' ' + extra).trim());
                    }
                    return;
                }
                svg.setAttribute(attr.name, attr.value);
            });
            if (el.parentNode) {
                el.parentNode.replaceChild(svg, el);
            }
        });
    }

    function swapIcon(container, iconName) {
        if (!container) {
            return;
        }
        var current = container.querySelector('svg, [data-lucide]');
        if (!current) {
            return;
        }
        var replacement = document.createElement('i');
        replacement.setAttribute('data-lucide', iconName);
        current.replaceWith(replacement);
        hydrateIcons(container);
    }

    function setLoading(btn, loading, loadingText) {
        if (!btn) {
            return;
        }
        var label = btn.querySelector('span');
        if (loading) {
            if (label && !btn.dataset.idleLabel) {
                btn.dataset.idleLabel = label.textContent;
            }
            if (label && loadingText) {
                label.textContent = loadingText;
            }
            btn.classList.add('is-loading');
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
        } else {
            if (label && btn.dataset.idleLabel) {
                label.textContent = btn.dataset.idleLabel;
                delete btn.dataset.idleLabel;
            }
            btn.classList.remove('is-loading');
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
        }
    }

    /* ------------------------------------------------------------------
     * Toasts + flashes
     * ------------------------------------------------------------------ */

    var toastIcons = { success: 'circle-check', error: 'circle-alert', info: 'info' };

    function toast(message, type) {
        if (!message) {
            return;
        }
        type = toastIcons[type] ? type : 'info';
        var container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        var el = document.createElement('div');
        el.className = 'pv-toast ' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');

        var iconWrap = document.createElement('span');
        iconWrap.className = 'pv-toast-icon';
        var icon = document.createElement('i');
        icon.setAttribute('data-lucide', toastIcons[type]);
        iconWrap.appendChild(icon);

        var msg = document.createElement('span');
        msg.className = 'pv-toast-msg';
        msg.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'pv-toast-close';
        close.setAttribute('aria-label', 'Dismiss notification');
        var closeIcon = document.createElement('i');
        closeIcon.setAttribute('data-lucide', 'x');
        close.appendChild(closeIcon);

        el.appendChild(iconWrap);
        el.appendChild(msg);
        el.appendChild(close);
        container.appendChild(el);
        hydrateIcons(el);

        var removed = false;
        var remove = function () {
            if (removed) {
                return;
            }
            removed = true;
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        };
        close.addEventListener('click', remove);
        window.setTimeout(remove, type === 'error' ? 5600 : 4200);
    }

    function queueFlash(message, type) {
        sessionSet(FLASH_KEY, JSON.stringify({ message: String(message || ''), type: type || 'success' }));
    }

    function consumeFlashes() {
        var list = [];
        var stored = sessionGet(FLASH_KEY);
        if (stored) {
            sessionRemove(FLASH_KEY);
            try {
                var parsed = JSON.parse(stored);
                if (parsed && parsed.message) {
                    list.push(parsed);
                }
            } catch (e) { /* ignore */ }
        }
        if (Array.isArray(APP.flashes)) {
            APP.flashes.forEach(function (item) {
                if (item && item.message) {
                    list.push({ message: String(item.message), type: item.type || 'success' });
                }
            });
        }
        list.forEach(function (item, index) {
            window.setTimeout(function () {
                toast(item.message, item.type);
            }, 160 + index * 180);
        });
    }

    /* ------------------------------------------------------------------
     * API client
     * ------------------------------------------------------------------ */

    var csrf = APP.csrf || (function () {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    })();

    function ApiError(message, status, errors) {
        this.name = 'ApiError';
        this.message = message;
        this.status = status || 0;
        this.errors = errors || {};
    }
    ApiError.prototype = Object.create(Error.prototype);
    ApiError.prototype.constructor = ApiError;

    function api(action, options) {
        options = options || {};
        var method = options.method || (options.body ? 'POST' : 'GET');
        var url;
        try {
            url = new URL(APP.api || 'api.php', window.location.href);
        } catch (e) {
            url = new URL('api.php', window.location.href);
        }
        url.searchParams.set('action', action);
        if (options.params) {
            Object.keys(options.params).forEach(function (key) {
                var value = options.params[key];
                if (value !== undefined && value !== null && value !== '') {
                    url.searchParams.set(key, String(value));
                }
            });
        }

        var init = {
            method: method,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        };

        if (method === 'POST') {
            init.headers['X-CSRF-Token'] = csrf;
            if (options.body instanceof FormData) {
                init.body = options.body;
            } else {
                var fd = new URLSearchParams();
                var data = options.body || {};
                Object.keys(data).forEach(function (key) {
                    fd.append(key, data[key] === undefined || data[key] === null ? '' : String(data[key]));
                });
                init.body = fd.toString();
                init.headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
            }
        }

        return fetch(url.toString(), init).then(function (response) {
            return response.json().catch(function () {
                throw new ApiError('Unexpected server response. Please try again.', response.status);
            }).then(function (data) {
                if (!response.ok || !data || data.ok !== true) {
                    var err = new ApiError(
                        (data && data.error) || 'Something went wrong. Please try again.',
                        response.status,
                        data && data.errors ? data.errors : {}
                    );
                    throw err;
                }
                return data;
            });
        }, function () {
            throw new ApiError('Network error. Check your connection and try again.', 0);
        });
    }

    var redirectingToLogin = false;

    function handleApiError(err, form, banner) {
        err = err || {};
        if (err.status === 401) {
            if (!redirectingToLogin) {
                redirectingToLogin = true;
                toast(err.message || 'Your session expired. Redirecting to sign in…', 'error');
                window.setTimeout(function () {
                    window.location.href = APP.loginUrl || 'login.php';
                }, 1000);
            }
            return;
        }
        if (banner) {
            var span = banner.querySelector('span');
            if (span) {
                span.textContent = err.message || 'Something went wrong. Please try again.';
            }
            banner.classList.remove('d-none');
        }
        if (form && err.errors && Object.keys(err.errors).length) {
            showFieldErrors(form, err.errors);
            focusFirstError(form, err.errors);
        }
        if (!form || !err.errors || !Object.keys(err.errors).length) {
            toast(err.message || 'Something went wrong. Please try again.', 'error');
        }
    }

    /* ------------------------------------------------------------------
     * Form error helpers
     * ------------------------------------------------------------------ */

    function fieldFeedback(form, fieldName) {
        return form ? form.querySelector('[data-error-for="' + fieldName + '"]') : null;
    }

    function clearFieldErrors(form) {
        if (!form) {
            return;
        }
        $$('.is-invalid', form).forEach(function (el) { el.classList.remove('is-invalid'); });
        $$('[data-error-for]', form).forEach(function (el) {
            el.textContent = '';
            if (el.getAttribute('data-error-for') !== 'logo') {
                el.classList.remove('d-block');
            }
        });
    }

    function showFieldErrors(form, errors) {
        if (!form || !errors) {
            return;
        }
        Object.keys(errors).forEach(function (field) {
            var message = errors[field];
            var feedback = fieldFeedback(form, field);
            if (feedback) {
                feedback.textContent = message;
                feedback.classList.add('d-block');
            }
            var input = form.querySelector('[name="' + field + '"]');
            if (input) {
                input.classList.add('is-invalid');
            }
        });
    }

    function focusFirstError(form, errors) {
        if (!form || !errors) {
            return;
        }
        var order = Object.keys(errors);
        for (var i = 0; i < order.length; i++) {
            var input = form.querySelector('[name="' + order[i] + '"]');
            if (input && input.type !== 'radio' && input.type !== 'hidden' && !input.disabled) {
                input.focus({ preventScroll: false });
                return;
            }
        }
    }

    function bindErrorClearing(form, banner) {
        if (!form) {
            return;
        }
        var clearOne = function (target) {
            if (!target || !target.name) {
                return;
            }
            target.classList.remove('is-invalid');
            var feedback = fieldFeedback(form, target.name);
            if (feedback) {
                feedback.textContent = '';
                if (target.name !== 'logo') {
                    feedback.classList.remove('d-block');
                }
            }
            if (banner) {
                banner.classList.add('d-none');
            }
        };
        form.addEventListener('input', function (e) { clearOne(e.target); });
        form.addEventListener('change', function (e) {
            if (e.target && e.target.type === 'radio' && e.target.name) {
                $$('[name="' + e.target.name + '"]', form).forEach(function (el) { el.classList.remove('is-invalid'); });
                var feedback = fieldFeedback(form, e.target.name);
                if (feedback) {
                    feedback.textContent = '';
                    feedback.classList.remove('d-block');
                }
                if (banner) {
                    banner.classList.add('d-none');
                }
                return;
            }
            clearOne(e.target);
        });
    }

    function resetBanner(banner) {
        if (banner) {
            banner.classList.add('d-none');
            var span = banner.querySelector('span');
            if (span) {
                span.textContent = '';
            }
        }
    }

    function showBanner(banner, message) {
        if (!banner) {
            return;
        }
        var span = banner.querySelector('span');
        if (span) {
            span.textContent = message;
        }
        banner.classList.remove('d-none');
    }

    /* ------------------------------------------------------------------
     * Theme (light / dark / system)
     * ------------------------------------------------------------------ */

    function resolveTheme(pref) {
        if (pref === 'system') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return pref === 'dark' ? 'dark' : 'light';
    }

    function themePreference() {
        var pref = storageGet(THEME_KEY) || 'light';
        return (pref === 'dark' || pref === 'system') ? pref : 'light';
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        var isDark = theme === 'dark';
        $$('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
            btn.setAttribute('title', isDark ? 'Switch to light theme' : 'Switch to dark theme');
        });
    }

    function syncThemeOptions() {
        var pref = themePreference();
        $$('input[name="theme_preference"]').forEach(function (input) {
            input.checked = input.value === pref;
            var option = input.closest('.theme-option');
            if (option) {
                option.classList.toggle('is-selected', input.checked);
            }
        });
    }

    function initTheme() {
        applyTheme(resolveTheme(themePreference()));
        syncThemeOptions();

        $$('[data-theme-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                storageSet(THEME_KEY, next);
                applyTheme(next);
                syncThemeOptions();
            });
        });

        $$('input[name="theme_preference"]').forEach(function (input) {
            input.addEventListener('change', function () {
                if (!input.checked) {
                    return;
                }
                var pref = input.value === 'dark' || input.value === 'system' ? input.value : 'light';
                storageSet(THEME_KEY, pref);
                applyTheme(resolveTheme(pref));
                syncThemeOptions();
            });
        });

        var media = window.matchMedia('(prefers-color-scheme: dark)');
        var onSystemChange = function () {
            if (themePreference() === 'system') {
                applyTheme(resolveTheme('system'));
            }
        };
        if (typeof media.addEventListener === 'function') {
            media.addEventListener('change', onSystemChange);
        }
    }

    /* ------------------------------------------------------------------
     * Password visibility toggles
     * ------------------------------------------------------------------ */

    function setPasswordVisibility(btn, input, visible) {
        input.type = visible ? 'text' : 'password';
        btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
        var baseLabel = btn.getAttribute('data-pw-label');
        if (!baseLabel) {
            baseLabel = btn.getAttribute('aria-label') || 'Toggle password visibility';
            btn.setAttribute('data-pw-label', baseLabel);
        }
        var nextLabel = baseLabel.replace(/^Show/i, 'Hide');
        if (!/^Hide/i.test(nextLabel)) {
            nextLabel = visible ? 'Hide password' : 'Show password';
        }
        btn.setAttribute('aria-label', visible ? baseLabel.replace(/^Show/i, 'Hide') : baseLabel);
        swapIcon(btn, visible ? 'eye-off' : 'eye');
    }

    function initPasswordToggles() {
        $$('[data-toggle-password]').forEach(function (btn) {
            if (btn.dataset.pwBound === '1') {
                return;
            }
            var input = document.querySelector(btn.getAttribute('data-toggle-password') || '');
            if (!input) {
                return;
            }
            btn.dataset.pwBound = '1';
            btn.setAttribute('aria-pressed', input.type === 'text' ? 'true' : 'false');
            btn.setAttribute('data-pw-label', btn.getAttribute('aria-label') || 'Show password');
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                setPasswordVisibility(btn, input, show);
                input.focus({ preventScroll: true });
            });
        });
    }

    function resetPasswordToggles(scope) {
        $$('[data-toggle-password]', scope || document).forEach(function (btn) {
            var input = document.querySelector(btn.getAttribute('data-toggle-password') || '');
            if (input) {
                input.type = 'password';
            }
            btn.setAttribute('aria-pressed', 'false');
            var baseLabel = btn.getAttribute('data-pw-label');
            if (baseLabel) {
                btn.setAttribute('aria-label', baseLabel);
            }
            swapIcon(btn, 'eye');
        });
    }

    /* ------------------------------------------------------------------
     * Sidebar (drawer, collapse, company accordions)
     * ------------------------------------------------------------------ */

    function initSidebar() {
        var sidebar = document.getElementById('sidebar');
        var menuBtn = $('[data-sidebar-open]');
        var collapseBtn = $('[data-sidebar-collapse]');

        function isMobile() {
            return window.matchMedia('(max-width: 991.98px)').matches;
        }

        function openSidebar() {
            body.classList.add('sidebar-open');
            if (menuBtn) {
                menuBtn.setAttribute('aria-expanded', 'true');
            }
            var closeBtn = sidebar ? sidebar.querySelector('.sidebar-close-btn') : null;
            if (closeBtn) {
                closeBtn.focus({ preventScroll: true });
            }
        }

        function closeSidebar(returnFocus) {
            if (!body.classList.contains('sidebar-open')) {
                return;
            }
            body.classList.remove('sidebar-open');
            if (menuBtn) {
                menuBtn.setAttribute('aria-expanded', 'false');
            }
            if (returnFocus && menuBtn && isMobile()) {
                menuBtn.focus({ preventScroll: true });
            }
        }

        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-sidebar-open]')) {
                openSidebar();
                return;
            }
            var closer = e.target.closest('[data-sidebar-close]');
            if (closer) {
                closeSidebar(true);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && body.classList.contains('sidebar-open')) {
                closeSidebar(true);
            }
        });

        if (sidebar) {
            sidebar.addEventListener('click', function (e) {
                if (!isMobile()) {
                    return;
                }
                if (e.target.closest('a[href], [data-bs-toggle="modal"]')) {
                    closeSidebar(false);
                }
            });
        }

        window.addEventListener('resize', function () {
            if (!isMobile() && body.classList.contains('sidebar-open')) {
                closeSidebar(false);
            }
        });

        function applyCollapsed(collapsed, persist) {
            body.classList.toggle('sidebar-collapsed', collapsed);
            if (collapseBtn) {
                collapseBtn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
                collapseBtn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
                collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            }
            if (persist) {
                storageSet(SIDEBAR_KEY, collapsed ? '1' : '0');
            }
        }

        applyCollapsed(storageGet(SIDEBAR_KEY) === '1', false);

        if (collapseBtn) {
            collapseBtn.addEventListener('click', function () {
                applyCollapsed(!body.classList.contains('sidebar-collapsed'), true);
            });
        }

        // Company accordions
        var root = document.getElementById('sidebarCompanies');
        if (!root) {
            return;
        }
        var items = $$('.side-company', root);
        var storedIds = null;
        try {
            var raw = storageGet(SIDEBAR_COMPANIES_KEY);
            if (raw !== null) {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    storedIds = parsed.map(String);
                }
            }
        } catch (e) { storedIds = null; }

        var openIds = {};
        if (storedIds) {
            storedIds.forEach(function (id) { openIds[id] = true; });
        }
        items.forEach(function (item) {
            var id = String(item.getAttribute('data-company-id') || '');
            if (item.classList.contains('is-open')) {
                openIds[id] = true;
            }
        });

        function persistOpen() {
            var ids = [];
            items.forEach(function (item) {
                if (item.classList.contains('is-open')) {
                    ids.push(String(item.getAttribute('data-company-id') || ''));
                }
            });
            storageSet(SIDEBAR_COMPANIES_KEY, JSON.stringify(ids));
        }

        items.forEach(function (item) {
            var id = String(item.getAttribute('data-company-id') || '');
            var isOpen = !!openIds[id];
            item.classList.toggle('is-open', isOpen);
            var toggle = $('[data-company-toggle]', item);
            if (toggle) {
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
        });

        root.addEventListener('click', function (e) {
            var toggle = e.target.closest('[data-company-toggle]');
            if (!toggle) {
                return;
            }
            var item = toggle.closest('.side-company');
            if (!item) {
                return;
            }
            var isOpen = item.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            persistOpen();
        });
    }

    /* ------------------------------------------------------------------
     * Company card expand/collapse
     * ------------------------------------------------------------------ */

    function initCompanyCards() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-company-expand]');
            if (!btn) {
                return;
            }
            var card = btn.closest('.company-card');
            if (!card) {
                return;
            }
            var open = card.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            var label = btn.querySelector('.company-toggle-label');
            if (label) {
                label.textContent = open ? 'Hide chat links' : 'Show chat links';
            }
        });
    }

    /* ------------------------------------------------------------------
     * Copy URL
     * ------------------------------------------------------------------ */

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).then(function () { return true; }, function () { return legacyCopy(text); });
        }
        return Promise.resolve(legacyCopy(text));
    }

    function legacyCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-1000px';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        ta.setSelectionRange(0, ta.value.length);
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        ta.remove();
        return ok;
    }

    function initCopyButtons() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-copy-url]');
            if (!btn) {
                return;
            }
            e.preventDefault();
            var url = btn.getAttribute('data-url') || '';
            if (!url) {
                return;
            }
            copyText(url).then(function (ok) {
                if (ok) {
                    toast('Link copied to clipboard.', 'success');
                    if (btn.dataset.copyBusy !== '1') {
                        btn.dataset.copyBusy = '1';
                        swapIcon(btn, 'check');
                        window.setTimeout(function () {
                            delete btn.dataset.copyBusy;
                            if (btn.isConnected) {
                                swapIcon(btn, 'copy');
                            }
                        }, 1500);
                    }
                } else {
                    toast('Could not copy automatically. Select and copy the link manually.', 'error');
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * Company modal
     * ------------------------------------------------------------------ */

    var companyModalEl = document.getElementById('companyModal');
    var companyForm = document.getElementById('companyForm');

    var companyRefs = companyForm ? {
        title: document.getElementById('companyModalTitle'),
        subtitle: document.getElementById('companyModalSubtitle'),
        error: document.getElementById('companyFormError'),
        id: document.getElementById('companyId'),
        name: document.getElementById('companyName'),
        description: document.getElementById('companyDescription'),
        icon: document.getElementById('companyIcon'),
        color: document.getElementById('companyColor'),
        removeLogo: document.getElementById('removeLogoFlag'),
        previewAvatar: document.getElementById('companyPreviewAvatar'),
        previewName: document.getElementById('companyPreviewName'),
        previewMeta: document.getElementById('companyPreviewMeta'),
        colors: document.getElementById('companyColors'),
        icons: document.getElementById('companyIcons'),
        logo: document.getElementById('companyLogo'),
        logoFileName: document.getElementById('logoFileName'),
        removeLogoBtn: document.getElementById('removeLogoBtn'),
        submit: document.getElementById('companySubmit')
    } : null;

    var companyState = { existingLogo: '', logoSrc: '', removeLogo: false, requestSeq: 0 };

    function buildCompanyAvatar(icon, color, logoSrc) {
        var span = document.createElement('span');
        span.className = 'company-avatar company-avatar-lg color-' + (color || 'blue') + (logoSrc ? ' has-logo' : '');
        if (logoSrc) {
            var img = document.createElement('img');
            img.src = logoSrc;
            img.alt = '';
            span.appendChild(img);
        } else {
            var iconEl = document.createElement('i');
            iconEl.setAttribute('data-lucide', icon || 'building-2');
            span.appendChild(iconEl);
            hydrateIcons(span);
        }
        return span;
    }

    function updateCompanyPreview() {
        if (!companyRefs) {
            return;
        }
        var name = companyRefs.name.value.trim();
        companyRefs.previewName.textContent = name || 'New company';
        companyRefs.previewMeta.textContent = companyRefs.id.value ? 'Editing existing company' : 'Company card preview';
        if (companyRefs.previewAvatar) {
            companyRefs.previewAvatar.replaceChildren(
                buildCompanyAvatar(companyRefs.icon.value, companyRefs.color.value, companyState.logoSrc || '')
            );
        }
    }

    function setCompanyColor(color) {
        if (!companyRefs) {
            return;
        }
        companyRefs.color.value = color || 'blue';
        $$('[data-color]', companyRefs.colors).forEach(function (swatch) {
            var active = swatch.getAttribute('data-color') === companyRefs.color.value;
            swatch.classList.toggle('is-active', active);
            swatch.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        updateCompanyPreview();
    }

    function setCompanyIcon(icon) {
        if (!companyRefs) {
            return;
        }
        companyRefs.icon.value = icon || 'building-2';
        $$('[data-icon]', companyRefs.icons).forEach(function (option) {
            var active = option.getAttribute('data-icon') === companyRefs.icon.value;
            option.classList.toggle('is-active', active);
            option.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        updateCompanyPreview();
    }

    function setCompanyLogoUI(hasVisibleLogo) {
        if (!companyRefs || !companyRefs.removeLogoBtn) {
            return;
        }
        companyRefs.removeLogoBtn.classList.toggle('d-none', !hasVisibleLogo);
    }

    function resetCompanyForm() {
        if (!companyRefs) {
            return;
        }
        companyForm.reset();
        companyRefs.id.value = '';
        companyRefs.icon.value = 'building-2';
        companyRefs.color.value = 'blue';
        companyRefs.removeLogo.value = '0';
        companyRefs.logo.value = '';
        companyRefs.logoFileName.textContent = 'Choose a logo image';
        companyState.existingLogo = '';
        companyState.logoSrc = '';
        companyState.removeLogo = false;
        resetBanner(companyRefs.error);
        clearFieldErrors(companyForm);
        setCompanyColor('blue');
        setCompanyIcon('building-2');
        setCompanyLogoUI(false);
        updateCompanyPreview();
    }

    function fillCompanyForm(company) {
        if (!companyRefs || !company) {
            return;
        }
        companyRefs.id.value = String(company.id || '');
        companyRefs.name.value = company.name || '';
        companyRefs.description.value = company.description || '';
        companyState.existingLogo = company.logo_url || '';
        companyState.logoSrc = company.logo_url || '';
        companyState.removeLogo = false;
        companyRefs.removeLogo.value = '0';
        companyRefs.logo.value = '';
        companyRefs.logoFileName.textContent = company.logo_url ? 'Current logo — click to replace' : 'Choose a logo image';
        setCompanyColor(company.color || 'blue');
        setCompanyIcon(company.icon || 'building-2');
        setCompanyLogoUI(!!company.logo_url);
        updateCompanyPreview();
        companyRefs.name.focus({ preventScroll: true });
    }

    function formatBytes(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1048576) {
            return Math.round(bytes / 1024) + ' KB';
        }
        return (bytes / 1048576).toFixed(1).replace(/\.0$/, '') + ' MB';
    }

    function initCompanyModal() {
        if (!companyModalEl || !companyForm || !companyRefs) {
            return;
        }

        bindErrorClearing(companyForm, companyRefs.error);

        companyModalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var mode = trigger && trigger.dataset && trigger.dataset.mode ? trigger.dataset.mode : 'create';
            var seq = ++companyState.requestSeq;
            resetCompanyForm();

            if (mode === 'edit' && trigger && trigger.dataset.id) {
                companyRefs.title.textContent = 'Edit company';
                companyRefs.subtitle.textContent = 'Update the name, look or description for this workspace.';
                setLoading(companyRefs.submit, true, 'Loading…');
                api('company.get', { params: { id: trigger.dataset.id } }).then(function (res) {
                    if (seq !== companyState.requestSeq) {
                        return;
                    }
                    setLoading(companyRefs.submit, false);
                    fillCompanyForm(res.company);
                }).catch(function (err) {
                    if (seq !== companyState.requestSeq) {
                        return;
                    }
                    setLoading(companyRefs.submit, false);
                    handleApiError(err, companyForm, companyRefs.error);
                });
            } else {
                companyRefs.title.textContent = 'Add company';
                companyRefs.subtitle.textContent = 'Create a workspace for one of your businesses.';
            }
        });

        companyModalEl.addEventListener('hidden.bs.modal', function () {
            companyState.requestSeq++;
            setLoading(companyRefs.submit, false);
        });

        companyModalEl.addEventListener('shown.bs.modal', function () {
            if (companyRefs.submit.disabled) {
                return;
            }
            var active = document.activeElement;
            if (!active || !companyModalEl.contains(active) || active === companyModalEl) {
                companyRefs.name.focus({ preventScroll: true });
            }
        });

        companyRefs.name.addEventListener('input', updateCompanyPreview);

        companyRefs.colors.addEventListener('click', function (e) {
            var swatch = e.target.closest('[data-color]');
            if (!swatch) {
                return;
            }
            setCompanyColor(swatch.getAttribute('data-color'));
            clearFieldErrors(companyForm);
            resetBanner(companyRefs.error);
        });

        companyRefs.icons.addEventListener('click', function (e) {
            var option = e.target.closest('[data-icon]');
            if (!option) {
                return;
            }
            setCompanyIcon(option.getAttribute('data-icon'));
            clearFieldErrors(companyForm);
            resetBanner(companyRefs.error);
        });

        companyRefs.logo.addEventListener('change', function () {
            var feedback = fieldFeedback(companyForm, 'logo');
            if (feedback) {
                feedback.textContent = '';
            }
            companyRefs.logo.classList.remove('is-invalid');
            resetBanner(companyRefs.error);

            var file = companyRefs.logo.files && companyRefs.logo.files[0];
            if (!file) {
                return;
            }
            if (!/^image\/(png|jpeg|webp|gif)$/i.test(file.type)) {
                showFieldErrors(companyForm, { logo: 'Please choose a PNG, JPG, WEBP or GIF image.' });
                companyRefs.logo.value = '';
                return;
            }
            if (file.size > MAX_LOGO_BYTES) {
                showFieldErrors(companyForm, { logo: 'Logo must be 2 MB or smaller.' });
                companyRefs.logo.value = '';
                return;
            }
            var reader = new FileReader();
            reader.onload = function () {
                companyState.logoSrc = typeof reader.result === 'string' ? reader.result : '';
                companyState.removeLogo = false;
                companyRefs.removeLogo.value = '0';
                companyRefs.logoFileName.textContent = file.name + ' · ' + formatBytes(file.size);
                setCompanyLogoUI(true);
                updateCompanyPreview();
            };
            reader.readAsDataURL(file);
        });

        if (companyRefs.removeLogoBtn) {
            companyRefs.removeLogoBtn.addEventListener('click', function () {
                var hadNewFile = !!(companyRefs.logo.files && companyRefs.logo.files.length);
                companyRefs.logo.value = '';
                if (hadNewFile && companyState.existingLogo) {
                    companyState.logoSrc = companyState.existingLogo;
                    companyState.removeLogo = false;
                    companyRefs.removeLogo.value = '0';
                    companyRefs.logoFileName.textContent = 'Current logo — click to replace';
                    setCompanyLogoUI(true);
                } else {
                    companyState.logoSrc = null;
                    if (companyState.existingLogo) {
                        companyState.removeLogo = true;
                        companyRefs.removeLogo.value = '1';
                    } else {
                        companyState.removeLogo = false;
                        companyRefs.removeLogo.value = '0';
                    }
                    companyRefs.logoFileName.textContent = 'Choose a logo image';
                    setCompanyLogoUI(false);
                }
                resetBanner(companyRefs.error);
                var feedback = fieldFeedback(companyForm, 'logo');
                if (feedback) {
                    feedback.textContent = '';
                }
                updateCompanyPreview();
            });
        }

        companyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(companyForm);
            resetBanner(companyRefs.error);

            var errors = {};
            var name = companyRefs.name.value.trim();
            if (name === '') {
                errors.name = 'Company name is required.';
            }
            var file = companyRefs.logo.files && companyRefs.logo.files[0];
            if (file && file.size > MAX_LOGO_BYTES) {
                errors.logo = 'Logo must be 2 MB or smaller.';
            }
            if (Object.keys(errors).length) {
                showFieldErrors(companyForm, errors);
                focusFirstError(companyForm, errors);
                return;
            }

            var fd = new FormData();
            fd.append('id', companyRefs.id.value || '');
            fd.append('name', name);
            fd.append('description', companyRefs.description.value);
            fd.append('icon', companyRefs.icon.value);
            fd.append('color', companyRefs.color.value);
            fd.append('remove_logo', companyRefs.removeLogo.value);
            if (file) {
                fd.append('logo', file);
            }

            setLoading(companyRefs.submit, true, 'Saving…');
            api('company.save', { body: fd }).then(function (res) {
                queueFlash(res.message || 'Company saved successfully.', 'success');
                window.location.reload();
            }).catch(function (err) {
                setLoading(companyRefs.submit, false);
                handleApiError(err, companyForm, companyRefs.error);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Chat modal
     * ------------------------------------------------------------------ */

    var chatModalEl = document.getElementById('chatModal');
    var chatForm = document.getElementById('chatForm');

    var chatRefs = chatForm ? {
        title: document.getElementById('chatModalTitle'),
        subtitle: document.getElementById('chatModalSubtitle'),
        error: document.getElementById('chatFormError'),
        noCompany: document.getElementById('chatNoCompany'),
        goCompany: document.getElementById('chatGoCompanyBtn'),
        id: document.getElementById('chatId'),
        name: document.getElementById('chatName'),
        company: document.getElementById('chatCompany'),
        customWrap: document.getElementById('chatCustomWrap'),
        customPlatform: document.getElementById('chatCustomPlatform'),
        url: document.getElementById('chatUrl'),
        description: document.getElementById('chatDescription'),
        favorite: document.getElementById('chatFavorite'),
        submit: document.getElementById('chatSubmit')
    } : null;

    var chatState = { requestSeq: 0 };

    function selectedPlatform() {
        if (!chatForm) {
            return 'chatgpt';
        }
        var checked = chatForm.querySelector('input[name="platform"]:checked');
        return checked ? checked.value : 'chatgpt';
    }

    function syncPlatformUI() {
        if (!chatRefs) {
            return;
        }
        var isCustom = selectedPlatform() === 'custom';
        chatRefs.customWrap.classList.toggle('d-none', !isCustom);
        chatRefs.customPlatform.disabled = !isCustom;
        if (!isCustom) {
            chatRefs.customPlatform.value = '';
        }
    }

    function hasCompanies() {
        if (!chatRefs) {
            return false;
        }
        return Array.prototype.some.call(chatRefs.company.options, function (opt) {
            return opt.value !== '';
        });
    }

    function updateChatCompanyGuard() {
        if (!chatRefs) {
            return;
        }
        var ok = hasCompanies();
        chatRefs.noCompany.classList.toggle('d-none', ok);
        if (!ok) {
            chatRefs.submit.disabled = true;
        } else if (!chatRefs.submit.classList.contains('is-loading')) {
            chatRefs.submit.disabled = false;
        }
    }

    function resetChatForm() {
        if (!chatRefs) {
            return;
        }
        chatForm.reset();
        chatRefs.id.value = '';
        resetBanner(chatRefs.error);
        clearFieldErrors(chatForm);
        syncPlatformUI();
        updateChatCompanyGuard();
    }

    function fillChatForm(chat) {
        if (!chatRefs || !chat) {
            return;
        }
        chatRefs.id.value = String(chat.id || '');
        chatRefs.name.value = chat.name || '';
        chatRefs.company.value = String(chat.company_id || '');
        var radio = chatForm.querySelector('input[name="platform"][value="' + (chat.platform || 'chatgpt') + '"]');
        if (radio) {
            radio.checked = true;
        }
        syncPlatformUI();
        chatRefs.customPlatform.value = chat.custom_platform || '';
        chatRefs.url.value = chat.url || '';
        chatRefs.description.value = chat.description || '';
        chatRefs.favorite.checked = !!chat.is_favorite;
        chatRefs.name.focus({ preventScroll: true });
    }

    function isValidHttpUrl(value) {
        try {
            var parsed = new URL(value);
            return (parsed.protocol === 'http:' || parsed.protocol === 'https:') && !!parsed.hostname;
        } catch (e) {
            return false;
        }
    }

    function initChatModal() {
        if (!chatModalEl || !chatForm || !chatRefs) {
            return;
        }

        bindErrorClearing(chatForm, chatRefs.error);

        $$('input[name="platform"]', chatForm).forEach(function (radio) {
            radio.addEventListener('change', function () {
                syncPlatformUI();
                if (radio.checked && radio.value === 'custom') {
                    chatRefs.customPlatform.focus({ preventScroll: true });
                }
            });
        });

        chatRefs.url.addEventListener('blur', function () {
            var value = chatRefs.url.value.trim();
            if (value !== '' && !/^[a-z][a-z0-9+.\-]*:/i.test(value)) {
                chatRefs.url.value = 'https://' + value;
            }
        });

        if (chatRefs.goCompany) {
            chatRefs.goCompany.addEventListener('click', function () {
                if (!bootstrap) {
                    window.location.href = 'index.php?page=companies';
                    return;
                }
                var chatInstance = bootstrap.Modal.getInstance(chatModalEl);
                if (!chatInstance) {
                    window.location.href = 'index.php?page=companies';
                    return;
                }
                var showCompany = function () {
                    chatModalEl.removeEventListener('hidden.bs.modal', showCompany);
                    bootstrap.Modal.getOrCreateInstance(companyModalEl).show();
                };
                chatModalEl.addEventListener('hidden.bs.modal', showCompany);
                chatInstance.hide();
            });
        }

        chatModalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var mode = trigger && trigger.dataset && trigger.dataset.mode ? trigger.dataset.mode : 'create';
            var seq = ++chatState.requestSeq;
            resetChatForm();

            if (mode === 'edit' && trigger && trigger.dataset.id) {
                chatRefs.title.textContent = 'Edit AI chat';
                chatRefs.subtitle.textContent = 'Update the link, platform or company for this conversation.';
                setLoading(chatRefs.submit, true, 'Loading…');
                api('chat.get', { params: { id: trigger.dataset.id } }).then(function (res) {
                    if (seq !== chatState.requestSeq) {
                        return;
                    }
                    setLoading(chatRefs.submit, false);
                    updateChatCompanyGuard();
                    fillChatForm(res.chat);
                }).catch(function (err) {
                    if (seq !== chatState.requestSeq) {
                        return;
                    }
                    setLoading(chatRefs.submit, false);
                    updateChatCompanyGuard();
                    handleApiError(err, chatForm, chatRefs.error);
                });
            } else {
                chatRefs.title.textContent = 'Add AI chat';
                chatRefs.subtitle.textContent = 'Save an external conversation link under a company.';
                var preset = trigger && trigger.dataset ? trigger.dataset.companyId : '';
                if (preset) {
                    var option = Array.prototype.find.call(chatRefs.company.options, function (opt) {
                        return opt.value === String(preset);
                    });
                    if (option) {
                        chatRefs.company.value = String(preset);
                    }
                }
            }
        });

        chatModalEl.addEventListener('shown.bs.modal', function () {
            if (chatRefs.submit.disabled) {
                return;
            }
            var active = document.activeElement;
            if (!active || !chatModalEl.contains(active) || active === chatModalEl) {
                chatRefs.name.focus({ preventScroll: true });
            }
        });

        chatModalEl.addEventListener('hidden.bs.modal', function () {
            chatState.requestSeq++;
            setLoading(chatRefs.submit, false);
            updateChatCompanyGuard();
            resetBanner(chatRefs.error);
        });

        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(chatForm);
            resetBanner(chatRefs.error);

            var errors = {};
            var name = chatRefs.name.value.trim();
            var companyId = chatRefs.company.value;
            var platform = selectedPlatform();
            var customPlatform = chatRefs.customPlatform.value.trim();
            var url = chatRefs.url.value.trim();

            if (name === '') {
                errors.name = 'Chat name is required.';
            }
            if (!companyId) {
                errors.company_id = 'Choose a company for this chat.';
            }
            if (url === '') {
                errors.url = 'Chat URL is required.';
            } else {
                if (!/^[a-z][a-z0-9+.\-]*:/i.test(url)) {
                    url = 'https://' + url;
                    chatRefs.url.value = url;
                }
                if (!isValidHttpUrl(url)) {
                    errors.url = 'Enter a valid link starting with http:// or https://.';
                }
            }
            if (platform === 'custom' && customPlatform.length > 60) {
                errors.custom_platform = 'Platform name must be 60 characters or fewer.';
            }

            if (Object.keys(errors).length) {
                showFieldErrors(chatForm, errors);
                focusFirstError(chatForm, errors);
                return;
            }

            setLoading(chatRefs.submit, true, 'Saving…');
            api('chat.save', {
                body: {
                    id: chatRefs.id.value || '',
                    company_id: companyId,
                    name: name,
                    platform: platform,
                    custom_platform: platform === 'custom' ? customPlatform : '',
                    url: url,
                    description: chatRefs.description.value,
                    is_favorite: chatRefs.favorite.checked ? '1' : '0'
                }
            }).then(function (res) {
                queueFlash(res.message || 'Chat saved successfully.', 'success');
                window.location.reload();
            }).catch(function (err) {
                setLoading(chatRefs.submit, false);
                updateChatCompanyGuard();
                handleApiError(err, chatForm, chatRefs.error);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Delete confirmation
     * ------------------------------------------------------------------ */

    function initDeleteConfirm() {
        var modalEl = document.getElementById('confirmModal');
        var titleEl = document.getElementById('confirmTitle');
        var messageEl = document.getElementById('confirmMessage');
        var actionBtn = document.getElementById('confirmActionBtn');
        if (!modalEl || !actionBtn) {
            return;
        }
        var pending = null;

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-action="delete-company"], [data-action="delete-chat"]');
            if (!trigger) {
                return;
            }
            e.preventDefault();
            var isCompany = trigger.getAttribute('data-action') === 'delete-company';
            var name = trigger.getAttribute('data-name') || 'this item';
            var chats = parseInt(trigger.getAttribute('data-chats') || '0', 10) || 0;

            pending = {
                type: isCompany ? 'company' : 'chat',
                id: trigger.getAttribute('data-id') || '',
                name: name
            };

            if (isCompany) {
                titleEl.textContent = 'Delete this company?';
                messageEl.textContent = chats > 0
                    ? '“' + name + '” and its ' + chats + ' saved ' + (chats === 1 ? 'chat' : 'chats') + ' will be permanently deleted. This can’t be undone.'
                    : '“' + name + '” will be permanently deleted. This can’t be undone.';
            } else {
                titleEl.textContent = 'Delete this chat?';
                messageEl.textContent = '“' + name + '” will be permanently deleted. This can’t be undone.';
            }
            setLoading(actionBtn, false);
            var labelSpan = actionBtn.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = isCompany ? 'Delete company' : 'Delete chat';
                actionBtn.dataset.idleLabel = labelSpan.textContent;
            }
            if (bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show(trigger);
            }
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            pending = null;
            setLoading(actionBtn, false);
        });

        actionBtn.addEventListener('click', function () {
            if (!pending || actionBtn.classList.contains('is-loading')) {
                return;
            }
            var current = pending;
            var action = current.type === 'company' ? 'company.delete' : 'chat.delete';
            setLoading(actionBtn, true, 'Deleting…');
            api(action, { body: { id: current.id } }).then(function (res) {
                pending = null;
                queueFlash(res.message || 'Deleted successfully.', 'success');
                window.location.reload();
            }).catch(function (err) {
                setLoading(actionBtn, false);
                pending = null;
                if (bootstrap) {
                    var instance = bootstrap.Modal.getInstance(modalEl);
                    if (instance) {
                        instance.hide();
                    }
                }
                handleApiError(err);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Favorite toggle (chat list)
     * ------------------------------------------------------------------ */

    function initFavoriteToggle() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-action="toggle-favorite"]');
            if (!btn) {
                return;
            }
            e.preventDefault();
            if (btn.dataset.busy === '1') {
                return;
            }
            btn.dataset.busy = '1';
            btn.disabled = true;
            api('chat.toggle_favorite', { body: { id: btn.getAttribute('data-id') || '' } }).then(function (res) {
                queueFlash(res.message || 'Favorites updated.', 'success');
                window.location.reload();
            }).catch(function (err) {
                delete btn.dataset.busy;
                btn.disabled = false;
                handleApiError(err);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Global search palette
     * ------------------------------------------------------------------ */

    function initPalette() {
        var modalEl = document.getElementById('searchModal');
        var input = document.getElementById('paletteInput');
        var heading = document.getElementById('paletteHeading');
        var countEl = document.getElementById('paletteCount');
        var resultsEl = document.getElementById('paletteResults');
        if (!modalEl || !input || !resultsEl) {
            return;
        }

        var results = [];
        var selectedIndex = -1;
        var requestSeq = 0;
        var debounceTimer = null;

        function skeleton() {
            resultsEl.innerHTML = '';
            for (var i = 0; i < 3; i++) {
                var row = document.createElement('div');
                row.className = 'palette-skeleton';
                var tile = document.createElement('span');
                tile.className = 'sk sk-tile';
                var lines = document.createElement('span');
                lines.className = 'sk-lines';
                var l1 = document.createElement('span');
                l1.className = 'sk';
                var l2 = document.createElement('span');
                l2.className = 'sk';
                lines.appendChild(l1);
                lines.appendChild(l2);
                row.appendChild(tile);
                row.appendChild(lines);
                resultsEl.appendChild(row);
            }
        }

        function appendHighlighted(el, text, query) {
            text = String(text || '');
            if (!query) {
                el.textContent = text;
                return;
            }
            var lower = text.toLowerCase();
            var q = query.toLowerCase();
            var start = 0;
            var idx;
            var found = false;
            while ((idx = lower.indexOf(q, start)) !== -1 && q !== '') {
                found = true;
                if (idx > start) {
                    el.appendChild(document.createTextNode(text.slice(start, idx)));
                }
                var mark = document.createElement('mark');
                mark.textContent = text.slice(idx, idx + q.length);
                el.appendChild(mark);
                start = idx + q.length;
            }
            if (!found) {
                el.textContent = text;
                return;
            }
            if (start < text.length) {
                el.appendChild(document.createTextNode(text.slice(start)));
            }
        }

        function setSelected(index) {
            if (!results.length) {
                selectedIndex = -1;
                return;
            }
            selectedIndex = (index + results.length) % results.length;
            $$('.palette-item', resultsEl).forEach(function (node, i) {
                var active = i === selectedIndex;
                node.classList.toggle('is-selected', active);
                node.setAttribute('aria-selected', active ? 'true' : 'false');
                if (active && node.scrollIntoView) {
                    node.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderEmpty(query, isError, message) {
            resultsEl.innerHTML = '';
            var wrap = document.createElement('div');
            wrap.className = 'palette-empty';
            var iconWrap = document.createElement('span');
            iconWrap.className = 'palette-empty-icon';
            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', isError ? 'circle-alert' : 'search-x');
            iconWrap.appendChild(icon);
            var strong = document.createElement('strong');
            var span = document.createElement('span');
            if (isError) {
                strong.textContent = 'Search is unavailable';
                span.textContent = message || 'Please try again in a moment.';
            } else if (query) {
                strong.textContent = 'No chats found';
                span.textContent = 'Nothing matches “' + query + '”. Try a company name, platform or different keyword.';
            } else {
                strong.textContent = 'No chats saved yet';
                span.textContent = 'Add your first AI chat link and it will show up here for quick access.';
            }
            wrap.appendChild(iconWrap);
            wrap.appendChild(strong);
            wrap.appendChild(span);
            resultsEl.appendChild(wrap);
            hydrateIcons(wrap);

            if (isError) {
                var retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'btn btn-sm btn-soft-primary mt-2';
                retry.textContent = 'Try again';
                retry.addEventListener('click', function () {
                    load(input.value);
                });
                wrap.appendChild(retry);
            }
        }

        function renderResults(query) {
            resultsEl.innerHTML = '';
            if (!results.length) {
                renderEmpty(query, false);
                return;
            }
            results.forEach(function (item, index) {
                var a = document.createElement('a');
                a.className = 'palette-item' + (index === selectedIndex ? ' is-selected' : '');
                a.href = item.url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.setAttribute('role', 'option');
                a.setAttribute('aria-selected', index === selectedIndex ? 'true' : 'false');
                a.dataset.index = String(index);

                var tile = document.createElement('span');
                tile.className = 'platform-tile platform-tile-sm tone-' + (item.platform_tone || 'custom');
                var tileIcon = document.createElement('i');
                tileIcon.setAttribute('data-lucide', item.platform_icon || 'link-2');
                tile.appendChild(tileIcon);

                var main = document.createElement('span');
                main.className = 'palette-item-main';

                var nameRow = document.createElement('span');
                nameRow.className = 'palette-item-name';
                var nameText = document.createElement('span');
                nameText.className = 'p-name-text';
                appendHighlighted(nameText, item.name, query);
                nameRow.appendChild(nameText);
                if (item.is_favorite) {
                    var fav = document.createElement('span');
                    fav.className = 'palette-item-fav';
                    fav.setAttribute('title', 'Favorite');
                    var favIcon = document.createElement('i');
                    favIcon.setAttribute('data-lucide', 'star');
                    fav.appendChild(favIcon);
                    nameRow.appendChild(fav);
                }

                var meta = document.createElement('span');
                meta.className = 'palette-item-meta';
                meta.textContent = (item.company_name || 'Unassigned') + ' · ' + (item.platform_label || 'Custom') + ' · ' + (item.created_ago || item.created_at || '');

                main.appendChild(nameRow);
                main.appendChild(meta);

                var go = document.createElement('span');
                go.className = 'palette-item-go';
                var goIcon = document.createElement('i');
                goIcon.setAttribute('data-lucide', 'arrow-up-right');
                go.appendChild(goIcon);

                a.appendChild(tile);
                a.appendChild(main);
                a.appendChild(go);
                resultsEl.appendChild(a);
            });
            hydrateIcons(resultsEl);
        }

        function load(rawQuery, opts) {
            opts = opts || {};
            var query = String(rawQuery || '').trim();
            var seq = ++requestSeq;
            if (!opts.keepResults) {
                results = [];
                selectedIndex = -1;
                skeleton();
                heading.textContent = query ? 'Search results' : 'Recent chats';
                countEl.textContent = '';
            }
            var params = {};
            if (query !== '') {
                params.q = query;
            }
            api('chats.search', { params: params }).then(function (res) {
                if (seq !== requestSeq) {
                    return;
                }
                var items = Array.isArray(res.items) ? res.items : [];
                results = query === input.value.trim() ? items : [];
                selectedIndex = results.length ? 0 : -1;
                heading.textContent = query ? 'Search results' : 'Recent chats';
                countEl.textContent = query
                    ? (results.length + (results.length === 1 ? ' result' : ' results'))
                    : (results.length + ' recent');
                renderResults(query);
            }).catch(function (err) {
                if (seq !== requestSeq) {
                    return;
                }
                if (err && err.status === 401) {
                    handleApiError(err);
                    return;
                }
                heading.textContent = query ? 'Search results' : 'Recent chats';
                countEl.textContent = '';
                renderEmpty(query, true, err && err.message ? err.message : '');
            });
        }

        function openPalette() {
            if (modalEl.classList.contains('show')) {
                input.focus();
                input.select();
                return;
            }
            input.value = '';
            if (bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-open-search]');
            if (!trigger) {
                return;
            }
            e.preventDefault();
            openPalette();
        });

        modalEl.addEventListener('shown.bs.modal', function () {
            input.focus();
            input.select();
            load(input.value);
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            requestSeq++;
            if (debounceTimer) {
                window.clearTimeout(debounceTimer);
                debounceTimer = null;
            }
        });

        input.addEventListener('input', function () {
            if (debounceTimer) {
                window.clearTimeout(debounceTimer);
            }
            var value = input.value;
            debounceTimer = window.setTimeout(function () {
                debounceTimer = null;
                load(value);
            }, 170);
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (results.length) {
                    setSelected(selectedIndex + 1);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (results.length) {
                    setSelected(selectedIndex - 1);
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                var link = resultsEl.querySelector('.palette-item.is-selected') || resultsEl.querySelector('.palette-item');
                if (link) {
                    link.click();
                    if (bootstrap) {
                        var instance = bootstrap.Modal.getInstance(modalEl);
                        if (instance) {
                            instance.hide();
                        }
                    }
                }
            }
        });

        resultsEl.addEventListener('mouseover', function (e) {
            var item = e.target.closest('.palette-item');
            if (!item) {
                return;
            }
            var idx = parseInt(item.dataset.index || '-1', 10);
            if (idx >= 0 && idx !== selectedIndex) {
                setSelected(idx);
            }
        });

        resultsEl.addEventListener('click', function (e) {
            var item = e.target.closest('.palette-item');
            if (!item) {
                return;
            }
            if (bootstrap) {
                var instance = bootstrap.Modal.getInstance(modalEl);
                if (instance) {
                    window.setTimeout(function () { instance.hide(); }, 80);
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            var target = e.target || {};
            var tag = (target.tagName || '').toUpperCase();
            var typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable;

            if ((e.key === 'k' || e.key === 'K') && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                openPalette();
                return;
            }
            if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
                if (document.querySelector('.modal.show')) {
                    return;
                }
                e.preventDefault();
                openPalette();
            }
        });
    }

    /* ------------------------------------------------------------------
     * Settings forms
     * ------------------------------------------------------------------ */

    function initSettings() {
        var profileForm = document.getElementById('profileForm');
        var profileSubmit = document.getElementById('profileSubmit');
        var profileError = document.getElementById('profileFormError');

        if (profileForm) {
            bindErrorClearing(profileForm, profileError);
            profileForm.addEventListener('submit', function (e) {
                e.preventDefault();
                clearFieldErrors(profileForm);
                resetBanner(profileError);

                var displayName = $('#profileDisplayName') ? $('#profileDisplayName').value.trim() : '';
                var username = $('#profileUsername') ? $('#profileUsername').value.trim() : '';
                var email = $('#profileEmail') ? $('#profileEmail').value.trim() : '';
                var errors = {};

                if (displayName === '') {
                    errors.display_name = 'Display name is required.';
                } else if (displayName.length > 100) {
                    errors.display_name = 'Display name must be 100 characters or fewer.';
                }
                if (username === '') {
                    errors.username = 'Username is required.';
                } else if (!/^[A-Za-z0-9._-]{3,30}$/.test(username)) {
                    errors.username = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
                }
                if (email !== '' && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 190)) {
                    errors.email = 'Enter a valid email address (max 190 characters).';
                }

                if (Object.keys(errors).length) {
                    showFieldErrors(profileForm, errors);
                    focusFirstError(profileForm, errors);
                    return;
                }

                setLoading(profileSubmit, true, 'Saving…');
                api('profile.save', {
                    body: { display_name: displayName, username: username, email: email }
                }).then(function (res) {
                    queueFlash(res.message || 'Profile updated successfully.', 'success');
                    window.location.reload();
                }).catch(function (err) {
                    setLoading(profileSubmit, false);
                    handleApiError(err, profileForm, profileError);
                });
            });
        }

        var passwordForm = document.getElementById('passwordForm');
        var passwordSubmit = document.getElementById('passwordSubmit');
        var passwordError = document.getElementById('passwordFormError');

        if (passwordForm) {
            bindErrorClearing(passwordForm, passwordError);
            passwordForm.addEventListener('submit', function (e) {
                e.preventDefault();
                clearFieldErrors(passwordForm);
                resetBanner(passwordError);

                var current = $('#currentPassword') ? $('#currentPassword').value : '';
                var next = $('#newPassword') ? $('#newPassword').value : '';
                var confirm = $('#confirmPassword') ? $('#confirmPassword').value : '';
                var errors = {};

                if (current === '') {
                    errors.current_password = 'Enter your current password.';
                }
                if (next.length < 8) {
                    errors.new_password = 'New password must be at least 8 characters.';
                } else if (next.length > 72) {
                    errors.new_password = 'New password must be 72 characters or fewer.';
                } else if (!/[A-Za-z]/.test(next) || !/\d/.test(next)) {
                    errors.new_password = 'Use at least one letter and one number.';
                } else if (current !== '' && current === next) {
                    errors.new_password = 'Choose a password different from your current one.';
                }
                if (confirm === '') {
                    errors.new_password_confirm = 'Please confirm your new password.';
                } else if (confirm !== next) {
                    errors.new_password_confirm = 'The password confirmation does not match.';
                }

                if (Object.keys(errors).length) {
                    showFieldErrors(passwordForm, errors);
                    focusFirstError(passwordForm, errors);
                    return;
                }

                setLoading(passwordSubmit, true, 'Updating…');
                api('password.change', {
                    body: {
                        current_password: current,
                        new_password: next,
                        new_password_confirm: confirm
                    }
                }).then(function (res) {
                    setLoading(passwordSubmit, false);
                    passwordForm.reset();
                    resetPasswordToggles(passwordForm);
                    clearFieldErrors(passwordForm);
                    resetBanner(passwordError);
                    toast(res.message || 'Password changed successfully.', 'success');
                }).catch(function (err) {
                    setLoading(passwordSubmit, false);
                    handleApiError(err, passwordForm, passwordError);
                });
            });
        }
    }

    /* ------------------------------------------------------------------
     * Auto-submit filters
     * ------------------------------------------------------------------ */

    function initAutoSubmit() {
        $$('[data-auto-submit]').forEach(function (select) {
            select.addEventListener('change', function () {
                var form = select.form || select.closest('form');
                if (!form) {
                    return;
                }
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * Boot
     * ------------------------------------------------------------------ */

    function boot() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        initTheme();
        initSidebar();
        initCompanyCards();
        initCopyButtons();
        initPasswordToggles();
        initCompanyModal();
        initChatModal();
        initDeleteConfirm();
        initFavoriteToggle();
        initPalette();
        initSettings();
        initAutoSubmit();

        hydrateIcons(document);
        consumeFlashes();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
