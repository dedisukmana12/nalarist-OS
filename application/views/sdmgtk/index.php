<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-user-tie text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <?php if (!empty($my_pegawai)): ?>
                        <button class="btn btn-success btn-sm shadow-sm mr-1" onclick="checkinMandiri('masuk', <?= (int)$my_pegawai->id ?>)">
                            <i class="fas fa-sign-in-alt mr-1"></i> Check-In Masuk
                        </button>
                        <button class="btn btn-outline-secondary btn-sm shadow-sm mr-1" onclick="checkinMandiri('pulang', <?= (int)$my_pegawai->id ?>)">
                            <i class="fas fa-sign-out-alt mr-1"></i> Check-Out Pulang
                        </button>
                    <?php endif; ?>
                    <?php if (!empty($can_manage)): ?>
                        <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalPegawai">
                            <i class="fas fa-user-plus mr-1"></i> Tambah Tendik/GTK
                        </button>
                        <button class="btn btn-outline-info btn-sm shadow-sm" onclick="syncGuru()">
                            <i class="fas fa-sync mr-1"></i> Sync Guru
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI -->
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-teal"><i class="fas fa-chalkboard-teacher"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Total Guru &amp; Tendik</span>
                            <span class="info-box-number text-lg">
                                <?= (int)($stats['total_guru'] ?? 0) ?> Guru / <?= (int)($stats['total_tendik'] ?? 0) ?> Tendik
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-user-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Hadir (<?= html_escape($tanggal_aktif) ?>)</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['hadir_hari_ini'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-calendar-times"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Izin/Cuti Menunggu</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['cuti_menunggu'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-exchange-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Piket Substitusi Hari Ini</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['sub_hari_ini'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'presensi' ? 'active' : '' ?>" href="<?= base_url('sdmgtk?tab=presensi&tanggal=' . urlencode($tanggal_aktif)) ?>">
                                <i class="fas fa-clock mr-1"></i> Presensi Harian GTK
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'direktori' ? 'active' : '' ?>" href="<?= base_url('sdmgtk?tab=direktori') ?>">
                                <i class="fas fa-id-badge mr-1"></i> Direktori Guru &amp; Tendik
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'cuti' ? 'active' : '' ?>" href="<?= base_url('sdmgtk?tab=cuti') ?>">
                                <i class="fas fa-calendar-minus mr-1"></i> Izin, Cuti &amp; Dinas Luar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'substitusi' ? 'active' : '' ?>" href="<?= base_url('sdmgtk?tab=substitusi') ?>">
                                <i class="fas fa-exchange-alt mr-1"></i> Piket Substitusi (Pengganti)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'pkg' ? 'active' : '' ?>" href="<?= base_url('sdmgtk?tab=pkg') ?>">
                                <i class="fas fa-award mr-1"></i> PKG / SKP &amp; Diklat PKB
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'presensi'): ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                            <form method="get" action="<?= base_url('sdmgtk') ?>" class="form-inline">
                                <input type="hidden" name="tab" value="presensi">
                                <label class="small font-weight-bold mr-2">Tanggal:</label>
                                <input type="date" name="tanggal" value="<?= html_escape($tanggal_aktif) ?>" class="form-control form-control-sm mr-2">
                                <button type="submit" class="btn btn-sm btn-primary">Tampilkan</button>
                            </form>
                            <div>
                                <a href="<?= base_url('sdmgtk/cetak_rekap?bulan=' . urlencode(substr($tanggal_aktif, 0, 7))) ?>" target="_blank" class="btn btn-sm btn-outline-teal">
                                    <i class="fas fa-print mr-1"></i> Cetak Rekap Bulanan (<?= html_escape(substr($tanggal_aktif, 0, 7)) ?>)
                                </a>
                            </div>
                        </div>

                        <form id="formPresensiHarian">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <input type="hidden" name="tanggal" value="<?= html_escape($tanggal_aktif) ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:40px;">No</th>
                                            <th>Nama GTK</th>
                                            <th>Jenis / Jabatan</th>
                                            <th style="width:140px;">Status</th>
                                            <th style="width:110px;">Jam Masuk</th>
                                            <th style="width:110px;">Jam Pulang</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($pegawai_list)): ?>
                                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data GTK. Klik <strong>Sync Guru</strong> atau <strong>Tambah Tendik/GTK</strong>.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($pegawai_list as $idx => $p):
                                                $pid = (int)$p->id;
                                                $pr = $presensi_map[$pid] ?? null;
                                                $curSt = $pr ? (string)$pr->status : 'hadir';
                                            ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <td class="font-weight-bold">
                                                        <input type="hidden" name="pegawai_ids[]" value="<?= $pid ?>">
                                                        <?= html_escape($p->nama_lengkap) ?>
                                                    </td>
                                                    <td class="small">
                                                        <span class="badge badge-<?= $p->jenis_ptk === 'guru' ? 'teal' : 'secondary' ?>"><?= strtoupper($p->jenis_ptk) ?></span>
                                                        <?= html_escape($p->jabatan) ?>
                                                    </td>
                                                    <td>
                                                        <select name="status[<?= $pid ?>]" class="form-control form-control-sm" <?= empty($can_manage) ? 'disabled' : '' ?>>
                                                            <?php foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'cuti' => 'Cuti', 'dinas_luar' => 'Dinas Luar', 'alpha' => 'Alpha'] as $k => $v): ?>
                                                                <option value="<?= $k ?>" <?= $curSt === $k ? 'selected' : '' ?>><?= $v ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="time" name="jam_masuk[<?= $pid ?>]" value="<?= $pr && $pr->jam_masuk ? substr((string)$pr->jam_masuk, 0, 5) : '07:00' ?>" class="form-control form-control-sm" <?= empty($can_manage) ? 'disabled' : '' ?>>
                                                    </td>
                                                    <td>
                                                        <input type="time" name="jam_pulang[<?= $pid ?>]" value="<?= $pr && $pr->jam_pulang ? substr((string)$pr->jam_pulang, 0, 5) : '14:30' ?>" class="form-control form-control-sm" <?= empty($can_manage) ? 'disabled' : '' ?>>
                                                    </td>
                                                    <td>
                                                        <input type="text" name="keterangan[<?= $pid ?>]" value="<?= html_escape($pr->keterangan ?? '') ?>" class="form-control form-control-sm" placeholder="Catatan..." <?= empty($can_manage) ? 'disabled' : '' ?>>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (!empty($can_manage) && !empty($pegawai_list)): ?>
                                <div class="text-right mt-2">
                                    <button type="submit" class="btn btn-teal btn-sm shadow-sm">
                                        <i class="fas fa-save mr-1"></i> Simpan Presensi Harian GTK
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>

                    <?php elseif ($tab_aktif === 'direktori'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Lengkap</th>
                                        <th>Kategori</th>
                                        <th>NIP / NUPTK</th>
                                        <th>Jabatan &amp; Unit</th>
                                        <th>Status &amp; Golongan</th>
                                        <th>Sertifikasi</th>
                                        <?php if (!empty($can_manage)): ?><th class="text-center">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pegawai_list as $idx => $p): ?>
                                        <tr>
                                            <td><?= $idx + 1 ?></td>
                                            <td class="font-weight-bold"><?= html_escape($p->nama_lengkap) ?></td>
                                            <td><span class="badge badge-<?= $p->jenis_ptk === 'guru' ? 'teal' : 'secondary' ?>"><?= strtoupper($p->jenis_ptk) ?></span></td>
                                            <td class="small"><?= html_escape(($p->nip ?: '-') . ' / ' . ($p->nuptk_pegid ?: '-')) ?></td>
                                            <td class="small"><?= html_escape($p->jabatan . ' (' . $p->unit_kerja . ')') ?></td>
                                            <td class="small"><?= html_escape($p->status_kepegawaian . ($p->pangkat_golongan ? ' — ' . $p->pangkat_golongan : '')) ?></td>
                                            <td><span class="badge badge-<?= $p->sertifikasi === 'sudah' ? 'success' : 'light' ?>"><?= ucfirst($p->sertifikasi) ?></span></td>
                                            <?php if (!empty($can_manage)): ?>
                                                <td class="text-center">
                                                    <button class="btn btn-xs btn-outline-danger" onclick="hapusPegawai(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'cuti'): ?>
                        <div class="text-right mb-2">
                            <button class="btn btn-teal btn-sm" data-toggle="modal" data-target="#modalCuti">
                                <i class="fas fa-plus mr-1"></i> Ajukan Izin / Cuti / Dinas Luar
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama GTK</th>
                                        <th>Jenis</th>
                                        <th>Periode Tanggal</th>
                                        <th>Alasan</th>
                                        <th>Status</th>
                                        <?php if (!empty($can_manage)): ?><th class="text-right">Approval</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($cuti_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan izin/cuti.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($cuti_list as $idx => $c): ?>
                                            <tr>
                                                <td><?= $idx + 1 ?></td>
                                                <td class="font-weight-bold"><?= html_escape($c->nama_lengkap) ?></td>
                                                <td><span class="badge badge-info"><?= html_escape(strtoupper(str_replace('_', ' ', $c->jenis))) ?></span></td>
                                                <td class="small"><?= html_escape($c->tanggal_mulai . ' s.d. ' . $c->tanggal_selesai) ?></td>
                                                <td class="small"><?= html_escape($c->alasan) ?></td>
                                                <td>
                                                    <?php $cls = $c->status === 'disetujui' ? 'success' : ($c->status === 'ditolak' ? 'danger' : 'warning'); ?>
                                                    <span class="badge badge-<?= $cls ?>"><?= ucfirst($c->status) ?></span>
                                                </td>
                                                <?php if (!empty($can_manage)): ?>
                                                    <td class="text-right">
                                                        <?php if ($c->status === 'menunggu'): ?>
                                                            <button class="btn btn-xs btn-success" onclick="prosesCuti(<?= (int)$c->id ?>, 'disetujui')">Setujui</button>
                                                            <button class="btn btn-xs btn-outline-danger" onclick="prosesCuti(<?= (int)$c->id ?>, 'ditolak')">Tolak</button>
                                                        <?php else: ?>
                                                            <span class="small text-muted"><?= html_escape($c->catatan_approval ?: '-') ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'substitusi'): ?>
                        <?php if (!empty($can_manage)): ?>
                            <div class="text-right mb-2">
                                <button class="btn btn-teal btn-sm" data-toggle="modal" data-target="#modalSubstitusi">
                                    <i class="fas fa-plus mr-1"></i> Tugaskan Guru Pengganti
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tanggal &amp; Jam</th>
                                        <th>Kelas &amp; Mapel</th>
                                        <th>Guru Berhalangan</th>
                                        <th>Guru Pengganti (Piket)</th>
                                        <th>Materi / Tugas</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($substitusi_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penugasan guru pengganti.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($substitusi_list as $sb): ?>
                                            <tr>
                                                <td class="small"><strong><?= html_escape($sb->tanggal) ?></strong><br>Jam ke-<?= html_escape($sb->jam_ke) ?></td>
                                                <td class="small"><strong><?= html_escape($sb->nama_kelas ?? '-') ?></strong><br><?= html_escape($sb->nama_mapel ?? '-') ?></td>
                                                <td class="small text-danger"><?= html_escape($sb->guru_berhalangan ?? '-') ?><div class="text-muted"><?= html_escape($sb->alasan) ?></div></td>
                                                <td class="font-weight-bold text-teal"><?= html_escape($sb->guru_pengganti ?? '-') ?></td>
                                                <td class="small"><?= html_escape($sb->materi_penugasan ?: '-') ?></td>
                                                <td><span class="badge badge-<?= $sb->status === 'terlaksana' ? 'success' : 'warning' ?>"><?= ucfirst($sb->status) ?></span></td>
                                                <td class="text-right">
                                                    <?php if ($sb->status === 'terjadwal'): ?>
                                                        <button class="btn btn-xs btn-success" onclick="selesaiSub(<?= (int)$sb->id ?>)">Terlaksana</button>
                                                    <?php endif; ?>
                                                    <?php if (!empty($can_manage)): ?>
                                                        <button class="btn btn-xs btn-outline-danger" onclick="hapusSub(<?= (int)$sb->id ?>)"><i class="fas fa-trash"></i></button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'pkg'): ?>
                        <?php if (!empty($can_manage)): ?>
                            <div class="text-right mb-2">
                                <button class="btn btn-teal btn-sm" data-toggle="modal" data-target="#modalPkg">
                                    <i class="fas fa-plus mr-1"></i> Catat PKG / SKP / Diklat PKB
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tahun</th>
                                        <th>Nama GTK</th>
                                        <th>Kategori</th>
                                        <th>Judul PKG / Diklat</th>
                                        <th>JP / Skor</th>
                                        <th>Predikat</th>
                                        <?php if (!empty($can_manage)): ?><th class="text-center">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pkg_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan PKG/SKP atau Diklat PKB.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($pkg_list as $pk): ?>
                                            <tr>
                                                <td><?= (int)$pk->tahun ?></td>
                                                <td class="font-weight-bold"><?= html_escape($pk->nama_lengkap) ?></td>
                                                <td><span class="badge badge-<?= $pk->kategori === 'pkg_skp' ? 'primary' : 'info' ?>"><?= $pk->kategori === 'pkg_skp' ? 'PKG / SKP' : 'Diklat PKB' ?></span></td>
                                                <td>
                                                    <div><?= html_escape($pk->judul) ?></div>
                                                    <?php if (!empty($pk->penyelenggara)): ?><div class="small text-muted"><?= html_escape($pk->penyelenggara) ?></div><?php endif; ?>
                                                </td>
                                                <td class="small">
                                                    <?= $pk->kategori === 'pkg_skp' ? ('Skor: ' . ($pk->skor_pkg !== null ? number_format((float)$pk->skor_pkg, 1) : '-')) : ((int)$pk->jp_diklat . ' JP') ?>
                                                </td>
                                                <td><span class="badge badge-success"><?= html_escape($pk->predikat ?: '-') ?></span></td>
                                                <?php if (!empty($can_manage)): ?>
                                                    <td class="text-center">
                                                        <button class="btn btn-xs btn-outline-danger" onclick="hapusPkg(<?= (int)$pk->id ?>)"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Tambah Pegawai/Tendik -->
