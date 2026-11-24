<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$greetingName = !empty($display_name) ? $display_name : 'Rekan Pendidik';
?>
<style>
    /* ======================================================================
       NOS AI — Clean ChatGPT-Inspired Layout (Executive Emerald Light/Dark)
       ====================================================================== */
    .nos-ai-shell {
        display: flex;
        height: calc(100vh - 112px);
        min-height: 540px;
        background: var(--nos-surface);
        border: 1px solid var(--nos-border);
        border-radius: var(--nos-radius-lg);
        box-shadow: var(--nos-shadow-sm);
        overflow: hidden;
        position: relative;
    }

    /* Left AI History Sidebar */
    .nos-ai-sidebar {
        width: 260px;
        min-width: 260px;
        background: var(--nos-surface-subtle);
        border-right: 1px solid var(--nos-border);
        display: flex;
        flex-direction: column;
        transition: width 180ms ease, min-width 180ms ease, opacity 160ms ease;
        overflow: hidden;
    }

    .nos-ai-shell.sidebar-collapsed .nos-ai-sidebar {
        width: 0;
        min-width: 0;
        border-right: none;
        opacity: 0;
        pointer-events: none;
    }

    .nos-ai-sb-top {
        height: 50px;
        padding: 0 0.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }

    .nos-ai-sb-brand {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--nos-text);
    }

    .nos-ai-icon-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: var(--nos-text-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background var(--nos-transition), color var(--nos-transition);
        text-decoration: none !important;
    }

    .nos-ai-icon-btn:hover {
        background: var(--nos-surface-hover);
        color: var(--nos-text);
    }

    .nos-ai-sb-search {
        padding: 0 0.75rem 0.55rem;
        display: none;
    }

    .nos-ai-sb-search.open {
        display: block;
    }

    .nos-ai-sb-nav {
        padding: 0.25rem 0.5rem 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
        flex-shrink: 0;
    }

    .nos-ai-nav-item {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.46rem 0.65rem;
        border-radius: 9px;
        border: none;
        background: transparent;
        color: var(--nos-text);
        font-size: 0.83rem;
        font-weight: 500;
        text-align: left;
        width: 100%;
        cursor: pointer;
        text-decoration: none !important;
        transition: background var(--nos-transition), color var(--nos-transition);
    }

    .nos-ai-nav-item:hover,
    .nos-ai-nav-item.active {
        background: var(--nos-surface-hover);
        color: var(--nos-primary);
    }

    .nos-ai-nav-item i,
    .nos-ai-nav-item svg {
        width: 16px;
        text-align: center;
        color: var(--nos-text-muted);
        flex-shrink: 0;
    }

    .nos-ai-nav-item:hover i,
    .nos-ai-nav-item.active i {
        color: var(--nos-primary);
    }

    /* Main Sidebar Embedded AI History Block */
    .nos-ai-nav-history-block {
        padding: 0.35rem 0.4rem 0.25rem 0.5rem;
        margin-top: 0.25rem;
        border-top: 1px dashed var(--nos-border);
    }

    .nos-ai-sb-search-row {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        margin-bottom: 0.35rem;
    }

    .nos-ai-sb-search-row .form-control {
        height: 28px;
        font-size: 0.76rem;
        padding: 0.2rem 0.5rem;
        border-radius: 7px;
    }

    .nos-ai-sb-clear-btn {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        border: 1px solid var(--nos-border);
        background: var(--nos-surface);
        color: var(--nos-text-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        font-size: 0.75rem;
        transition: all var(--nos-transition);
    }

    .nos-ai-sb-clear-btn:hover {
        color: var(--nos-danger, #dc2626);
        border-color: rgba(220, 38, 38, 0.35);
        background: rgba(220, 38, 38, 0.06);
    }

    .nos-ai-sessions {
        max-height: 260px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .nos-ai-group-label {
        display: flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.6rem 0.6rem 0.25rem;
        font-size: 0.71rem;
        font-weight: 700;
        color: var(--nos-text-muted);
        letter-spacing: 0.02em;
        cursor: pointer;
        user-select: none;
    }

    .nos-ai-session-row {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
        padding: 0.44rem 0.55rem 0.44rem 0.65rem;
        border-radius: 9px;
        cursor: pointer;
        color: var(--nos-text);
        font-size: 0.82rem;
        transition: background var(--nos-transition);
        margin-bottom: 1px;
    }

    .nos-ai-session-row:hover {
        background: var(--nos-surface-hover);
    }

    .nos-ai-session-row.active {
        background: var(--nos-primary-soft);
        color: var(--nos-primary);
        font-weight: 600;
    }

    .nos-ai-session-title {
        flex: 1;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nos-ai-session-trailing {
        display: flex;
        align-items: center;
        gap: 2px;
        flex-shrink: 0;
    }

    .nos-ai-pin-dot {
        font-size: 0.68rem;
        color: var(--nos-accent);
        margin-right: 2px;
    }

    .nos-ai-more-btn {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        border: none;
        background: transparent;
        color: var(--nos-text-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        cursor: pointer;
        transition: opacity 120ms ease, background 120ms ease;
    }

    .nos-ai-session-row:hover .nos-ai-more-btn,
    .nos-ai-session-row.active .nos-ai-more-btn,
    .nos-ai-more-btn.menu-open {
        opacity: 1;
    }

    .nos-ai-more-btn:hover {
        background: var(--nos-border);
        color: var(--nos-text);
    }

    /* Floating Three-Dot Context Menu (ChatGPT-style) */
    .nos-ai-ctx-menu {
        position: fixed;
        z-index: 2200;
        min-width: 196px;
        background: var(--nos-surface-elevated);
        border: 1px solid var(--nos-border);
        border-radius: 14px;
        box-shadow: var(--nos-shadow-lg);
        padding: 0.38rem;
        display: none;
        animation: nosModalIn 120ms ease-out;
    }

    .nos-ai-ctx-menu.open {
        display: block;
    }

    .nos-ai-ctx-item {
        width: 100%;
        border: none;
        background: transparent;
        color: var(--nos-text);
        border-radius: 8px;
        padding: 0.48rem 0.68rem;
        font-size: 0.82rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        cursor: pointer;
        text-align: left;
    }

    .nos-ai-ctx-item:hover {
        background: var(--nos-surface-hover);
    }

    .nos-ai-ctx-item.danger {
        color: var(--nos-danger);
    }

    .nos-ai-ctx-item.danger:hover {
        background: var(--nos-danger-soft);
    }

    .nos-ai-ctx-kbd {
        font-size: 0.7rem;
        color: var(--nos-text-muted);
        font-family: var(--nos-font-mono);
    }

    .nos-ai-sb-foot {
        padding: 0.5rem 0.7rem;
        border-top: 1px solid var(--nos-divider);
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.74rem;
        color: var(--nos-text-muted);
        flex-shrink: 0;
    }

    /* Main Chat Area */
    .nos-ai-main {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        background: var(--nos-surface);
        position: relative;
    }

    .nos-ai-topbar {
        height: 50px;
        padding: 0 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        border-bottom: 1px solid var(--nos-divider);
        flex-shrink: 0;
    }

    .nos-ai-reopen-btn {
        display: none;
    }

    .nos-ai-shell.sidebar-collapsed .nos-ai-reopen-btn {
        display: inline-flex;
    }

    .nos-ai-selector-btn {
        border: 1px solid transparent;
        background: transparent;
        color: var(--nos-text);
        border-radius: 10px;
        padding: 0.34rem 0.65rem;
        font-size: 0.9rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        cursor: pointer;
        transition: background var(--nos-transition), border-color var(--nos-transition);
    }

    .nos-ai-selector-btn:hover {
        background: var(--nos-surface-hover);
        border-color: var(--nos-border);
    }

    .nos-ai-scope-btn {
        border: 1px solid var(--nos-border);
        background: var(--nos-surface-subtle);
        color: var(--nos-text-secondary);
        border-radius: 999px;
        padding: 0.28rem 0.7rem;
        font-size: 0.76rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        cursor: pointer;
    }

    .nos-ai-scope-btn:hover {
        border-color: var(--nos-primary-border);
        color: var(--nos-primary);
    }

    /* Centered Chat Stream & Empty State */
    .nos-ai-stage {
        flex: 1;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        padding: 1.25rem 1rem;
    }

    .nos-ai-stage.is-empty {
        justify-content: center;
        align-items: center;
    }

    .nos-ai-empty-wrap {
        width: 100%;
        max-width: 720px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .nos-ai-greeting {
        font-size: 1.65rem;
        font-weight: 600;
        letter-spacing: -0.025em;
        color: var(--nos-text);
        text-align: center;
        margin-bottom: 1.5rem;
    }

    .nos-ai-stream {
        width: 100%;
        max-width: 760px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    /* User message: soft pill on right */
    .nos-ai-msg-user {
        display: flex;
        justify-content: flex-end;
    }

    .nos-ai-user-pill {
        max-width: 78%;
        background: var(--nos-surface-subtle);
        border: 1px solid var(--nos-border);
        color: var(--nos-text);
        padding: 0.7rem 1.05rem;
        border-radius: 20px;
        border-bottom-right-radius: 6px;
        font-size: 0.92rem;
        line-height: 1.55;
        word-wrap: break-word;
    }

    /* Assistant message: clean flowing typography on left */
    .nos-ai-msg-bot {
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
    }

    .nos-ai-bot-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--nos-primary-soft);
        border: 1px solid var(--nos-primary-border);
        color: var(--nos-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .nos-ai-bot-body {
        flex: 1;
        min-width: 0;
        font-size: 0.93rem;
        line-height: 1.65;
        color: var(--nos-text);
    }

    .nos-ai-bot-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 0.5rem;
        font-size: 0.74rem;
        color: var(--nos-text-muted);
    }

    .nos-ai-act-btn {
        border: none;
        background: transparent;
        color: var(--nos-text-muted);
        padding: 0.22rem 0.5rem;
        border-radius: 6px;
        font-size: 0.74rem;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        cursor: pointer;
        text-decoration: none !important;
    }

    .nos-ai-act-btn:hover {
        background: var(--nos-surface-hover);
        color: var(--nos-text);
    }

    /* Pill Composer (Centered in Empty State & Docked at Bottom in Chat) */
    .nos-ai-composer-dock {
        width: 100%;
        padding: 0.5rem 1rem 0.95rem;
        flex-shrink: 0;
    }

    .nos-ai-composer-box {
        width: 100%;
        max-width: 760px;
        margin: 0 auto;
        background: var(--nos-surface-subtle);
        border: 1px solid var(--nos-border-strong);
        border-radius: 26px;
        padding: 0.45rem 0.55rem 0.45rem 0.65rem;
        display: flex;
        align-items: flex-end;
        gap: 0.45rem;
        box-shadow: var(--nos-shadow-sm);
        transition: border-color var(--nos-transition), box-shadow var(--nos-transition), background var(--nos-transition);
    }

    .nos-ai-composer-box:focus-within {
        background: var(--nos-surface);
        border-color: var(--nos-primary);
        box-shadow: 0 0 0 3px var(--nos-input-focus-ring);
    }

    .nos-ai-plus-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: var(--nos-text-secondary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
    }

    .nos-ai-plus-btn:hover {
        background: var(--nos-surface-hover);
        color: var(--nos-primary);
    }

    #aiChatInput {
        flex: 1;
        border: none;
        background: transparent;
        color: var(--nos-text);
        font-family: var(--nos-font-sans);
        font-size: 0.93rem;
        line-height: 1.5;
        resize: none;
        max-height: 160px;
        min-height: 36px;
        padding: 0.35rem 0.2rem;
        outline: none;
    }

    #aiChatInput::placeholder {
        color: var(--nos-input-placeholder);
    }

    .nos-ai-send-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        background: var(--nos-primary);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background var(--nos-transition), transform var(--nos-transition);
    }

    .nos-ai-send-btn:hover:not(:disabled) {
        background: var(--nos-primary-hover);
        transform: scale(1.04);
    }

    .nos-ai-send-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    /* Minimal Suggestions List (Directly under empty-state pill composer) */
    .nos-ai-suggestions {
        width: 100%;
        max-width: 720px;
        margin-top: 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .nos-ai-suggest-row {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.55rem 0.85rem;
        border-radius: 10px;
        border: none;
        background: transparent;
        color: var(--nos-text-secondary);
        font-size: 0.86rem;
        font-weight: 500;
        text-align: left;
        width: 100%;
        cursor: pointer;
        transition: background var(--nos-transition), color var(--nos-transition);
    }

    .nos-ai-suggest-row:hover {
        background: var(--nos-surface-hover);
        color: var(--nos-text);
    }

    .nos-ai-suggest-row i {
        width: 18px;
        text-align: center;
        color: var(--nos-primary);
    }

    /* Markdown & Code Blocks inside AI messages */
    .ai-cited-box { margin-top: 0.55rem; display: flex; flex-wrap: wrap; align-items: center; gap: 0.3rem; }
    .ai-cited-badge { font-size: 0.7rem; font-weight: 600; padding: 0.16rem 0.45rem; border-radius: 6px; border: 1px solid var(--nos-border); background: var(--nos-surface-subtle); color: var(--nos-text-secondary); }
    .ai-cited-badge.scope-kemenag { background: var(--nos-primary-soft); color: var(--nos-primary); border-color: var(--nos-primary-border); }
    .ai-cited-badge.scope-dinas { background: var(--nos-info-soft); color: var(--nos-info); border-color: var(--nos-info-border); }
    .ai-md-p { margin-bottom: 0.55rem; }
    .ai-md-p:last-child { margin-bottom: 0; }
    .ai-md-h { font-weight: 700; margin: 0.85rem 0 0.4rem; color: var(--nos-text); }
    .ai-md-list { padding-left: 1.35rem; margin-bottom: 0.55rem; }
    .ai-md-quote { border-left: 3px solid var(--nos-primary); background: var(--nos-primary-soft); padding: 0.45rem 0.75rem; margin: 0.5rem 0; border-radius: 0 8px 8px 0; color: var(--nos-text-secondary); }
    .ai-md-table { font-size: 0.84rem; background: var(--nos-surface); color: var(--nos-text); }
    .ai-md-table th { background: var(--nos-table-head-bg); }
    .ai-inline-code { background: var(--nos-surface-subtle); color: var(--nos-danger); padding: 0.08rem 0.3rem; border-radius: 5px; font-size: 0.86em; }
    .ai-code-wrap { margin: 0.55rem 0; border-radius: 10px; overflow: hidden; border: 1px solid #2d3436; }
    .ai-code-header { background: #1e293b; color: #e2e8f0; padding: 0.3rem 0.65rem; font-size: 0.74rem; display: flex; justify-content: space-between; align-items: center; }
    .ai-code-pre { background: #0f172a; color: #f8fafc; padding: 0.75rem; margin: 0; overflow-x: auto; font-size: 0.82rem; }
    .ai-arabic-rtl { direction: rtl; text-align: right; font-size: 1.25rem; line-height: 2; font-family: 'Traditional Arabic', Calibri, serif; margin: 0.5rem 0; padding: 0.35rem 0.65rem; background: var(--nos-primary-soft); border-right: 3px solid var(--nos-primary); border-radius: 6px 0 0 6px; }
    .ai-typing-dots span { display: inline-block; width: 6px; height: 6px; margin: 0 2px; background: var(--nos-primary); border-radius: 50%; animation: aiDotBounce 1.2s infinite ease-in-out both; }
    .ai-typing-dots span:nth-child(1) { animation-delay: -0.24s; }
    .ai-typing-dots span:nth-child(2) { animation-delay: -0.12s; }
    @keyframes aiDotBounce { 0%, 80%, 100% { transform: scale(0.4); opacity: 0.4; } 40% { transform: scale(1); opacity: 1; } }

    @media (max-width: 767.98px) {
        .nos-ai-shell {
            height: calc(100vh - 96px);
        }
        .nos-ai-sidebar {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 30;
            box-shadow: var(--nos-shadow-lg);
        }
        .nos-ai-shell.mobile-open .nos-ai-sidebar {
            width: 264px;
            min-width: 264px;
            opacity: 1;
            pointer-events: auto;
        }
        .nos-ai-shell:not(.mobile-open) .nos-ai-sidebar {
            width: 0;
            min-width: 0;
            opacity: 0;
            pointer-events: none;
            border-right: none;
        }
        .nos-ai-reopen-btn {
            display: inline-flex !important;
        }
        .nos-ai-greeting {
            font-size: 1.3rem;
        }
        .nos-ai-user-pill {
            max-width: 90%;
        }
        .nos-ai-more-btn {
            opacity: 1;
        }
    }
</style>

<div class="content-wrapper pt-2">
    <section class="content">
        <div class="container-fluid">
            <?php if (!$ai_configured): ?>
                <div class="alert alert-default-warning py-2 mb-2 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                    <span>
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Konfigurasi AI belum lengkap.</strong>
                        <?= $is_admin ? 'Silakan lengkapi API Key di Pengaturan AI.' : 'Hubungi Administrator sekolah untuk mengatur API Key.' ?>
                    </span>
                    <?php if ($is_admin): ?>
                        <a href="<?= base_url('aigenerator') ?>" class="btn btn-xs btn-primary">Buka Pengaturan AI</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="nos-ai-shell" id="nosAiShell">
                <!-- Main Chat Canvas (Full Width, Unified with Main Sidebar NOS AI) -->
                <main class="nos-ai-main">
                    <!-- Minimal 50px Header -->
                    <header class="nos-ai-topbar">
                        <div class="d-flex align-items-center" style="gap: 0.4rem; min-width: 0;">
                            <!-- ChatGPT-Style Skill Selector Dropdown -->
                            <div class="dropdown">
                                <button type="button" class="nos-ai-selector-btn dropdown-toggle" data-toggle="dropdown" aria-expanded="false" id="aiSkillDropdownBtn">
                                    <span id="aiActiveSkillLabel">Asisten Pendidikan</span>
                                </button>
                                <div class="dropdown-menu" id="aiSkillDropdownMenu" style="min-width: 280px; max-height: 360px; overflow-y: auto;"></div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center" style="gap: 0.45rem;">
                            <span class="badge badge-primary d-none d-sm-inline-flex" id="aiKbaStatusBadge" title="Dokumen Regulasi KBA Aktif">
                                <span id="aiKbaCountVal">0</span>&nbsp;KBA
                            </span>

                            <!-- Compact Scope Dropdown -->
                            <div class="dropdown">
                                <button type="button" class="nos-ai-scope-btn dropdown-toggle" data-toggle="dropdown" aria-expanded="false" id="aiScopeDropdownBtn">
                                    <i class="fas fa-mosque" id="aiScopeIcon"></i>
                                    <span id="aiScopeLabel">Kemenag (KBC)</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right" style="min-width: 220px;">
                                    <button type="button" class="dropdown-item ai-scope-opt" data-scope="kemenag">
                                        <i class="fas fa-mosque text-success"></i>
                                        <span>Kemenag (Madrasah KBC)</span>
                                    </button>
                                    <button type="button" class="dropdown-item ai-scope-opt" data-scope="dinas">
                                        <i class="fas fa-school text-info"></i>
                                        <span>Dinas (Kemendikdasmen)</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </header>

                    <!-- Stage: Empty State OR Message Stream -->
                    <div class="nos-ai-stage is-empty" id="aiStage">
                        <div class="nos-ai-empty-wrap" id="aiEmptyState">
                            <h2 class="nos-ai-greeting">Hai, <?= html_escape($greetingName) ?>. Siap mulai?</h2>
                            <div id="aiEmptyComposerSlot" class="w-100"></div>
                            <div class="nos-ai-suggestions" id="aiSuggestionsList"></div>
                        </div>

                        <div class="nos-ai-stream d-none" id="aiChatMessages"></div>
                    </div>

                    <!-- Docked Composer Slot (used when chat has messages) -->
                    <div class="nos-ai-composer-dock d-none" id="aiBottomComposerDock"></div>
                </main>
            </div>
        </div>
    </section>
</div>

<!-- Single Shared Pill Composer Element (moved cleanly between Empty Center & Bottom Dock) -->
<div class="d-none" id="aiComposerStorage">
    <div id="aiComposerBox" style="width: 100%;">
        <!-- Attachment Preview Chip -->
        <div id="aiAttachPreview" class="d-none align-items-center justify-content-between px-3 py-1 mb-2 rounded border small" style="background: #ecfdf5; border-color: #a7f3d0 !important; color: #065f46;">
            <div class="d-flex align-items-center text-truncate" style="gap: 0.45rem;">
                <i class="fas fa-paperclip"></i>
                <strong id="aiAttachName" class="text-truncate" style="max-width: 280px;"></strong>
                <span id="aiAttachSize" class="text-muted"></span>
            </div>
            <button type="button" class="btn btn-xs btn-link text-danger p-0 ml-2" id="btnRemoveAiAttach" title="Hapus lampiran">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="nos-ai-composer-box" id="aiComposerInner">
            <div class="dropdown dropup">
                <button type="button" class="nos-ai-plus-btn" data-toggle="dropdown" title="Pilih Skill Cepat" aria-label="Pilih Skill Cepat">
                    <i class="fas fa-plus"></i>
                </button>
                <div class="dropdown-menu" id="aiPlusSkillMenu" style="min-width: 260px; max-height: 320px; overflow-y: auto;"></div>
            </div>
            <button type="button" class="nos-ai-plus-btn" id="btnAttachAiFile" title="Lampirkan Dokumen (.docx, .xlsx, .pptx, .pdf, .csv, .txt, .md, .json)" aria-label="Lampirkan Dokumen">
                <i class="fas fa-paperclip"></i>
            </button>
            <input type="file" id="aiFileInput" class="d-none" accept=".docx,.xlsx,.pptx,.pdf,.csv,.txt,.md,.markdown,.json,.yaml,.yml">
            <textarea id="aiChatInput" rows="1" placeholder="Tanyakan sesuatu atau lampirkan .docx, .xlsx, .pdf..."></textarea>
            <span class="badge badge-primary d-none d-md-inline-flex align-self-center mb-1" id="aiComposerSkillPill" style="font-size: 0.7rem;">Umum</span>
            <button type="button" class="nos-ai-send-btn" id="btnSendAiChat" title="Kirim (Enter)">
                <i class="fas fa-arrow-up"></i>
            </button>
        </div>
    </div>
</div>

<!-- Floating Three-Dot Context Menu -->
<div class="nos-ai-ctx-menu" id="aiSessionContextMenu" role="menu">
    <button type="button" class="nos-ai-ctx-item" id="ctxPinBtn">
        <span><i class="fas fa-thumbtack mr-2 text-muted"></i><span id="ctxPinLabel">Sematkan</span></span>
        <span class="nos-ai-ctx-kbd">P</span>
    </button>
    <button type="button" class="nos-ai-ctx-item" id="ctxRenameBtn">
        <span><i class="fas fa-pen mr-2 text-muted"></i>Ganti nama</span>
        <span class="nos-ai-ctx-kbd">R</span>
    </button>
    <button type="button" class="nos-ai-ctx-item" id="ctxArchiveBtn">
        <span><i class="fas fa-archive mr-2 text-muted"></i><span id="ctxArchiveLabel">Arsipkan</span></span>
        <span class="nos-ai-ctx-kbd">A</span>
    </button>
    <div class="dropdown-divider my-1"></div>
    <button type="button" class="nos-ai-ctx-item danger" id="ctxDeleteBtn">
        <span><i class="far fa-trash-alt mr-2"></i>Hapus</span>
    </button>
</div>

<!-- Modal Jelajahi Skills -->
<div class="modal fade" id="aiSkillsModal" tabindex="-1" role="dialog" aria-labelledby="aiSkillsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="aiSkillsModalLabel">Jelajahi Skills Pendidikan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row" id="aiSkillCardsGrid"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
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
    var currentSkill = 'asisten_umum';
    var currentSessionId = 0;
    var showingArchived = false;
    var pinnedCollapsed = false;
    var allSessions = [];
    var isSending = false;
    var pendingFile = null;

    function formatAttachSize(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return bytes + ' B';
    }

    function setPendingAttachment(file) {
        if (!file) {
            pendingFile = null;
            $('#aiFileInput').val('');
            $('#aiAttachPreview').addClass('d-none').removeClass('d-flex');
            return;
        }
        var allowed = ['docx','xlsx','pptx','pdf','csv','txt','md','markdown','json','yaml','yml'];
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (allowed.indexOf(ext) === -1) {
            showDangerToast('Format .' + ext + ' belum didukung. Gunakan .docx, .xlsx, .pptx, .pdf, .csv, .txt, .md, atau .json.');
            return;
        }
        if (file.size > 10485760) {
            showDangerToast('Ukuran file maksimal 10 MB.');
            return;
        }
        pendingFile = file;
        $('#aiAttachName').text(file.name);
        $('#aiAttachSize').text('(' + formatAttachSize(file.size) + ')');
        $('#aiAttachPreview').removeClass('d-none').addClass('d-flex');
    }
    var ctxTargetSession = null;

    var $shell = $('#nosAiShell');
    var $stage = $('#aiStage');
    var $emptyState = $('#aiEmptyState');
    var $messages = $('#aiChatMessages');
    var $composerBox = $('#aiComposerBox');
    var $emptySlot = $('#aiEmptyComposerSlot');
    var $bottomDock = $('#aiBottomComposerDock');
    var $input = $('#aiChatInput');
    var $sessionList = $('#aiSessionList');
    var $ctxMenu = $('#aiSessionContextMenu');

    var allSkillsMap = {};
    ['dinas', 'kemenag'].forEach(function (sc) {
        (SKILLS_BY_SCOPE[sc] || []).forEach(function (sk) {
            allSkillsMap[sk.code] = sk;
        });
    });

    function getCsrfPayload() {
        var obj = {};
        obj[CSRF_NAME] = NosAiChatHelper.getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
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
        return allSkillsMap[code] || list[0] || { code: 'asisten_umum', label: 'Asisten Pendidikan', short: 'Umum', icon: 'fas fa-robot', starter: '' };
    }

    function setComposerPlacement(hasMessages) {
        if (hasMessages) {
            $stage.removeClass('is-empty');
            $emptyState.addClass('d-none');
            $messages.removeClass('d-none');
            $bottomDock.removeClass('d-none').append($composerBox);
        } else {
            $stage.addClass('is-empty');
            $messages.addClass('d-none');
            $bottomDock.addClass('d-none');
            $emptyState.removeClass('d-none');
            $emptySlot.append($composerBox);
        }
    }

    function applyScopeUi(scope, preferredSkill) {
        currentScope = (scope === 'dinas') ? 'dinas' : 'kemenag';
        var skills = getScopeSkills(currentScope);

        if (currentScope === 'kemenag') {
            $('#aiScopeIcon').attr('class', 'fas fa-mosque');
            $('#aiScopeLabel').text('Kemenag (KBC)');
        } else {
            $('#aiScopeIcon').attr('class', 'fas fa-school');
            $('#aiScopeLabel').text('Dinas');
        }
        $('#aiKbaCountVal').text(KBA_COUNTS[currentScope] || 0);

        // Populate Topbar Skill Dropdown + Composer '+' Menu + Modal Grid
        var dropHtml = '';
        var plusHtml = '';
        var cardsHtml = '';
        var validSkill = null;

        skills.forEach(function (sk) {
            if (preferredSkill && sk.code === preferredSkill) validSkill = sk.code;
            var tag = sk.institution === 'kemenag' ? '<span class="badge badge-success ml-auto">KBC</span>' :
                      (sk.institution === 'dinas' ? '<span class="badge badge-info ml-auto">Dinas</span>' : '');
            dropHtml += '<button type="button" class="dropdown-item ai-pick-skill" data-skill="' + NosAiChatHelper.escapeHtml(sk.code) + '">' +
                '<i class="' + NosAiChatHelper.escapeHtml(sk.icon || 'fas fa-robot') + ' text-muted"></i>' +
                '<span class="flex-grow-1 text-truncate">' + NosAiChatHelper.escapeHtml(sk.label) + '</span>' + tag +
                '</button>';

            plusHtml += '<button type="button" class="dropdown-item ai-pick-starter" data-skill="' + NosAiChatHelper.escapeHtml(sk.code) + '" data-starter="' + NosAiChatHelper.escapeHtml(sk.starter || '') + '">' +
                '<i class="' + NosAiChatHelper.escapeHtml(sk.icon || 'fas fa-bolt') + ' text-muted"></i>' +
                '<span class="text-truncate">' + NosAiChatHelper.escapeHtml(sk.short || sk.label) + '</span>' +
                '</button>';

            cardsHtml += '<div class="col-md-6 mb-3">' +
                '<div class="card ai-skill-card mb-0 h-100" data-skill="' + NosAiChatHelper.escapeHtml(sk.code) + '">' +
                    '<div class="card-body p-3">' +
                        '<div class="d-flex align-items-center mb-2" style="gap: 0.55rem;">' +
                            '<span class="badge badge-primary p-2"><i class="' + NosAiChatHelper.escapeHtml(sk.icon || 'fas fa-robot') + '"></i></span>' +
                            '<div class="font-weight-bold" style="font-size: 0.88rem;">' + NosAiChatHelper.escapeHtml(sk.label) + '</div>' +
                        '</div>' +
                        '<p class="text-muted mb-0 small">' + NosAiChatHelper.escapeHtml(sk.description || '') + '</p>' +
                    '</div>' +
                '</div>' +
            '</div>';
        });

        $('#aiSkillDropdownMenu').html(dropHtml);
        $('#aiPlusSkillMenu').html(plusHtml);
        $('#aiSkillCardsGrid').html(cardsHtml);

        selectSkill(validSkill || (skills[0] ? skills[0].code : 'asisten_umum'), false);

        // Render 4 clean suggestion rows (no bulky card borders)
        var sugHtml = '';
        skills.slice(1, 5).forEach(function (sk) {
            sugHtml += '<button type="button" class="nos-ai-suggest-row" data-skill="' + NosAiChatHelper.escapeHtml(sk.code) + '" data-starter="' + NosAiChatHelper.escapeHtml(sk.starter || '') + '">' +
                '<i class="' + NosAiChatHelper.escapeHtml(sk.icon || 'fas fa-bolt') + '"></i>' +
                '<span>' + NosAiChatHelper.escapeHtml(sk.label) + '</span>' +
                '</button>';
        });
        $('#aiSuggestionsList').html(sugHtml);
    }

    function selectSkill(code, fillStarter) {
        currentSkill = code || 'asisten_umum';
        var sk = findSkill(currentSkill, currentScope);
        $('#aiActiveSkillLabel').text(sk.label || 'Asisten Pendidikan');
        $('#aiComposerSkillPill').text(sk.short || sk.label || 'Umum');
        if (fillStarter && sk.starter && $.trim($input.val()) === '') {
            $input.val(sk.starter).trigger('input').focus();
        }
    }

    function buildCitedHtml(sources) {
        if (!Array.isArray(sources) || !sources.length) return '';
        var html = '<div class="ai-cited-box">';
        sources.forEach(function (s) {
            var sc = (s.scope === 'dinas' || s.scope === 'kemenag') ? s.scope : 'umum';
            var code = s.doc_code || s.title || 'KBA';
            html += '<span class="ai-cited-badge scope-' + sc + '" title="' + NosAiChatHelper.escapeHtml(s.title || code) + '">' +
                '<i class="fas fa-book-open mr-1"></i>' + NosAiChatHelper.escapeHtml(code) + '</span>';
        });
        return html + '</div>';
    }

    function renderMessageRow(msg) {
        if (msg.role === 'user') {
            var uText = NosAiChatHelper.escapeHtml(msg.content).replace(/\n/g, '<br>');
            return '<div class="nos-ai-msg-user"><div class="nos-ai-user-pill">' + uText + '</div></div>';
        }
        var bHtml = NosAiChatHelper.renderMarkdown(msg.content);
        var citedHtml = buildCitedHtml(msg.cited_sources);
        var exportBtn = (msg.id && parseInt(msg.id, 10) > 0)
            ? '<a href="' + base_url + 'aichat/export_docx/' + parseInt(msg.id, 10) + '" class="nos-ai-act-btn" target="_blank"><i class="far fa-file-word"></i> Export Word</a>'
            : '';
        return '<div class="nos-ai-msg-bot" data-raw="' + encodeURIComponent(msg.content || '') + '">' +
            '<div class="nos-ai-bot-avatar"><i class="fas fa-sparkles"></i><i class="fas fa-robot"></i></div>' +
            '<div class="nos-ai-bot-body">' +
                '<div class="ai-msg-content">' + bHtml + '</div>' +
                citedHtml +
                '<div class="nos-ai-bot-actions">' +
                    '<button type="button" class="nos-ai-act-btn btn-copy-msg"><i class="far fa-copy"></i> Salin</button>' +
                    exportBtn +
                '</div>' +
            '</div>' +
        '</div>';
    }

    function appendTyping() {
        removeTyping();
        $messages.append(
            '<div class="nos-ai-msg-bot" id="aiTypingRow">' +
                '<div class="nos-ai-bot-avatar"><i class="fas fa-robot"></i></div>' +
                '<div class="nos-ai-bot-body"><div class="ai-typing-dots py-2"><span></span><span></span><span></span></div></div>' +
            '</div>'
        );
        scrollToBottom();
    }

    function removeTyping() { $('#aiTypingRow').remove(); }
    function scrollToBottom() { $stage.scrollTop($stage[0].scrollHeight); }

    function dateGroupFor(dateStr) {
        if (!dateStr) return 'Sebelumnya';
        var d = new Date(dateStr.replace(' ', 'T'));
        if (isNaN(d.getTime())) return 'Sebelumnya';
        var now = new Date();
        var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        var diffDays = Math.floor((today - new Date(d.getFullYear(), d.getMonth(), d.getDate())) / 86400000);
        if (diffDays <= 0) return 'Hari Ini';
        if (diffDays <= 7) return '7 Hari Terakhir';
        return 'Sebelumnya';
    }

    function buildSessionRowHtml(s) {
        var active = (parseInt(s.id, 10) === currentSessionId) ? ' active' : '';
        var isPinned = String(s.is_pinned) === '1';
        return '<div class="nos-ai-session-row' + active + '" data-id="' + s.id + '">' +
            '<span class="nos-ai-session-title" title="' + NosAiChatHelper.escapeHtml(s.title) + '">' + NosAiChatHelper.escapeHtml(s.title) + '</span>' +
            '<span class="nos-ai-session-trailing">' +
                (isPinned ? '<i class="fas fa-thumbtack nos-ai-pin-dot" title="Disematkan"></i>' : '') +
                '<button type="button" class="nos-ai-more-btn" data-id="' + s.id + '" title="Opsi obrolan">' +
                    '<i class="fas fa-ellipsis-h"></i>' +
                '</button>' +
            '</span>' +
        '</div>';
    }

    function renderSessionList(filterText) {
        var q = $.trim(filterText || '').toLowerCase();
        var filtered = allSessions.filter(function (s) {
            return !q || (s.title || '').toLowerCase().indexOf(q) !== -1;
        });

        if (!filtered.length) {
            $sessionList.html(
                '<div class="text-center text-muted py-4 px-2 small">' +
                (showingArchived ? 'Belum ada obrolan yang diarsipkan.' : (q ? 'Obrolan tidak ditemukan.' : 'Belum ada riwayat obrolan.')) +
                '</div>'
            );
            return;
        }

        var pinned = [];
        var groups = { 'Hari Ini': [], '7 Hari Terakhir': [], 'Sebelumnya': [] };
        filtered.forEach(function (s) {
            if (!showingArchived && String(s.is_pinned) === '1') pinned.push(s);
            else groups[dateGroupFor(s.updated_at)].push(s);
        });

        var html = '';
        if (pinned.length) {
            html += '<div class="nos-ai-group-label" id="aiPinnedHeader"><span>Disematkan</span> <i class="fas fa-chevron-' + (pinnedCollapsed ? 'right' : 'down') + '" style="font-size: 0.65rem;"></i></div>';
            if (!pinnedCollapsed) {
                pinned.forEach(function (s) { html += buildSessionRowHtml(s); });
            }
        }

        if (showingArchived) {
            html += '<div class="nos-ai-group-label">Arsip Obrolan</div>';
            filtered.forEach(function (s) { html += buildSessionRowHtml(s); });
        } else {
            ['Hari Ini', '7 Hari Terakhir', 'Sebelumnya'].forEach(function (gName) {
                if (groups[gName].length) {
                    html += '<div class="nos-ai-group-label">' + gName + '</div>';
                    groups[gName].forEach(function (s) { html += buildSessionRowHtml(s); });
                }
            });
        }
        $sessionList.html(html);
    }

    function loadSessions(selectId) {
        var url = base_url + 'aichat/sessions' + (showingArchived ? '?archived=1' : '');
        $.getJSON(url, function (res) {
            if (res && res.status) {
                allSessions = res.sessions || [];
                renderSessionList($('#aiSessionSearch').val());
                if (selectId && parseInt(selectId, 10) > 0) {
                    openSession(parseInt(selectId, 10));
                }
            }
        });
    }

    function startNewChat() {
        currentSessionId = 0;
        $messages.empty();
        setComposerPlacement(false);
        renderSessionList($('#aiSessionSearch').val());
        $shell.removeClass('mobile-open');
        $input.focus();
    }

    function openSession(sessionId) {
        currentSessionId = sessionId;
        $shell.removeClass('mobile-open');
        renderSessionList($('#aiSessionSearch').val());
        setComposerPlacement(true);
        $messages.html('<div class="text-center py-4 text-muted small"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat percakapan...</div>');

        $.getJSON(base_url + 'aichat/messages/' + sessionId, function (res) {
            if (!res || !res.status) {
                $messages.html('<div class="alert alert-default-danger">Gagal memuat percakapan.</div>');
                return;
            }
            var sess = res.session || {};
            applyScopeUi(sess.scope || currentScope, sess.preset || 'asisten_umum');

            var msgs = res.messages || [];
            if (!msgs.length) {
                setComposerPlacement(false);
                return;
            }
            var html = '';
            msgs.forEach(function (m) { html += renderMessageRow(m); });
            $messages.html(html);
            scrollToBottom();
        }).fail(function () {
            $messages.html('<div class="alert alert-default-danger">Tidak dapat memuat riwayat percakapan.</div>');
        });
    }

    function sendMessage() {
        if (isSending) return;
        var text = $.trim($input.val());
        if (!text && !pendingFile) return;

        var fileToSend = pendingFile;
        var displayText = text || 'Tolong analisis dan ringkas dokumen terlampir ini.';
        if (fileToSend) {
            displayText = '📎 [Lampiran: ' + fileToSend.name + ' (' + formatAttachSize(fileToSend.size) + ')]\n' + displayText;
        }

        isSending = true;
        $('#btnSendAiChat').prop('disabled', true);
        setComposerPlacement(true);

        $messages.append(renderMessageRow({ role: 'user', content: displayText }));
        $input.val('').css('height', 'auto');
        setPendingAttachment(null);
        appendTyping();

        var csrfPayload = getCsrfPayload();
        var formData = new FormData();
        Object.keys(csrfPayload).forEach(function (k) { formData.append(k, csrfPayload[k]); });
        formData.append('session_id', currentSessionId);
        formData.append('preset', currentSkill);
        formData.append('scope', currentScope);
        formData.append('message', text);
        if (fileToSend) {
            formData.append('attachment', fileToSend);
        }

        $.ajax({
            url: base_url + 'aichat/send',
            type: 'POST',
            dataType: 'json',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                removeTyping();
                if (res && res.status) {
                    if (res.session && res.session.id) {
                        currentSessionId = parseInt(res.session.id, 10);
                    }
                    var botMsg = res.assistant_message || {};
                    $messages.append(renderMessageRow({
                        id: botMsg.id || res.assistant_message_id || 0,
                        role: 'assistant',
                        content: botMsg.content || res.reply || '',
                        cited_sources: botMsg.cited_sources || res.cited_sources || []
                    }));
                    scrollToBottom();
                    if (showingArchived) {
                        showingArchived = false;
                        $('#btnToggleArchive').removeClass('active');
                        $('#lblToggleArchive').text('Arsip obrolan');
                    }
                    loadSessions(0);
                } else {
                    showDangerToast((res && res.message) || 'AI gagal merespons.');
                }
            },
            error: function (xhr) {
                removeTyping();
                var errMsg = 'Koneksi ke AI gagal.';
                if (xhr.responseJSON && xhr.responseJSON.message) errMsg = xhr.responseJSON.message;
                showDangerToast(errMsg);
            },
            complete: function () {
                isSending = false;
                $('#btnSendAiChat').prop('disabled', false);
                $input.focus();
            }
        });
    }

    // Event handlers untuk Upload Lampiran & Drag-Drop
    $(document).on('click', '#btnAttachAiFile', function () {
        $('#aiFileInput').trigger('click');
    });
    $(document).on('change', '#aiFileInput', function () {
        if (this.files && this.files[0]) {
            setPendingAttachment(this.files[0]);
        }
    });
    $(document).on('click', '#btnRemoveAiAttach', function () {
        setPendingAttachment(null);
    });
    $(document).on('dragover', '#aiComposerBox', function (e) {
        e.preventDefault();
        $('#aiComposerInner').css('border-color', '#10b981');
    });
    $(document).on('dragleave drop', '#aiComposerBox', function (e) {
        e.preventDefault();
        $('#aiComposerInner').css('border-color', '');
        if (e.type === 'drop' && e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files.length) {
            setPendingAttachment(e.originalEvent.dataTransfer.files[0]);
        }
    });

    function findSessionById(id) {
        id = parseInt(id, 10);
        for (var i = 0; i < allSessions.length; i++) {
            if (parseInt(allSessions[i].id, 10) === id) return allSessions[i];
        }
        return null;
    }

    function closeContextMenu() {
        $ctxMenu.removeClass('open');
        $('.nos-ai-more-btn.menu-open').removeClass('menu-open');
        ctxTargetSession = null;
    }

    function openContextMenu(btnEl, sess) {
        ctxTargetSession = sess;
        var isPinned = String(sess.is_pinned) === '1';
        var isArch = String(sess.is_archived) === '1';
        $('#ctxPinLabel').text(isPinned ? 'Lepas sematan' : 'Sematkan');
        $('#ctxArchiveLabel').text(isArch ? 'Pulihkan dari arsip' : 'Arsipkan');
        $('#ctxPinBtn').toggle(!isArch);

        var rect = btnEl.getBoundingClientRect();
        var menuW = 200;
        var menuH = 195;
        var left = Math.min(window.innerWidth - menuW - 12, Math.max(12, rect.right - 10));
        var top = (rect.bottom + menuH > window.innerHeight) ? Math.max(12, rect.top - menuH) : rect.bottom + 4;

        $ctxMenu.css({ top: top + 'px', left: left + 'px' }).addClass('open');
        $(btnEl).addClass('menu-open');
    }

    function doPinSession(sess) {
        if (!sess) return;
        var nextPin = String(sess.is_pinned) === '1' ? '0' : '1';
        var post = getCsrfPayload();
        post.session_id = sess.id;
        post.pinned = nextPin;
        $.post(base_url + 'aichat/pin_session', post, function (res) {
            if (res && res.status) loadSessions(0);
        }, 'json');
    }

    function doArchiveSession(sess) {
        if (!sess) return;
        var nextArch = String(sess.is_archived) === '1' ? '0' : '1';
        var post = getCsrfPayload();
        post.session_id = sess.id;
        post.archived = nextArch;
        $.post(base_url + 'aichat/archive_session', post, function (res) {
            if (res && res.status) {
                if (parseInt(sess.id, 10) === currentSessionId) startNewChat();
                loadSessions(0);
                showSuccessToast(nextArch === '1' ? 'Obrolan diarsipkan.' : 'Obrolan dipulihkan.');
            }
        }, 'json');
    }

    function doRenameSession(sess) {
        if (!sess) return;
        Swal.fire({
            title: 'Ganti Nama Obrolan',
            input: 'text',
            inputValue: sess.title || '',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            inputValidator: function (v) { if (!$.trim(v)) return 'Judul tidak boleh kosong'; }
        }).then(function (r) {
            if (r.value) {
                var post = getCsrfPayload();
                post.session_id = sess.id;
                post.title = r.value;
                $.post(base_url + 'aichat/rename_session', post, function (res) {
                    if (res && res.status) loadSessions(0);
                }, 'json');
            }
        });
    }

    function doDeleteSession(sess) {
        if (!sess) return;
        Swal.fire({
            title: 'Hapus Obrolan?',
            text: 'Percakapan ini akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var post = getCsrfPayload();
                post.session_id = sess.id;
                $.post(base_url + 'aichat/delete_session', post, function (res) {
                    if (res && res.status) {
                        if (parseInt(sess.id, 10) === currentSessionId) startNewChat();
                        loadSessions(0);
                    }
                }, 'json');
            }
        });
    }

    /* ---------- Event Bindings ---------- */
    $('#aiSessionSearch').on('input', function () {
        renderSessionList($(this).val());
    });

    $(document).on('click', '[data-ai-action="new"]', function (e) {
        e.preventDefault();
        if (showingArchived) {
            showingArchived = false;
            $('[data-ai-action="archive"]').removeClass('active').find('p').text('Arsip Obrolan');
            loadSessions(0);
        }
        startNewChat();
    });

    $(document).on('click', '[data-ai-action="skills"]', function (e) {
        e.preventDefault();
        $('#aiSkillsModal').modal('show');
    });

    $(document).on('click', '[data-ai-action="archive"]', function (e) {
        e.preventDefault();
        showingArchived = !showingArchived;
        $(this).toggleClass('active', showingArchived);
        $(this).find('p').text(showingArchived ? 'Kembali ke Riwayat' : 'Arsip Obrolan');
        loadSessions(0);
    });

    $(document).on('click', '#aiPinnedHeader', function () {
        pinnedCollapsed = !pinnedCollapsed;
        renderSessionList($('#aiSessionSearch').val());
    });

    $(document).on('click', '.ai-scope-opt', function () {
        applyScopeUi($(this).data('scope'), currentSkill);
    });

    $(document).on('click', '.ai-pick-skill', function () {
        selectSkill($(this).data('skill'), false);
    });

    $(document).on('click', '.ai-pick-starter, .nos-ai-suggest-row', function () {
        selectSkill($(this).data('skill'), false);
        var starter = $(this).data('starter') || '';
        if (starter) $input.val(starter).trigger('input');
        $input.focus();
    });

    $(document).on('click', '.ai-skill-card', function () {
        selectSkill($(this).data('skill'), true);
        $('#aiSkillsModal').modal('hide');
    });

    $(document).on('click', '.nos-ai-session-row', function (e) {
        if ($(e.target).closest('.nos-ai-more-btn').length) return;
        openSession(parseInt($(this).data('id'), 10));
    });

    $(document).on('click', '.nos-ai-more-btn', function (e) {
        e.stopPropagation();
        var id = $(this).data('id');
        var alreadyOpen = $ctxMenu.hasClass('open') && ctxTargetSession && String(ctxTargetSession.id) === String(id);
        closeContextMenu();
        if (!alreadyOpen) {
            var sess = findSessionById(id);
            if (sess) openContextMenu(this, sess);
        }
    });

    $('#ctxPinBtn').on('click', function () { var s = ctxTargetSession; closeContextMenu(); doPinSession(s); });
    $('#ctxRenameBtn').on('click', function () { var s = ctxTargetSession; closeContextMenu(); doRenameSession(s); });
    $('#ctxArchiveBtn').on('click', function () { var s = ctxTargetSession; closeContextMenu(); doArchiveSession(s); });
    $('#ctxDeleteBtn').on('click', function () { var s = ctxTargetSession; closeContextMenu(); doDeleteSession(s); });

    $(document).on('click', function (e) {
        if ($ctxMenu.hasClass('open') && !$(e.target).closest('#aiSessionContextMenu, .nos-ai-more-btn').length) {
            closeContextMenu();
        }
    });

    $(document).on('keydown', function (e) {
        if (!$ctxMenu.hasClass('open') || !ctxTargetSession) return;
        var k = String(e.key).toLowerCase();
        if (k === 'escape') { closeContextMenu(); return; }
        var s = ctxTargetSession;
        if (k === 'p') { e.preventDefault(); closeContextMenu(); doPinSession(s); }
        else if (k === 'r') { e.preventDefault(); closeContextMenu(); doRenameSession(s); }
        else if (k === 'a') { e.preventDefault(); closeContextMenu(); doArchiveSession(s); }
    });

    $('#btnClearAllChats').on('click', function () {
        Swal.fire({
            title: 'Bersihkan Semua Riwayat?',
            text: 'Seluruh obrolan Anda akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus Semua',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                $.post(base_url + 'aichat/clear_sessions', getCsrfPayload(), function (res) {
                    if (res && res.status) {
                        allSessions = [];
                        startNewChat();
                        showSuccessToast('Riwayat obrolan dibersihkan.');
                    }
                }, 'json');
            }
        });
    });

    $input.on('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 160) + 'px';
    }).on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    $('#btnSendAiChat').on('click', sendMessage);

    $(document).on('click', '.btn-copy-msg', function () {
        var raw = decodeURIComponent($(this).closest('.nos-ai-msg-bot').attr('data-raw') || '');
        NosAiChatHelper.copyText(raw, this);
    });

    $(document).on('click', '.ai-copy-code-btn', function () {
        NosAiChatHelper.copyText(decodeURIComponent($(this).attr('data-code') || ''), this);
    });

    /* ---------- Initial Boot ---------- */
    setComposerPlacement(false);
    applyScopeUi(DEFAULT_SCOPE, 'asisten_umum');
    var urlParams = new URLSearchParams(window.location.search);
    var openParam = urlParams.get('open');
    if (openParam === 'archive') {
        showingArchived = true;
        $('[data-ai-action="archive"]').addClass('active').find('p').text('Kembali ke Riwayat');
    } else if (openParam === 'skills') {
        $('#aiSkillsModal').modal('show');
    }
    loadSessions(INITIAL_SESSION);
});
</script>
