import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { KeyRound } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, FormActions, FormField, selectClass } from './MasterShared'
import type { SiswaDetail } from './types'

const optionalEmail = z.union([z.string().email('Email tidak valid'), z.literal('')])
const StudentSchema = z.object({
  nisn: z.string().regex(/^\d{1,10}$/, 'NISN harus 1-10 digit'), nis: z.string().trim().min(1, 'NIS wajib diisi').max(20),
  nama: z.string().trim().min(2, 'Nama minimal 2 karakter').max(150), username: z.string().trim().min(1, 'Username wajib diisi').max(50),
  kelas_awal: z.number().int().nonnegative(), tahun_masuk: z.string().trim().max(30), jenis_kelamin: z.string(),
  tempat_lahir: z.string().trim().max(100), tanggal_lahir: z.string(), agama: z.string().trim().max(40),
  hp: z.string().trim().max(25), email: optionalEmail, sekolah_asal: z.string().trim().max(100),
  anak_ke: z.number().int().nonnegative(), status_keluarga: z.string(), alamat: z.string(), rt: z.string().trim().max(5), rw: z.string().trim().max(5),
  kelurahan: z.string().trim().max(100), kecamatan: z.string().trim().max(100), kabupaten: z.string().trim().max(100), provinsi: z.string().trim().max(100), kode_pos: z.number().int().nonnegative(),
  nama_ayah: z.string().trim().max(150), tgl_lahir_ayah: z.string().trim().max(50), pendidikan_ayah: z.string().trim().max(50), pekerjaan_ayah: z.string().trim().max(100), nohp_ayah: z.string().trim().max(20), alamat_ayah: z.string(),
  nama_ibu: z.string().trim().max(150), tgl_lahir_ibu: z.string().trim().max(50), pendidikan_ibu: z.string().trim().max(50), pekerjaan_ibu: z.string().trim().max(100), nohp_ibu: z.string().trim().max(20), alamat_ibu: z.string(),
  nama_wali: z.string().trim().max(150), tgl_lahir_wali: z.string().trim().max(50), pendidikan_wali: z.string().trim().max(50), pekerjaan_wali: z.string().trim().max(100), nohp_wali: z.string().trim().max(20), alamat_wali: z.string(),
  nik: z.string().trim().min(1, 'NIK wajib diisi').max(30), warga_negara: z.string().trim().min(1, 'Kewarganegaraan wajib diisi').max(20),
  // EMIS 4.0 & Dapodik F-PD standard profile fields
  no_kk: z.string().trim().max(20), no_akta_lahir: z.string().trim().max(60), dusun: z.string().trim().max(100),
  jenis_tinggal: z.string().trim().max(40), moda_transportasi: z.string().trim().max(60), kebutuhan_khusus: z.string().trim().max(120),
  nik_ayah: z.string().trim().max(20), nik_ibu: z.string().trim().max(20), nik_wali: z.string().trim().max(20),
  npsn_sekolah_asal: z.string().trim().max(16), jenis_pendaftaran: z.string().trim().max(30), tanggal_masuk_sekolah: z.string().trim().max(20),
  no_kip: z.string().trim().max(40), tinggi_badan: z.string().trim().max(6), berat_badan: z.string().trim().max(6), jarak_km: z.string().trim().max(10),
})
type StudentForm = z.infer<typeof StudentSchema>

const defaults: StudentForm = {
  nisn: '', nis: '', nama: '', username: '', kelas_awal: 0, tahun_masuk: '', jenis_kelamin: 'L', tempat_lahir: '', tanggal_lahir: '', agama: '', hp: '', email: '', sekolah_asal: '',
  anak_ke: 0, status_keluarga: '', alamat: '', rt: '', rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', kode_pos: 0,
  nama_ayah: '', tgl_lahir_ayah: '', pendidikan_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', alamat_ayah: '', nama_ibu: '', tgl_lahir_ibu: '', pendidikan_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', alamat_ibu: '',
  nama_wali: '', tgl_lahir_wali: '', pendidikan_wali: '', pekerjaan_wali: '', nohp_wali: '', alamat_wali: '', nik: '', warga_negara: 'Indonesia',
  no_kk: '', no_akta_lahir: '', dusun: '', jenis_tinggal: '', moda_transportasi: '', kebutuhan_khusus: '',
  nik_ayah: '', nik_ibu: '', nik_wali: '', npsn_sekolah_asal: '', jenis_pendaftaran: '', tanggal_masuk_sekolah: '',
  no_kip: '', tinggi_badan: '', berat_badan: '', jarak_km: '',
}

