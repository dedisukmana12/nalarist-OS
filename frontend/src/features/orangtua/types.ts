export interface ParentChild { id_siswa: number; nis: string; nisn: string; nama: string; foto_url: string | null; id_kelas: number | null; nama_kelas: string | null; hubungan: string; is_primary: boolean }
export interface ParentOverview {
  children: ParentChild[]; active_child: ParentChild
  stats: { kehadiran_log: number; tugas_selesai: number; ujian_selesai: number; rata_nilai_cbt: number | null; catatan_count: number }
  jadwal_hari_ini: Array<Record<string, unknown>>; kehadiran_hari_ini: Record<string, unknown> | null; kehadiran_bulan_ini: Record<string, number>
  tagihan: { total_tunggakan: number; open_count: number; lunas_count: number }
  cbt_terbaru: Array<{ id_jadwal: number; nama_mapel: string; tgl_mulai: string; hasil_tampil: boolean; total_nilai: number | null }>
  pengumuman: Array<{ id_post: number; text: string; tanggal: string }>
}
export interface ParentAttendance { children: ParentChild[]; active_child: ParentChild; hari_ini: Record<string, unknown> | null; bulan_ini: Record<string, number>; gerbang: Array<Record<string, unknown>>; kbm: Array<Record<string, unknown>>; izin: Array<Record<string, unknown>> }
export interface ParentAcademic { children: ParentChild[]; active_child: ParentChild; jadwal: Array<Record<string, unknown>>; materi: Array<Record<string, unknown>>; tugas: Array<Record<string, unknown>>; log_aktivitas: Array<Record<string, unknown>> }
export interface ParentExams { children: ParentChild[]; active_child: ParentChild; jadwal: Array<Record<string, unknown>>; hasil: Array<{ id_jadwal: number; bank_kode: string; nama_mapel: string; tgl_mulai: string; hasil_tampil: boolean; dikoreksi: boolean; total_nilai: number | null }>; rapor: { pts: Array<Record<string, unknown>>; akhir: Array<Record<string, unknown>> } }
export interface FinanceTransaction { id: number; no_kwitansi: string; tanggal_bayar: string; nominal_bayar: number; status: string; nama_item: string; periode_label: string | null; nama_metode: string; bukti_file: string | null }
export interface ParentFinance {
  children: ParentChild[]; active_child: ParentChild
  ringkasan: { total_tunggakan: number; saldo_deposit: number; open_count: number; lunas_count: number; open_labels: string[]; tagihan: Array<Record<string, unknown>> }
  transaksi: FinanceTransaction[]
  metode: Array<Record<string, unknown> & { id: number; nama: string; tipe: string; nomor_tujuan: string | null; atas_nama: string | null; qris_image_url?: string; instruksi: string | null }>
  sukarela: Array<Record<string, unknown> & { id: number; nama: string }>
  kas_kelas: { ringkasan: Record<string, number>; mutasi: Array<Record<string, unknown>> } | null
}
export interface ParentDiscipline { children: ParentChild[]; active_child: ParentChild; disiplin: { poin_pelanggaran: number; poin_prestasi: number; catatan: Array<Record<string, unknown>>; tindak_lanjut: Array<Record<string, unknown>>; catatan_wali: Array<Record<string, unknown>> } }
export interface ParentMessage { id: number; sender_type: 'parent' | 'ai_cs' | 'school'; message: string; created_at: string; sender_name?: string | null }
export interface ParentThread { id: number; tujuan: string; kategori: string; subjek: string; status: string; id_siswa: number | null; nama_siswa?: string | null; last_message_at: string }
export interface ParentServices {
  children: ParentChild[]; active_child: ParentChild; ai_thread: ParentThread; ai_messages: ParentMessage[]
  threads: ParentThread[]; blasts: Array<Record<string, unknown> & { id: number; judul: string; pesan: string; created_at: string; read_at: string | null }>
  faqs: Array<{ id: number; kategori: string; pertanyaan: string; jawaban: string }>
}
export interface ParentReceipt { transaksi: Record<string, unknown>; sekolah: Record<string, unknown> }
