<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 23/08/20
 * Time: 23:18
 */
?>
<div class="content-wrapper" style="margin-top: -1px;">
    <div class="sticky">
    </div>
    <section class="content overlap p-2 p-md-4">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <?php $this->load->view('members/siswa/templates/top'); ?>
                </div>
            </div>

            <div class="container-fluid h-100">
                <div class="row h-100 justify-content-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="card">
                            <div class="card-body p-4">
                                <?php if ($support && $valid) : ?>
                                    <div class="text-center mb-4">
                                        <span class="nos-kpi-icon tone-emerald mb-2" style="width: 48px; height: 48px; margin: 0 auto;">
                                            <?= nos_icon('graduation', 24) ?>
                                        </span>
                                        <h4 class="font-weight-bold mb-1">Konfirmasi Ujian</h4>
                                        <span class="badge badge-primary"><?= html_escape($bank->kode_jenis . ' • ' . $bank->tahun . ' • Smt ' . $bank->smt) ?></span>
                                    </div>
                                    <?php
                                    $jk = json_decode(json_encode($bank->bank_kelas));
                                    $jumlahKelas = json_decode(json_encode(unserialize($jk ?? '')));
                                    $kelasbank = '';
                                    $no = 1;
                                    foreach ($jumlahKelas as $j) {
                                        foreach ($kelas as $k) {
                                            if ($j->kelas_id === $k->id_kelas) {
                                                if ($no > 1) $kelasbank .= ', ';
                                                $kelasbank .= $k->nama_kelas;
                                                $no++;
                                            }
                                        }
                                    }
                                    ?>
                                    <?= form_open('', array('id' => 'konfir')) ?>
                                    <input type="hidden" name="siswa" value="<?= $siswa->id_siswa ?>">
                                    <input type="hidden" name="jadwal" value="<?= $bank->id_jadwal ?>">
                                    <input type="hidden" name="bank" value="<?= $bank->id_bank ?>">

                                    <ul class="list-group list-group-unbordered mb-3">
                                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Mata Pelajaran</span>
                                            <strong><?= html_escape($bank->nama_mapel) ?></strong>
                                        </li>
                                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Kelas</span>
                                            <strong><?= html_escape($kelasbank) ?></strong>
                                        </li>
                                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Durasi Waktu</span>
                                            <strong class="nos-tabular"><?= $bank->durasi_ujian ?> Menit</strong>
                                        </li>
                                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Jumlah Soal</span>
                                            <strong class="nos-tabular"><?= $bank->tampil_pg + $bank->tampil_kompleks + $bank->tampil_jodohkan + $bank->tampil_isian + $bank->tampil_esai ?> Butir</strong>
                                        </li>
                                        <?php if ($bank->token === '1') : ?>
                                            <li class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between" style="gap: 12px;">
                                                <span class="font-weight-bold d-inline-flex align-items-center" style="gap: 6px; color: var(--nos-accent-hover);">
                                                    <?= nos_icon('key', 16) ?> Token Ujian
                                                </span>
                                                <div style="width: 180px;">
                                                    <input type="text" id="input-token" class="form-control text-center font-weight-bold"
                                                           style="letter-spacing: 0.2em; text-transform: uppercase; height: 42px; font-family: var(--nos-font-mono); font-size: 1.05rem;"
                                                           name="token" placeholder="TOKEN" autocomplete="off"/>
                                                </div>
                                            </li>
                                        <?php endif; ?>
                                    </ul>

                                    <div class="alert alert-default-info mb-4">
                                        <div class="font-weight-bold mb-1 small">Pengawas Ujian:</div>
                                        <ul class="pl-3 mb-0 small">
                                            <?php foreach ($pengawas as $pws) : ?>
                                                <li><?= html_escape($pws->nama_guru) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>

                                    <button id="load-soal" type="submit" class="btn btn-primary btn-block btn-lg">
                                        <i class="fas fa-play-circle mr-1"></i> MULAI UJIAN
                                    </button>
                                    <?= form_close(); ?>

                                <?php elseif (!$valid) : ?>
                                    <div class="alert alert-default-danger text-center p-4 mb-2">
                                        <h5 class="font-weight-bold"><i class="fas fa-ban mr-1"></i> Ujian Tidak Dapat Dilanjutkan</h5>
                                        <p class="mb-0">Silakan hubungi proktor ruangan untuk izin lanjut ujian, lalu muat ulang halaman ini.</p>
                                    </div>
                                <?php elseif (!$support): ?>
                                    <div class="alert alert-default-danger text-center p-4 mb-0">
                                        <h5 class="font-weight-bold"><i class="fas fa-ban mr-1"></i> Browser Tidak Didukung</h5>
                                        <p class="mb-0">Silakan gunakan browser Google Chrome atau Mozilla Firefox versi terbaru.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url() ?>/assets/app/js/redirect.js"></script>
