import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, FormActions, FormField, selectClass } from './MasterShared'
import type { SiswaDetail } from './types'

const optionalEmail = z.union([z.string().email('Email tidak valid'), z.literal('')])
const StudentSchema = z.object({
  nisn: z.string().regex(/^\d{1,10}$/, 'NISN harus 1-10 digit'), nis: z.string().trim().min(1, 'NIS wajib diisi').max(20),
  nama: z.string().trim().min(2, 'Nama minimal 2 karakter').max(50), username: z.string().trim().min(1, 'Username wajib diisi').max(50),
  kelas_awal: z.number().int().nonnegative(), tahun_masuk: z.string().trim().max(30), jenis_kelamin: z.string(),
  tempat_lahir: z.string().trim().max(100), tanggal_lahir: z.string(), agama: z.string().trim().max(10),
  hp: z.string().trim().max(15), email: optionalEmail, sekolah_asal: z.string().trim().max(100),
  anak_ke: z.number().int().nonnegative(), status_keluarga: z.string(), alamat: z.string(), rt: z.string().trim().max(5), rw: z.string().trim().max(5),
  kelurahan: z.string().trim().max(100), kecamatan: z.string().trim().max(100), kabupaten: z.string().trim().max(100), provinsi: z.string().trim().max(100), kode_pos: z.number().int().nonnegative(),
  nama_ayah: z.string().trim().max(150), tgl_lahir_ayah: z.string().trim().max(50), pendidikan_ayah: z.string().trim().max(50), pekerjaan_ayah: z.string().trim().max(100), nohp_ayah: z.string().trim().max(20), alamat_ayah: z.string(),
  nama_ibu: z.string().trim().max(50), tgl_lahir_ibu: z.string().trim().max(50), pendidikan_ibu: z.string().trim().max(50), pekerjaan_ibu: z.string().trim().max(100), nohp_ibu: z.string().trim().max(20), alamat_ibu: z.string(),
  nama_wali: z.string().trim().max(150), tgl_lahir_wali: z.string().trim().max(50), pendidikan_wali: z.string().trim().max(50), pekerjaan_wali: z.string().trim().max(100), nohp_wali: z.string().trim().max(20), alamat_wali: z.string(),
  nik: z.string().trim().min(1, 'NIK wajib diisi').max(30), warga_negara: z.string().trim().min(1, 'Kewarganegaraan wajib diisi').max(20),
})
type StudentForm = z.infer<typeof StudentSchema>

const defaults: StudentForm = {
  nisn: '', nis: '', nama: '', username: '', kelas_awal: 0, tahun_masuk: '', jenis_kelamin: 'L', tempat_lahir: '', tanggal_lahir: '', agama: '', hp: '', email: '', sekolah_asal: '',
  anak_ke: 0, status_keluarga: '', alamat: '', rt: '', rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', kode_pos: 0,
  nama_ayah: '', tgl_lahir_ayah: '', pendidikan_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', alamat_ayah: '', nama_ibu: '', tgl_lahir_ibu: '', pendidikan_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', alamat_ibu: '',
  nama_wali: '', tgl_lahir_wali: '', pendidikan_wali: '', pekerjaan_wali: '', nohp_wali: '', alamat_wali: '', nik: '', warga_negara: 'Indonesia',
}

