<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Webprofile_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getConfig()
    {
        $cfg = $this->db->get_where('web_profile_config', ['id' => 1])->row();
        if (!$cfg) {
            $default = [
                'id'             => 1,
                'is_active'      => 1,
                'site_title'     => 'Portal Resmi Sekolah / Madrasah',
                'tagline'        => 'Mewujudkan Generasi Unggul dan Berkarakter Mulia',
                'about_text'     => 'Lembaga pendidikan yang berkomitmen mengintegrasikan ilmu pengetahuan umum dan nilai luhur budi pekerti.',
                'hero_badge'     => 'Penerimaan Peserta Didik Baru (PPDB)',
                'hero_headline'  => 'Membuka Pintu Menuju Masa Depan Gemilang',
                'hero_cta_text'  => 'Informasi & Pendaftaran',
                'hero_cta_url'   => '#ppdb',
                'primary_color'  => '#059669',
            ];
            $this->db->insert('web_profile_config', $default);
            return $this->db->get_where('web_profile_config', ['id' => 1])->row();
        }
        return $cfg;
    }

    public function saveConfig($data)
    {
        $clean = [];
        $fields = [
            'is_active', 'site_title', 'tagline', 'about_text', 'sambutan_kepala',
            'nama_kepala', 'foto_kepala', 'hero_badge', 'hero_headline', 'hero_subheadline',
            'hero_cta_text', 'hero_cta_url', 'video_profil_url', 'gdrive_brochure_url',
            'banner_drive_urls', 'seo_keywords', 'seo_description', 'og_image_url',
            'primary_color', 'secondary_color', 'custom_domain'
        ];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $clean[$f] = $data[$f];
            }
        }
        if (!empty($clean)) {
            $exists = $this->db->get_where('web_profile_config', ['id' => 1])->num_rows();
            if ($exists > 0) {
                return $this->db->where('id', 1)->update('web_profile_config', $clean);
            } else {
                $clean['id'] = 1;
                return $this->db->insert('web_profile_config', $clean);
            }
        }
        return false;
    }

    public function getSections($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        $sections = $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('web_sections')->result();
        foreach ($sections as $s) {
            $s->items = $this->getSectionItems($s->id, $onlyActive);
        }
        return $sections;
    }

    public function getSectionItems($sectionId, $onlyActive = true)
    {
        $this->db->where('section_id', (int)$sectionId);
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('web_section_items')->result();
    }

    public function saveSection($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $payload = [
            'section_key'  => url_title(strtolower($data['title']), 'underscore', true),
            'title'        => trim((string)$data['title']),
            'subtitle'     => trim((string)($data['subtitle'] ?? '')),
            'badge'        => trim((string)($data['badge'] ?? '')),
            'section_type' => $data['section_type'] ?? 'signature_program',
            'sort_order'   => (int)($data['sort_order'] ?? 0),
            'is_active'    => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('web_sections', $payload);
            return $id;
        } else {
            $this->db->insert('web_sections', $payload);
            return $this->db->insert_id();
        }
    }

    public function deleteSection($id)
    {
        return $this->db->where('id', (int)$id)->delete('web_sections');
    }

    public function saveSectionItem($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $payload = [
            'section_id' => (int)$data['section_id'],
            'title'      => trim((string)$data['title']),
            'subtitle'   => trim((string)($data['subtitle'] ?? '')),
            'content'    => trim((string)($data['content'] ?? '')),
            'icon_class' => trim((string)($data['icon_class'] ?? 'fas fa-star')),
            'media_url'  => trim((string)($data['media_url'] ?? '')),
            'badge'      => trim((string)($data['badge'] ?? '')),
            'cta_text'   => trim((string)($data['cta_text'] ?? '')),
            'cta_url'    => trim((string)($data['cta_url'] ?? '')),
            'sort_order' => (int)($data['sort_order'] ?? 0),
            'is_active'  => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('web_section_items', $payload);
            return $id;
        } else {
            $this->db->insert('web_section_items', $payload);
            return $this->db->insert_id();
        }
    }

    public function deleteSectionItem($id)
    {
        return $this->db->where('id', (int)$id)->delete('web_section_items');
    }

    public function getPosts($limit = 10, $onlyPublished = true)
    {
        if ($onlyPublished) {
            $this->db->where('is_published', 1);
        }
        return $this->db->order_by('published_at', 'DESC')->order_by('id', 'DESC')->limit((int)$limit)->get('web_posts')->result();
    }

    public function getPostBySlug($slug)
    {
        $post = $this->db->get_where('web_posts', ['slug' => $slug])->row();
        if ($post) {
            $this->db->where('id', $post->id)->set('views', 'views+1', false)->update('web_posts');
        }
        return $post;
    }

    public function savePost($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $title = trim((string)$data['title']);
        $slug  = !empty($data['slug']) ? url_title(strtolower($data['slug']), '-', true) : url_title(strtolower($title), '-', true);
        
        $payload = [
            'title'           => $title,
            'slug'            => $slug,
            'category'        => trim((string)($data['category'] ?? 'Berita')),
            'summary'         => trim((string)($data['summary'] ?? '')),
            'content'         => $data['content'] ?? '',
            'cover_drive_url' => trim((string)($data['cover_drive_url'] ?? '')),
            'author_name'     => trim((string)($data['author_name'] ?? 'Humas Madrasah')),
            'seo_title'       => trim((string)($data['seo_title'] ?? $title)),
            'seo_description' => trim((string)($data['seo_description'] ?? '')),
            'seo_keywords'    => trim((string)($data['seo_keywords'] ?? '')),
            'is_published'    => isset($data['is_published']) ? (int)$data['is_published'] : 1,
            'published_at'    => !empty($data['published_at']) ? $data['published_at'] : date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('web_posts', $payload);
            return $id;
        } else {
            $this->db->insert('web_posts', $payload);
            return $this->db->insert_id();
        }
    }

    public function deletePost($id)
    {
        return $this->db->where('id', (int)$id)->delete('web_posts');
    }

    /**
     * Gather live operational context from NOS tables to feed AI Copilot
     */
    public function getInternalSchoolContext()
    {
        $setting = $this->db->get_where('setting', ['id_setting' => 1])->row();
        $totalSiswa = $this->db->count_all_results('master_siswa');
        $totalGuru  = $this->db->count_all_results('master_guru');
        $totalKelas = $this->db->count_all_results('master_kelas');
        $ekstras    = $this->db->limit(10)->get('master_ekstra')->result();
        $listEkstra = array_map(function($e) { return $e->nama_ekstra; }, $ekstras);

        $sections = $this->getSections(true);
        $programList = [];
        foreach ($sections as $s) {
            foreach ($s->items as $it) {
                $programList[] = $it->title . ($it->subtitle ? " ({$it->subtitle})" : "");
            }
        }

        return [
            'nama_sekolah'   => $setting->sekolah ?? 'MA Bojongjati',
            'jenjang'        => $setting->jenjang ?? 'MA/SMA/SMK',
            'satuan_pend'    => $setting->satuan_pendidikan ?? 'Madrasah Aliyah',
            'kepala_sekolah' => $setting->kepsek ?? 'Ahmad Mubarok, M.Pd.',
            'npsn'           => $setting->npsn ?? '-',
            'alamat'         => $setting->alamat ?? '',
            'kota'           => $setting->kota ?? '',
            'provinsi'       => $setting->provinsi ?? '',
            'total_siswa'    => $totalSiswa,
            'total_guru'     => $totalGuru,
            'total_kelas'    => $totalKelas,
            'ekstrakurikuler'=> implode(', ', $listEkstra),
            'program_khas'   => implode('; ', array_slice($programList, 0, 5)),
        ];
    }

    /**
     * Helper to transform Google Drive preview/share link to direct viewable stream URL
     */
    public function formatDriveUrl($url)
    {
        $url = trim((string)$url);
        if (empty($url)) return '';

        // Extract Google Drive File ID
        if (preg_match('/[-\w]{25,}/', $url, $matches)) {
            $fileId = $matches[0];
            // If it is a drive URL
            if (strpos($url, 'drive.google.com') !== false || strpos($url, 'docs.google.com') !== false) {
                return "https://lh3.googleusercontent.com/d/{$fileId}";
            }
        }
        return $url;
    }
}