<div class="modal fade" id="modalPegawai" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formPegawai" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Tambah Profil Guru / Tendik</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Kategori PTK</label>
                        <select name="jenis_ptk" class="form-control form-control-sm">
                            <option value="tendik">Tendik (Staf TU / Pustakawan / Laboran / Satpam)</option>
                            <option value="guru">Guru / Pendidik</option>
                        </select>
                    </div>
                    <div class="form-group col-md-8">
                        <label class="small font-weight-bold">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">NIP</label><input type="text" name="nip" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">NUPTK / PegID</label><input type="text" name="nuptk_pegid" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Status Kepegawaian</label>
                        <select name="status_kepegawaian" class="form-control form-control-sm">
                            <?php foreach (['PNS', 'PPPK', 'GTY', 'GTT', 'PTY', 'PTT'] as $st): ?><option value="<?= $st ?>"><?= $st ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Jabatan</label><input type="text" name="jabatan" class="form-control form-control-sm" placeholder="Staf TU / Pustakawan"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Unit Kerja</label><input type="text" name="unit_kerja" class="form-control form-control-sm" value="Tata Usaha"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Pangkat / Golongan</label><input type="text" name="pangkat_golongan" class="form-control form-control-sm" placeholder="III/a"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cuti / Izin -->
<div class="modal fade" id="modalCuti" tabindex="-1">
    <div class="modal-dialog">
        <form id="formCuti" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Ajukan Izin / Cuti / Dinas Luar</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Pegawai / GTK</label>
                    <select name="id_pegawai" class="form-control form-control-sm" required>
                        <?php foreach ($pegawai_list as $p): ?>
                            <option value="<?= (int)$p->id ?>" <?= ($my_pegawai && (int)$my_pegawai->id === (int)$p->id) ? 'selected' : '' ?>><?= html_escape($p->nama_lengkap) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Jenis Pengajuan</label>
                    <select name="jenis" class="form-control form-control-sm">
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="cuti_tahunan">Cuti Tahunan</option>
                        <option value="cuti_melahirkan">Cuti Melahirkan</option>
                        <option value="dinas_luar">Dinas Luar / Diklat</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label class="small font-weight-bold">Mulai</label><input type="date" name="tanggal_mulai" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="form-group col-md-6"><label class="small font-weight-bold">Selesai</label><input type="date" name="tanggal_selesai" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Alasan / Keterangan</label>
                    <textarea name="alasan" rows="3" class="form-control form-control-sm" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Substitusi -->
