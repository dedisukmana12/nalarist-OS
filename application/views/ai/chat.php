<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<style>
    .ai-chat-shell {
        display: flex;
        height: calc(100vh - 150px);
        min-height: 560px;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        overflow: hidden;
        background: #ffffff;
    }
    .ai-chat-sidebar {
        width: 285px;
        min-width: 265px;
        background: #f8f9fa;
        border-right: 1px solid #dee2e6;
        display: flex;
        flex-direction: column;
    }
    .ai-chat-sidebar-header {
        padding: 0.85rem;
        border-bottom: 1px solid #e9ecef;
    }
    .ai-session-list {
        flex: 1;
        overflow-y: auto;
        padding: 0.5rem;
    }
    .ai-session-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.55rem 0.65rem;
        border-radius: 0.4rem;
        cursor: pointer;
        margin-bottom: 0.25rem;
        transition: background 0.15s ease;
        border: 1px solid transparent;
    }
    .ai-session-item:hover {
        background: #e9ecef;
    }
    .ai-session-item.active {
        background: #e6f4f1;
        border-color: #20c997;
    }
    .ai-session-meta {
        flex: 1;
        min-width: 0;
        padding-right: 0.35rem;
    }
    .ai-session-title {
        font-size: 0.86rem;
        font-weight: 600;
        color: #212529;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ai-session-sub {
        font-size: 0.71rem;
        color: #6c757d;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }
    .ai-session-actions {
        display: none;
        flex-shrink: 0;
    }
    .ai-session-item:hover .ai-session-actions,
    .ai-session-item.active .ai-session-actions {
        display: flex;
        gap: 2px;
    }
    .ai-chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
        background: #ffffff;
    }
    .ai-chat-topbar {
        padding: 0.6rem 1rem;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
        background: #fcfdfd;
    }
    .ai-scope-switcher .btn {
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.28rem 0.65rem;
    }
    .ai-scope-switcher .btn-scope-kemenag.active {
        background: #0d9488;
        border-color: #0d9488;
        color: #fff;
    }
    .ai-scope-switcher .btn-scope-dinas.active {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #fff;
    }
    .ai-chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 1.2rem;
        background: #f4f6f9;
    }
    .ai-empty-state {
        max-width: 860px;
        margin: 0.75rem auto;
    }
    .ai-skill-card {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        border: 1px solid #dee2e6;
        height: 100%;
    }
    .ai-skill-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        border-color: #20c997;
    }
    .ai-msg-row {
        display: flex;
        margin-bottom: 1rem;
        align-items: flex-start;
    }
    .ai-msg-row.user {
        flex-direction: row-reverse;
    }
    .ai-msg-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
        color: #fff;
    }
    .ai-msg-row.user .ai-msg-avatar {
        background: #007bff;
        margin-left: 0.65rem;
    }
    .ai-msg-row.assistant .ai-msg-avatar {
        background: #20c997;
        margin-right: 0.65rem;
    }
    .ai-msg-bubble {
        max-width: 84%;
        border-radius: 0.65rem;
        padding: 0.75rem 1rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.07);
        font-size: 0.92rem;
        line-height: 1.55;
        word-wrap: break-word;
    }
    .ai-msg-row.user .ai-msg-bubble {
        background: #007bff;
        color: #ffffff;
        border-top-right-radius: 0.15rem;
    }
    .ai-msg-row.assistant .ai-msg-bubble {
        background: #ffffff;
        color: #212529;
        border: 1px solid #e3e6ea;
        border-top-left-radius: 0.15rem;
    }
    .ai-cited-box {
        margin-top: 0.65rem;
        padding-top: 0.45rem;
        border-top: 1px dashed #e3e6ea;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.32rem;
    }
    .ai-cited-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: #495057;
        margin-right: 2px;
    }
    .ai-cited-badge {
        font-size: 0.7rem;
        font-weight: 500;
        padding: 0.2rem 0.48rem;
        border-radius: 0.25rem;
        border: 1px solid transparent;
    }
    .ai-cited-badge.scope-kemenag {
        background: #e6f7f5;
        color: #0f766e;
        border-color: #99e2d8;
    }
    .ai-cited-badge.scope-dinas {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .ai-cited-badge.scope-umum {
        background: #f3f4f6;
        color: #374151;
        border-color: #d1d5db;
    }
    .ai-msg-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        margin-top: 0.45rem;
        padding-top: 0.35rem;
        border-top: 1px solid #f0f2f5;
        font-size: 0.74rem;
        color: #6c757d;
        gap: 0.5rem;
    }
    .ai-msg-row.user .ai-msg-footer {
        border-top-color: rgba(255, 255, 255, 0.22);
        color: rgba(255, 255, 255, 0.85);
        justify-content: flex-end;
    }
    .ai-md-p { margin-bottom: 0.55rem; }
    .ai-md-p:last-child { margin-bottom: 0; }
    .ai-md-h { font-weight: 700; margin: 0.75rem 0 0.4rem; color: #1b2a4a; }
    .ai-md-list { padding-left: 1.35rem; margin-bottom: 0.55rem; }
    .ai-md-quote {
        border-left: 3px solid #20c997;
        background: #f8fbfa;
        padding: 0.4rem 0.75rem;
        margin: 0.5rem 0;
        color: #495057;
    }
    .ai-md-table { font-size: 0.84rem; background: #fff; }
    .ai-md-table th { background: #e9f5f2; }
    .ai-inline-code {
        background: #f1f3f5;
        color: #c92a2a;
        padding: 0.1rem 0.32rem;
        border-radius: 0.25rem;
        font-size: 0.85em;
    }
    .ai-code-wrap {
        margin: 0.55rem 0;
        border-radius: 0.4rem;
        overflow: hidden;
        border: 1px solid #2d3436;
    }
    .ai-code-header {
        background: #2d3436;
        color: #dfe6e9;
        padding: 0.3rem 0.65rem;
        font-size: 0.75rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .ai-code-pre {
        background: #1e272e;
        color: #f5f6fa;
        padding: 0.75rem;
        margin: 0;
        overflow-x: auto;
        font-size: 0.82rem;
    }
    .ai-arabic-rtl {
        direction: rtl;
        text-align: right;
        font-size: 1.25rem;
        line-height: 2;
        font-family: 'Traditional Arabic', Calibri, serif;
        margin: 0.5rem 0;
        padding: 0.35rem 0.6rem;
        background: #f8faf9;
        border-right: 3px solid #20c997;
    }
    .ai-chat-composer {
        padding: 0.7rem 1rem;
        border-top: 1px solid #dee2e6;
        background: #ffffff;
    }
    .ai-composer-box {
        display: flex;
        align-items: flex-end;
        gap: 0.5rem;
    }
    #aiChatInput {
        resize: none;
        max-height: 160px;
        min-height: 44px;
        border-radius: 0.5rem;
        font-size: 0.92rem;
    }
    .ai-typing-dots span {
        display: inline-block;
        width: 7px;
        height: 7px;
        margin: 0 2px;
        background: #20c997;
        border-radius: 50%;
        animation: aiDotBounce 1.2s infinite ease-in-out both;
    }
    .ai-typing-dots span:nth-child(1) { animation-delay: -0.24s; }
    .ai-typing-dots span:nth-child(2) { animation-delay: -0.12s; }
    @keyframes aiDotBounce {
        0%, 80%, 100% { transform: scale(0.4); opacity: 0.4; }
        40% { transform: scale(1); opacity: 1; }
    }
    @media (max-width: 767.98px) {
        .ai-chat-shell {
            height: calc(100vh - 135px);
            position: relative;
        }
        .ai-chat-sidebar {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 20;
            transform: translateX(-100%);
            transition: transform 0.2s ease;
            box-shadow: 2px 0 14px rgba(0, 0, 0, 0.15);
        }
        .ai-chat-sidebar.open {
            transform: translateX(0);
        }
        .ai-msg-bubble {
            max-width: 93%;
        }
    }
</style>

<div class="content-wrapper bg-white pt-3">
    <section class="content">
        <div class="container-fluid">
            <?php if (!$ai_configured): ?>
                <div class="alert alert-warning py-2 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <b>Konfigurasi AI belum lengkap.</b>
                    <?php if ($is_admin): ?>
                        Silakan lengkapi API Key di menu <a href="<?= base_url('aigenerator') ?>" class="alert-link">Pengaturan AI</a> terlebih dahulu.
                    <?php else: ?>
                        Mohon hubungi Administrator sekolah untuk mengatur API Key di menu Pengaturan AI.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="ai-chat-shell my-shadow">
                <!-- Sidebar Riwayat Percakapan -->
                <div class="ai-chat-sidebar" id="aiChatSidebar">
                    <div class="ai-chat-sidebar-header">
                        <button type="button" class="btn btn-teal bg-teal btn-sm btn-block font-weight-bold mb-2" id="btnNewChat">
                            <i class="fas fa-plus mr-1"></i> Percakapan Baru
                        </button>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="aiSessionSearch" placeholder="Cari riwayat chat...">
                            <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                    </div>

                    <div class="ai-session-list" id="aiSessionList">
                        <div class="text-center text-muted py-4 small">
                            <i class="fas fa-spinner fa-spin mr-1"></i> Memuat riwayat...
                        </div>
                    </div>

                    <div class="p-2 border-top d-flex justify-content-between align-items-center bg-white">
                        <small class="text-muted"><i class="fas fa-database mr-1"></i>Tersimpan otomatis</small>
                        <button type="button" class="btn btn-xs btn-outline-danger" id="btnClearAllChats" title="Hapus seluruh riwayat Anda">
                            <i class="far fa-trash-alt mr-1"></i>Bersihkan
                        </button>
                    </div>
                </div>

                <!-- Area Chat Utama -->
                <div class="ai-chat-main">
                    <div class="ai-chat-topbar">
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-secondary d-md-none mr-2" id="btnToggleHistory" title="Riwayat Chat">
                                <i class="fas fa-bars"></i>
                            </button>
                            <div>
                                <div class="font-weight-bold text-dark" id="aiCurrentTitle" style="font-size: 0.96rem;">
                                    <i class="fas fa-robot text-teal mr-1"></i>AI Asisten Pendidikan
                                </div>
                                <small class="text-muted">
                                    Model: <code><?= html_escape($ai_model) ?></code>
                                    &bull; <span id="aiKbaStatusBadge" class="text-success font-weight-bold"><i class="fas fa-book mr-1"></i><span id="aiKbaCountVal">0</span> KBA Aktif</span>
                                    <?php if ($is_admin): ?>
                                        &bull; <a href="<?= base_url('aiknowledge') ?>"><i class="fas fa-brain mr-1"></i>Kelola KBA &amp; Skills</a>
                                        &bull; <a href="<?= base_url('aigenerator') ?>">Pengaturan AI</a>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>

                        <div class="d-flex align-items-center flex-wrap" style="gap: 0.45rem;">
                            <!-- Switcher Jalur Lembaga (SaaS Cross-Institution) -->
                            <div class="btn-group btn-group-sm ai-scope-switcher" role="group" aria-label="Jalur Lembaga">
                                <button type="button" class="btn btn-outline-secondary btn-scope-kemenag" data-scope="kemenag" title="Madrasah (KMA 1503 &amp; 6077/2025 KBC + Standar Nasional)">
                                    <i class="fas fa-mosque mr-1"></i>Kemenag (KBC)
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-scope-dinas" data-scope="dinas" title="Sekolah Dinas (BSKAP 046 &amp; 058/2025, Permendikdasmen 10, 12, 13/2025 &amp; 1/2026)">
                                    <i class="fas fa-school mr-1"></i>Dinas (Kemendikdasmen)
                                </button>
                            </div>

                            <!-- Pilihan Skill Dinamis per Scope -->
                            <select id="aiSkillSelect" class="form-control form-control-sm" style="width: auto; min-width: 190px; max-width: 245px;"></select>
                        </div>
                    </div>

                    <div class="ai-chat-messages" id="aiChatMessages">
                        <!-- Empty state + Kartu Skills Dinamis -->
                        <div class="ai-empty-state" id="aiEmptyState">
                            <div class="text-center mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-teal text-white mb-2" style="width: 54px; height: 54px; font-size: 1.45rem;">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <h4 class="font-weight-bold mb-1">Asisten AI Pendidikan<?= !empty($setting->sekolah) ? ' &mdash; ' . html_escape($setting->sekolah) : '' ?></h4>
                                <p class="text-muted mb-2 small" id="aiScopeSubtitle"></p>
                            </div>

                            <div class="row" id="aiSkillCardsGrid"></div>
                        </div>
                    </div>

                    <div class="ai-chat-composer">
                        <div class="ai-composer-box">
                            <textarea id="aiChatInput" class="form-control" rows="1" placeholder="Ketik pertanyaan atau instruksi untuk AI... (Enter untuk kirim, Shift+Enter untuk baris baru)"></textarea>
                            <button type="button" class="btn btn-teal bg-teal font-weight-bold px-3" id="btnSendAiChat" style="height: 44px;">
                                <i class="fas fa-paper-plane"></i><span class="d-none d-sm-inline ml-1">Kirim</span>
                            </button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 flex-wrap" style="gap: 0.35rem;">
                            <small class="text-muted" id="aiSkillHint">Skill aktif: <b>Asisten Pendidikan Umum</b></small>
                            <small class="text-muted"><span id="aiCharCount">0</span> / 12.000</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url('assets/app/js/ai_chat_common.js') ?>"></script>
<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    var DEFAULT_SCOPE = '<?= html_escape($default_scope) ?>';
    var SKILLS_BY_SCOPE = <?= json_encode($skills_by_scope) ?>;
    var KBA_COUNTS = <?= json_encode($kba_counts) ?>;
    var INITIAL_SESSION = <?= (int)$initial_session ?>;

    var currentScope = (DEFAULT_SCOPE === 'dinas') ? 'dinas' : 'kemenag';
    var currentSessionId = 0;
    var allSessions = [];
    var isSending = false;

    var $messages = $('#aiChatMessages');
    var $emptyState = $('#aiEmptyState');
    var $input = $('#aiChatInput');
    var $skillSel = $('#aiSkillSelect');
    var $sessionList = $('#aiSessionList');

    // Indeks global skill untuk lookup badge pada riwayat
    var allSkillsMap = {};
    ['dinas', 'kemenag'].forEach(function (sc) {
        (SKILLS_BY_SCOPE[sc] || []).forEach(function (sk) {
            allSkillsMap[sk.code] = sk;
        });
    });

    function getCsrfPayload() {
        var obj = {};
        obj[CSRF_NAME] = GarudaAiChatHelper.getCookie('csrf_cookie') || CSRF_HASH;
        return obj;
    }

    function getScopeSkills(scope) {
        return SKILLS_BY_SCOPE[scope] || [];
    }

    function findSkill(code, scope) {
        var list = getScopeSkills(scope || currentScope);
        for (var i = 0; i < list.length; i++) {
            if (list[i].code === code) return list[i];
        }
        return allSkillsMap[code] || (list[0] || { code: 'asisten_umum', label: 'Asisten Umum', short: 'Umum', color: 'teal', icon: 'fas fa-robot', starter: '' });
    }

    function applyScope(scope, preferredSkillCode) {
        currentScope = (scope === 'dinas') ? 'dinas' : 'kemenag';

        // Update tombol toggle
        $('.ai-scope-switcher .btn').removeClass('active');
        $('.ai-scope-switcher .btn[data-scope="' + currentScope + '"]').addClass('active');

        // Update jumlah KBA aktif & subtitle
        var kbaCount = KBA_COUNTS[currentScope] || 0;
        $('#aiKbaCountVal').text(kbaCount);
        if (currentScope === 'dinas') {
            $('#aiScopeSubtitle').html(
                '<span class="badge badge-primary mr-1">Mode Dinas / Kemendikdasmen</span> ' +
                'Dibekali KBA kanonik <b>BSKAP 046 &amp; 058/2025</b>, <b>Permendikdasmen 10, 12, 13/2025 &amp; 1/2026</b> (Deep Learning &amp; 8 Dimensi Profil Lulusan). Terisolasi dari regulasi Kemenag.'
            );
        } else {
            $('#aiScopeSubtitle').html(
                '<span class="badge badge-teal bg-teal mr-1">Mode Kemenag / Madrasah KBC</span> ' +
                'Dibekali KBA kanonik <b>KMA 1503/2025</b> &amp; <b>Kepdirjen Pendis 6077/2025 (Kurikulum Berbasis Cinta)</b> terpadu dengan standar nasional 2025/2026.'
            );
        }

        // Populate dropdown skills
        var list = getScopeSkills(currentScope);
        var prevCode = preferredSkillCode || $skillSel.val() || 'asisten_umum';
        var foundCode = null;
        var optHtml = '';
        list.forEach(function (sk) {
            if (sk.code === prevCode) foundCode = sk.code;
            var tag = (sk.scope === 'kemenag') ? ' [KBC]' : ((sk.scope === 'dinas') ? ' [Dinas]' : '');
            optHtml += '<option value="' + GarudaAiChatHelper.escapeHtml(sk.code) + '">' +
                GarudaAiChatHelper.escapeHtml(sk.label + tag) + '</option>';
        });
        $skillSel.html(optHtml);
        if (foundCode) {
            $skillSel.val(foundCode);
        } else if (list.length) {
            $skillSel.val(list[0].code);
        }
        updateSkillHint();

        // Populate kartu skill pada empty state
        var cardsHtml = '';
        list.forEach(function (sk) {
            var scopePill = '';
            if (sk.scope === 'kemenag') {
                scopePill = '<span class="badge badge-success float-right" style="font-size: 0.65rem;">Kemenag KBC</span>';
            } else if (sk.scope === 'dinas') {
                scopePill = '<span class="badge badge-primary float-right" style="font-size: 0.65rem;">Dinas</span>';
            }
            cardsHtml += '<div class="col-12 col-sm-6 col-lg-4 mb-3">' +
                '<div class="card ai-skill-card mb-0" data-skill="' + GarudaAiChatHelper.escapeHtml(sk.code) + '">' +
                    '<div class="card-body p-3">' +
                        '<div class="d-flex align-items-center mb-2">' +
                            '<span class="badge badge-' + GarudaAiChatHelper.escapeHtml(sk.color || 'teal') + ' p-2 mr-2">' +
                                '<i class="' + GarudaAiChatHelper.escapeHtml(sk.icon || 'fas fa-robot') + '"></i>' +
                            '</span>' +
                            '<div class="flex-grow-1" style="min-width:0;">' +
                                scopePill +
                                '<h6 class="font-weight-bold mb-0" style="font-size: 0.87rem;">' + GarudaAiChatHelper.escapeHtml(sk.label) + '</h6>' +
                            '</div>' +
                        '</div>' +
                        '<p class="text-muted mb-0" style="font-size: 0.78rem; line-height: 1.4;">' +
                            GarudaAiChatHelper.escapeHtml(sk.description || '') +
                        '</p>' +
                    '</div>' +
                '</div>' +
            '</div>';
        });
        $('#aiSkillCardsGrid').html(cardsHtml);
    }

    function updateSkillHint() {
        var code = $skillSel.val() || 'asisten_umum';
        var sk = findSkill(code, currentScope);
        var trackLbl = (currentScope === 'dinas') ? 'Dinas / Kemendikdasmen' : 'Kemenag / Madrasah KBC';
        $('#aiSkillHint').html(
            'Jalur: <b>' + trackLbl + '</b> &bull; Skill: <b>' + GarudaAiChatHelper.escapeHtml(sk.label) + '</b>'
        );
    }

    function autoResizeTextarea() {
        var el = $input[0];
        el.style.height = '44px';
        el.style.height = Math.min(el.scrollHeight, 160) + 'px';
        $('#aiCharCount').text($input.val().length);
    }

    function scrollToBottom() {
        $messages.scrollTop($messages[0].scrollHeight);
    }

    function renderCitedSources(sources) {
        if (!Array.isArray(sources) || !sources.length) return '';
        var badges = sources.map(function (s) {
            var sc = (s.scope === 'kemenag' || s.scope === 'dinas') ? s.scope : 'umum';
            var shortCode = s.doc_code || s.title || 'KBA';
            return '<span class="ai-cited-badge scope-' + sc + '" title="' + GarudaAiChatHelper.escapeHtml(s.title || shortCode) + '">' +
                '<i class="fas fa-book-open mr-1"></i>' + GarudaAiChatHelper.escapeHtml(shortCode) +
            '</span>';
        }).join('');
        return '<div class="ai-cited-box">' +
            '<span class="ai-cited-label"><i class="fas fa-check-circle text-teal mr-1"></i>Rujukan KBA:</span>' +
            badges +
        '</div>';
    }

    function renderMessageBubble(msg) {
        var isUser = msg.role === 'user';
        var avatarIcon = isUser ? 'fas fa-user' : 'fas fa-robot';
        var bodyHtml = isUser
            ? GarudaAiChatHelper.escapeHtml(msg.content).replace(/\n/g, '<br>')
            : GarudaAiChatHelper.renderMarkdown(msg.content);

        var citedHtml = !isUser ? renderCitedSources(msg.cited_sources) : '';

        var footerHtml = '';
        if (!isUser) {
            var metaParts = [];
            if (msg.model) metaParts.push('<span>' + GarudaAiChatHelper.escapeHtml(msg.model) + '</span>');
            if (msg.latency_ms) metaParts.push('<span>' + (msg.latency_ms / 1000).toFixed(1) + ' dtk</span>');
            if (msg.created_at) metaParts.push('<span>' + GarudaAiChatHelper.escapeHtml(GarudaAiChatHelper.formatShortTime(msg.created_at)) + '</span>');

            var docxBtn = (msg.id && parseInt(msg.id, 10) > 0)
                ? '<a href="' + base_url + 'aichat/export_docx/' + parseInt(msg.id, 10) + '" class="btn btn-xs btn-outline-primary" title="Unduh jawaban ini dalam format Microsoft Word (.docx) ber-kop lembaga">' +
                    '<i class="far fa-file-word mr-1"></i>Unduh Word</a>'
                : '';

            footerHtml = '<div class="d-flex flex-wrap" style="gap: 0.45rem;">' + metaParts.join(' &bull; ') + '</div>' +
                '<div class="d-flex align-items-center" style="gap: 0.35rem;">' +
                    docxBtn +
                    '<button type="button" class="btn btn-xs btn-outline-secondary ai-copy-msg-btn" data-raw="' + encodeURIComponent(msg.content || '') + '">' +
                        '<i class="far fa-copy mr-1"></i>Salin</button>' +
                '</div>';
        } else {
            footerHtml = '<span>' + GarudaAiChatHelper.escapeHtml(GarudaAiChatHelper.formatShortTime(msg.created_at)) + '</span>';
        }

        return '<div class="ai-msg-row ' + (isUser ? 'user' : 'assistant') + '">' +
            '<div class="ai-msg-avatar"><i class="' + avatarIcon + '"></i></div>' +
            '<div class="ai-msg-bubble">' +
                '<div class="ai-msg-body">' + bodyHtml + '</div>' +
                citedHtml +
                '<div class="ai-msg-footer">' + footerHtml + '</div>' +
            '</div>' +
        '</div>';
    }

    function renderTypingIndicator() {
        var lbl = (currentScope === 'dinas') ? 'Mencari KBA Dinas & menyusun jawaban...' : 'Mencari KBA Kemenag/KBC & menyusun jawaban...';
        return '<div class="ai-msg-row assistant" id="aiTypingRow">' +
            '<div class="ai-msg-avatar"><i class="fas fa-robot"></i></div>' +
            '<div class="ai-msg-bubble">' +
                '<div class="d-flex align-items-center" style="gap: 0.6rem;">' +
                    '<div class="ai-typing-dots"><span></span><span></span><span></span></div>' +
                    '<span class="text-muted small">' + lbl + '</span>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function renderSessionList(filterText) {
        var q = String(filterText || '').toLowerCase().trim();
        var filtered = allSessions.filter(function (s) {
            if (!q) return true;
            return (s.title || '').toLowerCase().indexOf(q) !== -1 ||
                   (s.last_preview || '').toLowerCase().indexOf(q) !== -1;
        });

        if (!filtered.length) {
            $sessionList.html(
                '<div class="text-center text-muted py-4 px-2 small">' +
                    '<i class="far fa-comments d-block mb-2" style="font-size: 1.5rem; opacity: 0.5;"></i>' +
                    (q ? 'Tidak ada percakapan yang cocok.' : 'Belum ada riwayat percakapan.<br>Pilih Skill atau mulai chat di kanan.') +
                '</div>'
            );
            return;
        }

        var html = '';
        filtered.forEach(function (s) {
            var isActive = parseInt(s.id, 10) === parseInt(currentSessionId, 10);
            var sk = findSkill(s.preset || 'asisten_umum', s.scope || currentScope);
            var scopeBadge = (s.scope === 'dinas')
                ? '<span class="badge badge-primary mr-1" style="font-size: 0.62rem;">Dinas</span>'
                : '<span class="badge badge-success mr-1" style="font-size: 0.62rem;">Kemenag</span>';
            html += '<div class="ai-session-item ' + (isActive ? 'active' : '') + '" data-id="' + s.id + '">' +
                '<div class="ai-session-meta">' +
                    '<div class="ai-session-title">' + GarudaAiChatHelper.escapeHtml(s.title) + '</div>' +
                    '<div class="ai-session-sub">' +
                        scopeBadge +
                        '<span class="badge badge-' + GarudaAiChatHelper.escapeHtml(sk.color || 'secondary') + ' mr-1" style="font-size: 0.62rem;">' + GarudaAiChatHelper.escapeHtml(sk.short || 'Umum') + '</span>' +
                        GarudaAiChatHelper.escapeHtml(GarudaAiChatHelper.formatShortTime(s.updated_at)) +
                    '</div>' +
                '</div>' +
                '<div class="ai-session-actions">' +
                    '<button type="button" class="btn btn-xs btn-light btn-rename-session" data-id="' + s.id + '" data-title="' + GarudaAiChatHelper.escapeHtml(s.title) + '" title="Ubah Judul"><i class="fas fa-pen"></i></button>' +
                    '<button type="button" class="btn btn-xs btn-light text-danger btn-delete-session" data-id="' + s.id + '" title="Hapus"><i class="far fa-trash-alt"></i></button>' +
                '</div>' +
            '</div>';
        });
        $sessionList.html(html);
    }

    function loadSessions(callback) {
        $.getJSON(base_url + 'aichat/sessions', function (res) {
            if (res && res.status) {
                allSessions = res.sessions || [];
                renderSessionList($('#aiSessionSearch').val());
                if (typeof callback === 'function') callback();
            }
        });
    }

    function openSession(sessionId) {
        currentSessionId = parseInt(sessionId, 10) || 0;
        $('#aiChatSidebar').removeClass('open');
        if (currentSessionId <= 0) {
            startNewChatView();
            return;
        }

        $emptyState.hide();
        $messages.find('.ai-msg-row').remove();
        $messages.append('<div class="text-center text-muted py-4 ai-msg-row justify-content-center"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat percakapan...</div>');

        $.getJSON(base_url + 'aichat/messages/' + currentSessionId, function (res) {
            $messages.find('.ai-msg-row').remove();
            if (!res || !res.status) {
                startNewChatView();
                return;
            }
            var sess = res.session;
            $('#aiCurrentTitle').html('<i class="fas fa-robot text-teal mr-1"></i>' + GarudaAiChatHelper.escapeHtml(sess.title));
            applyScope(sess.scope || DEFAULT_SCOPE, sess.preset || 'asisten_umum');

            var msgs = res.messages || [];
            if (!msgs.length) {
                $emptyState.show();
            } else {
                $emptyState.hide();
                msgs.forEach(function (m) {
                    $messages.append(renderMessageBubble(m));
                });
                scrollToBottom();
            }
            renderSessionList($('#aiSessionSearch').val());
        }).fail(function () {
            $messages.find('.ai-msg-row').remove();
            startNewChatView();
        });
    }

    function startNewChatView() {
        currentSessionId = 0;
        $messages.find('.ai-msg-row').remove();
        $emptyState.show();
        $('#aiCurrentTitle').html('<i class="fas fa-robot text-teal mr-1"></i>AI Asisten Pendidikan');
        renderSessionList($('#aiSessionSearch').val());
        $input.focus();
    }

    function sendMessage() {
        if (isSending) return;
        var text = $input.val().trim();
        if (!text) return;

        isSending = true;
        $emptyState.hide();
        $input.val('');
        autoResizeTextarea();
        $('#btnSendAiChat').prop('disabled', true);

        var nowLabel = new Date().toTimeString().slice(0, 5);
        var $tempUser = $(renderMessageBubble({
            role: 'user',
            content: text,
            created_at: nowLabel
        })).attr('data-temp-user', '1');
        $messages.append($tempUser);
        $messages.append(renderTypingIndicator());
        scrollToBottom();

        var postData = getCsrfPayload();
        postData.session_id = currentSessionId;
        postData.scope = currentScope;
        postData.skill = $skillSel.val() || 'asisten_umum';
        postData.message = text;

        $.ajax({
            url: base_url + 'aichat/send',
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                $('#aiTypingRow').remove();
                if (res && res.status) {
                    currentSessionId = parseInt(res.session.id, 10);
                    $('#aiCurrentTitle').html('<i class="fas fa-robot text-teal mr-1"></i>' + GarudaAiChatHelper.escapeHtml(res.session.title));
                    $tempUser.replaceWith(renderMessageBubble(res.user_message));
                    $messages.append(renderMessageBubble(res.assistant_message));
                    scrollToBottom();
                    loadSessions();
                } else {
                    $tempUser.remove();
                    $input.val(text);
                    autoResizeTextarea();
                    if (!$messages.find('.ai-msg-row').length) $emptyState.show();
                    swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengirim pesan ke AI.', 'error');
                }
            },
            error: function (xhr) {
                $('#aiTypingRow').remove();
                $tempUser.remove();
                $input.val(text);
                autoResizeTextarea();
                if (!$messages.find('.ai-msg-row').length) $emptyState.show();
                var errMsg = 'Terjadi kesalahan saat menghubungi server AI.';
                try {
                    var j = JSON.parse(xhr.responseText);
                    if (j && j.message) errMsg = j.message;
                } catch (e) {}
                swal.fire('Gagal Mengirim', errMsg, 'error');
            },
            complete: function () {
                isSending = false;
                $('#btnSendAiChat').prop('disabled', false);
                $input.focus();
            }
        });
    }

    // Event bindings
    $('.ai-scope-switcher .btn').on('click', function () {
        var newScope = $(this).data('scope');
        if (newScope && newScope !== currentScope) {
            applyScope(newScope);
        }
    });

    $('#btnNewChat').on('click', function () {
        $('#aiChatSidebar').removeClass('open');
        startNewChatView();
    });

    $('#btnToggleHistory').on('click', function () {
        $('#aiChatSidebar').toggleClass('open');
    });

    $('#aiSessionSearch').on('input', function () {
        renderSessionList($(this).val());
    });

    $skillSel.on('change', updateSkillHint);

    $input.on('input', autoResizeTextarea);
    $input.on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    $('#btnSendAiChat').on('click', sendMessage);

    // Klik kartu Skill -> pilih skill & isi starter prompt siap edit/kirim
    $(document).on('click', '.ai-skill-card', function () {
        var code = $(this).data('skill');
        var sk = findSkill(code, currentScope);
        if (sk) {
            $skillSel.val(sk.code);
            updateSkillHint();
            $input.val(sk.starter || '');
            autoResizeTextarea();
            $input.focus();
        }
    });

    // Klik item sesi di sidebar
    $(document).on('click', '.ai-session-item', function (e) {
        if ($(e.target).closest('.ai-session-actions').length) return;
        openSession($(this).data('id'));
    });

    // Rename sesi
    $(document).on('click', '.btn-rename-session', function (e) {
        e.stopPropagation();
        var id = $(this).data('id');
        var oldTitle = $(this).attr('data-title') || '';
        swal.fire({
            title: 'Ubah Judul Percakapan',
            input: 'text',
            inputValue: oldTitle,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            inputValidator: function (val) {
                if (!val || !val.trim()) return 'Judul tidak boleh kosong!';
            }
        }).then(function (result) {
            if (result.value) {
                var postData = getCsrfPayload();
                postData.session_id = id;
                postData.title = result.value.trim();
                $.post(base_url + 'aichat/rename_session', postData, function (res) {
                    if (res && res.status) {
                        if (parseInt(currentSessionId, 10) === parseInt(id, 10)) {
                            $('#aiCurrentTitle').html('<i class="fas fa-robot text-teal mr-1"></i>' + GarudaAiChatHelper.escapeHtml(res.session.title));
                        }
                        loadSessions();
                    }
                }, 'json');
            }
        });
    });

    // Hapus satu sesi
    $(document).on('click', '.btn-delete-session', function (e) {
        e.stopPropagation();
        var id = $(this).data('id');
        swal.fire({
            title: 'Hapus percakapan ini?',
            text: 'Seluruh pesan dalam percakapan ini akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.value) {
                var postData = getCsrfPayload();
                postData.session_id = id;
                $.post(base_url + 'aichat/delete_session', postData, function (res) {
                    if (res && res.status) {
                        if (parseInt(currentSessionId, 10) === parseInt(id, 10)) {
                            startNewChatView();
                        }
                        loadSessions();
                    }
                }, 'json');
            }
        });
    });

    // Hapus semua riwayat
    $('#btnClearAllChats').on('click', function () {
        if (!allSessions.length) return;
        swal.fire({
            title: 'Hapus semua riwayat?',
            text: 'Seluruh sesi percakapan AI Chat Anda akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus Semua',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.value) {
                $.post(base_url + 'aichat/clear_sessions', getCsrfPayload(), function (res) {
                    if (res && res.status) {
                        allSessions = [];
                        startNewChatView();
                        renderSessionList('');
                    }
                }, 'json');
            }
        });
    });

    // Salin pesan AI
    $(document).on('click', '.ai-copy-msg-btn', function () {
        var raw = decodeURIComponent($(this).attr('data-raw') || '');
        GarudaAiChatHelper.copyText(raw, this);
    });

    // Inisialisasi
    applyScope(currentScope);
    loadSessions(function () {
        if (INITIAL_SESSION > 0) {
            openSession(INITIAL_SESSION);
        }
    });
});
</script>