export default function StudentDialog({ open, onClose, studentId }: { open: boolean; onClose: () => void; studentId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [photo, setPhoto] = useState<File | null>(null)
  const [autoCreateAccount, setAutoCreateAccount] = useState(true)
  const [credential, setCredential] = useState<{ username: string; password: string; nama: string } | null>(null)
  const detail = useQuery({ queryKey: ['master-detail', 'siswa', studentId], queryFn: async () => (await apiFetch<SiswaDetail & { id_user?: number | null }>(`/master/detail/siswa?id_siswa=${studentId}`)).data, enabled: open && studentId > 0 })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<StudentForm>({ resolver: zodResolver(StudentSchema), defaultValues: defaults })
  useEffect(() => {
    if (!open) return
    const row = detail.data
    const profil = (row?.profil_standar ?? {}) as Record<string, unknown>
    const source = row ? { ...profil, ...row } : defaults
    const values = Object.fromEntries(Object.keys(defaults).map((key) => [key, String((source as Record<string, unknown>)[key] ?? defaults[key as keyof typeof defaults])])) as unknown as StudentForm
    for (const key of ['kelas_awal', 'anak_ke', 'kode_pos'] as const) values[key] = Number(values[key]) || 0
    reset(values)
    setPhoto(null)
    setAutoCreateAccount(studentId === 0)
  }, [open, detail.data, studentId, reset])
  const save = useMutation({
    mutationFn: (values: StudentForm) => {
      const form = new FormData()
      Object.entries(values).forEach(([key, value]) => form.append(key, String(value)))
      if (studentId > 0) form.append('id_siswa', String(studentId))
      if (autoCreateAccount) form.append('auto_create_account', '1')
      if (photo) form.append('foto', photo)
      return apiUpload<{ id_siswa: number; account?: { ok: boolean; username?: string; temporary_password?: string; nama?: string } }>('/master/siswa/save', form)
    },
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['master-list'] })
      qc.invalidateQueries({ queryKey: ['master-stats'] })
      qc.invalidateQueries({ queryKey: ['master-detail'] })
      qc.invalidateQueries({ queryKey: ['users-overview'] })
      qc.invalidateQueries({ queryKey: ['users-unlinked'] })
      toast(response.message, 'success')
      const acc = response.data.account
      onClose()
      if (acc?.ok && acc.username && acc.temporary_password) {
        setCredential({ username: acc.username, password: acc.temporary_password, nama: acc.nama ?? '' })
      }
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const field = (name: keyof StudentForm, label: string, options: { type?: string; maxLength?: number } = {}) => <FormField label={label} error={errors[name]?.message}><Input type={options.type} maxLength={options.maxLength} {...register(name, name === 'kelas_awal' || name === 'anak_ke' || name === 'kode_pos' ? { valueAsNumber: true } : undefined)} /></FormField>
  const hasAccount = Boolean(studentId > 0 && detail.data?.id_user)
  return <><Dialog open={open} onClose={onClose} wide title={studentId ? 'Edit Profil Siswa' : 'Tambah Profil Siswa'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-4">
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Identitas & Akademik</h3><div className="grid gap-3 sm:grid-cols-4">{field('nisn', 'NISN', { maxLength: 10 })}{field('nis', 'NIS', { maxLength: 20 })}{field('nama', 'Nama Lengkap')}{field('username', 'Username')}{field('kelas_awal', 'Kelas Awal', { type: 'number' })}{field('tahun_masuk', 'Tahun Masuk / Angkatan')}<FormField label="Jenis Kelamin"><select {...register('jenis_kelamin')} className={selectClass}><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></FormField>{field('tempat_lahir', 'Tempat Lahir')}{field('tanggal_lahir', 'Tanggal Lahir', { type: 'date' })}{field('agama', 'Agama')}{field('sekolah_asal', 'Sekolah Asal')}{field('hp', 'No. HP')}{field('email', 'Email', { type: 'email' })}</div>{!hasAccount && <label className="mt-3 flex items-center gap-2 rounded-lg border border-teal-nos/30 bg-teal-nos/5 px-3 py-2 text-xs font-semibold"><input type="checkbox" checked={autoCreateAccount} onChange={(e) => setAutoCreateAccount(e.target.checked)} /><KeyRound size={13} className="text-teal-nos" /><span>Buat akun login siswa otomatis (Ion Auth) sekaligus tampilkan password sementara</span></label>}</section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Alamat & Keluarga</h3><div className="grid gap-3 sm:grid-cols-6">{field('anak_ke', 'Anak Ke', { type: 'number' })}{field('status_keluarga', 'Status Keluarga')}{field('rt', 'RT')}{field('rw', 'RW')}{field('kelurahan', 'Kelurahan')}{field('kecamatan', 'Kecamatan')}{field('kabupaten', 'Kabupaten')}{field('provinsi', 'Provinsi')}{field('kode_pos', 'Kode Pos', { type: 'number' })}</div><div className="mt-3"><FormField label="Alamat Lengkap"><Textarea {...register('alamat')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Ayah</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_ayah', 'Nama Ayah')}{field('tgl_lahir_ayah', 'Tanggal Lahir')}{field('pendidikan_ayah', 'Pendidikan')}{field('pekerjaan_ayah', 'Pekerjaan')}{field('nohp_ayah', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Ayah"><Textarea {...register('alamat_ayah')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Ibu</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_ibu', 'Nama Ibu')}{field('tgl_lahir_ibu', 'Tanggal Lahir')}{field('pendidikan_ibu', 'Pendidikan')}{field('pekerjaan_ibu', 'Pekerjaan')}{field('nohp_ibu', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Ibu"><Textarea {...register('alamat_ibu')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Wali</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_wali', 'Nama Wali')}{field('tgl_lahir_wali', 'Tanggal Lahir')}{field('pendidikan_wali', 'Pendidikan')}{field('pekerjaan_wali', 'Pekerjaan')}{field('nohp_wali', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Wali"><Textarea {...register('alamat_wali')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Profil Standar EMIS 4.0 &amp; Dapodik (F-PD)</h3><div className="grid gap-3 sm:grid-cols-4">{field('no_kk', 'No. KK (16 digit)', { maxLength: 20 })}{field('no_akta_lahir', 'No. Akta Lahir')}{field('dusun', 'Nama Dusun')}{field('jenis_tinggal', 'Tempat Tinggal')}{field('moda_transportasi', 'Moda Transportasi')}{field('kebutuhan_khusus', 'Kebutuhan Khusus')}{field('nik_ayah', 'NIK Ayah', { maxLength: 20 })}{field('nik_ibu', 'NIK Ibu', { maxLength: 20 })}{field('nik_wali', 'NIK Wali', { maxLength: 20 })}{field('npsn_sekolah_asal', 'NPSN Sekolah Asal', { maxLength: 16 })}{field('jenis_pendaftaran', 'Jenis Pendaftaran')}{field('tanggal_masuk_sekolah', 'Tgl Masuk Sekolah', { type: 'date' })}{field('no_kip', 'Nomor KIP')}{field('tinggi_badan', 'Tinggi Badan (cm)')}{field('berat_badan', 'Berat Badan (kg)')}{field('jarak_km', 'Jarak ke Sekolah (km)')}</div>{Boolean(detail.data?.profil_standar?.ppdb_no_peserta) && <div className="mt-2 rounded-lg border border-emerald-500/30 bg-emerald-500/5 px-3 py-2 text-xs text-emerald-700 dark:text-emerald-300">Asal Pendaftaran PPDB: <strong>{String(detail.data?.profil_standar?.ppdb_no_peserta)}</strong> (Dipromosikan {String(detail.data?.profil_standar?.promoted_at ?? '-')})</div>}</section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Kewarganegaraan &amp; Foto</h3><div className="grid gap-3 sm:grid-cols-3">{field('nik', 'NIK', { maxLength: 30 })}{field('warga_negara', 'Warga Negara')}<div className="text-xs font-bold">Foto Siswa<div className="mt-2 flex items-center gap-3">{detail.data?.foto && <img src={`/${detail.data.foto}`} alt="Foto siswa" className="h-14 w-14 rounded-full object-cover" />}<input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setPhoto(event.target.files?.[0] ?? null)} className="text-xs" /><span className="font-normal text-[var(--muted)]">Maks. 2 MB</span></div></div></div></section>
    <ApiRowError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
  <Dialog open={Boolean(credential)} onClose={() => setCredential(null)} title="Akun Login Siswa Berhasil Dibuat">
    {credential && (
      <div className="space-y-3 text-sm">
        <p className="text-xs text-[var(--muted)]">Simpan password sementara berikut. Password hanya ditampilkan sekali ini.</p>
        <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 dark:bg-white/[0.03]">
          <div className="font-bold">{credential.nama}</div>
          <div className="mt-2 flex items-center justify-between text-xs"><span className="text-[var(--muted)]">Username</span><code className="rounded bg-teal-500/15 px-2 py-0.5 font-mono font-bold text-teal-700 dark:text-teal-300">@{credential.username}</code></div>
          <div className="mt-1.5 flex items-center justify-between text-xs"><span className="text-[var(--muted)]">Password Sementara</span><code className="rounded bg-amber-500/15 px-2 py-0.5 font-mono font-bold">{credential.password}</code></div>
        </div>
        <div className="flex justify-end"><Button size="sm" onClick={() => setCredential(null)}>Selesai</Button></div>
      </div>
    )}
  </Dialog></>
}
