<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';

class Ai_video_material_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ensureTables();
    }

    protected function ensureTables(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS ai_video_jobs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_tp INT NULL, id_smt INT NULL, id_guru INT NULL, id_mapel INT NULL, id_kelas INT NULL,
            created_by INT UNSIGNED NOT NULL, title VARCHAR(255) NOT NULL,
            storyboard_json LONGTEXT NOT NULL, slides_json LONGTEXT NOT NULL,
            tts_script LONGTEXT NULL, package_path VARCHAR(255) NULL, mp4_path VARCHAR(255) NULL,
            status ENUM('queued','processing','ready','published','failed','cancelled') NOT NULL DEFAULT 'queued',
            reservation_id BIGINT UNSIGNED NULL, credits_used INT UNSIGNED NOT NULL DEFAULT 10,
            ffmpeg_used TINYINT(1) NOT NULL DEFAULT 0, error_text TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            published_at DATETIME NULL,
            PRIMARY KEY(id),
            KEY idx_status_created (status,created_at), KEY idx_guru_status (id_guru,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function enqueue($user,array $input): array
    {
        $this->auth->assertCanUse($user);
        $mapel=(int)($input['id_mapel']??0); $this->auth->assertMapel($user,$mapel);
        $title=mb_substr(trim(strip_tags((string)($input['title']??''))),0,255);
        if($title==='') throw new Ai_exception('Judul materi video wajib diisi.');
        $topic=mb_substr(trim(strip_tags((string)($input['topic']??$title))),0,1000);
        $generative=!empty($input['generative_clip']);
        if($generative){
            $duration=(int)($input['duration_seconds']??5);
            $height=(int)($input['height']??720);
            if($duration!==5||$height!==720) throw new Ai_exception('Klip visual hanya mendukung durasi 5 detik dan resolusi 720p.');
        }
        $period=$this->auth->period();
        $slides=[
            ['number'=>1,'title'=>$title,'body'=>'Pembuka — '.$topic,'formula'=>null],
            ['number'=>2,'title'=>'Konsep Utama','body'=>'Uraikan konsep inti dalam Bahasa Indonesia yang tajam dan mudah dipahami.','formula'=>null],
            ['number'=>3,'title'=>'Contoh / Diagram','body'=>'Contoh kontekstual dan diagram alur sesuai mata pelajaran.','formula'=>null],
            ['number'=>4,'title'=>'Rangkuman','body'=>'Tiga poin kunci dan pertanyaan refleksi.','formula'=>null],
        ];
        $storyboard=['title'=>$title,'topic'=>$topic,'slides'=>$slides,'generative_clip'=>$generative?'5s_720p':'none'];
        $tts="Assalamu’alaikum. Mari kita pelajari ".$topic.". Pada video ini kita akan memahami konsep utama, melihat contoh, dan merangkum poin penting.";
        $action=$generative?'generative_video_clip_5s_720p':'lesson_presentation_video';
        $credits=$generative?$this->ci->saas_ai->actionCredits($action):10;
        $reservation=$this->ci->saas_ai->reserveActionCredit((int)$user->id,$action,$credits,'pro');
        $guruId=$this->auth->guruId($user);
        $this->ci->db->insert('ai_video_jobs',[
            'id_tp'=>$period['id_tp'],'id_smt'=>$period['id_smt'],'id_guru'=>$guruId?:null,'id_mapel'=>$mapel,
            'id_kelas'=>(int)($input['id_kelas']??0),'created_by'=>(int)$user->id,'title'=>$title,
            'storyboard_json'=>json_encode($storyboard,JSON_UNESCAPED_UNICODE),'slides_json'=>json_encode($slides,JSON_UNESCAPED_UNICODE),
            'tts_script'=>$tts,'status'=>'queued','reservation_id'=>(int)$reservation['reservation_id'],'credits_used'=>$credits,
        ]);
        return ['id'=>(int)$this->ci->db->insert_id(),'status'=>'queued','credits_used'=>$credits,'generative_clip'=>$generative?'5s_720p':'none'];
    }

    public function listJobs($user): array
    {
        $this->auth->assertCanUse($user);
        $q=$this->ci->db->order_by('id','DESC')->limit(100);
        if(!$this->auth->globalManager($user))$q=$q->where('created_by',(int)$user->id);
        return $q->get('ai_video_jobs')->result();
    }

    public function processNext(int $limit=5): array
    {
        $jobs=$this->ci->db->where('status','queued')->order_by('id','ASC')->limit($limit)->get('ai_video_jobs')->result();
        $processed=[];
        foreach($jobs as $job){
            $this->ci->db->where('id',(int)$job->id)->update('ai_video_jobs',['status'=>'processing']);
            try{
                $slides=json_decode((string)$job->slides_json,true);
                $story=json_decode((string)$job->storyboard_json,true);
                $packageDir='uploads/ai_studio/tenants/'.preg_replace('/[^a-z0-9_-]+/i','-',strtolower(defined('NOS_TENANT_CODE')?(string)NOS_TENANT_CODE:'default')).'/video';
                $absolute=FCPATH.$packageDir;
                if(!is_dir($absolute)&&!@mkdir($absolute,0775,true))throw new RuntimeException('Folder paket video tidak tersedia.');
                $base='job_'.(int)$job->id.'_'.bin2hex(random_bytes(4));
                $package=$packageDir.'/'.$base.'.zip';
                $zipPath=$absolute.'/'.$base.'.zip';
                $zip=new ZipArchive();
                if($zip->open($zipPath,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('ZIP worker gagal dibuat.');
                $zip->addFromString('storyboard.json',json_encode($story,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
                $zip->addFromString('tts.txt',(string)$job->tts_script);
                foreach((array)$slides as $slide)$zip->addFromString('slides/slide_'.$slide['number'].'.txt',(string)$slide['title']."\n".$slide['body']);
                $zip->close();

                $mp4Relative=null;$ffmpeg=false;
                $bin=@trim((string)shell_exec('command -v ffmpeg 2>/dev/null'));
                if($bin!==''&&is_executable($bin)){
                    $mp4Absolute=$absolute.'/'.$base.'.mp4';
                    $font='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
                    $textEsc=str_replace(["'",':'],['\\\'','\\\:'],(string)$job->title);
                    $draw="drawtext=fontfile={$font}:text='{$textEsc}':x=(w-text_w)/2:y=(h-text_h)/2:fontsize=42:fontcolor=white";
                    $cmd=escapeshellarg($bin).' -y -f lavfi -i '.escapeshellarg('color=c=0x0f766e:s=1280x720:d=5').
                        ' -vf '.escapeshellarg($draw).' -c:v libx264 -pix_fmt yuv420p -movflags +faststart '.escapeshellarg($mp4Absolute).' >/dev/null 2>&1';
                    exec($cmd,$out,$code);
                    if($code===0&&is_file($mp4Absolute)){ $mp4Relative=$packageDir.'/'.$base.'.mp4';$ffmpeg=true; }
                }
                $this->ci->db->where('id',(int)$job->id)->update('ai_video_jobs',['status'=>'ready','package_path'=>$package,'mp4_path'=>$mp4Relative,'ffmpeg_used'=>$ffmpeg?'1':'0','updated_at'=>date('Y-m-d H:i:s')]);
                $processed[]=['id'=>(int)$job->id,'status'=>'ready','package_path'=>$package,'mp4_path'=>$mp4Relative];
            }catch(Throwable $e){
                $this->ci->db->where('id',(int)$job->id)->update('ai_video_jobs',['status'=>'failed','error_text'=>mb_substr($e->getMessage(),0,2000)]);
                if(!empty($job->reservation_id))$this->ci->saas_ai->refund_credit((int)$job->reservation_id,(int)$job->credits_used);
                $processed[]=['id'=>(int)$job->id,'status'=>'failed','error'=>$e->getMessage()];
            }
        }
        return $processed;
    }

    public function publish($user,int $jobId,int $classId): array
    {
        $this->auth->assertCanUse($user);
        $job=$this->ci->db->get_where('ai_video_jobs',['id'=>$jobId])->row();
        if(!$job)throw new Ai_exception('Pekerjaan video tidak ditemukan.',404,'NOT_FOUND');
        if(!$this->auth->globalManager($user)&&(int)$job->created_by!==(int)$user->id)throw new Ai_exception('Pekerjaan video bukan milik Anda.',403,'FORBIDDEN');
        if((int)$job->status!==(int)'ready' && $job->status!=='ready')throw new Ai_exception('Video belum siap dipublikasikan.',409,'JOB_NOT_READY');
        $this->auth->assertPublishClasses($user,(int)$job->id_mapel,[$classId]);
        $story=json_decode((string)$job->storyboard_json,true);
        $isi="<h3>".htmlspecialchars($job->title)."</h3><p>Materi video AI: ".htmlspecialchars((string)($story['topic']??''))."</p>";
        if(!empty($job->package_path))$isi.='<p><a href="'.base_url($job->package_path).'">Unduh paket slide &amp; narasi</a></p>';
        if(!empty($job->mp4_path))$isi.='<video controls src="'.base_url($job->mp4_path).'"></video>';
        $this->ci->db->insert('kelas_materi',[
            'id_tp'=>(int)$job->id_tp,'id_smt'=>(int)$job->id_smt,'kode_materi'=>'AI-V'.(int)$job->id,
            'id_guru'=>(int)$job->id_guru,'materi_kelas'=>serialize([$classId]),
            'id_mapel'=>(int)$job->id_mapel,'kode_mapel'=>'AI',
            'judul_materi'=>$job->title,'isi_materi'=>$isi,'status'=>1,'jenis'=>1,
            'created_on'=>date('Y-m-d H:i:s'),'tgl_mulai'=>date('Y-m-d H:i:s'),
        ]);
        $materialId=(int)$this->ci->db->insert_id();
        $this->ci->db->where('id',(int)$job->id)->update('ai_video_jobs',['status'=>'published','published_at'=>date('Y-m-d H:i:s')]);
        return ['job_id'=>(int)$job->id,'material_id'=>$materialId,'status'=>'published'];
    }
}
