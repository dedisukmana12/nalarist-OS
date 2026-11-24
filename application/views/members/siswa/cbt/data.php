<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 07/08/20
 * Time: 22:29
 */

$arrGuru = [];
foreach ($guru as $g) {
    $arrGuru[$g->id_guru] = $g->nama_guru;
}

$jam_pertama = null;
$jadwal_selesai = [];
?>
<div class="content-wrapper" style="margin-top: -1px;">
    <div class="sticky">
    </div>
    <section class="content overlap p-2 p-md-4">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <?php
                    $cbt_setting = [];
                    $this->load->view('members/siswa/templates/top'); ?>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('id-card', 17) ?>
                                <span>Informasi Peserta &amp; Tata Tertib Ujian</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5 mb-3 mb-md-0">
                                    <?php if ($cbt_info == null) : ?>
                                        <div class="alert alert-default-warning mb-0 text-center">
                                            Belum ada pengaturan ruang &amp; sesi ujian.
                                        </div>
                                    <?php else: ?>
                                        <div class="p-3 rounded" style="background: var(--nos-surface-subtle); border: 1px solid var(--nos-border);">
                                            <div class="font-weight-bold mb-2" style="font-size: 0.96rem;"><?= html_escape($siswa->nama) ?></div>
                                            <ul class="list-group list-group-unbordered mb-0">
                                                <?php
                                                $arrTitle = ['No. Peserta', 'Ruang', 'Sesi', 'Waktu Mulai', 'Waktu Selesai'];
                                                $arrSub = [$cbt_info->no_peserta->nomor_peserta ?? '', $cbt_info->nama_ruang ?? '', $cbt_info->nama_sesi ?? '', substr($cbt_info->waktu_mulai, 0, -3), substr($cbt_info->waktu_akhir, 0, -3)];
                                                foreach ($arrTitle as $key => $title) :
                                                    if ($arrSub[$key] == null) array_push($cbt_setting, $title);
                                                    ?>
                                                    <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center" style="font-size: 0.84rem;">
                                                        <span class="text-muted"><?= $title ?></span>
                                                        <strong class="nos-tabular"><?= html_escape($arrSub[$key]) ?></strong>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-7">
                                    <div class="alert alert-default-danger mb-0 h-100">
                                        <div class="font-weight-bold mb-2 d-flex align-items-center" style="gap: 0.4rem;">
                                            <?= nos_icon('shield', 16) ?>
                                            <span>Tata Tertib Selama Pelaksanaan Ujian</span>
                                        </div>
                                        <p class="mb-2 small">Selama melaksanakan ulangan/ujian, <strong>peserta dilarang</strong>:</p>
                                        <ul class="pl-3 mb-0 small" style="line-height: 1.65;">
                                            <li>Meninggalkan ruang ujian tanpa izin pengawas.</li>
                                            <li>Keluar/logout dari aplikasi sebelum menyelesaikan ujian tanpa izin pengawas.</li>
                                            <li>Saling memberitahukan jawaban sesama peserta.</li>
                                            <li>Membawa makanan, minuman, atau perangkat lain tanpa izin ke ruang ujian.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('graduation', 17) ?>
                                <span>Jadwal Penilaian Hari Ini</span>
                            </div>
                            <span class="badge badge-primary"><?= buat_tanggal(date('D, d M Y')) ?></span>
                        </div>
                        <div class="card-body">
                            <div class="row" id="jadwal-content">
                                <?php
                                if ($cbt_info == null || count($cbt_setting) > 0) : ?>
                                    <div class="col-12">
                                        <div class="alert alert-default-warning text-center mb-0">
                                            Pengaturan ruang/sesi peserta belum lengkap. Silakan hubungi Proktor/Admin.
                                        </div>
                                    </div>
                                <?php else:
                                    $jamSesi = $cbt_info == null ? '0' : (isset($cbt_info->sesi_id) ? $cbt_info->sesi_id : $cbt_info->id_sesi);
                                    if (isset($cbt_jadwal[date('Y-m-d')]) && count($cbt_jadwal[date('Y-m-d')]) > 0) :
                                        foreach ($cbt_jadwal[date('Y-m-d')] as $key => $jadwal)  :
                                            $kk = unserialize($jadwal->bank_kelas ?? '');
                                            $arrKelasCbt = [];
                                            foreach ($kk as $k) {
                                                array_push($arrKelasCbt, $k['kelas_id']);
                                            }

                                            $startDay = strtotime($jadwal->tgl_mulai);
                                            $endDay = strtotime($jadwal->tgl_selesai);
                                            $today = strtotime(date('Y-m-d'));

                                            $sesiMulai = new DateTime($sesi[$jamSesi]['mulai']);
                                            $sesiSampai = new DateTime($sesi[$jamSesi]['akhir']);
                                            $now = strtotime(date('H:i'));

                                            $durasi = $elapsed[$jadwal->id_jadwal];
                                            $jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke] = $durasi != null ? $durasi->status == '2' : false;

                                            if ($durasi != null) {
                                                $selesai = $durasi->selesai != null;
                                                $lanjutkan = $durasi->lama_ujian != null;
                                                $reset = $durasi->reset;
                                                if ($lanjutkan != null && !$selesai) {
                                                    $badge_cls = 'badge-warning';
                                                    $badge_txt = 'Sedang Berlangsung';
                                                } elseif ($selesai) {
                                                    $badge_cls = 'badge-success';
                                                    $badge_txt = 'Selesai';
                                                } else {
                                                    $badge_cls = 'badge-primary';
                                                    $badge_txt = 'Siap Dikerjakan';
                                                }
                                            } else {
                                                $selesai = false;
                                                $lanjutkan = false;
                                                $reset = 0;
                                                $badge_cls = 'badge-primary';
                                                $badge_txt = 'Siap Dikerjakan';
                                            }
                                            $jam_ke = $jadwal->jam_ke == '0' ? '1' : $jadwal->jam_ke;
                                            ?>
                                            <div class="jadwal-cbt col-md-6 col-lg-4 mb-3">
                                                <div class="nos-exam-card">
                                                    <div class="nos-exam-card-top">
                                                        <span>Jam ke-<?= $jam_ke ?></span>
                                                        <span class="nos-tabular d-inline-flex align-items-center" style="gap: 4px;">
                                                            <?= nos_icon('clock', 14) ?> <?= $jadwal->durasi_ujian ?> menit
                                                        </span>
                                                    </div>
                                                    <div class="nos-exam-card-body">
                                                        <div class="mb-2">
                                                            <span class="badge <?= $badge_cls ?>"><?= $badge_txt ?></span>
                                                        </div>
                                                        <h5 class="nos-exam-card-title"><?= html_escape($jadwal->nama_mapel) ?></h5>
                                                        <div class="text-muted small"><?= html_escape($jadwal->nama_jenis) ?></div>
                                                    </div>
                                                    <div class="nos-exam-card-foot">
                                                        <?php if (!$lanjutkan && $reset == 0 && !$selesai) : ?>
                                                            <?php if ($today < $startDay) : ?>
                                                                <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-secondary btn-block btn-disabled status" data-tgl="<?= $jadwal->tgl_mulai ?>" data-jamke="<?= $jadwal->jam_ke ?>" disabled>Belum Dimulai</button>
                                                            <?php elseif ($today > $endDay) : ?>
                                                                <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-secondary btn-block btn-disabled status" data-tgl="<?= $jadwal->tgl_mulai ?>" data-jamke="<?= $jadwal->jam_ke ?>" disabled>Sudah Berakhir</button>
                                                            <?php else: ?>
                                                                <?php if ($now < strtotime($sesiMulai->format('H:i'))) : ?>
                                                                    <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-secondary btn-block btn-disabled status" data-tgl="<?= $jadwal->tgl_mulai ?>" data-jamke="<?= $jadwal->jam_ke ?>" disabled><?= strtoupper($cbt_info->nama_sesi ?? '') ?> Belum Dimulai</button>
                                                                <?php elseif ($now > strtotime($sesiSampai->format('H:i'))) : ?>
                                                                    <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-secondary btn-block btn-disabled status" data-tgl="<?= $jadwal->tgl_mulai ?>" data-jamke="<?= $jadwal->jam_ke ?>" disabled><?= strtoupper($cbt_info->nama_sesi ?? '') ?> Sudah Berakhir</button>
                                                                <?php else : ?>
                                                                    <?php if (isset($jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke - 1]) && $jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke - 1] == false) : ?>
                                                                        <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-secondary btn-block btn-disabled status" disabled>Menunggu Ujian Sebelumnya</button>
                                                                    <?php else : ?>
                                                                        <button id="<?= $jadwal->id_jadwal ?>"
                                                                                onclick="location.href='<?= base_url('siswa/konfirmasi/' . $jadwal->id_jadwal) ?>'"
                                                                                class="btn btn-primary btn-block status"
                                                                                data-tgl="<?= $jadwal->tgl_mulai ?>"
                                                                                data-jamke="<?= $jadwal->jam_ke ?>">
                                                                            Kerjakan Ujian <i class="fas fa-arrow-right ml-1"></i>
                                                                        </button>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        <?php elseif ($lanjutkan && !$selesai) : ?>
                                                            <button id="<?= $jadwal->id_jadwal ?>"
                                                                    class="btn btn-warning btn-block status"
                                                                    onclick="location.href='<?= base_url('siswa/konfirmasi/' . $jadwal->id_jadwal) ?>'"
                                                                    data-tgl="<?= $jadwal->tgl_mulai ?>"
                                                                    data-jamke="<?= $jadwal->jam_ke ?>">
                                                                Lanjutkan Ujian <i class="fas fa-arrow-right ml-1"></i>
                                                            </button>
                                                        <?php else : ?>
                                                            <button id="<?= $jadwal->id_jadwal ?>" class="btn btn-success btn-block status" data-tgl="<?= $jadwal->tgl_mulai ?>" data-jamke="<?= $jadwal->jam_ke ?>" disabled>
                                                                <i class="fas fa-check-circle mr-1"></i> Sudah Selesai
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach;
                                    else: ?>
                                        <div class="col-12">
                                            <div class="alert alert-default-info text-center mb-0">Tidak ada jadwal penilaian hari ini.</div>
                                        </div>
                                    <?php endif;
                                endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="card my-shadow">
                        <div class="card-header">
                            <h5 class="text-center">
                                JADWAL PENILAIAN SEBELUMNYA
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row table-responsive">
                                <table class="table">
                                    <?php
                                    foreach ($cbt_jadwal as $tgl => $jadwals)  :
                                        if ($tgl != date('Y-m-d')) :?>
                                            <tr>
                                                <td colspan="4" class="tgl-ujian text-center bg-secondary"
                                                    data-tgl="<?= $tgl ?>">
                                                    <?= buat_tanggal(date('D, d M Y', strtotime($tgl))) ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th class="text-center">Jam ke</th>
                                                <th class="text-center align-middle">Mapel</th>
                                                <th class="align-middle d-none d-md-block">Jenis Penilaian</th>
                                                <th class="align-middle">Status</th>
                                            </tr>
                                            <?php
                                            foreach ($jadwals as $key => $jadwal)  :
                                                $jam_ke = $jadwal->jam_ke == '0' ? '1' : $jadwal->jam_ke;
                                                $kk = unserialize($jadwal->bank_kelas ?? '');
                                                $arrKelasCbt = [];
                                                foreach ($kk as $k) {
                                                    array_push($arrKelasCbt, $k['kelas_id']);
                                                }

                                                $startDay = strtotime($jadwal->tgl_mulai);
                                                $endDay = strtotime($jadwal->tgl_selesai);
                                                $today = strtotime(date('Y-m-d'));

                                                $hariMulai = new DateTime($jadwal->tgl_mulai);
                                                $hariSampai = new DateTime($jadwal->tgl_selesai);

                                                $sesiMulai = new DateTime($sesi[$jamSesi]['mulai']);
                                                $sesiSampai = new DateTime($sesi[$jamSesi]['akhir']);
                                                $now = strtotime(date('H:i'));

                                                $durasi = $elapsed[$jadwal->id_jadwal];
                                                $jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke] = $durasi != null
                                                    ? $durasi->status == '2'
                                                    : false;

                                                if ($durasi != null) {
                                                    $selesai = $durasi->selesai != null;
                                                    $lanjutkan = $durasi->lama_ujian != null;
                                                    $reset = $durasi->reset;
                                                    if ($lanjutkan != null && !$selesai) $bg = 'btn-warning';
                                                    elseif ($selesai) $bg = 'btn-success';
                                                    else {
                                                        $bg = 'btn-danger';
                                                    }
                                                } else {
                                                    $selesai = false;
                                                    $lanjutkan = false;
                                                    $reset = 0;
                                                    $bg = 'btn-danger';
                                                }

                                                $status = '';
                                                if (!$lanjutkan && $reset == 0 && !$selesai) {
                                                    if ($today < $startDay) {
                                                        $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn btn-disabled ' . $bg . '"'
                                                            . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                            . ' <b>BELUM DIMULAI</b></button>';
                                                    } elseif ($today > $endDay) {
                                                        $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn btn-disabled ' . $bg . '"'
                                                            . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                            . ' <b>SUDAH BERAKHIR</b></button>';
                                                    } else {
                                                        if ($now < strtotime($sesiMulai->format('H:i'))) {
                                                            $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn btn-disabled ' . $bg . '"'
                                                                . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                                . ' <b>' . strtoupper($cbt_info->nama_sesi ?? '') . ' BELUM DIMULAI</b></button>';
                                                        } elseif ($now > strtotime($sesiSampai->format('H:i'))) {
                                                            $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn btn-disabled ' . $bg . '"'
                                                                . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                                . '<b>' . strtoupper($cbt_info->nama_sesi ?? '') . ' SUDAH BERAKHIR</b></button>';
                                                        } else {
                                                            if (isset($jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke - 1]) && $jadwal_selesai[$jadwal->tgl_mulai][$jadwal->jam_ke - 1] == false) {
                                                                $status = '<button id="' . $jadwal->id_jadwal . '"'
                                                                    . ' class="status-table btn btn-disabled ' . $bg . '" disabled>'
                                                                    . ' <b>MENUNGGU</b></button>';
                                                            } else {
                                                                $status = '<button id="' . $jadwal->id_jadwal . '"'
                                                                    . ' onclick="location.href=\'' . base_url() . 'siswa/konfirmasi/' . $jadwal->id_jadwal . '\'"'
                                                                    . ' class="status-table btn ' . $bg . '"'
                                                                    . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                                    . ' <b>KERJAKAN</b></button>';
                                                            }
                                                        }
                                                    }
                                                } elseif ($lanjutkan && !$selesai) {
                                                    $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn ' . $bg . '"'
                                                        . ' onclick="location.href=\'' . base_url() . 'siswa/konfirmasi/' . $jadwal->id_jadwal . '\'"'
                                                        . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                        . ' <b>LANJUTKAN</b></button>';
                                                } else {
                                                    $status = '<button id="' . $jadwal->id_jadwal . '" class="status-table btn btn-disabled ' . $bg . '"'
                                                        . ' data-tgl="' . $jadwal->tgl_mulai . '" data-jamke="' . $jadwal->jam_ke . '">'
                                                        . ' <b>SUDAH SELESAI</b></button>';
                                                } ?>
                                                <tr>
                                                    <td class="text-center"><?= $jam_ke ?>
                                                        <br><?= $jadwal->durasi_ujian ?> mnt
                                                    </td>
                                                    <td class="text-center"><?= $jadwal->nama_mapel ?><br>
                                                        <small class="d-block d-md-none"><?= $jadwal->nama_jenis ?></small>
                                                    </td>
                                                    <td class="d-none d-md-block"><?= $jadwal->nama_jenis ?></td>
                                                    <td><?= $status ?></td>
                                                </tr>
                                            <?php
                                            endforeach;
                                        endif;
                                    endforeach; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>