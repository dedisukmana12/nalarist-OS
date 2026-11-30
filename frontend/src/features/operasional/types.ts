import { z } from 'zod'

export interface SuratItem { id: number; jenis: 'masuk' | 'keluar'; nomor_surat: string; kode_klasifikasi: string; perihal: string; pengirim_tujuan: string; tanggal_surat: string; ringkasan: string | null; sifat: string; status: string; verify_token: string }
export interface DisposisiItem { id: number; id_surat: number; nomor_surat: string; perihal: string; instruksi: string; kepada_jabatan: string; kepada_guru_id: number | null; nama_penerima: string | null; status_tindak_lanjut: string; batas_waktu: string | null }
export interface SuratOverview { stats: Record<string, number>; surat_list: SuratItem[]; disposisi_list: DisposisiItem[]; klasifikasi_list: Array<{ id: number; kode: string; nama_klasifikasi: string }>; template_list: Array<{ id: number; nama_template: string }>; can_manage: boolean; tahun: number }
export interface DiagnostikItem { id: number; id_siswa: number; id_kelas: number; gaya_belajar: string; kesiapan_belajar: string; minat_bakat: string; catatan_diferensiasi: string }
export interface ProgramItem { id: number; id_siswa: number; nama_siswa: string; id_kelas: number; nama_kelas: string; id_mapel: number; nama_mapel: string; jenis: 'remedial' | 'pengayaan'; nilai_awal: number | null; nilai_akhir: number | null; kktp_target: number; status: string; jadwal_pelaksanaan: string | null; catatan_guru: string | null }
export interface DiagnostikOverview { stats: Record<string, number>; diagnostik_list: DiagnostikItem[]; program_list: ProgramItem[]; kelas_list: Array<{ id_kelas: number; nama_kelas: string }>; mapel_list: Array<{ id_mapel: number; nama_mapel: string }>; siswa_list: Array<{ id_siswa: number; nama: string; nis: string }> }
export interface SetoranItem { id: number; id_siswa: number; nama_siswa: string; tanggal: string; jenis: string; juz: number; surah: string; ayat_mulai: number; ayat_selesai: number; predikat: string; catatan_ustadz: string | null }
export interface PembiasaanItem { id: number; id_siswa: number; id_kelas: number; tanggal: string; sholat_dhuha: number; sholat_berjamaah: number; tadarus_literasi: number; infaq_peduli: number; adab_disiplin: number; catatan: string | null }
export interface TahfidzOverview { stats: Record<string, number>; setoran_list: SetoranItem[]; pembiasaan_list: PembiasaanItem[]; kelas_list: Array<{ id_kelas: number; nama_kelas: string }>; siswa_list: Array<{ id_siswa: number; nama: string; nis: string }>; tanggal: string }
export interface RekamItem { id: number; id_siswa: number; nama_siswa: string; golongan_darah: string; tinggi_cm: number | null; berat_kg: number | null; riwayat_alergi: string | null; penyakit_kronis: string | null; kontak_darurat: string | null }
export interface KunjunganItem { id: number; id_siswa: number; nama_siswa: string; tanggal: string; keluhan: string; tindakan_obat: string | null; status_pulang: string }
export interface ProdukItem { id: number; nama_produk: string; kategori: string; harga: number; stok: number; is_active: number }
export interface TransaksiItem { id: number; kode_trx: string; id_siswa: number; nama_siswa: string; total_belanja: number; ringkasan_item: string; metode: string; tanggal: string }
export interface SiswaOption { id_siswa: number; nama: string; nis: string; saldo?: number }
export interface UksOverview { stats: Record<string, number>; rekam_list: RekamItem[]; kunjungan_list: KunjunganItem[]; siswa_list: SiswaOption[] }
export interface KantinOverview { stats: Record<string, number>; produk_list: ProdukItem[]; transaksi_list: TransaksiItem[]; siswa_list: SiswaOption[] }
export interface AkreditasiOverview { tahun: number; audit: { total_butir: number; siap_butir: number; skor_siap: number; items: Array<{ butir: { id: number; kode_butir: string; komponen: string; indikator: string }; auto_records: number; is_ready: boolean; bukti_list: Array<{ id: number; judul_dokumen: string; tautan_url: string | null; status_verifikasi: string }> }> } }

