<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Saas_legal_doc_service
{
    protected $ci;
    protected $master;
    protected $backoffice;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';$user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';$pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';$db=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $this->master=$this->ci->load->database(['dsn'=>'','hostname'=>$host,'username'=>$user,'password'=>$pass,'database'=>$db,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
        $this->backoffice=$this->ci->saas_backoffice;
        $this->ensureTable();
    }

    protected function ensureTable(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_legal_documents (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            doc_type VARCHAR(40) NOT NULL,
            tenant_id INT UNSIGNED NULL,
            partner_id BIGINT UNSIGNED NULL,
            title VARCHAR(255) NOT NULL,
            parties_json TEXT NULL,
            content_html MEDIUMTEXT NULL,
            docx_path VARCHAR(255) NULL,
            archive_scan_path VARCHAR(255) NULL,
            status ENUM('draft','sent','signed') NOT NULL DEFAULT 'draft',
            created_by INT UNSIGNED NULL,
            sent_at DATETIME NULL,
            signed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_type_status(doc_type,status), KEY idx_tenant(tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function generate(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $type=(string)($input['doc_type']??'');
        $allowed=['pks_spk','mou_moa','partner_agreement','domain_sch_id','bast'];
        if(!in_array($type,$allowed,true))throw new RuntimeException('Jenis dokumen legal tidak valid.');
        $tenantId=(int)($input['tenant_id']??0);$partnerId=(int)($input['partner_id']??0);
        $tenant=$tenantId?$this->master->get_where('saas_tenants',['id'=>$tenantId])->row():null;
        $partner=$partnerId?$this->master->get_where('saas_partners',['id'=>$partnerId])->row():null;
        $school=$tenant?(string)$tenant->nama_sekolah:mb_substr(trim((string)($input['school_name']??'Sekolah Mitra')),0,160);
        $partnerName=$partner?(string)$partner->nama:mb_substr(trim((string)($input['partner_name']??'Mitra')),0,160);
        $date=date('d F Y');
        $titles=[
            'pks_spk'=>'PKS/SPK Langganan Sekolah & SLA Kepatuhan UU PDP',
            'mou_moa'=>'MoU/MoA Aliansi Strategis Asosiasi/Jaringan',
            'partner_agreement'=>'Perjanjian Kemitraan Reseller/Implementator',
            'domain_sch_id'=>'Surat Permohonan & Kuasa Pengelolaan Domain .sch.id',
            'bast'=>'Berita Acara Serah Terima Sistem & Pelatihan 3 Hari',
        ];
        $bodies=[
            'pks_spk'=>"<h2>Pasal 1 — Objek</h2><p>PT penyedia menyediakan layanan NOS untuk {$school}. Peserta didik, orang tua, dan data pembelajaran sepenuhnya milik sekolah.</p><h2>Pasal 2 — Privasi & UU PDP</h2><p>Sekolah tetap sebagai pengendali data; penyedia hanya pemroses terotorisasi sesuai tujuan layanan dan tidak menjual data.</p><h2>Pasal 3 — SLA</h2><p>Gangguan kritis ditangani minimal 15 menit pertama, gangguan pengaturan maksimal 4 jam, dan gangguan umum maksimal 1 jam sesuai tingkat layanan.</p>",
            'mou_moa'=>"<h2>Pasal 1 — Aliansi</h2><p>{$partnerName} dan {$school} membangun kerjasama strategis pengembangan kualitas layanan pendidikan.</p><h2>Pasal 2 — Keterbukaan & Penerapan</h2><p>Pelaksanaan mengikuti rencana bersama, ketentuan sekolah, serta regulasi pendidikan dan perlindungan data.</p>",
            'partner_agreement'=>"<h2>Pasal 1 — Kemitraan</h2><p>{$partnerName} menjadi mitra penghubung/implementator dengan alur <b>single billing</b> resmi melalui NOS.</p><h2>Pasal 2 — Larangan</h2><p>Mitra dilarang perang harga, markup fiktif anggaran BOS, atau menagih di luar faktur sekolah yang sah.</p><h2>Pasal 3 — Komisi</h2><p>Komisi hanya ready setelah invoice sekolah induk berstatus paid dan payout disahkan accounting/owner.</p>",
            'domain_sch_id'=>"<h2>Permohonan & Kuasa PANDI</h2><p>{$school} memberi kuasa kepada penanggung jawab resmi untuk mengurus pendaftaran, verifikasi, dan pengelolaan domain <b>.sch.id</b> atas nama sekolah.</p><h2>Dokumen Pendukung</h2><p>SIKMS, KTP Kepsek, Surat Permohonan Kepala Sekolah, SK Sekolah, dan surat kuasa wajib dilampirkan.</p>",
            'bast'=>"<h2>Pasal 1 — Serah Terima</h2><p>Pengelola menyerahkan akses sistem, administrasi tenant, modul yang disepakati, dan hasil pelatihan 3 hari kepada {$school}.</p><h2>Pasal 2 — Penerimaan</h2><p>Sekolah menerima sistem dalam keadaan dapat digunakan sesuai checklist BAST dan mencatat catatan minor sebagai tindak lanjut.</p>",
        ];
        $html='<html><head><meta charset="utf-8"><title>'.htmlspecialchars($titles[$type]).'</title><style>body{font-family:Arial,serif;font-size:12pt;line-height:1.55;margin:24mm}.title{text-align:center;font-size:18pt;font-weight:bold}.meta{margin:10px 0}.sign{display:flex;justify-content:space-between;margin-top:30mm}.sign div{width:40%;text-align:center}.no-break{page-break-inside:avoid}</style></head><body><div class="title">'.htmlspecialchars($titles[$type]).'</div><div class="meta"><b>Sekolah:</b> '.htmlspecialchars($school).' &nbsp; <b>Mitra:</b> '.htmlspecialchars($partnerName).'<br><b>Tanggal:</b> '.$date.'</div>'.$bodies[$type].'<div class="sign no-break"><div>Pihak Pertama<br><br><br>________________</div><div>Pihak Kedua<br><br><br>________________</div></div></body></html>';
        $dir=FCPATH.'uploads/saasowner/legal/'.date('Ym');if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new RuntimeException('Folder arsip legal tidak tersedia.');
        $base='B17-'.strtoupper($type).'-'.date('YmdHis').'-'.bin2hex(random_bytes(3));
        $docxPath='uploads/saasowner/legal/'.date('Ym').'/'.$base.'.docx';
        $this->writeDocx(FCPATH.$docxPath,$titles[$type],strip_tags(str_replace(['<h2>','</h2>','</p>'],["\n","\n","\n"],$html)));
        $this->master->insert('saas_legal_documents',['doc_type'=>$type,'tenant_id'=>$tenantId?:null,'partner_id'=>$partnerId?:null,'title'=>$titles[$type],'parties_json'=>json_encode(['school'=>$school,'partner'=>$partnerName],JSON_UNESCAPED_UNICODE),'content_html'=>$html,'docx_path'=>$docxPath,'status'=>'draft','created_by'=>(int)$actor->id]);
        $id=(int)$this->master->insert_id();
        $this->backoffice->audit($actor,'legal_document_generate','legal',(string)$id,'',['doc_type'=>$type]);
        return['id'=>$id,'doc_type'=>$type,'title'=>$titles[$type],'status'=>'draft','docx_path'=>$docxPath,'print_html'=>$html];
    }

    protected function writeDocx(string $path,string $title,string $body): void
    {
        $zip=new ZipArchive();if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Dokumen DOCX gagal dibuat.');
        $esc=fn($s)=>htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');
        $paragraphs=[];
        foreach(preg_split("/\r\n|\n|\r/",trim($body)) as$line){if(trim($line)==='')continue;$paragraphs[]='<w:p><w:r><w:t xml:space="preserve">'.$esc(trim($line)).'</w:t></w:r></w:p>';}
        $document='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'.'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t>'.$esc($title).'</w:t></w:r></w:p>'.implode('', $paragraphs).'<w:sectPr/></w:body></w:document>';
        $zip->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml',$document);
        $zip->close();
    }

    public function list(object $actor): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $query=$this->master
            ->select('d.*, t.nama_sekolah AS tenant_school, t.kode_tenant, p.nama AS partner_name')
            ->from('saas_legal_documents d')
            ->join('saas_tenants t','t.id = d.tenant_id','left')
            ->join('saas_partners p','p.id = d.partner_id','left');
        $search=trim((string)$this->ci->input->get('q'));
        $status=trim((string)$this->ci->input->get('status'));
        if($search!==''){
            $query->group_start()
                ->like('d.title',$search)
                ->or_like('t.nama_sekolah',$search)
                ->or_like('t.kode_tenant',$search)
                ->or_like('p.nama',$search)
                ->group_end();
        }
        if(in_array($status,['draft','sent','signed'],true))$query->where('d.status',$status);
        $documents=$query->order_by('d.id','DESC')->limit(50)->get()->result();
        foreach($documents as$document){
            $parties=(array)json_decode((string)$document->parties_json,true);
            $document->target_school=(string)($document->tenant_school?:($parties['school']??''));
            $document->target_partner=(string)($document->partner_name?:($parties['partner']??''));
        }
        return$documents;
    }

    public function detail(object $actor,int $id): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $row=$this->master->get_where('saas_legal_documents',['id'=>$id])->row();if(!$row)throw new RuntimeException('Dokumen tidak ditemukan.');
        return['document'=>$row,'print_html'=>(string)$row->content_html];
    }

    public function status(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $id=(int)($input['id']??0);$status=(string)($input['status']??'');
        if(!in_array($status,['draft','sent','signed'],true))throw new RuntimeException('Status dokumen tidak valid.');
        $row=$this->master->get_where('saas_legal_documents',['id'=>$id])->row();if(!$row)throw new RuntimeException('Dokumen tidak ditemukan.');
        $payload=['status'=>$status];if($status==='sent')$payload['sent_at']=date('Y-m-d H:i:s');if($status==='signed')$payload['signed_at']=date('Y-m-d H:i:s');
        $this->master->where('id',$id)->update('saas_legal_documents',$payload);$this->backoffice->audit($actor,'legal_document_status','legal',(string)$id,'',['status'=>$status]);
        return['id'=>$id,'status'=>$status];
    }

    public function archive(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $id=(int)($input['id']??0);$path=trim((string)($input['archive_scan_path']??''));
        if($id<=0||$path==='')throw new RuntimeException('Dokumen dan arsip scan wajib valid.');
        $this->master->where('id',$id)->update('saas_legal_documents',['archive_scan_path'=>mb_substr($path,0,255),'status'=>'signed','signed_at'=>date('Y-m-d H:i:s')]);
        $this->backoffice->audit($actor,'legal_document_archive','legal',(string)$id,'');
        return['id'=>$id,'status'=>'signed'];
    }

    public function docx(object $actor,int $id): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $row=$this->master->get_where('saas_legal_documents',['id'=>$id])->row();if(!$row)throw new RuntimeException('Dokumen tidak ditemukan.');
        $path=(string)$row->docx_path;if($path===''||!is_file(FCPATH.$path))throw new RuntimeException('File DOCX tidak tersedia.');
        return['bytes'=>(string)file_get_contents(FCPATH.$path),'filename'=>basename($path),'mime'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    }
}
