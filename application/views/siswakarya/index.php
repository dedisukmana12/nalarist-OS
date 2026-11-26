<div class="content-wrapper bg-light pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h3 font-weight-bold text-dark mb-1">
                        <i class="fas fa-lightbulb text-warning mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="mt-2 mt-sm-0">
                    <button type="button" class="btn btn-warning text-dark font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalAddProyek">
                        <i class="fas fa-plus mr-1"></i> Mulai Proyek Baru / Tambah Karya
                    </button>
                </div>
            </div>

            <!-- AI Mentor Callout Banner -->
            <div class="card border-0 shadow-sm rounded-lg mb-4 text-white" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between">
                    <div class="pr-lg-4 mb-3 mb-lg-0" style="max-width: 800px;">
                        <span class="badge badge-dark font-weight-bold px-2 py-1 mb-2">
                            <i class="fas fa-sparkles text-warning mr-1"></i> AI Student Mentor & Coach PBL
                        </span>
                        <h4 class="font-weight-bold mb-1 text-white">Wujudkan Ide Keren Santri Menjadi Karya Nyata</h4>
                        <p class="small text-white-50 mb-0">
                            Punya ide solusi untuk masalah di lingkungan sekitar? Diskusikan dengan AI Student Mentor untuk merumuskan judul proyek, langkah inovasi, hingga refleksi karakter P5/PPRA. Karya terbaik akan diterbitkan di E-Perpustakaan dan Website Sekolah!
                        </p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-white text-dark font-weight-bold shadow-sm" onclick="openAiMentorModal('ide_pbl')">
                            <i class="fas fa-magic text-warning mr-1"></i> Tanya Ide Proyek ke AI &rarr;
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
                                    <th>Judul Proyek Inovasi</th>
                                    <th>Jenis Proyek</th>
                                    <th>Santri / Tim Siswa</th>
                                    <th>Guru Pembimbing</th>
                                    <th>Status Kurasi</th>
                                    <th>Nilai</th>
                                    <th class="text-right" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($proyek_list)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted small">
                                        Belum ada portofolio proyek santri. Klik tombol <strong>+ Mulai Proyek Baru</strong> untuk mengunggah inovasi.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($proyek_list as $p): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($p->judul) ?></div>
                                            <div class="text-muted text-xs">
                                                Mapel: <?= html_escape($p->mata_pelajaran ?: '-') ?>
                                                <?php if ($p->tema_p5): ?>
                                                    &bull; Tema: <?= html_escape($p->tema_p5) ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border text-xs font-weight-bold">
                                                <?= strtoupper(str_replace('_', ' ', $p->tipe_karya)) ?>
                                            </span>
                                        </td>
                                        <td class="small">
                                            <strong><?= html_escape($p->nama_siswa) ?></strong>
                                            <?php if ($p->anggota_kelompok): ?>
                                                <div class="text-muted text-xxs">+ <?= html_escape($p->anggota_kelompok) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?= html_escape($p->nama_pembimbing ?: 'Belum ditentukan') ?>
                                        </td>
                                        <td>
                                            <?php
                                            $stClass = 'badge-secondary';
                                            if ($p->status_kurasi === 'diterbitkan_perpus') $stClass = 'badge-success';
                                            elseif ($p->status_kurasi === 'disetujui') $stClass = 'badge-primary';
                                            elseif ($p->status_kurasi === 'diajukan') $stClass = 'badge-warning text-dark';
                                            elseif ($p->status_kurasi === 'perbaikan') $stClass = 'badge-danger';
                                            ?>
                                            <span class="badge <?= $stClass ?>">
                                                <?= strtoupper(str_replace('_', ' ', $p->status_kurasi)) ?>
                                            </span>
                                        </td>
                                        <td class="font-weight-bold text-success">
                                            <?= $p->nilai_angka ? number_format($p->nilai_angka, 1) : '-' ?>
                                        </td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-outline-info btn-xs mr-1" onclick="previewProyek(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)" title="Detail Proyek">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($is_admin || $is_guru): ?>
                                                <button type="button" class="btn btn-outline-primary btn-xs mr-1" onclick="openKurasiModal(<?= $p->id ?>, '<?= html_escape($p->judul) ?>', '<?= $p->status_kurasi ?>', '<?= $p->nilai_angka ?>', '<?= html_escape($p->catatan_guru) ?>')" title="Kurasi & Beri Nilai">
                                                    <i class="fas fa-check-double"></i>
                                                </button>
                                            <?php endif; ?>
                                            <a href="<?= base_url('siswakarya/delete/' . $p->id) ?>" class="btn btn-outline-danger btn-xs" onclick="return confirm('Hapus proyek ini?')" title="Hapus">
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

