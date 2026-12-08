import { useSearchParams } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Send } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Card, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { Honeypot } from './PublicUi'
import { PpdbRegisterSchema, type PpdbOverview, type PpdbRegisterForm } from './types'

function Field({ label, error, required = false, children, className = '' }: { label: string; error?: string; required?: boolean; children: React.ReactNode; className?: string }) {
  return (
    <label className={`block ${className}`}>
      <span className="mb-1 block text-xs font-bold text-[var(--muted)]">{label}{required && <span className="ml-0.5 text-red-600">*</span>}</span>
      {children}
      {error && <span role="alert" className="mt-1 block text-xs font-semibold text-red-600">{error}</span>}
    </label>
  )
}

export default function PpdbRegisterForm({ waveId, paths, onSuccess }: { waveId: number; paths: PpdbOverview['jalur']; onSuccess: (data: { no_peserta: string; auth_pin: string }) => void }) {
  const { toast } = useToast()
  const [searchParams] = useSearchParams()
  const initialRef = (searchParams.get('ref') ?? '').trim().toUpperCase().slice(0, 30)
  const form = useForm<PpdbRegisterForm>({ resolver: zodResolver(PpdbRegisterSchema), defaultValues: { website: '', gelombang_id: waveId, jalur_id: paths[0]?.id ?? 0, referral_code: initialRef, nisn: '', nik: '', nama_lengkap: '', jenis_kelamin: 'L', tempat_lahir: '', tanggal_lahir: '', agama: 'Islam', sekolah_asal: '', no_hp: '', email: '', alamat_lengkap: '', rt: '', rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', nama_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', nama_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', nama_wali: '', nohp_wali: '' } })
  const save = useMutation({ mutationFn: (values: PpdbRegisterForm) => publicApiFetch<{ no_peserta: string; auth_pin: string }>('/public/ppdb/register', { method: 'POST', body: values }), onSuccess: (res) => { toast('Pendaftaran berhasil. Simpan nomor peserta dan PIN Anda.', 'success'); onSuccess(res.data) }, onError: (e: Error) => toast(e.message, 'error') })
  const { errors } = form.formState
  const handleInvalid = (invalidErrors: typeof errors) => {
    const firstKey = Object.keys(invalidErrors)[0]
    const firstMsg = firstKey ? (invalidErrors[firstKey as keyof typeof invalidErrors]?.message as string | undefined) : undefined
    toast(firstMsg ? `Periksa formulir: ${firstMsg}` : 'Masih ada kolom wajib yang belum diisi dengan benar.', 'error')
    if (firstKey) {
      const el = document.querySelector<HTMLElement>(`[name="${firstKey}"]`)
      el?.scrollIntoView({ behavior: 'smooth', block: 'center' })
      el?.focus()
    }
  }
  return (
    <Card className="p-5 sm:p-7">
      <form className="space-y-6" noValidate onSubmit={form.handleSubmit((values) => save.mutate(values), handleInvalid)}>
        <Honeypot register={form.register} />
        <input type="hidden" {...form.register('gelombang_id')} />
        <div>
          <h2 className="text-lg font-black">1. Pilihan Jalur &amp; Referral</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Jalur pendaftaran" required error={errors.jalur_id?.message}><Select {...form.register('jalur_id')}>{paths.map((path) => <option key={path.id} value={path.id}>{path.nama}</option>)}</Select></Field>
            <Field label="Kode Referral / Marketing (opsional)" error={errors.referral_code?.message}><Input maxLength={30} placeholder="Mis. MKT-BUDI (kosongkan jika tidak ada)" {...form.register('referral_code')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">2. Data Calon Siswa</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Nama lengkap" required error={errors.nama_lengkap?.message}><Input {...form.register('nama_lengkap')} /></Field>
            <Field label="NISN (10 digit)" required error={errors.nisn?.message}><Input inputMode="numeric" maxLength={10} {...form.register('nisn')} /></Field>
            <Field label="NIK (opsional)" error={errors.nik?.message}><Input inputMode="numeric" maxLength={16} {...form.register('nik')} /></Field>
            <Field label="Jenis kelamin" required error={errors.jenis_kelamin?.message}><Select {...form.register('jenis_kelamin')}><option value="L">Laki-laki</option><option value="P">Perempuan</option></Select></Field>
            <Field label="Tempat lahir" required error={errors.tempat_lahir?.message}><Input {...form.register('tempat_lahir')} /></Field>
            <Field label="Tanggal lahir" required error={errors.tanggal_lahir?.message}><Input type="date" {...form.register('tanggal_lahir')} /></Field>
            <Field label="Agama" required error={errors.agama?.message}><Input {...form.register('agama')} /></Field>
            <Field label="Asal sekolah" required error={errors.sekolah_asal?.message}><Input {...form.register('sekolah_asal')} /></Field>
            <Field label="Nomor HP/WhatsApp" required error={errors.no_hp?.message}><Input type="tel" {...form.register('no_hp')} /></Field>
            <Field label="Email (opsional)" error={errors.email?.message}><Input type="email" {...form.register('email')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">3. Alamat</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-6">
            <Field label="Alamat lengkap" required error={errors.alamat_lengkap?.message} className="sm:col-span-6"><Textarea rows={3} {...form.register('alamat_lengkap')} /></Field>
            <Field label="RT" error={errors.rt?.message}><Input {...form.register('rt')} /></Field><Field label="RW" error={errors.rw?.message}><Input {...form.register('rw')} /></Field>
            <Field label="Kelurahan" error={errors.kelurahan?.message} className="sm:col-span-2"><Input {...form.register('kelurahan')} /></Field><Field label="Kecamatan" error={errors.kecamatan?.message} className="sm:col-span-2"><Input {...form.register('kecamatan')} /></Field>
            <Field label="Kabupaten" error={errors.kabupaten?.message} className="sm:col-span-3"><Input {...form.register('kabupaten')} /></Field><Field label="Provinsi" error={errors.provinsi?.message} className="sm:col-span-3"><Input {...form.register('provinsi')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">4. Orang Tua / Wali</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Nama ayah" required error={errors.nama_ayah?.message}><Input {...form.register('nama_ayah')} /></Field><Field label="HP ayah" error={errors.nohp_ayah?.message}><Input type="tel" {...form.register('nohp_ayah')} /></Field>
            <Field label="Pekerjaan ayah" error={errors.pekerjaan_ayah?.message}><Input {...form.register('pekerjaan_ayah')} /></Field><Field label="Nama ibu" required error={errors.nama_ibu?.message}><Input {...form.register('nama_ibu')} /></Field>
            <Field label="HP ibu" error={errors.nohp_ibu?.message}><Input type="tel" {...form.register('nohp_ibu')} /></Field><Field label="Pekerjaan ibu" error={errors.pekerjaan_ibu?.message}><Input {...form.register('pekerjaan_ibu')} /></Field>
            <Field label="Nama wali (opsional)" error={errors.nama_wali?.message}><Input {...form.register('nama_wali')} /></Field><Field label="HP wali (opsional)" error={errors.nohp_wali?.message}><Input type="tel" {...form.register('nohp_wali')} /></Field>
          </div>
        </div>
        <div className="flex justify-end"><Button type="submit" disabled={save.isPending}><Send size={15} /> {save.isPending ? 'Menyimpan…' : 'Kirim Pendaftaran'}</Button></div>
      </form>
    </Card>
  )
}
