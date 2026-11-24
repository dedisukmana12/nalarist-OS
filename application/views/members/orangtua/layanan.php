<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

$tujuanLabel = [
    'wali_kelas' => 'Wali Kelas',
    'bk'         => 'Guru BK',
    'kesiswaan'  => 'Waka Kesiswaan',
    'admin'      => 'Admin / TU',
];
$statusBadge = [
    'menunggu_sekolah' => ['label' => 'Menunggu Sekolah', 'cls' => 'badge-warning'],
    'dibalas'          => ['label' => 'Dibalas Sekolah',  'cls' => 'badge-success'],
    'selesai'          => ['label' => 'Selesai',          'cls' => 'badge-secondary'],
];
$unreadBlasts = 0;
foreach ($blasts as $b) {
    if (empty($b->read_at)) $unreadBlasts++;
}
?>
<main class="nos-parent-body">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
            <div>
                <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">NOS Care &amp; Komunikasi Sekolah</h2>
                <p class="text-muted small mb-0">Tanya Asisten AI CS Sekolah 24/7, teruskan ke petugas sekolah, atau baca pesan blast resmi.</p>
            </div>
            <ul class="nav nav-pills" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabNosCareAi" role="tab">
                        <?= nos_icon('sparkles', 14) ?> NOS Care AI
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabParentThreads" role="tab">
                        Chat Sekolah (<?= count($school_threads) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabParentBlasts" role="tab">
                        Pesan Blast
                        <?php if ($unreadBlasts > 0): ?>
                            <span class="badge badge-danger ml-1"><?= $unreadBlasts ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <!-- TAB 1: NOS Care AI CS (Tier-1 Triage) -->
            <div class="tab-pane fade show active" id="tabNosCareAi" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                        <div class="d-flex align-items-center" style="gap: 0.55rem;">
                            <span class="nos-kpi-icon tone-emerald" style="width: 34px; height: 34px;"><?= nos_icon('sparkles', 16) ?></span>
                            <div>
                                <div class="font-weight-bold" style="font-size: 0.92rem;">NOS Care — Asisten Layanan Orang Tua</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Menjawab info sekolah &amp; perkembangan ananda sebelum diarahkan ke petugas</div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalEskalasi">
                            <i class="fas fa-headset mr-1"></i> Sambungkan ke Petugas Sekolah
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="aiCareStream" class="mb-3 p-3" style="min-height: 290px; max-height: 400px; overflow-y: auto; background: var(--nos-surface-subtle); border-radius: 12px;">
                            <?php if (empty($ai_messages)): ?>
                                <div class="text-center py-4">
                                    <div class="font-weight-bold mb-1">Halo! Ada yang bisa NOS Care bantu?</div>
                                    <p class="text-muted small mb-3">Tanyakan prosedur izin, jadwal ujian, nilai, kedisiplinan, atau layanan tata usaha.</p>
                                    <div class="d-flex justify-content-center flex-wrap" style="gap: 0.45rem;">
                                        <button type="button" class="btn btn-xs btn-default care-chip">Bagaimana prosedur izin tidak masuk sekolah?</button>
                                        <button type="button" class="btn btn-xs btn-default care-chip">Ringkaskan perkembangan nilai &amp; tugas anak saya</button>
                                        <button type="button" class="btn btn-xs btn-default care-chip">Jam operasional layanan Tata Usaha?</button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($ai_messages as $m):
                                    $isParent = ($m->sender_type === 'parent');
                                    ?>
                                    <div class="mb-2 <?= $isParent ? 'text-right' : 'text-left' ?>">
                                        <div class="d-inline-block text-left p-2 px-3"
                                             style="max-width: 84%; border-radius: 13px; <?= $isParent ? 'background: var(--nos-primary); color: #fff;' : 'background: var(--nos-surface); border: 1px solid var(--nos-border); color: var(--nos-text);' ?>">
                                            <div style="font-size: 0.7rem; opacity: 0.8; font-weight: 700;"><?= $isParent ? 'Anda' : 'NOS Care AI' ?></div>
                                            <div style="font-size: 0.86rem; white-space: pre-wrap; line-height: 1.55;"><?= html_escape($m->message) ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div id="escalateBanner" class="alert alert-default-warning py-2 small d-none align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                            <span><i class="fas fa-info-circle mr-1"></i> Pertanyaan Anda tampaknya perlu ditangani langsung oleh pihak sekolah.</span>
                            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalEskalasi">
                                Teruskan ke Petugas Sekolah &rarr;
                            </button>
                        </div>

                        <form id="formNosCareAi">
                            <div class="input-group">
                                <input type="text" id="nosCareInput" class="form-control" placeholder="Tulis pertanyaan Anda ke NOS Care AI..." required>
                                <div class="input-group-append">
                                    <button type="submit" id="btnSendCareAi" class="btn btn-primary">
                                        <i class="fas fa-paper-plane mr-1"></i> Kirim
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TAB 2: Chat 2-Arah dengan Sekolah -->
            <div class="tab-pane fade" id="tabParentThreads" role="tabpanel">
                <div class="row">
                    <div class="col-12 col-lg-5 mb-3">
                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <span class="font-weight-bold">Percakapan dengan Sekolah</span>
                                <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalEskalasi">
                                    <i class="fas fa-plus mr-1"></i> Chat Baru
                                </button>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php if (empty($school_threads)): ?>
                                    <div class="text-center text-muted py-5 small">Belum ada percakapan yang diteruskan ke sekolah.</div>
                                <?php else: ?>
                                    <?php foreach ($school_threads as $th):
                                        $sb = $statusBadge[$th->status] ?? ['label' => $th->status, 'cls' => 'badge-secondary'];
                                        ?>
                                        <a href="javascript:void(0)" class="list-group-item list-group-item-action parent-thread-item" data-id="<?= (int)$th->id ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="font-weight-bold text-truncate" style="max-width: 65%;"><?= html_escape($th->subjek) ?></span>
                                                <span class="badge <?= $sb['cls'] ?>"><?= $sb['label'] ?></span>
                                            </div>
                                            <div class="small text-muted d-flex justify-content-between">
                                                <span>Tujuan: <?= html_escape($tujuanLabel[$th->tujuan] ?? $th->tujuan) ?></span>
                                                <span><?= html_escape($th->last_message_at) ?></span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-7 mb-3">
                        <div class="card">
                            <div class="card-header font-weight-bold" id="parentThreadTitle">Pilih percakapan untuk melihat balasan sekolah</div>
                            <div class="card-body">
                                <div id="parentThreadStream" class="mb-3 p-2" style="min-height: 240px; max-height: 360px; overflow-y: auto; background: var(--nos-surface-subtle); border-radius: 10px;">
                                    <div class="text-center text-muted py-5 small">Klik percakapan di sebelah kiri untuk membaca balasan.</div>
                                </div>
                                <form id="formParentReply" class="d-none">
                                    <div class="input-group">
                                        <input type="text" id="parentReplyInput" class="form-control" placeholder="Tulis balasan Anda..." required>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary">Kirim</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: Pesan Blast dari Sekolah -->
            <div class="tab-pane fade" id="tabParentBlasts" role="tabpanel">
                <?php if (empty($blasts)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5 text-muted small">Belum ada pesan blast resmi dari sekolah.</div>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column" style="gap: 0.75rem;">
                        <?php foreach ($blasts as $b):
                            $isRead = !empty($b->read_at);
                            ?>
                            <div class="card mb-0 blast-card" data-id="<?= (int)$b->id ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-1" style="gap: 0.4rem;">
                                        <div class="font-weight-bold" style="font-size: 0.95rem;"><?= html_escape($b->judul) ?></div>
                                        <div class="d-flex align-items-center" style="gap: 0.4rem;">
                                            <small class="text-muted nos-tabular"><?= html_escape($b->created_at) ?></small>
                                            <?php if ($isRead): ?>
                                                <span class="badge badge-success">Sudah Dibaca</span>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-xs btn-outline-primary btn-mark-blast" data-id="<?= (int)$b->id ?>">
                                                    Tandai Dibaca
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="small text-muted mb-2">Dari: <?= html_escape($b->sender_name ?: 'Sekolah') ?></div>
                                    <div style="font-size: 0.88rem; line-height: 1.6;"><?= nl2br(html_escape($b->pesan)) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Modal Eskalasi ke Petugas Sekolah (Human Handoff) -->
<div class="modal fade" id="modalEskalasi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEskalasi">
                <div class="modal-header">
                    <h5 class="modal-title">Sambungkan ke Petugas Sekolah</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <p class="small text-muted">Ringkasan percakapan Anda bersama NOS Care AI akan otomatis dilampirkan agar petugas sekolah dapat langsung membantu.</p>
                    <div class="form-group">
                        <label>Tujuan Petugas</label>
                        <select name="tujuan" class="form-control">
                            <option value="wali_kelas">Wali Kelas (Izin, Tugas, Perkembangan Kelas)</option>
                            <option value="bk">Guru BK (Konseling &amp; Pembinaan)</option>
                            <option value="kesiswaan">Waka Kesiswaan (Kedisiplinan &amp; Kegiatan)</option>
                            <option value="admin">Admin / Tata Usaha (Administrasi &amp; Akun)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori" class="form-control">
                            <option value="akademik">Akademik / Belajar</option>
                            <option value="izin">Izin Tidak Masuk</option>
                            <option value="kedisiplinan">Kedisiplinan / BK</option>
                            <option value="administrasi">Administrasi / TU</option>
                            <option value="umum">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subjek / Topik Singkat</label>
                        <input type="text" name="subjek" class="form-control" placeholder="Contoh: Izin sakit ananda hari ini" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Pesan Tambahan (opsional)</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Tuliskan detail tambahan untuk petugas sekolah..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitEskalasi">Teruskan ke Sekolah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    var activeParentThread = 0;

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
        return o;
    }
    function esc(s) { return $('<div/>').text(s || '').html(); }

    function appendCareBubble(who, text, isParent) {
        var $s = $('#aiCareStream');
        if ($s.find('.care-chip').length) $s.empty();
        var align = isParent ? 'text-right' : 'text-left';
        var style = isParent
            ? 'background: var(--nos-primary); color: #fff;'
            : 'background: var(--nos-surface); border: 1px solid var(--nos-border); color: var(--nos-text);';
        $s.append(
            '<div class="mb-2 ' + align + '">' +
                '<div class="d-inline-block text-left p-2 px-3" style="max-width: 84%; border-radius: 13px; ' + style + '">' +
                    '<div style="font-size: 0.7rem; opacity: 0.8; font-weight: 700;">' + esc(who) + '</div>' +
                    '<div style="font-size: 0.86rem; white-space: pre-wrap; line-height: 1.55;">' + esc(text) + '</div>' +
                '</div>' +
            '</div>'
        );
        $s.scrollTop($s[0].scrollHeight);
    }

    $(document).on('click', '.care-chip', function () {
        $('#nosCareInput').val($(this).text()).focus();
        $('#formNosCareAi').trigger('submit');
    });

    $('#formNosCareAi').on('submit', function (e) {
        e.preventDefault();
        var msg = $.trim($('#nosCareInput').val());
        if (!msg) return;
        $('#nosCareInput').val('');
        appendCareBubble('Anda', msg, true);

        var $btn = $('#btnSendCareAi').prop('disabled', true);
        var p = csrfObj();
        p.message = msg;
        $.post(base_url + 'orangtua/layanan_ai_send', p, function (res) {
            $btn.prop('disabled', false);
            if (res && res.status) {
                appendCareBubble('NOS Care AI', res.reply, false);
                if (res.escalate_suggested) {
                    $('#escalateBanner').removeClass('d-none').addClass('d-flex');
                }
            } else {
                appendCareBubble('NOS Care AI', (res && res.message) || 'Maaf, terjadi kendala sementara.', false);
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            appendCareBubble('NOS Care AI', 'Gagal terhubung ke server. Silakan coba lagi.', false);
        });
    });

    $('#formEskalasi').on('submit', function (e) {
        e.preventDefault();
        var $b = $('#btnSubmitEskalasi').prop('disabled', true);
        $.post(base_url + 'orangtua/layanan_eskalasi', $(this).serialize(), function (res) {
            $b.prop('disabled', false);
            if (res && res.status) {
                Swal.fire('Terkirim', res.message, 'success').then(function () { location.reload(); });
            } else {
                showDangerToast((res && res.message) || 'Gagal meneruskan percakapan.');
            }
        }, 'json').fail(function () { $b.prop('disabled', false); showDangerToast('Kesalahan jaringan.'); });
    });

    function loadParentThread(id) {
        activeParentThread = id;
        $.getJSON(base_url + 'orangtua/layanan_thread_messages/' + id, function (res) {
            if (!res || !res.status) return;
            $('#parentThreadTitle').text(res.thread.subjek);
            var html = '';
            (res.messages || []).forEach(function (m) {
                var isParent = (m.sender_type === 'parent');
                var who = isParent ? 'Anda' : (m.sender_type === 'ai_cs' ? 'NOS Care AI' : (m.sender_name || 'Petugas Sekolah'));
                var style = isParent
                    ? 'background: var(--nos-primary); color: #fff;'
                    : 'background: var(--nos-surface); border: 1px solid var(--nos-border); color: var(--nos-text);';
                html += '<div class="mb-2 ' + (isParent ? 'text-right' : 'text-left') + '">' +
                    '<div class="d-inline-block text-left p-2 px-3" style="max-width: 84%; border-radius: 12px; ' + style + '">' +
                        '<div style="font-size: 0.7rem; opacity: 0.8; font-weight: 700;">' + esc(who) + ' &bull; ' + esc(m.created_at) + '</div>' +
                        '<div style="font-size: 0.85rem; white-space: pre-wrap;">' + esc(m.message) + '</div>' +
                    '</div></div>';
            });
            $('#parentThreadStream').html(html);
            $('#parentThreadStream').scrollTop($('#parentThreadStream')[0].scrollHeight);
            $('#formParentReply').toggleClass('d-none', res.thread.status === 'selesai');
        });
    }

    $(document).on('click', '.parent-thread-item', function () {
        $('.parent-thread-item').removeClass('active');
        $(this).addClass('active');
        loadParentThread($(this).data('id'));
    });

    $('#formParentReply').on('submit', function (e) {
        e.preventDefault();
        var msg = $.trim($('#parentReplyInput').val());
        if (!activeParentThread || !msg) return;
        var p = csrfObj();
        p.thread_id = activeParentThread;
        p.message = msg;
        $.post(base_url + 'orangtua/layanan_send_reply', p, function (res) {
            if (res && res.status) {
                $('#parentReplyInput').val('');
                loadParentThread(activeParentThread);
            }
        }, 'json');
    });

    $(document).on('click', '.btn-mark-blast', function () {
        var $btn = $(this);
        var p = csrfObj();
        p.blast_id = $btn.data('id');
        $.post(base_url + 'orangtua/layanan_mark_blast_read', p, function (res) {
            if (res && res.status) {
                $btn.replaceWith('<span class="badge badge-success">Sudah Dibaca</span>');
            }
        }, 'json');
    });
});
</script>
