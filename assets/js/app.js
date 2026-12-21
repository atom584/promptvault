(function () {
    'use strict';

    var APP = window.PROMPT_APP || {};
    var bootstrap = window.bootstrap || null;
    var body = document.body;

    var THEME_KEY = 'pv-theme';
    var FLASH_KEY = 'pv-flash';
    var SIDEBAR_KEY = 'pv-sidebar-collapsed';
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

    /* ------------------------------------------------------------------
     * Drag-to-reorder lists (sidebar companies, chat list)
     * ------------------------------------------------------------------ */

    function initDragSort(list, options) {
        var rowSelector = options.rowSelector;
        var handleSelector = options.handleSelector;
        var idAttr = options.idAttr;
        var dragRow = null;
        var dragPointer = null;
        var dragY = 0;
        var orderBefore = null;
        var dragMoved = false;

        var scrollBox = (function () {
            var el = list.parentElement;
            while (el && el !== document.body && el !== document.documentElement) {
                var oy = window.getComputedStyle(el).overflowY;
                if (oy === 'auto' || oy === 'scroll') {
                    return el;
                }
                el = el.parentElement;
            }
            return null;
        })();

        var autoScroll = function () {
            if (!dragRow) {
                return;
            }
            var edge = 60;
            var top = 0;
            var bottom = window.innerHeight;
            if (scrollBox) {
                var box = scrollBox.getBoundingClientRect();
                top = box.top;
                bottom = box.bottom;
            }
            var delta = 0;
            if (dragY < top + edge) {
                delta = -Math.min(16, Math.ceil((top + edge - dragY) / 4));
            } else if (dragY > bottom - edge) {
                delta = Math.min(16, Math.ceil((dragY - (bottom - edge)) / 4));
            }
            if (delta !== 0) {
                if (scrollBox) {
                    scrollBox.scrollTop += delta;
                } else {
                    window.scrollBy(0, delta);
                }
                placeDragRow(dragY);
            }
            window.requestAnimationFrame(autoScroll);
        };

        var rowIds = function () {
            return $$(rowSelector, list).map(function (r) {
                return parseInt(r.getAttribute(idAttr), 10);
            }).filter(function (id) { return id > 0; });
        };

        var restoreOrder = function (rows) {
            if (!rows) {
                return;
            }
            rows.forEach(function (row) {
                list.appendChild(row);
            });
        };

        var persistOrder = function (rows) {
            var ids = rowIds();
            if (!rows || rows.map(function (r) { return parseInt(r.getAttribute(idAttr), 10); }).join(',') === ids.join(',')) {
                return;
            }
            api(options.action, { body: { ids: ids.join(',') } }).catch(function (err) {
                toast(err.message || options.errorMessage, 'error');
                restoreOrder(rows);
            });
        };

        var placeDragRow = function (y) {
            var rows = $$(rowSelector, list);
            var target = null;
            for (var i = 0; i < rows.length; i++) {
                var r = rows[i];
                if (r === dragRow) {
                    continue;
                }
                var rect = r.getBoundingClientRect();
                if (y < rect.top + rect.height / 2) {
                    target = r;
                    break;
                }
            }
            if (target) {
                if (dragRow.nextElementSibling !== target) {
                    list.insertBefore(dragRow, target);
                    dragMoved = true;
                }
            } else if (list.lastElementChild !== dragRow) {
                list.appendChild(dragRow);
                dragMoved = true;
            }
        };

        var endDrag = function (commit) {
            if (!dragRow) {
                return;
            }
            var row = dragRow;
            var before = orderBefore;
            dragRow = null;
            dragPointer = null;
            row.classList.remove('is-dragging');
            list.classList.remove('is-sorting');
            orderBefore = null;
            if (commit && dragMoved) {
                persistOrder(before);
            } else if (!commit) {
                restoreOrder(before);
            }
            dragMoved = false;
        };

        list.addEventListener('pointerdown', function (e) {
            if (e.button > 0) {
                return;
            }
            var handle = e.target.closest(handleSelector);
            if (!handle) {
                return;
            }
            var row = handle.closest(rowSelector);
            if (!row) {
                return;
            }
            e.preventDefault();
            dragRow = row;
            dragPointer = e.pointerId;
            dragY = e.clientY;
            orderBefore = $$(rowSelector, list);
            dragMoved = false;
            row.classList.add('is-dragging');
            list.classList.add('is-sorting');
            if (handle.setPointerCapture) {
                try {
                    handle.setPointerCapture(e.pointerId);
                } catch (err) {}
            }
            window.requestAnimationFrame(autoScroll);
        });

        window.addEventListener('pointermove', function (e) {
            if (!dragRow || e.pointerId !== dragPointer) {
                return;
            }
            e.preventDefault();
            dragY = e.clientY;
            placeDragRow(dragY);
        }, { passive: false });

        window.addEventListener('pointerup', function (e) {
            if (!dragRow || e.pointerId !== dragPointer) {
                return;
            }
            endDrag(true);
        });

        window.addEventListener('pointercancel', function (e) {
            if (!dragRow || e.pointerId !== dragPointer) {
                return;
            }
            endDrag(false);
        });

        // Keyboard fallback on the handle: ArrowUp / ArrowDown
        list.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') {
                return;
            }
            var handle = e.target.closest(handleSelector);
            if (!handle) {
                return;
            }
            var row = handle.closest(rowSelector);
            if (!row) {
                return;
            }
            var before = $$(rowSelector, list);
            if (e.key === 'ArrowUp' && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
            } else if (e.key === 'ArrowDown' && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
            } else {
                return;
            }
            e.preventDefault();
            handle.focus();
            persistOrder(before);
        });
    }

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

        // Companies dropdown
        var companiesMenu = document.getElementById('sideCompaniesMenu');
        if (companiesMenu) {
            var companiesToggle = $('[data-companies-toggle]', companiesMenu);
            var COMPANIES_MENU_KEY = 'pv-sidebar-companies-menu';
            var storedMenuOpen = storageGet(COMPANIES_MENU_KEY);
            if (storedMenuOpen === '1' || storedMenuOpen === '0') {
                var menuOpen = storedMenuOpen === '1';
                companiesMenu.classList.toggle('is-open', menuOpen);
                if (companiesToggle) {
                    companiesToggle.setAttribute('aria-expanded', menuOpen ? 'true' : 'false');
                }
            }
            if (companiesToggle) {
                companiesToggle.addEventListener('click', function () {
                    var open = companiesMenu.classList.toggle('is-open');
                    companiesToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    storageSet(COMPANIES_MENU_KEY, open ? '1' : '0');
                });
            }
        }

        // Company drag reorder
        var companyList = document.getElementById('sidebarCompanies');
        if (companyList) {
            initDragSort(companyList, {
                rowSelector: '.side-company-group',
                handleSelector: '[data-company-drag]',
                idAttr: 'data-company-id',
                action: 'company.reorder',
                errorMessage: 'Could not save the company order.'
            });
        }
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
     * Prompt ready on open (auto-generated from chat name + description)
     * ------------------------------------------------------------------ */

    function initPromptOnOpen() {
        var modalEl = document.getElementById('promptModal');
        var textEl = document.getElementById('promptModalText');
        var nameEl = document.getElementById('promptModalChatName');
        var subtitleEl = document.getElementById('promptModalSubtitle');
        var copyBtn = document.getElementById('promptCopyBtn');
        if (!modalEl || !textEl || !bootstrap) {
            return;
        }

        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[data-prompt]');
            if (!link) {
                return;
            }
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            var prompt = link.getAttribute('data-prompt') || '';
            if (!prompt) {
                return;
            }
            textEl.value = prompt;
            if (nameEl) {
                nameEl.textContent = link.getAttribute('data-chat-name') || 'this chat';
            }
            copyText(prompt).then(function (ok) {
                if (subtitleEl) {
                    subtitleEl.textContent = ok
                        ? 'Copied to your clipboard — paste it straight into the chat.'
                        : 'Copy the prompt below, then paste it into the chat.';
                }
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });
        });

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                copyText(textEl.value).then(function (ok) {
                    if (ok) {
                        toast('Prompt copied to clipboard.', 'success');
                        swapIcon(copyBtn, 'check');
                        window.setTimeout(function () {
                            if (copyBtn.isConnected) {
                                swapIcon(copyBtn, 'copy');
                            }
                        }, 1500);
                    } else {
                        toast('Could not copy automatically. Select the prompt and copy it.', 'error');
                        textEl.focus();
                        textEl.select();
                    }
                });
            });
        }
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
     * Project modal
     * ------------------------------------------------------------------ */

    var projectModalEl = document.getElementById('projectModal');
    var projectForm = document.getElementById('projectForm');

    var projectRefs = projectForm ? {
        title: document.getElementById('projectModalTitle'),
        subtitle: document.getElementById('projectModalSubtitle'),
        error: document.getElementById('projectFormError'),
        id: document.getElementById('projectId'),
        company: document.getElementById('projectCompany'),
        name: document.getElementById('projectName'),
        submit: document.getElementById('projectSubmit')
    } : null;

    var projectState = { requestSeq: 0, fromFilter: false };

    function resetProjectForm() {
        if (!projectRefs) {
            return;
        }
        projectForm.reset();
        projectRefs.id.value = '';
        resetBanner(projectRefs.error);
        clearFieldErrors(projectForm);
    }

    function fillProjectForm(project) {
        if (!projectRefs || !project) {
            return;
        }
        projectRefs.id.value = String(project.id || '');
        projectRefs.company.value = String(project.company_id || '');
        projectRefs.name.value = project.name || '';
        projectRefs.name.focus({ preventScroll: true });
    }

    function initProjectModal() {
        if (!projectModalEl || !projectForm || !projectRefs) {
            return;
        }

        bindErrorClearing(projectForm, projectRefs.error);

        projectModalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var mode = trigger && trigger.dataset && trigger.dataset.mode ? trigger.dataset.mode : 'create';
            var seq = ++projectState.requestSeq;
            resetProjectForm();

            if (mode === 'edit' && trigger && trigger.dataset.id) {
                projectRefs.title.textContent = 'Edit project';
                projectRefs.subtitle.textContent = 'Rename this project or move it to another company.';
                setLoading(projectRefs.submit, true, 'Loading…');
                api('project.get', { params: { id: trigger.dataset.id } }).then(function (res) {
                    if (seq !== projectState.requestSeq) {
                        return;
                    }
                    setLoading(projectRefs.submit, false);
                    fillProjectForm(res.project);
                }).catch(function (err) {
                    if (seq !== projectState.requestSeq) {
                        return;
                    }
                    setLoading(projectRefs.submit, false);
                    handleApiError(err, projectForm, projectRefs.error);
                });
            } else {
                projectRefs.title.textContent = 'Add project';
                projectRefs.subtitle.textContent = 'Group related chat links inside a company.';
                var presetCompany = trigger && trigger.dataset ? trigger.dataset.companyId : '';
                if (presetCompany) {
                    var option = Array.prototype.find.call(projectRefs.company.options, function (opt) {
                        return opt.value === String(presetCompany);
                    });
                    if (option) {
                        projectRefs.company.value = String(presetCompany);
                    }
                }
            }
        });

        projectModalEl.addEventListener('hidden.bs.modal', function () {
            projectState.requestSeq++;
            projectState.fromFilter = false;
            setLoading(projectRefs.submit, false);
        });

        projectModalEl.addEventListener('shown.bs.modal', function () {
            if (projectRefs.submit.disabled) {
                return;
            }
            var active = document.activeElement;
            if (!active || !projectModalEl.contains(active) || active === projectModalEl) {
                projectRefs.name.focus({ preventScroll: true });
            }
        });

        projectForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(projectForm);
            resetBanner(projectRefs.error);

            var errors = {};
            var companyId = projectRefs.company.value;
            var name = projectRefs.name.value.trim();
            if (!companyId) {
                errors.company_id = 'Choose a company for this project.';
            }
            if (name === '') {
                errors.name = 'Project name is required.';
            }
            if (Object.keys(errors).length) {
                showFieldErrors(projectForm, errors);
                focusFirstError(projectForm, errors);
                return;
            }

            setLoading(projectRefs.submit, true, 'Saving…');
            api('project.save', {
                body: {
                    id: projectRefs.id.value || '',
                    company_id: companyId,
                    name: name
                }
            }).then(function (res) {
                queueFlash(res.message || 'Project saved successfully.', 'success');
                if (projectState.fromFilter && res.project && res.project.id) {
                    projectState.fromFilter = false;
                    var url = new URL(window.location.href);
                    ['company', 'q', 'platform', 'sort', 'p'].forEach(function (key) {
                        url.searchParams.delete(key);
                    });
                    url.searchParams.set('project', res.project.id);
                    window.location.href = url.toString();
                    return;
                }
                window.location.reload();
            }).catch(function (err) {
                setLoading(projectRefs.submit, false);
                handleApiError(err, projectForm, projectRefs.error);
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
        project: document.getElementById('chatProject'),
        projectHint: document.getElementById('chatProjectHint'),
        customWrap: document.getElementById('chatCustomWrap'),
        customPlatform: document.getElementById('chatCustomPlatform'),
        url: document.getElementById('chatUrl'),
        description: document.getElementById('chatDescription'),
        favorite: document.getElementById('chatFavorite'),
        submit: document.getElementById('chatSubmit')
    } : null;

    var chatState = { requestSeq: 0 };

    var appProjects = Array.isArray(APP.projects) ? APP.projects : [];

    function syncChatProjectOptions(selectedId) {
        if (!chatRefs || !chatRefs.project) {
            return;
        }
        var select = chatRefs.project;
        var companyId = chatRefs.company.value;
        var projects = companyId ? appProjects.filter(function (p) {
            return String(p.company_id) === String(companyId);
        }) : [];

        select.innerHTML = '';
        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = !companyId
            ? 'Select company first'
            : (projects.length ? 'Select project' : 'No projects in this company');
        select.appendChild(placeholder);

        projects.forEach(function (p) {
            var opt = document.createElement('option');
            opt.value = String(p.id);
            opt.textContent = p.name;
            select.appendChild(opt);
        });

        var noProjects = !!companyId && projects.length === 0;
        if (chatRefs.projectHint) {
            chatRefs.projectHint.hidden = !noProjects;
        }

        var wanted = selectedId ? String(selectedId) : '';
        var hasWanted = !!wanted && projects.some(function (p) { return String(p.id) === wanted; });
        if (hasWanted) {
            select.value = wanted;
        } else if (projects.length === 1) {
            select.value = String(projects[0].id);
        } else {
            select.value = '';
        }
    }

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
        syncChatProjectOptions('');
        updateChatCompanyGuard();
    }

    function fillChatForm(chat) {
        if (!chatRefs || !chat) {
            return;
        }
        chatRefs.id.value = String(chat.id || '');
        chatRefs.name.value = chat.name || '';
        chatRefs.company.value = String(chat.company_id || '');
        syncChatProjectOptions(chat.project_id || '');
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

        if (chatRefs.company && chatRefs.project) {
            chatRefs.company.addEventListener('change', function () {
                syncChatProjectOptions('');
                var feedback = fieldFeedback(chatForm, 'project_id');
                if (feedback) {
                    feedback.textContent = '';
                }
                chatRefs.project.classList.remove('is-invalid');
                resetBanner(chatRefs.error);
            });
        }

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
                chatRefs.subtitle.textContent = 'Save an external conversation link under a project.';
                var preset = trigger && trigger.dataset ? trigger.dataset.companyId : '';
                var presetProject = trigger && trigger.dataset ? trigger.dataset.projectId : '';
                if (preset) {
                    var option = Array.prototype.find.call(chatRefs.company.options, function (opt) {
                        return opt.value === String(preset);
                    });
                    if (option) {
                        chatRefs.company.value = String(preset);
                    }
                }
                if (presetProject) {
                    syncChatProjectOptions(presetProject);
                } else {
                    syncChatProjectOptions('');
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
            var projectId = chatRefs.project ? chatRefs.project.value : '';
            var platform = selectedPlatform();
            var customPlatform = chatRefs.customPlatform.value.trim();
            var url = chatRefs.url.value.trim();

            if (name === '') {
                errors.name = 'Chat name is required.';
            }
            if (!companyId) {
                errors.company_id = 'Choose a company for this chat.';
            }
            if (!projectId) {
                errors.project_id = 'Choose a project for this chat.';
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
                    project_id: projectId,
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

        function openConfirm(trigger) {
            var actionType = trigger.getAttribute('data-action');
            var isCompany = actionType === 'delete-company';
            var isProject = actionType === 'delete-project';
            var isClient = actionType === 'delete-client';
            var isMember = actionType === 'delete-member';
            var name = trigger.getAttribute('data-name') || 'this item';
            var chats = parseInt(trigger.getAttribute('data-chats') || '0', 10) || 0;

            pending = {
                type: isCompany ? 'company' : (isProject ? 'project' : (isClient ? 'client' : (isMember ? 'member' : 'chat'))),
                id: trigger.getAttribute('data-id') || '',
                name: name,
                redirect: trigger.getAttribute('data-redirect') || ''
            };

            if (isCompany) {
                titleEl.textContent = 'Delete this company?';
                messageEl.textContent = chats > 0
                    ? '“' + name + '” and its ' + chats + ' saved ' + (chats === 1 ? 'chat' : 'chats') + ' will be permanently deleted. This can’t be undone.'
                    : '“' + name + '” will be permanently deleted. This can’t be undone.';
            } else if (isProject) {
                titleEl.textContent = 'Delete this project?';
                messageEl.textContent = chats > 0
                    ? '“' + name + '” will be deleted. Its ' + chats + ' saved ' + (chats === 1 ? 'chat' : 'chats') + ' will stay under the company without a project. This can’t be undone.'
                    : '“' + name + '” will be deleted. This can’t be undone.';
            } else if (isClient) {
                titleEl.textContent = 'Delete this client?';
                messageEl.textContent = '“' + name + '” will lose access and their login will be permanently deleted. This can’t be undone.';
            } else if (isMember) {
                titleEl.textContent = 'Remove this team member?';
                messageEl.textContent = '“' + name + '” will lose access to your workspace right away. This can’t be undone.';
            } else {
                titleEl.textContent = 'Delete this chat?';
                messageEl.textContent = '“' + name + '” will be permanently deleted. This can’t be undone.';
            }
            setLoading(actionBtn, false);
            var labelSpan = actionBtn.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = isCompany ? 'Delete company' : (isProject ? 'Delete project' : (isClient ? 'Delete client' : (isMember ? 'Remove member' : 'Delete chat')));
                actionBtn.dataset.idleLabel = labelSpan.textContent;
            }
            if (bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show(trigger);
            }
        }

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-action="delete-company"], [data-action="delete-chat"], [data-action="delete-project"], [data-action="delete-client"], [data-action="delete-member"]');
            if (!trigger) {
                return;
            }
            e.preventDefault();
            var parentModal = trigger.closest('.modal.show');
            if (parentModal && parentModal !== modalEl && bootstrap) {
                var parentInstance = bootstrap.Modal.getInstance(parentModal);
                if (parentInstance) {
                    parentModal.addEventListener('hidden.bs.modal', function () {
                        openConfirm(trigger);
                    }, { once: true });
                    parentInstance.hide();
                    return;
                }
            }
            openConfirm(trigger);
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
            var action = current.type === 'company' ? 'company.delete' : (current.type === 'project' ? 'project.delete' : (current.type === 'client' ? 'client.delete' : (current.type === 'member' ? 'member.delete' : 'chat.delete')));
            setLoading(actionBtn, true, 'Deleting…');
            api(action, { body: { id: current.id } }).then(function (res) {
                pending = null;
                queueFlash(res.message || 'Deleted successfully.', 'success');
                if (current.redirect) {
                    window.location.href = current.redirect;
                    return;
                }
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
     * Client accounts (admin dashboard)
     * ------------------------------------------------------------------ */

    var clientModalEl = document.getElementById('clientModal');
    var clientForm = document.getElementById('clientForm');
    var clientRefs = clientForm ? {
        title: document.getElementById('clientModalTitle'),
        subtitle: document.getElementById('clientModalSubtitle'),
        error: document.getElementById('clientFormError'),
        id: document.getElementById('clientId'),
        name: document.getElementById('clientName'),
        username: document.getElementById('clientUsername'),
        email: document.getElementById('clientEmail'),
        password: document.getElementById('clientPassword'),
        passwordReq: document.getElementById('clientPasswordReq'),
        passwordHint: document.getElementById('clientPasswordHint'),
        plan: document.getElementById('clientPlan'),
        status: document.getElementById('clientStatus'),
        endsAt: document.getElementById('clientEndsAt'),
        submit: document.getElementById('clientSubmit')
    } : null;
    var clientState = { requestSeq: 0 };

    function resetClientForm() {
        if (!clientRefs) {
            return;
        }
        clientForm.reset();
        clientRefs.id.value = '';
        resetBanner(clientRefs.error);
        clearFieldErrors(clientForm);
    }

    function fillClientForm(client) {
        if (!clientRefs || !client) {
            return;
        }
        clientRefs.id.value = client.id || '';
        clientRefs.name.value = client.display_name || '';
        clientRefs.username.value = client.username || '';
        clientRefs.email.value = client.email || '';
        clientRefs.plan.value = client.plan || 'starter';
        clientRefs.status.value = client.status || 'active';
        clientRefs.endsAt.value = client.ends_at || '';
    }

    function initClientModal() {
        if (!clientModalEl || !clientForm || !clientRefs) {
            return;
        }
        bindErrorClearing(clientForm, clientRefs.error);

        clientModalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var mode = trigger && trigger.dataset && trigger.dataset.mode ? trigger.dataset.mode : 'create';
            var seq = ++clientState.requestSeq;
            resetClientForm();

            if (mode === 'edit' && trigger && trigger.dataset.id) {
                clientRefs.title.textContent = 'Edit client';
                clientRefs.subtitle.textContent = 'Update account details, plan or subscription.';
                clientRefs.password.required = false;
                if (clientRefs.passwordReq) {
                    clientRefs.passwordReq.hidden = true;
                }
                clientRefs.password.placeholder = 'Leave blank to keep the current password';
                if (clientRefs.passwordHint) {
                    clientRefs.passwordHint.textContent = 'Only fill this to set a new password for the client.';
                }
                setLoading(clientRefs.submit, true, 'Loading…');
                api('client.get', { params: { id: trigger.dataset.id } }).then(function (res) {
                    if (seq !== clientState.requestSeq) {
                        return;
                    }
                    setLoading(clientRefs.submit, false);
                    fillClientForm(res.client);
                }).catch(function (err) {
                    if (seq !== clientState.requestSeq) {
                        return;
                    }
                    setLoading(clientRefs.submit, false);
                    handleApiError(err, clientForm, clientRefs.error);
                });
            } else {
                clientRefs.title.textContent = 'Add client';
                clientRefs.subtitle.textContent = 'Create a client login, subscription and private workspace.';
                clientRefs.password.required = true;
                if (clientRefs.passwordReq) {
                    clientRefs.passwordReq.hidden = false;
                }
                clientRefs.password.placeholder = 'At least 8 characters with a letter and a number';
                if (clientRefs.passwordHint) {
                    clientRefs.passwordHint.textContent = 'The client signs in with this on the client login page. Their workspace is private to them.';
                }
            }
        });

        clientModalEl.addEventListener('hidden.bs.modal', function () {
            clientState.requestSeq++;
            setLoading(clientRefs.submit, false);
        });

        clientForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(clientForm);
            resetBanner(clientRefs.error);

            var errors = {};
            var displayName = clientRefs.name.value.trim();
            var username = clientRefs.username.value.trim();
            var password = clientRefs.password.value;
            var id = clientRefs.id.value || '';
            if (displayName === '') {
                errors.display_name = 'Display name is required.';
            }
            if (username === '') {
                errors.username = 'Username is required.';
            } else if (!/^[A-Za-z0-9._-]{3,30}$/.test(username)) {
                errors.username = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
            }
            if (!id && password === '') {
                errors.password = 'Password is required for a new client.';
            } else if (password !== '' && (password.length < 8 || !/[A-Za-z]/.test(password) || !/\d/.test(password))) {
                errors.password = 'Password needs at least 8 characters with a letter and a number.';
            }
            if (Object.keys(errors).length) {
                showFieldErrors(clientForm, errors);
                focusFirstError(clientForm, errors);
                return;
            }

            setLoading(clientRefs.submit, true, 'Saving…');
            api('client.save', {
                body: {
                    id: id,
                    display_name: displayName,
                    username: username,
                    email: clientRefs.email.value.trim(),
                    password: password,
                    plan: clientRefs.plan.value,
                    subscription_status: clientRefs.status.value,
                    subscription_ends_at: clientRefs.endsAt.value
                }
            }).then(function (res) {
                queueFlash(res.message || 'Client saved successfully.', 'success');
                window.location.reload();
            }).catch(function (err) {
                setLoading(clientRefs.submit, false);
                handleApiError(err, clientForm, clientRefs.error);
            });
        });
    }

    function initClientStatusToggle() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-action="toggle-client-status"]');
            if (!btn) {
                return;
            }
            e.preventDefault();
            if (btn.dataset.busy === '1') {
                return;
            }
            btn.dataset.busy = '1';
            btn.disabled = true;
            api('client.toggle_status', { body: { id: btn.getAttribute('data-id') || '' } }).then(function (res) {
                queueFlash(res.message || 'Client status updated.', 'success');
                window.location.reload();
            }).catch(function (err) {
                delete btn.dataset.busy;
                btn.disabled = false;
                handleApiError(err);
            });
        });
    }

    /* ------------------------------------------------------------------
     * Team members (workspace owner)
     * ------------------------------------------------------------------ */

    var memberModalEl = document.getElementById('memberModal');
    var memberForm = document.getElementById('memberForm');
    var memberRefs = memberForm ? {
        title: document.getElementById('memberModalTitle'),
        subtitle: document.getElementById('memberModalSubtitle'),
        error: document.getElementById('memberFormError'),
        id: document.getElementById('memberId'),
        name: document.getElementById('memberName'),
        username: document.getElementById('memberUsername'),
        email: document.getElementById('memberEmail'),
        password: document.getElementById('memberPassword'),
        passwordReq: document.getElementById('memberPasswordReq'),
        passwordHint: document.getElementById('memberPasswordHint'),
        companiesAll: document.getElementById('memberCompaniesAll'),
        submit: document.getElementById('memberSubmit')
    } : null;
    var memberState = { requestSeq: 0 };

    function memberPermissionBoxes() {
        return $$('input[name="permissions[]"]', memberForm);
    }

    function memberCompanyBoxes() {
        return $$('input[name="company_ids[]"]', memberForm);
    }

    function memberCompanyPick(companyBox) {
        return companyBox ? companyBox.closest('.company-pick') : null;
    }

    function memberScopePanel(pick) {
        return pick ? pick.querySelector('.company-scope') : null;
    }

    function memberCompanyProjects(pick) {
        return pick ? $$('input[data-project-input]', pick) : [];
    }

    function memberCompanyChats(pick) {
        return pick ? $$('input[data-chat-input]', pick) : [];
    }

    function memberProjectChats(pick, projectGroup) {
        return projectGroup ? $$('input[data-chat-input]', projectGroup) : [];
    }

    function syncMemberProjectCard(projectBox) {
        if (!projectBox || projectBox.dataset.projectHasChats !== '1') {
            return;
        }
        var group = projectBox.closest('.scope-project');
        var chats = memberProjectChats(projectBox.closest('.company-pick'), group);
        var checked = chats.filter(function (box) { return box.checked; }).length;
        var partial = checked > 0 && checked < chats.length;
        projectBox.checked = chats.length > 0 && checked === chats.length;
        projectBox.indeterminate = partial;
        var card = projectBox.closest('.tick-card');
        if (card) {
            card.classList.toggle('is-partial', partial);
        }
    }

    function syncMemberProjectCards(pick) {
        memberCompanyProjects(pick).forEach(syncMemberProjectCard);
    }

    function setMemberCompanyOpen(pick, open, tickInner) {
        if (!pick) {
            return;
        }
        var panel = memberScopePanel(pick);
        var companyBox = pick.querySelector('input[name="company_ids[]"]');
        if (panel) {
            panel.hidden = !open;
        }
        pick.classList.toggle('is-open', open);
        pick.classList.remove('is-partial');
        if (companyBox && companyBox.checked !== open) {
            companyBox.checked = open;
        }
        var projects = memberCompanyProjects(pick);
        var chats = memberCompanyChats(pick);
        if (!open) {
            projects.forEach(function (box) {
                box.checked = false;
                box.indeterminate = false;
                var card = box.closest('.tick-card');
                if (card) {
                    card.classList.remove('is-partial');
                }
            });
            chats.forEach(function (box) { box.checked = false; });
        } else if (tickInner) {
            projects.forEach(function (box) {
                box.checked = true;
                box.indeterminate = false;
                var card = box.closest('.tick-card');
                if (card) {
                    card.classList.remove('is-partial');
                }
            });
            chats.forEach(function (box) { box.checked = true; });
        }
        syncMemberProjectCards(pick);
    }

    function syncMemberCompaniesAll() {
        if (!memberRefs || !memberRefs.companiesAll) {
            return;
        }
        var boxes = memberCompanyBoxes();
        var checked = boxes.filter(function (box) { return box.checked; }).length;
        memberRefs.companiesAll.checked = boxes.length > 0 && checked === boxes.length;
        memberRefs.companiesAll.indeterminate = checked > 0 && checked < boxes.length;
        var card = memberRefs.companiesAll.closest('.tick-card');
        if (card) {
            card.classList.toggle('is-partial', memberRefs.companiesAll.indeterminate);
        }
    }

    function resetMemberForm() {
        if (!memberRefs) {
            return;
        }
        memberForm.reset();
        memberRefs.id.value = '';
        memberPermissionBoxes().forEach(function (box) { box.checked = false; });
        memberCompanyBoxes().forEach(function (box) {
            box.checked = false;
            var pick = memberCompanyPick(box);
            var panel = memberScopePanel(pick);
            if (panel) {
                panel.hidden = true;
            }
            if (pick) {
                pick.classList.remove('is-open', 'is-partial');
            }
        });
        memberCompanyBoxes().forEach(function (box) {
            var pick = memberCompanyPick(box);
            memberCompanyProjects(pick).forEach(function (p) {
                p.checked = false;
                p.indeterminate = false;
                var card = p.closest('.tick-card');
                if (card) {
                    card.classList.remove('is-partial');
                }
            });
            memberCompanyChats(pick).forEach(function (c) { c.checked = false; });
            syncMemberProjectCards(pick);
        });
        syncMemberCompaniesAll();
        resetBanner(memberRefs.error);
        clearFieldErrors(memberForm);
    }

    function fillMemberForm(member) {
        if (!memberRefs || !member) {
            return;
        }
        resetMemberForm();
        memberRefs.id.value = member.id || '';
        memberRefs.name.value = member.display_name || '';
        memberRefs.username.value = member.username || '';
        memberRefs.email.value = member.email || '';
        var perms = member.permissions || [];
        memberPermissionBoxes().forEach(function (box) {
            box.checked = perms.indexOf(box.value) !== -1;
        });
        var companyIds = (member.company_ids || []).map(String);
        memberCompanyBoxes().forEach(function (box) {
            var open = companyIds.indexOf(box.value) !== -1;
            box.checked = open;
            var pick = memberCompanyPick(box);
            var panel = memberScopePanel(pick);
            if (panel) {
                panel.hidden = !open;
            }
            if (pick) {
                pick.classList.toggle('is-open', open);
            }
        });
        var projectIds = (member.project_ids || []).map(String);
        var chatIds = (member.chat_ids || []).map(String);
        memberCompanyChats(memberForm).forEach(function (box) {
            box.checked = chatIds.indexOf(box.value) !== -1;
        });
        memberCompanyProjects(memberForm).forEach(function (box) {
            box.checked = projectIds.indexOf(box.value) !== -1;
            syncMemberProjectCard(box);
        });
        syncMemberCompaniesAll();
    }

    function initMemberModal() {
        if (!memberModalEl || !memberForm || !memberRefs) {
            return;
        }
        bindErrorClearing(memberForm, memberRefs.error);

        memberForm.addEventListener('change', function (e) {
            var target = e.target;
            if (!target) {
                return;
            }
            if (target.name === 'company_ids[]') {
                var pick = memberCompanyPick(target);
                setMemberCompanyOpen(pick, target.checked, target.checked);
                if (pick) {
                    pick.classList.remove('is-partial');
                }
                syncMemberCompaniesAll();
                var feedback = fieldFeedback(memberForm, 'company_ids');
                if (feedback) {
                    feedback.textContent = '';
                }
            }
            if (target.matches && target.matches('input[data-project-input]')) {
                var projectPick = target.closest('.company-pick');
                if (target.dataset.projectHasChats === '1') {
                    var group = target.closest('.scope-project');
                    memberProjectChats(projectPick, group).forEach(function (box) {
                        box.checked = target.checked;
                    });
                    syncMemberProjectCard(target);
                }
            }
            if (target.matches && target.matches('input[data-chat-input]')) {
                var chatPick = target.closest('.company-pick');
                var chatProjectId = target.dataset.chatProject;
                if (chatPick && chatProjectId && chatProjectId !== '0') {
                    var parentBox = chatPick.querySelector('input[data-project-input][value="' + chatProjectId + '"]');
                    syncMemberProjectCard(parentBox);
                }
            }
            if (target.name === 'permissions[]') {
                var permFeedback = fieldFeedback(memberForm, 'permissions');
                if (permFeedback) {
                    permFeedback.textContent = '';
                }
            }
        });

        if (memberRefs.companiesAll) {
            memberRefs.companiesAll.addEventListener('change', function () {
                var checked = memberRefs.companiesAll.checked;
                memberCompanyBoxes().forEach(function (box) {
                    box.checked = checked;
                    setMemberCompanyOpen(memberCompanyPick(box), checked, checked);
                    var pick = memberCompanyPick(box);
                    if (pick) {
                        pick.classList.remove('is-partial');
                    }
                });
                memberRefs.companiesAll.indeterminate = false;
                var allCard = memberRefs.companiesAll.closest('.tick-card');
                if (allCard) {
                    allCard.classList.remove('is-partial');
                }
                var feedback = fieldFeedback(memberForm, 'company_ids');
                if (feedback) {
                    feedback.textContent = '';
                }
            });
        }

        memberModalEl.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var mode = trigger && trigger.dataset && trigger.dataset.mode ? trigger.dataset.mode : 'create';
            var seq = ++memberState.requestSeq;
            resetMemberForm();

            if (mode === 'edit' && trigger && trigger.dataset.id) {
                memberRefs.title.textContent = 'Edit team member';
                memberRefs.subtitle.textContent = 'Update their details, permissions or company access.';
                memberRefs.password.required = false;
                if (memberRefs.passwordReq) {
                    memberRefs.passwordReq.hidden = true;
                }
                memberRefs.password.placeholder = 'Leave blank to keep the current password';
                if (memberRefs.passwordHint) {
                    memberRefs.passwordHint.textContent = 'Only fill this to set a new password for this member.';
                }
                setLoading(memberRefs.submit, true, 'Loading…');
                api('member.get', { params: { id: trigger.dataset.id } }).then(function (res) {
                    if (seq !== memberState.requestSeq) {
                        return;
                    }
                    setLoading(memberRefs.submit, false);
                    fillMemberForm(res.member);
                }).catch(function (err) {
                    if (seq !== memberState.requestSeq) {
                        return;
                    }
                    setLoading(memberRefs.submit, false);
                    handleApiError(err, memberForm, memberRefs.error);
                });
            } else {
                memberRefs.title.textContent = 'Add team member';
                memberRefs.subtitle.textContent = 'Give someone access to your workspace with their own login.';
                memberRefs.password.required = true;
                if (memberRefs.passwordReq) {
                    memberRefs.passwordReq.hidden = false;
                }
                memberRefs.password.placeholder = '8+ characters, letter + number';
                if (memberRefs.passwordHint) {
                    memberRefs.passwordHint.textContent = 'They sign in with this on the client login page.';
                }
            }
        });

        memberModalEl.addEventListener('hidden.bs.modal', function () {
            memberState.requestSeq++;
            setLoading(memberRefs.submit, false);
        });

        memberForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(memberForm);
            resetBanner(memberRefs.error);

            var errors = {};
            var displayName = memberRefs.name.value.trim();
            var username = memberRefs.username.value.trim();
            var password = memberRefs.password.value;
            var id = memberRefs.id.value || '';
            if (displayName === '') {
                errors.display_name = 'Full name is required.';
            }
            if (username === '') {
                errors.username = 'Username is required.';
            } else if (!/^[A-Za-z0-9._-]{3,30}$/.test(username)) {
                errors.username = 'Use 3–30 letters, numbers, dots, dashes or underscores.';
            }
            if (!id && password === '') {
                errors.password = 'Password is required for a new team member.';
            } else if (password !== '' && (password.length < 8 || !/[A-Za-z]/.test(password) || !/\d/.test(password))) {
                errors.password = 'Password needs at least 8 characters with a letter and a number.';
            }
            var permissions = memberPermissionBoxes().filter(function (box) { return box.checked; }).map(function (box) { return box.value; });
            var companyIds = memberCompanyBoxes().filter(function (box) { return box.checked; }).map(function (box) { return box.value; });
            if (!companyIds.length) {
                errors.company_ids = 'Tick at least one company this member can access.';
            }
            var projectIds = $$('input[data-project-input]', memberForm).filter(function (box) {
                return box.checked && companyIds.indexOf(box.dataset.projectCompany) !== -1;
            }).map(function (box) { return box.value; });
            var chatIds = $$('input[data-chat-input]', memberForm).filter(function (box) {
                return box.checked && companyIds.indexOf(box.dataset.chatCompany) !== -1;
            }).map(function (box) { return box.value; });
            if (Object.keys(errors).length) {
                showFieldErrors(memberForm, errors);
                focusFirstError(memberForm, errors);
                return;
            }

            setLoading(memberRefs.submit, true, 'Saving…');
            api('member.save', {
                body: {
                    id: id,
                    display_name: displayName,
                    username: username,
                    email: memberRefs.email.value.trim(),
                    password: password,
                    permissions: permissions,
                    company_ids: companyIds,
                    project_ids: projectIds,
                    chat_ids: chatIds
                }
            }).then(function (res) {
                queueFlash(res.message || 'Team member saved successfully.', 'success');
                window.location.reload();
            }).catch(function (err) {
                setLoading(memberRefs.submit, false);
                handleApiError(err, memberForm, memberRefs.error);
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
        if (!modalEl || !input || !resultsEl || !document.querySelector('[data-open-search]')) {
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
                if (item.prompt) {
                    a.dataset.prompt = item.prompt;
                }
                a.dataset.chatName = item.name || '';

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
                if (select.value === '__add_project' || select.value === '__delete_project') {
                    return;
                }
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

    function initFilterAddProject() {
        var select = document.querySelector('#chatFilters select[name="project"]');
        if (!select || !projectModalEl) {
            return;
        }
        var last = select.dataset.currentValue || '';
        select.addEventListener('change', function () {
            if (select.value === '__delete_project') {
                select.value = last;
                openFilterDeleteProject(last);
                return;
            }
            if (select.value !== '__add_project') {
                last = select.value;
                return;
            }
            select.value = last;
            var companySelect = select.form ? select.form.querySelector('select[name="company"]') : null;
            var starter = document.createElement('button');
            starter.type = 'button';
            starter.dataset.mode = 'create';
            if (companySelect && companySelect.value) {
                starter.dataset.companyId = companySelect.value;
            }
            projectState.fromFilter = true;
            bootstrap.Modal.getOrCreateInstance(projectModalEl).show(starter);
        });
    }

    function openFilterDeleteProject(projectId) {
        if (projectId) {
            var projects = (window.PROMPT_APP && window.PROMPT_APP.projects) || [];
            for (var i = 0; i < projects.length; i++) {
                if (String(projects[i].id) === String(projectId)) {
                    var url = new URL(window.location.href);
                    url.searchParams.delete('project');
                    var starter = document.createElement('button');
                    starter.type = 'button';
                    starter.hidden = true;
                    starter.dataset.action = 'delete-project';
                    starter.dataset.id = String(projects[i].id);
                    starter.dataset.name = projects[i].name || 'this project';
                    starter.dataset.chats = String(projects[i].chat_count || 0);
                    starter.dataset.redirect = url.toString();
                    document.body.appendChild(starter);
                    starter.click();
                    document.body.removeChild(starter);
                    return;
                }
            }
        }
        var picker = document.getElementById('projectDeleteModal');
        if (picker && bootstrap) {
            bootstrap.Modal.getOrCreateInstance(picker).show();
        }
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
        $$('.chat-list').forEach(function (list) {
            if (list.querySelector('[data-chat-drag]')) {
                initDragSort(list, {
                    rowSelector: '.chat-row',
                    handleSelector: '[data-chat-drag]',
                    idAttr: 'data-chat-id',
                    action: 'chat.reorder',
                    errorMessage: 'Could not save the chat order.'
                });
            }
        });
        initCompanyCards();
        initCopyButtons();
        initPromptOnOpen();
        initPasswordToggles();
        initCompanyModal();
        initProjectModal();
        initChatModal();
        initClientModal();
        initMemberModal();
        initClientStatusToggle();
        initDeleteConfirm();
        initFavoriteToggle();
        initPalette();
        initSettings();
        initAutoSubmit();
        initFilterAddProject();

        hydrateIcons(document);
        consumeFlashes();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