<!-- MODAL: ADD / EDIT PROYEK SISWA -->
<div class="modal fade" id="modalAddProyek" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('siswakarya/save') ?>
            <input type="hidden" id="proyekId" name="id" value="">
            <div class="modal-header bg-warning text-dark py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-lightbulb mr-2"></i> Studio Karya & Portofolio Siswa</h6>
                <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-group">
                            <label class="small font-weight-bold">Judul Proyek Inovasi / Karya</label>
                            <input type="text" id="proyekJudul" name="judul" class="form-control font-weight-bold" placeholder="Contoh: Alat Pengolahan Air Wudhu Daur Ulang Mandiri Berbasis Filtrasi Karbon" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Jenis Karya</label>
                                <select id="proyekTipe" name="tipe_karya" class="form-control">
                                    <option value="pbl_proyek">Problem-Based Learning (PBL)</option>
                                    <option value="p5_ppra">Proyek P5-PPRA Kurikulum Merdeka</option>
                                    <option value="karya_tulis_ilmiah">Karya Tulis Ilmiah Remaja (KIR)</option>
                                    <option value="inovasi_teknologi">Prototipe / Inovasi Teknologi</option>
                                    <option value="karya_seni_sastra">Karya Seni, Sastra & Desain</option>
                                    <option value="portofolio_kejuruan">Portofolio Kejuruan / Vokasi</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Mata Pelajaran Terkait</label>
                                <input type="text" id="proyekMapel" name="mata_pelajaran" class="form-control" placeholder="IPA, Fiqih, Informatika...">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="small font-weight-bold">Tema P5 (Jika Terkait)</label>
                                <input type="text" id="proyekTema" name="tema_p5" class="form-control" placeholder="Gaya Hidup Berkelanjutan, Rekayasa...">
                            </div>
                        </div>

                        <!-- Deskripsi Masalah yang Ditemukan Siswa -->
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">1. Masalah Nyata yang Ditemukan (Problem Statement)</label>
                                <button type="button" class="btn btn-link btn-xs text-warning font-weight-bold p-0" onclick="aiAskMentorMasalah()">
                                    <i class="fas fa-magic mr-1"></i> Bantuan Rumusan Masalah AI
                                </button>
                            </div>
                            <textarea id="proyekMasalah" name="deskripsi_masalah" rows="3" class="form-control" placeholder="Ceritakan apa masalah di lingkungan sekolah/asrama yang ingin kamu selesaikan..."></textarea>
                        </div>

                        <!-- Solusi & Langkah Inovasi -->
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">2. Solusi Inovatif & Cara Kerja Produk</label>
                                <button type="button" class="btn btn-link btn-xs text-warning font-weight-bold p-0" onclick="aiAskMentorSolusi()">
                                    <i class="fas fa-magic mr-1"></i> Bantuan Rencana Solusi AI
                                </button>
                            </div>
                            <textarea id="proyekSolusi" name="solusi_inovasi" rows="6" class="form-control" placeholder="Jelaskan alat apa yang kamu rancang, bahan yang digunakan, dan bagaimana cara kerjanya..."></textarea>
                        </div>

                        <!-- Refleksi Karakter Siswa -->
                        <div class="form-group mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">3. Refleksi Diri & Nilai Karakter (P5-PPRA)</label>
                                <button type="button" class="btn btn-link btn-xs text-warning font-weight-bold p-0" onclick="aiAskMentorRefleksi()">
                                    <i class="fas fa-magic mr-1"></i> Bantuan Refleksi Karakter AI
                                </button>
                            </div>
                            <textarea id="proyekRefleksi" name="hasil_refleksi" rows="3" class="form-control" placeholder="Apa pelajaran berharga yang kamu dapatkan saat mengerjakan proyek ini bersama kelompokmu?"></textarea>
                        </div>
                    </div>

                    <!-- Right Column: Authors & Media Links -->
                    <div class="col-lg-4">
                        <?php if ($is_admin || $is_guru): ?>
                        <div class="form-group">
                            <label class="small font-weight-bold">Pilih Siswa Penulis Utama</label>
                            <select name="id_siswa" class="form-control select2" style="width: 100%;">
                                <?php foreach ($all_siswas as $sw): ?>
                                    <option value="<?= $sw->id_siswa ?>"><?= html_escape($sw->nama) ?> (NISN: <?= html_escape($sw->nisn) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="small font-weight-bold">Anggota Kelompok (Jika Kelompok)</label>
                            <input type="text" name="anggota_kelompok" class="form-control" placeholder="Nama rekan tim, pisahkan koma">
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Guru Pembimbing</label>
                            <select name="id_guru_pembimbing" class="form-control select2" style="width: 100%;">
                                <option value="">-- Pilih Guru Pembimbing --</option>
                                <?php foreach ($all_gurus as $g): ?>
                                    <option value="<?= $g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="card border rounded-lg p-3 bg-light mb-3">
                            <h6 class="font-weight-bold text-dark small mb-2"><i class="fab fa-google-drive text-warning mr-1"></i> Lampiran Laporan (Google Drive)</h6>
                            <div class="form-group mb-2">
                                <label class="text-xs font-weight-bold">Link Laporan PDF / Karya</label>
                                <input type="text" name="file_gdrive_url" class="form-control form-control-sm" placeholder="https://drive.google.com/file/d/...">
                            </div>
                            <div class="form-group mb-2">
                                <label class="text-xs font-weight-bold">Link Foto Dokumentasi / Prototipe</label>
                                <input type="text" name="cover_gdrive_url" class="form-control form-control-sm" placeholder="https://drive.google.com/file/d/...">
                            </div>
                            <div class="form-group mb-0">
                                <label class="text-xs font-weight-bold">Link Video Presentasi (YouTube)</label>
                                <input type="text" name="video_youtube_url" class="form-control form-control-sm" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning btn-block font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Portofolio Proyek
                        </button>
                    </div>
                </div>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: GURU KURASI & PENILAIAN -->
<div class="modal fade" id="modalKurasiGuru" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('siswakarya/save') ?>
            <input type="hidden" id="kurasiId" name="id" value="">
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-award mr-2"></i> Kurasi & Penilaian Portofolio Siswa</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <h6 id="kurasiJudul" class="font-weight-bold text-dark mb-3"></h6>
                <div class="form-group">
                    <label class="small font-weight-bold">Status Kurasi</label>
                    <select id="kurasiStatus" name="status_kurasi" class="form-control">
                        <option value="diajukan">Diajukan Santri</option>
                        <option value="perbaikan">Perlu Perbaikan / Revisi</option>
                        <option value="disetujui">Disetujui (Lulus Portofolio)</option>
                        <option value="diterbitkan_perpus">Terbitkan di E-Perpustakaan & Portal Sekolah</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Nilai Angka (0 - 100)</label>
                    <input type="number" step="0.1" id="kurasiNilai" name="nilai_angka" class="form-control font-weight-bold" placeholder="Misal: 92.5">
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan Apresiasi / Bimbingan Guru</label>
                    <textarea id="kurasiCatatan" name="catatan_guru" rows="3" class="form-control" placeholder="Apresiasi ide santri dan masukan perbaikan..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-success btn-sm font-weight-bold">Simpan Hasil Kurasi</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: AI STUDENT MENTOR DIALOG -->
<div class="modal fade" id="modalAiMentor" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <div class="modal-header bg-warning text-dark py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-sparkles mr-2"></i> AI Student Mentor & PBL Coach</h6>
                <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="aiMentorMode" value="">
                <div class="form-group">
                    <label class="small font-weight-bold">Pertanyaan / Topik Minat Kamu:</label>
                    <textarea id="aiMentorTopik" rows="2" class="form-control form-control-sm" placeholder="Tulis masalah atau ide yang ingin kamu tanyakan..."></textarea>
                </div>
                <button type="button" id="btnRunAiMentor" class="btn btn-warning btn-block font-weight-bold mb-3" onclick="executeAiMentor()">
                    <i class="fas fa-magic mr-1"></i> Bimbing Saya Merancang Proyek!
                </button>
                <div id="aiMentorLoading" class="text-center py-3 d-none">
                    <div class="spinner-border text-warning spinner-border-sm mr-2" role="status"></div>
                    <span class="small text-muted">AI Mentor sedang merancang ide bimbingan belajar...</span>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Arahan & Solusi dari AI Mentor:</label>
                    <textarea id="aiMentorResult" rows="8" class="form-control small bg-light" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-warning btn-sm font-weight-bold" onclick="applyAiMentorResult()">
                    <i class="fas fa-check mr-1"></i> Terapkan ke Proyek Saya
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentMentorMode = '';

function openAiMentorModal(mode, defaultPrompt) {
    currentMentorMode = mode;
    $('#aiMentorMode').val(mode);
    $('#aiMentorTopik').val(defaultPrompt || $('#proyekJudul').val() || '');
    $('#aiMentorResult').val('');
    $('#modalAiMentor').modal('show');
}

function aiAskMentorMasalah() {
    const judul = $('#proyekJudul').val();
    openAiMentorModal('ide_pbl', judul);
}

function aiAskMentorSolusi() {
    const judul = $('#proyekJudul').val();
    if (!judul) {
        alert('Tuliskan Judul Proyek terlebih dahulu.');
        return;
    }
    openAiMentorModal('rumusan_solusi', judul);
}

function aiAskMentorRefleksi() {
    const judul = $('#proyekJudul').val();
    openAiMentorModal('refleksi_p5', judul);
}

function executeAiMentor() {
    const mode  = $('#aiMentorMode').val();
    const topik = $('#aiMentorTopik').val();
    const tema  = $('#proyekTema').val();
    const mapel = $('#proyekMapel').val();

    $('#aiMentorLoading').removeClass('d-none');
    $('#btnRunAiMentor').prop('disabled', true);

    $.ajax({
        url: '<?= base_url('siswakarya/ai_mentor') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            mode: mode,
            topik: topik,
            tema: tema,
            mapel: mapel,
            nos_csrf_token: '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(res) {
            $('#aiMentorLoading').addClass('d-none');
            $('#btnRunAiMentor').prop('disabled', false);
            if (res.ok) {
                $('#aiMentorResult').val(res.result);
            } else {
                alert(res.error || 'Gagal menghasilkan panduan mentor');
            }
        },
        error: function() {
            $('#aiMentorLoading').addClass('d-none');
            $('#btnRunAiMentor').prop('disabled', false);
            alert('Koneksi terputus ke server.');
        }
    });
}

