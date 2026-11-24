/**
 * Helper bersama untuk halaman penuh AI Chat & Floating AI Chat Widget GarudaCBT.
 * - Render Markdown aman (XSS-safe): heading, bold, italic, tabel, daftar, kode, blockquote, Arab RTL.
 * - Salin teks ke clipboard.
 * - Pembacaan CSRF cookie/token CodeIgniter.
 */
window.GarudaAiChatHelper = (function () {
    'use strict';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatInline(escapedText) {
        var s = escapedText;
        // Inline code `code`
        s = s.replace(/`([^`\n]+)`/g, '<code class="ai-inline-code">$1</code>');
        // Bold **text**
        s = s.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
        // Italic *text*
        s = s.replace(/(^|[^\*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>');
        return s;
    }

    function isArabicDominant(line) {
        var arabic = (line.match(/[\u0600-\u06FF]/g) || []).length;
        var latin  = (line.match(/[A-Za-z]/g) || []).length;
        return arabic >= 4 && arabic >= latin;
    }

    function isTableSeparator(line) {
        var t = line.trim();
        return /^\|?(\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?$/.test(t);
    }

    function parseTableRow(line) {
        var t = line.trim();
        if (t.startsWith('|')) t = t.slice(1);
        if (t.endsWith('|')) t = t.slice(0, -1);
        return t.split('|').map(function (c) { return c.trim(); });
    }

    function renderMarkdown(rawText) {
        var text = String(rawText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n');

        // 1. Pisahkan blok kode ```lang ... ``` terlebih dahulu
        var codeBlocks = [];
        text = text.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, function (_, lang, code) {
            var idx = codeBlocks.length;
            codeBlocks.push({
                lang: lang || 'teks',
                code: code.replace(/\n$/, '')
            });
            return '\n@@CODEBLOCK_' + idx + '@@\n';
        });

        var lines = text.split('\n');
        var html = [];
        var i = 0;

        while (i < lines.length) {
            var line = lines[i];
            var trimmed = line.trim();

            // Placeholder blok kode
            var cbMatch = trimmed.match(/^@@CODEBLOCK_(\d+)@@$/);
            if (cbMatch) {
                var cb = codeBlocks[parseInt(cbMatch[1], 10)];
                html.push(
                    '<div class="ai-code-wrap">' +
                        '<div class="ai-code-header">' +
                            '<span>' + escapeHtml(cb.lang) + '</span>' +
                            '<button type="button" class="btn btn-xs btn-outline-light ai-copy-code-btn" data-code="' + encodeURIComponent(cb.code) + '"><i class="far fa-copy mr-1"></i>Salin</button>' +
                        '</div>' +
                        '<pre class="ai-code-pre"><code>' + escapeHtml(cb.code) + '</code></pre>' +
                    '</div>'
                );
                i++;
                continue;
            }

            if (trimmed === '') {
                i++;
                continue;
            }

            // Garis horizontal
            if (/^([-*_]){3,}$/.test(trimmed)) {
                html.push('<hr class="my-2">');
                i++;
                continue;
            }

            // Heading # .. ####
            var hMatch = trimmed.match(/^(#{1,4})\s+(.+)$/);
            if (hMatch) {
                var lvl = Math.min(6, hMatch[1].length + 2);
                html.push('<h' + lvl + ' class="ai-md-h">' + formatInline(escapeHtml(hMatch[2])) + '</h' + lvl + '>');
                i++;
                continue;
            }

            // Tabel Markdown
            if (trimmed.indexOf('|') !== -1 && (i + 1) < lines.length && isTableSeparator(lines[i + 1])) {
                var headers = parseTableRow(trimmed);
                i += 2;
                var bodyRows = [];
                while (i < lines.length && lines[i].trim() !== '' && lines[i].indexOf('|') !== -1) {
                    bodyRows.push(parseTableRow(lines[i]));
                    i++;
                }
                var tbl = '<div class="table-responsive my-2"><table class="table table-bordered table-sm table-striped mb-0 ai-md-table"><thead><tr>';
                headers.forEach(function (h) {
                    tbl += '<th>' + formatInline(escapeHtml(h)) + '</th>';
                });
                tbl += '</tr></thead><tbody>';
                bodyRows.forEach(function (r) {
                    tbl += '<tr>';
                    for (var c = 0; c < headers.length; c++) {
                        tbl += '<td>' + formatInline(escapeHtml(r[c] || '')) + '</td>';
                    }
                    tbl += '</tr>';
                });
                tbl += '</tbody></table></div>';
                html.push(tbl);
                continue;
            }

            // Blockquote
            if (trimmed.startsWith('>')) {
                var bqLines = [];
                while (i < lines.length && lines[i].trim().startsWith('>')) {
                    bqLines.push(lines[i].trim().replace(/^>\s?/, ''));
                    i++;
                }
                html.push('<blockquote class="ai-md-quote">' + bqLines.map(function (l) { return formatInline(escapeHtml(l)); }).join('<br>') + '</blockquote>');
                continue;
            }

            // Unordered list (- atau *)
            if (/^[-*•]\s+/.test(trimmed)) {
                var ulItems = [];
                while (i < lines.length && /^[-*•]\s+/.test(lines[i].trim())) {
                    ulItems.push('<li>' + formatInline(escapeHtml(lines[i].trim().replace(/^[-*•]\s+/, ''))) + '</li>');
                    i++;
                }
                html.push('<ul class="ai-md-list">' + ulItems.join('') + '</ul>');
                continue;
            }

            // Ordered list (1. 2. ...)
            if (/^\d+\.\s+/.test(trimmed)) {
                var olItems = [];
                while (i < lines.length && /^\d+\.\s+/.test(lines[i].trim())) {
                    olItems.push('<li>' + formatInline(escapeHtml(lines[i].trim().replace(/^\d+\.\s+/, ''))) + '</li>');
                    i++;
                }
                html.push('<ol class="ai-md-list">' + olItems.join('') + '</ol>');
                continue;
            }

            // Paragraf Arab RTL
            if (isArabicDominant(trimmed)) {
                html.push('<p class="ai-arabic-rtl">' + escapeHtml(trimmed) + '</p>');
                i++;
                continue;
            }

            // Paragraf biasa (gabung baris non-khusus)
            var pLines = [];
            while (i < lines.length) {
                var cur = lines[i].trim();
                if (
                    cur === '' ||
                    /^@@CODEBLOCK_\d+@@$/.test(cur) ||
                    /^(#{1,4})\s+/.test(cur) ||
                    /^([-*_]){3,}$/.test(cur) ||
                    cur.startsWith('>') ||
                    /^[-*•]\s+/.test(cur) ||
                    /^\d+\.\s+/.test(cur) ||
                    isArabicDominant(cur) ||
                    (cur.indexOf('|') !== -1 && (i + 1) < lines.length && isTableSeparator(lines[i + 1]))
                ) {
                    break;
                }
                pLines.push(formatInline(escapeHtml(lines[i])));
                i++;
            }
            if (pLines.length) {
                html.push('<p class="ai-md-p">' + pLines.join('<br>') + '</p>');
            }
        }

        return html.join('');
    }

    function copyText(text, btnEl) {
        var onDone = function () {
            if (btnEl) {
                var orig = btnEl.innerHTML;
                btnEl.innerHTML = '<i class="fas fa-check mr-1"></i>Tersalin';
                setTimeout(function () { btnEl.innerHTML = orig; }, 1600);
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(onDone).catch(function () {
                fallbackCopy(text, onDone);
            });
        } else {
            fallbackCopy(text, onDone);
        }
    }

    function fallbackCopy(text, cb) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
        if (cb) cb();
    }

    function formatShortTime(datetimeStr) {
        if (!datetimeStr) return '';
        var parts = String(datetimeStr).split(' ');
        if (parts.length >= 2) {
            var hm = parts[1].split(':');
            return parts[0].slice(5) + ' ' + hm[0] + ':' + hm[1];
        }
        return datetimeStr;
    }

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? decodeURIComponent(match[2]) : '';
    }

    // Delegasi tombol salin blok kode global
    $(document).on('click', '.ai-copy-code-btn', function () {
        var code = decodeURIComponent($(this).attr('data-code') || '');
        copyText(code, this);
    });

    return {
        escapeHtml: escapeHtml,
        renderMarkdown: renderMarkdown,
        copyText: copyText,
        formatShortTime: formatShortTime,
        getCookie: getCookie
    };
})();
