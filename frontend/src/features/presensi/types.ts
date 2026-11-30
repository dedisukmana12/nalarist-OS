export interface GateLog {
  id: number; nama: string; nis: string; nama_kelas: string | null; jenis: string; status: string
  waktu: string; jam_masuk?: string; jam_pulang?: string; alasan: string | null; wa_queued: number
}
export interface RadarCard {
  id_kelas: number; nama_kelas: string; nama_mapel: string; nama_guru: string; state: string; label: string
  jadwal_mulai: string; jadwal_selesai: string; jurnal: { id: number } | null
}
export interface IzinRow {
  id: number; nama: string; nis: string; nama_kelas: string | null; jenis_izin: string; tanggal_mulai: string
  tanggal_selesai: string; keterangan: string | null; status_persetujuan: string
}
export interface PresensiOverview {
  tanggal: string; jam_ke: number; gate_stats: Record<string, number>; recent_logs: GateLog[]
  radar: { counts: Record<string, number>; cards: RadarCard[] }; izin_ortu: IzinRow[]
  wa_stats: Record<string, number>; kelas_list: Array<{ id_kelas: number; nama_kelas: string }>; can_manage: boolean
  safety_truancy?: Array<{ id: number; id_siswa: number; nama: string; nis: string; nama_kelas: string | null; nama_mapel: string | null; jam_ke: number; status_kbm: string; handling_status: string; detected_at: string }>
}
export interface GateData {
  tanggal: string; day_config: Record<string, unknown>; default_mode: string; stats: Record<string, number>
  recent_logs: GateLog[]
  unscanned: Array<{ id_siswa: number; nis: string; nama: string; nama_kelas: string | null }>
  kelas_list: Array<{ id_kelas: number; nama_kelas: string }>
}
export interface ScanResult {
  code: string; message: string; id_log?: number; row_status?: string; wa_queued_count?: number
  student?: { id_siswa: number; nama: string; nis: string; nama_kelas: string | null }
  security_hold_alert?: boolean; security_hold_message?: string | null
}
export interface KbmSchedule {
  id_jadwal: number; id_kelas: number; nama_kelas: string; id_mapel: number; nama_mapel: string
  id_guru: number; nama_guru: string; jam_ke: number; jadwal_mulai: string
}
export interface KbmJournal {
  id: number; id_kelas: number; nama_kelas: string; id_mapel: number | null; nama_mapel: string | null
  id_guru: number; nama_guru: string; jam_ke: number; topik: string | null; catatan_kbm: string | null; status: string
}
export interface KbmContext {
  tanggal: string; slots: Record<string, { jam_ke: number; mulai: string; selesai: string; label: string }>
  kelas_list: Array<{ id_kelas: number; nama_kelas: string }>; schedules: KbmSchedule[]; today_jurnals: KbmJournal[]; can_override: boolean
}
export interface KbmStudent { id: number; id_siswa: number; nama: string; nis: string; status: string; catatan: string | null }
export interface KbmDetail extends KbmJournal { siswa_list: KbmStudent[] }
export interface CardStudent {
  id_siswa: number; nis: string; nisn: string; nama: string; nama_kelas: string | null; foto: string | null
  qr_payload: string; barcode_value: string
}
export interface CardClass { id_kelas: number; nama_kelas: string; token: string; qr_payload: string; wali_kelas: string | null }
export interface CardsData { students: CardStudent[]; kelas_list: CardClass[] }
export interface RekapSiswa extends CardStudent {
  rekap_tepat: number; rekap_telat: number; rekap_menit_telat: number; rekap_izin: number
  rekap_pulang_cepat: number; rekap_pulang: number; rekap_alfa: number; rekap_bolos_kbm: number
}
export interface RekapGuru {
  id_guru: number; nama_guru: string; total_sesi: number; hadir_tepat: number; hadir_telat: number
  rata_menit_telat: number; izin_tugas: number; kelas_kosong: number; double_lock_count: number; persen_ketertiban: number
}
export interface RekapData {
  bulan: string; tanggal: string; tanggal_mulai: string | null; tanggal_selesai: string | null; id_siswa: number | null; kelas_list: Array<{ id_kelas: number; nama_kelas: string }>
  rekap_siswa: RekapSiswa[]; rekap_guru: RekapGuru[]
  lapis2_sore: Array<{ id: number; nama: string; nis: string; nama_kelas: string | null; waktu_masuk: string }>
}
export interface PresensiConfigDay {
  hari_ke: number; nama_hari: string; is_aktif: number; jam_mulai_masuk: string; batas_tepat_waktu: string
  batas_cutoff_pagi: string; jam_mulai_pulang: string; jam_batas_pulang: string; wajib_scan_pulang: number
  cooldown_menit: number; ambang_kelas_kosong_menit: number; double_lock_pengurus: number
  auto_poin_terlambat: number; auto_poin_bolos: number; notif_ortu_masuk: number; notif_ortu_pulang: number
  notif_ortu_izin_pulang: number; notif_ortu_bolos: number; notif_guru_kelas_kosong: number; mode_tujuan_ortu: string
}
export interface WaConfig {
  mode: string; provider: string; api_url: string; api_token: string; sender_number: string
  bridge_host: string; bridge_port: number; bridge_secret: string; jeda_min_detik: number; jeda_maks_detik: number
  maks_percobaan: number; tpl_masuk_tepat: string; tpl_masuk_telat: string; tpl_izin_pulang: string; tpl_pulang: string
  tpl_cutoff_alfa: string; tpl_bolos_kbm: string; tpl_guru_kosong: string
}
export interface WaOutbox {
  id: number; tujuan: string; nama_penerima: string | null; pesan: string; jenis: string; status: string
  percobaan: number; jadwal_kirim: string; terkirim_at: string | null; error: string | null
}
export interface WaData { config: WaConfig; stats: Record<string, number>; outbox: WaOutbox[] }
