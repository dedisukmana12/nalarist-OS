<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Parent-thread and WhatsApp outbox notifications for finance events. */
class Keuangan_notifications
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    protected function normalizePhone($phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$phone);
        if (strpos($digits, '62') === 0) $digits = '0' . substr($digits, 2);
        elseif (strpos($digits, '8') === 0) $digits = '0' . $digits;
        return $digits;
    }

    protected function enqueueWa($phone, $name, $message, int $studentId, int $refId, string $kind): void
    {
        $phone = $this->normalizePhone($phone);
        if (strlen($phone) < 10) return;
        $mode = 'app_only';
        if ($this->ci->db->table_exists('wa_config')) {
            $config = $this->ci->db->get_where('wa_config', ['id' => 1])->row();
            if ($config && !empty($config->mode)) $mode = (string)$config->mode;
        }
        $this->ci->db->insert('wa_outbox', [
            'tujuan' => $phone,
            'nama_penerima' => substr((string)$name ?: 'Orang Tua/Wali', 0, 120),
            'pesan' => $message,
            'jenis' => $kind,
            'id_siswa' => $studentId,
            'ref_id' => $refId,
            'status' => $mode === 'app_only' ? 'dilewati_mode_off' : 'antri',
            'mode_kirim' => $mode,
            'jadwal_kirim' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function addThreadMessage(int $parentUserId, int $studentId, string $message, int $actorId): void
    {
        if ($parentUserId <= 0) return;
        $thread = $this->ci->db->select('id')
            ->from('parent_threads')
            ->where('parent_user_id', $parentUserId)
            ->where('id_siswa', $studentId)
            ->order_by('id', 'DESC')
            ->get()->row();
        if (!$thread) {
            $this->ci->db->insert('parent_threads', [
                'parent_user_id' => $parentUserId,
                'id_siswa' => $studentId,
                'tujuan' => 'ai_cs',
                'kategori' => 'administrasi',
                'subjek' => 'Informasi Keuangan Siswa',
                'status' => 'ai_triage',
                'last_message_at' => date('Y-m-d H:i:s'),
            ]);
            $threadId = (int)$this->ci->db->insert_id();
        } else {
            $threadId = (int)$thread->id;
        }
        $this->ci->db->insert('parent_messages', [
            'thread_id' => $threadId,
            'sender_type' => 'school',
            'sender_user_id' => $actorId,
            'message' => $message,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->ci->db->where('id', $threadId)->update('parent_threads', [
            'last_message_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function contacts(int $studentId, int $preferredParentId = 0): array
    {
        $contacts = [];
        if ($preferredParentId > 0) {
            $linked = $this->ci->db->from('parent_siswa')->where('user_id', $preferredParentId)->where('id_siswa', $studentId)->get()->row();
            $row = $linked ? $this->ci->db->select('id, phone, first_name')->from('users')->where('id', $preferredParentId)->get()->row() : null;
            if ($row) $contacts[(int)$row->id] = $row;
        }
        $rows = $this->ci->db->select('u.id, u.phone, u.first_name')
            ->from('parent_siswa ps')
            ->join('users u', 'u.id = ps.user_id', 'inner')
            ->where('ps.id_siswa', $studentId)
            ->order_by('ps.is_primary', 'DESC')
            ->get()->result();
        foreach ($rows as $row) $contacts[(int)$row->id] = $row;
        return array_values($contacts);
    }

    protected function guardianContacts(int $studentId): array
    {
        $student = $this->ci->db->select('nama, nohp_ayah, nama_ayah, nohp_ibu, nama_ibu, nohp_wali, nama_wali')
            ->from('master_siswa')->where('id_siswa', $studentId)->get()->row();
        if (!$student) return [];
        $contacts = [];
        foreach ([['nohp_ayah', 'nama_ayah'], ['nohp_ibu', 'nama_ibu'], ['nohp_wali', 'nama_wali']] as $pair) {
            $phone = $this->normalizePhone($student->{$pair[0]});
            if (strlen($phone) >= 10) $contacts[$phone] = ['phone' => $phone, 'name' => $student->{$pair[1]} ?: $student->nama];
        }
        return array_values($contacts);
    }

    public function paymentDecision($tx, bool $approve, string $reason, int $actorId): void
    {
        $studentId = (int)$tx->id_siswa;
        $student = $this->ci->db->select('nama')->from('master_siswa')->where('id_siswa', $studentId)->get()->row();
        $item = $this->ci->db->select('nama')->from('keu_pos_item')->where('id', (int)$tx->item_id)->get()->row();
        $amount = 'Rp ' . number_format((float)$tx->nominal_bayar, 0, ',', '.');
        $reference = (string)$tx->no_kwitansi;
        if ($approve) {
            $message = "Pembayaran Ananda " . ($student->nama ?? 'Siswa') . " telah disahkan oleh Bendahara.\n\n" .
                ($item->nama ?? 'Pembayaran') . ": {$amount}\nReferensi: {$reference}\n\nTerima kasih.";
        } else {
            $message = "Bukti pembayaran Ananda " . ($student->nama ?? 'Siswa') . " belum dapat disahkan.\n\n" .
                ($item->nama ?? 'Pembayaran') . ": {$amount}\nReferensi: {$reference}\nAlasan: {$reason}\n\nSilakan hubungi Bendahara sekolah.";
        }
        $accounts = $this->contacts($studentId, (int)$tx->created_by);
        foreach ($accounts as $parent) {
            $this->addThreadMessage((int)$parent->id, $studentId, $message, $actorId);
            $this->enqueueWa($parent->phone, $parent->first_name, $message, $studentId, (int)$tx->id, 'keuangan_verifikasi');
        }
        $accountPhones = [];
        foreach ($accounts as $parent) $accountPhones[$this->normalizePhone($parent->phone)] = true;
        foreach ($this->guardianContacts($studentId) as $guardian) {
            if (empty($accountPhones[$guardian['phone']])) {
                $this->enqueueWa($guardian['phone'], $guardian['name'], $message, $studentId, (int)$tx->id, 'keuangan_verifikasi');
            }
        }
    }

    public function arrearsBlast(array $report, int $actorId, string $note = ''): array
    {
        $sent = 0;
        $queued = 0;
        foreach ($report['students'] as $student) {
            $studentId = (int)$student['id_siswa'];
            $lines = [];
            foreach ($student['items'] as $item) {
                $lines[] = '- ' . $item['nama_item'] . ' (' . $item['periode_label'] . '): Rp ' . number_format((float)$item['sisa'], 0, ',', '.');
            }
            $message = 'Yth. Orang Tua/Wali Ananda ' . $student['nama_siswa'] . ",\n\n" .
                'Berikut tagihan pendidikan yang masih terbuka:' . "\n" . implode("\n", $lines) . "\n\n" .
                'Total: Rp ' . number_format((float)$student['total_sisa'], 0, ',', '.') . "\n" .
                ($note !== '' ? "\nCatatan sekolah:\n{$note}\n" : '') .
                '\nSilakan lakukan pembayaran melalui loket atau kanal resmi sekolah. Terima kasih.';
            $this->ci->db->insert('parent_blasts', [
                'sender_user_id' => $actorId,
                'judul' => substr('Pengingat Tagihan - ' . $student['nama_siswa'], 0, 200),
                'pesan' => $message,
                'target_type' => 'siswa',
                'target_id' => $studentId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $accounts = $this->contacts($studentId);
            foreach ($accounts as $parent) {
                $this->addThreadMessage((int)$parent->id, $studentId, $message, $actorId);
                $this->enqueueWa($parent->phone, $parent->first_name, $message, $studentId, $studentId, 'keuangan_tunggakan');
                $queued++;
            }
            $accountPhones = [];
            foreach ($accounts as $parent) $accountPhones[$this->normalizePhone($parent->phone)] = true;
            foreach ($this->guardianContacts($studentId) as $guardian) {
                if (empty($accountPhones[$guardian['phone']])) {
                    $this->enqueueWa($guardian['phone'], $guardian['name'], $message, $studentId, $studentId, 'keuangan_tunggakan');
                    $queued++;
                }
            }
            $sent++;
        }
        return ['count_sent' => $sent, 'wa_queued' => $queued];
    }
}
