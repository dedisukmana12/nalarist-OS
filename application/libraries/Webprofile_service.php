<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** School profile CMS: configuration, sections, articles, SEO and sitemap. */
class Webprofile_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Webprofile_model', 'webprofile'); }

    protected function safeUrl($value): string
    {
        $url = trim((string)$value);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return '';
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme === '') return strpos($url, '//') === 0 ? '' : $url;
        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $url : '';
    }

    protected function cleanHtml($value): string
    {
        $html = (string)$value;
        $dom = new DOMDocument();
        $previousErrors = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="nos-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);
        $root = $dom->getElementById('nos-root');
        if (!$root) return '';
        $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'div'];
        $allowedAttrs = [
            'a' => ['href', 'title'], 'img' => ['src', 'alt', 'title'],
            'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        ];
        $walk = null;
        $walk = static function ($node) use (&$walk, $allowedTags, $allowedAttrs): void {
            if (!($node instanceof DOMElement)) return;
            $tag = strtolower($node->tagName);
            if (!in_array($tag, $allowedTags, true)) { if ($node->parentNode) $node->parentNode->removeChild($node); return; }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                if (!in_array($name, $allowedAttrs[$tag] ?? [], true)) { $node->removeAttribute($attribute->name); continue; }
                if (in_array($name, ['href', 'src'], true)) {
                    $url = trim((string)$attribute->value);
                    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
                    $safe = $url !== '' && !preg_match('/[\x00-\x20\x7f]/', $url) && ($scheme === '' ? strpos($url, '//') !== 0 : in_array($scheme, ['http', 'https', 'mailto', 'tel'], true));
                    if (!$safe) $node->removeAttribute($attribute->name);
                }
            }
            foreach (iterator_to_array($node->childNodes) as $child) $walk($child);
        };
        $walk($root);
        $inner = '';
        foreach ($root->childNodes as $child) $inner .= $dom->saveHTML($child);
        return $inner;
    }

    public function overview($user): array
    {
        $this->auth->allowWebprofile($user);
        return ['config' => $this->ci->webprofile->getConfig(), 'sections' => $this->ci->webprofile->getSections(false), 'posts' => $this->ci->webprofile->getPosts(100, false)];
    }

    public function saveConfig($user, array $input): array
    {
        $this->auth->allowWebprofile($user);
        $urlFields = ['hero_cta_url', 'video_profil_url', 'gdrive_brochure_url', 'og_image_url', 'foto_kepala'];
        $colorFields = ['primary_color', 'secondary_color'];
        $textFields = ['site_title', 'tagline', 'about_text', 'sambutan_kepala', 'nama_kepala', 'hero_badge', 'hero_headline', 'hero_subheadline', 'hero_cta_text', 'banner_drive_urls', 'seo_keywords', 'seo_description'];
        $clean = [];
        foreach ($textFields as $field) if (array_key_exists($field, $input)) $clean[$field] = mb_substr(trim(strip_tags((string)$input[$field])), 0, $field === 'site_title' ? 255 : 2000);
        foreach ($urlFields as $field) if (array_key_exists($field, $input)) {
            $safe = $this->safeUrl($input[$field]);
            if (trim((string)$input[$field]) !== '' && $safe === '') throw new Operasional_exception('URL ' . $field . ' tidak aman.');
            $clean[$field] = mb_substr($safe, 0, 500);
        }
        foreach ($colorFields as $field) if (array_key_exists($field, $input)) {
            $color = trim((string)$input[$field]);
            if ($color !== '' && !preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) throw new Operasional_exception('Format warna ' . $field . ' tidak valid.');
            $clean[$field] = $color;
        }
        if (array_key_exists('custom_domain', $input)) {
            $domain = strtolower(trim((string)$input['custom_domain']));
            if ($domain !== '' && !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain)) throw new Operasional_exception('Custom domain tidak valid.');
            $clean['custom_domain'] = mb_substr($domain, 0, 150);
        }
        if (array_key_exists('is_active', $input)) $clean['is_active'] = (int)$input['is_active'] ? 1 : 0;
        $this->ci->webprofile->saveConfig($clean); return ['saved' => true, 'config' => $this->ci->webprofile->getConfig()];
    }

    public function saveSection($user, array $input): array
    {
        $this->auth->allowWebprofile($user); $title = trim(strip_tags((string)($input['title'] ?? '')));
        if ($title === '') throw new Operasional_exception('Judul section wajib diisi.');
        $id = $this->ci->webprofile->saveSection(array_merge($input, ['title' => $title])); return ['id' => $id];
    }

    public function deleteSection($user, int $id): array
    {
        $this->auth->allowWebprofile($user); $this->ci->db->where('section_id', $id)->delete('web_section_items'); $this->ci->webprofile->deleteSection($id); return ['deleted' => true];
    }

    public function saveSectionItem($user, array $input): array
    {
        $this->auth->allowWebprofile($user); $sectionId = (int)($input['section_id'] ?? 0); $title = trim(strip_tags((string)($input['title'] ?? '')));
        if ($sectionId <= 0 || $title === '') throw new Operasional_exception('Section dan judul item wajib diisi.');
        if (!$this->ci->db->get_where('web_sections', ['id' => $sectionId])->row()) throw new Operasional_exception('Section tidak ditemukan.', 404, 'NOT_FOUND');
        $input['content'] = $this->cleanHtml($input['content'] ?? '');
        foreach (['media_url', 'cta_url'] as $field) if (array_key_exists($field, $input)) {
            $safe = $this->safeUrl($input[$field]);
            if (trim((string)$input[$field]) !== '' && $safe === '') throw new Operasional_exception('URL ' . $field . ' tidak aman.');
            $input[$field] = $safe;
        }
        $id = $this->ci->webprofile->saveSectionItem(array_merge($input, ['section_id' => $sectionId, 'title' => $title])); return ['id' => $id];
    }

    public function deleteSectionItem($user, int $id): array
    {
        $this->auth->allowWebprofile($user); $this->ci->webprofile->deleteSectionItem($id); return ['deleted' => true];
    }

    public function savePost($user, array $input): array
    {
        $this->auth->allowWebprofile($user); $title = trim(strip_tags((string)($input['title'] ?? '')));
        if ($title === '') throw new Operasional_exception('Judul artikel wajib diisi.');
        $input['title'] = $title; $input['content'] = $this->cleanHtml($input['content'] ?? '');
        if (array_key_exists('cover_drive_url', $input)) {
            $safe = $this->safeUrl($input['cover_drive_url']);
            if (trim((string)$input['cover_drive_url']) !== '' && $safe === '') throw new Operasional_exception('URL cover tidak aman.');
            $input['cover_drive_url'] = $safe;
        }
        $id = $this->ci->webprofile->savePost($input); return ['id' => $id];
    }

    public function deletePost($user, int $id): array
    {
        $this->auth->allowWebprofile($user); $this->ci->webprofile->deletePost($id); return ['deleted' => true];
    }

    public function sitemap(): string
    {
        $base = rtrim(base_url(), '/');
        $posts = $this->ci->webprofile->getPosts(200, true);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $xml .= '<url><loc>' . htmlspecialchars($base, ENT_XML1) . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';
        foreach ($posts as $post) $xml .= '<url><loc>' . htmlspecialchars($base . '/portal/read/' . rawurlencode((string)$post->slug), ENT_XML1) . '</loc><lastmod>' . htmlspecialchars(date('c', strtotime((string)$post->updated_at)), ENT_XML1) . '</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>';
        return $xml . '</urlset>';
    }
}
