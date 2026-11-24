<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Jangan tampilkan widget mengambang jika user sedang berada di halaman penuh /aichat
// dan pastikan hanya Admin atau Guru yang melihatnya (Siswa tidak pernah melihat widget ini).
$currentCtrl = strtolower((string)$this->uri->segment(1));
$canUseAiChat = isset($this->ion_auth) && $this->ion_auth->logged_in() && ($this->ion_auth->is_admin() || $this->ion_auth->in_group('guru'));
if (!$canUseAiChat || $currentCtrl === 'aichat') {
    return;
}

$wCsrfName = $this->security->get_csrf_token_name();
$wCsrfHash = $this->security->get_csrf_hash();

$wUser     = $this->ion_auth->user()->row();
$wUserName = '';
if ($wUser) {
    $wFirst = trim((string)($wUser->first_name ?? ''));
    $wLast  = trim((string)($wUser->last_name ?? ''));
    if ($this->ion_auth->is_admin()) {
        $wProf = $this->db->select('nama_lengkap')->where('id_user', (int)$wUser->id)->get('users_profile')->row();
        if ($wProf && !empty($wProf->nama_lengkap)) {
            $wUserName = trim((string)$wProf->nama_lengkap);
        }
    } else {
        $wGuru = $this->db->select('nama_guru')->where('id_user', (int)$wUser->id)->get('master_guru')->row();
        if ($wGuru && !empty($wGuru->nama_guru)) {
            $wUserName = trim((string)$wGuru->nama_guru);
        }
    }
    if ($wUserName === '') {
        if ($wFirst !== '' && $wLast !== '') {
            $wUserName = (strcasecmp($wFirst, $wLast) === 0) ? $wFirst : ($wFirst . ' ' . $wLast);
        } elseif ($wFirst !== '') {
            $wUserName = $wFirst;
        } elseif ($wLast !== '') {
            $wUserName = $wLast;
        } else {
            $wUserName = trim((string)($wUser->username ?? ''));
        }
    }
}
?>
<style>
    #aiFloatFab {
        position: fixed;
        right: 22px;
        bottom: 22px;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: linear-gradient(135deg, #20c997, #0d9488);
        color: #ffffff;
        border: none;
        box-shadow: 0 6px 18px rgba(13, 148, 136, 0.42);
        z-index: 1050;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    #aiFloatFab:hover {
        transform: scale(1.07);
        box-shadow: 0 8px 24px rgba(13, 148, 136, 0.55);
    }
    #aiFloatBox {
        position: fixed;
        right: 22px;
        bottom: 86px;
        width: 410px;
        max-width: calc(100vw - 24px);
        height: 560px;
        max-height: calc(100vh - 115px);
        background: #ffffff;
        border-radius: 0.75rem;
        box-shadow: 0 12px 34px rgba(0, 0, 0, 0.22);
        border: 1px solid #d5dde5;
        z-index: 1051;
        display: none;
        flex-direction: column;
        overflow: hidden;
    }
    #aiFloatBox.open {
        display: flex;
    }
    .ai-float-header {
        background: linear-gradient(135deg, #20c997, #0d9488);
        color: #ffffff;
        padding: 0.65rem 0.85rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ai-float-toolbar {
        padding: 0.45rem 0.65rem;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }
    .ai-float-messages {
        flex: 1;
        overflow-y: auto;
        padding: 0.75rem;
        background: #f4f6f9;
        font-size: 0.86rem;
    }
    .ai-fmsg {
        display: flex;
        margin-bottom: 0.65rem;
    }
    .ai-fmsg.user {
        justify-content: flex-end;
    }
    .ai-fmsg-bubble {
        max-width: 88%;
        padding: 0.55rem 0.75rem;
        border-radius: 0.55rem;
        line-height: 1.48;
        word-wrap: break-word;
    }
    .ai-fmsg.user .ai-fmsg-bubble {
        background: #007bff;
        color: #fff;
        border-bottom-right-radius: 0.12rem;
    }
    .ai-fmsg.assistant .ai-fmsg-bubble {
        background: #fff;
        color: #212529;
        border: 1px solid #e1e5ea;
        border-bottom-left-radius: 0.12rem;
    }
    .ai-fcited-row {
        margin-top: 0.45rem;
        padding-top: 0.3rem;
        border-top: 1px dashed #e3e6ea;
        display: flex;
        flex-wrap: wrap;
        gap: 3px;
    }
    .ai-fcited-tag {
        font-size: 0.66rem;
        padding: 0.12rem 0.38rem;
        border-radius: 0.2rem;
        background: #e6f7f5;
        color: #0f766e;
        border: 1px solid #99e2d8;
    }
    .ai-fcited-tag.dinas {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .ai-fcited-tag.umum {
        background: #f3f4f6;
        color: #374151;
        border-color: #d1d5db;
    }
    .ai-float-composer {
        padding: 0.55rem 0.65rem;
        border-top: 1px solid #dee2e6;
        background: #fff;
        display: flex;
        gap: 0.4rem;
        align-items: flex-end;
    }
    #aiFloatInput {
        resize: none;
        min-height: 38px;
        max-height: 110px;
        font-size: 0.86rem;
    }
    .ai-float-skill-chip {
        font-size: 0.72rem;
        padding: 0.26rem 0.5rem;
        margin: 0.15rem;
        cursor: pointer;
    }
    .ai-md-p { margin-bottom: 0.45rem; }
    .ai-md-p:last-child { margin-bottom: 0; }
    .ai-md-list { padding-left: 1.2rem; margin-bottom: 0.45rem; }
    .ai-md-table { font-size: 0.78rem; background: #fff; }
    .ai-inline-code { background: #f1f3f5; color: #c92a2a; padding: 0.08rem 0.25rem; border-radius: 0.2rem; }
    .ai-code-wrap { margin: 0.4rem 0; border-radius: 0.35rem; overflow: hidden; border: 1px solid #2d3436; }
    .ai-code-header { background: #2d3436; color: #dfe6e9; padding: 0.2rem 0.5rem; font-size: 0.72rem; display: flex; justify-content: space-between; align-items: center; }
    .ai-code-pre { background: #1e272e; color: #f5f6fa; padding: 0.55rem; margin: 0; overflow-x: auto; font-size: 0.78rem; }
    .ai-arabic-rtl { direction: rtl; text-align: right; font-size: 1.15rem; line-height: 1.9; font-family: 'Traditional Arabic', Calibri, serif; margin: 0.4rem 0; }
</style>

<button type="button" id="aiFloatFab" title="Buka AI Asisten Pendidikan">
    <i class="fas fa-robot"></i>
</button>

<div id="aiFloatBox" role="dialog" aria-label="AI Asisten Pendidikan">
    <div class="ai-float-header">
        <div class="d-flex align-items-center">
            <i class="fas fa-graduation-cap mr-2" style="font-size: 1.05rem;"></i>
            <div>
                <div class="font-weight-bold" style="font-size: 0.9rem; line-height: 1.15;">NOS AI</div>
                <small style="opacity: 0.88; font-size: 0.7rem;">Asisten Pendidikan</small>
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap: 4px;">
            <div class="dropdown">
                <button type="button" class="btn btn-xs btn-outline-light" data-toggle="dropdown" title="Menu">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-right" style="min-width: 170px;">
                    <button type="button" class="dropdown-item" id="aiFloatNewBtn">
                        <i class="far fa-edit"></i> Obrolan baru
                    </button>
                    <a href="<?= base_url('aichat') ?>" class="dropdown-item" id="aiFloatExpandBtn">
                        <i class="fas fa-expand-arrows-alt"></i> Buka layar penuh
                    </a>
                </div>
            </div>
            <button type="button" class="btn btn-xs btn-outline-light" id="aiFloatCloseBtn" title="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <div class="ai-float-toolbar">
        <select id="aiFloatScope" class="form-control form-control-sm" style="width: 122px; flex-shrink: 0; font-size: 0.76rem; font-weight: 600;">
            <option value="kemenag">Kemenag (KBC)</option>
            <option value="dinas">Dinas (Dikdas)</option>
        </select>
        <select id="aiFloatSkill" class="form-control form-control-sm" style="flex: 1; font-size: 0.76rem;">
            <option value="asisten_umum">Memuat skills...</option>
        </select>
    </div>

    <div class="ai-float-messages" id="aiFloatMessages">
        <div class="text-center py-3 px-2" id="aiFloatWelcome">
            <i class="fas fa-robot text-teal mb-2" style="font-size: 1.8rem;"></i>
            <div class="font-weight-bold mb-1">Halo<?= $wUserName !== '' ? ' ' . html_escape($wUserName) : '' ?>! Ada yang bisa dibantu?</div>
            <p class="text-muted small mb-2">Pilih Skill cepat sesuai jalur lembaga, atau ketik pertanyaan:</p>
            <div class="d-flex flex-wrap justify-content-center" id="aiFloatSkillChips">
                <span class="text-muted small"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat skill...</span>
            </div>
        </div>
    </div>

    <div class="ai-float-composer">
        <textarea id="aiFloatInput" class="form-control" rows="1" placeholder="Tulis pesan... (Enter kirim)"></textarea>
        <button type="button" class="btn btn-teal bg-teal btn-sm px-3" id="aiFloatSendBtn" style="height: 38px;">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
</div>

<script src="<?= base_url('assets/app/js/ai_chat_common.js') ?>"></script>
<script>
$(function () {
    var W_CSRF_NAME = '<?= $wCsrfName ?>';
    var W_CSRF_HASH = '<?= $wCsrfHash ?>';
    var wSessionId = parseInt(sessionStorage.getItem('nos_ai_float_session') || '0', 10) || 0;
    var wInitialized = false;
    var wSending = false;
    var wSkillsCache = {};

    var $box = $('#aiFloatBox');
    var $msgs = $('#aiFloatMessages');
    var $welcome = $('#aiFloatWelcome');
    var $inp = $('#aiFloatInput');
    var $scopeSel = $('#aiFloatScope');
    var $skillSel = $('#aiFloatSkill');

    function updateExpandLink() {
        var url = base_url + 'aichat' + (wSessionId > 0 ? ('?session=' + wSessionId) : '');
        $('#aiFloatExpandBtn').attr('href', url);
    }

    function renderFloatSkills(skills, preferredCode) {
        var optHtml = '';
        var chipsHtml = '';
        var found = false;
        (skills || []).forEach(function (sk, idx) {
            if (preferredCode && sk.code === preferredCode) found = true;
            optHtml += '<option value="' + NosAiChatHelper.escapeHtml(sk.code) + '">' +
                NosAiChatHelper.escapeHtml(sk.label) + '</option>';
            if (idx > 0 && idx <= 6) {
                chipsHtml += '<span class="badge badge-' + NosAiChatHelper.escapeHtml(sk.color || 'info') + ' ai-float-skill-chip" ' +
                    'data-skill="' + NosAiChatHelper.escapeHtml(sk.code) + '" ' +
                    'data-prompt="' + NosAiChatHelper.escapeHtml(sk.starter || '') + '">' +
                    '<i class="' + NosAiChatHelper.escapeHtml(sk.icon || 'fas fa-bolt') + ' mr-1"></i>' +
                    NosAiChatHelper.escapeHtml(sk.short || sk.label) +
                '</span>';
            }
        });
        $skillSel.html(optHtml || '<option value="asisten_umum">Asisten Pendidikan Umum</option>');
        if (found) {
            $skillSel.val(preferredCode);
        }
        $('#aiFloatSkillChips').html(chipsHtml);
    }

    function fetchFloatSkills(scope, preferredCode, callback) {
        var url = base_url + 'aichat/skills' + (scope ? ('?scope=' + encodeURIComponent(scope)) : '');
        if (scope && wSkillsCache[scope]) {
            $scopeSel.val(scope);
            renderFloatSkills(wSkillsCache[scope], preferredCode);
            if (typeof callback === 'function') callback();
            return;
        }
        $.getJSON(url, function (res) {
            if (res && res.status) {
                var activeScope = res.scope || res.default_scope || 'kemenag';
                wSkillsCache[activeScope] = res.skills || [];
                $scopeSel.val(activeScope);
                renderFloatSkills(res.skills || [], preferredCode);
            }
            if (typeof callback === 'function') callback();
        }).fail(function () {
            if (typeof callback === 'function') callback();
        });
    }

    function appendFloatMsg(role, content, msgId, citedSources) {
        $welcome.hide();
        var isUser = role === 'user';
        var body = isUser
            ? NosAiChatHelper.escapeHtml(content).replace(/\n/g, '<br>')
            : NosAiChatHelper.renderMarkdown(content);

        var citedHtml = '';
        if (!isUser && Array.isArray(citedSources) && citedSources.length) {
            citedHtml = '<div class="ai-fcited-row">' + citedSources.map(function (s) {
                var sc = (s.scope === 'dinas' || s.scope === 'umum') ? s.scope : '';
                return '<span class="ai-fcited-tag ' + sc + '" title="' + NosAiChatHelper.escapeHtml(s.title || s.doc_code) + '">' +
                    '<i class="fas fa-book-open mr-1"></i>' + NosAiChatHelper.escapeHtml(s.doc_code || '') +
                '</span>';
            }).join('') + '</div>';
        }

        var actionsHtml = '';
        if (!isUser) {
            var docxLink = (msgId && parseInt(msgId, 10) > 0)
                ? '<a href="' + base_url + 'aichat/export_docx/' + parseInt(msgId, 10) + '" class="btn btn-xs btn-link p-0 text-primary mr-2" title="Unduh Word (.docx)"><i class="far fa-file-word mr-1"></i>Word</a>'
                : '';
            actionsHtml = '<div class="text-right mt-1">' + docxLink +
                '<button type="button" class="btn btn-xs btn-link p-0 text-muted ai-float-copy" data-raw="' + encodeURIComponent(content || '') + '"><i class="far fa-copy mr-1"></i>Salin</button></div>';
        }

        var $el = $('<div class="ai-fmsg ' + (isUser ? 'user' : 'assistant') + '"><div class="ai-fmsg-bubble">' + body + citedHtml + actionsHtml + '</div></div>');
        $msgs.append($el);
        $msgs.scrollTop($msgs[0].scrollHeight);
        return $el;
    }

    function initFloatWidget() {
        if (wInitialized) return;
        wInitialized = true;
        updateExpandLink();

        if (wSessionId > 0) {
            $.getJSON(base_url + 'aichat/messages/' + wSessionId, function (res) {
                if (res && res.status && res.messages && res.messages.length) {
                    var sess = res.session || {};
                    fetchFloatSkills(sess.scope || '', sess.preset || 'asisten_umum');
                    $msgs.find('.ai-fmsg').remove();
                    res.messages.forEach(function (m) {
                        appendFloatMsg(m.role, m.content, m.id, m.cited_sources);
                    });
                } else {
                    wSessionId = 0;
                    sessionStorage.removeItem('nos_ai_float_session');
                    updateExpandLink();
                    fetchFloatSkills('', '');
                }
            }).fail(function () {
                wSessionId = 0;
                sessionStorage.removeItem('nos_ai_float_session');
                updateExpandLink();
                fetchFloatSkills('', '');
            });
        } else {
            fetchFloatSkills('', '');
        }
    }

    function sendFloatMsg() {
        if (wSending) return;
        var text = $inp.val().trim();
        if (!text) return;

        wSending = true;
        $inp.val('');
        $inp[0].style.height = '38px';
        $('#aiFloatSendBtn').prop('disabled', true);

        var $tempUser = appendFloatMsg('user', text);
        var $typing = $('<div class="ai-fmsg assistant" id="aiFloatTyping"><div class="ai-fmsg-bubble text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Mencari KBA &amp; menjawab...</div></div>');
        $msgs.append($typing);
        $msgs.scrollTop($msgs[0].scrollHeight);

        var postData = {};
        postData[W_CSRF_NAME] = NosAiChatHelper.getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || W_CSRF_HASH;
        postData.session_id = wSessionId;
        postData.scope = $scopeSel.val() || 'kemenag';
        postData.skill = $skillSel.val() || 'asisten_umum';
        postData.message = text;

        $.ajax({
            url: base_url + 'aichat/send',
            type: 'POST',
            dataType: 'json',
            data: postData,
            success: function (res) {
                $typing.remove();
                if (res && res.status) {
                    wSessionId = parseInt(res.session.id, 10);
                    sessionStorage.setItem('nos_ai_float_session', String(wSessionId));
                    updateExpandLink();
                    appendFloatMsg('assistant', res.assistant_message.content, res.assistant_message.id, res.assistant_message.cited_sources);
                } else {
                    $tempUser.remove();
                    $inp.val(text);
                    appendFloatMsg('assistant', '⚠️ ' + ((res && res.message) ? res.message : 'Gagal menghubungi AI.'));
                }
            },
            error: function (xhr) {
                $typing.remove();
                $tempUser.remove();
                $inp.val(text);
                var msg = 'Gagal menghubungi server AI.';
                try {
                    var j = JSON.parse(xhr.responseText);
                    if (j && j.message) msg = j.message;
                } catch (e) {}
                appendFloatMsg('assistant', '⚠️ ' + msg);
            },
            complete: function () {
                wSending = false;
                $('#aiFloatSendBtn').prop('disabled', false);
                $inp.focus();
            }
        });
    }

    $('#aiFloatFab').on('click', function () {
        $box.toggleClass('open');
        if ($box.hasClass('open')) {
            initFloatWidget();
            $inp.focus();
        }
    });

    $('#aiFloatCloseBtn').on('click', function () {
        $box.removeClass('open');
    });

    $('#aiFloatNewBtn').on('click', function () {
        wSessionId = 0;
        sessionStorage.removeItem('nos_ai_float_session');
        $msgs.find('.ai-fmsg').remove();
        $welcome.show();
        updateExpandLink();
        $inp.focus();
    });

    $scopeSel.on('change', function () {
        fetchFloatSkills($(this).val(), $skillSel.val());
    });

    $(document).on('click', '.ai-float-skill-chip', function () {
        var sk = $(this).data('skill');
        var prompt = $(this).attr('data-prompt') || '';
        $skillSel.val(sk);
        $inp.val(prompt);
        $inp.focus();
    });

    $(document).on('click', '.ai-float-copy', function () {
        var raw = decodeURIComponent($(this).attr('data-raw') || '');
        NosAiChatHelper.copyText(raw, this);
    });

    $inp.on('input', function () {
        this.style.height = '38px';
        this.style.height = Math.min(this.scrollHeight, 110) + 'px';
    });

    $inp.on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendFloatMsg();
        }
    });

    $('#aiFloatSendBtn').on('click', sendFloatMsg);
});
</script>
