<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-file-alt text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('aichat') ?>" class="btn btn-sm btn-outline-info">
                        <i class="fas fa-sparkles mr-1"></i> Susun Modul Ajar via NOS AI
                    </a>
                    <?php if ($can_verify): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openCpModal()">
                            <i class="fas fa-plus mr-1"></i> Tambah Bank CP
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-primary" onclick="openPerangkatModal()">
                        <i class="fas fa-upload mr-1"></i> Unggah Perangkat Ajar
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 4 KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-folder-open"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Perangkat Ajar</span>
                            <span class="info-box-number"><?= (int)$perangkat_stats['total'] ?> Dokumen</span>
                            <small class="text-muted">DL: <?= (int)$perangkat_stats['dl_count'] ?> &bull; KBC: <?= (int)$perangkat_stats['kbc_count'] ?></small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-double"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Disahkan Wakil Kepala</span>
                            <span class="info-box-number"><?= (int)$perangkat_stats['disahkan'] ?> Dokumen</span>
                            <small class="text-success">Terverifikasi siap KBM</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-hourglass-half"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Menunggu / Revisi</span>
                            <span class="info-box-number"><?= (int)$perangkat_stats['diajukan'] ?> <small class="text-muted">/ <?= (int)$perangkat_stats['revisi'] ?> Revisi</small></span>
                            <small class="text-muted">Perlu telaah / perbaikan</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-book-reader"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Bank CP Resmi</span>
                            <span class="info-box-number"><?= (int)$perangkat_stats['total_cp_bskap'] + (int)$perangkat_stats['total_cp_pendis'] ?> CP</span>
                            <small class="text-muted">BSKAP 046: <?= (int)$perangkat_stats['total_cp_bskap'] ?> &bull; Pendis 9941: <?= (int)$perangkat_stats['total_cp_pendis'] ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Card with 3 Tabs -->
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item">
                            <a class="nav-link <?= $tab_aktif === 'perangkat' ? 'active' : '' ?>" href="<?= base_url('kurikulum/perangkat?tab=perangkat') ?>">
                                <i class="fas fa-file-signature mr-1"></i> Repositori &amp; Verifikasi Perangkat Ajar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab_aktif === 'cp' ? 'active' : '' ?>" href="<?= base_url('kurikulum/perangkat?tab=cp') ?>">
                                <i class="fas fa-landmark mr-1"></i> Bank CP Resmi (BSKAP 046 &amp; Pendis 9941)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab_aktif === 'kepatuhan' ? 'active' : '' ?>" href="<?= base_url('kurikulum/perangkat?tab=kepatuhan') ?>">
                                <i class="fas fa-user-check mr-1"></i> Matriks Kepatuhan Guru
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'perangkat'): ?>
                        <!-- Filter Bar -->
                        <form method="get" action="<?= base_url('kurikulum/perangkat') ?>" class="form-inline mb-3" style="gap:0.5rem;">
                            <input type="hidden" name="tab" value="perangkat">
                            <select name="jenis" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">Semua Jenis Perangkat</option>
                                <?php foreach (['atp' => 'ATP', 'prota' => 'Prota', 'promes' => 'Promes', 'modul_ajar' => 'Modul Ajar / RPP', 'kktp' => 'KKTP'] as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= $jenis_aktif === $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">Semua Status Verifikasi</option>
                                <?php foreach (['diajukan' => 'Diajukan', 'disahkan' => 'Disahkan', 'revisi' => 'Perlu Revisi', 'draft' => 'Draft'] as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= $status_aktif === $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($jenis_aktif || $status_aktif): ?>
                                <a href="<?= base_url('kurikulum/perangkat?tab=perangkat') ?>" class="btn btn-xs btn-outline-secondary">Reset</a>
                            <?php endif; ?>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Jenis &amp; Fase</th>
                                        <th>Judul Perangkat Ajar &amp; Guru</th>
                                        <th style="width:150px;">Kesesuaian 2025</th>
                                        <th style="width:140px;">Status Verifikasi</th>
                                        <th class="text-center" style="width:130px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($perangkat_list)): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada perangkat ajar yang sesuai filter.</td></tr>
                                    <?php else:
                                        $jenisLabel = ['atp' => 'ATP', 'prota' => 'Prota', 'promes' => 'Promes', 'modul_ajar' => 'Modul Ajar', 'kktp' => 'KKTP'];
                                        $stBadge = [
                                            'disahkan' => ['badge-success', 'Disahkan'],
                                            'diajukan' => ['badge-primary', 'Diajukan'],
                                            'revisi'   => ['badge-danger', 'Perlu Revisi'],
                                            'draft'    => ['badge-secondary', 'Draft'],
                                        ];
                                        foreach ($perangkat_list as $pa):
                                            $sb = $stBadge[$pa->status_verifikasi] ?? ['badge-secondary', $pa->status_verifikasi];
                                            $jsonPa = htmlspecialchars(json_encode($pa, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="badge badge-info"><?= $jenisLabel[$pa->jenis] ?? strtoupper($pa->jenis) ?></span>
                                                <div class="small text-muted mt-1">Fase <?= html_escape($pa->fase) ?> (Kls <?= html_escape($pa->tingkat) ?>)</div>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($pa->judul) ?></div>
                                                <div class="small text-muted">
                                                    <i class="far fa-user mr-1"></i><?= html_escape($pa->nama_guru) ?> &bull;
                                                    <i class="fas fa-book mr-1"></i><?= html_escape($pa->nama_mapel) ?>
                                                    <?php if (!empty($pa->file_path)): ?>
                                                        &bull; <a href="<?= base_url($pa->file_path) ?>" target="_blank" class="text-primary font-weight-bold"><i class="fas fa-paperclip"></i> Unduh Berkas</a>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($pa->ringkasan)): ?>
                                                    <div class="small text-muted mt-1"><?= html_escape($pa->ringkasan) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($pa->catatan_wakamad)): ?>
                                                    <div class="small text-info mt-1"><i class="fas fa-comment-dots mr-1"></i><strong>Catatan Wakil Kepala:</strong> <?= html_escape($pa->catatan_wakamad) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int)$pa->pendekatan_dl === 1): ?>
                                                    <span class="badge badge-success d-inline-block mb-1"><i class="fas fa-brain mr-1"></i>Deep Learning</span><br>
                                                <?php endif; ?>
                                                <?php if ((int)$pa->insersi_kbc === 1): ?>
                                                    <span class="badge badge-teal d-inline-block" style="background:#0d9488;color:#fff;"><i class="fas fa-heart mr-1"></i>Insersi KBC</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $sb[0] ?>"><?= $sb[1] ?></span>
                                                <?php if (!empty($pa->verified_at)): ?>
                                                    <div class="small text-muted mt-1"><?= date('d/m/Y', strtotime($pa->verified_at)) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($can_verify): ?>
                                                    <button type="button" class="btn btn-xs btn-success mr-1" title="Verifikasi / Sahkan" onclick='openVerifyModal(<?= $jsonPa ?>)'>
                                                        <i class="fas fa-check-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-xs btn-warning mr-1" title="Edit" onclick='openPerangkatModal(<?= $jsonPa ?>)'>
                                                    <i class="fas fa-pencil-alt"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-danger" title="Hapus" onclick="deletePerangkat(<?= (int)$pa->id ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'cp'): ?>
                        <!-- Filter Sumber Regulasi CP -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:0.5rem;">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= base_url('kurikulum/perangkat?tab=cp') ?>" class="btn <?= $sumber_aktif === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua Regulasi</a>
                                <a href="<?= base_url('kurikulum/perangkat?tab=cp&sumber=PENDIS_9941_2025') ?>" class="btn <?= $sumber_aktif === 'PENDIS_9941_2025' ? 'btn-success' : 'btn-outline-secondary' ?>">Kepdirjen Pendis 9941/2025 (PAI &amp; B.Arab)</a>
                                <a href="<?= base_url('kurikulum/perangkat?tab=cp&sumber=BSKAP_046_2025') ?>" class="btn <?= $sumber_aktif === 'BSKAP_046_2025' ? 'btn-info' : 'btn-outline-secondary' ?>">Kepka BSKAP 046/H/KR/2025 (Mapel Umum)</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:155px;">Sumber &amp; Kode</th>
                                        <th style="width:170px;">Mapel &amp; Fase</th>
                                        <th>Elemen &amp; Narasi Capaian Pembelajaran (CP)</th>
                                        <th style="width:170px;">Insersi KBC / 8 DPL</th>
                                        <?php if ($can_verify): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($cp_list)): ?>
                                        <tr><td colspan="<?= $can_verify ? 5 : 4 ?>" class="text-center py-4 text-muted">Belum ada data CP.</td></tr>
                                    <?php else: foreach ($cp_list as $cp):
                                        $isPendis = ($cp->sumber_regulasi === 'PENDIS_9941_2025');
                                        $jsonCp = htmlspecialchars(json_encode($cp, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?= $isPendis ? 'badge-success' : 'badge-info' ?>">
                                                    <?= $isPendis ? 'Pendis 9941/2025' : 'BSKAP 046/2025' ?>
                                                </span>
                                                <div class="small font-weight-bold mt-1"><?= html_escape($cp->kode_cp ?: '-') ?></div>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($cp->nama_mapel) ?></div>
                                                <span class="badge badge-secondary">Fase <?= html_escape($cp->fase) ?></span>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold small text-primary"><?= html_escape($cp->elemen) ?></div>
                                                <div class="small mt-1"><?= html_escape($cp->narasi_cp) ?></div>
                                            </td>
                                            <td class="small text-muted"><?= html_escape($cp->insersi_kbc ?: '-') ?></td>
                                            <?php if ($can_verify): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openCpModal(<?= $jsonCp ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteCp(<?= (int)$cp->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <!-- TAB 3: MATRIKS KEPATUHAN GURU -->
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:45px;" class="text-center">No</th>
                                        <th>Nama Guru &amp; NIP</th>
                                        <th class="text-center">Total Unggah</th>
                                        <th class="text-center">Disahkan</th>
                                        <th class="text-center">Diajukan / Revisi</th>
                                        <th>Kelengkapan Jenis Perangkat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($kepatuhan_guru as $kg): ?>
                                        <tr>
                                            <td class="text-center"><?= $no++ ?></td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($kg->nama_guru) ?></div>
                                                <small class="text-muted">NIP: <?= html_escape($kg->nip) ?></small>
                                            </td>
                                            <td class="text-center font-weight-bold"><?= (int)$kg->total ?></td>
                                            <td class="text-center">
                                                <span class="badge <?= $kg->disahkan > 0 ? 'badge-success' : 'badge-secondary' ?>"><?= (int)$kg->disahkan ?> Disahkan</span>
                                            </td>
                                            <td class="text-center small">
                                                <?= (int)$kg->diajukan ?> diajukan / <?= (int)$kg->revisi ?> revisi
                                            </td>
                                            <td>
                                                <?php if (empty($kg->jenis)): ?>
                                                    <span class="badge badge-warning">Belum Mengunggah</span>
                                                <?php else: foreach ($kg->jenis as $jn): ?>
                                                    <span class="badge badge-info text-uppercase mr-1"><?= html_escape($jn) ?></span>
                                                <?php endforeach; endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Unggah / Edit Perangkat Ajar -->
<div class="modal fade" id="modalPerangkat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPerangkat" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalPerangkatTitle">Unggah Perangkat Ajar Guru</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pa_id" value="0">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Guru Pengampu *</label>
                        <?php if ($can_verify): ?>
                            <select name="id_guru" id="pa_guru" class="form-control form-control-sm" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($guru_list as $g): ?>
                                    <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="hidden" name="id_guru" value="<?= (int)($my_guru->id_guru ?? 0) ?>">
                            <input type="text" class="form-control form-control-sm" value="<?= html_escape($my_guru->nama_guru ?? '-') ?>" readonly>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Mata Pelajaran *</label>
                        <select name="id_mapel" id="pa_mapel" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Mapel --</option>
                            <?php foreach ($mapel_list as $m): ?>
                                <option value="<?= (int)$m->id_mapel ?>">[<?= html_escape($m->kode) ?>] <?= html_escape($m->nama_mapel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Jenis Perangkat *</label>
                        <select name="jenis" id="pa_jenis" class="form-control form-control-sm" required>
                            <option value="modul_ajar">Modul Ajar / RPP</option>
                            <option value="atp">Alur Tujuan Pembelajaran (ATP)</option>
                            <option value="prota">Program Tahunan (Prota)</option>
                            <option value="promes">Program Semester (Promes)</option>
                            <option value="kktp">KKTP / Rubrik Asesmen</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Fase</label>
                        <select name="fase" id="pa_fase" class="form-control form-control-sm">
                            <option value="E">Fase E (Kelas X)</option>
                            <option value="F">Fase F (Kelas XI–XII)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tingkat Kelas</label>
                        <select name="tingkat" id="pa_tingkat" class="form-control form-control-sm">
                            <option value="X">Kelas X</option>
                            <option value="XI">Kelas XI</option>
                            <option value="XII">Kelas XII</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Perangkat Ajar *</label>
                    <input type="text" name="judul" id="pa_judul" class="form-control form-control-sm" required placeholder="mis. Modul Ajar Fikih: Maqashid Syariah dalam Muamalah">
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Ringkasan / Fokus Pembelajaran</label>
                    <textarea name="ringkasan" id="pa_ringkasan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Lampiran Berkas (PDF/DOCX/XLSX, maks 10MB)</label>
                        <input type="file" name="berkas" class="form-control-file small" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                    </div>
                    <div class="col-md-6 form-group pt-3">
                        <div class="custom-control custom-checkbox custom-control-inline">
                            <input type="checkbox" class="custom-control-input" id="pa_dl" name="pendekatan_dl" value="1" checked>
                            <label class="custom-control-label small" for="pa_dl">Memuat Deep Learning</label>
                        </div>
                        <div class="custom-control custom-checkbox custom-control-inline">
                            <input type="checkbox" class="custom-control-input" id="pa_kbc" name="insersi_kbc" value="1" checked>
                            <label class="custom-control-label small" for="pa_kbc">Memuat Insersi KBC</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="btnSavePa"><i class="fas fa-save mr-1"></i> Simpan &amp; Ajukan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($can_verify): ?>
<!-- Modal Verifikasi Wakil Kepala -->
<div class="modal fade" id="modalVerify" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="formVerify" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Verifikasi &amp; Pengesahan Perangkat Ajar</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="vf_id">
                <div class="mb-2 font-weight-bold" id="vf_judul"></div>
                <div class="form-group">
                    <label class="small font-weight-bold">Keputusan Verifikasi *</label>
                    <select name="status_verifikasi" id="vf_status" class="form-control form-control-sm" required>
                        <option value="disahkan">Disahkan (Siap KBM)</option>
                        <option value="revisi">Perlu Revisi</option>
                        <option value="diajukan">Kembalikan ke Diajukan</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan Wakil Kepala Kurikulum</label>
                    <textarea name="catatan_wakamad" id="vf_catatan" rows="3" class="form-control form-control-sm" placeholder="Berikan apresiasi atau poin revisi spesifik (CP/DL/KBC/KKTP)..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check mr-1"></i> Simpan Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah / Edit Bank CP -->
<div class="modal fade" id="modalCp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formCp" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalCpTitle">Tambah Capaian Pembelajaran (CP) Resmi</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="cp_id" value="0">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Sumber Regulasi *</label>
                        <select name="sumber_regulasi" id="cp_sumber" class="form-control form-control-sm" required>
                            <option value="PENDIS_9941_2025">Kepdirjen Pendis 9941/2025 (PAI &amp; B.Arab)</option>
                            <option value="BSKAP_046_2025">Kepka BSKAP 046/H/KR/2025 (Mapel Umum)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Mata Pelajaran *</label>
                        <select name="id_mapel" id="cp_mapel" class="form-control form-control-sm" required>
                            <?php foreach ($mapel_list as $m): ?>
                                <option value="<?= (int)$m->id_mapel ?>">[<?= html_escape($m->kode) ?>] <?= html_escape($m->nama_mapel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Fase *</label>
                        <select name="fase" id="cp_fase" class="form-control form-control-sm" required>
                            <option value="E">Fase E (X)</option>
                            <option value="F">Fase F (XI–XII)</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kode CP</label>
                        <input type="text" name="kode_cp" id="cp_kode" class="form-control form-control-sm" placeholder="mis. MTK-E-02">
                    </div>
                    <div class="col-md-8 form-group">
                        <label class="small font-weight-bold">Elemen *</label>
                        <input type="text" name="elemen" id="cp_elemen" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Narasi Capaian Pembelajaran *</label>
                    <textarea name="narasi_cp" id="cp_narasi" rows="3" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Rekomendasi Insersi KBC / 8 Dimensi Profil Lulusan</label>
                    <input type="text" name="insersi_kbc" id="cp_kbc" class="form-control form-control-sm" placeholder="mis. Cinta Ilmu; Penalaran Kritis">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan CP</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openPerangkatModal(row) {
    $('#formPerangkat')[0].reset();
    if (row && row.id) {
        $('#modalPerangkatTitle').text('Edit Perangkat Ajar Guru');
        $('#pa_id').val(row.id);
        $('#pa_guru').val(row.id_guru);
        $('#pa_mapel').val(row.id_mapel);
        $('#pa_jenis').val(row.jenis);
        $('#pa_fase').val(row.fase);
        $('#pa_tingkat').val(row.tingkat);
        $('#pa_judul').val(row.judul);
        $('#pa_ringkasan').val(row.ringkasan || '');
        $('#pa_dl').prop('checked', parseInt(row.pendekatan_dl, 10) === 1);
        $('#pa_kbc').prop('checked', parseInt(row.insersi_kbc, 10) === 1);
    } else {
        $('#modalPerangkatTitle').text('Unggah Perangkat Ajar Guru');
        $('#pa_id').val(0);
    }
    $('#modalPerangkat').modal('show');
}

$('#formPerangkat').on('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    $('#btnSavePa').prop('disabled', true);
    $.ajax({
        url: base_url + 'kurikulum/save_perangkat',
        type: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(res) {
            if (res.status) { $('#modalPerangkat').modal('hide'); location.reload(); }
            else { alert(res.message || 'Gagal menyimpan.'); $('#btnSavePa').prop('disabled', false); }
        },
        error: function() { alert('Gagal terhubung ke server.'); $('#btnSavePa').prop('disabled', false); }
    });
});

function deletePerangkat(id) {
    if (!confirm('Hapus perangkat ajar ini?')) return;
    $.post(base_url + 'kurikulum/delete_perangkat', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}

function openVerifyModal(row) {
    $('#vf_id').val(row.id);
    $('#vf_judul').text(row.judul + ' (' + row.nama_guru + ')');
    $('#vf_status').val(row.status_verifikasi === 'revisi' ? 'revisi' : 'disahkan');
    $('#vf_catatan').val(row.catatan_wakamad || '');
    $('#modalVerify').modal('show');
}

$('#formVerify').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kurikulum/verify_perangkat', $(this).serialize(), function(res) {
        if (res.status) { $('#modalVerify').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});

function openCpModal(row) {
    $('#formCp')[0].reset();
    if (row && row.id) {
        $('#modalCpTitle').text('Edit Capaian Pembelajaran (CP)');
        $('#cp_id').val(row.id);
        $('#cp_sumber').val(row.sumber_regulasi);
        $('#cp_mapel').val(row.id_mapel);
        $('#cp_fase').val(row.fase);
        $('#cp_kode').val(row.kode_cp || '');
        $('#cp_elemen').val(row.elemen);
        $('#cp_narasi').val(row.narasi_cp);
        $('#cp_kbc').val(row.insersi_kbc || '');
    } else {
        $('#modalCpTitle').text('Tambah Capaian Pembelajaran (CP) Resmi');
        $('#cp_id').val(0);
    }
    $('#modalCp').modal('show');
}

$('#formCp').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kurikulum/save_cp', $(this).serialize(), function(res) {
        if (res.status) { $('#modalCp').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});

function deleteCp(id) {
    if (!confirm('Hapus data CP ini?')) return;
    $.post(base_url + 'kurikulum/delete_cp', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
