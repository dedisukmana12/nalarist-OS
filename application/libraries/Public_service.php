<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Public_exception.php';
require_once __DIR__ . '/Public_security.php';

/** Tenant-scoped public portal, PPDB, alumni community, and letter verification service. */
class Public_service
{
    protected $ci;
    protected $sec;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Public_security', null, 'public_security');
        $this->sec = $this->ci->public_security;
    }

    protected function dashboard()
    {
        if (!isset($this->ci->dashboard)) $this->ci->load->model('Dashboard_model', 'dashboard');
        return $this->ci->dashboard;
    }

    protected function webprofile()
    {
        if (!isset($this->ci->webprofile)) $this->ci->load->model('Webprofile_model', 'webprofile');
        return $this->ci->webprofile;
    }

    protected function ppdb()
    {
        if (!isset($this->ci->ppdb)) $this->ci->load->model('Ppdb_model', 'ppdb');
        return $this->ci->ppdb;
    }

    protected function alumni()
    {
        if (!isset($this->ci->alumni)) $this->ci->load->model('Alumni_model', 'alumni');
        return $this->ci->alumni;
    }

    protected function surat()
    {
        if (!isset($this->ci->surat)) $this->ci->load->model('Persuratan_model', 'surat');
        return $this->ci->surat;
    }

    protected function color($value, string $fallback): string
    {
        $value = trim((string)$value);
        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value) ? $value : $fallback;
    }

    protected function school(): array
    {
        $setting = $this->dashboard()->getSetting();
        $context = $this->webprofile()->getInternalSchoolContext();
        $address = implode(', ', array_filter(array_map(static function ($value) {
            return trim((string)$value);
        }, [$setting->alamat ?? '', $setting->kota ?? '', $setting->kabupaten ?? '', $setting->provinsi ?? ''])));
        return [
            'name' => (string)($setting->sekolah ?? $context['nama_sekolah'] ?? 'Portal Sekolah'),
            'tagline' => (string)($setting->tagline ?? ''),
            'address' => $address,
            'phone' => (string)($setting->no_hp ?? $setting->telepon ?? ''),
            'email' => (string)($setting->email ?? ''),
            'logo' => !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/favicon.png'),
            'headmaster' => (string)($setting->kepsek ?? $context['kepala_sekolah'] ?? ''),
        ];
    }

    protected function postProjection($post, bool $detail = false): array
    {
        $cover = $this->sec->safeUrl($post->cover_drive_url ?? '');
        if ($cover !== '') $cover = $this->webprofile()->formatDriveUrl($cover);
        $data = [
            'id' => (int)$post->id,
            'title' => (string)$post->title,
            'slug' => (string)$post->slug,
            'category' => (string)$post->category,
            'summary' => $this->sec->optionalText($post->summary ?? ($detail ? '' : strip_tags((string)($post->content ?? ''))), 500),
            'cover_url' => $cover,
            'author_name' => (string)($post->author_name ?? ''),
            'published_at' => (string)$post->published_at,
            'views' => (int)$post->views,
            'seo_title' => (string)($post->seo_title ?? ''),
            'seo_description' => (string)($post->seo_description ?? ''),
            'seo_keywords' => (string)($post->seo_keywords ?? ''),
        ];
        if ($detail) $data['content_html'] = $this->sec->cleanHtml($post->content ?? '');
        return $data;
    }

    public function portalOverview(): array
    {
        $cfg = $this->webprofile()->getConfig();
        $sections = $this->webprofile()->getSections(true);
        $posts = $this->webprofile()->getPosts(12, true);
        $sectionData = [];
        foreach ($sections as $section) {
            $items = [];
            foreach ($section->items as $item) {
                $items[] = [
                    'id' => (int)$item->id,
                    'title' => (string)$item->title,
                    'subtitle' => (string)($item->subtitle ?? ''),
                    'content_html' => $this->sec->cleanHtml($item->content ?? ''),
                    'icon_class' => (string)($item->icon_class ?? ''),
                    'media_url' => $this->sec->safeUrl($item->media_url ?? ''),
                    'badge' => (string)($item->badge ?? ''),
                    'cta_text' => (string)($item->cta_text ?? ''),
                    'cta_url' => $this->sec->safeUrl($item->cta_url ?? ''),
                    'sort_order' => (int)$item->sort_order,
                ];
            }
            $sectionData[] = [
                'id' => (int)$section->id,
                'title' => (string)$section->title,
                'subtitle' => (string)($section->subtitle ?? ''),
                'badge' => (string)($section->badge ?? ''),
                'section_type' => (string)$section->section_type,
                'sort_order' => (int)$section->sort_order,
                'items' => $items,
            ];
        }
        $gallery = [];
        $rawGallery = trim((string)($cfg->banner_drive_urls ?? ''));
        if ($rawGallery !== '') {
            $decoded = json_decode($rawGallery, true);
            $candidates = is_array($decoded) ? $decoded : preg_split('/[\r\n,]+/', $rawGallery);
            foreach ((array)$candidates as $candidate) {
                $url = $this->sec->safeUrl(is_string($candidate) ? $candidate : '');
                if ($url !== '') $gallery[] = $this->webprofile()->formatDriveUrl($url);
            }
        }
        return [
            'school' => $this->school(),
            'config' => [
                'site_title' => (string)$cfg->site_title,
                'tagline' => (string)($cfg->tagline ?? ''),
                'about_text' => (string)($cfg->about_text ?? ''),
                'sambutan_kepala' => (string)($cfg->sambutan_kepala ?? ''),
                'nama_kepala' => (string)($cfg->nama_kepala ?? ''),
                'foto_kepala' => $this->sec->safeUrl($cfg->foto_kepala ?? ''),
                'hero_badge' => (string)($cfg->hero_badge ?? ''),
                'hero_headline' => (string)($cfg->hero_headline ?? ''),
                'hero_subheadline' => (string)($cfg->hero_subheadline ?? ''),
                'hero_cta_text' => (string)($cfg->hero_cta_text ?? ''),
                'hero_cta_url' => $this->sec->safeUrl($cfg->hero_cta_url ?? ''),
                'video_profil_url' => $this->sec->safeUrl($cfg->video_profil_url ?? ''),
                'gdrive_brochure_url' => $this->sec->safeUrl($cfg->gdrive_brochure_url ?? ''),
                'primary_color' => $this->color($cfg->primary_color ?? '', '#059669'),
                'secondary_color' => $this->color($cfg->secondary_color ?? '', '#0f766e'),
                'seo_description' => (string)($cfg->seo_description ?? ''),
            ],
            'gallery' => $gallery,
            'sections' => $sectionData,
            'posts' => array_map(function ($post) { return $this->postProjection($post); }, $posts),
        ];
    }

    public function portalPost(string $slug): array
    {
        $slug = trim($slug);
        $post = $slug !== '' ? $this->webprofile()->getPostBySlug($slug) : null;
        if (!$post || (int)($post->is_published ?? 0) !== 1) {
            throw new Public_exception('Artikel tidak ditemukan atau belum diterbitkan.', 404, 'NOT_FOUND');
        }
        $recents = $this->webprofile()->getPosts(6, true);
        $recents = array_values(array_filter($recents, static function ($row) use ($post) { return (int)$row->id !== (int)$post->id; }));
        return [
            'school' => $this->school(),
            'post' => $this->postProjection($post, true),
            'recents' => array_map(function ($row) { return $this->postProjection($row); }, array_slice($recents, 0, 5)),
        ];
    }

    public function sitemap(): string
    {
        $base = rtrim(base_url(), '/');
        $posts = $this->webprofile()->getPosts(200, true);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $xml .= '<url><loc>' . htmlspecialchars($base . '/portal', ENT_XML1) . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';
        foreach ($posts as $post) {
            $xml .= '<url><loc>' . htmlspecialchars($base . '/portal/read/' . rawurlencode((string)$post->slug), ENT_XML1) . '</loc><lastmod>'
                . htmlspecialchars(date('c', strtotime((string)($post->updated_at ?: $post->published_at))), ENT_XML1)
                . '</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>';
        }
        return $xml . '</urlset>';
    }

    protected function ensurePpdbSchema(): void
    {
        // Schema DDL removed from hot paths (auth_pin VARCHAR(255) is managed via Tenant_migration_runner).
    }

    public function ppdbOverview(): array
    {
        $this->ensurePpdbSchema();
        $wave = $this->ppdb()->getActiveGelombang();
        $paths = $this->ppdb()->getAllJalur(true);
        $this->ci->load->model('Keuangan_model', 'keu');
        $methods = $this->ci->keu->getMetode(false);
        $methodData = [];
        foreach ($methods as $method) {
            if ((int)($method->aktif ?? 0) !== 1) continue;
            $methodData[] = [
                'id' => (int)$method->id,
                'kode' => (string)($method->kode ?? ''),
                'nama' => (string)($method->nama ?? ''),
                'tipe' => (string)($method->tipe ?? ''),
                'instruksi' => $this->sec->cleanHtml($method->instruksi ?? ''),
            ];
        }
        return [
            'school' => $this->school(),
            'gelombang' => $wave ? [
                'id' => (int)$wave->id,
                'nama' => (string)$wave->nama,
                'tgl_mulai' => (string)$wave->tgl_mulai,
                'tgl_selesai' => (string)$wave->tgl_selesai,
                'tgl_pengumuman' => $wave->tgl_pengumuman ? (string)$wave->tgl_pengumuman : null,
                'kuota' => (int)$wave->kuota,
                'biaya_daftar' => (float)$wave->biaya_daftar,
                'keterangan' => (string)($wave->keterangan ?? ''),
            ] : null,
            'jalur' => array_map(static function ($path) {
                return [
                    'id' => (int)$path->id,
                    'kode' => (string)$path->kode,
                    'nama' => (string)$path->nama,
                    'deskripsi' => (string)($path->deskripsi ?? ''),
                    'syarat_khusus' => (string)($path->syarat_khusus ?? ''),
                ];
            }, $paths),
            'metode_bayar' => $methodData,
        ];
    }

    protected function participant(int $id)
    {
        $row = $this->ci->db->select('p.*, g.nama AS nama_gelombang, g.tgl_pengumuman, j.nama AS nama_jalur')
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id=p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id=p.jalur_id', 'left')
            ->where('p.id', $id)
            ->get()->row();
        if (!$row) throw new Public_exception('Data peserta tidak ditemukan.', 404, 'NOT_FOUND');
        return $row;
    }

    protected function requirePpdbSession()
    {
        $auth = $this->ci->session->userdata('ppdb_public_auth');
        if (!is_array($auth) || (int)($auth['id'] ?? 0) <= 0) {
            throw new Public_exception('Silakan masuk menggunakan nomor peserta dan PIN.', 401, 'UNAUTHENTICATED');
        }
        return $this->participant((int)$auth['id']);
    }

    protected function verifyPin($stored, string $pin): bool
    {
        $stored = (string)$stored;
        if (strlen($stored) >= 60 && strpos($stored, '$2y$') === 0) return password_verify($pin, $stored);
        return hash_equals($stored, $pin);
    }

    public function ppdbRegister(array $input): array
    {
        $this->sec->assertHoneypot($input);
        $this->ensurePpdbSchema();
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'ppdb_register', $ip, 5, 3600);
        $waveId = $this->sec->intValue($input['gelombang_id'] ?? 0, 'Gelombang', 1);
        $pathId = $this->sec->intValue($input['jalur_id'] ?? 0, 'Jalur', 1);
        $today = date('Y-m-d');
        $path = $this->ci->db->get_where('ppdb_jalur', ['id' => $pathId, 'aktif' => 1])->row();
        if (!$path) throw new Public_exception('Jalur pendaftaran tidak aktif.');
        $nisn = preg_replace('/[^0-9]/', '', (string)($input['nisn'] ?? '')) ?? '';
        if (!preg_match('/^[0-9]{10}$/', $nisn)) throw new Public_exception('NISN harus 10 digit angka.');
        $nik = preg_replace('/[^0-9]/', '', (string)($input['nik'] ?? '')) ?? '';
        if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) throw new Public_exception('NIK harus 16 digit angka.');
        $birthDate = $this->sec->dateValue($input['tanggal_lahir'] ?? '', 'Tanggal lahir');
        if ($birthDate !== null && $birthDate > $today) throw new Public_exception('Tanggal lahir tidak valid.');

        $pin = (string)random_int(100000, 999999);
        $payload = [
            'gelombang_id' => $waveId,
            'jalur_id' => $pathId,
            'nisn' => $nisn,
            'nik' => $nik ?: null,
            'nama_lengkap' => $this->sec->text($input['nama_lengkap'] ?? '', 'Nama lengkap', 150),
            'jenis_kelamin' => $this->sec->enumValue($input['jenis_kelamin'] ?? 'L', ['L', 'P'], 'Jenis kelamin'),
            'tempat_lahir' => $this->sec->optionalText($input['tempat_lahir'] ?? '', 100),
            'tanggal_lahir' => $birthDate,
            'agama' => $this->sec->optionalText($input['agama'] ?? 'Islam', 20),
            'sekolah_asal' => $this->sec->optionalText($input['sekolah_asal'] ?? '', 120),
            'no_hp' => $this->sec->phone($input['no_hp'] ?? '', 'Nomor HP calon siswa'),
            'email' => $this->sec->email($input['email'] ?? ''),
            'alamat_lengkap' => $this->sec->optionalText($input['alamat_lengkap'] ?? '', 2000),
            'rt' => $this->sec->optionalText($input['rt'] ?? '', 5),
            'rw' => $this->sec->optionalText($input['rw'] ?? '', 5),
            'kelurahan' => $this->sec->optionalText($input['kelurahan'] ?? '', 100),
            'kecamatan' => $this->sec->optionalText($input['kecamatan'] ?? '', 100),
            'kabupaten' => $this->sec->optionalText($input['kabupaten'] ?? '', 100),
            'provinsi' => $this->sec->optionalText($input['provinsi'] ?? '', 100),
            'nama_ayah' => $this->sec->optionalText($input['nama_ayah'] ?? '', 150),
            'pekerjaan_ayah' => $this->sec->optionalText($input['pekerjaan_ayah'] ?? '', 100),
            'nohp_ayah' => $this->sec->optionalText($input['nohp_ayah'] ?? '', 20),
            'nama_ibu' => $this->sec->optionalText($input['nama_ibu'] ?? '', 150),
            'pekerjaan_ibu' => $this->sec->optionalText($input['pekerjaan_ibu'] ?? '', 100),
            'nohp_ibu' => $this->sec->optionalText($input['nohp_ibu'] ?? '', 20),
            'nama_wali' => $this->sec->optionalText($input['nama_wali'] ?? '', 150),
            'nohp_wali' => $this->sec->optionalText($input['nohp_wali'] ?? '', 20),
            'auth_pin' => password_hash($pin, PASSWORD_BCRYPT),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($this->ci->db->field_exists('wa_consent', 'ppdb_peserta')) {
            $consentRaw = $input['wa_consent'] ?? '1';
            $consent = in_array(strtolower(trim((string)$consentRaw)), ['1', 'true', 'yes', 'ya'], true) ? 1 : 0;
            $payload['wa_consent'] = $consent;
            $payload['wa_consent_at'] = $consent ? date('Y-m-d H:i:s') : null;
        }
        if ($this->ci->db->field_exists('referral_code', 'ppdb_peserta')) {
            $refCode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($input['referral_code'] ?? ''))) ?? '');
            if ($refCode !== '') {
                $payload['referral_code'] = mb_substr($refCode, 0, 30);
                if ($this->ci->db->table_exists('ppdb_referrers') && $this->ci->db->field_exists('referrer_id', 'ppdb_peserta')) {
                    $refRow = $this->ci->db->select('id')->get_where('ppdb_referrers', ['kode' => $payload['referral_code'], 'aktif' => 1])->row();
                    if ($refRow) $payload['referrer_id'] = (int)$refRow->id;
                }
            }
        }

        $id = 0;
        $noPeserta = '';
        $this->ci->db->trans_begin();
        try {
            $wave = $this->ci->db->query('SELECT * FROM `ppdb_gelombang` WHERE `id` = ? AND `aktif` = 1 LIMIT 1 FOR UPDATE', [$waveId])->row();
            if (!$wave || $wave->tgl_mulai > $today || $wave->tgl_selesai < $today) {
                throw new Public_exception('Gelombang pendaftaran tidak aktif.', 422, 'REGISTRATION_CLOSED');
            }
            $activeCount = (int)$this->ci->db->query(
                "SELECT COUNT(*) AS cnt FROM `ppdb_peserta` WHERE `gelombang_id` = ? AND `status_kelulusan` <> 'tidak_lulus'",
                [$waveId]
            )->row()->cnt;
            if ((int)$wave->kuota > 0 && $activeCount >= (int)$wave->kuota) {
                throw new Public_exception('Kuota gelombang pendaftaran sudah penuh.', 409, 'WAVE_QUOTA_FULL');
            }

            $dupNisn = $this->ci->db->select('id')
                ->from('ppdb_peserta')
                ->where('nisn', $nisn)
                ->group_start()
                    ->where('gelombang_id', $waveId)
                    ->or_where_in('status_kelulusan', ['proses', 'lulus', 'cadangan'])
                ->group_end()
                ->limit(1)
                ->get()->row();
            if ($dupNisn) {
                throw new Public_exception('NISN sudah terdaftar pada gelombang aktif atau masih dalam proses seleksi. Gunakan portal calon siswa untuk masuk.', 409, 'DUPLICATE_NISN');
            }

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = 'PPDB-' . date('y') . str_pad((string)$waveId, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                if (!$this->ci->db->get_where('ppdb_peserta', ['no_peserta' => $candidate])->row()) {
                    $noPeserta = $candidate;
                    break;
                }
            }
            if ($noPeserta === '') {
                throw new Public_exception('Nomor peserta gagal dibuat. Silakan coba lagi.', 500, 'REGISTRATION_FAILED');
            }

            $payload['no_peserta'] = $noPeserta;
            $payload['biaya_daftar'] = (float)$wave->biaya_daftar;
            $payload['status_bayar'] = (float)$wave->biaya_daftar <= 0 ? 'gratis' : 'belum_bayar';

            $this->ci->db->insert('ppdb_peserta', $payload);
            $id = (int)$this->ci->db->insert_id();
            if ($id <= 0 || $this->ci->db->trans_status() === false) {
                throw new Public_exception('Pendaftaran gagal disimpan.', 500, 'REGISTRATION_FAILED');
            }
            $this->ci->db->trans_commit();
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Public_exception) {
                throw $e;
            }
            log_message('error', 'Public_service::ppdbRegister failed: ' . $e->getMessage());
            throw new Public_exception('Pendaftaran gagal diproses.', 500, 'REGISTRATION_FAILED');
        }

        try {
            $this->ci->load->library('Parent_notification_service', null, 'parent_notif');
            $this->ci->parent_notif->dispatchAdmissionEvent('registration_success', $id, 0, ['dedupe_key' => 'reg']);
        } catch (\Throwable $e) {
            log_message('error', 'PPDB multi-channel registration_success trigger failed: ' . $e->getMessage());
        }
        $this->ci->session->set_userdata('ppdb_public_auth', ['id' => $id, 'no_peserta' => $noPeserta]);
        return ['no_peserta' => $noPeserta, 'auth_pin' => $pin, 'message' => 'Pendaftaran berhasil. Simpan nomor peserta dan PIN Anda.'];
    }

    public function ppdbLogin(array $input): array
    {
        $this->sec->assertHoneypot($input);
        $noPeserta = $this->sec->text($input['no_peserta'] ?? '', 'Nomor peserta', 40);
        $pin = $this->sec->text($input['auth_pin'] ?? '', 'PIN', 10);
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'ppdb_login', $ip . '|' . $noPeserta, 10, 900);
        $row = $this->ci->db->get_where('ppdb_peserta', ['no_peserta' => $noPeserta])->row();
        if (!$row || !$this->verifyPin($row->auth_pin, $pin)) {
            throw new Public_exception('Nomor peserta atau PIN tidak valid.', 401, 'INVALID_CREDENTIALS');
        }
        $this->ci->session->set_userdata('ppdb_public_auth', ['id' => (int)$row->id, 'no_peserta' => $row->no_peserta]);
        return ['message' => 'Berhasil masuk ke portal calon siswa.', 'no_peserta' => $row->no_peserta];
    }

    public function ppdbStatus(): array
    {
        $row = $this->requirePpdbSession();
        $files = $this->ci->db->select('id,jenis_berkas,nama_file,ukuran_kb,status_verifikasi,catatan,created_at')
            ->where('peserta_id', (int)$row->id)->order_by('id', 'DESC')->get('ppdb_berkas')->result();
        $fileData = array_map(static function ($file) {
            return [
                'id' => (int)$file->id,
                'jenis_berkas' => (string)$file->jenis_berkas,
                'nama_file' => (string)$file->nama_file,
                'ukuran_kb' => (int)$file->ukuran_kb,
                'status_verifikasi' => (string)$file->status_verifikasi,
                'catatan' => (string)($file->catatan ?? ''),
                'created_at' => (string)$file->created_at,
            ];
        }, $files);
        $tracking = null;
        try {
            $this->ci->load->library('Parent_notification_service', null, 'parent_notif');
            $tracking = $this->ci->parent_notif->buildAdmissionTracking((int)$row->id);
        } catch (\Throwable $e) {
            log_message('error', 'Public_service ppdbStatus tracking failed: ' . $e->getMessage());
        }
        return [
            'peserta_id' => (int)$row->id,
            'no_peserta' => (string)$row->no_peserta,
            'nama_lengkap' => (string)$row->nama_lengkap,
            'nisn_masked' => $this->sec->maskNik($row->nisn),
            'nik_masked' => $this->sec->maskNik($row->nik),
            'tanggal_lahir_masked' => $this->sec->maskDate($row->tanggal_lahir),
            'no_hp_masked' => $this->sec->maskPhone($row->no_hp),
            'email_masked' => $this->sec->maskEmail($row->email),
            'nama_gelombang' => (string)($row->nama_gelombang ?? ''),
            'nama_jalur' => (string)($row->nama_jalur ?? ''),
            'biaya_daftar' => (float)$row->biaya_daftar,
            'status_bayar' => (string)$row->status_bayar,
            'status_berkas' => (string)$row->status_berkas,
            'catatan_berkas' => (string)($row->catatan_berkas ?? ''),
            'status_kelulusan' => (string)$row->status_kelulusan,
            'status_daftar_ulang' => (string)($row->status_daftar_ulang ?? 'belum'),
            'nilai_tes' => $row->nilai_tes !== null ? (float)$row->nilai_tes : null,
            'catatan_seleksi' => (string)($row->catatan_seleksi ?? ''),
            'tgl_pengumuman' => $row->tgl_pengumuman ? (string)$row->tgl_pengumuman : null,
            'stage' => $tracking['stage'] ?? null,
            'stage_label' => $tracking['stage_label'] ?? null,
            'jadwal_seleksi' => $tracking['jadwal_seleksi'] ?? null,
            'batas_daftar_ulang' => $tracking['batas_daftar_ulang'] ?? null,
            'daftar_ulang_instructions' => $tracking['daftar_ulang_instructions'] ?? null,
            'kelas_diterima' => $tracking['kelas_diterima'] ?? null,
            'is_official_student' => $tracking['is_official_student'] ?? false,
            'timeline' => $tracking['timeline'] ?? [],
            'unread_notifications' => $tracking['unread_notifications'] ?? 0,
            'preferences' => $tracking['preferences'] ?? ['pref_whatsapp' => true, 'pref_push' => true, 'pref_in_app' => true],
            'berkas' => $fileData,
        ];
    }

    public function ppdbUploadDocument(array $input): array
    {
        $this->sec->assertHoneypot($input);
        $row = $this->requirePpdbSession();
        $type = $this->sec->enumValue($input['jenis_berkas'] ?? '', ['kartu_keluarga', 'akta_kelahiran', 'ijazah_skhun', 'rapor', 'pas_foto', 'sertifikat_prestasi', 'kip_pkh', 'lainnya'], 'Jenis berkas');
        $file = $this->sec->upload('file_berkas', 'ppdb/berkas', 4);
        unset($file['mime']);
        $this->ci->db->insert('ppdb_berkas', array_merge($file, [
            'peserta_id' => (int)$row->id,
            'jenis_berkas' => $type,
            'status_verifikasi' => 'menunggu',
            'created_at' => date('Y-m-d H:i:s'),
        ]));
        $fileId = (int)$this->ci->db->insert_id();
        $this->ci->db->where('id', (int)$row->id)->update('ppdb_peserta', ['status_berkas' => 'menunggu_verifikasi']);
        try {
            $this->ci->load->library('Parent_notification_service', null, 'parent_notif');
            $this->ci->parent_notif->dispatchAdmissionEvent('doc_verifying', (int)$row->id, 0, ['dedupe_key' => 'upload_' . $fileId]);
        } catch (\Throwable $e) {
            log_message('error', 'PPDB multi-channel doc_verifying trigger failed: ' . $e->getMessage());
        }
        return ['id' => $fileId, 'message' => 'Berkas berhasil diunggah dan menunggu verifikasi.'];
    }

    public function ppdbUploadPayment(array $input): array
    {
        $this->requirePpdbSession();
        $this->sec->assertHoneypot($input);
        $row = $this->requirePpdbSession();
        $methodId = (int)($input['metode_id'] ?? 0);
        if ($methodId > 0 && !$this->ci->db->get_where('keu_metode_bayar', ['id' => $methodId, 'aktif' => 1])->row()) {
            throw new Public_exception('Metode pembayaran tidak tersedia.');
        }
        $file = $this->sec->upload('bukti_bayar', 'ppdb/bukti', 3);
        $this->ci->db->where('id', (int)$row->id)->update('ppdb_peserta', [
            'status_bayar' => 'menunggu_verifikasi',
            'bukti_bayar' => $file['path_file'],
            'metode_bayar_id' => $methodId > 0 ? $methodId : null,
            'tgl_bayar' => date('Y-m-d H:i:s'),
        ]);
        return ['message' => 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi.'];
    }

    public function ppdbLogout(): array
    {
        $this->ci->session->unset_userdata('ppdb_public_auth');
        return ['message' => 'Anda telah keluar dari portal calon siswa.'];
    }

    protected function normalizeRefPhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim($raw)) ?? '';
        if (strpos($digits, '62') === 0) return '0' . substr($digits, 2);
        if (strpos($digits, '8') === 0) return '0' . $digits;
        return $digits;
    }

    public function ppdbReferralLogin(array $input): array
    {
        $this->sec->assertHoneypot($input);
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'ppdb_ref_login', $ip, 15, 900);

        if (!$this->ci->db->table_exists('ppdb_referrers')) {
            throw new Public_exception('Portal referral belum aktif.', 404, 'REFERRAL_NOT_READY');
        }
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($input['kode'] ?? ''))) ?? '');
        $phoneInput = $this->normalizeRefPhone((string)($input['no_hp'] ?? ''));
        if ($kode === '' || strlen($phoneInput) < 9) {
            throw new Public_exception('Kode referral dan nomor HP terdaftar wajib diisi.', 422, 'VALIDATION_ERROR');
        }

        $ref = $this->ci->db->get_where('ppdb_referrers', ['kode' => $kode])->row();
        if (!$ref || (int)$ref->aktif !== 1) {
            throw new Public_exception('Kode referral atau nomor HP tidak cocok.', 401, 'INVALID_CREDENTIALS');
        }
        $storedPhone = $this->normalizeRefPhone((string)($ref->no_hp ?? ''));
        if ($storedPhone === '' || !hash_equals($storedPhone, $phoneInput)) {
            throw new Public_exception('Kode referral atau nomor HP tidak cocok.', 401, 'INVALID_CREDENTIALS');
        }

        $this->ci->session->set_userdata('ppdb_referral_auth', ['referrer_id' => (int)$ref->id, 'kode' => (string)$ref->kode]);
        return ['referrer_id' => (int)$ref->id, 'kode' => (string)$ref->kode, 'nama' => (string)$ref->nama];
    }

    public function ppdbReferralDashboard(): array
    {
        $sess = $this->ci->session->userdata('ppdb_referral_auth');
        $refId = is_array($sess) ? (int)($sess['referrer_id'] ?? 0) : 0;
        if ($refId <= 0 || !$this->ci->db->table_exists('ppdb_referrers')) {
            throw new Public_exception('Silakan masuk menggunakan Kode Referral dan No. HP Anda.', 401, 'UNAUTHENTICATED');
        }
        $ref = $this->ci->db->get_where('ppdb_referrers', ['id' => $refId, 'aktif' => 1])->row();
        if (!$ref) {
            $this->ci->session->unset_userdata('ppdb_referral_auth');
            throw new Public_exception('Sesi referral sudah tidak aktif.', 401, 'UNAUTHENTICATED');
        }

        $rows = $this->ci->db->select('p.id, p.no_peserta, p.nama_lengkap, p.sekolah_asal, p.created_at, p.status_bayar, p.status_kelulusan, p.status_daftar_ulang, p.id_siswa_migrasi, p.komisi_status, g.nama AS nama_gelombang, j.nama AS nama_jalur')
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->where('p.referrer_id', $refId)
            ->order_by('p.id', 'DESC')
            ->limit(200)->get()->result();

        $totalDaftar = count($rows);
        $totalLulus = 0;
        $totalResmi = 0;
        $komisiPerSiswa = (float)$ref->komisi_nominal;
        $prospects = [];
        foreach ($rows as $r) {
            $isResmi = !empty($r->id_siswa_migrasi);
            if ($r->status_kelulusan === 'lulus') $totalLulus++;
            if ($isResmi) $totalResmi++;
            $prospects[] = [
                'id' => (int)$r->id,
                'no_peserta' => (string)$r->no_peserta,
                'nama_lengkap' => (string)$r->nama_lengkap,
                'sekolah_asal' => (string)($r->sekolah_asal ?? ''),
                'nama_gelombang' => (string)($r->nama_gelombang ?? ''),
                'nama_jalur' => (string)($r->nama_jalur ?? ''),
                'created_at' => (string)$r->created_at,
                'status_bayar' => (string)($r->status_bayar ?? ''),
                'status_kelulusan' => (string)($r->status_kelulusan ?? ''),
                'status_daftar_ulang' => (string)($r->status_daftar_ulang ?? ''),
                'is_resmi' => $isResmi,
                'komisi_status' => (string)($r->komisi_status ?? 'belum'),
            ];
        }

        return [
            'school' => $this->school(),
            'referrer' => [
                'id' => (int)$ref->id,
                'kode' => (string)$ref->kode,
                'nama' => (string)$ref->nama,
                'tipe' => (string)$ref->tipe,
                'komisi_nominal' => $komisiPerSiswa,
            ],
            'summary' => [
                'total_daftar' => $totalDaftar,
                'total_lulus' => $totalLulus,
                'total_resmi' => $totalResmi,
                'estimasi_komisi' => $totalResmi * $komisiPerSiswa,
            ],
            'prospects' => $prospects,
        ];
    }

    public function ppdbReferralLogout(): array
    {
        $this->ci->session->unset_userdata('ppdb_referral_auth');
        return ['message' => 'Anda telah keluar dari portal affiliate PPDB.'];
    }

    protected function ensureAlumniSchema(): void
    {
        $otpColumn = $this->ci->db->query("SHOW COLUMNS FROM alumni_otp LIKE 'otp_code'")->row();
        if ($otpColumn && stripos((string)$otpColumn->Type, 'varchar(128)') === false) {
            $this->ci->db->query('ALTER TABLE alumni_otp MODIFY otp_code VARCHAR(128) NOT NULL');
        }
        foreach (['alumni_forum_post', 'alumni_forum_komentar'] as $table) {
            if (!$this->ci->db->field_exists('status', $table)) {
                $this->ci->db->query("ALTER TABLE `$table` ADD `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER `id`");
            }
        }
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS alumni_forum_likes (
            id_post INT UNSIGNED NOT NULL,
            id_alumni INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_post,id_alumni),
            KEY idx_alumni_forum_likes_alumni (id_alumni)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function alumniProfileProjection($row, bool $own = false): array
    {
        $data = [
            'id' => $own ? (int)$row->id : null,
            'nama_lengkap' => (string)$row->nama_lengkap,
            'tahun_lulus' => (string)$row->tahun_lulus,
            'status_kegiatan' => (string)($row->status_kegiatan ?? ''),
            'instansi_kampus' => (string)($row->instansi_kampus ?? ''),
            'jabatan_jurusan' => (string)($row->jabatan_jurusan ?? ''),
            'kota_domisili' => (string)($row->kota_domisili ?? ''),
            'negara_domisili' => (string)($row->negara_domisili ?? ''),
            'foto_profil_url' => $this->sec->safeUrl($row->foto_profil_gdrive ?? ''),
            'link_linkedin' => $this->sec->safeUrl($row->link_linkedin ?? ''),
            'bio_singkat' => $this->sec->optionalText($row->bio_singkat ?? '', 1000),
            'is_verified' => (int)($row->is_verified ?? 0),
        ];
        if ($own) $data['no_hp_masked'] = $this->sec->maskPhone($row->no_hp);
        return $data;
    }

    public function alumniOverview(string $search = '', string $year = ''): array
    {
        $this->ensureAlumniSchema();
        $search = $this->sec->optionalText($search, 100);
        $year = $this->sec->optionalText($year, 4);
        $query = $this->ci->db->select('id,nama_lengkap,tahun_lulus,status_kegiatan,instansi_kampus,jabatan_jurusan,kota_domisili,negara_domisili,foto_profil_gdrive,link_linkedin,bio_singkat,is_verified,no_hp')
            ->where('is_active', 1);
        if ($year !== '') $query->where('tahun_lulus', $year);
        if ($search !== '') {
            $query->group_start()->like('nama_lengkap', $search)->or_like('instansi_kampus', $search)->or_like('kota_domisili', $search)->group_end();
        }
        $directory = $query->order_by('tahun_lulus', 'DESC')->order_by('nama_lengkap', 'ASC')->limit(100)->get('alumni_profil')->result();
        $organisations = $this->alumni()->getOrganisasiList();
        $orgData = [];
        foreach ($organisations as $org) {
            $people = $this->ci->db->select('id,nama_pejabat,jabatan,departemen,urutan')->where('id_organisasi', (int)$org->id)
                ->order_by('urutan', 'ASC')->order_by('id', 'ASC')->get('alumni_pengurus')->result();
            $orgData[] = [
                'id' => (int)$org->id,
                'level_organisasi' => (string)$org->level_organisasi,
                'tahun_angkatan' => (string)($org->tahun_angkatan ?? ''),
                'nama_organisasi' => (string)$org->nama_organisasi,
                'periode_bakti' => (string)$org->periode_bakti,
                'visi_misi' => (string)($org->visi_misi ?? ''),
                'kontak_resmi' => (string)($org->kontak_resmi ?? ''),
                'is_aktif' => (int)$org->is_aktif,
                'pengurus' => $people,
            ];
        }
        $reunions = $this->alumni()->getReuniList(20);
        $reunionData = array_map(function ($event) {
            return [
                'id' => (int)$event->id,
                'judul_reuni' => (string)$event->judul_reuni,
                'skala' => (string)$event->skala,
                'target_angkatan' => (string)$event->target_angkatan,
                'tanggal_acara' => (string)$event->tanggal_acara,
                'waktu_acara' => (string)$event->waktu_acara,
                'lokasi_tempat' => (string)$event->lokasi_tempat,
                'link_maps' => $this->sec->safeUrl($event->link_maps ?? ''),
                'biaya_kontribusi' => (int)$event->biaya_kontribusi,
                'deskripsi_acara' => (string)($event->deskripsi_acara ?? ''),
                'status_acara' => (string)$event->status_acara,
            ];
        }, $reunions);
        $posts = $this->ci->db->where('status', 'approved')->order_by('created_at', 'DESC')->limit(30)->get('alumni_forum_post')->result();
        $forum = [];
        foreach ($posts as $post) {
            $comments = $this->ci->db->select('id,nama_komentator,tahun_angkatan,isi_komentar,created_at')
                ->where('id_post', (int)$post->id)->where('status', 'approved')->order_by('created_at', 'ASC')->limit(100)->get('alumni_forum_komentar')->result();
            $forum[] = [
                'id' => (int)$post->id,
                'nama_penulis' => (string)$post->nama_penulis,
                'tahun_angkatan' => (string)$post->tahun_angkatan,
                'kategori' => (string)$post->kategori,
                'judul' => (string)$post->judul,
                'isi_konten' => (string)$post->isi_konten,
                'link_lampiran' => $this->sec->safeUrl($post->link_lampiran_gdrive ?? ''),
                'total_suka' => (int)$post->total_suka,
                'created_at' => (string)$post->created_at,
                'komentar' => $comments,
            ];
        }
        $years = $this->ci->db->select('tahun_lulus')->where('is_active', 1)->group_by('tahun_lulus')->order_by('tahun_lulus', 'DESC')->get('alumni_profil')->result();
        $auth = $this->ci->session->userdata('alumni_public_auth');
        $profile = null;
        if (is_array($auth) && (int)($auth['id'] ?? 0) > 0) {
            $row = $this->ci->db->get_where('alumni_profil', ['id' => (int)$auth['id'], 'is_active' => 1])->row();
            if ($row) $profile = $this->alumniProfileProjection($row, true);
        }
        return [
            'school' => $this->school(),
            'stats' => $this->alumni()->getAlumniStats(),
            'directory' => array_map(function ($row) { return $this->alumniProfileProjection($row); }, $directory),
            'years' => array_map(static function ($row) { return (string)$row->tahun_lulus; }, $years),
            'organisations' => $orgData,
            'reunions' => $reunionData,
            'forum' => $forum,
            'profile' => $profile,
        ];
    }

    public function alumniRequestOtp(array $input): array
    {
        $this->alumni();
        $this->ensureAlumniSchema();
        $this->sec->assertHoneypot($input);
        $phone = $this->sec->phone($input['no_hp'] ?? '');
        $name = $this->sec->optionalText($input['nama'] ?? '', 150);
        $year = $this->sec->optionalText($input['tahun_lulus'] ?? '', 4);
        if ($year !== '' && !preg_match('/^[0-9]{4}$/', $year)) throw new Public_exception('Tahun lulus tidak valid.');
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_otp_ip', $ip, 8, 900);
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_otp_phone', $phone, 3, 900);
        $otp = (string)random_int(100000, 999999);
        $this->ci->db->insert('alumni_otp', [
            'no_hp' => $phone,
            'otp_code' => hash('sha256', $otp),
            'expired_at' => date('Y-m-d H:i:s', time() + 300),
            'is_used' => 0,
        ]);
        $this->ci->load->library('WhatsappGateway', null, 'wa_gateway');
        $message = "Kode verifikasi Portal Alumni Anda: *{$otp}*. Berlaku 5 menit. Jangan berikan kode ini kepada siapa pun.";
        $sent = $this->ci->wa_gateway->sendDirect($phone, $message);
        return [
            'message' => 'Kode OTP telah dikirim ke nomor WhatsApp terdaftar.',
            'phone_masked' => $this->sec->maskPhone($phone),
            'delivery' => !empty($sent['ok']) ? 'whatsapp' : 'queued',
            'expires_in' => 300,
        ];
    }

    public function alumniVerifyOtp(array $input): array
    {
        $this->alumni();
        $this->ensureAlumniSchema();
        $this->sec->assertHoneypot($input);
        $phone = $this->sec->phone($input['no_hp'] ?? '');
        $otp = preg_replace('/[^0-9]/', '', (string)($input['otp_code'] ?? '')) ?? '';
        if (!preg_match('/^[0-9]{6}$/', $otp)) throw new Public_exception('Kode OTP harus 6 digit.');
        $name = $this->sec->text($input['nama'] ?? '', 'Nama lengkap', 150, false);
        $year = $this->sec->optionalText($input['tahun_lulus'] ?? '', 4);
        if ($year !== '' && !preg_match('/^[0-9]{4}$/', $year)) throw new Public_exception('Tahun lulus tidak valid.');
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_verify_ip', $ip, 12, 900);
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_verify_phone', $phone, 8, 900);
        $rows = $this->ci->db->where('no_hp', $phone)->where('is_used', 0)->where('expired_at >=', date('Y-m-d H:i:s'))
            ->order_by('id', 'DESC')->limit(10)->get('alumni_otp')->result();
        $matched = null;
        foreach ($rows as $row) {
            $stored = (string)$row->otp_code;
            if (hash_equals($stored, hash('sha256', $otp)) || hash_equals($stored, $otp)) { $matched = $row; break; }
        }
        if (!$matched) throw new Public_exception('Kode OTP salah atau telah kedaluwarsa.', 401, 'INVALID_OTP');
        $profile = $this->ci->db->get_where('alumni_profil', ['no_hp' => $phone])->row();
        if ($profile && (int)$profile->is_active === 0) throw new Public_exception('Akun alumni ditangguhkan. Hubungi pengurus.', 403, 'ACCOUNT_BLOCKED');
        if (!$profile) {
            if ($name === '' || $year === '') throw new Public_exception('Nama lengkap dan tahun lulus wajib diisi untuk pendaftaran alumni baru.');
            $this->ci->db->insert('alumni_profil', [
                'nama_lengkap' => $name,
                'no_hp' => $phone,
                'tahun_lulus' => $year,
                'status_kegiatan' => 'lainnya',
                'is_verified' => 1,
                'is_active' => 1,
            ]);
            $profile = $this->ci->db->get_where('alumni_profil', ['id' => (int)$this->ci->db->insert_id()])->row();
        }
        $this->ci->db->where('id', (int)$matched->id)->update('alumni_otp', ['is_used' => 1]);
        $this->ci->session->set_userdata('alumni_public_auth', ['id' => (int)$profile->id]);
        return ['message' => 'Verifikasi berhasil. Selamat datang di komunitas alumni.', 'profile' => $this->alumniProfileProjection($profile, true)];
    }

    protected function requireAlumniSession()
    {
        $auth = $this->ci->session->userdata('alumni_public_auth');
        if (!is_array($auth) || (int)($auth['id'] ?? 0) <= 0) {
            throw new Public_exception('Silakan masuk melalui verifikasi OTP alumni.', 401, 'UNAUTHENTICATED');
        }
        $profile = $this->ci->db->get_where('alumni_profil', ['id' => (int)$auth['id'], 'is_active' => 1])->row();
        if (!$profile) throw new Public_exception('Sesi alumni tidak valid. Silakan masuk kembali.', 401, 'UNAUTHENTICATED');
        return $profile;
    }

    public function alumniLogout(): array
    {
        $this->ci->session->unset_userdata('alumni_public_auth');
        return ['message' => 'Anda telah keluar dari portal alumni.'];
    }

    public function alumniRsvp(array $input): array
    {
        $this->sec->assertHoneypot($input);
        $eventId = $this->sec->intValue($input['id_reuni'] ?? 0, 'Reuni', 1);
        $event = $this->ci->db->get_where('alumni_reuni', ['id' => $eventId])->row();
        if (!$event || $event->status_acara === 'selesai') throw new Public_exception('Reuni tidak ditemukan atau sudah ditutup.', 404, 'NOT_FOUND');
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_rsvp', $ip, 10, 3600);
        $profile = null;
        $auth = $this->ci->session->userdata('alumni_public_auth');
        if (is_array($auth) && (int)($auth['id'] ?? 0) > 0) $profile = $this->ci->db->get_where('alumni_profil', ['id' => (int)$auth['id'], 'is_active' => 1])->row();
        $payload = [
            'id_reuni' => $eventId,
            'id_alumni' => $profile ? (int)$profile->id : null,
            'nama_peserta' => $this->sec->text($input['nama_peserta'] ?? '', 'Nama peserta', 150),
            'tahun_angkatan' => $this->sec->optionalText($input['tahun_angkatan'] ?? 'Umum', 10),
            'no_hp' => $this->sec->phone($input['no_hp'] ?? ''),
            'status_kehadiran' => $this->sec->enumValue($input['status_kehadiran'] ?? 'hadir', ['hadir', 'tidak_hadir', 'ragu'], 'Status kehadiran'),
            'jumlah_orang' => $this->sec->intValue($input['jumlah_orang'] ?? 1, 'Jumlah orang', 1, 10),
            'pesan_kesan' => $this->sec->optionalText($input['pesan_kesan'] ?? '', 1000),
        ];
        $this->ci->db->insert('alumni_reuni_rsvp', $payload);
        return ['id' => (int)$this->ci->db->insert_id(), 'message' => 'Konfirmasi kehadiran berhasil dicatat.'];
    }

    public function alumniCreatePost(array $input): array
    {
        $profile = $this->requireAlumniSession();
        $this->sec->assertHoneypot($input);
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_post', $ip . '|' . $profile->id, 5, 3600);
        $payload = [
            'id_alumni' => (int)$profile->id,
            'nama_penulis' => (string)$profile->nama_lengkap,
            'tahun_angkatan' => (string)$profile->tahun_lulus,
            'kategori' => $this->sec->enumValue($input['kategori'] ?? 'kabar_alumni', ['loker_karir', 'kabar_alumni', 'diskusi_santai', 'baksos_donasi'], 'Kategori'),
            'judul' => $this->sec->text($input['judul'] ?? '', 'Judul', 255),
            'isi_konten' => $this->sec->text($input['isi_konten'] ?? '', 'Isi postingan', 5000),
            'link_lampiran_gdrive' => $this->sec->safeUrl($input['link_lampiran_gdrive'] ?? ''),
            'kontak_wa_peluang' => null,
            'total_suka' => 0,
            'status' => 'pending',
        ];
        $this->ci->db->insert('alumni_forum_post', $payload);
        return ['id' => (int)$this->ci->db->insert_id(), 'message' => 'Postingan diterima dan menunggu moderasi pengurus.'];
    }

    public function alumniCreateComment(array $input): array
    {
        $profile = $this->requireAlumniSession();
        $this->sec->assertHoneypot($input);
        $postId = $this->sec->intValue($input['id_post'] ?? 0, 'Postingan', 1);
        $post = $this->ci->db->get_where('alumni_forum_post', ['id' => $postId, 'status' => 'approved'])->row();
        if (!$post) throw new Public_exception('Postingan tidak ditemukan.', 404, 'NOT_FOUND');
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->ci->db, 'public_rate_limit', 'alumni_comment', $ip . '|' . $profile->id, 12, 3600);
        $this->ci->db->insert('alumni_forum_komentar', [
            'id_post' => $postId,
            'id_alumni' => (int)$profile->id,
            'nama_komentator' => (string)$profile->nama_lengkap,
            'tahun_angkatan' => (string)$profile->tahun_lulus,
            'isi_komentar' => $this->sec->text($input['isi_komentar'] ?? '', 'Komentar', 2000),
            'status' => 'pending',
        ]);
        return ['id' => (int)$this->ci->db->insert_id(), 'message' => 'Komentar diterima dan menunggu moderasi pengurus.'];
    }

    public function alumniLikePost(array $input): array
    {
        $profile = $this->requireAlumniSession();
        $this->ensureAlumniSchema();
        $postId = $this->sec->intValue($input['id_post'] ?? 0, 'Postingan', 1);
        $post = $this->ci->db->get_where('alumni_forum_post', ['id' => $postId, 'status' => 'approved'])->row();
        if (!$post) throw new Public_exception('Postingan tidak ditemukan.', 404, 'NOT_FOUND');
        $db =& $this->ci->db;
        if (!$db->trans_begin()) throw new Public_exception('Transaksi like tidak dapat dimulai.', 500, 'LIKE_FAILED');
        try {
            if (!$db->query('INSERT IGNORE INTO alumni_forum_likes (id_post,id_alumni) VALUES (?,?)', [$postId,(int)$profile->id])) {
                throw new Public_exception('Like postingan gagal disimpan.', 500, 'LIKE_FAILED');
            }
            $isNewLike = $db->affected_rows() === 1;
            if ($isNewLike) $db->set('total_suka', 'total_suka+1', false)->where('id', $postId)->update('alumni_forum_post');
            $total = (int)$db->select('total_suka')->where('id', $postId)->get('alumni_forum_post')->row()->total_suka;
            if (!$db->trans_status() || !$db->trans_commit()) throw new Public_exception('Like postingan gagal disimpan.', 500, 'LIKE_FAILED');
            return ['total_suka' => $total, 'idempotent' => !$isNewLike];
        } catch (Throwable $e) {
            $db->trans_rollback();
            throw $e;
        }
    }

    public function verifySurat(string $token): array
    {
        $token = preg_replace('/[^a-f0-9]/i', '', (string)$token) ?? '';
        $row = $token !== '' ? $this->surat()->getSuratByToken($token) : null;
        $school = $this->school();
        if (!$row) {
            return ['valid' => false, 'message' => 'Token verifikasi tidak terdaftar atau tidak valid.', 'school' => ['name' => $school['name']]];
        }
        return [
            'valid' => true,
            'nomor_surat' => (string)$row->nomor_surat,
            'perihal' => (string)$row->perihal,
            'tanggal_surat' => (string)$row->tanggal_surat,
            'pengirim_tujuan' => (string)$row->pengirim_tujuan,
            'jenis' => (string)$row->jenis,
            'status' => (string)$row->status,
            'penandatangan' => $school['headmaster'],
            'sekolah' => $school['name'],
            'verify_token' => (string)$row->verify_token,
        ];
    }
}
