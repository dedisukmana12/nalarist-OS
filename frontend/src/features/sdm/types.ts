export interface Pegawai {
  id: number; jenis_ptk: 'guru' | 'tendik'; id_guru: number | null; id_user?: number | null; nama_lengkap: string; nip: string | null
  nuptk_pegid: string | null; kode_guru?: string | null; username?: string | null; foto?: string | null
  jabatan: string | null; unit_kerja: string | null; status_kepegawaian: string | null
  pangkat_golongan: string | null; pendidikan_terakhir: string | null; sertifikasi: string | null; tmt_kerja: string | null
  no_hp: string | null; email: string | null; status_aktif: number
  beban_jtm_manual?: number | null; tugas_tambahan_jtm?: number
  linked_user_id?: number | null; has_account?: boolean; user_active?: number | null
  jabatan_labels?: string[]
}
export interface JtmItem {
  id_pegawai: number; nama_lengkap: string; sertifikasi: string; jtm_jadwal: number; jtm_tambahan: number
  total_jtm: number; min_jtm: number; kurang_jtm: number; status: 'memenuhi' | 'kurang_tpg' | 'pantau'
}
export interface JtmCompliance {
  min_jtm: number; regulasi: string; total_guru: number; memenuhi: number; kurang_sertifikasi: number
  by_pegawai: Record<string, JtmItem>
}
export interface PresensiHarian {
  id: number; id_pegawai: number; tanggal: string; jam_masuk: string | null; jam_pulang: string | null
  status: string; keterangan: string | null
}
export interface CutiRow {
  id: number; id_pegawai: number; nama_lengkap: string; jabatan: string | null; jenis: string; tanggal_mulai: string
  tanggal_selesai: string; alasan: string; bukti_url: string | null; status: string; catatan_approval: string | null
}
export interface SubstitusiRow {
  id: number; tanggal: string; nama_kelas: string; nama_mapel: string; jam_ke: string; guru_berhalangan: string
  guru_pengganti: string; id_guru_berhalangan: number; id_guru_pengganti: number; alasan: string | null; materi_penugasan: string | null; status: string
}
export interface PkgRow {
  id: number; id_pegawai: number; nama_lengkap: string; kategori: string; tahun: number; judul: string; penyelenggara: string | null
  jp_diklat: number; skor_pkg: number | null; predikat: string | null; bukti_url: string | null; catatan: string | null
}
export interface SdmOverview {
  tanggal: string; stats: { total_guru: number; total_tendik: number; hadir_hari_ini: number; cuti_menunggu: number; sub_hari_ini: number }
  can_manage: boolean; my_pegawai: Pegawai | null; pegawai: Pegawai[]; presensi_map: Record<string, PresensiHarian>
  cuti: CutiRow[]; substitusi: SubstitusiRow[]; pkg: PkgRow[]; jtm_compliance?: JtmCompliance
}
export interface SdmOptions {
  pegawai: Pegawai[]; guru: Array<{ id_guru: number; nama_guru: string }>
  kelas: Array<{ id_kelas: number; nama_kelas: string }>; mapel: Array<{ id_mapel: number; nama_mapel: string }>
}
export interface PresensiData { tanggal: string; pegawai: Pegawai[]; presensi_map: Record<string, PresensiHarian>; can_manage: boolean }
export interface ListData<T> { items: T[]; can_manage: boolean }
