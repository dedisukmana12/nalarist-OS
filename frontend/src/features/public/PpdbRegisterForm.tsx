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

function Field({ label, children, className = '' }: { label: string; children: React.ReactNode; className?: string }) {
  return <label className={`block ${className}`}><span className="mb-1 block text-xs font-bold text-[var(--muted)]">{label}</span>{children}</label>
}

export default function PpdbRegisterForm({ waveId, paths, onSuccess }: { waveId: number; paths: PpdbOverview['jalur']; onSuccess: (data: { no_peserta: string; auth_pin: string }) => void }) {
  const { toast } = useToast()
  const [searchParams] = useSearchParams()
  const initialRef = (searchParams.get('ref') ?? '').trim().toUpperCase().slice(0, 30)
  const form = useForm<PpdbRegisterForm>({ resolver: zodResolver(PpdbRegisterSchema), defaultValues: { website: '', gelombang_id: waveId, jalur_id: paths[0]?.id ?? 0, referral_code: initialRef, nisn: '', nik: '', nama_lengkap: '', jenis_kelamin: 'L', tempat_lahir: '', tanggal_lahir: '', agama: 'Islam', sekolah_asal: '', no_hp: '', email: '', alamat_lengkap: '', rt: '', rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', nama_ayah: '', pekerjaan_ayah: '', nohp_ayah: '', nama_ibu: '', pekerjaan_ibu: '', nohp_ibu: '', nama_wali: '', nohp_wali: '' } })
  const save = useMutation({ mutationFn: (values: PpdbRegisterForm) => publicApiFetch<{ no_peserta: string; auth_pin: string }>('/public/ppdb/register', { method: 'POST', body: values }), onSuccess: (res) => { toast('Pendaftaran berhasil. Simpan nomor peserta dan PIN Anda.', 'success'); onSuccess(res.data) }, onError: (e: Error) => toast(e.message, 'error') })
  return (
    <Card className="p-5 sm:p-7">
      <form className="space-y-6" onSubmit={form.handleSubmit((values) => save.mutate(values))}>
        <Honeypot register={form.register} />
        <input type="hidden" {...form.register('gelombang_id')} />
        <div>
          <h2 className="text-lg font-black">1. Pilihan Jalur &amp; Referral</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Jalur pendaftaran"><Select {...form.register('jalur_id')}>{paths.map((path) => <option key={path.id} value={path.id}>{path.nama}</option>)}</Select></Field>
            <Field label="Kode Referral / Marketing (opsional)"><Input maxLength={30} placeholder="Mis. MKT-BUDI (kosongkan jika tidak ada)" {...form.register('referral_code')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">2. Data Calon Siswa</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Nama lengkap"><Input {...form.register('nama_lengkap')} /></Field>
            <Field label="NISN (10 digit)"><Input inputMode="numeric" maxLength={10} {...form.register('nisn')} /></Field>
            <Field label="NIK (opsional)"><Input inputMode="numeric" maxLength={16} {...form.register('nik')} /></Field>
            <Field label="Jenis kelamin"><Select {...form.register('jenis_kelamin')}><option value="L">Laki-laki</option><option value="P">Perempuan</option></Select></Field>
            <Field label="Tempat lahir"><Input {...form.register('tempat_lahir')} /></Field>
            <Field label="Tanggal lahir"><Input type="date" {...form.register('tanggal_lahir')} /></Field>
            <Field label="Agama"><Input {...form.register('agama')} /></Field>
            <Field label="Asal sekolah"><Input {...form.register('sekolah_asal')} /></Field>
            <Field label="Nomor HP/WhatsApp"><Input type="tel" {...form.register('no_hp')} /></Field>
            <Field label="Email (opsional)"><Input type="email" {...form.register('email')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">3. Alamat</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-6">
            <Field label="Alamat lengkap" className="sm:col-span-6"><Textarea rows={3} {...form.register('alamat_lengkap')} /></Field>
            <Field label="RT"><Input {...form.register('rt')} /></Field><Field label="RW"><Input {...form.register('rw')} /></Field>
            <Field label="Kelurahan" className="sm:col-span-2"><Input {...form.register('kelurahan')} /></Field><Field label="Kecamatan" className="sm:col-span-2"><Input {...form.register('kecamatan')} /></Field>
            <Field label="Kabupaten" className="sm:col-span-3"><Input {...form.register('kabupaten')} /></Field><Field label="Provinsi" className="sm:col-span-3"><Input {...form.register('provinsi')} /></Field>
          </div>
        </div>
        <div>
          <h2 className="text-lg font-black">4. Orang Tua / Wali</h2>
          <div className="mt-3 grid gap-3 sm:grid-cols-2">
            <Field label="Nama ayah"><Input {...form.register('nama_ayah')} /></Field><Field label="HP ayah"><Input type="tel" {...form.register('nohp_ayah')} /></Field>
            <Field label="Pekerjaan ayah"><Input {...form.register('pekerjaan_ayah')} /></Field><Field label="Nama ibu"><Input {...form.register('nama_ibu')} /></Field>
            <Field label="HP ibu"><Input type="tel" {...form.register('nohp_ibu')} /></Field><Field label="Pekerjaan ibu"><Input {...form.register('pekerjaan_ibu')} /></Field>
            <Field label="Nama wali (opsional)"><Input {...form.register('nama_wali')} /></Field><Field label="HP wali (opsional)"><Input type="tel" {...form.register('nohp_wali')} /></Field>
          </div>
        </div>
        <div className="flex justify-end"><Button type="submit" disabled={save.isPending}><Send size={15} /> {save.isPending ? 'Menyimpan…' : 'Kirim Pendaftaran'}</Button></div>
      </form>
    </Card>
  )
}
