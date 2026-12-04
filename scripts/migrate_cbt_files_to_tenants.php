#!/usr/bin/env php
<?php
/**
 * Migrate CBT Soal Media Files to Tenant-Isolated Subdirectories
 * 
 * Purpose: Fix GAP-002 security vulnerability by moving legacy shared uploads
 *          to tenant-isolated subdirectories.
 * 
 * Safety: DRY RUN by default. Use --execute flag to actually move files.
 * 
 * Usage:
 *   php scripts/migrate_cbt_files_to_tenants.php --dry-run
 *   php scripts/migrate_cbt_files_to_tenants.php --execute
 *   php scripts/migrate_cbt_files_to_tenants.php --tenant=t_demo --execute
 */

define('BASEPATH', __DIR__ . '/../');
define('ENVIRONMENT', 'production');

// Load CodeIgniter bootstrap
require_once __DIR__ . '/../index.php';

class Cbt_Files_Migration
{
    private $CI;
    private $dryRun = true;
    private $stats = [
        'files_found' => 0,
        'files_moved' => 0,
        'files_skipped' => 0,
        'db_updated' => 0,
        'errors' => 0,
    ];
    
    public function __construct($dryRun = true)
    {
        $this->CI =& get_instance();
        $this->dryRun = $dryRun;
        
        echo "================================================================================\n";
        echo "CBT Soal Media Migration — Tenant Isolation (GAP-002 Fix)\n";
        echo "================================================================================\n";
        echo "Mode: " . ($this->dryRun ? "DRY RUN (no changes)" : "EXECUTE (will move files & update DB)") . "\n";
        echo "Started: " . date('Y-m-d H:i:s') . "\n";
        echo "================================================================================\n\n";
    }
    
    public function run($targetTenant = null)
    {
        // Get all tenants from database
        $tenants = $this->getTenants($targetTenant);
        
        if (empty($tenants)) {
            echo "⚠️  No tenants found.\n";
            return;
        }
        
        echo "Found " . count($tenants) . " tenant(s) to process.\n\n";
        
        foreach ($tenants as $tenant) {
            $this->processTenant($tenant);
        }
        
        $this->printSummary();
    }
    
    private function getTenants($targetTenant = null)
    {
        // Get tenants from master table
        $this->CI->db->select('school_id, kode_tenant, nama_sekolah');
        $this->CI->db->from('master_siswa');
        $this->CI->db->group_by('school_id');
        
        if ($targetTenant) {
            $this->CI->db->where('kode_tenant', $targetTenant);
        }
        
        $query = $this->CI->db->get();
        return $query->result();
    }
    
    private function processTenant($tenant)
    {
        echo "\n📦 Processing tenant: {$tenant->kode_tenant} ({$tenant->nama_sekolah})\n";
        echo str_repeat('-', 80) . "\n";
        
        // Migrate soal media files
        $this->migrateSoalMedia($tenant);
        
        // Update database references
        $this->updateDatabasePaths($tenant);
    }
    
    private function migrateSoalMedia($tenant)
    {
        $legacyDir = FCPATH . 'application/cache/cbt_private/soal';
        
        if (!is_dir($legacyDir)) {
            echo "  ⏭  Skip soal media: legacy directory not found\n";
            return;
        }
        
        // Get all PHP-guarded files in legacy directory
        $files = glob($legacyDir . '/*.php');
        
        if (empty($files)) {
            echo "  ✓ Soal media: no files to migrate\n";
            return;
        }
        
        // Check which files belong to this tenant (via database lookup)
        $tenantFiles = $this->findTenantSoalMedia($tenant);
        
        $moved = 0;
        $skipped = 0;
        
        foreach ($files as $file) {
            if (!is_file($file)) continue;
            
            $filename = basename($file);
            $this->stats['files_found']++;
            
            // Check if this file belongs to this tenant
            if (!in_array($filename, $tenantFiles)) {
                $skipped++;
                continue; // Skip files not belonging to this tenant
            }
            
            // Create tenant subdirectory
            $newDir = FCPATH . 'application/cache/cbt_private/' . $tenant->kode_tenant . '/soal';
            
            if (!$this->dryRun && !is_dir($newDir)) {
                if (!mkdir($newDir, 0750, true)) {
                    echo "  ❌ Failed to create directory: {$newDir}\n";
                    $this->stats['errors']++;
                    continue;
                }
                chmod($newDir, 0750);
                
                // Create index.php to prevent directory listing
                $index_content = '<?php http_response_code(404); exit;';
                file_put_contents($newDir . '/index.php', $index_content);
                chmod($newDir . '/index.php', 0644);
            }
            
            $newPath = $newDir . '/' . $filename;
            
            if ($this->dryRun) {
                echo "  🔄 Would move: {$filename}\n";
                echo "     From: {$file}\n";
                echo "     To:   {$newPath}\n";
            } else {
                if (copy($file, $newPath)) {
                    chmod($newPath, 0640);
                    
                    // Verify copy successful before deleting original
                    if (filesize($file) === filesize($newPath)) {
                        unlink($file);
                        echo "  ✓ Moved: {$filename}\n";
                        $this->stats['files_moved']++;
                        $moved++;
                    } else {
                        echo "  ⚠️  Copy size mismatch: {$filename} (kept original)\n";
                        unlink($newPath);
                        $this->stats['errors']++;
                    }
                } else {
                    echo "  ❌ Failed to move: {$filename}\n";
                    $this->stats['errors']++;
                }
            }
        }
        
        $this->stats['files_skipped'] += $skipped;
        
        echo "  📊 Soal media: {$moved} moved, {$skipped} skipped (belong to other tenants)\n";
    }
    