export const SuratSchema = z.object({ id: z.coerce.number().positive().optional(), jenis: z.enum(['masuk', 'keluar']), nomor_surat: z.string().optional(), kode_klasifikasi: z.string().optional(), tanggal_surat: z.string().min(1), pengirim_tujuan: z.string().min(2), perihal: z.string().min(3), ringkasan: z.string().optional(), sifat: z.enum(['biasa', 'penting', 'segera', 'rahasia']), status: z.enum(['draft', 'tercatat', 'disposisi', 'selesai', 'arsip']) })
export type SuratForm = z.infer<typeof SuratSchema>
export const DisposisiSchema = z.object({ id_surat: z.coerce.number().positive(), kepada_jabatan: z.string().min(2), kepada_guru_id: z.preprocess((value) => value === '' || value === null || value === undefined ? undefined : value, z.coerce.number().positive().optional()), instruksi: z.string().min(3), batas_waktu: z.string().optional() })
export type DisposisiForm = z.infer<typeof DisposisiSchema>
export const DiagnostikSchema = z.object({ id_siswa: z.coerce.number().positive(), gaya_belajar: z.enum(['Visual', 'Auditori', 'Kinestetik', 'Campuran']), kesiapan_belajar: z.enum(['Perlu Bimbingan', 'Cukup Siap', 'Sangat Siap']), minat_bakat: z.string().optional(), catatan_diferensiasi: z.string().optional() })
export type DiagnostikForm = z.infer<typeof DiagnostikSchema>
export const ProgramSchema = z.object({ id_kelas: z.coerce.number().positive(), id_mapel: z.coerce.number().positive(), id_siswa: z.coerce.number().positive(), jenis: z.enum(['remedial', 'pengayaan']), nilai_awal: z.coerce.number().min(0).max(100).optional(), kktp_target: z.coerce.number().min(0).max(100), bentuk_layanan: z.string().min(2), jadwal_pelaksanaan: z.string().optional(), catatan_guru: z.string().optional() })
export type ProgramForm = z.infer<typeof ProgramSchema>
export const HasilSchema = z.object({ id: z.coerce.number().positive(), nilai_akhir: z.coerce.number().min(0).max(100), catatan_guru: z.string().optional() })
export type HasilForm = z.infer<typeof HasilSchema>
export const SetoranSchema = z.object({ id: z.coerce.number().positive().optional(), id_siswa: z.coerce.number().positive(), tanggal: z.string().min(1), jenis: z.enum(['ziyadah', 'murojaah', 'tahsin']), juz: z.coerce.number().min(1).max(30), surah: z.string().min(2), ayat_mulai: z.coerce.number().min(1), ayat_selesai: z.coerce.number().min(1), predikat: z.enum(['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Perlu Pembinaan']), catatan_ustadz: z.string().optional() })
export type SetoranForm = z.infer<typeof SetoranSchema>
export const PembiasaanSchema = z.object({ id_siswa: z.coerce.number().positive(), dhuha: z.boolean(), jamaah: z.boolean(), tadarus: z.boolean(), infaq: z.boolean(), adab: z.boolean(), catatan: z.string().optional() })
export type PembiasaanForm = z.infer<typeof PembiasaanSchema>
const optionalPositiveNumber = z.preprocess((value) => value === '' || value === null || value === undefined ? undefined : value, z.coerce.number().positive().optional())
export const RekamSchema = z.object({ id_siswa: z.coerce.number().positive(), golongan_darah: z.string().optional(), tinggi_cm: optionalPositiveNumber, berat_kg: optionalPositiveNumber, riwayat_alergi: z.string().optional(), penyakit_kronis: z.string().optional(), kontak_darurat: z.string().optional() })
export type RekamForm = z.infer<typeof RekamSchema>
export const KunjunganSchema = z.object({ id: z.coerce.number().positive().optional(), id_siswa: z.coerce.number().positive(), tanggal: z.string().min(1), keluhan: z.string().min(3), tindakan_obat: z.string().optional(), status_pulang: z.enum(['kembali_kelas', 'istirahat_uks', 'dijemput_ortu', 'rujuk_faskes']) })
export type KunjunganForm = z.infer<typeof KunjunganSchema>
export const ProdukSchema = z.object({ id: z.coerce.number().positive().optional(), nama_produk: z.string().min(2), kategori: z.enum(['makanan', 'minuman', 'atk_koperasi']), harga: z.coerce.number().min(0), stok: z.coerce.number().min(0) })
export type ProdukForm = z.infer<typeof ProdukSchema>
export const TopupSchema = z.object({ id_siswa: z.coerce.number().positive(), nominal: z.coerce.number().int().positive() })
export type TopupForm = z.infer<typeof TopupSchema>
export const CheckoutSchema = z.object({ id_siswa: z.coerce.number().positive(), id_produk: z.coerce.number().positive(), qty: z.coerce.number().int().positive(), metode: z.enum(['saldo_deposit', 'tunai']) })
export type CheckoutForm = z.infer<typeof CheckoutSchema>
export const BuktiSchema = z.object({ id: z.coerce.number().positive().optional(), id_butir: z.coerce.number().positive(), tahun: z.coerce.number().positive(), judul_dokumen: z.string().min(3), tautan_url: z.string().url().optional().or(z.literal('')), catatan: z.string().optional() })
export type BuktiForm = z.infer<typeof BuktiSchema>
