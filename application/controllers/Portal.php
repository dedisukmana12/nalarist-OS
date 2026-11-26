<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Portal extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Webprofile_model', 'webprofile');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    public function index()
    {
        $cfg      = $this->webprofile->getConfig();
        $sections = $this->webprofile->getSections(true);
        $posts    = $this->webprofile->getPosts(6, true);
        $context  = $this->webprofile->getInternalSchoolContext();
        $setting  = $this->dashboard->getSetting();

        $data = [
            'cfg'        => $cfg,
            'sections'   => $sections,
            'posts'      => $posts,
            'school_ctx' => $context,
            'setting'    => $setting,
        ];

        $this->load->view('portal/index', $data);
    }

    public function read($slug = '')
    {
        $slug = trim((string)$slug);
        if (empty($slug)) {
            redirect('portal');
        }

        $post = $this->webprofile->getPostBySlug($slug);
        if (!$post) {
            show_404();
        }

        $cfg      = $this->webprofile->getConfig();
        $context  = $this->webprofile->getInternalSchoolContext();
        $setting  = $this->dashboard->getSetting();
        $recents  = $this->webprofile->getPosts(5, true);

        $data = [
            'post'       => $post,
            'cfg'        => $cfg,
            'recents'    => $recents,
            'school_ctx' => $context,
            'setting'    => $setting,
        ];

        $this->load->view('portal/post', $data);
    }

    public function sitemap()
    {
        $cfg   = $this->webprofile->getConfig();
        $posts = $this->webprofile->getPosts(100, true);

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        // Homepage
        echo '  <url>' . "\n";
        echo '    <loc>' . base_url('portal') . '</loc>' . "\n";
        echo '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
        echo '    <changefreq>daily</changefreq>' . "\n";
        echo '    <priority>1.0</priority>' . "\n";
        echo '  </url>' . "\n";

        // Articles
        foreach ($posts as $p) {
            echo '  <url>' . "\n";
            echo '    <loc>' . base_url('portal/read/' . $p->slug) . '</loc>' . "\n";
            echo '    <lastmod>' . date('Y-m-d', strtotime($p->updated_at ?: $p->published_at)) . '</lastmod>' . "\n";
            echo '    <changefreq>weekly</changefreq>' . "\n";
            echo '    <priority>0.8</priority>' . "\n";
            echo '  </url>' . "\n";
        }

        echo '</urlset>' . "\n";
        exit;
    }
}