<div class="modal fade" id="modalSubstitusi" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formSubstitusi" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Tugaskan Guru Pengganti (Piket Substitusi)</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Kelas</label>
                        <select name="id_kelas" class="form-control form-control-sm" required>
                            <?php foreach ($kelas_list as $k): ?><option value="<?= (int)$k->id_kelas ?>"><?= html_escape($k->nama_kelas) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Jam Ke-</label><input type="text" name="jam_ke" value="1-2" class="form-control form-control-sm"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Mata Pelajaran</label>
                        <select name="id_mapel" class="form-control form-control-sm" required>
                            <?php foreach ($mapel_list as $m): ?><option value="<?= (int)$m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Guru Berhalangan</label>
                        <select name="id_guru_berhalangan" class="form-control form-control-sm" required>
                            <?php foreach ($guru_list as $g): ?><option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Guru Pengganti</label>
                        <select name="id_guru_pengganti" class="form-control form-control-sm" required>
                            <?php foreach ($guru_list as $g): ?><option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Alasan Berhalangan</label><input type="text" name="alasan" class="form-control form-control-sm" placeholder="Sakit / Dinas Luar / Cuti"></div>
                <div class="form-group"><label class="small font-weight-bold">Materi / Penugasan untuk Kelas</label><textarea name="materi_penugasan" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan Jadwal Pengganti</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal PKG / Diklat -->
