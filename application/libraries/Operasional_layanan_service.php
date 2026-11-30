<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** UKS medical records and cashless canteen operations. */
class Operasional_layanan_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Layananpenunjang_model', 'lp'); }

    public function uksOverview($user): array
    {
        $this->auth->assertUks($user);
        return ['stats' => $this->ci->lp->getStats(), 'rekam_list' => $this->ci->lp->getRekamMedisList(), 'kunjungan_list' => $this->ci->lp->getKunjunganList(), 'siswa_list' => $this->ci->db->select('id_siswa,nama,nis')->order_by('nama')->limit(500)->get('master_siswa')->result()];
    }

    public function saveRekam($user, array $input): array
    {
        $this->auth->assertUks($user); $studentId = (int)($input['id_siswa'] ?? 0);
        if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Operasional_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        foreach (['tinggi_cm', 'berat_kg'] as $field) if (!isset($input[$field]) || $input[$field] === '') $input[$field] = '';
        $this->ci->lp->saveRekamMedis(array_merge($input, ['id_siswa' => $studentId])); return ['saved' => true];
    }

    public function saveKunjungan($user, array $input): array
    {
        $this->auth->assertUks($user);
        $id = (int)($input['id'] ?? 0);
        $studentId = (int)($input['id_siswa'] ?? 0);
        $keluhan = trim(strip_tags((string)($input['keluhan'] ?? '')));
        if ($keluhan === '') throw new Operasional_exception('Keluhan wajib diisi.');
        if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Operasional_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $payload = [
            'id_siswa' => $studentId, 'tanggal' => !empty($input['tanggal']) ? $input['tanggal'] : date('Y-m-d'),
            'keluhan' => mb_substr($keluhan, 0, 255), 'tindakan_obat' => mb_substr(trim((string)($input['tindakan_obat'] ?? '')), 0, 255),
            'status_pulang' => in_array(($input['status_pulang'] ?? ''), ['kembali_kelas', 'istirahat_uks', 'dijemput_ortu', 'rujuk_faskes'], true) ? $input['status_pulang'] : 'kembali_kelas',
        ];
        if ($id > 0) {
            if (!$this->ci->db->get_where('uks_kunjungan', ['id' => $id])->row()) throw new Operasional_exception('Kunjungan tidak ditemukan.', 404, 'NOT_FOUND');
            $this->ci->db->where('id', $id)->update('uks_kunjungan', $payload);
        } else {
            $this->ci->db->insert('uks_kunjungan', array_merge($payload, ['petugas' => 'Petugas UKS', 'created_by' => (int)$user->id]));
            $id = (int)$this->ci->db->insert_id();
        }
        return ['id' => $id];
    }

    public function deleteKunjungan($user, int $id): array
    {
        $this->auth->assertUks($user);
        if (!$this->ci->db->get_where('uks_kunjungan', ['id' => $id])->row()) throw new Operasional_exception('Kunjungan tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->lp->deleteKunjungan($id);
        return ['deleted' => true];
    }

    public function kantinOverview($user): array
    {
        $this->auth->assertKantin($user);
        return ['stats' => $this->ci->lp->getStats(), 'produk_list' => $this->ci->lp->getProdukList(), 'transaksi_list' => $this->ci->lp->getTransaksiList(), 'siswa_list' => $this->ci->db->select('s.id_siswa,s.nama,s.nis,COALESCE(d.saldo,0) AS saldo')->from('master_siswa s')->join('keu_saldo_deposit d', 'd.id_siswa=s.id_siswa', 'left')->order_by('s.nama')->limit(500)->get()->result()];
    }

    public function saveProduk($user, array $input): array
    {
        $this->auth->assertKantin($user);
        $id = (int)($input['id'] ?? 0);
        $nama = trim(strip_tags((string)($input['nama_produk'] ?? '')));
        if ($nama === '') throw new Operasional_exception('Nama produk wajib diisi.');
        $payload = [
            'nama_produk' => mb_substr($nama, 0, 120),
            'kategori' => in_array(($input['kategori'] ?? ''), ['makanan', 'minuman', 'atk_koperasi'], true) ? $input['kategori'] : 'makanan',
            'harga' => max(0, (int)preg_replace('/[^0-9]/', '', (string)($input['harga'] ?? '0'))),
            'stok' => max(0, (int)($input['stok'] ?? 50)),
            'is_active' => 1,
        ];
        if ($id > 0) {
            if (!$this->ci->db->get_where('pos_kantin_produk', ['id' => $id])->row()) throw new Operasional_exception('Produk tidak ditemukan.', 404, 'NOT_FOUND');
            $this->ci->db->where('id', $id)->update('pos_kantin_produk', $payload);
        } else {
            $this->ci->db->insert('pos_kantin_produk', $payload);
            $id = (int)$this->ci->db->insert_id();
        }
        return ['id' => $id];
    }

    public function deleteProduk($user, int $id): array
    {
        $this->auth->assertKantin($user);
        if (!$this->ci->db->get_where('pos_kantin_produk', ['id' => $id])->row()) throw new Operasional_exception('Produk tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->lp->deleteProduk($id);
        return ['deleted' => true];
    }

    public function topup($user, array $input): array
    {
        $this->auth->assertKantin($user); $studentId = (int)($input['id_siswa'] ?? 0); $nominal = (int)preg_replace('/[^0-9]/', '', (string)($input['nominal'] ?? '0'));
        if ($studentId <= 0 || $nominal <= 0) throw new Operasional_exception('Siswa dan nominal top-up valid wajib diisi.');
        if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Operasional_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->db->query('INSERT INTO keu_saldo_deposit (id_siswa,saldo) VALUES (?,?) ON DUPLICATE KEY UPDATE saldo=saldo+VALUES(saldo)', [$studentId, $nominal]);
        return ['saldo' => $this->ci->lp->getSaldoSiswa($studentId)];
    }

    public function checkout($user, array $input): array
    {
        $this->auth->assertKantin($user); $studentId = (int)($input['id_siswa'] ?? 0); $productId = (int)($input['id_produk'] ?? 0); $qty = max(1, (int)($input['qty'] ?? 1));
        $method = ($input['metode'] ?? 'saldo_deposit') === 'tunai' ? 'tunai' : 'saldo_deposit';
        if (!$this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) throw new Operasional_exception('Siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $this->ci->db->trans_begin();
        try {
            $product = $this->ci->db->query('SELECT * FROM pos_kantin_produk WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE', [$productId])->row();
            if (!$product) throw new Operasional_exception('Produk tidak ditemukan.', 404, 'NOT_FOUND');
            if ((int)$product->stok < $qty) throw new Operasional_exception('Stok produk tidak mencukupi.', 409, 'INSUFFICIENT_STOCK');
            $total = (int)$product->harga * $qty;
            if ($method === 'saldo_deposit') {
                $this->ci->db->query('INSERT IGNORE INTO keu_saldo_deposit (id_siswa,saldo) VALUES (?,0)', [$studentId]);
                $saldoRow = $this->ci->db->query('SELECT saldo FROM keu_saldo_deposit WHERE id_siswa=? LIMIT 1 FOR UPDATE', [$studentId])->row();
                if (!$saldoRow || (int)$saldoRow->saldo < $total) throw new Operasional_exception('Saldo deposit kartu pelajar tidak mencukupi.', 409, 'INSUFFICIENT_BALANCE');
                $this->ci->db->query('UPDATE keu_saldo_deposit SET saldo=saldo-? WHERE id_siswa=?', [$total, $studentId]);
            }
            $this->ci->db->query('UPDATE pos_kantin_produk SET stok=stok-? WHERE id=?', [$qty, $productId]);
            $code = 'POS-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2));
            $this->ci->db->insert('pos_kantin_transaksi', [
                'kode_trx' => $code, 'id_siswa' => $studentId, 'tanggal' => date('Y-m-d'), 'total_belanja' => $total,
                'ringkasan_item' => $product->nama_produk . ' x' . $qty, 'metode' => $method, 'kasir_user_id' => (int)$user->id,
            ]);
            if (!$this->ci->db->trans_status()) throw new Operasional_exception('Transaksi kantin gagal.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return ['kode_trx' => $code, 'total_belanja' => $total, 'saldo' => $method === 'saldo_deposit' ? $this->ci->lp->getSaldoSiswa($studentId) : null];
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Operasional_exception) throw $e;
            throw $e;
        }
    }
}
