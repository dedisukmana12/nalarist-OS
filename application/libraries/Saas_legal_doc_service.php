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

    protected function romanMonth(int $month): string
    {
        $map=[1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
        return $map[$month]??'I';
    }

    protected function indonesianDate(?int $timestamp=null): string
    {
        $ts=$timestamp??time();
        $months=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        return date('d',$ts).' '.($months[(int)date('n',$ts)]??date('F',$ts)).' '.date('Y',$ts);
    }

    protected function documentNumber(string $type): string
    {
        $count=0;
        try{
            $count=(int)$this->master->count_all('saas_legal_documents');
        }catch(Throwable $e){
            $count=0;
        }
        $seq=str_pad((string)($count+1),3,'0',STR_PAD_LEFT);
        $tag=strtoupper(preg_replace('/[^A-Za-z0-9]/','',$type));
        return "{$seq}/NOS-LEGAL/{$tag}/".$this->romanMonth((int)date('n')).'/'.date('Y');
    }

    protected function officialLetterheadHtml(string $docNumber,string $dateId): string
    {
        $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        return '<div class="letterhead">'
            .'<div class="lh-brand">NALARIST OS — DIVISI SOLUSI PENDIDIKAN &amp; TRANSFORMASI DIGITAL SEKOLAH</div>'
            .'<div class="lh-contact">WhatsApp Resmi: +62 851-7521-2285 | Email: halo@nalarist.id</div>'
            .'<div class="lh-number">NOMOR: '.$esc($docNumber).' &bull; Tanggal: '.$esc($dateId).'</div>'
            .'</div>';
    }

    protected function partyIdentityTableHtml(array $rows): string
    {
        $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $trs='';
        foreach($rows as $label=>$value){
            $trs.='<tr class="meta-row"><th style="width:34%;text-align:left">'.$esc($label).'</th><td>'.$esc((string)$value).'</td></tr>';
        }
        return '<table class="meta-table"><tbody>'.$trs.'</tbody></table>';
    }

    protected function resolveTenantOptionalContext(?object $tenant,int $tenantId,string $schoolFallback): array
    {
        $getValue=static function(object $row,array $fields,$fallback='—'): string {
            foreach($fields as $field)if(isset($row->$field)&&trim((string)$row->$field)!=='')return trim((string)$row->$field);
            return (string)$fallback;
        };
        if(!$tenant){
            return [
                'school'=>$schoolFallback,
                'tenant_code'=>'—',
                'level'=>'—',
                'package_name'=>'Sesuai Penawaran Resmi (Dynamic Catalog)',
                'capacity'=>'—',
                'ai_quota'=>'—',
                'domain'=>'',
                'app_url'=>'—',
                'portal_url'=>'—',
            ];
        }
        $domain=$getValue($tenant,['primary_domain'],'');
        if($domain===''&&$tenantId>0&&$this->master->table_exists('saas_domains')){
            $fields=$this->master->list_fields('saas_domains');
            $domainColumn=null;
            foreach(['domain','hostname','domain_name','fqdn'] as $field)if(in_array($field,$fields,true)){$domainColumn=$field;break;}
            if($domainColumn){
                $query=$this->master->select($domainColumn)->where('tenant_id',$tenantId);
                foreach(['is_primary','is_default','primary_domain'] as $primaryField)if(in_array($primaryField,$fields,true)){$query->order_by($primaryField,'DESC');break;}
                $domainRow=$query->limit(1)->get('saas_domains')->row();
                $domain=$domainRow?(string)$domainRow->$domainColumn:'';
            }
        }
        $parsedDomain=$domain!==''?parse_url(strpos($domain,'://')===false?'https://'.$domain:$domain,PHP_URL_HOST):'';
        $domain=$parsedDomain?strtolower((string)$parsedDomain):'';
        $package=null;
        if(isset($tenant->package_id)&&(int)$tenant->package_id>0){
            $package=$this->master->get_where('saas_packages',['id'=>(int)$tenant->package_id])->row();
        }
        return [
            'school'=>(string)$tenant->nama_sekolah,
            'tenant_code'=>$getValue($tenant,['kode_tenant']),
            'level'=>$getValue($tenant,['jenjang']),
            'package_name'=>$package?$getValue($package,['package_name','nama_paket'],$getValue($tenant,['package_name','nama_paket'])):$getValue($tenant,['package_name','nama_paket']),
            'capacity'=>$getValue($tenant,['max_siswa','kapasitas_siswa','student_capacity','student_count','jumlah_siswa'],$package?$getValue($package,['max_siswa']):'—'),
            'ai_quota'=>$package?$getValue($package,['ai_quota_monthly','ai_quota']):$getValue($tenant,['ai_quota_monthly','ai_quota']),
            'domain'=>$domain,
            'app_url'=>$domain!==''?'https://'.$domain.'/app':'—',
            'portal_url'=>$domain!==''?'https://'.$domain.'/app/public/portal':'—',
        ];
    }

    public function generate(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
        $type=(string)($input['doc_type']??'');
        $allowed=['pks_spk','pks','mou_moa','partner_agreement','reseller','domain_sch_id','bast','nda','dpa','uat_checklist','training_syllabus','training_certificate'];
        if(!in_array($type,$allowed,true))throw new RuntimeException('Jenis dokumen legal tidak valid.');
        $canonicalType=['pks'=>'pks_spk','reseller'=>'partner_agreement'][$type]??$type;

        $tenantId=(int)($input['tenant_id']??0);$partnerId=(int)($input['partner_id']??0);
        $tenant=$tenantId?$this->master->get_where('saas_tenants',['id'=>$tenantId])->row():null;
        if(in_array($canonicalType,['uat_checklist','training_syllabus','training_certificate'],true)&&!$tenant)throw new RuntimeException('Sekolah tenant wajib dipilih untuk dokumen implementasi dan pelatihan.');
        $partner=$partnerId?$this->master->get_where('saas_partners',['id'=>$partnerId])->row():null;
        $school=$tenant?(string)$tenant->nama_sekolah:mb_substr(trim((string)($input['school_name']??'Sekolah Mitra')),0,160);
        $partnerName=$partner?(string)$partner->nama:mb_substr(trim((string)($input['partner_name']??'Mitra Resmi Nalarist OS')),0,160);
        $date=$this->indonesianDate();
        $docNumber=$this->documentNumber($canonicalType);

        $titles=[
            'pks_spk'=>'Perjanjian Kerja Sama (PKS/SPK) Langganan Platform Nalarist OS & SLA Kepatuhan UU PDP',
            'mou_moa'=>'Nota Kesepahaman (MoU/MoA) Aliansi Strategis Transformasi Digital Pendidikan',
            'partner_agreement'=>'Perjanjian Kemitraan Reseller / Implementator Resmi Nalarist OS',
            'domain_sch_id'=>'Surat Permohonan & Kuasa Pengelolaan Domain Resmi .sch.id',
            'bast'=>'Berita Acara Serah Terima (BAST) Sistem Nalarist OS & Pelatihan Intensif 3 Hari (32 JP)',
            'nda'=>'Perjanjian Kerahasiaan (Non-Disclosure Agreement / NDA) Data & Sistem Sekolah',
            'dpa'=>'Perjanjian Pemrosesan Data Pribadi (Data Processing Agreement / DPA) — Kepatuhan UU PDP No. 27/2022',
            'uat_checklist'=>'Checklist Verifikasi & Validasi Uji Fungsi (UAT) Sekolah',
            'training_syllabus'=>'Silabus, Kurikulum & Guiderail Trainer Pelatihan 3 Hari (32 JP)',
            'training_certificate'=>'Sertifikat Kompetensi Pelatihan Digital Guru & TU (32 JP)',
        ];

        $docxRows=[];$documentParties=[];
        if($canonicalType==='uat_checklist'){
            $uat=$this->buildUatChecklist($actor,$tenant,$tenantId,$input,$date,$docNumber);
            $html=$uat['html'];
            $docxRows=$uat['docx_rows'];
            $documentParties=$uat['parties'];
        }elseif($canonicalType==='training_syllabus'){
            $syllabus=$this->buildTrainingSyllabus($actor,$tenant,$tenantId,$input,$date,$docNumber);
            $html=$syllabus['html'];$docxRows=$syllabus['docx_rows'];
            $documentParties=$syllabus['parties'];
        }elseif($canonicalType==='training_certificate'){
            $certificate=$this->buildTrainingCertificate($actor,$tenant,$tenantId,$input,$date,$docNumber);
            $html=$certificate['html'];$docxRows=$certificate['docx_rows'];
            $documentParties=$certificate['parties'];
        }else{
            $ctx=$this->resolveTenantOptionalContext($tenant,$tenantId,$school);
            $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            $identityRows=[
                'Pihak Pertama (Penyedia)'=>'Nalarist OS — Divisi Solusi Pendidikan & Transformasi Digital Sekolah',
                'Pihak Kedua (Sekolah / Mitra)'=>$canonicalType==='partner_agreement'?$partnerName:$ctx['school'],
                'Kode Tenant / Domain Aplikasi'=>$ctx['tenant_code'].' / '.$ctx['app_url'],
                'Jenjang / Paket Layanan Aktif'=>$ctx['level'].' / '.$ctx['package_name'],
            ];
            if(in_array($canonicalType,['mou_moa','partner_agreement'],true)){
                $identityRows['Nama Mitra / Asosiasi']=$partnerName;
                if($partner&&isset($partner->payout_mode)){
                    $identityRows['Skema Dompet Komisi']=strtolower((string)$partner->payout_mode)==='saved'
                        ?'Tabungan Kemitraan (Saved Wallet)'.($partner->saving_goal_label?' — '.$partner->saving_goal_label:'')
                        :'Pencairan Langsung (Direct Wallet)';
                }
            }
            $identityTable=$this->partyIdentityTableHtml($identityRows);
            $bodyHtml=$this->buildCorporateLegalNarrative($canonicalType,$ctx,$partnerName,$partner,$date,$docNumber,$identityTable,$actor);
            $html=$this->officialHtml($titles[$canonicalType],$bodyHtml);
        }

        $dir=FCPATH.'uploads/saasowner/legal/'.date('Ym');if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new RuntimeException('Folder arsip legal tidak tersedia.');
        $base='B17-'.strtoupper($type).'-'.date('YmdHis').'-'.bin2hex(random_bytes(3));
        $docxPath='uploads/saasowner/legal/'.date('Ym').'/'.$base.'.docx';
        $this->writeDocx(FCPATH.$docxPath,$titles[$canonicalType],$html,$docxRows);
        $parties=['school'=>$school,'partner'=>$partnerName,'doc_number'=>$docNumber];
        $parties=array_merge($parties,$documentParties);
        $this->master->insert('saas_legal_documents',['doc_type'=>$type,'tenant_id'=>$tenantId?:null,'partner_id'=>$partnerId?:null,'title'=>$titles[$canonicalType],'parties_json'=>json_encode($parties,JSON_UNESCAPED_UNICODE),'content_html'=>$html,'docx_path'=>$docxPath,'status'=>'draft','created_by'=>(int)$actor->id]);
        $id=(int)$this->master->insert_id();
        $this->backoffice->audit($actor,'legal_document_generate','legal',(string)$id,'',['doc_type'=>$type,'doc_number'=>$docNumber]);
        return['id'=>$id,'doc_type'=>$type,'doc_number'=>$docNumber,'title'=>$titles[$canonicalType],'status'=>'draft','docx_path'=>$docxPath,'print_html'=>$html];
    }

    protected function buildCorporateLegalNarrative(string $canonicalType,array $ctx,string $partnerName,?object $partner,string $date,string $docNumber,string $identityTable,object $actor): string
    {
        $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $school=$esc($ctx['school']);
        $partnerEsc=$esc($partnerName);
        $appUrl=$esc($ctx['app_url']);
        $pkg=$esc($ctx['package_name']);
        $ownerName=$esc(trim((string)($actor->nama??'Direktur Utama Nalarist OS'))?:'Direktur Utama Nalarist OS');
        $letterhead=$this->officialLetterheadHtml($docNumber,$date);
        $opening='<p>Pada hari ini, tanggal <b>'.$esc($date).'</b>, Para Pihak yang identitasnya tercantum dalam tabel di bawah ini sepakat untuk mengikatkan diri dalam perjanjian resmi yang tunduk pada ketentuan hukum Negara Kesatuan Republik Indonesia:</p>'.$identityTable;

        $signSchool='<table class="sign-table"><tbody><tr class="sign-row">'
            .'<td><b>PIHAK PERTAMA</b><br>Nalarist OS (Penyedia Platform)<br><br><br><br><u><b>'.$ownerName.'</b></u><br>Direktur / Lead Implementator</td>'
            .'<td><b>PIHAK KEDUA</b><br>'.$school.'<br><span class="materai">[ Materai Rp10.000 &amp; Stempel Resmi ]</span><br><br><br><u><b>Kepala Sekolah / Pimpinan</b></u><br>NIP / NIY: ________________________</td>'
            .'</tr></tbody></table>';

        $signPartner='<table class="sign-table"><tbody><tr class="sign-row">'
            .'<td><b>PIHAK PERTAMA</b><br>Nalarist OS (Prinsipal Platform)<br><br><br><br><u><b>'.$ownerName.'</b></u><br>Direktur Utama Nalarist OS</td>'
            .'<td><b>PIHAK KEDUA</b><br>'.$partnerEsc.'<br><span class="materai">[ Materai Rp10.000 &amp; Stempel ]</span><br><br><br><u><b>Pimpinan / Perwakilan Mitra</b></u><br>NIK / NPWP: ________________________</td>'
            .'</tr></tbody></table>';

        switch($canonicalType){
            case 'pks_spk':
                $clauses=
                    '<h2>Pasal 1 — Ruang Lingkup Layanan 20 Modul Terintegrasi</h2>'
                    .'<p>Pihak Pertama menyediakan akses platform manajemen sekolah terpadu <b>Nalarist OS</b> untuk Pihak Kedua (<b>'.$school.'</b>) pada alamat resmi <b>'.$appUrl.'</b> dengan paket aktif <b>'.$pkg.'</b>, mencakup 20 modul operasional: Setup Wizard, Data Master &amp; Smart Import Dapodik/EMIS, Kepegawaian GTK, Presensi Gerbang QR &amp; Notifikasi WhatsApp, Keselamatan Siswa &amp; TPPK, Penjadwalan Otomatis &amp; E-Learning, Kurikulum &amp; Ekspor Word (.docx), Ujian CBT &amp; Live Proktor, Rapor Digital multi-kurikulum, Keuangan SPP/BYOG, RKAS/BKU/Payroll, Studio AI Guru, BK &amp; Kesiswaan, E-Perpustakaan, Sarpras KIR/BMN, Humas/PPID, E-Surat QR, UKS/Tahfidz, Website &amp; PPDB Online, serta Portal Siswa/Orang Tua.</p>'
                    .'<h2>Pasal 2 — Implementasi &amp; Pelatihan On-the-Spot 3 Hari (32 JP)</h2>'
                    .'<p>Pihak Pertama melaksanakan pendampingan implementasi langsung (<i>on-the-spot</i>) atau hybrid terstruktur selama 3 (tiga) hari kerja setara 32 Jam Pelajaran (32 JP @ 45 menit) meliputi migrasi data pokok, simulasi operasional harian, pelatihan guru/TU/bendahara, serta uji petik fungsi (UAT) hingga penandatanganan BAST Go-Live.</p>'
                    .'<h2>Pasal 3 — Kepemilikan Data Sekolah &amp; Kepatuhan UU PDP No. 27/2022</h2>'
                    .'<p>Seluruh data peserta didik, orang tua, GTK, nilai akademik, soal ujian, dan transaksi keuangan sekolah sepenuhnya adalah milik Pihak Kedua selaku <b>Pengendali Data Pribadi</b>. Pihak Pertama bertindak sebagai <b>Pemroses Data Pribadi</b> terotorisasi berdasarkan Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) dan dilarang keras memperjualbelikan atau memanfaatkan data di luar tujuan layanan.</p>'
                    .'<h2>Pasal 4 — Jaminan Ekspor Data 30 Hari (Zero Lock-In)</h2>'
                    .'<p>Pihak Pertama menjamin prinsip <i>Zero Vendor Lock-In</i>. Apabila kerja sama berakhir atau Pihak Kedua menghendaki penghentian layanan, Pihak Pertama wajib menyediakan fasilitas ekspor seluruh data sekolah dalam format terbuka (CSV/JSON/SQL/DOCX) selama masa tenggang <b>30 (tiga puluh) hari kalender</b> tanpa biaya tebusan.</p>'
                    .'<h2>Pasal 5 — Penagihan Tunggal (Single Billing) &amp; Etika Anti-Markup BOS</h2>'
                    .'<p>Seluruh penagihan biaya setup, langganan, dan top-up kredit AI dilakukan melalui mekanisme <b>Single Billing</b> resmi dari Nalarist OS sesuai katalog paket yang disepakati. Para Pihak berkomitmen penuh menjaga integritas anggaran pendidikan (Dana BOS/BOP/Yayasan) dan melarang segala bentuk <i>markup</i> fiktif maupun pungutan di luar faktur resmi.</p>'
                    .'<h2>Pasal 6 — Service Level Agreement (SLA) &amp; Pencadangan Terenkripsi</h2>'
                    .'<p>Pihak Pertama menjaga ketersediaan sistem dengan target uptime 99,5%, pencadangan basis data terisolasi harian terenkripsi, serta SLA penanganan tiket: Level 3 Kritis (server/CBT terhenti) direspons maksimal 15 menit, Level 1 Umum maksimal 1 jam, dan Level 2 Konfigurasi maksimal 4 jam pada jam kerja operasional sekolah.</p>';
                return '<div class="title"><h1>PERJANJIAN KERJA SAMA (PKS / SPK)</h1><p>Langganan Platform Nalarist OS &amp; SLA Kepatuhan UU PDP</p></div>'.$letterhead.$opening.$clauses.$signSchool;

            case 'bast':
                $clauses=
                    '<h2>Pasal 1 — Objek Serah Terima Sistem &amp; Pelatihan</h2>'
                    .'<p>Pihak Pertama menyerahkan kepada Pihak Kedua (<b>'.$school.'</b>) akses penuh sistem produksi Nalarist OS pada tautan <b>'.$appUrl.'</b> dengan paket aktif <b>'.$pkg.'</b> beserta akun Administrator Sekolah, hasil migrasi data awal Dapodik/EMIS, serta laporan penyelesaian Pelatihan Intensif 3 Hari (32 JP).</p>'
                    .'<h2>Pasal 2 — Verifikasi Uji Fungsi (UAT 20 Modul)</h2>'
                    .'<p>Para Pihak telah melaksanakan pemeriksaan bersama terhadap fungsi inti aplikasi sesuai Checklist Uji Fungsi (UAT) 20 Modul Nalarist OS, meliputi presensi gerbang QR, jurnal KBM, ujian CBT, rapor digital, keuangan siswa, dan portal orang tua.</p>'
                    .'<h2>Pasal 3 — Status Operasional Go-Live &amp; Catatan Tindak Lanjut</h2>'
                    .'<p>Dengan ditandatanganinya Berita Acara Serah Terima ini, sistem dinyatakan layak operasional (<i>Go-Live</i>). Apabila terdapat catatan penyesuaian minor, tim implementasi Pihak Pertama menindaklanjuti sesuai SLA bantuan teknis tanpa menghambat operasional harian sekolah.</p>'
                    .'<h2>Pasal 4 — Serah Terima Hak Akses &amp; Keamanan Kredensial</h2>'
                    .'<p>Pihak Kedua bertanggung jawab menjaga kerahasiaan kata sandi Administrator Sekolah, melakukan penggantian kata sandi awal setelah serah terima, dan mengatur hak akses internal bagi Kepala Sekolah, Guru, Operator, dan Bendahara sesuai peran masing-masing.</p>'
                    .'<h2>Pasal 5 — Dukungan Pasca-Implementasi &amp; Backup</h2>'
                    .'<p>Setelah BAST ditandatangani, Pihak Kedua berhak atas layanan Helpdesk SLA 3-Level dan pencadangan data terenkripsi berkala selama masa berlangganan aktif.</p>'
                    .'<h2>Pasal 6 — Penutup</h2>'
                    .'<p>Berita Acara Serah Terima ini dibuat dalam rangkap 2 (dua) bermaterai cukup yang memiliki kekuatan pembuktian yang sama bagi Para Pihak.</p>';
                return '<div class="title"><h1>BERITA ACARA SERAH TERIMA (BAST)</h1><p>Implementasi Sistem Nalarist OS &amp; Pelatihan 3 Hari (32 JP)</p></div>'.$letterhead.$opening.$clauses.$signSchool;

            case 'partner_agreement':
                $setupRate=$partner?(float)($partner->setup_rate??$partner->setup_split_percent??0):0;
                $recRate=$partner?(float)($partner->recurring_rate??$partner->recurring_percent??0):0;
                $walletMode=$partner&&strtolower((string)($partner->payout_mode??'direct'))==='saved'
                    ?'Mode Ditabung (Saved Wallet'.($partner->saving_goal_label?' — Target: '.$esc($partner->saving_goal_label):'').')'
                    :'Mode Pencairan Langsung (Direct Wallet)';
                $clauses=
                    '<h2>Pasal 1 — Penunjukan &amp; Status Kemitraan</h2>'
                    .'<p>Pihak Pertama menunjuk Pihak Kedua (<b>'.$partnerEsc.'</b>) sebagai Mitra Resmi (Referral / Implementator / Asosiasi) untuk memperkenalkan, mendampingi demo, dan membantu implementasi Nalarist OS di satuan pendidikan sesuai wilayah atau jaringan binaan.</p>'
                    .'<h2>Pasal 2 — Mekanisme Single Billing &amp; Transparansi Faktur</h2>'
                    .'<p>Seluruh transaksi langganan sekolah wajib menggunakan alur <b>Single Billing</b> resmi dari Pihak Pertama. Mitra dilarang menerbitkan faktur atas nama pribadi, memungut biaya di luar ketentuan resmi, atau mengubah harga di luar katalog paket dinamis Nalarist OS tanpa persetujuan tertulis.</p>'
                    .'<h2>Pasal 3 — Etika Anti-Perang Harga &amp; Anti-Markup BOS</h2>'
                    .'<p>Pihak Kedua wajib mematuhi etika bisnis bersih: dilarang melakukan perang harga yang merusak ekosistem mitra, dilarang melakukan <i>markup</i> fiktif terhadap anggaran Dana BOS/BOP sekolah, serta wajib menjaga reputasi merek Nalarist OS.</p>'
                    .'<h2>Pasal 4 — Struktur Komisi &amp; Skema Dompet Mitra</h2>'
                    .'<p>Hak komisi Pihak Kedua dihitung secara dinamis dari faktur sekolah yang telah berstatus lunas (<i>paid</i>) sesuai tarif paket yang berlaku (tarif dasar mitra tercatat: Setup '.$setupRate.'% / Recurring '.$recRate.'%). Pengelolaan saldo mengikuti pilihan dompet mitra: <b>'.$walletMode.'</b>.</p>'
                    .'<h2>Pasal 5 — Pencairan Komisi &amp; Clearance</h2>'
                    .'<p>Komisi hanya berstatus siap cair (<i>ready_to_payout</i>) atau masuk saldo tabungan (<i>saved_balance</i>) setelah pembayaran sekolah induk terverifikasi lunas dan melewati masa kliring yang ditetapkan dalam sistem backoffice Nalarist OS.</p>'
                    .'<h2>Pasal 6 — Kerahasiaan &amp; Pemutusan Kemitraan</h2>'
                    .'<p>Pihak Kedua wajib menjaga kerahasiaan data prospek dan sekolah. Pelanggaran terhadap larangan <i>markup</i>, penagihan ilegal, atau penyalahgunaan data mengakibatkan pembekuan akun mitra dan pembatalan komisi yang belum dicairkan.</p>';
                return '<div class="title"><h1>PERJANJIAN KEMITRAAN RESELLER &amp; IMPLEMENTATOR</h1><p>Ekosistem Mitra Resmi Nalarist OS</p></div>'.$letterhead.$opening.$clauses.$signPartner;

            case 'mou_moa':
                $clauses=
                    '<h2>Pasal 1 — Tujuan Aliansi Strategis</h2>'
                    .'<p>Para Pihak sepakat menjalin aliansi strategis antara Nalarist OS dengan <b>'.$partnerEsc.'</b> guna mempercepat transformasi digital tata kelola akademik, CBT, keuangan transparan, dan keselamatan siswa di lingkungan sekolah binaan (<b>'.$school.'</b>).</p>'
                    .'<h2>Pasal 2 — Ruang Lingkup Kerja Sama</h2>'
                    .'<p>Ruang lingkup meliputi sosialisasi program digitalisasi sekolah, penyelenggaraan workshop/pelatihan 32 JP bagi guru dan tenaga kependidikan, serta pendampingan implementasi berbasis standar operasional Nalarist OS.</p>'
                    .'<h2>Pasal 3 — Prinsip Keterbukaan &amp; Tata Kelola Bersih</h2>'
                    .'<p>Seluruh pelaksanaan aliansi menjunjung tinggi transparansi biaya, kepatuhan regulasi Kemendikdasmen/Kemenag, mekanisme Single Billing resmi, dan larangan keras praktik markup anggaran pendidikan.</p>'
                    .'<h2>Pasal 4 — Perlindungan Data &amp; Kekayaan Intelektual</h2>'
                    .'<p>Data sekolah binaan tetap menjadi milik masing-masing satuan pendidikan sesuai UU PDP No. 27/2022, sedangkan perangkat lunak Nalarist OS tetap merupakan hak kekayaan intelektual Pihak Pertama.</p>'
                    .'<h2>Pasal 5 — Jangka Waktu &amp; Tindak Lanjut</h2>'
                    .'<p>Nota Kesepahaman ini berlaku selama 2 (dua) tahun sejak tanggal penandatanganan dan dapat ditindaklanjuti dengan Perjanjian Kerja Sama (PKS/SPK) teknis untuk masing-masing sekolah.</p>'
                    .'<h2>Pasal 6 — Penyelesaian Perselisihan</h2>'
                    .'<p>Segala perbedaan penafsiran diselesaikan terlebih dahulu melalui musyawarah mufakat oleh perwakilan resmi Para Pihak.</p>';
                return '<div class="title"><h1>NOTA KESEPAHAMAN (MoU / MoA)</h1><p>Aliansi Strategis Transformasi Digital Sekolah</p></div>'.$letterhead.$opening.$clauses.$signPartner;

            case 'domain_sch_id':
                $clauses=
                    '<h2>Pasal 1 — Pemberian Kuasa Pengelolaan Domain .sch.id</h2>'
                    .'<p>Dengan ini <b>'.$school.'</b> memberikan kuasa penuh kepada penanggung jawab teknis resmi Nalarist OS untuk melakukan pendaftaran, verifikasi persyaratan PANDI, konfigurasi DNS, penerbitan sertifikat SSL/TLS, dan pemeliharaan domain resmi berakhiran <b>.sch.id</b> atas nama sekolah.</p>'
                    .'<h2>Pasal 2 — Kepemilikan Sah Domain oleh Sekolah</h2>'
                    .'<p>Kepemilikan hukum dan administratif domain <b>.sch.id</b> sepenuhnya tetap berada pada <b>'.$school.'</b>. Pihak Pertama hanya bertindak sebagai pengelola teknis terotorisasi selama masa langganan aktif.</p>'
                    .'<h2>Pasal 3 — Kelengkapan Dokumen Persyaratan PANDI</h2>'
                    .'<p>Pihak Kedua menyerahkan salinan dokumen resmi yang dipersyaratkan registrar PANDI, meliputi: KTP Kepala Sekolah yang masih berlaku, Surat Permohonan resmi Kepala Sekolah, SK Pendirian/Operasional Sekolah, serta Surat Kuasa pengelolaan teknis ini.</p>'
                    .'<h2>Pasal 4 — Pengalihan Akses (Handover)</h2>'
                    .'<p>Apabila sekolah menghendaki pengelolaan domain secara mandiri di kemudian hari, Pihak Pertama wajib menyerahkan kode EPP/akses DNS tanpa penahanan (Zero Lock-In).</p>'
                    .'<h2>Pasal 5 — Penutup</h2>'
                    .'<p>Surat Permohonan dan Kuasa ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya di hadapan registrar domain resmi Indonesia.</p>';
                return '<div class="title"><h1>SURAT PERMOHONAN &amp; KUASA DOMAIN .SCH.ID</h1><p>Otorisasi Pendaftaran &amp; Konfigurasi Teknis Domain Resmi Sekolah</p></div>'.$letterhead.$opening.$clauses.$signSchool;

            case 'nda':
                $clauses=
                    '<h2>Pasal 1 — Definisi Informasi Rahasia</h2>'
                    .'<p>Informasi Rahasia mencakup seluruh data siswa, data GTK, kredensial sistem, basis data terisolasi (<i>tenant database</i>), catatan keuangan internal, skrip konfigurasi, arsitektur keamanan, serta dokumen komersial yang dipertukarkan antara Pihak Pertama dan <b>'.$school.'</b>.</p>'
                    .'<h2>Pasal 2 — Kewajiban Menjaga Kerahasiaan</h2>'
                    .'<p>Masing-masing Pihak wajib menjaga kerahasiaan Informasi Rahasia dengan standar pengamanan setara atau lebih tinggi daripada perlindungan atas informasi miliknya sendiri, serta tidak mengungkapkannya kepada pihak ketiga tanpa persetujuan tertulis.</p>'
                    .'<h2>Pasal 3 — Pengecualian Pengungkapan</h2>'
                    .'<p>Kewajiban kerahasiaan tidak berlaku bagi informasi yang telah menjadi milik publik bukan karena pelanggaran perjanjian ini, atau wajib dibuka berdasarkan perintah pengadilan/otoritas hukum yang sah dengan pemberitahuan terlebih dahulu kepada Pihak pemilik data.</p>'
                    .'<h2>Pasal 4 — Keamanan Akses Bantuan Teknis</h2>'
                    .'<p>Setiap akses dukungan teknis oleh tim Pihak Pertama ke lingkungan sekolah hanya dilakukan atas permintaan atau persetujuan sekolah, tercatat dalam <i>audit log</i> keamanan, dan dibatasi waktunya.</p>'
                    .'<h2>Pasal 5 — Jangka Waktu Kewajiban Kerahasiaan</h2>'
                    .'<p>Kewajiban kerahasiaan dalam perjanjian ini tetap berlaku selama masa kerja sama dan berlanjut hingga 5 (lima) tahun setelah berakhirnya hubungan kerja sama.</p>'
                    .'<h2>Pasal 6 — Pemulihan &amp; Sanksi</h2>'
                    .'<p>Pelanggaran atas kewajiban kerahasiaan memberikan hak kepada Pihak yang dirugikan untuk menuntut penghentian pelanggaran segera serta ganti rugi sesuai ketentuan hukum yang berlaku.</p>';
                return '<div class="title"><h1>PERJANJIAN KERAHASIAAN (NDA)</h1><p>Non-Disclosure Agreement Perlindungan Data &amp; Sistem Sekolah</p></div>'.$letterhead.$opening.$clauses.$signSchool;

            case 'dpa':
            default:
                $clauses=
                    '<h2>Pasal 1 — Kedudukan Pengendali dan Pemroses Data (UU PDP)</h2>'
                    .'<p>Berdasarkan Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP), <b>'.$school.'</b> berkedudukan sebagai <b>Pengendali Data Pribadi</b> dan Nalarist OS berkedudukan sebagai <b>Pemroses Data Pribadi</b> yang memproses data semata-mata berdasarkan instruksi sah Pihak Kedua untuk operasional pendidikan.</p>'
                    .'<h2>Pasal 2 — Kategori Subjek &amp; Jenis Data Pribadi</h2>'
                    .'<p>Data yang diproses meliputi data identitas peserta didik, orang tua/wali, pendidik dan tenaga kependidikan (GTK), data presensi, catatan akademik/rapor, riwayat layanan kesehatan UKS, serta catatan administrasi pembayaran sekolah.</p>'
                    .'<h2>Pasal 3 — Keamanan Teknis, Isolasi Database &amp; Enkripsi</h2>'
                    .'<p>Pemroses Data menerapkan arsitektur <i>Single-Tenant Database Isolation</i>, enkripsi transmisi HTTPS/TLS, pengendalian akses berbasis peran (RBAC), serta pencatatan audit log untuk mencegah akses tidak sah, kebocoran, atau perusakan data.</p>'
                    .'<h2>Pasal 4 — Pemberitahuan Insiden Keamanan Data</h2>'
                    .'<p>Dalam hal terjadi kegagalan pelindungan data pribadi, Pemroses Data wajib memberitahukan kepada Pengendali Data secara tertulis paling lambat <b>2x24 jam</b> (48 jam) sejak insiden teridentifikasi disertai langkah mitigasi teknis.</p>'
                    .'<h2>Pasal 5 — Hak Subjek Data &amp; Larangan Komersialisasi</h2>'
                    .'<p>Pemroses Data membantu Pengendali Data memenuhi hak akses, perbaikan, dan penghapusan data subjek data sesuai UU PDP, serta dilarang keras menjual, menyewakan, atau melatih model publik menggunakan data pribadi milik sekolah.</p>'
                    .'<h2>Pasal 6 — Pengembalian &amp; Penghapusan Data (30 Hari)</h2>'
                    .'<p>Saat perjanjian layanan berakhir, Pemroses Data menyediakan fitur ekspor penuh selama 30 hari kalender untuk Pihak Kedua, dan selanjutnya memusnahkan salinan data aktif secara aman sesuai ketentuan retensi hukum.</p>';
                return '<div class="title"><h1>DATA PROCESSING AGREEMENT (DPA)</h1><p>Perjanjian Pemrosesan Data Pribadi — Kepatuhan UU PDP No. 27/2022</p></div>'.$letterhead.$opening.$clauses.$signSchool;
        }
    }

    protected function buildUatChecklist(object $actor,object $tenant,int $tenantId,array $input,string $date,string $docNumber=''): array
    {
        $items=[
            'Akses Link Domain Sekolah, SSL HTTPS & Login Multi-Peran',
            'Setup Wizard & Identitas Profil Sekolah/Madrasah',
            'Data Master: Periode TP/Semester, Rombel & Smart Import Dapodik/EMIS',
            'Manajemen Akun & Guru Multi-Jabatan (Guru Mapel, Wali Kelas, Waka)',
            'SDM & Kepegawaian GTK',
            'Presensi Gerbang QR Code, Jurnal KBM & Notifikasi WhatsApp',
            'Keselamatan Siswa (Deteksi Bolos Double-Gate, Gate Hold Alert, Lapor TPPK)',
            'Penjadwalan Otomatis & Ruang Kelas E-Learning',
            'Kurikulum, Perangkat Ajar & Ekspor Dokumen Word (.docx)',
            'Ujian CBT: Bank Soal, Jadwal, Pre-Generate Paket Soal & Live Proktor',
            'Penilaian & Cetak Rapor Digital (Merdeka / 8DPL / Narasi / K13 / Ekspor RDM)',
            'Keuangan Siswa: Tagihan SPP, Kasir, Kwitansi & Kas Kelas',
            'Keuangan Institusi: RKAS, Buku Kas Umum (BKU) & Payroll GTK',
            'Studio AI & Asisten AI Spesialis Jabatan Guru',
            'Bimbingan Konseling (BK) & Kesiswaan (OSIS/OSIM, Ekskul, Prestasi)',
            'E-Perpustakaan & Sirkulasi Barcode',
            'Sarana & Prasarana (Inventaris KIR/BMN & Pemeliharaan)',
            'Humas, Kemitraan MoU, Buku Tamu & PPID',
            'Operasional, E-Surat QR Verifikasi, UKS/Tahfidz & Executive Radar EWS',
            'Website Profil Sekolah, PPDB Online, Portal Siswa & Portal Orang Tua',
        ];
        $ctx=$this->tenantDocumentContext($tenant,$tenantId);
        $checkedItems=(array)($input['checked_items']??[]);
        $isBooleanList=$checkedItems!==[]&&array_keys($checkedItems)===range(0,count($checkedItems)-1)&&count(array_filter($checkedItems,static fn($value)=>is_bool($value)||in_array($value,['true','false','1','0',1,0],true)))===count($checkedItems);
        $notesInput=$input['notes']??[];
        $notes=is_array($notesInput)?$notesInput:[];
        $generalNote=trim((string)($input['general_note']??(is_string($notesInput)?$notesInput:'')));
        $picHead=mb_substr(trim((string)($input['pic_kepala_sekolah']??$input['kepala_sekolah_name']??'')),0,160);
        $picOperator=mb_substr(trim((string)($input['pic_operator']??$input['operator_name']??'')),0,160);
        $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $rows=[];$docxRows=[];
        foreach($items as$index=>$item){
            if($isBooleanList)$itemState=$checkedItems[$index]??false;
            elseif($checkedItems!==[]&&array_keys($checkedItems)===range(0,count($checkedItems)-1))$itemState=in_array($index+1,$checkedItems,true)||in_array('uat_'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT),$checkedItems,true);
            else{
                $zeroBased=array_key_exists(0,$checkedItems);
                $itemKey=$zeroBased?$index:$index+1;
                $itemState=$checkedItems[$itemKey]??$checkedItems['uat_'.str_pad((string)($index+1),2,'0',STR_PAD_LEFT)]??false;
            }
            if(is_array($itemState))$itemState=$itemState['checked']??false;
            $isChecked=in_array($itemState,[true,1,'1','true','yes','on'],true);
            $note=mb_substr(trim((string)($notes[$index]??$notes[(string)($index+1)]??'')),0,500);
            $state=$isChecked?'[✓] VALID / TERVERIFIKASI':'[  ] BELUM';
            $rows[]='<tr><td>'.($index+1).'</td><td>'.$escape($item).'</td><td>'.$escape($state).'</td><td>'.$escape($note).'</td></tr>';
            $docxRows[]=[$index+1,$item,$state,$note];
        }
        $ownerName=isset($actor->nama)?trim((string)$actor->nama):'';
        $docNumber=$docNumber!==''?$docNumber:$this->documentNumber('uat_checklist');
        $identityTable=$this->partyIdentityTableHtml([
            'Nama Sekolah'=>$ctx['school'],
            'Kode Tenant / Jenjang'=>$ctx['tenant_code'].' / '.$ctx['level'],
            'Paket Layanan / Kapasitas'=>$ctx['package_name'].' ('.$ctx['capacity'].' siswa)',
            'Kuota AI Bulanan'=>$ctx['ai_quota'],
            'Link URL Resmi Aplikasi'=>$ctx['app_url'],
            'Portal Publik Sekolah'=>$ctx['portal_url'],
            'Nama Kepala Sekolah'=>$picHead!==''?$picHead:'....................................',
            'Nama Operator / Penanggung Jawab'=>$picOperator!==''?$picOperator:'....................................',
        ]);
        $urlsHtml='<div class="urls" style="margin:8px 0"><b>Link URL Resmi Aplikasi Sekolah:</b> <a href="'.$escape($ctx['app_url']).'">'.$escape($ctx['app_url']).'</a><br><b>Portal Publik:</b> <a href="'.$escape($ctx['portal_url']).'">'.$escape($ctx['portal_url']).'</a></div>';
        $signTable='<table class="sign-table"><tbody><tr class="sign-row">'
            .'<td><b>Pihak Pertama</b><br>Tim Implementasi / Owner Nalarist OS<br><br><br><br>Nama jelas: '.($escape($ownerName)?:'________________________').'<br>Pemilik / Lead Trainer Nalarist OS<br>Tanda tangan: __________________</td>'
            .'<td><b>Pemeriksa Teknis</b><br>Operator / Koordinator IT Sekolah<br><br><br><br>Nama jelas: '.$escape($picOperator!==''?$picOperator:'________________________').'<br>NIP/NIY: ______________________<br>Tanda tangan: __________________</td>'
            .'<td><b>Pihak Kedua (Menyetujui &amp; Mengesahkan)</b><br>Kepala Sekolah / Madrasah<br><span class="materai">[ Stempel Resmi Sekolah ]</span><br><br><br>Nama jelas: '.$escape($picHead!==''?$picHead:'________________________').'<br>NIP/NIY: ______________________<br>Tanda tangan basah: ____________</td>'
            .'</tr></tbody></table>';
        $content=$this->officialLetterheadHtml($docNumber,$date)
            .'<div class="title"><h1>Berita Acara Verifikasi, Validasi &amp; Checklist Uji Fungsi (UAT) Nalarist OS</h1></div>'
            .$identityTable.$urlsHtml
            .'<h2>Checklist Verifikasi &amp; Validasi Fungsi Menu Nalarist OS</h2>'
            .'<table><thead><tr><th>No.</th><th>Fungsi Menu</th><th>Status Verifikasi</th><th>Catatan</th></tr></thead><tbody>'.implode('',$rows).'</tbody></table>'
            .($generalNote!==''?'<p><b>Catatan Umum:</b> '.$escape($generalNote).'</p>':'')
            .'<h2>Pernyataan Serah Terima</h2>'
            .'<p>Para pihak menyatakan bahwa seluruh fitur di atas telah diuji coba bersama di lingkungan live sekolah. Hasil verifikasi dan catatan yang tercantum dalam berita acara ini menjadi dasar serah terima operasional Nalarist OS kepada pihak sekolah.</p>'
            .$signTable;
        $html=$this->officialHtml('Berita Acara UAT Nalarist OS — '.$ctx['school'],$content,'','Checklist-UAT-'.rawurlencode($ctx['tenant_code']).'.html');
        return['html'=>$html,'docx_rows'=>array_merge([['No.','Fungsi Menu','Status Verifikasi','Catatan']],$docxRows),'parties'=>['tenant_code'=>$ctx['tenant_code'],'school_domain'=>$ctx['domain'],'application_url'=>$ctx['app_url'],'public_portal_url'=>$ctx['portal_url'],'pic_kepala_sekolah'=>$picHead,'pic_operator'=>$picOperator]];
    }

    protected function tenantDocumentContext(object $tenant,int $tenantId): array
    {
        $getValue=static function(object $row,array $fields,$fallback='—'): string {
            foreach($fields as$field)if(isset($row->$field)&&trim((string)$row->$field)!=='')return trim((string)$row->$field);
            return(string)$fallback;
        };
        $domain=$getValue($tenant,['primary_domain'],'');
        if($domain===''){
            $fields=$this->master->list_fields('saas_domains');$domainColumn=null;
            foreach(['domain','hostname','domain_name','fqdn']as$field)if(in_array($field,$fields,true)){$domainColumn=$field;break;}
            if(!$domainColumn)throw new RuntimeException('Kolom domain tenant tidak ditemukan untuk dokumen pelatihan.');
            $query=$this->master->select($domainColumn)->where('tenant_id',$tenantId);
            foreach(['is_primary','is_default','primary_domain']as$primaryField)if(in_array($primaryField,$fields,true)){$query->order_by($primaryField,'DESC');break;}
            $domainRow=$query->limit(1)->get('saas_domains')->row();
            $domain=$domainRow?(string)$domainRow->$domainColumn:'';
        }
        $parsedDomain=parse_url(strpos($domain,'://')===false?'https://'.$domain:$domain,PHP_URL_HOST);
        if(!$parsedDomain)throw new RuntimeException('Domain utama sekolah belum tersedia untuk dokumen pelatihan.');
        $domain=strtolower($parsedDomain);
        $package=null;
        if(isset($tenant->package_id)&&(int)$tenant->package_id>0)$package=$this->master->get_where('saas_packages',['id'=>(int)$tenant->package_id])->row();
        return[
            'school'=>(string)$tenant->nama_sekolah,
            'tenant_code'=>$getValue($tenant,['kode_tenant']),
            'level'=>$getValue($tenant,['jenjang']),
            'package_name'=>$package?$getValue($package,['package_name','nama_paket'],$getValue($tenant,['package_name','nama_paket'])):$getValue($tenant,['package_name','nama_paket']),
            'capacity'=>$getValue($tenant,['max_siswa','kapasitas_siswa','student_capacity','student_count','jumlah_siswa'],$package?$getValue($package,['max_siswa']):'—'),
            'ai_quota'=>$package?$getValue($package,['ai_quota_monthly','ai_quota']):$getValue($tenant,['ai_quota_monthly','ai_quota']),
            'domain'=>$domain,
            'app_url'=>'https://'.$domain.'/app',
            'portal_url'=>'https://'.$domain.'/app/public/portal',
        ];
    }

    protected function trainingSessions(): array
    {
        return[
            ['day'=>'Hari 1 — Fondasi, Migrasi Data & Operasional Harian','number'=>1,'time'=>'08.00–09.30','jp'=>2,'title'=>'Orientasi & Setup Wizard','practice'=>'Orientasi peran; konfigurasi identitas sekolah, tahun ajaran, logo, dan profil melalui Setup Wizard.','target'=>'Kepsek, Operator, Guru','indicator'=>'Profil dan identitas sekolah tampil benar di aplikasi.'],
            ['day'=>'Hari 1 — Fondasi, Migrasi Data & Operasional Harian','number'=>2,'time'=>'09.30–11.45','jp'=>3,'title'=>'Smart Import 5 Menit Dapodik/EMIS & Guru Multi-Jabatan','practice'=>'Validasi berkas; praktik impor data; cek rombel, akun, guru mapel, wali kelas, dan waka.','target'=>'Operator, TU, Guru, Waka','indicator'=>'Data pokok dan penugasan guru tervalidasi tanpa duplikasi.'],
            ['day'=>'Hari 1 — Fondasi, Migrasi Data & Operasional Harian','number'=>3,'time'=>'12.30–14.45','jp'=>3,'title'=>'Presensi QR, Jurnal KBM, Safety & WA Center','practice'=>'Simulasi scan QR, jurnal KBM, notifikasi, deteksi keselamatan siswa, dan alur eskalasi.','target'=>'Kepsek, Guru Piket, Guru, Operator','indicator'=>'Simulasi presensi/jurnal tercatat dan notifikasi teruji.'],
            ['day'=>'Hari 1 — Fondasi, Migrasi Data & Operasional Harian','number'=>4,'time'=>'14.45–16.15','jp'=>2,'title'=>'E-Surat QR, Sarpras, Perpus, Humas & Website/PPDB','practice'=>'Buat surat bertanda QR; catat inventaris; uji sirkulasi perpus, buku tamu, profil, dan PPDB.','target'=>'TU, Operator, Pustakawan, Tim Humas','indicator'=>'Peserta mampu membuat satu transaksi/surat dan memeriksa hasil publik.'],
            ['day'=>'Hari 2 — Akademik, AI Guru, CBT & Rapor Digital','number'=>5,'time'=>'08.00–10.15','jp'=>3,'title'=>'Kurikulum & Studio AI Estafet Perangkat Ajar','practice'=>'Petakan kurikulum; buat perangkat ajar dengan AI; tinjau, revisi, dan ekspor DOCX.','target'=>'Kepsek, Waka Kurikulum, Guru','indicator'=>'Perangkat ajar siap ditinjau dan tersimpan atas nama penyusun.'],
            ['day'=>'Hari 2 — Akademik, AI Guru, CBT & Rapor Digital','number'=>6,'time'=>'10.15–12.30','jp'=>3,'title'=>'E-Learning & Video Materi AI','practice'=>'Buat kelas, unggah materi, susun aktivitas, dan uji akses siswa ke pembelajaran digital.','target'=>'Guru, Operator, Waka Kurikulum','indicator'=>'Satu kelas dan materi dapat diakses melalui akun uji siswa.'],
            ['day'=>'Hari 2 — Akademik, AI Guru, CBT & Rapor Digital','number'=>7,'time'=>'13.15–15.30','jp'=>3,'title'=>'Ujian CBT, Pre-Generate & Live Proktor','practice'=>'Impor bank soal, jadwalkan ujian, pre-generate paket, lalu simulasikan pemantauan proktor.','target'=>'Guru, Operator CBT, Waka Kurikulum','indicator'=>'Ujian simulasi berjalan dan status peserta terlihat oleh proktor.'],
            ['day'=>'Hari 2 — Akademik, AI Guru, CBT & Rapor Digital','number'=>8,'time'=>'15.30–17.45','jp'=>3,'title'=>'Rapor Digital Merdeka/8DPL/Narasi/K13 & RDM','practice'=>'Input nilai latihan, cek capaian/narasi, cetak rapor digital, dan praktik ekspor RDM.','target'=>'Guru, Wali Kelas, Operator, Waka Kurikulum','indicator'=>'Rapor uji berhasil dipreview dan format ekspor sesuai kebutuhan.'],
            ['day'=>'Hari 3 — Keuangan, Portal Siswa/Ortu, Executive EWS & Serah Terima UAT','number'=>9,'time'=>'08.00–10.15','jp'=>3,'title'=>'Keuangan SPP/BYOG & RKAS/BKU/Payroll','practice'=>'Simulasi tagihan/kasir; kenali alur RKAS, BKU, dan rekap payroll GTK sesuai hak akses.','target'=>'Bendahara, TU, Kepsek, Operator','indicator'=>'Transaksi uji tertelusur dan ringkasan keuangan dapat diperiksa.'],
            ['day'=>'Hari 3 — Keuangan, Portal Siswa/Ortu, Executive EWS & Serah Terima UAT','number'=>10,'time'=>'10.15–11.45','jp'=>2,'title'=>'Portal Siswa & Portal Orang Tua PWA','practice'=>'Aktifkan akun demo; buka portal siswa/orang tua; uji tampilan PWA dan informasi yang tersedia.','target'=>'Operator, Guru, Perwakilan Orang Tua/Siswa','indicator'=>'Kedua portal dapat dibuka dan identitas pengguna sesuai.'],
            ['day'=>'Hari 3 — Keuangan, Portal Siswa/Ortu, Executive EWS & Serah Terima UAT','number'=>11,'time'=>'12.30–14.00','jp'=>2,'title'=>'Executive Dashboard & Radar EWS Pimpinan','practice'=>'Tinjau indikator dashboard, alarm dini, sumber data, dan tindak lanjut pimpinan.','target'=>'Kepsek, Waka, Operator','indicator'=>'Pimpinan dapat membaca indikator dan menjelaskan alur tindak lanjut.'],
            ['day'=>'Hari 3 — Keuangan, Portal Siswa/Ortu, Executive EWS & Serah Terima UAT','number'=>12,'time'=>'14.00–16.15','jp'=>3,'title'=>'Uji Petik Akhir & Penandatanganan UAT Go-Live','practice'=>'Jalankan uji petik peran/modul, catat temuan, sepakati tindak lanjut, dan tanda tangani UAT.','target'=>'Kepsek, Guru, TU, Bendahara, Operator','indicator'=>'Checklist UAT disepakati, PIC tindak lanjut jelas, berita acara ditandatangani.'],
        ];
    }

    protected function buildTrainingSyllabus(object $actor,object $tenant,int $tenantId,array $input,string $date,string $docNumber=''): array
    {
        $context=$this->tenantDocumentContext($tenant,$tenantId);
        $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $trainer=trim((string)($input['trainer_name']??$actor->nama??''));
        $head=trim((string)($input['kepala_sekolah_name']??$input['pic_kepala_sekolah']??''));
        $dates=trim((string)($input['training_dates']??''));
        $notesInput=$input['general_note']??$input['notes']??'';
        $notes=is_array($notesInput)?implode('; ',array_filter(array_map('strval',$notesInput),static fn($note)=>trim($note)!=='')):trim((string)$notesInput);
        $sessions=$this->trainingSessions();$rows=[];$docxRows=[];$currentDay='';
        foreach($sessions as$session){
            if($currentDay!==$session['day']){$currentDay=$session['day'];$rows[]='<tr class="day"><th colspan="7">'.$escape($currentDay).'</th></tr>';}
            $check='[  ]';
            $rows[]='<tr><td>'.$session['number'].'</td><td>'.$escape($session['time']).'</td><td>'.$session['jp'].'</td><td><b>'.$escape($session['title']).'</b><br>'.$escape($session['practice']).'</td><td>'.$escape($session['target']).'</td><td>'.$escape($session['indicator']).'</td><td>'.$check.'</td></tr>';
            $docxRows[]=[$session['number'],$session['time'],$session['jp'],$session['title']."\n".$session['practice'],$session['target'],$session['indicator'],$check];
        }
        $docNumber=$docNumber!==''?$docNumber:$this->documentNumber('training_syllabus');
        $identityTable=$this->partyIdentityTableHtml([
            'Nama Sekolah'=>$context['school'],
            'Kode Tenant / Jenjang'=>$context['tenant_code'].' / '.$context['level'],
            'Paket Layanan / Kapasitas'=>$context['package_name'].' ('.$context['capacity'].' siswa)',
            'Kuota AI Bulanan'=>$context['ai_quota'],
            'Link URL Aplikasi'=>$context['app_url'],
            'Portal Publik'=>$context['portal_url'],
            'Tanggal Pelatihan'=>$dates!==''?$dates:'....................................',
            'Lead Trainer / Trainer Daerah'=>$trainer!==''?$trainer:'....................................',
        ]);
        $signTable='<table class="sign-table"><tbody><tr class="sign-row">'
            .'<td><b>Lead Trainer / Trainer Daerah Nalarist OS</b><br><br><br><br>Nama jelas: '.$escape($trainer!==''?$trainer:'________________________').'<br>Tanda tangan: __________________</td>'
            .'<td><b>Kepala Sekolah / Wakil Kepala Kurikulum</b><br><span class="materai">[ Stempel Resmi Sekolah ]</span><br><br><br>Nama jelas: '.$escape($head!==''?$head:'________________________').'<br>Tanda tangan: __________________</td>'
            .'</tr></tbody></table>';
        $content=$this->officialLetterheadHtml($docNumber,$date)
            .'<header class="title"><h1>Silabus, Kurikulum &amp; Guiderail Trainer Pelatihan Intensif 3 Hari</h1><p>On-the-Spot Implementation &bull; Total 32 Jam Pelajaran (32 JP @ 45 menit)</p></header>'
            .$identityTable
            .'<p><b>Panduan Trainer:</b> Silabus ini menjadi standar pelaksanaan bagi Founder maupun Trainer Freelance Daerah. Setiap sesi wajib memuat demonstrasi, praktik langsung peserta, verifikasi hasil, dan pencatatan checklist. Sesuaikan jeda lapangan tanpa mengurangi total 32 JP.</p>'
            .'<table><thead><tr><th>Sesi</th><th>Jam</th><th>JP</th><th>Materi &amp; Praktik Wajib</th><th>Target Peserta</th><th>Indikator Keberhasilan</th><th>Checklist Trainer</th></tr></thead><tbody>'.implode('',$rows).'</tbody><tfoot><tr><th colspan="2">Total</th><th>32 JP</th><th colspan="4">3 Hari Pelatihan Intensif</th></tr></tfoot></table>'
            .($notes!==''?'<p><b>Catatan Umum:</b> '.$escape($notes).'</p>':'')
            .$signTable;
        $html=$this->officialHtml('Silabus Pelatihan Nalarist OS',$content);
        return['html'=>$html,'docx_rows'=>array_merge([['Sesi','Jam','JP','Materi & Praktik','Target Peserta','Indikator Keberhasilan','Checklist Trainer']],$docxRows),'parties'=>['trainer_name'=>$trainer,'kepala_sekolah_name'=>$head,'training_dates'=>$dates,'application_url'=>$context['app_url']]];
    }

    protected function buildTrainingCertificate(object $actor,object $tenant,int $tenantId,array $input,string $date,string $docNumber=''): array
    {
        $context=$this->tenantDocumentContext($tenant,$tenantId);
        $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $names=preg_split('/\r\n|\n|\r/',trim((string)($input['participant_name']??'')))?:[];
        $names=array_values(array_filter(array_map('trim',$names),static fn($name)=>$name!==''));
        if(!$names)throw new RuntimeException('Nama minimal satu peserta wajib diisi untuk menerbitkan sertifikat.');
        $role=trim((string)($input['participant_role']??'Guru Bidang Studi / Wali Kelas / Tenaga Administrasi Sekolah'));
        $trainer=trim((string)($input['trainer_name']??$actor->nama??''));
        $head=trim((string)($input['kepala_sekolah_name']??$input['pic_kepala_sekolah']??''));
        $dates=trim((string)($input['training_dates']??''));
        $year=date('Y');$code=preg_replace('/[^A-Za-z0-9_-]/','',$context['tenant_code']);
        $usedSerials=[];$certificates=[];
        foreach($names as$index=>$name){
            do{$serial=random_int(10000000,99999999);}while(isset($usedSerials[$serial]));
            $usedSerials[$serial]=true;
            $certificateNo='NOS-CERT/'.$year.'/'.$code.'/'.str_pad((string)$serial,8,'0',STR_PAD_LEFT);
            $certSign='<table class="sign-table"><tbody><tr class="sign-row">'
                .'<td><b>Founder / Direktur Utama Nalarist OS</b><br><br><br><br>Nama jelas: __________________<br>Tanda tangan: ________________</td>'
                .'<td><b>Kepala Sekolah / Madrasah</b><br><span class="materai">[ Stempel resmi sekolah ]</span><br><br><br>Nama jelas: '.$escape($head!==''?$head:'________________').'<br>Tanda tangan: ________________</td>'
                .'</tr></tbody></table>';
            $certificates[]='<section class="certificate"><div class="brand">NALARIST OS</div><p class="eyebrow">HALAMAN 1 — PIAGAM SERTIFIKAT RESMI</p><h1>SERTIFIKAT KOMPETENSI<br>Transformasi Digital Sekolah</h1><p class="intro">Diberikan dengan sangat baik kepada</p><h2 class="recipient">'.$escape($name).'</h2><p class="role">'.$escape($role).'</p><p>Peserta dari <b>'.$escape($context['school']).'</b> telah menyelesaikan<br><b>Pelatihan Intensif &amp; Implementasi Transformasi Digital Sekolah Berbasis AI — Nalarist OS</b><br>selama <b>3 Hari (Setara 32 Jam Pelajaran / 32 JP)</b>.</p><div class="cert-meta"><span>Nomor Seri: '.$escape($certificateNo).'</span><span>Tanggal: '.$escape($dates!==''?$dates:$date).'</span></div><p class="school-url">Sekolah: '.$escape($context['school']).' &bull; <a href="'.$escape($context['app_url']).'">'.$escape($context['app_url']).'</a></p>'.$certSign.'</section>';
        }
        $sessions=$this->trainingSessions();$transcriptRows=[];$htmlTranscript=[];
        foreach($sessions as$session){
            $predicate='Lulus Kompeten — Sangat Baik';
            $transcriptRows[]=[$session['number'],$session['title'],$session['jp'],$predicate];
            $htmlTranscript[]='<tr><td>'.$session['number'].'</td><td>'.$escape($session['title']).'</td><td>'.$session['jp'].'</td><td>'.$predicate.'</td></tr>';
        }
        $participantList=implode(', ',$names);
        $docNumber=$docNumber!==''?$docNumber:$this->documentNumber('training_certificate');
        $transcriptMeta=$this->partyIdentityTableHtml([
            'Peserta'=>$participantList,
            'Sekolah'=>$context['school'],
            'Link URL Sekolah'=>$context['app_url'],
            'Program'=>'Pelatihan Intensif & Implementasi Transformasi Digital Sekolah Berbasis AI — Nalarist OS',
            'Total Beban Belajar'=>'32 JP @ 45 menit (3 hari)',
        ]);
        $transcript='<section class="transcript"><div class="page-break"></div>'.$this->officialLetterheadHtml($docNumber,$date).'<h1>HALAMAN 2 — LAMPIRAN TRANSKRIP KURIKULUM &amp; KOMPETENSI</h1>'.$transcriptMeta.'<table><thead><tr><th>No.</th><th>Modul Kompetensi</th><th>JP</th><th>Predikat</th></tr></thead><tbody>'.implode('',$htmlTranscript).'</tbody><tfoot><tr><th colspan="2">Total</th><th>32 JP</th><th>Lulus Kompeten — Sangat Baik</th></tr></tfoot></table><p>Transkrip kompetensi ini diterbitkan sebagai lampiran portofolio Guru, Staf TU, Operator, Bendahara, PKG, angka kredit, dan akreditasi sekolah.</p><p><b>Trainer:</b> '.$escape($trainer!==''?$trainer:'________________').' &bull; <b>URL Sekolah:</b> <a href="'.$escape($context['app_url']).'">'.$escape($context['app_url']).'</a></p></section>';
        $content='<header class="title"><div>PAKET DOKUMEN IMPLEMENTASI &amp; PELATIHAN 3-in-1</div></header>'.implode('',$certificates).$transcript;
        $html=$this->officialHtml('Sertifikat Kompetensi Digital Nalarist OS',$content,'.certificate{page-break-after:always;min-height:245mm;border:8px double #245a72;padding:18mm;text-align:center;display:flex;flex-direction:column;justify-content:center}.brand{font-size:18pt;font-weight:bold;letter-spacing:3px;color:#0f766e}.eyebrow{letter-spacing:4px;font-weight:bold;margin-top:30px}.certificate h1{font-size:24pt}.recipient{font-size:26pt;border-bottom:1px solid #64748b;padding:12px}.role{font-style:italic}.cert-meta{display:flex;justify-content:space-between;margin:24px 0}.transcript{page-break-before:always}.title{text-align:center}.day{background:#e8eef5}@media print{.certificate{min-height:250mm}.transcript{page-break-before:always}}');
        return['html'=>$html,'docx_rows'=>array_merge([['No.','Modul Kompetensi','JP','Predikat']],$transcriptRows),'parties'=>['participant_names'=>$names,'participant_role'=>$role,'trainer_name'=>$trainer,'kepala_sekolah_name'=>$head,'training_dates'=>$dates,'application_url'=>$context['app_url'],'certificate_count'=>count($names)]];
    }

    protected function officialHtml(string $title,string $content,string $extraCss='',string $downloadFilename='Dokumen-NalaristOS.html'): string
    {
        $escape=htmlspecialchars($title,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $dlSafe=htmlspecialchars($downloadFilename,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $toolbar='<div class="no-print toolbar"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button><button type="button" onclick="const b=new Blob([\'<!doctype html>\'+document.documentElement.outerHTML],{type:\'text/html;charset=utf-8\'});const a=document.createElement(\'a\');a.href=URL.createObjectURL(b);a.download=\''.$dlSafe.'\';a.click();URL.revokeObjectURL(a.href)">Unduh HTML</button></div>';
        return'<!doctype html><html lang="id"><head><meta charset="utf-8"><title>'.$escape.'</title><style>body{font-family:Arial,sans-serif;line-height:1.55;color:#172033;margin:20mm;font-size:10.5pt}.letterhead{text-align:center;border-bottom:3px double #0f766e;padding-bottom:10px;margin-bottom:16px}.lh-brand{font-size:12pt;font-weight:bold;color:#0f766e;letter-spacing:0.6px}.lh-contact{font-size:9pt;color:#475569;margin-top:2px}.lh-number{font-size:9.5pt;font-weight:bold;margin-top:4px;color:#0f172a}table{width:100%;border-collapse:collapse;font-size:9.5pt;margin:12px 0}th,td{border:1px solid #94a3b8;padding:6px 8px;vertical-align:top}th{background:#e2e8f0;font-weight:bold}table.sign-table{margin-top:28px;border:none}table.sign-table td{border:none;text-align:center;padding:8px 12px;width:50%}.materai{display:inline-block;margin:6px 0;padding:4px 8px;border:1px dashed #64748b;font-size:8pt;color:#64748b}.toolbar{text-align:right;margin-bottom:16px}.toolbar button{margin-left:8px;padding:8px 14px}.title{text-align:center;margin-bottom:14px}.title h1{font-size:15pt;margin:4px 0}h2{font-size:11.5pt;margin-top:16px;margin-bottom:6px;color:#0f172a}.page-break{page-break-before:always}.no-break{break-inside:avoid}@media print{body{margin:12mm}.no-print{display:none}tr{break-inside:avoid}}'.$extraCss.'</style></head><body>'.$toolbar.$content.'</body></html>';
    }

    protected function writeDocx(string $path,string $title,string $html,array $tableRows=[]): void
    {
        $zip=new ZipArchive();
        if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true){
            throw new RuntimeException('Dokumen DOCX gagal dibuat.');
        }

        $cleanHtml=$html;
        $cleanHtml=preg_replace('#<head\b[^>]*>[\s\S]*?</head>#i','',$cleanHtml)??$cleanHtml;
        $cleanHtml=preg_replace('#<style\b[^>]*>[\s\S]*?</style>#i','',$cleanHtml)??$cleanHtml;
        $cleanHtml=preg_replace('#<script\b[^>]*>[\s\S]*?</script>#i','',$cleanHtml)??$cleanHtml;
        $cleanHtml=preg_replace('#<button\b[^>]*>[\s\S]*?</button>#i','',$cleanHtml)??$cleanHtml;

        $blocks=[];
        if(class_exists('DOMDocument')){
            $dom=new DOMDocument('1.0','UTF-8');
            $prev=libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>'.$cleanHtml,LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            $xpath=new DOMXPath($dom);
            foreach($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " no-print ") or contains(concat(" ", normalize-space(@class), " "), " toolbar ") or contains(concat(" ", normalize-space(@class), " "), " actions ")]')?:[] as $skipNode){
                if($skipNode->parentNode)$skipNode->parentNode->removeChild($skipNode);
            }

            $bodyNode=$dom->getElementsByTagName('body')->item(0)?:$dom->documentElement;
            if($bodyNode){
                $this->collectDocxBlocksFromNode($bodyNode,$blocks);
            }
        }

        if(!$blocks){
            $plain=strip_tags($cleanHtml);
            $plain=html_entity_decode($plain,ENT_QUOTES|ENT_HTML5,'UTF-8');
            $plain=str_replace("\xC2\xA0",' ',$plain);
            foreach(preg_split("/\r\n|\n|\r/",trim($plain))?:[] as $line){
                $line=trim($line);
                if($line!=='')$blocks[]=$this->docxParagraphXml($line);
            }
        }

        $document='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.implode('',$blocks).'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr></w:body>'
            .'</w:document>';

        $zip->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml',$document);
        $zip->close();
    }

    protected function normalizeDocxText(string $text): string
    {
        $decoded=html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8');
        $decoded=str_replace(["\xC2\xA0","\r"],[' ',''],$decoded);
        $decoded=preg_replace('/[ \t]+/u',' ',$decoded)??$decoded;
        return trim($decoded);
    }

    protected function escapeXml(string $text): string
    {
        return htmlspecialchars($text,ENT_XML1|ENT_COMPAT,'UTF-8');
    }

    protected function docxParagraphXml(string $text,array $opts=[]): string
    {
        $bold=!empty($opts['bold']);
        $italic=!empty($opts['italic']);
        $size=(int)($opts['size']??21);
        $align=(string)($opts['align']??'');
        $spaceBefore=(int)($opts['before']??0);
        $spaceAfter=(int)($opts['after']??100);
        $bottomBorder=!empty($opts['bottom_border']);
        $leftIndent=(int)($opts['indent']??0);

        $pPr='<w:pPr>';
        if($align!=='')$pPr.='<w:jc w:val="'.$align.'"/>';
        $pPr.='<w:spacing w:before="'.$spaceBefore.'" w:after="'.$spaceAfter.'" w:line="276" w:lineRule="auto"/>';
        if($leftIndent>0)$pPr.='<w:ind w:left="'.$leftIndent.'"/>';
        if($bottomBorder)$pPr.='<w:pBdr><w:bottom w:val="single" w:sz="12" w:space="4" w:color="0F766E"/></w:pBdr>';
        $pPr.='</w:pPr>';

        $rPr='<w:rPr><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>';
        if($bold)$rPr.='<w:b/>';
        if($italic)$rPr.='<w:i/>';
        $rPr.='</w:rPr>';

        $lines=explode("\n",$text);
        $runs='';
        foreach($lines as $idx=>$line){
            if($idx>0)$runs.='<w:r><w:br/></w:r>';
            $runs.='<w:r>'.$rPr.'<w:t xml:space="preserve">'.$this->escapeXml($line).'</w:t></w:r>';
        }
        return '<w:p>'.$pPr.$runs.'</w:p>';
    }

    protected function docxInlineRunsXml(DOMNode $node,bool $parentBold=false,bool $parentItalic=false,int $size=21): string
    {
        $runs='';
        foreach($node->childNodes as $child){
            if($child->nodeType===XML_TEXT_NODE){
                $txt=str_replace(["\xC2\xA0","\r","\n"],[' ',' ',' '],html_entity_decode($child->nodeValue??'',ENT_QUOTES|ENT_HTML5,'UTF-8'));
                $txt=preg_replace('/\s+/u',' ',$txt)??$txt;
                if($txt==='')continue;
                $rPr='<w:rPr><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>';
                if($parentBold)$rPr.='<w:b/>';
                if($parentItalic)$rPr.='<w:i/>';
                $rPr.='</w:rPr>';
                $runs.='<w:r>'.$rPr.'<w:t xml:space="preserve">'.$this->escapeXml($txt).'</w:t></w:r>';
            }elseif($child->nodeType===XML_ELEMENT_NODE){
                $tag=strtolower($child->nodeName);
                if($tag==='br'){
                    $runs.='<w:r><w:br/></w:r>';
                    continue;
                }
                $isBold=$parentBold||in_array($tag,['b','strong','th'],true);
                $isItalic=$parentItalic||in_array($tag,['i','em'],true);
                $runs.=$this->docxInlineRunsXml($child,$isBold,$isItalic,$size);
            }
        }
        return $runs;
    }

    protected function collectDocxBlocksFromNode(DOMNode $node,array &$blocks,string $parentClass=''): void
    {
        $certCount=0;
        foreach($node->childNodes as $child){
            if($child->nodeType!==XML_ELEMENT_NODE)continue;
            /** @var DOMElement $child */
            $tag=strtolower($child->nodeName);
            $class=' '.strtolower((string)$child->getAttribute('class')).' ';

            if(strpos($class,' page-break ')!==false){
                $blocks[]='<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                continue;
            }
            if($tag==='section'&&strpos($class,' certificate ')!==false){
                if($certCount>0)$blocks[]='<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                $certCount++;
                $this->collectDocxBlocksFromNode($child,$blocks,$class);
                continue;
            }
            if($tag==='div'&&strpos($class,' letterhead ')!==false){
                $lines=[];
                foreach($child->childNodes as $lhChild){
                    if($lhChild->nodeType!==XML_ELEMENT_NODE)continue;
                    $t=$this->normalizeDocxText($lhChild->textContent??'');
                    if($t!=='')$lines[]=$t;
                }
                if($lines){
                    $blocks[]=$this->docxParagraphXml(implode("\n",$lines),['bold'=>true,'size'=>20,'align'=>'center','after'=>140,'bottom_border'=>true]);
                }
                continue;
            }
            if($tag==='table'){
                $blocks[]=$this->docxTableXml($child);
                continue;
            }
            if(in_array($tag,['h1','h2','h3'],true)){
                $text=$this->normalizeDocxText($child->textContent??'');
                if($text!==''){
                    $sizes=['h1'=>28,'h2'=>24,'h3'=>22];
                    $align=($tag==='h1'||strpos($parentClass,' title ')!==false||strpos($class,' recipient ')!==false)?'center':'left';
                    $blocks[]=$this->docxParagraphXml($text,['bold'=>true,'size'=>$sizes[$tag],'align'=>$align,'before'=>140,'after'=>80]);
                }
                continue;
            }
            if($tag==='p'||$tag==='li'){
                $runs=$this->docxInlineRunsXml($child,false,strpos($class,' role ')!==false,21);
                if($runs!==''){
                    $align=(strpos($parentClass,' title ')!==false||strpos($parentClass,' certificate ')!==false)?'center':'left';
                    $pPr='<w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:before="40" w:after="100" w:line="276" w:lineRule="auto"/>';
                    if($tag==='li'){
                        $pPr.='<w:ind w:left="360"/>';
                        $runs='<w:r><w:rPr><w:sz w:val="21"/></w:rPr><w:t xml:space="preserve">• </w:t></w:r>'.$runs;
                    }
                    $pPr.='</w:pPr>';
                    $blocks[]='<w:p>'.$pPr.$runs.'</w:p>';
                }
                continue;
            }
            if(in_array($tag,['ul','ol','section','header','div'],true)){
                $hasBlockChild=false;
                foreach($child->childNodes as $sub){
                    if($sub->nodeType===XML_ELEMENT_NODE&&in_array(strtolower($sub->nodeName),['div','p','h1','h2','h3','table','ul','ol','section','header'],true)){
                        $hasBlockChild=true;break;
                    }
                }
                if($hasBlockChild){
                    $this->collectDocxBlocksFromNode($child,$blocks,$class);
                }else{
                    $runs=$this->docxInlineRunsXml($child,strpos($class,' brand ')!==false,false,21);
                    if($runs!==''){
                        $align=(strpos($parentClass,' title ')!==false||strpos($class,' title ')!==false||strpos($class,' brand ')!==false)?'center':'left';
                        $blocks[]='<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:before="40" w:after="80"/></w:pPr>'.$runs.'</w:p>';
                    }
                }
            }
        }
    }

    protected function docxTableXml(DOMElement $table): string
    {
        $class=' '.strtolower((string)$table->getAttribute('class')).' ';
        $isSignTable=strpos($class,' sign-table ')!==false;
        $tblPr='<w:tblPr><w:tblW w:w="5000" w:type="pct"/>';
        if($isSignTable){
            $tblPr.='<w:tblBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders>';
        }else{
            $tblPr.='<w:tblBorders>'
                .'<w:top w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:left w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:right w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                .'</w:tblBorders>'
                .'<w:tblCellMar><w:top w:w="80" w:type="dxa"/><w:left w:w="120" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:right w:w="120" w:type="dxa"/></w:tblCellMar>';
        }
        $tblPr.='</w:tblPr>';

        $xpath=new DOMXPath($table->ownerDocument);
        $rowNodes=$xpath->query('.//tr',$table);
        $rowsXml='';
        foreach($rowNodes?:[] as $tr){
            if(!($tr instanceof DOMElement))continue;
            $cellsXml='';
            foreach($tr->childNodes as $cell){
                if(!($cell instanceof DOMElement))continue;
                $cellTag=strtolower($cell->nodeName);
                if(!in_array($cellTag,['th','td'],true))continue;
                $isHeader=$cellTag==='th';
                $colspan=(int)$cell->getAttribute('colspan');
                $tcPr='<w:tcPr>';
                if($colspan>1)$tcPr.='<w:gridSpan w:val="'.$colspan.'"/>';
                if($isHeader&&!$isSignTable)$tcPr.='<w:shd w:val="clear" w:color="auto" w:fill="E2E8F0"/>';
                $tcPr.='</w:tcPr>';
                $runs=$this->docxInlineRunsXml($cell,$isHeader,false,19);
                if($runs==='')$runs='<w:r><w:t xml:space="preserve"> </w:t></w:r>';
                $align=$isSignTable?'center':'left';
                $cellClass=' '.strtolower((string)$cell->getAttribute('class')).' ';
                $cellAlign=strtolower((string)$cell->getAttribute('align'));
                $cellStyle=strtolower((string)$cell->getAttribute('style'));
                if($cellAlign==='right'||strpos($cellClass,' text-right ')!==false||preg_match('/text-align\s*:\s*right/',$cellStyle)){
                    $align='right';
                }elseif($cellAlign==='center'||strpos($cellClass,' text-center ')!==false||preg_match('/text-align\s*:\s*center/',$cellStyle)){
                    $align='center';
                }elseif($cellAlign==='left'||strpos($cellClass,' text-left ')!==false||preg_match('/text-align\s*:\s*left/',$cellStyle)){
                    $align='left';
                }
                $cellsXml.='<w:tc>'.$tcPr.'<w:p><w:pPr><w:jc w:val="'.$align.'"/><w:spacing w:before="20" w:after="20"/></w:pPr>'.$runs.'</w:p></w:tc>';
            }
            if($cellsXml!=='')$rowsXml.='<w:tr>'.$cellsXml.'</w:tr>';
        }
        return '<w:tbl>'.$tblPr.$rowsXml.'</w:tbl><w:p><w:pPr><w:spacing w:before="0" w:after="60"/></w:pPr></w:p>';
    }

    public function officialHtmlDocument(string $title,string $content,string $extraCss='',string $downloadFilename='Dokumen-NalaristOS.html'): string
    {
        return $this->officialHtml($title,$content,$extraCss,$downloadFilename);
    }

    public function renderHtmlToDocxBytes(string $title,string $html): string
    {
        $tmp=tempnam(sys_get_temp_dir(),'nosdocx');
        if($tmp===false)throw new RuntimeException('File sementara DOCX tidak dapat dibuat.');
        try{
            $this->writeDocx($tmp,$title,$html);
            $bytes=file_get_contents($tmp);
            if($bytes===false)throw new RuntimeException('File DOCX gagal dibaca.');
            return $bytes;
        }finally{
            if(is_file($tmp))@unlink($tmp);
        }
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
