export interface CoaEntry { kode: string; nama: string; standar: string }
export interface CoaProfile { mode: 'arkas' | 'erkam'; label: string; catalog: CoaEntry[]; catalog_all: { arkas: CoaEntry[]; erkam: CoaEntry[] } }
export interface RkasItem { id: number; tahun_anggaran: number; standar_snp: string; kode_rekening: string | null; uraian_kegiatan: string; sumber_dana: string; pagu_anggaran: number; status: string; realisasi: number }
export interface BkuItem {
  id: number; tahun_anggaran: number; tanggal: string; jenis: 'masuk' | 'keluar'; id_rkas: number | null; sumber_dana: string; kategori_beban: string
  nomor_bukti: string; uraian: string; nominal: number; status_approval: string; approved_by: number | null; alasan_penolakan?: string | null
  bukti_url?: string | null; rkas_uraian?: string | null
  is_siplah?: number; jenis_belanja?: string; punya_npwp?: number; pajak_ppn?: number; pajak_pph21?: number; pajak_pph22?: number; pajak_pph23?: number
  bea_meterai?: number; total_pajak?: number; nominal_bersih?: number
}
export interface PayrollItem { id: number; bulan: string; id_pegawai: number; nama_pegawai: string; jabatan: string | null; gaji_pokok: number; tunjangan_jabatan: number; honor_mengajar: number; potongan: number; total_bersih: number; status_bayar: string; tanggal_bayar: string | null; catatan: string | null }
export interface InstitutionOverview { tahun: number; bulan: string; summary: { total_pagu: number; total_masuk: number; total_keluar: number; saldo_kas: number; serapan_persen: number; pending_count: number }; rkas: RkasItem[]; bku: BkuItem[]; payroll: PayrollItem[]; can_input: boolean; can_approve: boolean; coa?: CoaProfile }
export interface BkuPrint { tahun: number; summary: InstitutionOverview['summary']; rows: BkuItem[] }
