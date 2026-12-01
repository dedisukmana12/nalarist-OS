<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Demo_school_seeder_service
{
    protected $ci;
    protected $master;
    public function __construct()
    {
        $this->ci=&get_instance();
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';$user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';$pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';$db=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $this->master=$this->ci->load->database(['dsn'=>'','hostname'=>$host,'username'=>$user,'password'=>$pass,'database'=>$db,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
        $this->ensureTenantFlags();
    }
    protected function ensureTenantFlags():void
    {
        if(!$this->master->field_exists('is_demo','saas_tenants'))$this->master->query("ALTER TABLE saas_tenants ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0");
    }
    protected function connectTenantDatabase(string$dbName)
    {
        $active=$this->ci->db;
        $config=[
            'dsn'=>'',
            'hostname'=>(string)$active->hostname,
            'username'=>(string)$active->username,
            'password'=>(string)$active->password,
            'database'=>$dbName,
            'dbdriver'=>(string)$active->dbdriver,
            'dbprefix'=>'',
            'pconnect'=>false,
            'db_debug'=>false,
            'char_set'=>(string)$active->char_set,
            'dbcollat'=>(string)$active->dbcollat,
        ];
        if(isset($active->port)&&(int)$active->port>0)$config['port']=(int)$active->port;
        return$this->ci->load->database($config,true);
    }
    protected function assertOwner($actor):void
    {
        if(strtolower((string)$actor->role)!=='owner')throw new RuntimeException('FORBIDDEN');
    }
    public function reset($actor,int $tenantId):array
    {
        $this->assertOwner($actor);
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $isDemo=(int)($tenant->is_demo??0)===1||in_array(strtolower((string)$tenant->kode_tenant),['demo','sandbox'],true);
        if(!$isDemo)throw new RuntimeException('FORBIDDEN');
        $dbName=(string)$tenant->db_name;if(!preg_match('/^[a-zA-Z0-9_]+$/',$dbName))throw new RuntimeException('Nama database demo tidak valid.');
        $db=$this->connectTenantDatabase($dbName);
        if(!$db||empty($db->conn_id))throw new RuntimeException('Koneksi database tenant demo gagal.');
        if(!$db->trans_begin())throw new RuntimeException('Transaksi reset demo gagal dimulai.');
        try{
            $assertSeedHealthy=static function(string$stage)use($db):void{
                if(!$db->trans_status())throw new RuntimeException('Seeder demo gagal pada tahap '.$stage.'.');
            };
            $tables=['presensi_gerbang','presensi_kbm_jurnal','presensi_kbm_siswa','cbt_nilai','cbt_durasi_siswa','cbt_soal','cbt_soal_siswa','cbt_jadwal','cbt_bank_soal','kelas_materi','master_siswa','master_guru','master_kelas','kelas_siswa','jabatan_guru','keu_tagihan','keu_transaksi','kelas_jadwal_mapel','master_mapel','buku_induk','ai_studio_proyek','ai_studio_media','disiplin_catatan','ews_tindak_lanjut','wa_outbox'];
            foreach($tables as$t){
                $exists=$db->query("SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?",[ $t])->row();
                if($exists&& (int)$exists->c>0)$db->query("DELETE FROM `{$t}`");
            }
            $assertSeedHealthy('membersihkan data demo');
            $tp=(int)$db->select_max('id_tp','id')->get('master_tp')->row()->id;
            $smt=(int)$db->select_max('id_smt','id')->get('master_smt')->row()->id;
            if($tp<=0){$db->insert('master_tp',['tahun'=>'2026/2027','active'=>1]);$tp=(int)$db->insert_id();}
            if($smt<=0){$db->insert('master_smt',['smt'=>'1','nama_smt'=>'Ganjil','active'=>1]);$smt=(int)$db->insert_id();}
            $db->query("UPDATE master_tp SET active=0");$db->query("UPDATE master_tp SET active=1 WHERE id_tp=?",$tp);
            $db->query("UPDATE master_smt SET active=0");$db->query("UPDATE master_smt SET active=1 WHERE id_smt=?",$smt);
            $assertSeedHealthy('menyiapkan tahun dan semester');
            $level=(int)$db->select_max('id_level','id')->get('level_kelas')->row()->id;
            if($level<=0){$level=1;$db->insert('level_kelas',['id_level'=>1,'level'=>'3']);}
            $classIds=[];foreach(['X-1','X-2','XI-IPA','XI-IPS']as$i=>$name){
                $db->insert('master_kelas',['id_tp'=>$tp,'id_smt'=>$smt,'nama_kelas'=>'Sekolah Impian '.$name,'kode_kelas'=>'SI-'.$name,'level_id'=>$level,'set_siswa'=>1]);
                $classIds[$i]=(int)$db->insert_id();
            }
            $assertSeedHealthy('membuat kelas');
            $mapel=[];foreach(['Matematika','Fisika','Bahasa Indonesia']as$name){
                $db->insert('master_mapel',['nama_mapel'=>$name,'kode'=>strtoupper(substr(preg_replace('/[^A-Za-z]/','',$name),0,4)).bin2hex(random_bytes(1)),'status'=>1,'urutan'=>count($mapel)+1]);
                $mapel[]=(int)$db->insert_id();
            }
            $assertSeedHealthy('membuat mata pelajaran');
            $guruIds=[];foreach(['Guru Matematika Impian','Guru Fisika Impian','Wali Kelas Impian']as$i=>$name){
                $username='demo.guru'.($i+1);$password=password_hash('demo123',PASSWORD_DEFAULT);
                $db->insert('master_guru',['nama_guru'=>$name,'nip'=>'B18'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'username'=>$username,'password'=>$password,'status_aktif'=>'aktif']);
                $guruIds[]=(int)$db->insert_id();
            }
            $assertSeedHealthy('membuat guru');
            $studentIds=[];for($i=1;$i<=18;$i++){
                $username='demo.siswa'.str_pad((string)$i,3,'0',STR_PAD_LEFT);
                $db->insert('master_siswa',['nisn'=>(int)(1000000000+$i),'nis'=>'SI'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'nik'=>'DEMO'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'nama'=>'Siswa Impian '.$i,'username'=>$username,'password'=>password_hash('demo123',PASSWORD_DEFAULT),'kelas_awal'=>1,'warga_negara'=>'Indonesia','uid'=>$username,'nohp_ayah'=>'08123'.str_pad((string)$i,6,'0',STR_PAD_LEFT)]);
                $sid=(int)$db->insert_id();$studentIds[]=$sid;$cid=$classIds[($i-1)%count($classIds)];
                $db->insert('kelas_siswa',['id_kelas_siswa'=>(int)($i),'id_tp'=>$tp,'id_smt'=>$smt,'id_siswa'=>$sid,'id_kelas'=>$cid]);
            }
            $assertSeedHealthy('membuat siswa dan keanggotaan kelas');
            $today=date('Y-m-d');
            foreach($studentIds as$i=>$sid){
                $db->insert('presensi_gerbang',['id_tp'=>$tp,'id_smt'=>$smt,'id_siswa'=>$sid,'id_kelas'=>$classIds[$i%count($classIds)],'tanggal'=>$today,'jenis'=>$i%7===0?'pulang':'masuk','waktu'=>date('Y-m-d H:i:s',time()-$i*30),'status'=>$i%5===0?'terlambat':'tepat_waktu','metode'=>'qr_scan']);
            }
            foreach($classIds as$ci=>$cid){
                $db->insert('presensi_kbm_jurnal',['id_tp'=>$tp,'id_smt'=>$smt,'tanggal'=>$today,'id_kelas'=>$cid,'id_mapel'=>$mapel[$ci%count($mapel)],'id_guru'=>$guruIds[$ci%count($guruIds)],'jam_ke'=>($ci%6)+1,'topik'=>'Pembelajaran Tematik Sekolah Impian','status'=>'hadir']);
                $jid=(int)$db->insert_id();
                foreach($studentIds as$i=>$sid){
                    if((int)$db->from('kelas_siswa')->where(['id_siswa'=>$sid,'id_kelas'=>$cid])->count_all_results()>0){
                        $status=($i+$ci)%9===0?'bolos':(($i+$ci)%5===0?'izin':'hadir');
                        $db->insert('presensi_kbm_siswa',['id_jurnal'=>$jid,'tanggal'=>$today,'id_siswa'=>$sid,'id_kelas'=>$cid,'status'=>$status,'verifikasi_piket'=>$status==='bolos'?'menunggu_piket':'tidak_perlu']);
                    }
                }
            }
            $assertSeedHealthy('membuat presensi');
            if($db->table_exists('ews_tindak_lanjut')){
                foreach(array_slice($studentIds,0,3)as$i=>$sid)$db->insert('ews_tindak_lanjut',['id_siswa'=>$sid,'level_risiko'=>'sedang','ringkasan_sinyal'=>'Demo EWS: keterlambatan/nilai turun','rencana_intervensi'=>'Pendampingan wali kelas dan BK','penanggung_jawab'=>'Wali Kelas Impian','status'=>'berjalan']);
            }
            $assertSeedHealthy('membuat tindak lanjut EWS');
            $bankIds=[];foreach([['Matematika','$x^2+2x+1=(x+1)^2$'],['Fisika','$E_k=\\frac12mv^2$']]as$i=>$b){
                $db->insert('cbt_bank_soal',['bank_kode'=>'SI-DEMO-'.$i,'bank_nama'=>'Bank '.$b[0],'bank_level'=>'10','bank_kelas'=>serialize([['kelas_id'=>$classIds[0],'nama_kelas'=>'Sekolah Impian']]),'bank_mapel_id'=>$mapel[$i],'kkm'=>70,'jml_soal'=>1,'tampil_pg'=>1,'bobot_pg'=>100,'status'=>1,'status_soal'=>1,'id_tp'=>$tp,'id_smt'=>$smt,'deskripsi'=>'Data demo KaTeX']);
                $assertSeedHealthy('membuat bank soal CBT');
                $bid=(int)$db->insert_id();$bankIds[]=$bid;$db->insert('cbt_soal',['bank_id'=>$bid,'mapel_id'=>$mapel[$i],'jenis'=>1,'nomor_soal'=>1,'soal'=>'Selesaikan rumus '.$b[1],'opsi_a'=>'Benar','opsi_b'=>'Salah','opsi_c'=>'Belum tahu','opsi_d'=>'Tidak ada','opsi_e'=>'Lainnya','jawaban'=>'A','tampilkan'=>1,'deskripsi'=>'Soal demo Sekolah Impian','kesulitan'=>1,'timer'=>0,'timer_menit'=>0]);
                $assertSeedHealthy('membuat butir soal CBT');
            }
            if(!$db->table_exists('wa_config'))$db->insert('wa_config',['id'=>1,'mode'=>'app_only','provider'=>'custom_http']);
            $db->insert('wa_outbox',['tujuan'=>'628123456789','nama_penerima'=>'Demo Orang Tua','pesan'=>'Demo Sekolah Impian: ringkasan presensi & KBM hari ini sudah siap.','jenis'=>'demo','status'=>'antri','jadwal_kirim'=>date('Y-m-d H:i:s'),'priority'=>2]);
            $assertSeedHealthy('membuat antrean WhatsApp');
            if(!$db->trans_commit())throw new RuntimeException('Commit reset demo gagal.');
            if(!$this->master->where('id',(int)$tenant->id)->update('saas_tenants',['is_demo'=>1,'status'=>'active']))throw new RuntimeException('Status tenant demo gagal diperbarui.');
            return['tenant_id'=>(int)$tenant->id,'kode_tenant'=>$tenant->kode_tenant,'students'=>count($studentIds),'classes'=>count($classIds),'bank_soal'=>count($bankIds),'reset'=>'idempotent'];
        }catch(Throwable$e){$db->trans_rollback();throw $e;}
    }
}
