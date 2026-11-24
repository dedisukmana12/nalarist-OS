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
    'menunggu_sekolah' => ['label' => 'Menunggu Balasan', 'cls' => 'badge-danger'],
    'dibalas'          => ['label' => 'Sudah Dibalas',    'cls' => 'badge-info'],
    'selesai'          => ['label' => 'Selesai',          'cls' => 'badge-success'],
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Komunikasi Orang Tua &amp; NOS Care</h1>
                    <p class="text-muted small mb-0">Inbox Chat Eskalasi dari NOS Care AI, Chat Blast Terarah, dan Master FAQ AI CS</p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalSendBlast">
                    <i class="fas fa-bullhorn mr-1"></i> Kirim Chat Blast ke Orang Tua
                </button>
            </div>

            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabInboxOrtu" role="tab">
                        Inbox Chat Ortu (<?= count($threads) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabBlastHistory" role="tab">
                        Riwayat Chat Blast (<?= count($blasts) ?>)
                    </a>
                </li>
                <?php if ($can_manage_faq): ?>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="pill" href="#tabMasterFaq" role="tab">
                            Master FAQ AI CS (<?= count($faqs) ?>)
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: Inbox Chat Orang Tua -->
                <div class="tab-pane fade show active" id="tabInboxOrtu" role="tabpanel">
                    <div class="row">
                        <div class="col-12 col-lg-5 mb-3">
                            <div class="card">
                                <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.35rem;">
                                    <span class="font-weight-bold">Daftar Tiket Masuk</span>
                                    <div class="btn-group btn-group-xs">
                                        <a href="<?= base_url('komunikasi') ?>" class="btn btn-xs <?= $filter_tujuan === '' ? 'btn-primary' : 'btn-default' ?>">Semua</a>
                                        <a href="<?= base_url('komunikasi?tujuan=wali_kelas') ?>" class="btn btn-xs <?= $filter_tujuan === 'wali_kelas' ? 'btn-primary' : 'btn-default' ?>">Wali</a>
                                        <a href="<?= base_url('komunikasi?tujuan=bk') ?>" class="btn btn-xs <?= $filter_tujuan === 'bk' ? 'btn-primary' : 'btn-default' ?>">BK</a>
                                        <a href="<?= base_url('komunikasi?tujuan=kesiswaan') ?>" class="btn btn-xs <?= $filter_tujuan === 'kesiswaan' ? 'btn-primary' : 'btn-default' ?>">Kesiswaan</a>
                                        <a href="<?= base_url('komunikasi?tujuan=admin') ?>" class="btn btn-xs <?= $filter_tujuan === 'admin' ? 'btn-primary' : 'btn-default' ?>">Admin</a>
                                    </div>
                                </div>
                                <div class="list-group list-group-flush" style="max-height: 520px; overflow-y: auto;">
                                    <?php if (empty($threads)): ?>
                                        <div class="text-center text-muted py-5 small">Belum ada percakapan dari orang tua.</div>
                                    <?php else: ?>
                                        <?php foreach ($threads as $th):
                                            $sb = $statusBadge[$th->status] ?? ['label' => $th->status, 'cls' => 'badge-secondary'];
                                            ?>
                                            <a href="javascript:void(0)" class="list-group-item list-group-item-action thread-item" data-id="<?= (int)$th->id ?>">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="font-weight-bold text-truncate" style="max-width: 65%;"><?= html_escape($th->subjek) ?></span>
                                                    <span class="badge <?= $sb['cls'] ?>"><?= $sb['label'] ?></span>
                                                </div>
                                                <div class="small text-muted d-flex justify-content-between">
                                                    <span><?= html_escape($th->parent_name ?: $th->parent_phone) ?><?= !empty($th->nama_siswa) ? ' &bull; ' . html_escape($th->nama_siswa) : '' ?></span>
                                                    <span class="badge badge-primary"><?= html_escape($tujuanLabel[$th->tujuan] ?? $th->tujuan) ?></span>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-7 mb-3">
                            <div class="card">
                                <div class="card-header d-flex align-items-center justify-content-between">
                                    <div id="activeThreadTitle" class="font-weight-bold">Pilih percakapan di sebelah kiri</div>
                                    <button type="button" class="btn btn-xs btn-success d-none" id="btnCloseThread">
                                        <i class="fas fa-check mr-1"></i> Tandai Selesai
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div id="aiSummaryBox" class="alert alert-default-info py-2 small d-none">
                                        <div class="font-weight-bold mb-1"><i class="fas fa-sparkles mr-1"></i>Ringkasan Konteks dari NOS Care AI:</div>
                                        <div id="aiSummaryText" style="white-space: pre-line;"></div>
                                    </div>
                                    <div id="threadMsgStream" class="mb-3 p-2" style="min-height: 260px; max-height: 360px; overflow-y: auto; background: var(--nos-surface-subtle); border-radius: 10px;">
                                        <div class="text-center text-muted py-5 small">Klik salah satu tiket untuk membaca percakapan &amp; membalas orang tua.</div>
                                    </div>
                                    <form id="formSchoolReply" class="d-none">
                                        <input type="hidden" id="replyThreadId" name="thread_id" value="">
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="replyMsgInput" name="message" placeholder="Tulis balasan resmi sekolah ke orang tua..." required>
                                            <div class="input-group-append">
                                                <button type="submit" class="btn btn-primary">Kirim Balasan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Riwayat Chat Blast -->
                <div class="tab-pane fade" id="tabBlastHistory" role="tabpanel">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="font-weight-bold">Riwayat Chat Blast &amp; Statistik Baca</span>
                            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalSendBlast">
                                <i class="fas fa-plus mr-1"></i> Blast Baru
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Judul &amp; Pesan</th>
                                        <th>Target</th>
                                        <th>Pengirim</th>
                                        <th class="text-center">Dibaca</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($blasts)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada Chat Blast yang dikirim.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($blasts as $b): ?>
                                            <tr>
                                                <td class="text-muted small nos-tabular text-nowrap"><?= html_escape($b->created_at) ?></td>
                                                <td>
                                                    <div class="font-weight-bold"><?= html_escape($b->judul) ?></div>
                                                    <div class="small text-muted"><?= nl2br(html_escape(mb_substr($b->pesan, 0, 180))) ?></div>
                                                </td>
                                                <td>
                                                    <?php if ($b->target_type === 'semua'): ?>
                                                        <span class="badge badge-primary">Semua Orang Tua</span>
                                                    <?php elseif ($b->target_type === 'kelas'): ?>
                                                        <span class="badge badge-info">Kelas <?= html_escape($b->nama_kelas ?: '-') ?></span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Ortu <?= html_escape($b->nama_siswa ?: '-') ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-muted"><?= html_escape($b->sender_name ?: 'Sekolah') ?></td>
                                                <td class="text-center"><span class="badge badge-success"><?= (int)$b->read_count ?> ortu</span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Master FAQ AI CS (Dinamis) -->
                <?php if ($can_manage_faq): ?>
                    <div class="tab-pane fade" id="tabMasterFaq" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <span class="font-weight-bold">Master FAQ &amp; SOP Layanan Orang Tua (Otak NOS Care AI)</span>
                                <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalAddFaq">
                                    <i class="fas fa-plus mr-1"></i> Tambah FAQ
                                </button>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                        <tr>
                                            <th>Kategori</th>
                                            <th>Pertanyaan &amp; Jawaban SOP</th>
                                            <th class="text-right" style="width: 110px;">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($faqs as $f): ?>
                                            <tr>
                                                <td><span class="badge badge-primary"><?= html_escape($f->kategori) ?></span></td>
                                                <td>
                                                    <div class="font-weight-bold"><?= html_escape($f->pertanyaan) ?></div>
                                                    <div class="small text-muted mt-1"><?= nl2br(html_escape($f->jawaban)) ?></div>
                                                </td>
                                                <td class="text-right text-nowrap">
                                                    <button type="button" class="btn btn-xs btn-default btn-edit-faq"
                                                            data-id="<?= (int)$f->id ?>"
                                                            data-kategori="<?= html_escape($f->kategori) ?>"
                                                            data-pertanyaan="<?= html_escape($f->pertanyaan) ?>"
                                                            data-jawaban="<?= html_escape($f->jawaban) ?>">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-default text-danger btn-del-faq" data-id="<?= (int)$f->id ?>">
                                                        <i class="far fa-trash-alt"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Modal Kirim Chat Blast -->
<div class="modal fade" id="modalSendBlast" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formSendBlast">
                <div class="modal-header">
                    <h5 class="modal-title">Kirim Chat Blast ke Orang Tua</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-group">
                        <label>Target Penerima</label>
                        <select name="target_type" id="blastTargetType" class="form-control">
                            <option value="semua">Seluruh Orang Tua Siswa</option>
                            <option value="kelas">Per Kelas / Rombel</option>
                            <option value="siswa">Orang Tua Siswa Tertentu</option>
                        </select>
                    </div>
                    <div class="form-group d-none" id="wrapTargetKelas">
                        <label>Pilih Kelas</label>
                        <select name="target_kelas_id" class="form-control">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl->id_kelas ?>"><?= html_escape($cl->nama_kelas) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group d-none" id="wrapTargetSiswa">
                        <label>Pilih Siswa</label>
                        <select name="target_siswa_id" class="form-control select2" style="width: 100%;">
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st->id_siswa ?>"><?= html_escape($st->nama) ?> (<?= html_escape($st->nis) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Judul Pesan</label>
                        <input type="text" name="judul" class="form-control" placeholder="Contoh: Pengingat Ujian PTS &amp; Pengambilan Rapor" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Isi Pesan Blast</label>
                        <textarea name="pesan" class="form-control" rows="4" required placeholder="Tuliskan informasi resmi untuk orang tua..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Blast Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($can_manage_faq): ?>
<!-- Modal Tambah FAQ -->
<div class="modal fade" id="modalAddFaq" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddFaq">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah FAQ NOS Care AI</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" class="form-control" placeholder="Contoh: Izin &amp; Kehadiran, Administrasi, Akademik" required>
                    </div>
                    <div class="form-group">
                        <label>Pertanyaan Umum Orang Tua</label>
                        <input type="text" name="pertanyaan" class="form-control" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Jawaban / SOP Resmi Sekolah</label>
                        <textarea name="jawaban" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit FAQ -->
<div class="modal fade" id="modalEditFaq" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditFaq">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah FAQ NOS Care AI</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id" id="editFaqId">
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" id="editFaqKat" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Pertanyaan Umum</label>
                        <input type="text" name="pertanyaan" id="editFaqQ" class="form-control" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Jawaban / SOP Resmi</label>
                        <textarea name="jawaban" id="editFaqA" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    var activeThreadId = 0;

    if ($.fn.select2) {
        $('#modalSendBlast .select2').select2({ dropdownParent: $('#modalSendBlast') });
    }

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
        return o;
    }
    function esc(s) {
        return $('<div/>').text(s || '').html();
    }

    $('#blastTargetType').on('change', function () {
        var v = $(this).val();
        $('#wrapTargetKelas').toggleClass('d-none', v !== 'kelas');
        $('#wrapTargetSiswa').toggleClass('d-none', v !== 'siswa');
    });

    function loadThread(id) {
        activeThreadId = id;
        $('#replyThreadId').val(id);
        $.getJSON(base_url + 'komunikasi/thread_messages/' + id, function (res) {
            if (!res || !res.status) return;
            var t = res.thread;
            $('#activeThreadTitle').text(t.subjek + ' — ' + (t.parent_name || t.parent_phone));
            $('#btnCloseThread').toggleClass('d-none', t.status === 'selesai');
            if (t.ai_summary) {
                $('#aiSummaryText').text(t.ai_summary);
                $('#aiSummaryBox').removeClass('d-none');
            } else {
                $('#aiSummaryBox').addClass('d-none');
            }

            var html = '';
            (res.messages || []).forEach(function (m) {
                var isSchool = (m.sender_type === 'school');
                var isAi = (m.sender_type === 'ai_cs');
                var align = isSchool ? 'text-right' : 'text-left';
                var bg = isSchool ? 'background: var(--nos-primary); color: #fff;'
                       : (isAi ? 'background: var(--nos-primary-soft); color: var(--nos-text); border: 1px solid var(--nos-primary-border);'
                               : 'background: var(--nos-surface); color: var(--nos-text); border: 1px solid var(--nos-border);');
                var who = isSchool ? (m.sender_name || 'Sekolah') : (isAi ? 'NOS Care AI' : (t.parent_name || 'Orang Tua'));
                html += '<div class="mb-2 ' + align + '">' +
                    '<div class="d-inline-block text-left p-2 px-3" style="max-width: 82%; border-radius: 12px; ' + bg + '">' +
                        '<div style="font-size: 0.7rem; opacity: 0.8; font-weight: 700;">' + esc(who) + ' &bull; ' + esc(m.created_at) + '</div>' +
                        '<div style="font-size: 0.85rem; white-space: pre-wrap;">' + esc(m.message) + '</div>' +
                    '</div></div>';
            });
            $('#threadMsgStream').html(html || '<div class="text-muted text-center py-4 small">Belum ada pesan.</div>');
            $('#threadMsgStream').scrollTop($('#threadMsgStream')[0].scrollHeight);
            $('#formSchoolReply').removeClass('d-none');
        });
    }

    $(document).on('click', '.thread-item', function () {
        $('.thread-item').removeClass('active');
        $(this).addClass('active');
        loadThread($(this).data('id'));
    });

    $('#formSchoolReply').on('submit', function (e) {
        e.preventDefault();
        var msg = $.trim($('#replyMsgInput').val());
        if (!activeThreadId || !msg) return;
        var p = csrfObj();
        p.thread_id = activeThreadId;
        p.message = msg;
        $.post(base_url + 'komunikasi/reply_thread', p, function (res) {
            if (res && res.status) {
                $('#replyMsgInput').val('');
                loadThread(activeThreadId);
                showSuccessToast(res.message);
            } else {
                showDangerToast((res && res.message) || 'Gagal mengirim balasan.');
            }
        }, 'json');
    });

    $('#btnCloseThread').on('click', function () {
        if (!activeThreadId) return;
        var p = csrfObj();
        p.thread_id = activeThreadId;
        $.post(base_url + 'komunikasi/close_thread', p, function (res) {
            if (res && res.status) location.reload();
        }, 'json');
    });

    function bindForm(sel, url) {
        $(sel).on('submit', function (e) {
            e.preventDefault();
            var $b = $(this).find('[type="submit"]').prop('disabled', true);
            $.post(base_url + url, $(this).serialize(), function (res) {
                $b.prop('disabled', false);
                if (res && res.status) {
                    showSuccessToast(res.message);
                    setTimeout(function () { location.reload(); }, 650);
                } else {
                    showDangerToast((res && res.message) || 'Gagal menyimpan.');
                }
            }, 'json').fail(function () { $b.prop('disabled', false); showDangerToast('Kesalahan jaringan.'); });
        });
    }

    bindForm('#formSendBlast', 'komunikasi/send_blast');
    bindForm('#formAddFaq', 'komunikasi/store_faq');
    bindForm('#formEditFaq', 'komunikasi/update_faq');

    $(document).on('click', '.btn-edit-faq', function () {
        $('#editFaqId').val($(this).data('id'));
        $('#editFaqKat').val($(this).data('kategori'));
        $('#editFaqQ').val($(this).data('pertanyaan'));
        $('#editFaqA').val($(this).data('jawaban'));
        $('#modalEditFaq').modal('show');
    });

    $(document).on('click', '.btn-del-faq', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus FAQ ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (r.value) {
                    var p = csrfObj(); p.id = id;
                    $.post(base_url + 'komunikasi/delete_faq', p, function (res) {
                        if (res && res.status) location.reload();
                    }, 'json');
                }
            });
    });
});
</script>
