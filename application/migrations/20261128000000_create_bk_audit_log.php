<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'libraries/Bk_audit_schema.php';

class Migration_Create_bk_audit_log extends CI_Migration
{
    public function up()
    {
        foreach (Bk_audit_schema::upStatements() as $sql) {
            if (!$this->db->query($sql)) throw new RuntimeException('BK audit schema upgrade failed.');
        }
        $row = $this->db->query("SELECT COUNT(*) AS total FROM information_schema.triggers
            WHERE trigger_schema = DATABASE() AND event_object_table = 'bk_audit_log'
            AND trigger_name IN ('bk_audit_log_no_update', 'bk_audit_log_no_delete')")->row();
        if ((int)($row->total ?? 0) !== 2) throw new RuntimeException('BK audit append-only triggers are missing.');
    }

    public function down()
    {
        foreach (Bk_audit_schema::downStatements() as $sql) {
            if (!$this->db->query($sql)) throw new RuntimeException('BK audit schema rollback failed.');
        }
        if ($this->db->table_exists('bk_audit_log')) throw new RuntimeException('BK audit table still exists after rollback.');
    }
}
