<div class="content-wrapper bg-light pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h3 font-weight-bold text-dark mb-1">
                        <i class="fas fa-feather-alt text-success mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="mt-2 mt-sm-0">
                    <button type="button" class="btn btn-success btn-sm font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalAddKarya">
                        <i class="fas fa-plus mr-1"></i> Buat Karya Ilmiah / Modul Baru
                    </button>
                </div>
            </div>

            <!-- AI Academic Coach Banner -->
            <div class="card border-0 shadow-sm rounded-lg mb-4 text-white" style="background: linear-gradient(135deg, #059669 0%, #0f766e 100%);">
                <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between">
                    <div class="pr-lg-4 mb-3 mb-lg-0" style="max-width: 780px;">
                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mb-2">
                            <i class="fas fa-sparkles mr-1"></i> Asisten Akademik & Riset Guru
                        </span>
                        <h4 class="font-weight-bold mb-1">Menulis Karya Ilmiah, Modul Ajar & PTK Lebih Terstruktur</h4>
                        <p class="small text-white-50 mb-0">
                            Didampingi AI Copilot berstandar IMRAD, Kurikulum Merdeka, dan APA 7th Edition. Karya guru yang disetujui akan otomatis terbit sebagai e-Book resmi di Perpustakaan Sekolah.
                        </p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light text-success font-weight-bold shadow-sm" onclick="openAiGuruModal('ptk_idea')">
                            <i class="fas fa-magic mr-1"></i> Brainstorming Judul PTK / Modul &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <?= $this->session->flashdata('pesan') ?>
        </div>
    </section>

    <section class="content pb-5">
        <div class="container-fluid">
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small font-weight-bold">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Judul Karya & Bidang Studi</th>
                                    <th>Jenis Karya</th>
                                    <th>Penulis (Guru)</th>
                                    <th>Status Review</th>
                                    <th>Perpustakaan</th>
                                    <th class="text-right" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($karya_list)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted small">
                                        Belum ada draf karya tulis guru. Klik tombol <strong>+ Buat Karya Ilmiah / Modul Baru</strong> untuk memulai penulisan.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($karya_list as $k): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($k->judul) ?></div>
                                            <div class="text-muted text-xs">Bidang: <?= html_escape($k->bidang_studi ?: '-') ?> &bull; Target: <?= html_escape($k->target_kelas ?: '-') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border text-xs font-weight-bold">
                                                <?= strtoupper(str_replace('_', ' ', $k->jenis_karya)) ?>
                                            </span>
                                        </td>
                                        <td class="small">
                                            <strong><?= html_escape($k->nama_guru) ?></strong>
                                            <div class="text-muted text-xxs">NIP: <?= html_escape($k->nip ?: '-') ?></div>
                                        </td>
                                        <td>
                                            <?php
                                            $stBadge = 'badge-secondary';
                                            if ($k->status_review === 'diterbitkan') $stBadge = 'badge-success';
                                            elseif ($k->status_review === 'disetujui') $stBadge = 'badge-primary';
                                            elseif ($k->status_review === 'diajukan') $stBadge = 'badge-warning text-dark';
                                            ?>
                                            <span class="badge <?= $stBadge ?>"><?= strtoupper($k->status_review) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($k->is_published_library): ?>
                                                <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Terbit e-Book</span>
                                            <?php else: ?>
                                                <span class="text-muted text-xs">Internal Guru</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-outline-info btn-xs mr-1" onclick="previewKarya(<?= htmlspecialchars(json_encode($k), ENT_QUOTES, 'UTF-8') ?>)" title="Lihat Naskah">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="<?= base_url('gurukarya/delete/' . $k->id) ?>" class="btn btn-outline-danger btn-xs" onclick="return confirm('Hapus karya tulis ini?')" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL: ADD / EDIT KARYA GURU -->
