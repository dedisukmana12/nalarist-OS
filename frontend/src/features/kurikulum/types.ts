export interface ActivePeriod { id_tp: number; id_smt: number; tahun: string | null; semester: string | null }

export interface MapelOption { id_mapel: number; kode: string | null; nama_mapel: string }
export interface GuruOption { id_guru: number; nama_guru: string }
export interface KurikulumOptions { mapels: MapelOption[]; gurus: GuruOption[] }

export interface KurikulumDocument {
  id: number; id_tp: number; mode_naungan: 'kemenag' | 'dinas'; jenjang_label: string
  judul: string; judul_dokumen: string; nomor_sk: string; status: 'draft' | 'reviu' | 'disahkan'
  catatan_reviu: string | null; nama_kepala: string; nip_kepala: string; nama_komite: string
  jabatan_pengesah: string; nama_pengesah: string; nip_pengesah: string
  tanggal_pengesahan: string | null; kota_pengesahan: string; updated_at: string | null
}

export interface BabNarasi {
  id: number; dokumen_id: number; bab_utama: number; kode_subbab: string; judul_subbab: string
  urutan: number; konten_html: string | null; sumber_penulisan: 'kosong' | 'manual' | 'ai_assisted'; updated_at: string | null
}

export interface StrukturJp {
  id: number; dokumen_id: number; id_mapel: number | null; nama_mapel: string; kelompok: 'pai_arab' | 'wajib' | 'pilihan' | 'mulok'
  tingkat: string; jp_intra_minggu: number; jp_kokurikuler_tahun: number; pekan_efektif: number
  total_jp_tahun: number; alokasi_blok: string; keterangan: string; urutan: number
}

export interface Kokurikuler {
  id: number; dokumen_id: number; nama_program: string; tema: string; dimensi_dpl_json: string | null
  panca_cinta_json: string | null; mapel_terkait: string; tingkat_sasaran: string; semester: '1' | '2' | '1 & 2'
  alokasi_jp: number; bentuk_kegiatan: string | null; asesmen_ringkas: string | null; urutan: number
}

export interface KalenderItem {
  id: number; dokumen_id: number; semester: '1' | '2'; tanggal_mulai: string; tanggal_selesai: string | null
  kategori: 'kbm_efektif' | 'asesmen' | 'kokurikuler' | 'libur' | 'hari_besar' | 'rapor'; uraian: string
}

export interface EvaluasiItem {
  id: number; dokumen_id: number; tanggal_rapat: string; pimpinan_rapat: string; komponen_terdampak: string
  jenis_tindakan: 'dipertahankan' | 'disempurnakan' | 'ditambahkan' | 'dihapus'; uraian_evaluasi: string; tindak_lanjut: string | null
}

export interface CpBankItem {
  id: number; sumber_regulasi: 'BSKAP_046_2025' | 'PENDIS_9941_2025'; id_mapel: number; fase: 'A' | 'B' | 'C' | 'D' | 'E' | 'F'
  tingkat_kelas?: string | null; kode_cp: string | null; elemen: string; narasi_cp: string; insersi_kbc: string | null; aktif: number
  nama_mapel: string | null; kode_mapel: string | null
}

export interface CpAssignedScope {
  restricted: boolean
  mapel_ids: number[]
  fases: string[]
  levels: number[]
  summary: string[]
}

export interface PerangkatAjar {
  id: number; id_tp: number; id_smt: number; id_guru: number; id_mapel: number; fase: 'E' | 'F'; tingkat: string
  jenis: 'atp' | 'prota' | 'promes' | 'modul_ajar' | 'kktp'; judul: string; ringkasan: string | null
  file_path: string | null; pendekatan_dl: number; insersi_kbc: number
  status_verifikasi: 'draft' | 'diajukan' | 'revisi' | 'disahkan'; catatan_wakamad: string | null
  verified_by: number | null; verified_at: string | null; created_at: string | null; updated_at: string | null; nama_guru: string | null; nama_mapel: string | null
  kode_mapel: string | null; verifier_name: string | null
}

export interface ProkerItem {
  id: number; id_tp: number; id_smt: number; siklus: 'tahunan' | 'semester' | 'bulanan' | 'mingguan' | 'harian'
  bidang: string; nama_program: string; tujuan: string | null; indikator_mutu: string | null; regulasi_acuan: string | null
  target_waktu: string | null; pic_nama: string | null; status: 'belum' | 'berjalan' | 'selesai' | 'tertunda'
  realisasi_persen: number; catatan: string | null; urutan: number
}

export interface BebanKerja {
  id_guru: number; nama_guru: string; nip: string; nama_jabatan: string; kelas_wali: string
  jtm: number; ekuivalensi: number; total_jp: number; status: 'ideal' | 'overload' | 'kurang'
}

export interface SupervisiItem {
  id: number; id_tp: number; id_smt: number; id_guru: number; id_mapel: number | null; kelas_observasi: string | null
  supervisor_nama: string; tanggal: string; tahap: 'pra_observasi' | 'observasi_kelas' | 'pasca_observasi'
  skor_perencanaan: number; skor_deep_learning: number; skor_kbc: number; skor_asesmen: number
  nilai_akhir: string; predikat: string | null; catatan_pembinaan: string | null; tindak_lanjut: string | null; status: 'terjadwal' | 'selesai'
  nama_guru: string | null; nama_mapel: string | null; nip?: string | null
}

export interface MgmpLog {
  id: number; id_tp: number; id_smt: number; id_guru: number | null; tanggal: string
  jenis: 'mgmp_internal' | 'kombel' | 'iht_workshop' | 'rakor_kurikulum'; topik: string; pemateri: string | null
  jumlah_peserta: number; notulen: string | null; rencana_tindak_lanjut: string | null
}

export interface PlenoItem {
  id: number; id_tp: number; id_smt: number; jenis: 'tka' | 'asesmen_madrasah' | 'mapel_pilihan' | 'kenaikan_kelas' | 'kelulusan'
  nomor_ba: string | null; tanggal: string; judul: string; pimpinan_rapat: string | null; jumlah_hadir: number
  total_peserta_siswa: number; ringkasan_keputusan: string | null; tindak_lanjut: string | null; status: 'draft' | 'disahkan'
}

export interface KurikulumOverview {
  period: ActivePeriod; dokumen: KurikulumDocument; discovery: Record<string, string>; stats: Record<string, unknown>
  progress: Record<string, number>; babs: BabNarasi[]; proker_stats: Record<string, number>; proker_list: ProkerItem[]
  perangkat_stats: Record<string, number>; perangkat_list: PerangkatAjar[]; cp_bank_count: number
  can_manage: boolean; can_teach: boolean; guru_id: number; filters: Record<string, unknown>
}

export interface DokumenData {
  dokumen: KurikulumDocument; discovery: Record<string, string>; discovery_template: Record<string, string>
  bab_template: Array<{ bab: number; kode: string; urut: number; judul: string }>; babs: BabNarasi[]
  other_docs: Array<{ id: number; id_tp: number; judul_dokumen: string; mode_naungan: string; status: string; tahun: string }>
  can_manage: boolean
}

export interface LaporanData {
  dokumen: KurikulumDocument; progress: Record<string, number>; proker: ProkerItem[]; proker_stats: Record<string, number>
  perangkat_stats: Record<string, number>; beban_kerja: BebanKerja[]; supervisi: SupervisiItem[]
  supervisi_stats: Record<string, number>; mgmp: MgmpLog[]; pleno: PlenoItem[]; asesmen_stats: Record<string, number>
  evidence: Record<string, number>
}
