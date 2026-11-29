<?php
/**
 * Demo-only cleanup for BK audit fixtures. Production databases are rejected.
 */
function bkAuditCleanup(PDO $pdo, array $recordIds = [], array $actorIds = []): int
{
    $database = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($database !== 'nos_t_demo') throw new RuntimeException('BK audit cleanup is demo-only.');

    $exists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bk_audit_log'")->fetchColumn();
    if ($exists === 0) return 0;

    if (!defined('BASEPATH')) define('BASEPATH', dirname(__DIR__, 2) . '/system/');
    if (!defined('APPPATH')) define('APPPATH', dirname(__DIR__, 2) . '/application/');
    require_once APPPATH . 'libraries/Bk_audit_schema.php';

    $recordIds = array_values(array_unique(array_filter(array_map('intval', $recordIds), static function ($id) {
        return $id > 0;
    })));
    $actorIds = array_values(array_unique(array_filter(array_map('intval', $actorIds), static function ($id) {
        return $id > 0;
    })));

    try {
        foreach (Bk_audit_schema::triggerDropStatements() as $sql) $pdo->exec($sql);
        if (!$recordIds && !$actorIds) return 0;
        $clauses = [];
        $params = [];
        if ($recordIds) {
            $clauses[] = 'record_id IN (' . implode(',', array_fill(0, count($recordIds), '?')) . ')';
            $params = array_merge($params, $recordIds);
        }
        if ($actorIds) {
            $clauses[] = 'actor_user_id IN (' . implode(',', array_fill(0, count($actorIds), '?')) . ')';
            $params = array_merge($params, $actorIds);
        }
        $stmt = $pdo->prepare('DELETE FROM bk_audit_log WHERE ' . implode(' OR ', $clauses));
        $stmt->execute($params);
        return $stmt->rowCount();
    } finally {
        foreach (Bk_audit_schema::triggerCreateStatements() as $sql) $pdo->exec($sql);
    }
}