<div class="modal fade" id="modalAddKarya" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('gurukarya/save') ?>
            <input type="hidden" id="karyaId" name="id" value="">
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-feather-alt mr-2"></i> Studio Karya Ilmiah & Modul Ajar Guru</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-group">
                            <label class="small font-weight-bold">Judul Karya / Modul</label>
                            <input type="text" id="karyaJudul" name="judul" class="form-control font-weight-bold" placeholder="Contoh: Modul Ajar Berdiferensiasi Kinematika Gerak Lurus Berbasis Problem-Based Learning" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Jenis Karya</label>
                                <select id="karyaJenis" name="jenis_karya" class="form-control">
                                    <option value="modul_ajar">Modul Ajar / Diktat</option>
                                    <option value="ptk">Laporan PTK (Tindakan Kelas)</option>
                                    <option value="buku_referensi">Buku Referensi / Monograf</option>
                                    <option value="lkpd">Lembar Kerja Siswa (LKPD)</option>
                                    <option value="opini_ilmiah">Artikel / Opini Ilmiah</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Bidang Studi / Mata Pelajaran</label>
                                <input type="text" id="karyaBidang" name="bidang_studi" class="form-control" placeholder="Fisika, Matematika, Fiqih...">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Target Tingkat / Kelas</label>
                                <input type="text" id="karyaKelas" name="target_kelas" class="form-control" placeholder="Kelas X MA, XI SMK...">
                            </div>
                        </div>

                        <!-- Latar Belakang & AI Copilot Action -->
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">Latar Belakang & Urgensi Pembelajaran</label>
                                <button type="button" class="btn btn-link btn-xs text-primary p-0 font-weight-bold" onclick="copilotGenerateLatarBelakang()">
                                    <i class="fas fa-magic mr-1"></i> Tulis Latar Belakang via AI
                                </button>
                            </div>
                            <textarea id="karyaLatar" name="latar_belakang" rows="4" class="form-control" placeholder="Jelaskan kondisi di kelas dan mengapa karya/modul ini penting disusun..."></textarea>
                        </div>

                        <!-- Naskah Draft Lengkap -->
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">Naskah Lengkap / Kerangka Modul</label>
                                <button type="button" class="btn btn-link btn-xs text-primary p-0 font-weight-bold" onclick="copilotGenerateModulAjar()">
                                    <i class="fas fa-magic mr-1"></i> Susun Kerangka Modul via AI
                                </button>
                            </div>
                            <textarea id="karyaKonten" name="konten_draft" rows="10" class="form-control" placeholder="Tuliskan isi modul ajar, langkah kegiatan, atau laporan penelitian..."></textarea>
                        </div>

                        <!-- Daftar Pustaka & Sitasi -->
                        <div class="form-group mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">Daftar Pustaka & Referensi Teori</label>
                                <button type="button" class="btn btn-link btn-xs text-primary p-0 font-weight-bold" onclick="copilotGenerateSitasi()">
                                    <i class="fas fa-magic mr-1"></i> Rekomendasi Sitasi APA 7th via AI
                                </button>
                            </div>
                            <textarea id="karyaPustaka" name="daftar_pustaka" rows="3" class="form-control font-mono small" placeholder="Kutipan standar APA 7th Edition..."></textarea>
                        </div>
                    </div>

                    <!-- Right Column: Settings & Publish -->
                    <div class="col-lg-4">
                        <?php if ($is_admin): ?>
                        <div class="form-group">
                            <label class="small font-weight-bold">Penulis Guru</label>
                            <select name="id_guru" class="form-control select2" style="width: 100%;">
                                <?php foreach ($all_gurus as $g): ?>
                                    <option value="<?= $g->id_guru ?>"><?= html_escape($g->nama_guru) ?> (NIP: <?= html_escape($g->nip) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="card border rounded-lg p-3 bg-light mb-3">
                            <h6 class="font-weight-bold text-dark small mb-2"><i class="fab fa-google-drive text-warning mr-1"></i> Berkas PDF e-Book (Google Drive)</h6>
                            <div class="form-group mb-2">
                                <label class="text-xs font-weight-bold">Link File PDF Karya Lengkap</label>
                                <input type="text" name="file_gdrive_url" class="form-control form-control-sm" placeholder="https://drive.google.com/file/d/...">
                            </div>
                            <div class="form-group mb-0">
                                <label class="text-xs font-weight-bold">Link Gambar Sampul / Cover</label>
                                <input type="text" name="cover_gdrive_url" class="form-control form-control-sm" placeholder="https://drive.google.com/file/d/...">
                            </div>
                        </div>

                        <div class="card border rounded-lg p-3 bg-white mb-3">
                            <h6 class="font-weight-bold text-dark small mb-2"><i class="fas fa-clipboard-check text-success mr-1"></i> Status & Publikasi E-Perpustakaan</h6>
                            <div class="form-group">
                                <label class="text-xs font-weight-bold">Status Review</label>
                                <select name="status_review" class="form-control form-control-sm">
                                    <option value="draft">Draft Guru (Penyusunan)</option>
                                    <option value="diajukan">Diajukan ke Kurikulum</option>
                                    <option value="disetujui">Disetujui</option>
                                    <option value="diterbitkan">Diterbitkan Resmi</option>
                                </select>
                            </div>
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="checkPubPerpus" name="is_published_library" value="1" checked>
                                <label class="custom-control-label small font-weight-bold" for="checkPubPerpus">Terbitkan di E-Perpustakaan Sekolah</label>
                            </div>
                            <small class="text-muted d-block">Jika dicentang, karya akan otomatis masuk ke katalog E-Perpustakaan sekolah dan dapat dibaca oleh santri/siswa.</small>
                        </div>

                        <button type="submit" class="btn btn-success btn-block font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Karya Tulis
                        </button>
                    </div>
                </div>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: AI GURU ASSISTANT PROMPT & RESULT -->
<div class="modal fade" id="modalAiGuruAssist" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <div class="modal-header bg-gradient-primary text-white py-3" style="background: linear-gradient(135deg, #059669 0%, #0f766e 100%);">
                <h6 class="modal-title font-weight-bold text-white"><i class="fas fa-sparkles mr-2"></i> AI Copilot Peneliti & Penulis Guru</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="aiTask" value="">
                <div class="form-group">
                    <label class="small font-weight-bold">Topik / Masalah di Kelas:</label>
                    <textarea id="aiTopikInput" rows="2" class="form-control form-control-sm" placeholder="Misal: Santri pasif saat diskusi konsep hukum newton..."></textarea>
                </div>
                <button type="button" id="btnRunAiGuru" class="btn btn-success btn-block font-weight-bold mb-3" onclick="executeAiGuruAssist()">
                    <i class="fas fa-magic mr-1"></i> Susun Naskah Ilmiah via AI
                </button>
                <div id="aiGuruLoading" class="text-center py-3 d-none">
                    <div class="spinner-border text-success spinner-border-sm mr-2" role="status"></div>
                    <span class="small text-muted">AI sedang menganalisis kurikulum & menyusun narasi akademik...</span>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Naskah Rekomendasi AI:</label>
                    <textarea id="aiGuruResult" rows="8" class="form-control small bg-light" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" onclick="applyAiGuruResult()">
                    <i class="fas fa-check mr-1"></i> Terapkan ke Karya Tulis
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let activeAiTask = '';

function openAiGuruModal(task, defaultPrompt) {
    activeAiTask = task;
    $('#aiTask').val(task);
    $('#aiTopikInput').val(defaultPrompt || $('#karyaJudul').val() || '');
    $('#aiGuruResult').val('');
    $('#modalAiGuruAssist').modal('show');
}

function copilotGenerateLatarBelakang() {
    const judul = $('#karyaJudul').val();
    if (!judul) {
        alert('Mohon isi Judul Karya terlebih dahulu.');
        return;
    }
    openAiGuruModal('latar_belakang', judul);
}

function copilotGenerateModulAjar() {
    const judul = $('#karyaJudul').val();
    if (!judul) {
        alert('Mohon isi Judul Karya terlebih dahulu.');
        return;
    }
    openAiGuruModal('modul_ajar', judul);
}

function copilotGenerateSitasi() {
    const judul = $('#karyaJudul').val();
    if (!judul) {
        alert('Mohon isi Judul Karya terlebih dahulu.');
        return;
    }
    openAiGuruModal('sitasi_apa', judul);
}

function executeAiGuruAssist() {
    const task   = $('#aiTask').val();
    const topik  = $('#aiTopikInput').val();
    const bidang = $('#karyaBidang').val();
    const kelas  = $('#karyaKelas').val();

    $('#aiGuruLoading').removeClass('d-none');
    $('#btnRunAiGuru').prop('disabled', true);

    $.ajax({
        url: '<?= base_url('gurukarya/ai_assist') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            task: task,
            topik: topik,
            bidang_studi: bidang,
            target_kelas: kelas,
            nos_csrf_token: '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(res) {
            $('#aiGuruLoading').addClass('d-none');
            $('#btnRunAiGuru').prop('disabled', false);
            if (res.ok) {
                $('#aiGuruResult').val(res.result);
            } else {
                alert(res.error || 'Gagal menghasilkan narasi ilmiah');
            }
        },
        error: function() {
            $('#aiGuruLoading').addClass('d-none');
            $('#btnRunAiGuru').prop('disabled', false);
            alert('Koneksi terputus ke server.');
        }
    });
}

function applyAiGuruResult() {
    const text = $('#aiGuruResult').val();
    if (!text) return;

    if (activeAiTask === 'latar_belakang') {
        $('#karyaLatar').val(text);
    } else if (activeAiTask === 'modul_ajar') {
        $('#karyaKonten').val(text);
    } else if (activeAiTask === 'sitasi_apa') {
        $('#karyaPustaka').val(text);
    } else if (activeAiTask === 'ptk_idea') {
        alert('Silakan salin salah satu judul rekomendasi AI untuk karya Anda!');
    }
    $('#modalAiGuruAssist').modal('hide');
}

function previewKarya(k) {
    alert("=== " + k.judul + " ===\n\nPenulis: " + k.nama_guru + "\nJenis: " + k.jenis_karya + "\nStatus: " + k.status_review + "\n\nLatar Belakang:\n" + (k.latar_belakang || '-') + "\n\nIsi Ringkas:\n" + (k.konten_draft ? k.konten_draft.substring(0, 300) + '...' : '-'));
}
</script>
