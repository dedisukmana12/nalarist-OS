<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$isKemenag = ($dokumen->mode_naungan === 'kemenag');
?>
<style>
.kur-editor-surface {
    min-height: 360px;
    max-height: 560px;
    overflow-y: auto;
    padding: 1rem 1.25rem;
    border: 1px solid #d1d5db;
    border-top: 0;
    border-radius: 0 0 6px 6px;
    background: #fff;
    line-height: 1.65;
    font-size: 0.94rem;
    color: #1f2937;
}
.kur-editor-surface:focus { outline: none; border-color: #10b981; }
.kur-editor-surface p { margin-bottom: 0.75rem; }
.kur-editor-surface ul, .kur-editor-surface ol { padding-left: 1.4rem; margin-bottom: 0.75rem; }
.kur-editor-toolbar {
    background: #f8fafc;
    border: 1px solid #d1d5db;
    border-radius: 6px 6px 0 0;
    padding: 0.4rem 0.6rem;
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    align-items: center;
}
.kur-bab-item.active {
    background: #ecfdf5 !important;
    border-left: 3px solid #059669 !important;
    color: #065f46 !important;
}
</style>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-feather-alt text-success mr-1"></i> Editor Bab <?= $isKemenag ? 'KURMA' : 'KSP' ?> + AI Humanis
                    </h1>
                    <p class="text-muted small mb-0">
                        Rangkai setiap sub-bab dari data riil DB + poin Discovery + regulasi kanonis (<?= $isKemenag ? '8 DPL + KBC Panca Cinta' : '8 DPL + Deep Learning' ?>)
                    </p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <a href="<?= base_url('kurikulum/discovery') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-compass mr-1"></i> Discovery
                    </a>
                    <a href="<?= base_url('kurikulum/struktur') ?>" class="btn btn-sm btn-outline-info">
                        <i class="fas fa-table mr-1"></i> Struktur JP
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Sidebar Daftar 13 Sub-Bab -->
                <div class="col-lg-4 mb-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold small text-uppercase text-muted py-2">
                            Daftar Sub-Bab Kanonis (Bab I – V)
                        </div>
                        <div class="list-group list-group-flush" style="max-height: 640px; overflow-y: auto;">
                            <?php foreach ($babs as $b):
                                $isAct = ($active_bab && (int)$active_bab->id === (int)$b->id);
                                $filled = trim(strip_tags((string)$b->konten_html)) !== '';
                            ?>
                                <a href="<?= base_url('kurikulum/editor?bab=' . (int)$b->id) ?>"
                                   class="list-group-item list-group-item-action py-2 px-3 kur-bab-item <?= $isAct ? 'active' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-start" style="gap: 0.5rem;">
                                        <div class="small">
                                            <strong class="nos-tabular"><?= html_escape($b->kode_subbab) ?></strong>
                                            <span><?= html_escape($b->judul_subbab) ?></span>
                                        </div>
                                        <?php if ($filled): ?>
                                            <span class="badge badge-success" title="<?= html_escape($b->sumber_penulisan) ?>"><i class="fas fa-check"></i></span>
                                        <?php else: ?>
                                            <span class="badge badge-light border text-muted">-</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Main Editor Area -->
                <div class="col-lg-8 mb-3">
                    <?php if ($active_bab): ?>
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                                <div>
                                    <span class="badge badge-success mr-1">BAB <?= (int)$active_bab->bab_utama ?> · <?= html_escape($active_bab->kode_subbab) ?></span>
                                    <strong style="font-size: 1rem;"><?= html_escape($active_bab->judul_subbab) ?></strong>
                                </div>
                                <span class="badge badge-light border small" id="badgeSumber">
                                    Sumber: <?= html_escape($active_bab->sumber_penulisan) ?>
                                </span>
                            </div>

                            <div class="card-body">
                                <!-- Panel AI Assistant Humanis -->
                                <div class="p-3 rounded mb-3 border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap: 0.5rem;">
                                        <div class="small font-weight-bold text-success">
                                            <i class="fas fa-magic mr-1"></i> Asisten Narasi AI Humanis (Berbasis Data Riil DB + Discovery + KB Kanonis)
                                        </div>
                                        <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" id="btnAiGenerate">
                                            <i class="fas fa-sparkles mr-1"></i> Bantu Rangkai / Sempurnakan dengan AI
                                        </button>
                                    </div>
                                    <input type="text" id="extraInstruction" class="form-control form-control-sm"
                                           placeholder="(Opsional) Arahan tambahan untuk sub-bab ini, misal: tekankan program tahfiz & budaya literasi pagi...">
                                    <div id="aiSourcesBox" class="small text-muted mt-2 d-none"></div>
                                </div>

                                <!-- Rich Text Toolbar -->
                                <div class="kur-editor-toolbar">
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="bold" title="Tebal"><i class="fas fa-bold"></i></button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="italic" title="Miring"><i class="fas fa-italic"></i></button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="underline" title="Garis Bawah"><i class="fas fa-underline"></i></button>
                                    <span class="mx-1 text-muted">|</span>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="insertUnorderedList" title="Daftar Poin"><i class="fas fa-list-ul"></i></button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="insertOrderedList" title="Daftar Bernomor"><i class="fas fa-list-ol"></i></button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="formatBlock" data-val="h4" title="Sub-Judul">H4</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-cmd" data-cmd="formatBlock" data-val="p" title="Paragraf">P</button>
                                    <span class="ml-auto small text-muted" id="wordCounter">0 kata</span>
                                </div>

                                <!-- Editable Surface -->
                                <div id="editorSurface" class="kur-editor-surface" contenteditable="true"><?= $active_bab->konten_html ?></div>

                                <input type="hidden" id="activeBabId" value="<?= (int)$active_bab->id ?>">
                                <input type="hidden" id="activeSumber" value="<?= html_escape($active_bab->sumber_penulisan === 'kosong' ? 'manual' : $active_bab->sumber_penulisan) ?>">
                            </div>

                            <div class="card-footer d-flex justify-content-between align-items-center">
                                <small class="text-muted">Seluruh hasil AI dapat Anda sunting bebas sebelum disimpan permanen.</small>
                                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnSaveBab">
                                    <i class="fas fa-save mr-1"></i> Simpan Sub-Bab Ini
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
$(function () {
    var base_url = '<?= base_url() ?>';
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function csrfToken() {
        return getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
    }
    function updateWordCount() {
        var txt = ($('#editorSurface').text() || '').trim();
        var words = txt === '' ? 0 : txt.split(/\s+/).length;
        $('#wordCounter').text(words + ' kata');
    }
    updateWordCount();
    $('#editorSurface').on('input keyup', updateWordCount);

    $('.btn-cmd').on('click', function () {
        var cmd = $(this).data('cmd');
        var val = $(this).data('val') || null;
        document.execCommand(cmd, false, val);
        $('#editorSurface').focus();
        updateWordCount();
    });

    // AI Generate Sub-Bab
    $('#btnAiGenerate').on('click', function () {
        var $b = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Merangkai narasi...');
        var p = {
            bab_id: $('#activeBabId').val(),
            extra_instruction: $('#extraInstruction').val()
        };
        p[CSRF_NAME] = csrfToken();

        $.post(base_url + 'kurikulum/ai_generate_bab', p, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-sparkles mr-1"></i> Bantu Rangkai / Sempurnakan dengan AI');
            if (res && res.status && res.html) {
                $('#editorSurface').html(res.html);
                $('#activeSumber').val('ai_assisted');
                $('#badgeSumber').text('Sumber: ai_assisted (belum disimpan)');
                updateWordCount();
                if (res.sources && res.sources.length) {
                    var srcNames = res.sources.map(function (s) { return s.doc_code || s.title; }).join(', ');
                    $('#aiSourcesBox').removeClass('d-none').html('<i class="fas fa-book mr-1"></i> <strong>Referensi Kanonis dirujuk:</strong> ' + $('<div>').text(srcNames).html() + ' (' + (res.latency_ms || 0) + ' ms)');
                }
                Swal.fire('Narasi Siap!', 'Silakan telaah, edit bila perlu, lalu klik "Simpan Sub-Bab Ini".', 'success');
            } else {
                Swal.fire('AI Belum Merespons', (res && res.message) || 'Periksa konfigurasi API AI di Pengaturan AI.', 'warning');
            }
        }, 'json').fail(function () {
            $b.prop('disabled', false).html('<i class="fas fa-sparkles mr-1"></i> Bantu Rangkai / Sempurnakan dengan AI');
            Swal.fire('Kesalahan Jaringan', 'Gagal menghubungi layanan AI.', 'error');
        });
    });

    // Save Sub-Bab
    $('#btnSaveBab').on('click', function () {
        var $b = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        var p = {
            bab_id: $('#activeBabId').val(),
            konten_html: $('#editorSurface').html(),
            sumber_penulisan: $('#activeSumber').val()
        };
        p[CSRF_NAME] = csrfToken();
        $.post(base_url + 'kurikulum/save_bab', p, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Sub-Bab Ini');
            if (res && res.status) {
                Swal.fire('Tersimpan!', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
            }
        }, 'json');
    });
});
</script>