export default function StudentDialog({ open, onClose, studentId }: { open: boolean; onClose: () => void; studentId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [photo, setPhoto] = useState<File | null>(null)
  const detail = useQuery({ queryKey: ['master-detail', 'siswa', studentId], queryFn: async () => (await apiFetch<SiswaDetail>(`/master/detail/siswa?id_siswa=${studentId}`)).data, enabled: open && studentId > 0 })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<StudentForm>({ resolver: zodResolver(StudentSchema), defaultValues: defaults })
  useEffect(() => {
    if (!open) return
    const row = detail.data
    const source = row ?? defaults
    const values = Object.fromEntries(Object.keys(defaults).map((key) => [key, String(source[key as keyof typeof source] ?? defaults[key as keyof typeof defaults])])) as unknown as StudentForm
    for (const key of ['kelas_awal', 'anak_ke', 'kode_pos'] as const) values[key] = Number(values[key]) || 0
    reset(values)
    setPhoto(null)
  }, [open, detail.data, reset])
  const save = useMutation({
    mutationFn: (values: StudentForm) => {
      const form = new FormData()
      Object.entries(values).forEach(([key, value]) => form.append(key, String(value)))
      if (studentId > 0) form.append('id_siswa', String(studentId))
      if (photo) form.append('foto', photo)
      return apiUpload('/master/siswa/save', form)
    },
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['master-list'] }); qc.invalidateQueries({ queryKey: ['master-stats'] }); qc.invalidateQueries({ queryKey: ['master-detail'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const field = (name: keyof StudentForm, label: string, options: { type?: string; maxLength?: number } = {}) => <FormField label={label} error={errors[name]?.message}><Input type={options.type} maxLength={options.maxLength} {...register(name, name === 'kelas_awal' || name === 'anak_ke' || name === 'kode_pos' ? { valueAsNumber: true } : undefined)} /></FormField>
  return <Dialog open={open} onClose={onClose} wide title={studentId ? 'Edit Profil Siswa' : 'Tambah Profil Siswa'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-4">
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Identitas & Akademik</h3><div className="grid gap-3 sm:grid-cols-4">{field('nisn', 'NISN', { maxLength: 10 })}{field('nis', 'NIS', { maxLength: 20 })}{field('nama', 'Nama Lengkap')}{field('username', 'Username')}{field('kelas_awal', 'Kelas Awal', { type: 'number' })}{field('tahun_masuk', 'Tahun Masuk / Angkatan')}<FormField label="Jenis Kelamin"><select {...register('jenis_kelamin')} className={selectClass}><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></FormField>{field('tempat_lahir', 'Tempat Lahir')}{field('tanggal_lahir', 'Tanggal Lahir', { type: 'date' })}{field('agama', 'Agama')}{field('sekolah_asal', 'Sekolah Asal')}{field('hp', 'No. HP')}{field('email', 'Email', { type: 'email' })}</div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Alamat & Keluarga</h3><div className="grid gap-3 sm:grid-cols-6">{field('anak_ke', 'Anak Ke', { type: 'number' })}{field('status_keluarga', 'Status Keluarga')}{field('rt', 'RT')}{field('rw', 'RW')}{field('kelurahan', 'Kelurahan')}{field('kecamatan', 'Kecamatan')}{field('kabupaten', 'Kabupaten')}{field('provinsi', 'Provinsi')}{field('kode_pos', 'Kode Pos', { type: 'number' })}</div><div className="mt-3"><FormField label="Alamat Lengkap"><Textarea {...register('alamat')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Ayah</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_ayah', 'Nama Ayah')}{field('tgl_lahir_ayah', 'Tanggal Lahir')}{field('pendidikan_ayah', 'Pendidikan')}{field('pekerjaan_ayah', 'Pekerjaan')}{field('nohp_ayah', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Ayah"><Textarea {...register('alamat_ayah')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Ibu</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_ibu', 'Nama Ibu')}{field('tgl_lahir_ibu', 'Tanggal Lahir')}{field('pendidikan_ibu', 'Pendidikan')}{field('pekerjaan_ibu', 'Pekerjaan')}{field('nohp_ibu', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Ibu"><Textarea {...register('alamat_ibu')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Wali</h3><div className="grid gap-3 sm:grid-cols-3">{field('nama_wali', 'Nama Wali')}{field('tgl_lahir_wali', 'Tanggal Lahir')}{field('pendidikan_wali', 'Pendidikan')}{field('pekerjaan_wali', 'Pekerjaan')}{field('nohp_wali', 'No. HP')}</div><div className="mt-3"><FormField label="Alamat Wali"><Textarea {...register('alamat_wali')} rows={2} /></FormField></div></section>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Kewarganegaraan & Foto</h3><div className="grid gap-3 sm:grid-cols-3">{field('nik', 'NIK', { maxLength: 30 })}{field('warga_negara', 'Warga Negara')}<div className="text-xs font-bold">Foto Siswa<div className="mt-2 flex items-center gap-3">{detail.data?.foto && <img src={`/${detail.data.foto}`} alt="Foto siswa" className="h-14 w-14 rounded-full object-cover" />}<input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setPhoto(event.target.files?.[0] ?? null)} className="text-xs" /><span className="font-normal text-[var(--muted)]">Maks. 2 MB</span></div></div></div></section>
    <ApiRowError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}