    private function findTenantSoalMedia($tenant)
    {
        $files = [];
        
        // Query cbt_soal table for media paths belonging to this tenant
        $this->CI->db->select('file_pendukung');
        $this->CI->db->from('cbt_soal');
        $this->CI->db->where('school_id', $tenant->school_id);
        $this->CI->db->where('file_pendukung IS NOT NULL');
        $this->CI->db->where('file_pendukung !=', '');
        
        $query = $this->CI->db->get();
        
        foreach ($query->result() as $row) {
            if ($row->file_pendukung) {
                $files[] = basename($row->file_pendukung);
            }
        }
        
        return array_unique($files);
    }
    
    private function updateDatabasePaths($tenant)
    {
        echo "\n  🗄  Updating database paths for tenant {$tenant->kode_tenant}...\n";
        
        $updates = [
            [
                'table' => 'cbt_soal',
                'column' => 'file_pendukung',
                'old_prefix' => 'application/cache/cbt_private/soal/',
                'new_prefix' => 'application/cache/cbt_private/' . $tenant->kode_tenant . '/soal/',
            ],
        ];
        
        foreach ($updates as $update) {
            $sql = "UPDATE {$update['table']} 
                    SET {$update['column']} = REPLACE({$update['column']}, ?, ?)
                    WHERE school_id = ? 
                    AND {$update['column']} LIKE ?";
            
            if ($this->dryRun) {
                // Count how many records would be updated
                $count = $this->CI->db->where('school_id', $tenant->school_id)
                                     ->like($update['column'], $update['old_prefix'], 'after')
                                     ->count_all_results($update['table']);
                
                echo "  🔄 Would update {$count} records in {$update['table']}.{$update['column']}\n";
            } else {
                $result = $this->CI->db->query($sql, [
                    $update['old_prefix'],
                    $update['new_prefix'],
                    $tenant->school_id,
                    $update['old_prefix'] . '%'
                ]);
                
                $affected = $this->CI->db->affected_rows();
                
                if ($affected > 0) {
                    echo "  ✓ Updated {$affected} records in {$update['table']}.{$update['column']}\n";
                    $this->stats['db_updated'] += $affected;
                }
            }
        }
    }
    
    private function printSummary()
    {
        echo "\n================================================================================\n";
        echo "Migration Summary\n";
        echo "================================================================================\n";
        echo "Files found:          " . $this->stats['files_found'] . "\n";
        echo "Files moved:          " . $this->stats['files_moved'] . "\n";
        echo "Files skipped:        " . $this->stats['files_skipped'] . "\n";
        echo "DB records updated:   " . $this->stats['db_updated'] . "\n";
        echo "Errors:               " . $this->stats['errors'] . "\n";
        echo "================================================================================\n";
        
        if ($this->dryRun) {
            echo "\n⚠️  DRY RUN completed. No files were actually moved.\n";
            echo "To execute migration, run with --execute flag.\n\n";
        } else {
            echo "\n✅ Migration completed.\n\n";
        }
    }
}

// Parse CLI arguments
$dryRun = true;
$targetTenant = null;

foreach ($argv as $arg) {
    if ($arg === '--execute') {
        $dryRun = false;
    }
    if (strpos($arg, '--tenant=') === 0) {
        $targetTenant = substr($arg, 9);
    }
}

// Run migration
$migration = new Cbt_Files_Migration($dryRun);
$migration->run($targetTenant);