<script>
    $('#konfir').submit(function (e) {
        e.stopPropagation();
        e.preventDefault();

        swal.fire({
            title: "Membuka Soal",
            text: "Silahkan tunggu....",
            button: false,
            closeOnClickOutside: false,
            closeOnEsc: false,
            allowEscapeKey: false,
            allowOutsideClick: false,
            onOpen: () => {
                swal.showLoading();
            }
        });
        console.log($(this).serialize());
        var jadwal = $(this).find('input[name="jadwal"]').val();
        $.ajax({
            type: 'POST',
            url: base_url + 'siswa/validasisiswa',
            data: $(this).serialize(),
            success: function (data) {
                console.log(data);
                // jika menggunakan token, cek token
                if (data.token === true) {
                    // token ok
                    // cek browser dulu
                    if (data.support === false) {
                        // browser tidak support
                        // siswa stop disini
                        swal.fire({
                            "title": "Error",
                            "html": "Browser tidak mendukung!<br>Gunakan browser Chrome, atau Mozilla<br>005",
                            "icon": "error"
                        });
                    } else {
                        // browser OK
                        // cek izin ujian
                        if (data.izinkan === true) {
                            // diizinkan
                            // cek sisa waktu
                            if (data.ada_waktu === true) {
                                // masih ada waktu
                                // cek apakah ada soal?
                                if (data.jml_soal > 0) {
                                    // ada soal
                                    // siswa masuk halaman ujian
                                    window.location.href = base_url + 'siswa/penilaian/' + jadwal;
                                } else {
                                    // soal belum dibuat
                                    swal.fire({
                                        "title": "Error",
                                        "html": "Tidak ada soal ujian<br>Hubungi proktor<br>004",
                                        "icon": "error"
                                    });
                                }
                            } else {
                                // siswa logout ditengah ujian dan tidak melanjutkan sampai waktu ujian habis
                                // admin harus reset waktu
                                swal.fire({
                                    "title": "Error",
                                    "html": data.warn.msg + "<br>Hubungi proktor<br>003",
                                    "icon": "error"
                                });
                            }
                        } else {
                            // ditengah ujian, siswa ganti hape/komputer
                            // siswa tidak diizinkan ujian
                            // admin perlu reset izin
                            swal.fire({
                                "title": "Error",
                                "html": "Anda sedang mengerjakan ujian di perangkat lain<br>Hubungi proktor<br>002",
                                "icon": "error"
                            });
                        }
                    }
                } else {
                    // token salah, atau token tidak dibuat oleh admin
                    swal.fire({
                        "title": "Error",
                        "html": "TOKEN salah!<br>Hubungi proktor<br>001",
                        "icon": "error"
                    });
                }
            }, error: function (xhr, error, status) {
                swal.fire({
                    "title": "Error",
                    "html": "Coba kembali ke beranda, lalu ulangi lagi<br>006",
                    "icon": "error"
                });
                console.log(xhr.responseText);
            }
        });
    });

    console.log('mnt', getMinutes('2023-01-30 11:30:30'));

    function getMinutes(d) {
        var startTime = new Date(d);
        var endTime = new Date();
        endTime.setHours(endTime.getHours() - startTime.getHours());
        endTime.setMinutes(endTime.getMinutes() - startTime.getMinutes());
        endTime.setSeconds(endTime.getSeconds() - startTime.getSeconds());

        return {h: endTime.getHours(), m: endTime.getMinutes(), s: endTime.getSeconds()}
    }

</script>
