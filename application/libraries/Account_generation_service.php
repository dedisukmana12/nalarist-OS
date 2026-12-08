<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Identity_sync_service.php';

/**
 * Account_generation_service — thin compatibility facade over Identity_sync_service.
 * Preserves existing method signatures for smart imports and account workflows.
 */
class Account_generation_service
{
    protected $ci;
    protected $identity;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Identity_sync_service', null, 'identity_sync');
        $this->identity = $this->ci->identity_sync;
    }

    public function generateStudent(int $studentId): array
    {
        return $this->identity->generateStudent($studentId);
    }

    public function generateTeacher(int $teacherId): array
    {
        return $this->identity->generateTeacher($teacherId);
    }

    public function generateParents(int $studentId): array
    {
        return $this->identity->generateParents($studentId);
    }
}
