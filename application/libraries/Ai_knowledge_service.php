<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';

/** Knowledge-base document ingestion, chunk search and skill catalog. */
class Ai_knowledge_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ci->load->model('Aiknowledge_model', 'aiknowledge');
    }

    protected function cleanCode($value): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9_\-]/i', '-', trim((string)$value)));
    }

    public function docs($user, string $scope = ''): array
    {
        $this->auth->assertManager($user);
        return ['docs' => $this->ci->aiknowledge->getAllDocs($scope !== '' ? $scope : null)];
    }

    public function saveDoc($user, array $input): array
    {
        $this->auth->assertManager($user);
        $id = (int)($input['id'] ?? 0);
        $code = $this->cleanCode($input['doc_code'] ?? '');
        $title = trim(strip_tags((string)($input['title'] ?? '')));
        $content = trim((string)($input['content'] ?? ''));
        $format = strtolower(trim((string)($input['format'] ?? 'md')));
        if (!empty($_FILES['kba_file']) && (int)($_FILES['kba_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['kba_file'];
            if ((int)$file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new Ai_exception('Upload dokumen KBA gagal.');
            if ((int)$file['size'] > 10485760) throw new Ai_exception('Ukuran dokumen KBA maksimal 10 MB.');
            $extracted = $this->ci->aiknowledgeengine->extractUploadedFile($file['tmp_name'], (string)$file['name']);
            $content = $extracted['content'];
            $format = $extracted['format'];
            if ($title === '') $title = pathinfo((string)$file['name'], PATHINFO_FILENAME);
            if ($code === '') $code = $this->cleanCode($title);
        }
        if ($code === '' || $title === '' || $content === '') throw new Ai_exception('Kode, judul, dan isi dokumen KBA wajib diisi.');
        $scope = trim((string)($input['scope'] ?? 'umum'));
        if (!in_array($scope, ['umum', 'dinas', 'kemenag'], true)) $scope = 'umum';
        if (!in_array($format, ['md', 'json', 'yaml', 'docx', 'txt'], true)) $format = 'md';
        if ($format === 'json') {
            json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Ai_exception('Format JSON tidak valid: ' . json_last_error_msg());
        }
        $chunks = $this->ci->aiknowledgeengine->parseAndChunk($content, $format, $title, (string)($input['tags'] ?? ''));
        if (!$chunks) throw new Ai_exception('Dokumen tidak menghasilkan chunk pengetahuan.');
        $docId = $this->ci->aiknowledge->saveDocWithChunks([
            'doc_code' => mb_substr($code, 0, 80), 'title' => mb_substr($title, 0, 250), 'scope' => $scope,
            'category' => mb_substr(trim((string)($input['category'] ?? 'regulasi')), 0, 60), 'format' => $format,
            'tags' => mb_substr(trim((string)($input['tags'] ?? '')), 0, 490), 'content' => $content,
            'priority' => max(1, min(10, (int)($input['priority'] ?? 5))),
            'is_active' => isset($input['is_active']) && (int)$input['is_active'] === 0 ? 0 : 1,
            'created_by' => (int)$user->id,
        ], $chunks, $id > 0 ? $id : null);
        return ['id' => $docId, 'chunk_count' => count($chunks), 'doc_code' => $code];
    }

    public function toggleDoc($user, array $input): array
    {
        $this->auth->assertManager($user);
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0 || !$this->ci->aiknowledge->getDocById($id)) throw new Ai_exception('Dokumen KBA tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->aiknowledge->toggleDocActive($id, (int)($input['is_active'] ?? 0));
        return ['id' => $id, 'is_active' => (int)($input['is_active'] ?? 0) ? 1 : 0];
    }

    public function deleteDoc($user, array $input): array
    {
        $this->auth->assertManager($user);
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0 || !$this->ci->aiknowledge->getDocById($id)) throw new Ai_exception('Dokumen KBA tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->aiknowledge->deleteDoc($id);
        return ['deleted' => true];
    }

    public function search($user, string $query, string $scope, int $limit = 5): array
    {
        $this->auth->assertCanUse($user);
        $query = trim($query);
        if (mb_strlen($query) < 3) throw new Ai_exception('Kata kunci pencarian minimal 3 karakter.');
        $scope = in_array($scope, ['umum', 'dinas', 'kemenag'], true) ? $scope : $this->ci->aiknowledgeengine->detectDefaultScope($this->ci->dashboard->getSetting());
        $result = $this->ci->aiknowledgeengine->retrieve($query, $scope, null, max(1, min(10, $limit)));
        return [
            'query' => $query, 'scope' => $scope, 'sources' => $result['sources'],
            'chunks' => array_map(static function ($chunk) {
                return [
                    'id' => (int)$chunk->id, 'doc_id' => (int)$chunk->doc_id, 'doc_code' => $chunk->doc_code,
                    'title' => $chunk->doc_title, 'chunk_title' => $chunk->chunk_title,
                    'content' => $chunk->content, 'score' => (float)($chunk->rag_score ?? 0),
                ];
            }, $result['chunks']),
        ];
    }

    public function skills($user, string $scope): array
    {
        $this->auth->assertCanUse($user);
        $scope = in_array($scope, ['umum', 'dinas', 'kemenag'], true) ? $scope : $this->ci->aiknowledgeengine->detectDefaultScope($this->ci->dashboard->getSetting());
        return ['scope' => $scope, 'skills' => $this->ci->aiknowledge->getActiveSkillsForScope($scope)];
    }
}
