<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$isKemenag = ($dokumen->mode_naungan === 'kemenag');
$satpen = $isKemenag ? 'Madrasah' : 'Sekolah';
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-compass text-primary mr-1"></i> Guided Discovery Konteks <?= $satpen ?>
                    </h1>
                    <p class="text-muted small mb-0">
                        Isi poin-poin inti kondisi nyata <?= strtolower($satpen) ?> Anda. Data ini menjadi bahan bakar utama agar narasi <?= $isKemenag ? 'KURMA' : 'KSP' ?> terasa autentik, humanis, dan tidak generik.
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                    </a>
                    <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm" id="btnSaveDiscoveryTop">
                        <i class="fas fa-save mr-1"></i> Simpan Semua Poin Discovery
                    </button>
                </div>
            </div>

            <form id="formDiscovery">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">

                <!-- Step Pills Navigation -->
                <div class="card shadow-sm border-0">
                    <div class="card-header p-2 bg-light">
                        <ul class="nav nav-pills nav-fill flex-column flex-md-row" id="discoveryTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active small font-weight-bold" data-toggle="pill" href="#step1" role="tab">1. Wilayah &amp; Sosial</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small font-weight-bold" data-toggle="pill" href="#step2" role="tab">2. Aset &amp; Kekhasan</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small font-weight-bold" data-toggle="pill" href="#step3" role="tab">3. Analisis SWOT</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small font-weight-bold" data-toggle="pill" href="#step4" role="tab">4. Visi, Misi &amp; Tujuan</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small font-weight-bold" data-toggle="pill" href="#step5" role="tab">5. Deep Learning &amp; Asesmen</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link small font-weight-bold" data-toggle="pill" href="#step6" role="tab">6. Supervisi &amp; Evaluasi</a>
                            </li>
                        </ul>
                    </div>

                    <div class="card-body">
                        <div class="tab-content">
                            <!-- STEP 1 -->
                            <div class="tab-pane fade show active" id="step1" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">1. Konteks Geografis, Sosial-Ekonomi, &amp; Budaya Lokal</h6>
                                <div class="form-row">
                                    <div class="col-md-4 form-group">
                                        <label class="small font-weight-bold">Tipologi Wilayah <?= $satpen ?></label>
                                        <select name="konteks_wilayah" class="form-control form-control-sm">
                                            <?php
                                            $wilOpts = [
                                                'pedesaan'           => 'Pedesaan / Agraris',
                                                'pinggiran_kota'     => 'Pinggiran Kota (Sub-urban)',
                                                'perkotaan'          => 'Perkotaan (Urban)',
                                                'pesisir'            => 'Pesisir / Kepulauan',
                                                'lingkungan_pesantren'=> 'Berbasis / Lingkungan Pondok Pesantren',
                                                'industri'           => 'Kawasan Industri / Perdagangan',
                                            ];
                                            foreach ($wilOpts as $k => $v): ?>
                                                <option value="<?= $k ?>" <?= ($discovery['konteks_wilayah'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-8 form-group">
                                        <label class="small font-weight-bold">Lokasi Terdeteksi Otomatis dari DB</label>
                                        <input type="text" class="form-control form-control-sm bg-light" value="<?= html_escape($stats['alamat_lengkap'] ?? '-') ?>" readonly>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Karakteristik Sosial-Ekonomi Orang Tua / Wali Murid</label>
                                    <textarea name="karakter_sosial_ekonomi" rows="3" class="form-control form-control-sm" placeholder="Contoh: Mayoritas orang tua bekerja sebagai petani, pedagang kecil, dan buruh harian; tingkat kepedulian keagamaan tinggi namun akses perangkat digital di rumah masih terbatas..."><?= html_escape($discovery['karakter_sosial_ekonomi'] ?? '') ?></textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Kearifan Lokal, Tradisi Masyarakat &amp; Tantangan Sosial Sekitar</label>
                                    <textarea name="budaya_lokal_kearifan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Tradisi gotong royong, budaya Sunda (silih asah-asih-asuh), pengajian rutin kampung; tantangan: penggunaan gawai tanpa pengawasan di luar jam sekolah..."><?= html_escape($discovery['budaya_lokal_kearifan'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- STEP 2 -->
                            <div class="tab-pane fade" id="step2" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">2. Aset, Program Unggulan, Pembiasaan &amp; Kemitraan</h6>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Program Unggulan &amp; Kekhasan <?= $satpen ?></label>
                                    <textarea name="program_unggulan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Program Tahfiz Juz 30 & BTQ terstruktur, kelas riset sederhana, literasi digital CBT, kewirausahaan pengolahan hasil kebun lokal..."><?= html_escape($discovery['program_unggulan'] ?? '') ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Pembiasaan Karakter Harian / Mingguan <?= $isKemenag ? '(Selaras 8 DPL + Panca Cinta KBC)' : '(Selaras 8 Dimensi Profil Lulusan)' ?></label>
                                    <textarea name="pembiasaan_karakter" rows="3" class="form-control form-control-sm" placeholder="Contoh: Sambut pagi 5S, shalat dhuha & tadarus 15 menit sebelum KBM, shalat dzuhur berjamaah, Jumat bersih & infaq sedekah, gerakan anti-perundungan..."><?= html_escape($discovery['pembiasaan_karakter'] ?? '') ?></textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Mitra Strategis Lembaga</label>
                                    <textarea name="mitra_strategis" rows="3" class="form-control form-control-sm" placeholder="Contoh: Komite <?= $satpen ?>, Puskesmas Kecamatan (UKS & kesehatan remaja), Polsek/Koramil (wawasan kebangsaan), Pondok Pesantren sekitar, alumni, dan UMKM lokal..."><?= html_escape($discovery['mitra_strategis'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- STEP 3 -->
                            <div class="tab-pane fade" id="step3" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">3. Analisis SWOT &amp; Fokus Pengembangan Tahun Ini</h6>
                                <div class="form-row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Kekuatan Utama (Strengths)</label>
                                        <textarea name="swot_kekuatan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Kekompakan dewan guru, sistem CBT & LMS NOS sudah berjalan baik, dukungan penuh yayasan dan komite..."><?= html_escape($discovery['swot_kekuatan'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Tantangan / Kelemahan Riil (Weaknesses)</label>
                                        <textarea name="swot_tantangan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Literasi numerasi siswa baru masih heterogen, sebagian guru masih perlu pendampingan asesmen Deep Learning..."><?= html_escape($discovery['swot_tantangan'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-6 form-group mb-0">
                                        <label class="small font-weight-bold">Peluang Lingkungan (Opportunities)</label>
                                        <textarea name="swot_peluang" rows="3" class="form-control form-control-sm" placeholder="Contoh: Kepercayaan masyarakat meningkat, potensi kerja sama digitalisasi dan pelatihan keterampilan..."><?= html_escape($discovery['swot_peluang'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label class="small font-weight-bold">Prioritas / Fokus Perbaikan Tahun Pelajaran Ini</label>
                                        <textarea name="fokus_pengembangan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Penguatan literasi-numerasi, implementasi nyata Deep Learning di kelas, dan penertiban kedisiplinan berbasis empati..."><?= html_escape($discovery['fokus_pengembangan'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- STEP 4 -->
                            <div class="tab-pane fade" id="step4" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">4. Poin Inti Visi, Misi, &amp; Tujuan <?= $satpen ?></h6>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Rumusan / Kalimat Inti Visi <?= $satpen ?></label>
                                    <textarea name="visi_inti" rows="2" class="form-control form-control-sm" placeholder="Tuliskan kalimat visi resmi <?= strtolower($satpen) ?> Anda..."><?= html_escape($discovery['visi_inti'] ?? '') ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Poin-Poin Misi (pisahkan per baris)</label>
                                    <textarea name="misi_poin" rows="4" class="form-control form-control-sm" placeholder="1. Menyelenggarakan pembelajaran mendalam yang berkesadaran, bermakna, dan menggembirakan...&#10;2. Menumbuhkan akhlak karimah dan budaya kasih sayang (Panca Cinta)..."><?= html_escape($discovery['misi_poin'] ?? '') ?></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-6 form-group mb-0">
                                        <label class="small font-weight-bold">Target Tujuan Jangka Pendek (1 Tahun)</label>
                                        <textarea name="tujuan_jangka_pendek" rows="3" class="form-control form-control-sm" placeholder="Contoh: 100% guru menyusun ATP & modul ajar Deep Learning, peningkatan rata-rata literasi-numerasi, terlaksananya 2 projek kokurikuler..."><?= html_escape($discovery['tujuan_jangka_pendek'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label class="small font-weight-bold">Target Tujuan Jangka Menengah (4 Tahun)</label>
                                        <textarea name="tujuan_jangka_menengah" rows="3" class="form-control form-control-sm" placeholder="Contoh: Terwujudnya lulusan yang unggul secara akademik, berkarakter 8 DPL, dan diterima di PTN/dunia kerja..."><?= html_escape($discovery['tujuan_jangka_menengah'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- STEP 5 -->
                            <div class="tab-pane fade" id="step5" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">5. Kebijakan Pembelajaran (Deep Learning), Asesmen &amp; Mulok</h6>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Strategi Penerapan Pembelajaran Mendalam (Mindful, Meaningful, Joyful)</label>
                                    <textarea name="strategi_deep_learning" rows="3" class="form-control form-control-sm" placeholder="Contoh: Pembelajaran berdiferensiasi berbasis asesmen awal, diskusi studi kasus lokal, proyek kolaboratif, dan refleksi akhir sesi..."><?= html_escape($discovery['strategi_deep_learning'] ?? '') ?></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Kebijakan Asesmen, KKTP, Remedial &amp; Pengayaan</label>
                                        <textarea name="kebijakan_asesmen_kktp" rows="3" class="form-control form-control-sm" placeholder="Contoh: KKTP menggunakan interval nilai & rubrik deskriptif; asesmen formatif diutamakan untuk umpan balik; remedial melalui bimbingan ulang..."><?= html_escape($discovery['kebijakan_asesmen_kktp'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Kriteria Kenaikan Kelas, Kelulusan &amp; Mutasi</label>
                                        <textarea name="kriteria_kenaikan_lulus" rows="3" class="form-control form-control-sm" placeholder="Contoh: Menyelesaikan seluruh program pembelajaran 2 semester, kehadiran minimal 85%, nilai sikap/karakter minimal Baik, mengikuti asesmen akhir..."><?= html_escape($discovery['kriteria_kenaikan_lulus'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Alasan &amp; Landasan Pemilihan Muatan Lokal (Mulok)</label>
                                    <textarea name="alasan_mulok" rows="2" class="form-control form-control-sm" placeholder="Contoh: Bahasa Sunda untuk melestarikan bahasa ibu Jawa Barat dan Baca Tulis Al-Qur'an (BTQ) untuk memastikan seluruh lulusan fasih membaca Al-Qur'an..."><?= html_escape($discovery['alasan_mulok'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <!-- STEP 6 -->
                            <div class="tab-pane fade" id="step6" role="tabpanel">
                                <h6 class="font-weight-bold text-primary mb-3">6. Pendampingan, Supervisi, &amp; Evaluasi Kurikulum</h6>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Pola Supervisi Akademik, Coaching &amp; KKG/MGMP Internal</label>
                                    <textarea name="pola_supervisi_pkb" rows="3" class="form-control form-control-sm" placeholder="Contoh: Supervisi klinis Kepala <?= $satpen ?> minimal 1x per semester, komunitas belajar/MGMP internal setiap bulan, workshop penyusunan modul ajar Deep Learning..."><?= html_escape($discovery['pola_supervisi_pkb'] ?? '') ?></textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small font-weight-bold">Mekanisme &amp; Jadwal Evaluasi Kurikulum (Jangka Pendek &amp; Panjang)</label>
                                    <textarea name="jadwal_evaluasi" rows="3" class="form-control form-control-sm" placeholder="Contoh: Evaluasi harian/unit oleh guru, rapat evaluasi semesteran (Desember & Juni) bersama TPK & Komite untuk meninjau struktur/program, serta peninjauan visi-misi tiap 4 tahun..."><?= html_escape($discovery['jadwal_evaluasi'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <small class="text-muted">Tips: Cukup tulis poin-poin inti &amp; spesifik lembaga — nanti AI Humanis yang membantu merangkainya menjadi paragraf resmi yang mengalir.</small>
                        <button type="submit" class="btn btn-sm btn-success font-weight-bold" id="btnSaveDiscoveryBottom">
                            <i class="fas fa-save mr-1"></i> Simpan Semua Poin Discovery
                        </button>
                    </div>
                </div>
            </form>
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
    function submitDiscovery() {
        var fd = $('#formDiscovery').serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        $('#btnSaveDiscoveryTop, #btnSaveDiscoveryBottom').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        $.post(base_url + 'kurikulum/save_discovery', fd, function (res) {
            $('#btnSaveDiscoveryTop, #btnSaveDiscoveryBottom').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Semua Poin Discovery');
            if (res && res.status) {
                Swal.fire('Tersimpan!', res.message, 'success');
            } else {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
            }
        }, 'json').fail(function () {
            $('#btnSaveDiscoveryTop, #btnSaveDiscoveryBottom').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Semua Poin Discovery');
            Swal.fire('Kesalahan Jaringan', 'Gagal terhubung ke server.', 'error');
        });
    }

    $('#formDiscovery').on('submit', function (e) {
        e.preventDefault();
        submitDiscovery();
    });
    $('#btnSaveDiscoveryTop').on('click', function () {
        submitDiscovery();
    });
});
</script>
