<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Legacy_garuda_migrator_service
{
    protected $ci;
    protected $allowedTables=['users','groups','users_groups','master_tp','master_smt','master_jurusan','master_mapel','master_kelas','master_guru','master_siswa','kelas_siswa','jabatan_guru','cbt_bank_soal','cbt_soal','cbt_jadwal','cbt_nilai','kelas_materi','buku_induk'];
    public function __construct(){ $this->ci=&get_instance(); }
    protected function assertOwner($actor):void{if(strtolower((string)$actor->role)!=='owner')throw new RuntimeException('FORBIDDEN');}
    protected function normalizePayload(array$payload):array
    {
        $data=(isset($payload['tables'])&&is_array($payload['tables']))?$payload['tables']:$payload;
        $out=[];foreach($this->allowedTables as$t){if(isset($data[$t])&&is_array($data[$t]))$out[$t]=$data[$t];}
        return$out;
    }
    public function preview($actor,array$payload):array
    {
        $this->assertOwner($actor);$tables=$this->normalizePayload($payload);$report=[];
        foreach($this->allowedTables as$t){
            $rows=isset($tables[$t])&&is_array($tables[$t])?(array)$tables[$t]:[];
            $columns=[];foreach($rows as$r)if(is_array($r))foreach(array_keys($r)as$c)$columns[$c]=true;
            $report[]=['table'=>$t,'legacy_rows'=>count($rows),'legacy_columns'=>array_keys($columns),'nos_mapping'=>in_array($t,['users','master_siswa','master_guru','cbt_soal'],true)?'compatibility_mapped':'direct_or_default','password_preserved'=>in_array($t,['users','master_siswa','master_guru'],true)?true:false];
        }
        return['source'=>'GarudaCBT legacy export','destructive'=>false,'tables'=>$report,'compatibility'=>'NOS schema 192 tables / additive defaults'];
    }
    public function import($actor,array$payload):array
    {
        $this->assertOwner($actor);$tables=$this->normalizePayload($payload);$this->ci->db->trans_begin();
        $count=[];
        try{
            foreach(['master_tp','master_smt','master_jurusan','master_mapel','master_kelas','master_guru','master_siswa','kelas_siswa','jabatan_guru','cbt_bank_soal','cbt_soal','cbt_jadwal','cbt_nilai','kelas_materi','buku_induk']as$t){
                if(!isset($tables[$t])||!is_array($tables[$t]))continue;if(!$this->ci->db->table_exists($t))continue;
                $count[$t]=0;
                foreach($tables[$t]as$row){
                    if(!is_array($row))continue;
                    $safe=$this->safeRow($t,$row);
                    if(!$safe)continue;
                    $key=$this->rowKey($t,$safe);
                    if($key){$existing=$this->ci->db->get_where($t,$key)->row();if($existing)continue;}
                    if(!$this->ci->db->insert($t,$safe))throw new RuntimeException('Import gagal pada tabel '.$t);
                    $count[$t]++;
                }
            }
            if(!$this->ci->db->trans_status())throw new RuntimeException('Import GarudaCBT gagal.');
            $this->ci->db->trans_commit();
            return['status'=>'imported','non_destructive'=>true,'counts'=>$count,'password_hash_policy'=>'bcrypt Ion Auth preserved'];
        }catch(Throwable$e){$this->ci->db->trans_rollback();throw $e;}
    }
    protected function rowKey(string$t,array$row):array
    {
        $keys=['users'=>'id','master_tp'=>'id_tp','master_smt'=>'id_smt','master_jurusan'=>'id_jurusan','master_mapel'=>'id_mapel','master_kelas'=>'id_kelas','master_guru'=>'id_guru','master_siswa'=>'id_siswa','kelas_siswa'=>'id_kelas_siswa','jabatan_guru'=>'id_jabatan_guru','cbt_bank_soal'=>'id_bank','cbt_soal'=>'id_soal','cbt_jadwal'=>'id_jadwal','cbt_nilai'=>'id_nilai','kelas_materi'=>'id_materi','buku_induk'=>'id_siswa'];
        if(isset($keys[$t])&&isset($row[$keys[$t]]))return[$keys[$t]=>(int)$row[$keys[$t]]];
        return[];
    }
    protected function safeRow(string$t,array$row):array
    {
        $safe=[];$fields=$this->ci->db->list_fields($t);
        foreach($fields as$field){
            if(array_key_exists($field,$row))$safe[$field]=$row[$field];
        }
        foreach(['password','password_hash']as$pif){
            if(isset($safe[$pif])&&is_string($safe[$pif])&&preg_match('/^\$2[ayb]\$/',$safe[$pif]))continue;
            if(isset($safe[$pif])&&!preg_match('/^\$2[ayb]\$/',$safe[$pif]))unset($safe[$pif]);
        }
        if($t==='users'&&isset($safe['password']))$safe['password']=$row['password'];
        if($t==='master_siswa'&&isset($safe['password']))$safe['password']=$row['password'];
        if($t==='master_guru'&&isset($safe['password']))$safe['password']=$row['password'];
        if(!$safe)return[];
        return$safe;
    }
}
