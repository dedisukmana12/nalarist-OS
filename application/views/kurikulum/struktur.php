<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$isKemenag = ($dokumen->mode_naungan === 'kemenag');
$kelLabels = [
    'pai_arab' => $isKemenag ? 'A. Kelompok PAI & Bahasa Arab (Kemenag)' : 'A. Pendidikan Agama & Budi Pekerti',
    'wajib'    => 'B. Kelompok Mata Pelajaran Wajib / Umum',
    'pilihan'  => 'C. Kelompok Mata Pelajaran Pilihan / Peminatan (termasuk Koding & AI)',
    'mulok'    => 'D. Muatan Lokal (Daerah / Kekhasan Lembaga)',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-table text-info mr-1"></i> Struktur Kurikulum &amp; Alokasi JP
                    </h1>
                    <p class="text-muted small mb-0">
                        Matriks resmi beban belajar mingguan &amp; tahunan — terhubung langsung ke <strong>Generator Jadwal Pelajaran</strong>
                    </p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalAddMapelJp">
                        <i class="fas fa-plus mr-1"></i> Tambah Baris Mapel
                    </button>
                    <button type="button" class="btn btn-sm btn-warning font-weight-bold shadow-sm" id="btnSyncJadwal">
                        <i class="fas fa-sync-alt mr-1"></i> Sinkronkan ke Generator Jadwal
                    </button>
                    <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" id="btnSaveStrukturTop">
                        <i class="fas fa-save mr-1"></i> Simpan Struktur JP
                    </button>
                </div>
            </div>

            <form id="formStrukturJp">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover mb-0" style="font-size: 0.84rem;">
                                <thead class="thead-light">
                                <tr>
                                    <th style="width: 36px;" class="text-center">#</th>
                                    <th>Mata Pelajaran</th>
                                    <th style="width: 145px;">Kelompok</th>
                                    <th style="width: 85px;" class="text-center">JP/Mgg</th>
                                    <th style="width: 105px;" class="text-center">Blok Jadwal</th>
                                    <th style="width: 85px;" class="text-center">Pekan</th>
                                    <th style="width: 95px;" class="text-center">Kokurikuler/Th</th>
                                    <th style="width: 95px;" class="text-center">Total/Th</th>
                                    <th style="width: 45px;" class="text-center">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $lastKel = '';
                                $no = 1;
                                $sumIntraMgg = 0;
                                $sumKokTh = 0;
                                $sumTotalTh = 0;
                                foreach ($rows as $idx => $r):
                                    $sumIntraMgg += (int)$r->jp_intra_minggu;
                                    $sumKokTh    += (int)$r->jp_kokurikuler_tahun;
                                    $sumTotalTh  += (int)$r->total_jp_tahun;
                                    if ($r->kelompok !== $lastKel):
                                        $lastKel = $r->kelompok;
                                ?>
                                    <tr class="bg-light">
                                        <td colspan="9" class="font-weight-bold text-primary py-2 px-3">
                                            <?= html_escape($kelLabels[$lastKel] ?? strtoupper($lastKel)) ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                    <tr>
                                        <td class="text-center align-middle text-muted nos-tabular"><?= $no++ ?></td>
                                        <td class="align-middle font-weight-bold">
                                            <?= html_escape($r->nama_mapel) ?>
                                            <input type="hidden" name="rows[<?= $idx ?>][id]" value="<?= (int)$r->id ?>">
                                        </td>
                                        <td class="align-middle">
                                            <select name="rows[<?= $idx ?>][kelompok]" class="form-control form-control-sm">
                                                <option value="pai_arab" <?= $r->kelompok === 'pai_arab' ? 'selected' : '' ?>>PAI &amp; Arab</option>
                                                <option value="wajib" <?= $r->kelompok === 'wajib' ? 'selected' : '' ?>>Wajib</option>
                                                <option value="pilihan" <?= $r->kelompok === 'pilihan' ? 'selected' : '' ?>>Pilihan</option>
                                                <option value="mulok" <?= $r->kelompok === 'mulok' ? 'selected' : '' ?>>Mulok</option>
                                            </select>
                                        </td>
                                        <td class="align-middle">
                                            <input type="number" name="rows[<?= $idx ?>][jp_intra_minggu]" class="form-control form-control-sm text-center inp-jp" min="0" max="12" value="<?= (int)$r->jp_intra_minggu ?>">
                                        </td>
                                        <td class="align-middle">
                                            <select name="rows[<?= $idx ?>][alokasi_blok]" class="form-control form-control-sm">
                                                <?php foreach (['1','2','3','2+1','2+2','4','3+2','2+2+2'] as $bl): ?>
                                                    <option value="<?= $bl ?>" <?= $r->alokasi_blok === $bl ? 'selected' : '' ?>><?= $bl ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="align-middle">
                                            <input type="number" name="rows[<?= $idx ?>][pekan_efektif]" class="form-control form-control-sm text-center inp-pekan" min="1" max="52" value="<?= (int)$r->pekan_efektif ?>">
                                        </td>
                                        <td class="align-middle">
                                            <input type="number" name="rows[<?= $idx ?>][jp_kokurikuler_tahun]" class="form-control form-control-sm text-center inp-kok" min="0" max="500" value="<?= (int)$r->jp_kokurikuler_tahun ?>">
                                        </td>
                                        <td class="align-middle text-center font-weight-bold nos-tabular cell-total"><?= (int)$r->total_jp_tahun ?> JP</td>
                                        <td class="align-middle text-center">
                                            <button type="button" class="btn btn-xs btn-outline-danger btn-del-jp" data-id="<?= (int)$r->id ?>" title="Hapus"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="3" class="text-right">TOTAL ALOKASI STRUKTUR KURIKULUM:</td>
                                    <td class="text-center nos-tabular"><?= $sumIntraMgg ?> JP</td>
                                    <td colspan="2"></td>
                                    <td class="text-center nos-tabular"><?= $sumKokTh ?> JP</td>
                                    <td class="text-center nos-tabular text-primary"><?= $sumTotalTh ?> JP</td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<!-- Modal Tambah Mapel ke Struktur -->
<div class="modal fade" id="modalAddMapelJp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddStruktur">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Mata Pelajaran ke Struktur Kurikulum</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="small font-weight-bold">Pilih dari Master Mapel (Opsional)</label>
                        <select name="id_mapel" id="selMasterMapel" class="form-control form-control-sm">
                            <option value="">-- Input Manual (Mis. Koding &amp; Kecerdasan Artifisial) --</option>
                            <?php foreach ($mapels as $mp): ?>
                                <option value="<?= (int)$mp->id_mapel ?>" data-nama="<?= html_escape($mp->nama_mapel) ?>"><?= html_escape($mp->nama_mapel) ?> (<?= html_escape($mp->kode) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Nama Mata Pelajaran</label>
                        <input type="text" name="nama_mapel" id="inpNamaMapel" class="form-control form-control-sm" required placeholder="Mis. Koding dan Kecerdasan Artifisial">
                    </div>
                    <div class="form-row">
                        <div class="col-6 form-group">
                            <label class="small font-weight-bold">Kelompok</label>
                            <select name="kelompok" class="form-control form-control-sm">
                                <option value="pai_arab">PAI &amp; Bahasa Arab</option>
                                <option value="wajib" selected>Wajib / Umum</option>
                                <option value="pilihan">Pilihan / Peminatan</option>
                                <option value="mulok">Muatan Lokal</option>
                            </select>
                        </div>
                        <div class="col-3 form-group">
                            <label class="small font-weight-bold">JP / Mgg</label>
                            <input type="number" name="jp_intra_minggu" class="form-control form-control-sm" min="1" max="12" value="2" required>
                        </div>
                        <div class="col-3 form-group">
                            <label class="small font-weight-bold">Kokurikuler/Th</label>
                            <input type="number" name="jp_kokurikuler_tahun" class="form-control form-control-sm" min="0" max="500" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold">Tambahkan</button>
                </div>
            </form>
        </div>
    </div>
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

    $('#selMasterMapel').on('change', function () {
        var nm = $(this).find(':selected').data('nama');
        if (nm) $('#inpNamaMapel').val(nm);
    });

    $(document).on('input', '.inp-jp, .inp-pekan, .inp-kok', function () {
        var $tr = $(this).closest('tr');
        var jp = parseInt($tr.find('.inp-jp').val(), 10) || 0;
        var pk = parseInt($tr.find('.inp-pekan').val(), 10) || 36;
        var kk = parseInt($tr.find('.inp-kok').val(), 10) || 0;
        $tr.find('.cell-total').text(((jp * pk) + kk) + ' JP');
    });

    function saveAllStruktur() {
        var fd = $('#formStrukturJp').serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $('#btnSaveStrukturTop').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        $.post(base_url + 'kurikulum/save_struktur', fd, function (res) {
            $('#btnSaveStrukturTop').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Struktur JP');
            if (res && res.status) {
                Swal.fire('Tersimpan!', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
            }
        }, 'json');
    }

    $('#btnSaveStrukturTop').on('click', saveAllStruktur);

    $('#formAddStruktur').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $.post(base_url + 'kurikulum/add_struktur', fd, function (res) {
            if (res && res.status) location.reload();
            else Swal.fire('Gagal', (res && res.message) || 'Gagal menambah.', 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-jp', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus baris ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus' }).then(function (r) {
            if (r.value) {
                var p = { id: id }; p[CSRF_NAME] = csrfToken();
                $.post(base_url + 'kurikulum/delete_struktur', p, function (res) {
                    if (res && res.status) location.reload();
                }, 'json');
            }
        });
    });

    $('#btnSyncJadwal').on('click', function () {
        Swal.fire({
            title: 'Sinkronkan ke Generator Jadwal?',
            text: 'Beban JP per minggu & alokasi blok dari Struktur Kurikulum ini akan langsung diterapkan ke tabel Beban JP Generator Jadwal.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sinkronkan Sekarang'
        }).then(function (r) {
            if (r.value) {
                var p = {}; p[CSRF_NAME] = csrfToken();
                $.post(base_url + 'kurikulum/sync_jadwal', p, function (res) {
                    if (res && res.status) Swal.fire('Tersinkronisasi!', res.message, 'success');
                    else Swal.fire('Gagal', (res && res.message) || 'Gagal sinkronisasi.', 'error');
                }, 'json');
            }
        });
    });
});
</script>
