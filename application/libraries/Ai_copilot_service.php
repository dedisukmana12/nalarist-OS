<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';

/** Public-facing school website co-pilot using allowlisted institutional facts. */
class Ai_copilot_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ci->load->model('Webprofile_model', 'webprofile');
    }

    protected function publicContext(): array
    {
        $setting = $this->ci->dashboard->getSetting();
        $config = $this->ci->webprofile->getConfig();
        $extras = $this->ci->db->select('nama_ekstra')->limit(10)->get('master_ekstra')->result();
        return [
            'nama_sekolah' => $setting->sekolah ?? ($config->site_title ?? 'Satuan Pendidikan'),
            'jenjang' => $setting->jenjang ?? '',
            'satuan_pend' => $setting->satuan_pendidikan ?? 'Sekolah',
            'kepala_sekolah' => $setting->kepsek ?? ($config->nama_kepala ?? ''),
            'alamat' => trim((string)($setting->alamat ?? '')),
            'kota' => $setting->kota ?? '',
            'provinsi' => $setting->provinsi ?? '',
            'total_siswa' => (int)$this->ci->db->count_all('master_siswa'),
            'total_guru' => (int)$this->ci->db->count_all('master_guru'),
            'total_kelas' => (int)$this->ci->db->count_all('master_kelas'),
            'ekstrakurikuler' => implode(', ', array_map(static function ($row) { return (string)$row->nama_ekstra; }, $extras)),
            'program_khas' => trim((string)($config->tagline ?? '')),
        ];
    }

    protected function fallback(string $type, array $ctx, string $prompt): string
    {
        if ($type === 'sambutan_kepsek') {
            return "Assalamu’alaikum warahmatullahi wabarakatuh.\n\nSelamat datang di portal resmi {$ctx['nama_sekolah']}. Kami berkomitmen menyelenggarakan pendidikan yang bermutu, berkarakter, dan berdaya saing. Dengan dukungan {$ctx['total_guru']} tenaga pendidik serta berbagai program unggulan, kami mendampingi {$ctx['total_siswa']} peserta didik untuk mengembangkan potensi akademik dan kehidupan.\n\nMari bergandengan tangan membangun generasi yang berilmu, berakhlak, dan siap menghadapi masa depan.\n\nWassalamu’alaikum warahmatullahi wabarakatuh.";
        }
        if ($type === 'hero_headline') return "Headline: Wujudkan Generasi Unggul dan Berkarakter di {$ctx['nama_sekolah']}\nSub-headline: Pendidikan terpadu, lingkungan belajar yang inspiratif, dan pembinaan potensi setiap peserta didik.";
        if ($type === 'seo_meta') return "SEO Title: {$ctx['nama_sekolah']} — Portal Resmi dan Informasi Pendidikan\nMeta Description: Informasi resmi {$ctx['nama_sekolah']}, program pendidikan, kegiatan, dan layanan sekolah.\nFocus Keywords: {$ctx['nama_sekolah']}, sekolah {$ctx['kota']}, pendidikan, program unggulan";
        return "{$ctx['nama_sekolah']} berkomitmen menghadirkan pembelajaran yang bermakna dan berkarakter. Melalui kegiatan " . ($prompt !== '' ? $prompt : 'sekolah') . ", peserta didik didampingik untuk berkembang secara akademik, sosial, dan personal.";
    }

    public function generate($user, array $input): array
    {
        $this->auth->assertManager($user);
        $type = strtolower(trim((string)($input['type'] ?? 'artikel_berita')));
        if (!in_array($type, ['sambutan_kepsek', 'hero_headline', 'program_unggulan', 'seo_meta', 'artikel_berita'], true)) $type = 'artikel_berita';
        $prompt = trim(strip_tags((string)($input['prompt'] ?? '')));
        $ctx = $this->publicContext();
        $facts = "Nama: {$ctx['nama_sekolah']}\nJenjang: {$ctx['jenjang']}\nKepala: {$ctx['kepala_sekolah']}\nAlamat: {$ctx['alamat']}\nSiswa: {$ctx['total_siswa']}\nGuru: {$ctx['total_guru']}\nKelas: {$ctx['total_kelas']}\nEkstrakurikuler: {$ctx['ekstrakurikuler']}\nProgram: {$ctx['program_khas']}";
        $instructions = [
            'sambutan_kepsek' => 'Tulis sambutan resmi kepala sekolah, 2-3 paragraf, inspiratif dan santun.',
            'hero_headline' => 'Buat 3 opsi hero headline dan sub-headline yang persuasif untuk PPDB.',
            'program_unggulan' => 'Buat narasi program unggulan berdasarkan topik yang diberikan.',
            'seo_meta' => 'Buat SEO title, meta description, dan 5-8 focus keywords.',
            'artikel_berita' => 'Tulis artikel berita dengan judul, lead 5W+1H, dan penutup.',
        ];
        $system = "Anda co-pilot humas dan publikasi sekolah. Gunakan hanya fakta institusi publik berikut. Jangan mengarang nama, prestasi, atau program di luar data. Jangan pernah memuat data gaji, keuangan pribadi, atau konseling rahasia. Gunakan Bahasa Indonesia baku dan output siap pakai.\n\nDATA PUBLIK:\n{$facts}";
        $userPrompt = ($instructions[$type] ?? '') . ($prompt !== '' ? "\nTopik/catatan: {$prompt}" : '');
        $text = '';
        try {
            $result = $this->ci->ai_client->chatCompletion([['role' => 'user', 'content' => $userPrompt]], ['system_prompt' => $system, 'temperature' => 0.7, 'max_tokens' => 1200]);
            if (!empty($result['ok'])) $text = trim((string)($result['content'] ?? $result['reply'] ?? ''));
        } catch (Throwable $e) {
            if ($e instanceof Exception && (int)$e->getCode() === 402) throw new Ai_exception($e->getMessage(), 402, 'AI_QUOTA_EXCEEDED');
            log_message('error', 'AI copilot fallback: ' . $e->getMessage());
        }
        if ($text === '') $text = $this->fallback($type, $ctx, $prompt);
        return ['type' => $type, 'result' => $text, 'school' => $ctx['nama_sekolah'], 'context' => $ctx];
    }
}
