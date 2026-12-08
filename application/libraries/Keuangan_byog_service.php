<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Keuangan_exception.php';

class Keuangan_byog_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ensureTables();
    }

    protected function ensureTables(): void
    {
        $db =& $this->ci->db;
        $db->query("CREATE TABLE IF NOT EXISTS keu_byog_config (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            provider ENUM('midtrans','xendit','duitku','tripay','custom') NOT NULL,
            merchant_code VARCHAR(120) NULL,
            api_key TEXT NULL,
            callback_secret TEXT NULL,
            admin_fee_mode ENUM('surcharge_parent','absorb_school') NOT NULL DEFAULT 'surcharge_parent',
            qris_fee_percent DECIMAL(6,3) NOT NULL DEFAULT 0.700,
            va_fee_flat DECIMAL(14,2) NOT NULL DEFAULT 5000.00,
            active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS keu_byog_checkout (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            payment_reference VARCHAR(120) NOT NULL,
            id_siswa INT NOT NULL,
            tagihan_id INT UNSIGNED NULL,
            user_id INT UNSIGNED NOT NULL,
            provider VARCHAR(40) NOT NULL,
            method VARCHAR(20) NOT NULL,
            principal DECIMAL(14,2) NOT NULL,
            fee DECIMAL(14,2) NOT NULL,
            total DECIMAL(14,2) NOT NULL,
            payload_json TEXT NULL,
            status ENUM('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
            paid_at DATETIME NULL,
            webhook_event_id VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_payment_reference(payment_reference),
            UNIQUE KEY uq_webhook_event(webhook_event_id),
            KEY idx_siswa_status(id_siswa,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function mask($value): string
    {
        $v=trim((string)$value);
        if($v==='')return '';
        $len=strlen($v);
        if($len<=8)return str_repeat('*',$len);
        return substr($v,0,4).str_repeat('*',max(4,$len-8)).substr($v,-4);
    }

    public function config($user): array
    {
        $ctx=$this->ci->api_policy->forUser($user);
        if(empty($ctx['is_admin'])&&!in_array('bendahara',$ctx['groups'],true))throw new Keuangan_exception('Konfigurasi gateway hanya untuk Admin/Bendahara.',403,'FORBIDDEN');
        $row=$this->ci->db->where('active',1)->order_by('id','DESC')->limit(1)->get('keu_byog_config')->row();
        if(!$row)return ['configured'=>false,'provider'=>'custom','merchant_code'=>'','masked_api_key'=>'','masked_callback_secret'=>'','admin_fee_mode'=>'surcharge_parent','qris_fee_percent'=>0.7,'va_fee_flat'=>5000];
        return [
            'configured'=>true,'provider'=>$row->provider,'merchant_code'=>$row->merchant_code??'',
            'masked_api_key'=>$this->mask($row->api_key),'masked_callback_secret'=>$this->mask($row->callback_secret),
            'admin_fee_mode'=>$row->admin_fee_mode,'qris_fee_percent'=>(float)$row->qris_fee_percent,'va_fee_flat'=>(float)$row->va_fee_flat,
        ];
    }

    public function saveConfig($user,array $input): array
    {
        $ctx=$this->ci->api_policy->forUser($user);
        if(empty($ctx['is_admin'])&&!in_array('bendahara',$ctx['groups'],true))throw new Keuangan_exception('Konfigurasi gateway hanya untuk Admin/Bendahara.',403,'FORBIDDEN');
        $provider=strtolower(trim((string)($input['provider']??'custom')));
        if(!in_array($provider,['midtrans','xendit','duitku','tripay','custom'],true))throw new Keuangan_exception('Provider gateway tidak valid.');
        $mode=(string)($input['admin_fee_mode']??'surcharge_parent');
        if(!in_array($mode,['surcharge_parent','absorb_school'],true))throw new Keuangan_exception('Mode biaya admin tidak valid.');
        $qris=max(0,min(10,(float)($input['qris_fee_percent']??0.7)));
        $va=max(0,min(100000,(float)($input['va_fee_flat']??5000)));
        $existing=$this->ci->db->where('active',1)->order_by('id','DESC')->limit(1)->get('keu_byog_config')->row();
        $apiKey=trim((string)($input['api_key']??''));
        $secret=trim((string)($input['callback_secret']??''));
        $payload=[
            'provider'=>$provider,'merchant_code'=>mb_substr(trim((string)($input['merchant_code']??'')),0,120),
            'admin_fee_mode'=>$mode,'qris_fee_percent'=>$qris,'va_fee_flat'=>$va,'active'=>1,
        ];
        if($apiKey!==''&&!str_contains($apiKey,'*'))$payload['api_key']=$apiKey;
        if($secret!==''&&!str_contains($secret,'*'))$payload['callback_secret']=$secret;
        if($existing)$this->ci->db->where('id',(int)$existing->id)->update('keu_byog_config',$payload);
        else{
            $payload['api_key']=$apiKey;$payload['callback_secret']=$secret;
            $this->ci->db->insert('keu_byog_config',$payload);
        }
        return $this->config($user);
    }

    protected function httpPostJson(string $url, array $payload, array $headers = []): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new Keuangan_exception('Gagal menginisialisasi koneksi gateway pembayaran.', 502, 'BYOG_GATEWAY_ERROR');
        }
        $allHeaders = array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err !== '') {
            throw new Keuangan_exception('Gagal menghubungi gateway pembayaran: ' . $err, 502, 'BYOG_GATEWAY_ERROR');
        }
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return [
            'status' => $httpCode,
            'body' => (string)$raw,
            'json' => is_array($decoded) ? $decoded : null,
        ];
    }

    public function checkout($ctx, array $input): array
    {
        $studentId = (int)($ctx['child']->id_siswa ?? 0);
        $userId = (int)($ctx['user']->id ?? $ctx['user_id'] ?? 0);
        $tagihanId = (int)($input['tagihan_id'] ?? 0);
        $method = strtolower(trim((string)($input['method'] ?? 'qris')));
        if (!in_array($method, ['qris', 'va'], true)) {
            throw new Keuangan_exception('Metode checkout tidak valid.');
        }
        $tagihan = $this->ci->db->get_where('keu_tagihan', ['id' => $tagihanId, 'id_siswa' => $studentId])->row();
        if (!$tagihan) {
            throw new Keuangan_exception('Tagihan tidak ditemukan atau bukan milik anak Anda.', 404, 'NOT_FOUND');
        }
        if (in_array($tagihan->status, ['lunas', 'bebas'], true)) {
            throw new Keuangan_exception('Tagihan sudah lunas.', 409, 'FINAL_STATE');
        }
        $principal = round(max(0, (float)$tagihan->nominal_netto - (float)$tagihan->total_terbayar), 2);
        if ($principal <= 0) {
            throw new Keuangan_exception('Tagihan tidak memiliki sisa pembayaran.');
        }
        $config = $this->ci->db->where('active', 1)->order_by('id', 'DESC')->limit(1)->get('keu_byog_config')->row();
        if (!$config) {
            throw new Keuangan_exception('Gateway pembayaran sekolah belum dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
        }

        $provider = strtolower(trim((string)$config->provider));
        if (!in_array($provider, ['midtrans', 'duitku', 'custom'], true)) {
            throw new Keuangan_exception('Adapter checkout untuk provider ini belum tersedia.', 503, 'BYOG_PROVIDER_UNAVAILABLE');
        }

        $rawFee = $method === 'qris'
            ? round($principal * ((float)$config->qris_fee_percent / 100), 2)
            : round((float)$config->va_fee_flat, 2);
        $fee = ((string)$config->admin_fee_mode === 'surcharge_parent') ? $rawFee : 0.0;
        $total = round($principal + $fee, 2);
        $paymentReference = 'BYOG-' . strtoupper($provider) . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        $paymentUrl = null;
        $vaNumber = null;
        $qrString = null;
        $gatewayPayload = [];

        if ($provider === 'midtrans') {
            $serverKey = trim((string)$config->api_key);
            if ($serverKey === '') {
                throw new Keuangan_exception('Server Key Midtrans belum dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
            }
            $isSandbox = str_starts_with($serverKey, 'SB-') || (defined('NOS_BYOG_SANDBOX') && NOS_BYOG_SANDBOX) || !empty($input['is_sandbox']);
            $url = $isSandbox
                ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                : 'https://app.midtrans.com/snap/v1/transactions';
            $grossAmount = (int)round($total);
            $total = (float)$grossAmount;
            $snapPayload = [
                'transaction_details' => [
                    'order_id' => $paymentReference,
                    'gross_amount' => $grossAmount,
                ],
                'enabled_payments' => $method === 'qris'
                    ? ['gopay', 'qris', 'shopeepay']
                    : ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'other_va'],
                'item_details' => [[
                    'id' => 'TAGIHAN-' . $tagihanId,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => mb_substr((string)($tagihan->periode_label ?? 'Pembayaran Tagihan Sekolah'), 0, 50),
                ]],
            ];
            $resp = $this->httpPostJson($url, $snapPayload, [
                'Authorization: Basic ' . base64_encode($serverKey . ':'),
            ]);
            if ($resp['status'] < 200 || $resp['status'] >= 300 || !is_array($resp['json'])) {
                $errMsg = is_array($resp['json']) && !empty($resp['json']['error_messages'][0])
                    ? (string)$resp['json']['error_messages'][0]
                    : 'Midtrans gagal membuat transaksi.';
                throw new Keuangan_exception($errMsg, 502, 'BYOG_GATEWAY_ERROR');
            }
            $json = $resp['json'];
            $paymentUrl = isset($json['redirect_url']) ? (string)$json['redirect_url'] : null;
            $vaNumber = isset($json['va_numbers'][0]['va_number'])
                ? (string)$json['va_numbers'][0]['va_number']
                : (isset($json['permata_va_number']) ? (string)$json['permata_va_number'] : null);
            $qrString = isset($json['qr_string']) ? (string)$json['qr_string'] : null;
            $gatewayPayload = $json;
        } elseif ($provider === 'duitku') {
            $merchantCode = trim((string)$config->merchant_code);
            $apiKey = trim((string)$config->api_key);
            if ($merchantCode === '' || $apiKey === '') {
                throw new Keuangan_exception('Merchant Code dan API Key Duitku wajib dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
            }
            $isSandbox = (defined('NOS_BYOG_SANDBOX') && NOS_BYOG_SANDBOX) || stripos($merchantCode, 'DS') === 0 || !empty($input['is_sandbox']);
            $url = $isSandbox
                ? 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry'
                : 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry';
            $paymentAmount = (int)round($total);
            $total = (float)$paymentAmount;
            $signature = md5($merchantCode . $paymentReference . $paymentAmount . $apiKey);
            $duitkuMethod = trim((string)($input['channel_code'] ?? ($method === 'qris' ? 'SP' : 'BC')));
            $duitkuPayload = [
                'merchantCode' => $merchantCode,
                'paymentAmount' => $paymentAmount,
                'paymentMethod' => $duitkuMethod,
                'merchantOrderId' => $paymentReference,
                'productDetails' => mb_substr((string)($tagihan->periode_label ?? 'Pembayaran Tagihan Sekolah'), 0, 100),
                'customerVaName' => mb_substr((string)($ctx['child']->nama ?? 'Siswa'), 0, 50),
                'email' => (string)($ctx['user']->email ?? 'ortu@nalarist.local'),
                'phoneNumber' => (string)($ctx['user']->phone ?? '08123456789'),
                'callbackUrl' => function_exists('base_url') ? base_url('api/v1/public/payment/webhook/duitku') : '',
                'returnUrl' => function_exists('base_url') ? base_url('orangtua') : '',
                'signature' => $signature,
                'expiryPeriod' => 1440,
            ];
            $resp = $this->httpPostJson($url, $duitkuPayload);
            if ($resp['status'] < 200 || $resp['status'] >= 300 || !is_array($resp['json'])) {
                $errMsg = is_array($resp['json']) && !empty($resp['json']['Message'])
                    ? (string)$resp['json']['Message']
                    : 'Duitku gagal membuat inquiry pembayaran.';
                throw new Keuangan_exception($errMsg, 502, 'BYOG_GATEWAY_ERROR');
            }
            $json = $resp['json'];
            if (isset($json['statusCode']) && (string)$json['statusCode'] !== '00') {
                throw new Keuangan_exception((string)($json['statusMessage'] ?? 'Duitku menolak permintaan checkout.'), 502, 'BYOG_GATEWAY_ERROR');
            }
            $paymentUrl = isset($json['paymentUrl']) ? (string)$json['paymentUrl'] : null;
            $vaNumber = isset($json['vaNumber']) ? (string)$json['vaNumber'] : null;
            $qrString = isset($json['qrString']) ? (string)$json['qrString'] : null;
            $gatewayPayload = $json;
        } else {
            $gatewayPayload = ['mode' => 'custom', 'expires_at' => $expiresAt];
        }

        $this->ci->db->insert('keu_byog_checkout', [
            'payment_reference' => $paymentReference,
            'id_siswa' => $studentId,
            'tagihan_id' => $tagihanId,
            'user_id' => $userId,
            'provider' => $provider,
            'method' => $method,
            'principal' => $principal,
            'fee' => $fee,
            'total' => $total,
            'payload_json' => json_encode($gatewayPayload, JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
        ]);

        $result = [
            'payment_reference' => $paymentReference,
            'provider' => $provider,
            'method' => $method,
            'principal' => $principal,
            'fee' => $fee,
            'total' => $total,
            'expires_at' => $expiresAt,
        ];
        if ($paymentUrl !== null && $paymentUrl !== '') {
            $result['payment_url'] = $paymentUrl;
        }
        if ($vaNumber !== null && $vaNumber !== '') {
            $result['va_number'] = $vaNumber;
        }
        if ($qrString !== null && $qrString !== '') {
            $result['qr_string'] = $qrString;
        }
        return $result;
    }

    public function webhook(string $provider, array $input, array $headers, ?string $rawBody = null): array
    {
        $provider = strtolower(trim($provider));
        if (!in_array($provider, ['midtrans', 'duitku', 'custom'], true)) {
            throw new Keuangan_exception('Webhook provider ini belum memiliki adapter verifikasi resmi.', 503, 'BYOG_PROVIDER_UNAVAILABLE');
        }
        $config = $this->ci->db->where(['provider' => $provider, 'active' => 1])->limit(1)->get('keu_byog_config')->row();
        if (!$config) {
            throw new Keuangan_exception('Konfigurasi provider tenant tidak ditemukan.', 404, 'NOT_FOUND');
        }

        if ($provider === 'midtrans') {
            $serverKey = trim((string)($config->callback_secret ?: $config->api_key));
            if ($serverKey === '') {
                throw new Keuangan_exception('Server/callback key Midtrans belum dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
            }
            $orderId = (string)($input['order_id'] ?? '');
            $statusCode = (string)($input['status_code'] ?? '');
            $grossAmount = (string)($input['gross_amount'] ?? '');
            $provided = strtolower(trim((string)($input['signature_key'] ?? ($headers['HTTP_X_MIDTRANS_SIGNATURE'] ?? ''))));
            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
            if ($provided === '' || !hash_equals($expected, $provided)) {
                throw new Keuangan_exception('Tanda tangan webhook Midtrans tidak valid.', 401, 'INVALID_SIGNATURE');
            }
            $reference = trim($orderId);
            $eventId = trim((string)($input['transaction_id'] ?? ('midtrans-' . $orderId . '-' . $statusCode)));
        } elseif ($provider === 'duitku') {
            $apiKey = trim((string)($config->callback_secret ?: $config->api_key));
            if ($apiKey === '') {
                throw new Keuangan_exception('API/callback key Duitku belum dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
            }
            $merchantCode = trim((string)($input['merchantCode'] ?? $config->merchant_code ?? ''));
            $amount = (string)($input['amount'] ?? '');
            $merchantOrderId = (string)($input['merchantOrderId'] ?? '');
            $provided = strtolower(trim((string)($input['signature'] ?? '')));
            $expected = md5($merchantCode . $amount . $merchantOrderId . $apiKey);
            if ($provided === '' || !hash_equals($expected, $provided)) {
                throw new Keuangan_exception('Tanda tangan webhook Duitku tidak valid.', 401, 'INVALID_SIGNATURE');
            }
            $reference = trim($merchantOrderId);
            $eventId = trim((string)($input['reference'] ?? ('duitku-' . $merchantOrderId)));
            if (!isset($input['status']) && !isset($input['payment_status']) && !isset($input['transaction_status']) && isset($input['resultCode'])) {
                $input['status'] = ((string)$input['resultCode'] === '00') ? 'paid' : 'failed';
            }
        } else {
            if (trim((string)$config->callback_secret) === '') {
                throw new Keuangan_exception('Callback secret gateway belum dikonfigurasi.', 503, 'BYOG_NOT_CONFIGURED');
            }
            $raw = $rawBody !== null ? $rawBody : (string)file_get_contents('php://input');
            $signature = '';
            foreach (['HTTP_X_SIGNATURE', 'HTTP_X_CALLBACK_SIGNATURE', 'HTTP_X_MIDTRANS_SIGNATURE'] as $h) {
                if (isset($headers[$h]) && !empty($headers[$h])) {
                    $signature = (string)$headers[$h];
                    break;
                }
            }
            $provided = $signature !== '' ? $signature : (string)($input['signature'] ?? '');
            $expected = hash_hmac('sha256', $raw, (string)$config->callback_secret);
            if ($provided === '' || !hash_equals($expected, strtolower(trim($provided)))) {
                throw new Keuangan_exception('Tanda tangan webhook tidak valid.', 401, 'INVALID_SIGNATURE');
            }
            $reference = trim((string)($input['payment_reference'] ?? $input['reference'] ?? $input['order_id'] ?? ''));
            $eventId = trim((string)($input['event_id'] ?? $input['transaction_id'] ?? ('evt-' . hash('sha256', $raw))));
        }

        if ($reference === '') {
            throw new Keuangan_exception('Referensi pembayaran wajib ada.');
        }
        return $this->settle($provider, $reference, $eventId, $input);
    }

    protected function settle(string $provider,string $reference,string $eventId,array $input): array
    {
        $db =& $this->ci->db;
        if(!$db->trans_begin())throw new Keuangan_exception('Transaksi settlement tidak dapat dimulai.',500,'SETTLEMENT_FAILED');
        try{
            $checkout=$db->query('SELECT * FROM keu_byog_checkout WHERE payment_reference=? LIMIT 1 FOR UPDATE',[$reference])->row();
            if(!$checkout)throw new Keuangan_exception('Pembayaran tidak ditemukan.',404,'NOT_FOUND');
            if((string)$checkout->provider!==$provider)throw new Keuangan_exception('Provider webhook tidak cocok dengan checkout.',403,'PROVIDER_MISMATCH');
            $eventStatus=strtolower(trim((string)($input['status']??$input['payment_status']??$input['transaction_status']??'')));
            if(!in_array($eventStatus,['paid','success','settlement','capture'],true))throw new Keuangan_exception('Status webhook belum menunjukkan pembayaran berhasil.',409,'PAYMENT_NOT_PAID');
            $eventAmount=$input['amount']??$input['total']??$input['gross_amount']??$input['paid_amount']??$input['total_amount']??null;
            if(!is_numeric($eventAmount)||!is_finite((float)$eventAmount)||round((float)$eventAmount,2)!==round((float)$checkout->total,2))throw new Keuangan_exception('Nominal webhook tidak sesuai checkout.',409,'AMOUNT_MISMATCH');
            $existingTx=$db->get_where('keu_transaksi',['gateway_ref'=>$reference,'status'=>'sah'])->row();
            if(!$existingTx)$existingTx=$db->get_where('keu_transaksi',['batch_ref'=>$reference,'status'=>'sah'])->row();
            if($existingTx){
                $db->trans_commit();
                return ['id'=>(int)$checkout->id,'status'=>'paid','idempotent'=>true,'transaction_id'=>(int)$existingTx->id,'no_kwitansi'=>(string)$existingTx->no_kwitansi];
            }
            if($checkout->webhook_event_id!==null && (string)$checkout->webhook_event_id!=='' && (string)$checkout->webhook_event_id===($eventId)){
                $tx=$db->get_where('keu_transaksi',['gateway_ref'=>$reference,'status'=>'sah'])->row();
                $db->trans_commit();
                return ['id'=>(int)$checkout->id,'status'=>'paid','idempotent'=>true,'transaction_id'=>$tx?(int)$tx->id:null,'no_kwitansi'=>$tx?(string)$tx->no_kwitansi:null];
            }
            if($checkout->status==='paid'){
                $db->trans_commit();
                return ['id'=>(int)$checkout->id,'status'=>'paid','idempotent'=>true];
            }
            if($checkout->status==='failed'||$checkout->status==='expired')throw new Keuangan_exception('Checkout tidak dapat diselesaikan.',409,'FINAL_STATE');
            $invoice=$db->query('SELECT * FROM keu_tagihan WHERE id=? LIMIT 1 FOR UPDATE',[(int)$checkout->tagihan_id])->row();
            if(!$invoice)throw new Keuangan_exception('Tagihan checkout tidak ditemukan.',404,'NOT_FOUND');
            if(in_array($invoice->status,['lunas','bebas'],true))throw new Keuangan_exception('Tagihan sudah lunas.',409,'FINAL_STATE');
            $outstanding=round((float)$invoice->nominal_netto-(float)$invoice->total_terbayar,2);
            if((float)$checkout->principal <= 0 || (float)$checkout->principal > $outstanding) {
                throw new Keuangan_exception('Nominal gateway tidak sesuai sisa tagihan.',409,'AMOUNT_MISMATCH');
            }
            $no='NOS-BYOG-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $metode=$db->where(['aktif'=>1,'tampil_di_ortu'=>1])->group_start()->like('nama',$checkout->method==='qris'?'QRIS':'Virtual')->group_end()->limit(1)->get('keu_metode_bayar')->row();
            $methodId=$metode?(int)$metode->id:1;
            $db->insert('keu_transaksi',[
                'no_kwitansi'=>$no,'tagihan_id'=>(int)$invoice->id,'item_id'=>(int)$invoice->item_id,'id_siswa'=>(int)$checkout->id_siswa,
                'id_tp'=>(int)$invoice->id_tp,'id_smt'=>(int)$invoice->id_smt,'metode_id'=>$methodId,
                'tanggal_bayar'=>date('Y-m-d H:i:s'),'nominal_bayar'=>(float)$checkout->principal,
                'batch_ref'=>$reference,
                'nominal_diterapkan'=>(float)$checkout->principal,'nominal_kelebihan'=>0,'pakai_deposit'=>0,
                'sumber'=>'gateway','gateway_ref'=>$reference,'gateway_status'=>'paid','status'=>'sah',
                'catatan'=>'Pembayaran otomatis BYOG '.$provider,'created_by'=>(int)$checkout->user_id,
                'verified_by'=>(int)$checkout->user_id,'verified_at'=>date('Y-m-d H:i:s'),
            ]);
            $txId=(int)$db->insert_id();
            $paid=round((float)$invoice->total_terbayar+(float)$checkout->principal,2);
            $db->where('id',(int)$invoice->id)->update('keu_tagihan',['total_terbayar'=>$paid,'status'=>$paid>= (float)$invoice->nominal_netto?'lunas':'cicil']);
            $db->where('id',(int)$checkout->id)->update('keu_byog_checkout',['status'=>'paid','paid_at'=>date('Y-m-d H:i:s'),'webhook_event_id'=>$eventId]);
            $parent=$db->select('u.phone,u.first_name,u.last_name')->from('parent_siswa ps')->join('users u','u.id=ps.user_id','inner')->where('ps.id_siswa',(int)$checkout->id_siswa)->get()->row();
            if($parent&&$parent->phone)$db->insert('wa_outbox',['tujuan'=>$parent->phone,'nama_penerima'=>trim(($parent->first_name??'').' '.($parent->last_name??'')),
                'pesan'=>'Pembayaran SPP otomatis lunas. No. kwitansi '.$no.'.','jenis'=>'pembayaran_lunas_gateway','id_siswa'=>(int)$checkout->id_siswa,
                'ref_id'=>$txId,'status'=>'antri','jadwal_kirim'=>date('Y-m-d H:i:s')]);
            if(!$db->trans_commit())throw new RuntimeException('Commit settlement gagal.');
            return ['id'=>(int)$checkout->id,'status'=>'paid','idempotent'=>false,'transaction_id'=>$txId,'no_kwitansi'=>$no];
        }catch(Throwable $e){
            $db->trans_rollback();
            if($e instanceof Keuangan_exception)throw $e;
            throw new Keuangan_exception('Settlement gateway gagal diproses.',500,'SETTLEMENT_FAILED');
        }
    }
}
