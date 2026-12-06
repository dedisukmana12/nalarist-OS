<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fcm_push_service
{
    protected $ci;
    public function __construct()
    {
        $this->ci=&get_instance();
        if(!$this->ci->db->table_exists('fcm_device_tokens')){
            $this->ci->db->query("CREATE TABLE IF NOT EXISTS fcm_device_tokens (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,user_id INT UNSIGNED NOT NULL,
                id_siswa INT NULL,id_guru INT NULL,device_token VARCHAR(255) NOT NULL,
                device_type VARCHAR(50) NULL,app_role VARCHAR(50) NULL,
                expires_at DATETIME NULL,last_active DATETIME NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),UNIQUE KEY uq_fcm_token(device_token),KEY idx_user(user_id),KEY idx_expiry(expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }else{
            foreach(['id_siswa'=>'INT NULL','id_guru'=>'INT NULL','expires_at'=>'DATETIME NULL']as$col=>$ddl){
                if(!$this->ci->db->field_exists($col,'fcm_device_tokens'))$this->ci->db->query("ALTER TABLE fcm_device_tokens ADD COLUMN {$col} {$ddl}");
            }
        }
        if(!$this->ci->db->table_exists('mobile_guard_logs'))$this->ci->db->query("CREATE TABLE IF NOT EXISTS mobile_guard_logs (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id INT UNSIGNED NULL,device_token VARCHAR(255) NULL,event VARCHAR(80) NOT NULL,reason VARCHAR(255) NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_user_event(user_id,event)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    protected function loggedUser():object
    {
        if(!$this->ci->ion_auth->logged_in())throw new RuntimeException('UNAUTHENTICATED');
        $u=$this->ci->ion_auth->user()->row();if(!$u)throw new RuntimeException('UNAUTHENTICATED');
        return$u;
    }
    public function register(array$input):array
    {
        $u=$this->loggedUser();$token=trim((string)($input['device_token']??''));if($token==='')throw new RuntimeException('Device token wajib diisi.');
        $requested=(int)($input['user_id']??$u->id);if($requested!== (int)$u->id)throw new RuntimeException('FORBIDDEN');
        $sid=(int)($input['id_siswa']??0);$gid=(int)($input['id_guru']??0);
        if($sid>0){$ok=$this->ci->db->select('ps.id_siswa')->from('parent_siswa ps')->where(['ps.user_id'=>(int)$u->id,'ps.id_siswa'=>$sid])->count_all_results()>0;if(!$ok){$own=$this->ci->db->get_where('master_siswa',['id_siswa'=>$sid,'username'=>$u->username])->row();if(!$own)throw new RuntimeException('FORBIDDEN');}}
        if($gid>0){$own=$this->ci->db->get_where('master_guru',['id_guru'=>$gid,'id_user'=>(int)$u->id])->row();if(!$own)throw new RuntimeException('FORBIDDEN');}
        $expiry=(int)($input['expiry_seconds']??7776000);$expiresAt=date('Y-m-d H:i:s',time()+max(3600,min($expiry,7776000)));
        $existing=$this->ci->db->get_where('fcm_device_tokens',['device_token'=>$token])->row();
        $payload=['user_id'=>(int)$u->id,'id_siswa'=>$sid>0?$sid:null,'id_guru'=>$gid>0?$gid:null,'device_type'=>mb_substr((string)($input['device_type']??'android'),0,50),'app_role'=>mb_substr((string)($input['app_role']??''),0,50),'expires_at'=>$expiresAt,'last_active'=>date('Y-m-d H:i:s')];
        if($existing&& (int)$existing->user_id!==(int)$u->id)throw new RuntimeException('FORBIDDEN');
        if($existing)$this->ci->db->where('id',(int)$existing->id)->update('fcm_device_tokens',$payload);else{$payload['device_token']=$token;$this->ci->db->insert('fcm_device_tokens',$payload);}
        return['registered'=>true,'expires_at'=>$expiresAt,'device_bound_user'=>(int)$u->id];
    }
    public function guardToken(string$token,array$requested=[]):array
    {
        $u=$this->loggedUser();$row=$this->ci->db->get_where('fcm_device_tokens',['device_token'=>$token,'user_id'=>(int)$u->id])->row();
        if(!$row){$this->reject($u,'device_token_not_owned','FORBIDDEN');throw new RuntimeException('FORBIDDEN');}
        if(!empty($row->expires_at)&&strtotime((string)$row->expires_at)<time()){throw new RuntimeException('MOBILE_TOKEN_EXPIRED');}
        foreach(['id_siswa','id_guru']as$key){if(isset($requested[$key])&&(int)$requested[$key]>0&&(int)$row->{$key}!==(int)$requested[$key]){throw new RuntimeException('FORBIDDEN');}}
        $this->ci->db->where('id',(int)$row->id)->update('fcm_device_tokens',['last_active'=>date('Y-m-d H:i:s')]);
        return['valid'=>true,'user_id'=>(int)$u->id,'expires_at'=>$row->expires_at];
    }
    protected function reject(object$u,string$event,string$reason):void
    {
        $this->ci->db->insert('mobile_guard_logs',['user_id'=>(int)$u->id,'device_token'=>'masked','event'=>$event,'reason'=>$reason]);
    }
    public function refreshToken(array $input): array
    {
        $u = $this->loggedUser();
        $oldToken = trim((string)($input['old_device_token'] ?? ''));
        $newToken = trim((string)($input['new_device_token'] ?? ''));
        if ($oldToken === '' || $newToken === '') throw new RuntimeException('Token lama dan token baru wajib diisi.');
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $oldToken, 'user_id' => (int)$u->id])->row();
        if (!$row) throw new RuntimeException('FORBIDDEN');
        $expiresAt = date('Y-m-d H:i:s', time() + 7776000);
        $upd = ['device_token' => $newToken, 'expires_at' => $expiresAt, 'last_active' => date('Y-m-d H:i:s')];
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) $upd['is_active'] = 1;
        $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', $upd);
        return ['refreshed' => true, 'expires_at' => $expiresAt];
    }

    public function unregisterToken(array $input): array
    {
        $u = $this->loggedUser();
        $token = trim((string)($input['device_token'] ?? ''));
        if ($token === '') throw new RuntimeException('Device token wajib diisi.');
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token, 'user_id' => (int)$u->id])->row();
        if (!$row) throw new RuntimeException('FORBIDDEN');
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', ['is_active' => 0]);
        } else {
            $this->ci->db->where('id', (int)$row->id)->delete('fcm_device_tokens');
        }
        return ['unregistered' => true];
    }

    public function registerForApplicant(int $pesertaId, string $token, string $deviceType = 'android'): array
    {
        $token = trim($token);
        if ($pesertaId <= 0 || $token === '') throw new RuntimeException('Device token wajib diisi.');
        $expiresAt = date('Y-m-d H:i:s', time() + 7776000);
        $existing = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token])->row();
        $payload = [
            'user_id' => 0,
            'device_type' => mb_substr($deviceType ?: 'android', 0, 50),
            'app_role' => 'ppdb_parent',
            'expires_at' => $expiresAt,
            'last_active' => date('Y-m-d H:i:s'),
        ];
        if ($this->ci->db->field_exists('peserta_id', 'fcm_device_tokens')) $payload['peserta_id'] = $pesertaId;
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) $payload['is_active'] = 1;
        if ($existing) {
            if ((int)$existing->user_id > 0 || (isset($existing->peserta_id) && (int)$existing->peserta_id > 0 && (int)$existing->peserta_id !== $pesertaId)) {
                throw new RuntimeException('FORBIDDEN');
            }
            $this->ci->db->where('id', (int)$existing->id)->update('fcm_device_tokens', $payload);
        } else {
            $payload['device_token'] = $token;
            $this->ci->db->insert('fcm_device_tokens', $payload);
        }
        return ['registered' => true, 'peserta_id' => $pesertaId, 'expires_at' => $expiresAt];
    }

    public function unregisterForApplicant(int $pesertaId, string $token): array
    {
        $token = trim($token);
        if ($pesertaId <= 0 || $token === '' || !$this->ci->db->field_exists('peserta_id', 'fcm_device_tokens')) {
            return ['unregistered' => false];
        }
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token, 'peserta_id' => $pesertaId])->row();
        if (!$row) return ['unregistered' => false];
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', ['is_active' => 0]);
        } else {
            $this->ci->db->where('id', (int)$row->id)->delete('fcm_device_tokens');
        }
        return ['unregistered' => true];
    }

    public function deactivateToken(string $token): void
    {
        if ($token === '') return;
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('device_token', $token)->update('fcm_device_tokens', ['is_active' => 0]);
        }
    }

    public function send(array $deviceIds, string $title, string $body, array $data = []): array
    {
        $key = defined('NOS_FCM_SERVER_KEY') ? (string)NOS_FCM_SERVER_KEY : (string)getenv('NOS_FCM_SERVER_KEY');
        $sent = [];
        $failed = [];
        $tokens = array_values(array_unique(array_filter(array_map('strval', $deviceIds))));
        foreach ($tokens as $token) {
            if (strpos($token, 'sandbox_') === 0 || getenv('NOS_FCM_TEST_MODE') === '1') {
                $sent[] = $token;
                continue;
            }
            if ($key === '') {
                $failed[] = [$token, 'FCM_NOT_CONFIGURED'];
                continue;
            }
            $payload = ['registration_ids' => [$token], 'notification' => ['title' => $title, 'body' => $body], 'data' => $data];
            $ch = curl_init('https://fcm.googleapis.com/fcm/send');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Authorization: key=' . $key, 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $json = is_string($raw) ? json_decode($raw, true) : null;
            if ($code >= 200 && $code < 300 && $raw) {
                $errCode = $json['results'][0]['error'] ?? null;
                if ($errCode && in_array($errCode, ['NotRegistered', 'InvalidRegistration'], true)) {
                    $this->deactivateToken($token);
                    $failed[] = [$token, $errCode];
                } elseif ($errCode) {
                    $failed[] = [$token, (string)$errCode];
                } else {
                    $sent[] = $token;
                }
            } else {
                $failed[] = [$token, 'HTTP_' . $code];
            }
        }
        return ['sent' => $sent, 'failed' => $failed];
    }
}
