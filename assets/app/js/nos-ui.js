/* ==========================================================================
   NOS UI Runtime — Theme Manager, Command Palette (Ctrl+K),
   Unified Toast System (with $.toast & show*Toast shims), Auto-Tables
   ========================================================================== */
(function (window, document) {
    'use strict';

    var THEME_KEY = 'nos.theme';

    /* ---------- 1. Instant Theme Sync (Light / Dark Mode) ---------- */
    function getStoredTheme() {
        try {
            return localStorage.getItem(THEME_KEY) || 'light';
        } catch (e) {
            return 'light';
        }
    }

    function applyTheme(theme) {
        var t = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
        try {
            localStorage.setItem(THEME_KEY, t);
        } catch (e) {}
        updateThemeButtons(t);
    }

    function updateThemeButtons(t) {
        var btns = document.querySelectorAll('[data-nos-theme-toggle]');
        for (var i = 0; i < btns.length; i++) {
            var btn = btns[i];
            btn.setAttribute('aria-label', t === 'dark' ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap');
            btn.setAttribute('title', t === 'dark' ? 'Mode Terang' : 'Mode Gelap');
            var sun = btn.querySelector('.nos-icon-sun');
            var moon = btn.querySelector('.nos-icon-moon');
            var lbl = btn.querySelector('.nos-theme-label');
            if (sun && moon) {
                sun.style.display = t === 'dark' ? 'inline-flex' : 'none';
                moon.style.display = t === 'dark' ? 'none' : 'inline-flex';
            }
            if (lbl) {
                lbl.textContent = t === 'dark' ? 'Mode Terang' : 'Mode Gelap';
            }
        }
    }

    function toggleTheme() {
        var cur = document.documentElement.getAttribute('data-theme') || getStoredTheme();
        applyTheme(cur === 'dark' ? 'light' : 'dark');
    }

    /* ---------- 2. Unified Executive Toast System ---------- */
    var TOAST_ICONS = {
        success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        danger:  '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        warning: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info:    '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    function getToastContainer() {
        var el = document.getElementById('nosToastContainer');
        if (!el) {
            el = document.createElement('div');
            el.id = 'nosToastContainer';
            el.className = 'nos-toast-container';
            el.setAttribute('aria-live', 'polite');
            document.body.appendChild(el);
        }
        return el;
    }

    function showToast(opts) {
        if (typeof opts === 'string') {
            opts = { text: opts };
        }
        opts = opts || {};
        var rawIcon = String(opts.icon || opts.type || 'info').toLowerCase();
        var variant = 'info';
        if (rawIcon === 'success') variant = 'success';
        else if (rawIcon === 'error' || rawIcon === 'danger') variant = 'danger';
        else if (rawIcon === 'warning') variant = 'warning';

        var heading = opts.heading || opts.title || (
            variant === 'success' ? 'Berhasil' :
            variant === 'danger' ? 'Gagal' :
            variant === 'warning' ? 'Perhatian' : 'Informasi'
        );
        var content = opts.html != null ? String(opts.html) : (opts.text != null ? String(opts.text) : '');
        var duration = opts.hideAfter === false ? 0 : (typeof opts.hideAfter === 'number' ? opts.hideAfter : 3800);

        var container = getToastContainer();
        var toast = document.createElement('div');
        toast.className = 'nos-toast nos-toast-' + variant;
        toast.innerHTML =
            '<div class="nos-toast-icon">' + (TOAST_ICONS[variant] || TOAST_ICONS.info) + '</div>' +
            '<div class="nos-toast-body">' +
                (heading ? '<div class="nos-toast-title"></div>' : '') +
                '<div class="nos-toast-msg"></div>' +
            '</div>' +
            '<button type="button" class="nos-toast-close" aria-label="Tutup">' +
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>' +
            '</button>';

        if (heading) {
            toast.querySelector('.nos-toast-title').textContent = heading;
        }
        toast.querySelector('.nos-toast-msg').innerHTML = content;

        var dismissed = false;
        function dismiss() {
            if (dismissed) return;
            dismissed = true;
            toast.classList.add('leaving');
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 190);
        }

        toast.querySelector('.nos-toast-close').addEventListener('click', dismiss);
        container.appendChild(toast);

        if (duration > 0) {
            setTimeout(dismiss, duration);
        }
        return { dismiss: dismiss };
    }

    // Legacy global shims (100% compatible with 90+ existing call sites)
    window.showSuccessToast = function (msg) { showToast({ heading: 'Berhasil', html: msg, icon: 'success' }); };
    window.showDangerToast  = function (msg) { showToast({ heading: 'Gagal', html: msg, icon: 'error' }); };
    window.showWarningToast = function (msg) { showToast({ heading: 'Perhatian', html: msg, icon: 'warning' }); };
    window.showInfoToast    = function (msg) { showToast({ heading: 'Informasi', html: msg, icon: 'info' }); };
    window.resetToastPosition = function () {};

    if (window.jQuery) {
        window.jQuery.toast = function (options) {
            return showToast(options);
        };
    }

    /* ---------- 3. Command Palette (Ctrl+K / Cmd+K) ---------- */
    var cmdItems = [];
    var cmdActiveIdx = 0;

    function collectSidebarCommands() {
        var links = document.querySelectorAll('.main-sidebar .nav-sidebar a[href]');
        var seen = {};
        var list = [];
        for (var i = 0; i < links.length; i++) {
            var a = links[i];
            var href = a.getAttribute('href');
            if (!href || href === '#' || href.indexOf('javascript:') === 0) continue;
            var label = (a.textContent || '').replace(/\s+/g, ' ').trim();
            if (!label || seen[href]) continue;
            seen[href] = true;
            var group = a.getAttribute('data-group') || 'Menu';
            list.push({ label: label, href: href, group: group });
        }
        cmdItems = list;
    }

    function renderCmdList(query) {
        var listEl = document.getElementById('nosCmdList');
        if (!listEl) return;
        var q = String(query || '').trim().toLowerCase();
        var filtered = cmdItems.filter(function (it) {
            return !q || it.label.toLowerCase().indexOf(q) !== -1 || it.group.toLowerCase().indexOf(q) !== -1;
        });

        cmdActiveIdx = 0;
        if (filtered.length === 0) {
            listEl.innerHTML = '<div class="text-center py-4 text-muted" style="font-size:0.84rem;">Tidak ada menu yang cocok dengan "<b>' +
                q.replace(/</g, '&lt;') + '</b>"</div>';
            return;
        }

        var html = '';
        for (var i = 0; i < filtered.length; i++) {
            var it = filtered[i];
            html += '<a class="nos-cmd-item' + (i === 0 ? ' active' : '') + '" href="' + it.href + '" data-idx="' + i + '">' +
                '<div class="nos-cmd-item-left">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>' +
                    '<span class="nos-cmd-item-label">' + it.label.replace(/</g, '&lt;') + '</span>' +
                '</div>' +
                '<span class="nos-cmd-item-group">' + it.group.replace(/</g, '&lt;') + '</span>' +
            '</a>';
        }
        listEl.innerHTML = html;
    }

    function openCmdPalette() {
        var backdrop = document.getElementById('nosCmdBackdrop');
        var input = document.getElementById('nosCmdInput');
        if (!backdrop || !input) return;
        if (!cmdItems.length) collectSidebarCommands();
        backdrop.classList.add('open');
        input.value = '';
        renderCmdList('');
        setTimeout(function () { input.focus(); }, 30);
    }

    function closeCmdPalette() {
        var backdrop = document.getElementById('nosCmdBackdrop');
        if (backdrop) backdrop.classList.remove('open');
    }

    function initCmdPalette() {
        var backdrop = document.getElementById('nosCmdBackdrop');
        var input = document.getElementById('nosCmdInput');
        if (!backdrop || !input) return;

        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeCmdPalette();
        });

        input.addEventListener('input', function () {
            renderCmdList(input.value);
        });

        input.addEventListener('keydown', function (e) {
            var items = backdrop.querySelectorAll('.nos-cmd-item');
            if (!items.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                items[cmdActiveIdx].classList.remove('active');
                cmdActiveIdx = (cmdActiveIdx + 1) % items.length;
                items[cmdActiveIdx].classList.add('active');
                items[cmdActiveIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                items[cmdActiveIdx].classList.remove('active');
                cmdActiveIdx = (cmdActiveIdx - 1 + items.length) % items.length;
                items[cmdActiveIdx].classList.add('active');
                items[cmdActiveIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (items[cmdActiveIdx]) window.location.href = items[cmdActiveIdx].getAttribute('href');
            } else if (e.key === 'Escape') {
                closeCmdPalette();
            }
        });

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'k') {
                e.preventDefault();
                if (backdrop.classList.contains('open')) closeCmdPalette();
                else openCmdPalette();
            } else if (e.key === 'Escape' && backdrop.classList.contains('open')) {
                closeCmdPalette();
            }
        });

        var triggers = document.querySelectorAll('[data-nos-cmd-open]');
        for (var i = 0; i < triggers.length; i++) {
            triggers[i].addEventListener('click', openCmdPalette);
        }
    }

    /* ---------- 4. Auto-Responsive Table Wrapper (Print-Safe) ---------- */
    function enhanceTables() {
        var tables = document.querySelectorAll('.content-wrapper .card-body table');
        for (var i = 0; i < tables.length; i++) {
            var tbl = tables[i];
            if (
                tbl.closest('.table-responsive, .nos-table-scroll, page, .note-editor, .jexcel_container, #print-preview, #print-area, [id*="print"]') ||
                tbl.classList.contains('jexcel') ||
                tbl.classList.contains('no-auto-wrap')
            ) {
                continue;
            }
            // Skip tiny layout tables without thead/th and <= 2 columns
            var rows = tbl.rows;
            if (!rows || rows.length === 0) continue;
            var hasHeader = tbl.querySelector('thead, th') !== null;
            var maxCols = 0;
            for (var r = 0; r < Math.min(rows.length, 3); r++) {
                if (rows[r].cells && rows[r].cells.length > maxCols) maxCols = rows[r].cells.length;
            }
            if (!hasHeader && maxCols <= 2) continue;

            var wrap = document.createElement('div');
            wrap.className = 'nos-table-scroll';
            tbl.parentNode.insertBefore(wrap, tbl);
            wrap.appendChild(tbl);
        }
    }

    /* ---------- 5. Shared Global Helpers ---------- */
    if (typeof window.logout !== 'function') {
        window.logout = function () {
            if (typeof window.swal !== 'undefined' || typeof window.Swal !== 'undefined') {
                var sw = window.Swal || window.swal;
                sw.fire({
                    title: 'Keluar dari Aplikasi?',
                    text: 'Sesi Anda saat ini akan diakhiri.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.value || result.isConfirmed) {
                        window.location.href = (typeof window.base_url !== 'undefined' ? window.base_url : '/') + 'logout';
                    }
                });
            } else if (window.confirm('Anda yakin ingin keluar?')) {
                window.location.href = (typeof window.base_url !== 'undefined' ? window.base_url : '/') + 'logout';
            }
        };
    }

    if (typeof window.formatTanggal !== 'function') {
        window.formatTanggal = function (date) {
            if (!date || date.indexOf(' ') === -1) return date || '';
            var dateArray = date.split(' ');
            var dPart = dateArray[0].split('-');
            var tPart = dateArray[1].split(':');
            var hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            var bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            var d = new Date(dPart[1] + '/' + dPart[2] + '/' + dPart[0]);
            return hari[d.getDay()] + ', ' + d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear() + ' ' + tPart[0] + ':' + tPart[1];
        };
    }

    /* ---------- Boot ---------- */
    function boot() {
        applyTheme(getStoredTheme());
        var themeBtns = document.querySelectorAll('[data-nos-theme-toggle]');
        for (var i = 0; i < themeBtns.length; i++) {
            themeBtns[i].addEventListener('click', function (e) {
                e.preventDefault();
                toggleTheme();
            });
        }
        initCmdPalette();
        enhanceTables();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    window.NosUI = {
        applyTheme: applyTheme,
        toggleTheme: toggleTheme,
        toast: showToast,
        openCommandPalette: openCmdPalette,
        closeCommandPalette: closeCmdPalette,
        enhanceTables: enhanceTables
    };
})(window, document);
