<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<style>
    .kba-scope-badge { font-size: 0.72rem; font-weight: 600; padding: 0.24rem 0.5rem; }
    .kba-code-mono { font-family: monospace; font-size: 0.8rem; font-weight: 600; color: #1b2a4a; }
    .kba-chunk-card { border-left: 4px solid #20c997; background: #fbfdfd; }
    .kba-chunk-card.scope-dinas { border-left-color: #1d4ed8; }
    .kba-chunk-card.scope-kemenag { border-left-color: #0d9488; }
    .kba-chunk-card.scope-umum { border-left-color: #6c757d; }
    .kba-editor-mono { font-family: Consolas, Monaco, 'Courier New', monospace; font-size: 0.84rem; line-height: 1.48; }
</style>

<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-7">
                    <h1 class="m-0"><i class="fas fa-brain text-teal mr-2"></i><?= html_escape($judul) ?></h1>
                    <small class="text-muted"><?= html_escape($subjudul) ?></small>
                </div>
                <div class="col-sm-5 text-sm-right mt-2 mt-sm-0">
                    <a href="<?= base_url('aichat') ?>" class="btn btn-sm btn-teal bg-teal mr-1">
                        <i class="fas fa-comments mr-1"></i>Buka AI Chat
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetBuiltin" title="Pulihkan atau perbarui 10 KBA & 10 Skills bawaan tanpa menghapus KBA kustom Anda">
                        <i class="fas fa-sync-alt mr-1"></i>Sinkronkan Bawaan
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Ringkasan Statistik Lintas Lembaga -->
            <div class="row">
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-primary"><i class="fas fa-school"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">KBA Dinas</span>
                            <span class="info-box-number" id="statDinas"><?= (int)($count_by_scope['dinas'] ?? 0) ?> <small class="text-muted font-weight-normal">dok</small></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-teal"><i class="fas fa-mosque"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">KBA Kemenag (KBC)</span>
                            <span class="info-box-number" id="statKemenag"><?= (int)($count_by_scope['kemenag'] ?? 0) ?> <small class="text-muted font-weight-normal">dok</small></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">KBA Umum / Chunks</span>
                            <span class="info-box-number" id="statUmum"><?= (int)($count_by_scope['umum'] ?? 0) ?> <small class="text-muted font-weight-normal">dok / <?= (int)$total_chunks ?> chunks</small></span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-info"><i class="fas fa-magic"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Skills AI</span>
                            <span class="info-box-number" id="statSkills"><?= count($skills) ?> <small class="text-muted font-weight-normal">skill</small></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert alert-light border py-2 mb-3 small">
                <i class="fas fa-shield-alt text-teal mr-1"></i>
                <b>Pemisahan Lintas Lembaga (SaaS-Ready):</b>
                Default lembaga ini terdeteksi sebagai
                <b><?= $default_scope === 'kemenag' ? 'Kemenag / Madrasah (KBC)' : 'Dinas / Kemendikdasmen' ?></b>.
                Pada mode <b>Dinas</b>, RAG hanya mengambil KBA berlabel <code>dinas</code> &amp; <code>umum</code> (tidak pernah mencampur regulasi Kemenag).
                Pada mode <b>Kemenag</b>, RAG memprioritaskan KBA <code>kemenag</code> (KMA 1503 &amp; 6077/2025) bersama standar nasional.
            </div>

            <!-- Tabs Utama -->
            <div class="card card-teal card-outline card-outline-tabs my-shadow">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="aiKnowledgeTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-kba-link" data-toggle="pill" href="#tab-kba" role="tab">
                                <i class="fas fa-book mr-1"></i>Perpustakaan KBA (RAG)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-skills-link" data-toggle="pill" href="#tab-skills" role="tab">
                                <i class="fas fa-magic mr-1"></i>Manajemen Skills
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-test-link" data-toggle="pill" href="#tab-test" role="tab">
                                <i class="fas fa-vial mr-1"></i>Uji Pencarian RAG
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: PERPUSTAKAAN KBA -->
                        <div class="tab-pane fade show active" id="tab-kba" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 0.5rem;">
                                <div class="d-flex align-items-center" style="gap: 0.45rem;">
                                    <label class="mb-0 small font-weight-bold text-muted">Filter Lembaga:</label>
                                    <select id="filterDocScope" class="form-control form-control-sm" style="width: 190px;">
                                        <option value="">Semua Lembaga</option>
                                        <option value="dinas">Dinas (Kemendikdasmen)</option>
                                        <option value="kemenag">Kemenag (Madrasah KBC)</option>
                                        <option value="umum">Umum (Lintas Lembaga)</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-teal bg-teal font-weight-bold" id="btnAddDoc">
                                    <i class="fas fa-plus mr-1"></i>Tambah / Upload KBA
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm align-middle" id="tblDocs">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="width: 210px;">Kode KBA</th>
                                            <th>Judul Dokumen &amp; Tags</th>
                                            <th style="width: 105px;" class="text-center">Lembaga</th>
                                            <th style="width: 95px;" class="text-center">Format</th>
                                            <th style="width: 80px;" class="text-center">Chunks</th>
                                            <th style="width: 75px;" class="text-center">Aktif</th>
                                            <th style="width: 110px;" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyDocs">
                                        <tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: MANAJEMEN SKILLS -->
                        <div class="tab-pane fade" id="tab-skills" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 0.5rem;">
                                <div class="d-flex align-items-center" style="gap: 0.45rem;">
                                    <label class="mb-0 small font-weight-bold text-muted">Filter Lembaga:</label>
                                    <select id="filterSkillScope" class="form-control form-control-sm" style="width: 190px;">
                                        <option value="">Semua Lembaga</option>
                                        <option value="dinas">Dinas (Kemendikdasmen)</option>
                                        <option value="kemenag">Kemenag (Madrasah KBC)</option>
                                        <option value="umum">Umum (Lintas Lembaga)</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-sm btn-teal bg-teal font-weight-bold" id="btnAddSkill">
                                    <i class="fas fa-plus mr-1"></i>Tambah Skill Baru
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm align-middle" id="tblSkills">
                                    <thead class="bg-light">
                                        <tr>
                                            <th style="width: 160px;">Kode Skill</th>
                                            <th>Nama &amp; Deskripsi Skill</th>
                                            <th style="width: 105px;" class="text-center">Lembaga</th>
                                            <th style="width: 100px;" class="text-center">Kategori</th>
                                            <th style="width: 70px;" class="text-center">Temp</th>
                                            <th style="width: 75px;" class="text-center">Aktif</th>
                                            <th style="width: 110px;" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodySkills">
                                        <tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 3: UJI PENCARIAN RAG -->
                        <div class="tab-pane fade" id="tab-test" role="tabpanel">
                            <p class="text-muted small mb-3">
                                Gunakan alat ini untuk menguji potongan pengetahuan (chunks KBA) mana saja yang otomatis ditarik AI saat guru bertanya pada mode <b>Dinas</b> vs <b>Kemenag</b>.
                            </p>
                            <form id="formTestRag">
                                <div class="row">
                                    <div class="col-md-5 mb-2">
                                        <label class="small font-weight-bold">Contoh Pertanyaan / Instruksi Guru</label>
                                        <input type="text" class="form-control form-control-sm" id="ragQuery" placeholder="Contoh: Buatkan Modul Ajar KMA 1503/2025 KBC kelas X..." required>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label class="small font-weight-bold">Simulasi Jalur Lembaga</label>
                                        <select class="form-control form-control-sm" id="ragScope">
                                            <option value="kemenag" <?= $default_scope === 'kemenag' ? 'selected' : '' ?>>Kemenag / Madrasah (KBC)</option>
                                            <option value="dinas" <?= $default_scope === 'dinas' ? 'selected' : '' ?>>Dinas / Kemendikdasmen</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label class="small font-weight-bold">Skill Aktif (Opsional)</label>
                                        <select class="form-control form-control-sm" id="ragSkill">
                                            <option value="asisten_umum">Asisten Pendidikan Umum</option>
                                            <?php foreach ($skills as $sk): ?>
                                                <option value="<?= html_escape($sk->skill_code) ?>"><?= html_escape($sk->name) ?> (<?= html_escape($sk->scope) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-1 mb-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-sm btn-teal bg-teal btn-block font-weight-bold" id="btnRunTestRag">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <div class="mb-2">
                                <small class="text-muted">Contoh cepat:</small>
                                <button type="button" class="btn btn-xs btn-outline-primary mr-1 rag-sample-btn" data-scope="dinas" data-q="Apa perbedaan CP BSKAP 046/2025, Alur 058/2025, dan prinsip Deep Learning Permendikdasmen 1/2026?">Uji Dinas (BSKAP &amp; Permendikdasmen)</button>
                                <button type="button" class="btn btn-xs btn-outline-success mr-1 rag-sample-btn" data-scope="kemenag" data-q="Bagaimana penerapan Panca Cinta KMA 1503/2025 dan Kepdirjen 6077/2025 dalam Modul Ajar Madrasah?">Uji Kemenag (KMA 1503 &amp; 6077 KBC)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary rag-sample-btn" data-scope="dinas" data-q="KMA 1503/2025 Kurikulum Berbasis Cinta">Uji Isolasi (Tanya KBC di Mode Dinas)</button>
                            </div>

                            <div id="ragTestResult" class="mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL TAMBAH / EDIT DOKUMEN KBA -->
<div class="modal fade" id="modalDoc" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <form id="formDoc" enctype="multipart/form-data">
            <div class="modal-content">
                <div class="modal-header bg-teal text-white py-2">
                    <h5 class="modal-title font-weight-bold" id="modalDocTitle"><i class="fas fa-book mr-1"></i>Dokumen KBA Kanonik</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="docId" value="0">
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small font-weight-bold">Kode Unik KBA <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="doc_code" id="docCode" placeholder="MISAL: DINAS-CP-FISIKA-F" required>
                        </div>
                        <div class="col-md-8 mb-2">
                            <label class="small font-weight-bold">Judul Dokumen KBA <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="title" id="docTitle" placeholder="Judul regulasi / panduan / CP mapel" required>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Jalur Lembaga (Scope)</label>
                            <select class="form-control form-control-sm" name="scope" id="docScope">
                                <option value="dinas">Dinas (Kemendikdasmen)</option>
                                <option value="kemenag">Kemenag (Madrasah KBC)</option>
                                <option value="umum">Umum (Lintas Lembaga)</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Kategori</label>
                            <select class="form-control form-control-sm" name="category" id="docCategory">
                                <option value="regulasi">Regulasi</option>
                                <option value="kurikulum">Kurikulum</option>
                                <option value="pedagogi">Pedagogi</option>
                                <option value="asesmen">Asesmen</option>
                                <option value="cp_mapel">CP / Silabus Mapel</option>
                                <option value="profil_lembaga">Profil / SOP Lembaga</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Format Kanonik</label>
                            <select class="form-control form-control-sm" name="format" id="docFormat">
                                <option value="md">Markdown (.md)</option>
                                <option value="json">JSON (.json)</option>
                                <option value="yaml">YAML (.yaml)</option>
                                <option value="txt">Teks (.txt)</option>
                                <option value="docx">Word (.docx)</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Prioritas (1-10)</label>
                            <input type="number" class="form-control form-control-sm" name="priority" id="docPriority" min="1" max="10" value="8">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Status</label>
                            <select class="form-control form-control-sm" name="is_active" id="docActive">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="small font-weight-bold">Kata Kunci / Tags (pisahkan koma)</label>
                            <input type="text" class="form-control form-control-sm" name="tags" id="docTags" placeholder="bskap 046, capaian pembelajaran, fase e, fisika">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="small font-weight-bold">Upload File KBA (Opsional: <code>.md</code>, <code>.json</code>, <code>.yaml</code>, <code>.docx</code>, <code>.txt</code>)</label>
                            <input type="file" class="form-control-file form-control-sm" name="kba_file" id="docFile" accept=".md,.markdown,.json,.yaml,.yml,.txt,.docx">
                            <small class="text-muted">Jika file dipilih, isi &amp; format dokumen akan diekstrak otomatis saat disimpan.</small>
                        </div>
                        <div class="col-12 mt-1">
                            <label class="small font-weight-bold">Isi Dokumen Kanonik (Otomatis dipecah menjadi semantic chunks saat disimpan)</label>
                            <textarea class="form-control kba-editor-mono" name="content" id="docContent" rows="13" placeholder="Tulis atau tempel isi Markdown (gunakan heading ## untuk batas chunk), JSON terstruktur, atau YAML..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-teal bg-teal font-weight-bold" id="btnSaveDoc">
                        <i class="fas fa-save mr-1"></i>Simpan &amp; Indeks Chunks
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT SKILL -->
<div class="modal fade" id="modalSkill" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formSkill">
            <div class="modal-content">
                <div class="modal-header bg-teal text-white py-2">
                    <h5 class="modal-title font-weight-bold" id="modalSkillTitle"><i class="fas fa-magic mr-1"></i>Kelola Skill AI</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="skillId" value="0">
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small font-weight-bold">Kode Skill <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="skill_code" id="skillCode" placeholder="modul_ajar_mapel" required>
                        </div>
                        <div class="col-md-5 mb-2">
                            <label class="small font-weight-bold">Nama Skill <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="name" id="skillName" placeholder="Modul Ajar Deep Learning" required>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Label Singkat</label>
                            <input type="text" class="form-control form-control-sm" name="short_label" id="skillShort" placeholder="Modul Ajar">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Jalur Lembaga</label>
                            <select class="form-control form-control-sm" name="scope" id="skillScope">
                                <option value="umum">Umum (Dinas &amp; Kemenag)</option>
                                <option value="dinas">Khusus Dinas</option>
                                <option value="kemenag">Khusus Kemenag (KBC)</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Kategori</label>
                            <input type="text" class="form-control form-control-sm" name="category" id="skillCategory" value="pembelajaran">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Ikon FontAwesome</label>
                            <input type="text" class="form-control form-control-sm" name="icon" id="skillIcon" value="fas fa-robot">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="small font-weight-bold">Warna Badge</label>
                            <select class="form-control form-control-sm" name="color" id="skillColor">
                                <option value="teal">Teal</option>
                                <option value="primary">Primary (Biru)</option>
                                <option value="success">Success (Hijau)</option>
                                <option value="info">Info (Cyan)</option>
                                <option value="warning">Warning (Kuning)</option>
                                <option value="danger">Danger (Merah)</option>
                                <option value="purple">Purple (Ungu)</option>
                                <option value="secondary">Secondary (Abu)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="small font-weight-bold">Prioritas Kategori KBA (koma)</label>
                            <input type="text" class="form-control form-control-sm" name="knowledge_categories" id="skillKCats" value="regulasi,kurikulum,pedagogi,asesmen">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Temperature</label>
                            <input type="number" step="0.05" min="0" max="1.2" class="form-control form-control-sm" name="temperature" id="skillTemp" value="0.60">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Urutan</label>
                            <input type="number" class="form-control form-control-sm" name="sort_order" id="skillSort" value="50">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small font-weight-bold">Status</label>
                            <select class="form-control form-control-sm" name="is_active" id="skillActive">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12 mb-2">
                            <label class="small font-weight-bold">Deskripsi Singkat (tampil di kartu AI Chat)</label>
                            <input type="text" class="form-control form-control-sm" name="description" id="skillDesc" placeholder="Penjelasan singkat kegunaan skill bagi guru">
                        </div>
                        <div class="col-12 mb-2">
                            <label class="small font-weight-bold">Starter Prompt (otomatis terisi saat guru klik kartu Skill)</label>
                            <textarea class="form-control form-control-sm" name="starter_prompt" id="skillStarter" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="small font-weight-bold">Instruksi Sistem / SOP Skill <span class="text-danger">*</span></label>
                            <textarea class="form-control kba-editor-mono" name="system_prompt" id="skillPrompt" rows="8" required placeholder="Definisikan peran, struktur output wajib, dan kaidah pedagogi/regulasi yang harus diikuti AI..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-teal bg-teal font-weight-bold" id="btnSaveSkill">
                        <i class="fas fa-save mr-1"></i>Simpan Skill
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/app/js/ai_chat_common.js') ?>"></script>
<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';

    function csrfVal() {
        return GarudaAiChatHelper.getCookie('csrf_cookie') || CSRF_HASH;
    }

    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = csrfVal();
        return o;
    }

    function scopeBadge(scope) {
        if (scope === 'dinas') return '<span class="badge badge-primary kba-scope-badge">Dinas</span>';
        if (scope === 'kemenag') return '<span class="badge badge-success kba-scope-badge">Kemenag KBC</span>';
        return '<span class="badge badge-secondary kba-scope-badge">Umum</span>';
    }

    function loadDocs() {
        var sc = $('#filterDocScope').val() || '';
        $('#tbodyDocs').html('<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat...</td></tr>');
        $.getJSON(base_url + 'aiknowledge/list_docs' + (sc ? ('?scope=' + encodeURIComponent(sc)) : ''), function (res) {
            if (!res || !res.status) return;
            var docs = res.docs || [];
            if (!sc) {
                var cD = 0, cK = 0, cU = 0, totCh = 0;
                docs.forEach(function (d) {
                    totCh += parseInt(d.chunk_count || 0, 10);
                    if (d.scope === 'dinas') cD++;
                    else if (d.scope === 'kemenag') cK++;
                    else cU++;
                });
                $('#statDinas').html(cD + ' <small class="text-muted font-weight-normal">dok</small>');
                $('#statKemenag').html(cK + ' <small class="text-muted font-weight-normal">dok</small>');
                $('#statUmum').html(cU + ' <small class="text-muted font-weight-normal">dok / ' + totCh + ' chunks</small>');
            }

            if (!docs.length) {
                $('#tbodyDocs').html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen KBA untuk filter ini.</td></tr>');
                return;
            }
            var html = '';
            docs.forEach(function (d) {
                var builtin = parseInt(d.is_builtin, 10) === 1 ? ' <span class="badge badge-light border text-muted" style="font-size:0.65rem;">Bawaan</span>' : '';
                var checked = parseInt(d.is_active, 10) === 1 ? 'checked' : '';
                html += '<tr>' +
                    '<td><div class="kba-code-mono">' + GarudaAiChatHelper.escapeHtml(d.doc_code) + '</div>' +
                        '<small class="text-muted">Prioritas: ' + parseInt(d.priority || 5, 10) + '/10' + builtin + '</small></td>' +
                    '<td><div class="font-weight-bold" style="font-size:0.88rem;">' + GarudaAiChatHelper.escapeHtml(d.title) + '</div>' +
                        '<small class="text-muted">' + GarudaAiChatHelper.escapeHtml(d.category) + (d.tags ? ' &bull; ' + GarudaAiChatHelper.escapeHtml(d.tags) : '') + '</small></td>' +
                    '<td class="text-center">' + scopeBadge(d.scope) + '</td>' +
                    '<td class="text-center"><span class="badge badge-info text-uppercase">' + GarudaAiChatHelper.escapeHtml(d.format) + '</span></td>' +
                    '<td class="text-center"><span class="badge badge-light border">' + parseInt(d.chunk_count || 0, 10) + '</span></td>' +
                    '<td class="text-center">' +
                        '<div class="custom-control custom-switch">' +
                            '<input type="checkbox" class="custom-control-input toggle-doc-active" id="docSw' + d.id + '" data-id="' + d.id + '" ' + checked + '>' +
                            '<label class="custom-control-label" for="docSw' + d.id + '"></label>' +
                        '</div>' +
                    '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-xs btn-warning btn-edit-doc mr-1" data-id="' + d.id + '" title="Edit"><i class="fas fa-edit"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-danger btn-del-doc" data-id="' + d.id + '" data-code="' + GarudaAiChatHelper.escapeHtml(d.doc_code) + '" title="Hapus"><i class="far fa-trash-alt"></i></button>' +
                    '</td>' +
                '</tr>';
            });
            $('#tbodyDocs').html(html);
        });
    }

    function loadSkills() {
        var sc = $('#filterSkillScope').val() || '';
        $('#tbodySkills').html('<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat...</td></tr>');
        $.getJSON(base_url + 'aiknowledge/list_skills' + (sc ? ('?scope=' + encodeURIComponent(sc)) : ''), function (res) {
            if (!res || !res.status) return;
            var skills = res.skills || [];
            if (!sc) {
                $('#statSkills').html(skills.length + ' <small class="text-muted font-weight-normal">skill</small>');
            }
            if (!skills.length) {
                $('#tbodySkills').html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada skill untuk filter ini.</td></tr>');
                return;
            }
            var html = '';
            skills.forEach(function (sk) {
                var checked = parseInt(sk.is_active, 10) === 1 ? 'checked' : '';
                html += '<tr>' +
                    '<td><span class="badge badge-' + GarudaAiChatHelper.escapeHtml(sk.color || 'teal') + ' mr-1"><i class="' + GarudaAiChatHelper.escapeHtml(sk.icon || 'fas fa-robot') + '"></i></span>' +
                        '<code class="small">' + GarudaAiChatHelper.escapeHtml(sk.skill_code) + '</code></td>' +
                    '<td><div class="font-weight-bold" style="font-size:0.88rem;">' + GarudaAiChatHelper.escapeHtml(sk.name) + '</div>' +
                        '<small class="text-muted">' + GarudaAiChatHelper.escapeHtml(sk.description || '') + '</small></td>' +
                    '<td class="text-center">' + scopeBadge(sk.scope) + '</td>' +
                    '<td class="text-center"><small>' + GarudaAiChatHelper.escapeHtml(sk.category) + '</small></td>' +
                    '<td class="text-center"><code>' + parseFloat(sk.temperature || 0.65).toFixed(2) + '</code></td>' +
                    '<td class="text-center">' +
                        '<div class="custom-control custom-switch">' +
                            '<input type="checkbox" class="custom-control-input toggle-skill-active" id="skSw' + sk.id + '" data-id="' + sk.id + '" ' + checked + '>' +
                            '<label class="custom-control-label" for="skSw' + sk.id + '"></label>' +
                        '</div>' +
                    '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-xs btn-warning btn-edit-skill mr-1" data-id="' + sk.id + '" title="Edit"><i class="fas fa-edit"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-danger btn-del-skill" data-id="' + sk.id + '" data-name="' + GarudaAiChatHelper.escapeHtml(sk.name) + '" title="Hapus"><i class="far fa-trash-alt"></i></button>' +
                    '</td>' +
                '</tr>';
            });
            $('#tbodySkills').html(html);
        });
    }

    // Filter handlers
    $('#filterDocScope').on('change', loadDocs);
    $('#filterSkillScope').on('change', loadSkills);

    // Tambah KBA
    $('#btnAddDoc').on('click', function () {
        $('#formDoc')[0].reset();
        $('#docId').val(0);
        $('#docPriority').val(8);
        $('#docActive').val('1');
        $('#modalDocTitle').html('<i class="fas fa-plus mr-1"></i>Tambah / Upload Dokumen KBA');
        $('#modalDoc').modal('show');
    });

    // Edit KBA
    $(document).on('click', '.btn-edit-doc', function () {
        var id = $(this).data('id');
        $.getJSON(base_url + 'aiknowledge/get_doc/' + id, function (res) {
            if (!res || !res.status) return;
            var d = res.doc;
            $('#formDoc')[0].reset();
            $('#docId').val(d.id);
            $('#docCode').val(d.doc_code);
            $('#docTitle').val(d.title);
            $('#docScope').val(d.scope);
            $('#docCategory').val(d.category);
            $('#docFormat').val(d.format);
            $('#docPriority').val(d.priority);
            $('#docActive').val(String(d.is_active));
            $('#docTags').val(d.tags || '');
            $('#docContent').val(d.content || '');
            $('#modalDocTitle').html('<i class="fas fa-edit mr-1"></i>Edit KBA: ' + GarudaAiChatHelper.escapeHtml(d.doc_code));
            $('#modalDoc').modal('show');
        });
    });

    // Simpan KBA (FormData mendukung file upload .md/.json/.yaml/.docx/.txt)
    $('#formDoc').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.append(CSRF_NAME, csrfVal());
        $('#btnSaveDoc').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');
        $.ajax({
            url: base_url + 'aiknowledge/save_doc',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res && res.status) {
                    $('#modalDoc').modal('hide');
                    loadDocs();
                    swal.fire('Berhasil', res.message, 'success');
                } else {
                    swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan KBA.', 'error');
                }
            },
            error: function (xhr) {
                var msg = 'Terjadi kesalahan saat menyimpan KBA.';
                try { var j = JSON.parse(xhr.responseText); if (j.message) msg = j.message; } catch (ex) {}
                swal.fire('Gagal', msg, 'error');
            },
            complete: function () {
                $('#btnSaveDoc').prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan &amp; Indeks Chunks');
            }
        });
    });

    // Toggle & Hapus KBA
    $(document).on('change', '.toggle-doc-active', function () {
        var data = csrfObj();
        data.id = $(this).data('id');
        data.is_active = $(this).is(':checked') ? 1 : 0;
        $.post(base_url + 'aiknowledge/toggle_doc', data, null, 'json');
    });

    $(document).on('click', '.btn-del-doc', function () {
        var id = $(this).data('id');
        var code = $(this).data('code');
        swal.fire({
            title: 'Hapus KBA ' + code + '?',
            text: 'Dokumen beserta seluruh chunk indeksnya akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var data = csrfObj();
                data.id = id;
                $.post(base_url + 'aiknowledge/delete_doc', data, function (res) {
                    if (res && res.status) loadDocs();
                }, 'json');
            }
        });
    });

    // Tambah Skill
    $('#btnAddSkill').on('click', function () {
        $('#formSkill')[0].reset();
        $('#skillId').val(0);
        $('#skillTemp').val('0.60');
        $('#skillSort').val('50');
        $('#skillActive').val('1');
        $('#modalSkillTitle').html('<i class="fas fa-plus mr-1"></i>Tambah Skill Baru');
        $('#modalSkill').modal('show');
    });

    // Edit Skill
    $(document).on('click', '.btn-edit-skill', function () {
        var id = $(this).data('id');
        $.getJSON(base_url + 'aiknowledge/get_skill/' + id, function (res) {
            if (!res || !res.status) return;
            var s = res.skill;
            $('#skillId').val(s.id);
            $('#skillCode').val(s.skill_code);
            $('#skillName').val(s.name);
            $('#skillShort').val(s.short_label);
            $('#skillScope').val(s.scope);
            $('#skillCategory').val(s.category);
            $('#skillIcon').val(s.icon);
            $('#skillColor').val(s.color);
            $('#skillKCats').val(s.knowledge_categories || '');
            $('#skillTemp').val(s.temperature);
            $('#skillSort').val(s.sort_order);
            $('#skillActive').val(String(s.is_active));
            $('#skillDesc').val(s.description || '');
            $('#skillStarter').val(s.starter_prompt || '');
            $('#skillPrompt').val(s.system_prompt || '');
            $('#modalSkillTitle').html('<i class="fas fa-edit mr-1"></i>Edit Skill: ' + GarudaAiChatHelper.escapeHtml(s.name));
            $('#modalSkill').modal('show');
        });
    });

    // Simpan Skill
    $('#formSkill').on('submit', function (e) {
        e.preventDefault();
        var data = $(this).serialize() + '&' + encodeURIComponent(CSRF_NAME) + '=' + encodeURIComponent(csrfVal());
        $('#btnSaveSkill').prop('disabled', true);
        $.post(base_url + 'aiknowledge/save_skill', data, function (res) {
            if (res && res.status) {
                $('#modalSkill').modal('hide');
                loadSkills();
                swal.fire('Berhasil', res.message, 'success');
            } else {
                swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan skill.', 'error');
            }
        }, 'json').fail(function (xhr) {
            var msg = 'Gagal menyimpan skill.';
            try { var j = JSON.parse(xhr.responseText); if (j.message) msg = j.message; } catch (ex) {}
            swal.fire('Gagal', msg, 'error');
        }).always(function () {
            $('#btnSaveSkill').prop('disabled', false);
        });
    });

    // Toggle & Hapus Skill
    $(document).on('change', '.toggle-skill-active', function () {
        var data = csrfObj();
        data.id = $(this).data('id');
        data.is_active = $(this).is(':checked') ? 1 : 0;
        $.post(base_url + 'aiknowledge/toggle_skill', data, null, 'json');
    });

    $(document).on('click', '.btn-del-skill', function () {
        var id = $(this).data('id');
        var name = $(this).data('name');
        swal.fire({
            title: 'Hapus Skill "' + name + '"?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var data = csrfObj();
                data.id = id;
                $.post(base_url + 'aiknowledge/delete_skill', data, function (res) {
                    if (res && res.status) loadSkills();
                }, 'json');
            }
        });
    });

    // Sinkronkan Bawaan
    $('#btnResetBuiltin').on('click', function () {
        swal.fire({
            title: 'Sinkronkan KBA & Skills Bawaan?',
            text: '10 KBA kanonik (Dinas, Kemenag KBC, Umum) dan 10 Skills bawaan akan diperbarui. Dokumen KBA kustom buatan Anda tetap aman.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sinkronkan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                $.post(base_url + 'aiknowledge/reset_builtin', csrfObj(), function (res) {
                    if (res && res.status) {
                        loadDocs();
                        loadSkills();
                        swal.fire('Selesai', res.message, 'success');
                    }
                }, 'json');
            }
        });
    });

    // Uji Pencarian RAG
    $('.rag-sample-btn').on('click', function () {
        $('#ragScope').val($(this).data('scope'));
        $('#ragQuery').val($(this).data('q'));
        $('#formTestRag').trigger('submit');
    });

    $('#formTestRag').on('submit', function (e) {
        e.preventDefault();
        var data = csrfObj();
        data.query = $('#ragQuery').val().trim();
        data.scope = $('#ragScope').val();
        data.skill_code = $('#ragSkill').val();
        if (!data.query) return;

        $('#ragTestResult').html('<div class="text-muted small py-2"><i class="fas fa-spinner fa-spin mr-1"></i>Menjalankan pencarian hybrid RAG...</div>');
        $.post(base_url + 'aiknowledge/test_retrieval', data, function (res) {
            if (!res || !res.status) {
                $('#ragTestResult').html('<div class="alert alert-danger py-2">' + GarudaAiChatHelper.escapeHtml((res && res.message) || 'Gagal menguji RAG.') + '</div>');
                return;
            }
            var chunks = res.chunks || [];
            var srcs = res.sources || [];
            var headerHtml = '<div class="mb-2"><strong class="small">Mode Uji:</strong> ' + scopeBadge(res.scope) +
                ' &bull; <strong class="small">Sumber KBA Terpilih (' + srcs.length + '):</strong> ' +
                srcs.map(function (s) { return '<span class="badge badge-light border mr-1">' + GarudaAiChatHelper.escapeHtml(s.doc_code) + '</span>'; }).join('') +
            '</div>';

            if (!chunks.length) {
                $('#ragTestResult').html(headerHtml + '<div class="alert alert-warning py-2 small">Tidak ada chunk KBA yang cocok.</div>');
                return;
            }
            var cards = chunks.map(function (c, i) {
                return '<div class="card mb-2 kba-chunk-card scope-' + GarudaAiChatHelper.escapeHtml(c.scope) + '">' +
                    '<div class="card-body py-2 px-3">' +
                        '<div class="d-flex justify-content-between align-items-center flex-wrap mb-1">' +
                            '<div>' +
                                '<span class="badge badge-dark mr-1">#' + (i + 1) + '</span>' +
                                scopeBadge(c.scope) + ' ' +
                                '<span class="kba-code-mono ml-1">' + GarudaAiChatHelper.escapeHtml(c.doc_code) + '</span>' +
                                ' <span class="text-muted small">&mdash; ' + GarudaAiChatHelper.escapeHtml(c.chunk_title) + '</span>' +
                            '</div>' +
                            '<span class="badge badge-warning">Skor RAG: ' + parseFloat(c.rag_score || 0).toFixed(2) + '</span>' +
                        '</div>' +
                        '<div class="small text-dark" style="white-space: pre-wrap;">' + GarudaAiChatHelper.escapeHtml(c.preview) + '</div>' +
                    '</div>' +
                '</div>';
            }).join('');
            $('#ragTestResult').html(headerHtml + cards);
        }, 'json');
    });

    // Muat data awal
    loadDocs();
    loadSkills();
});
</script>
