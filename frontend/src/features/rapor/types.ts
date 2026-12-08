export interface RaporPeriod { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
export interface RaporUnlockRequest {
  id: number; id_kelas: number | null; id_mapel: number | null; requested_by: number; requester_name: string | null
  reason: string; status: 'pending' | 'approved' | 'rejected'; review_note: string | null; created_at: string; reviewed_at: string | null
  nama_kelas?: string | null; nama_mapel?: string | null
}
export interface RaporOverview {
  period: RaporPeriod
  stats: { rata_nilai: number; tp_tercapai: number; tp_bimbingan: number; total_projek: number }
  nilai_list: Array<{ id: number; nama_siswa: string | null; nis: string | null; nama_kelas: string | null; nama_mapel: string | null; nilai_sumatif_lingkup: number | null; nilai_sas: number | null; nilai_akhir: number | null }>
  projek_list: RaporProject[]
  can_manage: boolean; can_teach: boolean; can_wali: boolean; nilai_dikunci: number; settings: RaporSettings; total: number
  unlock_requests?: RaporUnlockRequest[]
}
export interface RaporSettings {
  id_setting: number; kkm_tunggal: number; kkm: number; bobot_ph: number; bobot_pts: number; bobot_pas: number; bobot_absen: number
  bobot_km_sumatif: number; bobot_km_sas: number; nilai_dikunci: number; tgl_rapor_pts: string; tgl_rapor_akhir: string; tgl_rapor_kelas_akhir: string
  institution_track?: 'auto' | 'sekolah_dinas' | 'madrasah_kemenag'
  fase_a_narrative_only?: number; is_vocational?: number; is_boarding?: number
  kktp_mode?: 'deskripsi_kriteria' | 'rubrik' | 'interval_nilai'
  effective_track?: 'sekolah_dinas' | 'madrasah_kemenag'
  track_labels?: { institution_label: string; projek_label: string; rapor_portal_label: string; kktp_label: string; p5_scale: string[] }
}
export interface RaporOptions {
  period: RaporPeriod
  kelas: Array<{ id_kelas: number; nama_kelas: string; kode_kelas: string; level_id: number; guru_id: number | null }>
  mapel: Array<{ id_mapel: number; nama_mapel: string; kode: string; kelompok: string }>
  students: Array<{ id_siswa: number; nama: string; nis: string; id_kelas: number }>
  guru: Array<{ id_guru: number; nama_guru: string }>
  ekstra: Array<{ id_ekstra: number; nama_ekstra: string; kode_ekstra: string }>
  settings: RaporSettings
  projects: RaporProject[]
}
export interface RaporTp { id: number; id_mapel: number; tingkat: string; fase: string; kode_tp: string; deskripsi_tp: string; kktp_nilai: number; urutan: number; nama_mapel?: string }
export interface RaporNilaiTp { id: number; id_siswa: number; id_rm_tp: number; nilai_formatif: number | null; nilai_sumatif: number | null; status_kktp: string }
export interface RaporNilaiAkhir { id: number; id_siswa: number; nilai_sumatif_lingkup: number | null; nilai_sas: number | null; nilai_akhir: number | null; deskripsi_tertinggi: string; deskripsi_bimbingan: string }
export interface RaporNilaiGrid {
  kelas: { id_kelas: number; nama_kelas: string; level_id: number }
  siswa: Array<{ id_siswa: number; nama: string; nis: string; nisn: string }>
  tp: RaporTp[]; nilai_tp: Record<string, Record<string, RaporNilaiTp>>; nilai_akhir: Record<string, RaporNilaiAkhir>
  settings: RaporSettings; nilai_dikunci: number
}
export interface RaporProject { id: number; fase: string; tingkat: string; tema: string; judul_projek: string; deskripsi_projek: string | null; dimensi_json: string | null; koordinator_guru_id: number | null; nama_koordinator?: string; status: string }
export interface RaporP5Grid {
  projek: RaporProject; kelas: { id_kelas: number; nama_kelas: string; level_id: number }
  siswa: Array<{ id_siswa: number; nama: string; nis: string }>; dimensi: string[]
  nilai: Record<string, Record<string, { id: number; capaian: string; catatan_proses: string }>>; nilai_dikunci: number
}
export interface RaporWaliGrid {
  kelas: { id_kelas: number; nama_kelas: string; level_id: number; guru_id: number | null }
  siswa: Array<{ id_siswa: number; nama: string; nis: string }>
  catatan: Record<string, { nilai: string; deskripsi: string }>
  kehadiran: Record<string, { sakit: number; izin: number; alpa: number }>
  prestasi: Record<string, Record<string, string | number>>
  sikap: Record<string, Record<string, { nilai: string; predikat: string; deskripsi: string }>>
  naik: Record<string, { naik: number }>
  ekstra: Record<string, Record<string, { nilai: number; predikat: string; deskripsi: string }>>
  daftar_ekstra: Record<string, { id_ekstra: number; nama_ekstra: string }>
  settings: RaporSettings
}
export interface RaporK13Grid {
  kelas: { id_kelas: number; nama_kelas: string; level_id: number }
  siswa: Array<{ id_siswa: number; nama: string; nis: string }>
  kkm: Record<string, unknown> | null; harian: Record<string, Record<string, string | number | null>>; pts: Record<string, { nilai: number | null; predikat: string | null }>; akhir: Record<string, { nilai: number | null; akhir: number | null; predikat: string | null }>
  kikd: Array<{ id_kikd: number; id_mapel?: number | null; id_kelas?: number | null; aspek: number; materi_kikd: string }>; settings: RaporSettings; nilai_dikunci: number
}
export interface RaporDualTrackMeta {
  effective_track: 'sekolah_dinas' | 'madrasah_kemenag'
  institution_label: string; projek_label: string
  is_fase_a_narrative: boolean; is_vocational: boolean; is_boarding: boolean; kktp_mode: string
}
export interface RaporReport {
  type: 'pts' | 'akhir'; title: string; period: RaporPeriod; settings: RaporSettings
  dual_track?: RaporDualTrackMeta
  sekolah: { nama: string; alamat: string; kecamatan: string; kota: string; logo: string | null }
  siswa: Record<string, unknown> & { id_siswa: number; nama: string; nis: string; nisn: string; nama_kelas: string }
  kelas: Record<string, unknown>; intrakurikuler: Array<Record<string, unknown> & { nama_mapel: string; nilai_akhir: number | null; deskripsi_tertinggi: string; deskripsi_bimbingan: string }>
  projek: Array<{ id: number; tema: string; judul_projek: string; dimensi: Array<{ dimensi: string; capaian: string; catatan: string }>; catatan: string }>
  catatan_wali: string; kehadiran: { sakit: number; izin: number; alpa: number } | null; prestasi: Record<string, unknown> | null
  sikap: Array<{ jenis: number; predikat: string; deskripsi: string }>; naik: { naik: number } | null; ekstra: Record<string, { nilai: number; deskripsi: string }>; daftar_ekstra: Record<string, { id_ekstra: number; nama_ekstra: string }>; k13: Array<Record<string, unknown>>
  boarding_suplemen?: Array<{ tanggal: string; surah: string; ayat_awal: string | number; ayat_akhir: string | number; predikat: string; catatan: string | null }>
}
export interface RaporBatchReport {
  type: 'pts' | 'akhir'; title: string; period: RaporPeriod; kelas: Record<string, unknown>; settings: RaporSettings
  total_students: number; reports: RaporReport[]
}
export interface RaporLeger { type: 'leger' | 'dkn'; title: string; period: RaporPeriod; kelas: { nama_kelas: string }; mapel: string; subjects: Record<number, string>; items: Array<Record<string, unknown> & { id_siswa: number; nama_siswa: string; nis: string; rata_km: number | null; rata_k13: number | null; km: Record<number, { nilai: number; predikat: string }>; k13: Record<number, { nilai: number; predikat: string }> }> }

export type RaporRemedialStatus = 'menunggu' | 'selesai' | 'batal'
export interface RaporRemedialItem {
  id: number
  id_tp: number
  id_smt: number
  id_kelas: number
  id_mapel: number
  id_siswa: number
  id_rm_tp: number
  nilai_sebelum: number | string
  tanggal_remedial: string | null
  metode: string | null
  nilai_sesudah: number | string | null
  status: RaporRemedialStatus
  catatan_guru: string | null
  created_at: string
  updated_at: string
  nama_siswa: string | null
  nis: string | null
  nama_kelas?: string | null
  nama_mapel?: string | null
  kode_tp: string | null
  deskripsi_tp: string | null
  kktp_nilai: number | string | null
}