function applyAiMentorResult() {
    const text = $('#aiMentorResult').val();
    if (!text) return;

    if (currentMentorMode === 'rumusan_solusi') {
        $('#proyekSolusi').val(text);
    } else if (currentMentorMode === 'refleksi_p5') {
        $('#proyekRefleksi').val(text);
    } else if (currentMentorMode === 'ide_pbl') {
        alert('Silakan pilih salah satu ide proyek di atas untuk dijadikan judul karyamu!');
    }
    $('#modalAiMentor').modal('hide');
}

function openKurasiModal(id, judul, status, nilai, catatan) {
    $('#kurasiId').val(id);
    $('#kurasiJudul').text(judul);
    $('#kurasiStatus').val(status);
    $('#kurasiNilai').val(nilai);
    $('#kurasiCatatan').val(catatan);
    $('#modalKurasiGuru').modal('show');
}

function previewProyek(p) {
    alert("=== " + p.judul + " ===\n\nPenulis: " + p.nama_siswa + "\nTipe: " + p.tipe_karya + "\nStatus: " + p.status_kurasi + "\n\nMasalah:\n" + (p.deskripsi_masalah || '-') + "\n\nSolusi Inovasi:\n" + (p.solusi_inovasi ? p.solusi_inovasi.substring(0, 300) + '...' : '-'));
}
</script>
