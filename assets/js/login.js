(function () {
    'use strict';

    var THEME_KEY = 'pv-theme';

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    /* ---------------- Theme ---------------- */
    function resolveTheme(pref) {
        if (pref === 'system') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return pref === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        var isDark = theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
            btn.setAttribute('title', isDark ? 'Switch to light theme' : 'Switch to dark theme');
        });
    }

    function currentPreference() {
        try {
            return localStorage.getItem(THEME_KEY) || 'light';
        } catch (e) {
            return 'light';
        }
    }

    function savePreference(pref) {
        try {
            localStorage.setItem(THEME_KEY, pref);
        } catch (e) { /* storage unavailable */ }
    }

    applyTheme(resolveTheme(currentPreference()));

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            savePreference(next);
            applyTheme(next);
        });
    });

    var systemMedia = window.matchMedia('(prefers-color-scheme: dark)');
    var onSystemChange = function () {
        if (currentPreference() === 'system') {
            applyTheme(resolveTheme('system'));
        }
    };
    if (typeof systemMedia.addEventListener === 'function') {
        systemMedia.addEventListener('change', onSystemChange);
    }

    /* ---------------- Password visibility ---------------- */
    function setPasswordVisibility(btn, input, visible) {
        input.type = visible ? 'text' : 'password';
        btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
        btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        var label = btn.querySelector('span');
        if (label) {
            label.textContent = visible ? 'Hide' : 'Show';
        }
        var icon = btn.querySelector('[data-lucide], svg');
        if (icon) {
            var replacement = document.createElement('i');
            replacement.setAttribute('data-lucide', visible ? 'eye-off' : 'eye');
            icon.replaceWith(replacement);
            refreshIcons();
        }
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        var selector = btn.getAttribute('data-toggle-password');
        var input = selector ? document.querySelector(selector) : null;
        if (!input) {
            return;
        }
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            setPasswordVisibility(btn, input, show);
            input.focus({ preventScroll: true });
            if (input.setSelectionRange && input.value) {
                try { input.setSelectionRange(input.value.length, input.value.length); } catch (e) {}
            }
        });
    });

    /* ---------------- Sign in form ---------------- */
    var form = document.getElementById('loginForm');
    var username = document.getElementById('username');
    var password = document.getElementById('password');
    var submit = document.getElementById('loginSubmit');
    var demoCards = Array.prototype.slice.call(document.querySelectorAll('[data-demo-card]'));

    function showFormError(message) {
        if (!form) {
            return;
        }
        var existing = form.parentElement.querySelector('.login-client-error');
        if (!existing) {
            existing = document.createElement('div');
            existing.className = 'form-banner form-banner-error login-error login-client-error';
            existing.setAttribute('role', 'alert');
            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', 'circle-alert');
            var text = document.createElement('span');
            existing.appendChild(icon);
            existing.appendChild(text);
            form.parentElement.insertBefore(existing, form);
            refreshIcons();
        }
        existing.querySelector('span').textContent = message;
    }

    function clearFormError() {
        document.querySelectorAll('.login-client-error').forEach(function (el) { el.remove(); });
    }

    function clearFieldError(field) {
        if (field) {
            field.classList.remove('is-invalid');
        }
    }

    function setFieldValue(field, value) {
        if (!field) {
            return;
        }
        field.value = value;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    }

    if (username && password) {
        [username, password].forEach(function (field) {
            field.addEventListener('input', function () {
                clearFieldError(field);
                clearFormError();
            });
        });
    }

    demoCards.forEach(function (card) {
        card.addEventListener('click', function () {
            if (!username || !password) {
                return;
            }
            setFieldValue(username, card.getAttribute('data-demo-username') || '');
            setFieldValue(password, card.getAttribute('data-demo-password') || '');
            clearFieldError(username);
            clearFieldError(password);
            clearFormError();
            demoCards.forEach(function (c) {
                c.classList.toggle('is-picked', c === card);
            });
            if (submit) {
                submit.classList.add('is-ready');
                submit.focus({ preventScroll: true });
            }
        });
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            var missing = [];
            if (username && username.value.trim() === '') {
                username.classList.add('is-invalid');
                missing.push(username);
            }
            if (password && password.value === '') {
                password.classList.add('is-invalid');
                missing.push(password);
            }
            if (missing.length) {
                event.preventDefault();
                showFormError(missing.length === 2
                    ? 'Please enter both your username and password.'
                    : (missing[0] === username ? 'Please enter your username.' : 'Please enter your password.'));
                missing[0].focus({ preventScroll: true });
                return;
            }
            if (submit) {
                submit.classList.add('is-loading');
                submit.setAttribute('aria-busy', 'true');
                window.setTimeout(function () { submit.disabled = true; }, 0);
            }
        });
    }

    window.addEventListener('pageshow', function () {
        if (submit) {
            submit.classList.remove('is-loading');
            submit.removeAttribute('aria-busy');
            submit.disabled = false;
        }
    });

    refreshIcons();
})();
