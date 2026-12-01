<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Saas_accounting_service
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
        $this->ensureTables();
        $this->seedCoa();
    }

    protected function ensureTables(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_coa (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(20) NOT NULL,
            name VARCHAR(160) NOT NULL,
            account_type ENUM('asset','liability','equity','revenue','expense') NOT NULL,
            normal_balance ENUM('debit','credit') NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY(id), UNIQUE KEY uq_coa_code(code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_journals (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            journal_ref VARCHAR(80) NOT NULL,
            journal_date DATE NOT NULL,
            description VARCHAR(255) NOT NULL,
            source_type VARCHAR(40) NULL,
            source_id VARCHAR(80) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_journal_ref(journal_ref), KEY idx_journal_date(journal_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_journal_lines (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            journal_id BIGINT UNSIGNED NOT NULL,
            coa_code VARCHAR(20) NOT NULL,
            debit DECIMAL(14,2) NOT NULL DEFAULT 0,
            credit DECIMAL(14,2) NOT NULL DEFAULT 0,
            memo VARCHAR(255) NULL,
            PRIMARY KEY(id), KEY idx_journal(journal_id), KEY idx_coa(coa_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_quotations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NULL,
            lead_id INT UNSIGNED NULL,
            quotation_number VARCHAR(60) NOT NULL,
            termin ENUM('monthly','semester_bos','annual','bridge_spk_bos') NOT NULL,
            setup_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            subscription_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            ai_topup_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            partner_id BIGINT UNSIGNED NULL,
            status ENUM('draft','sent','accepted','converted','cancelled') NOT NULL DEFAULT 'draft',
            valid_until DATE NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_quote_number(quotation_number), KEY idx_tenant(tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_invoices_b2b (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NULL,
            lead_id INT UNSIGNED NULL,
            quotation_id BIGINT UNSIGNED NULL,
            partner_id BIGINT UNSIGNED NULL,
            invoice_number VARCHAR(60) NOT NULL,
            termin ENUM('monthly','semester_bos','annual','bridge_spk_bos') NOT NULL,
            setup_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            subscription_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            ai_topup_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            total_amount DECIMAL(14,2) NOT NULL,
            status ENUM('draft','sent','unpaid','paid','cancelled','bridge_spk_bos') NOT NULL DEFAULT 'unpaid',
            due_date DATE NULL,
            paid_at DATETIME NULL,
            paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            payment_reference VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_invoice_number(invoice_number), KEY idx_tenant_status(tenant_id,status), KEY idx_partner(partner_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_receipts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            invoice_id BIGINT UNSIGNED NOT NULL,
            receipt_number VARCHAR(60) NOT NULL,
            received_amount DECIMAL(14,2) NOT NULL,
            payment_method VARCHAR(40) NULL,
            payment_reference VARCHAR(120) NULL,
            received_at DATETIME NOT NULL,
            received_by INT UNSIGNED NULL,
            PRIMARY KEY(id), UNIQUE KEY uq_receipt(receipt_number), UNIQUE KEY uq_invoice_receipt(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_travel_advances (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            employee_id INT UNSIGNED NOT NULL,
            employee_name VARCHAR(120) NOT NULL,
            purpose VARCHAR(255) NOT NULL,
            advance_amount DECIMAL(14,2) NOT NULL,
            status ENUM('draft','submitted','approved','paid','lpj_submitted','settled','rejected','cancelled') NOT NULL DEFAULT 'draft',
            lpj_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            lpj_json TEXT NULL,
            lpj_proof_path VARCHAR(255) NULL,
            settlement_type ENUM('none','refund_to_company','reimburse_to_employee') NULL,
            settlement_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            paid_at DATETIME NULL,
            settled_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_employee_status(employee_id,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_payroll (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            employee_id INT UNSIGNED NOT NULL,
            employee_name VARCHAR(120) NOT NULL,
            ym VARCHAR(7) NOT NULL,
            gross_salary DECIMAL(14,2) NOT NULL,
            deduction DECIMAL(14,2) NOT NULL DEFAULT 0,
            net_salary DECIMAL(14,2) NOT NULL,
            status ENUM('draft','posted','paid','cancelled') NOT NULL DEFAULT 'draft',
            paid_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_payroll(employee_id,ym), KEY idx_ym(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_tax_recap (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ym VARCHAR(7) NOT NULL,
            gross_revenue DECIMAL(14,2) NOT NULL,
            tax_rate DECIMAL(5,3) NOT NULL DEFAULT 0.500,
            tax_amount DECIMAL(14,2) NOT NULL,
            status ENUM('draft','posted','paid') NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_tax_ym(ym)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function seedCoa(): void
    {
        $rows=[
            ['1001','Kas/Bank Perusahaan','asset','debit'],['1101','Piutang Usaha Sekolah','asset','debit'],['1201','Uang Muka Dinas / Kasbon','asset','debit'],
            ['3001','Modal','equity','credit'],['4001','Pendapatan Setup & Pelatihan','revenue','credit'],['4002','Pendapatan Langganan SaaS','revenue','credit'],['4003','Pendapatan Kredit AI','revenue','credit'],
            ['5001','HPP Server & Cloud','expense','debit'],['5002','HPP Modal API AI','expense','debit'],['5003','Beban Komisi Mitra & Asosiasi','expense','debit'],['5004','Beban Perjalanan Dinas & Pelatihan','expense','debit'],['5005','Beban Gaji / Payroll Internal','expense','debit'],
            ['2001','Utang Komisi Mitra','liability','credit'],['2002','Utang Pajak PPh Final UMKM','liability','credit']
        ];
        foreach($rows as$r){$exists=$this->master->get_where('saas_coa',['code'=>$r[0]])->row();if(!$exists)$this->master->insert('saas_coa',['code'=>$r[0],'name'=>$r[1],'account_type'=>$r[2],'normal_balance'=>$r[3]]);}
    }

    protected function assertAccounting(object $actor): void
    {
        $this->backoffice->assertRole($actor,['owner','accounting']);
    }

    protected function postJournal(object $actor,string $ref,string $date,string $description,string $sourceType,string $sourceId,array $lines): array
    {
        $debit=0.0;$credit=0.0;
        foreach($lines as$l){$debit+=round((float)($l['debit']??0),2);$credit+=round((float)($l['credit']??0),2);}
        $debit=round($debit,2);$credit=round($credit,2);
        if(abs($debit-$credit)>0.001)throw new RuntimeException('Jurnal tidak seimbang.');
        $this->master->trans_begin();
        try{
            $exists=$this->master->get_where('saas_journals',['journal_ref'=>$ref])->row();
            if($exists){$this->master->trans_commit();return['id'=>(int)$exists->id,'debit'=>$debit,'credit'=>$credit,'balanced'=>true,'idempotent'=>true];}
            $this->master->insert('saas_journals',['journal_ref'=>$ref,'journal_date'=>$date,'description'=>$description,'source_type'=>$sourceType,'source_id'=>$sourceId,'created_by'=>(int)$actor->id]);
            $jid=(int)$this->master->insert_id();
            foreach($lines as$l){
                $code=trim((string)($l['coa_code']??''));if(!$this->master->get_where('saas_coa',['code'=>$code])->row())throw new RuntimeException('COA tidak ditemukan.');
                $this->master->insert('saas_journal_lines',['journal_id'=>$jid,'coa_code'=>$code,'debit'=>round((float)($l['debit']??0),2),'credit'=>round((float)($l['credit']??0),2),'memo'=>mb_substr((string)($l['memo']??''),0,255)]);
            }
            if(!$this->master->trans_status())throw new RuntimeException('Jurnal gagal diproses.');
            $this->master->trans_commit();
            return['id'=>$jid,'debit'=>$debit,'credit'=>$credit,'balanced'=>true,'idempotent'=>false];
        }catch(Throwable$e){$this->master->trans_rollback();throw $e;}
    }

    public function quotation(object $actor,array $input): array
    {
        $this->assertAccounting($actor);
        $number='QT-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $termin=in_array(($input['termin']??'monthly'),['monthly','semester_bos','annual','bridge_spk_bos'],true)?$input['termin']:'monthly';
        $setup=max(0,(float)($input['setup_amount']??0));$subscription=max(0,(float)($input['subscription_amount']??0));$ai=max(0,(float)($input['ai_topup_amount']??0));
        $this->master->insert('saas_quotations',['tenant_id'=>(int)($input['tenant_id']??0)?:null,'lead_id'=>(int)($input['lead_id']??0)?:null,'quotation_number'=>$number,'termin'=>$termin,'setup_amount'=>$setup,'subscription_amount'=>$subscription,'ai_topup_amount'=>$ai,'partner_id'=>(int)($input['partner_id']??0)?:null,'status'=>'draft','valid_until'=>($input['valid_until']??null)?date('Y-m-d',strtotime((string)$input['valid_until'])):date('Y-m-d',strtotime('+14 days'))]);
        $id=(int)$this->master->insert_id();$this->backoffice->audit($actor,'quotation_create','quotation',(string)$id,'');
        return['id'=>$id,'quotation_number'=>$number,'total'=>$setup+$subscription+$ai];
    }

    public function invoice(object $actor,array $input): array
    {
        $this->assertAccounting($actor);
        $qid=(int)($input['quotation_id']??0);$quote=$qid?$this->master->get_where('saas_quotations',['id'=>$qid])->row():null;
        $termin=in_array(($input['termin']??($quote->termin??'monthly')),['monthly','semester_bos','annual','bridge_spk_bos'],true)?($input['termin']??$quote->termin):'monthly';
        $setup=max(0,(float)($input['setup_amount']??($quote->setup_amount??0)));$subscription=max(0,(float)($input['subscription_amount']??($quote->subscription_amount??0)));$ai=max(0,(float)($input['ai_topup_amount']??($quote->ai_topup_amount??0)));
        $number='INV-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));$total=$setup+$subscription+$ai;
        $status=$termin==='bridge_spk_bos'?'bridge_spk_bos':'unpaid';
        $this->master->insert('saas_invoices_b2b',['tenant_id'=>(int)($input['tenant_id']??($quote->tenant_id??0))?:null,'lead_id'=>(int)($input['lead_id']??($quote->lead_id??0))?:null,'quotation_id'=>$qid?:null,'partner_id'=>(int)($input['partner_id']??($quote->partner_id??0))?:null,'invoice_number'=>$number,'termin'=>$termin,'setup_amount'=>$setup,'subscription_amount'=>$subscription,'ai_topup_amount'=>$ai,'total_amount'=>$total,'status'=>$status,'due_date'=>($input['due_date']??null)?date('Y-m-d',strtotime((string)$input['due_date'])):date('Y-m-d',strtotime('+14 days'))]);
        $id=(int)$this->master->insert_id();if($quote)$this->master->where('id',$qid)->update('saas_quotations',['status'=>'converted']);$this->backoffice->audit($actor,'invoice_create','invoice',(string)$id,'');
        return['id'=>$id,'invoice_number'=>$number,'status'=>$status,'total'=>$total];
    }

    public function receipt(object $actor,array $input): array
    {
        $this->assertAccounting($actor);
        $invoiceId=(int)($input['invoice_id']??0);$amount=round(max(0,(float)($input['amount']??0)),2);
        if($invoiceId<=0||$amount<=0)throw new RuntimeException('Invoice dan nominal wajib valid.');
        $this->master->trans_begin();
        try{
            $invoice=$this->master->query('SELECT * FROM saas_invoices_b2b WHERE id=? LIMIT 1 FOR UPDATE',[$invoiceId])->row();
            if(!$invoice)throw new RuntimeException('Invoice tidak ditemukan.');
            if($invoice->status==='paid'){
                $paidReceipt=$this->master->get_where('saas_receipts',['invoice_id'=>$invoiceId])->row();
                if(!$paidReceipt)throw new RuntimeException('Invoice ditandai lunas tanpa receipt. Rekonsiliasi diperlukan sebelum retry.');
                $paidJournal=$this->master->get_where('saas_journals',['journal_ref'=>'INV-PAID-'.$invoiceId])->row();
                $revenueJournal=$this->master->get_where('saas_journals',['journal_ref'=>'INV-REV-'.$invoiceId])->row();
                if(!$paidJournal||!$revenueJournal)throw new RuntimeException('Invoice lunas memiliki pencatatan jurnal yang belum lengkap. Rekonsiliasi diperlukan sebelum retry.');
                if(!$this->master->trans_commit())throw new RuntimeException('Pemeriksaan idempotensi receipt gagal.');
                return['id'=>(int)$paidReceipt->id,'status'=>'paid','idempotent'=>true];
            }
            $invoiceTotal=round((float)$invoice->total_amount,2);
            if(abs(round($amount,2)-$invoiceTotal)>0.001)throw new RuntimeException('Saat ini receipt hanya mendukung pelunasan tepat sesuai total invoice; cicilan dan kelebihan bayar belum didukung.');
            $existing=$this->master->get_where('saas_receipts',['invoice_id'=>$invoiceId])->row();
            if($existing)throw new RuntimeException('Receipt sudah ada tetapi invoice belum lunas. Rekonsiliasi diperlukan sebelum retry.');
            $number='RCT-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $this->master->insert('saas_receipts',['invoice_id'=>$invoiceId,'receipt_number'=>$number,'received_amount'=>$amount,'payment_method'=>mb_substr((string)($input['payment_method']??'bank'),0,40),'payment_reference'=>mb_substr((string)($input['payment_reference']??''),0,120),'received_at'=>date('Y-m-d H:i:s'),'received_by'=>(int)$actor->id]);
            $receiptId=(int)$this->master->insert_id();
            $this->master->where('id',$invoiceId)->update('saas_invoices_b2b',['status'=>'paid','paid_at'=>date('Y-m-d H:i:s'),'paid_amount'=>$amount,'payment_reference'=>mb_substr((string)($input['payment_reference']??''),0,120)]);
            $this->postJournal($actor,'INV-PAID-'.$invoiceId,date('Y-m-d'),'Pelunasan invoice '.$invoice->invoice_number,'invoice',(string)$invoiceId,[['coa_code'=>'1001','debit'=>$amount],['coa_code'=>'1101','credit'=>$amount]]);
            $this->postJournal($actor,'INV-REV-'.$invoiceId,date('Y-m-d'),'Pengakuan pendapatan invoice '.$invoice->invoice_number,'invoice',(string)$invoiceId,$this->revenueLines($invoice));
            $this->createPartnerCommissions($invoice);
            $this->master->insert('saas_owner_audit_logs',[
                'actor_id'=>(int)$actor->id,
                'actor_role'=>(string)$actor->role,
                'action'=>'invoice_paid',
                'target_type'=>'invoice',
                'target_id'=>(string)$invoiceId,
                'reason'=>'',
                'ip_address'=>isset($_SERVER['REMOTE_ADDR'])?(string)$_SERVER['REMOTE_ADDR']:null,
                'details_json'=>json_encode(['receipt_id'=>$receiptId,'amount'=>$amount],JSON_UNESCAPED_UNICODE),
            ]);
            if(!$this->master->trans_status())throw new RuntimeException('Pelunasan invoice gagal.');
            if(!$this->master->trans_commit())throw new RuntimeException('Commit pelunasan invoice gagal.');
        }catch(Throwable$e){$this->master->trans_rollback();throw $e;}
        return['id'=>$receiptId,'receipt_number'=>$number,'status'=>'paid','amount'=>$amount];
    }

    protected function revenueLines(object $invoice): array
    {
        $lines=[['coa_code'=>'1101','debit'=>round((float)$invoice->total_amount,2)]];
        $cr=[];
        if((float)$invoice->setup_amount>0)$cr[]=['coa_code'=>'4001','credit'=>(float)$invoice->setup_amount];
        if((float)$invoice->subscription_amount>0)$cr[]=['coa_code'=>'4002','credit'=>(float)$invoice->subscription_amount];
        if((float)$invoice->ai_topup_amount>0)$cr[]=['coa_code'=>'4003','credit'=>(float)$invoice->ai_topup_amount];
        if(!$cr)$cr=[['coa_code'=>'4002','credit'=>(float)$invoice->total_amount]];
        return array_merge($lines,$cr);
    }

    protected function createPartnerCommissions(object $invoice): void
    {
        $partnerId=(int)$invoice->partner_id;if(!$partnerId)return;
        $partner=$this->master->get_where('saas_partners',['id'=>$partnerId,'active'=>1])->row();if(!$partner)return;
        $commissionRows=[];
        if((float)$invoice->setup_amount>0)$commissionRows[]=['type'=>'setup','base'=>(float)$invoice->setup_amount,'percent'=>(float)$partner->setup_split_percent];
        if((float)$invoice->subscription_amount>0)$commissionRows[]=['type'=>'recurring','base'=>(float)$invoice->subscription_amount,'percent'=>(float)$partner->recurring_percent];
        foreach($commissionRows as$c){
            $amount=round($c['base']*$c['percent']/100,2);
            $this->master->insert('saas_partner_commissions',['partner_id'=>$partnerId,'tenant_id'=>(int)$invoice->tenant_id,'invoice_id'=>(int)$invoice->id,'commission_type'=>$c['type'],'base_amount'=>$c['base'],'percent'=>$c['percent'],'commission_amount'=>$amount,'status'=>'ready_to_payout']);
        }
    }

    public function travelSubmit(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting','staff_ops']);
        $id=(int)($input['id']??0);if(!$id)throw new RuntimeException('Kasbon tidak ditemukan.');
        $advance=$this->master->query('SELECT * FROM saas_travel_advances WHERE id=? LIMIT 1 FOR UPDATE',[$id])->row();
        if(!$advance)throw new RuntimeException('Kasbon tidak ditemukan.');
        if(($actor->role??'')==='staff_ops'&&(int)$advance->employee_id!==(int)$actor->id)throw new RuntimeException('FORBIDDEN');
        $lpj=max(0,(float)($input['lpj_amount']??0));$lpjJson=json_encode($input['lpj_items']??[],JSON_UNESCAPED_UNICODE);
        $this->master->where('id',$id)->update('saas_travel_advances',['lpj_amount'=>$lpj,'lpj_json'=>$lpjJson,'lpj_proof_path'=>mb_substr((string)($input['lpj_proof_path']??''),0,255),'status'=>'lpj_submitted']);
        $this->backoffice->audit($actor,'travel_lpj_submit','travel',(string)$id,'',['lpj_amount'=>$lpj]);
        return['id'=>$id,'status'=>'lpj_submitted','lpj_amount'=>$lpj];
    }

    public function travelRequest(object $actor,array $input): array
    {
        $this->backoffice->assertRole($actor,['owner','accounting','staff_ops']);
        $employeeId=(int)$actor->id;$amount=max(0,(float)($input['advance_amount']??0));$purpose=trim((string)($input['purpose']??''));
        if($amount<=0||$purpose==='')throw new RuntimeException('Jumlah dan tujuan dinas wajib diisi.');
        $this->master->insert('saas_travel_advances',['employee_id'=>$employeeId,'employee_name'=>mb_substr((string)$actor->nama,0,120),'purpose'=>mb_substr($purpose,0,255),'advance_amount'=>$amount,'status'=>'submitted']);
        $id=(int)$this->master->insert_id();$this->backoffice->audit($actor,'travel_advance_request','travel',(string)$id,'',['amount'=>$amount]);
        return['id'=>$id,'status'=>'submitted','advance_amount'=>$amount];
    }

    public function travelPay(object $actor,int $id): array
    {
        $this->assertAccounting($actor);
        $this->master->trans_begin();
        try{
            $row=$this->master->query('SELECT * FROM saas_travel_advances WHERE id=? LIMIT 1 FOR UPDATE',[$id])->row();if(!$row)throw new RuntimeException('Kasbon tidak ditemukan.');
            if($row->status==='paid'){$this->master->trans_commit();return['id'=>$id,'status'=>'paid','idempotent'=>true];}
            if(!in_array($row->status,['submitted','approved'],true))throw new RuntimeException('Kasbon belum disetujui.');
            $this->master->where('id',$id)->update('saas_travel_advances',['status'=>'paid','paid_at'=>date('Y-m-d H:i:s')]);
            if(!$this->master->trans_status())throw new RuntimeException('Pencairan kasbon gagal.');
            $this->master->trans_commit();
        }catch(Throwable$e){$this->master->trans_rollback();throw $e;}
        $journal=$this->postJournal($actor,'TRAVEL-PAY-'.$id,date('Y-m-d'),'Pencairan uang muka dinas '.$id,'travel',(string)$id,[['coa_code'=>'1201','debit'=>(float)$row->advance_amount],['coa_code'=>'1001','credit'=>(float)$row->advance_amount]]);
        $this->backoffice->audit($actor,'travel_advance_paid','travel',(string)$id,'',['journal'=>$journal]);
        return['id'=>$id,'status'=>'paid','advance_amount'=>(float)$row->advance_amount];
    }

    public function travelSettlement(object $actor,int $id): array
    {
        $this->assertAccounting($actor);
        $this->master->trans_begin();
        try{
            $row=$this->master->query('SELECT * FROM saas_travel_advances WHERE id=? LIMIT 1 FOR UPDATE',[$id])->row();if(!$row)throw new RuntimeException('Kasbon tidak ditemukan.');
            if($row->status==='settled'){$this->master->trans_commit();return['id'=>$id,'status'=>'settled','idempotent'=>true,'type'=>$row->settlement_type,'amount'=>(float)$row->settlement_amount];}
            if($row->status!=='lpj_submitted')throw new RuntimeException('LPJ belum disubmit.');
            $advance=(float)$row->advance_amount;$lpj=(float)$row->lpj_amount;$diff=round($lpj-$advance,2);
            $type=$diff>0?'reimburse_to_employee':($diff<0?'refund_to_company':'none');$amount=abs($diff);
            $this->master->where('id',$id)->update(['status'=>'settled','settlement_type'=>$type,'settlement_amount'=>$amount,'settled_at'=>date('Y-m-d H:i:s')]);
            if(!$this->master->trans_status())throw new RuntimeException('Settlement kasbon gagal.');
            $this->master->trans_commit();
        }catch(Throwable$e){$this->master->trans_rollback();throw $e;}
        $lines=[['coa_code'=>'5004','debit'=>$lpj],['coa_code'=>'1201','credit'=>$advance]];
        if($lpj>$advance)$lines[]=['coa_code'=>'1001','credit'=>$diff];
        elseif($lpj<$advance)$lines[]=['coa_code'=>'1001','debit'=>abs($diff)];
        $journal=$this->postJournal($actor,'TRAVEL-SETTLE-'.$id,date('Y-m-d'),'Settlement LPJ perjalanan dinas '.$id,'travel',(string)$id,$lines);
        $this->backoffice->audit($actor,'travel_settlement','travel',(string)$id,'',['type'=>$type,'amount'=>$amount,'journal'=>$journal]);
        return['id'=>$id,'status'=>'settled','settlement_type'=>$type,'settlement_amount'=>$amount,'lpj_amount'=>$lpj,'journal'=>$journal];
    }

    public function payroll(object $actor,array $input): array
    {
        $this->assertAccounting($actor);
        $employeeId=(int)($input['employee_id']??0);$name=trim((string)($input['employee_name']??''));$ym=(string)($input['ym']??date('Y-m'));$gross=max(0,(float)($input['gross_salary']??0));$deduction=max(0,(float)($input['deduction']??0));$net=max(0,$gross-$deduction);
        if($employeeId<=0||$name===''||$gross<=0)throw new RuntimeException('Payroll membutuhkan karyawan, nama, dan gaji pokok.');
        $this->master->insert('saas_payroll',['employee_id'=>$employeeId,'employee_name'=>mb_substr($name,0,120),'ym'=>$ym,'gross_salary'=>$gross,'deduction'=>$deduction,'net_salary'=>$net,'status'=>'draft']);
        $id=(int)$this->master->insert_id();
        $journal=$this->postJournal($actor,'PAYROLL-'.$ym.'-'.$employeeId,date('Y-m-28'),'Payroll '.$name.' '.$ym,'payroll',(string)$id,[['coa_code'=>'5005','debit'=>$net],['coa_code'=>'1001','credit'=>$net]]);
        $this->master->where('id',$id)->update('saas_payroll',['status'=>'posted']);
        $this->backoffice->audit($actor,'payroll_post','payroll',(string)$id,'',['net_salary'=>$net]);
        return['id'=>$id,'net_salary'=>$net,'journal'=>$journal];
    }

    public function profitLoss(object $actor,string $ym=''): array
    {
        $this->assertAccounting($actor);
        $ym=$ym?:date('Y-m');
        $date=substr($ym,0,7).'%';
        $rows=$this->master->select('l.coa_code,c.name,c.account_type,SUM(l.debit) debit,SUM(l.credit) credit')
            ->from('saas_journal_lines l')->join('saas_journals j','j.id=l.journal_id','inner')->join('saas_coa c','c.code=l.coa_code','inner')
            ->where('j.journal_date LIKE',$date)->group_by('l.coa_code,c.name,c.account_type')->get()->result();
        $revenue=0.0;$expense=0.0;$items=[];
        foreach($rows as$r){$net=(string)$r->account_type==='revenue'?round((float)$r->credit-(float)$r->debit,2):((string)$r->account_type==='expense'?round((float)$r->debit-(float)$r->credit,2):0);if((string)$r->account_type==='revenue')$revenue+=round((float)$r->credit-(float)$r->debit,2);if((string)$r->account_type==='expense')$expense+=round((float)$r->debit-(float)$r->credit,2);$items[]=(array)$r+(['net'=>$net]);}
        return['period'=>$ym,'revenue'=>$revenue,'expense'=>$expense,'net_profit'=>round($revenue-$expense,2),'items'=>$items];
    }

    public function balanceSheet(object $actor,string $date=''): array
    {
        $this->assertAccounting($actor);
        $date=$date?:date('Y-m-d');
        $rows=$this->master->select('l.coa_code,c.name,c.account_type,SUM(l.debit) debit,SUM(l.credit) credit')
            ->from('saas_journal_lines l')->join('saas_journals j','j.id=l.journal_id','inner')->join('saas_coa c','c.code=l.coa_code','inner')
            ->where('j.journal_date <=',$date)->group_by('l.coa_code,c.name,c.account_type')->get()->result();
        $assets=0.0;$liabilities=0.0;$equity=0.0;$items=[];
        foreach($rows as$r){$balance=(string)$r->account_type==='asset'?round((float)$r->debit-(float)$r->credit,2):round((float)$r->credit-(float)$r->debit,2);if((string)$r->account_type==='asset')$assets+=round((float)$r->debit-(float)$r->credit,2);elseif((string)$r->account_type==='liability')$liabilities+=round((float)$r->credit-(float)$r->debit,2);elseif((string)$r->account_type==='equity')$equity+=round((float)$r->credit-(float)$r->debit,2);$items[]=(array)$r+(['balance'=>$balance]);}
        $debitTotal=array_sum(array_map(fn($r)=>(float)$r->debit,$rows));
        $creditTotal=array_sum(array_map(fn($r)=>(float)$r->credit,$rows));
        $balanced=abs(round($debitTotal-$creditTotal,2))<0.001;
        return['date'=>$date,'assets'=>$assets,'liabilities'=>$liabilities,'equity'=>$equity,'debit_total'=>array_sum(array_map(fn($r)=>(float)$r->debit,$rows)),'credit_total'=>array_sum(array_map(fn($r)=>(float)$r->credit,$rows)),'balanced'=>$balanced,'items'=>$items];
    }

    public function tax(object $actor,string $period=''): array
    {
        $this->assertAccounting($actor);
        $ym=$period?:date('Y-m');
        $rows=$this->master->select('SUM(total_amount) omzet')->from('saas_invoices_b2b')->where('status','paid')->where('paid_at LIKE',$ym.'%')->get()->row();
        $gross=round((float)($rows->omzet??0),2);$tax=round($gross*0.005,2);
        $row=$this->master->get_where('saas_tax_recap',['ym'=>$ym])->row();
        if(!$row)$this->master->insert('saas_tax_recap',['ym'=>$ym,'gross_revenue'=>$gross,'tax_rate'=>0.5,'tax_amount'=>$tax,'status'=>'draft']);
        return['period'=>$ym,'gross_revenue'=>$gross,'tax_rate_percent'=>0.5,'tax_amount'=>$tax];
    }

    public function journals(object $actor,int $limit=100): array
    {
        $this->assertAccounting($actor);
        $journals=$this->master->order_by('id','DESC')->limit(max(1,min(500,$limit)))->get('saas_journals')->result();
        foreach($journals as$j)$j->lines=$this->master->get_where('saas_journal_lines',['journal_id'=>(int)$j->id])->result();
        return $journals;
    }

    public function partnerCommissions(object $actor): array
    {
        $this->assertAccounting($actor);
        return $this->master->order_by('id','DESC')->limit(500)->get('saas_partner_commissions')->result();
    }

    public function payoutCommission(object $actor,int $id): array
    {
        $this->assertAccounting($actor);
        $this->master->trans_begin();
        try{
            $row=$this->master->query('SELECT * FROM saas_partner_commissions WHERE id=? LIMIT 1 FOR UPDATE',[$id])->row();if(!$row)throw new RuntimeException('Komisi tidak ditemukan.');
            $invoice=$this->master->get_where('saas_invoices_b2b',['id'=>(int)$row->invoice_id,'status'=>'paid'])->row();if(!$invoice&&$row->status==='ready_to_payout')throw new RuntimeException('Invoice induk belum lunas.');
            if($row->status==='paid'){$this->master->trans_commit();return['id'=>$id,'status'=>'paid','idempotent'=>true];}
            if($row->status!=='ready_to_payout')throw new RuntimeException('Komisi belum siap cair.');
            $this->master->where('id',$id)->update('saas_partner_commissions',['status'=>'paid','paid_at'=>date('Y-m-d H:i:s'),'payout_reference'=>'PAY-COM-'.$id]);
            if(!$this->master->trans_status())throw new RuntimeException('Pencairan komisi gagal.');
            $this->master->trans_commit();
        }catch(Throwable$e){$this->master->trans_rollback();throw $e;}
        $this->postJournal($actor,'COMMISSION-'.$id,date('Y-m-d'),'Pencairan komisi mitra/asosiasi '.$id,'commission',(string)$id,[['coa_code'=>'5003','debit'=>(float)$row->commission_amount],['coa_code'=>'1001','credit'=>(float)$row->commission_amount]]);
        $this->backoffice->audit($actor,'partner_commission_paid','commission',(string)$id,'',['amount'=>(float)$row->commission_amount]);
        return['id'=>$id,'status'=>'paid','amount'=>(float)$row->commission_amount];
    }
}