<div class="modal fade" id="modalPkg" tabindex="-1">
    <div class="modal-dialog">
        <form id="formPkg" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold">Catat PKG / SKP / Diklat PKB</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Pegawai / GTK</label>
                    <select name="id_pegawai" class="form-control form-control-sm" required>
                        <?php foreach ($pegawai_list as $p): ?><option value="<?= (int)$p->id ?>"><?= html_escape($p->nama_lengkap) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label class="small font-weight-bold">Kategori</label>
                        <select name="kategori" class="form-control form-control-sm">
                            <option value="pkg_skp">PKG / SKP Tahunan</option>
                            <option value="diklat_pkb">Diklat / Workshop / PKB</option>
                        </select>
                    </div>
                    <div class="form-group col-md-5"><label class="small font-weight-bold">Tahun</label><input type="number" name="tahun" value="<?= date('Y') ?>" class="form-control form-control-sm"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Judul PKG / Nama Diklat</label><input type="text" name="judul" class="form-control form-control-sm" required></div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label class="small font-weight-bold">Skor PKG (0-100)</label><input type="number" step="0.1" name="skor_pkg" class="form-control form-control-sm" placeholder="Opsional"></div>
                    <div class="form-group col-md-6"><label class="small font-weight-bold">Jumlah JP Diklat</label><input type="number" name="jp_diklat" value="0" class="form-control form-control-sm"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Penyelenggara</label><input type="text" name="penyelenggara" class="form-control form-control-sm" placeholder="Kemendikdasmen / Kemenag / Internal Sekolah"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';

    function postForm(url, formEl) {
        const fd = new FormData(formEl);
        fd.set(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                alert(res.message || 'Selesai.');
                if (res.status) window.location.reload();
            })
            .catch(() => alert('Gagal terhubung ke server.'));
    }

    function postData(url, obj) {
        const fd = new FormData();
        Object.keys(obj).forEach(k => fd.append(k, obj[k]));
        fd.append(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                alert(res.message || 'Selesai.');
                if (res.status) window.location.reload();
            })
            .catch(() => alert('Gagal terhubung ke server.'));
    }

    const bind = (id, url) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('submit', e => { e.preventDefault(); postForm(url, el); });
    };
    bind('formPresensiHarian', '<?= base_url("sdmgtk/save_presensi_harian") ?>');
    bind('formPegawai', '<?= base_url("sdmgtk/save_pegawai") ?>');
    bind('formCuti', '<?= base_url("sdmgtk/save_izin_cuti") ?>');
    bind('formSubstitusi', '<?= base_url("sdmgtk/save_substitusi") ?>');
    bind('formPkg', '<?= base_url("sdmgtk/save_pkg_diklat") ?>');

    window.syncGuru = () => postData('<?= base_url("sdmgtk/sync_guru") ?>', {});
    window.checkinMandiri = (mode, idPeg) => postData('<?= base_url("sdmgtk/checkin_mandiri") ?>', { mode: mode, id_pegawai: idPeg });
    window.hapusPegawai = (id) => { if (confirm('Hapus profil pegawai ini?')) postData('<?= base_url("sdmgtk/delete_pegawai") ?>', { id: id }); };
    window.prosesCuti = (id, status) => {
        const cat = prompt('Catatan persetujuan (opsional):', status === 'disetujui' ? 'Disetujui pimpinan' : 'Ditolak');
        if (cat === null) return;
        postData('<?= base_url("sdmgtk/proses_izin_cuti") ?>', { id: id, status: status, catatan_approval: cat });
    };
    window.selesaiSub = (id) => postData('<?= base_url("sdmgtk/update_substitusi") ?>', { id: id, status: 'terlaksana' });
    window.hapusSub = (id) => { if (confirm('Hapus jadwal pengganti ini?')) postData('<?= base_url("sdmgtk/delete_substitusi") ?>', { id: id }); };
    window.hapusPkg = (id) => { if (confirm('Hapus catatan PKG/Diklat ini?')) postData('<?= base_url("sdmgtk/delete_pkg_diklat") ?>', { id: id }); };
})();
</script>
