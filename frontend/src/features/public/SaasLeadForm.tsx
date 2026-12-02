import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Send } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Card, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { Honeypot } from './PublicUi'
import { LeadSchema, type LeadForm } from './types'

export interface SaasLeadPackage {
  id:number|string
  package_code?:string
  package_name?:string
  code?:string
  kode?:string
  name?:string
  nama?:string
}

export default function SaasLeadForm({ packages }: { packages: SaasLeadPackage[] }) {
  const { toast } = useToast()
  const form = useForm<LeadForm>({ resolver: zodResolver(LeadSchema), defaultValues: { website: '', nama_pic: '', nama_sekolah: '', jabatan: '', jenjang: 'SMA / MA', kabupaten_kota: '', rentang_siswa: '150 - 300 siswa', no_wa: '', kebutuhan_utama: 'Jadwalkan Demo Produk', paket_minat: 'konsultasi', butuh_custom_domain: false, ref: 'landing_page' } })
  const submit = useMutation({ mutationFn: (values: LeadForm) => publicApiFetch<{ id: number }>('/public/saas/leads', { method: 'POST', body: values }), onSuccess: () => { toast('Permintaan demo berhasil dikirim. Tim NOS akan menghubungi Anda.', 'success'); form.reset() }, onError: (e: Error) => toast(e.message, 'error') })
  return (
    <Card id="demo" className="scroll-mt-24 border-slate-800 bg-slate-900/70 p-5 text-white sm:p-7">
      <h2 className="text-2xl font-black text-white">Minta Demo / Coba Gratis</h2>
      <p className="mt-1 text-sm text-white/65">Ceritakan kebutuhan sekolah Anda. Tim NOS membantu assessment dan simulasi implementasi.</p>
      <form className="mt-5 grid gap-3 sm:grid-cols-2" onSubmit={form.handleSubmit((values) => submit.mutate(values))}>
        <Honeypot register={form.register} />
        <label><span className="mb-1 block text-xs font-bold text-white/65">Nama lengkap</span><Input className="border-slate-700 bg-slate-800 text-white" {...form.register('nama_pic')} /></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Jabatan</span><Input className="border-slate-700 bg-slate-800 text-white" {...form.register('jabatan')} /></label>
        <label className="sm:col-span-2"><span className="mb-1 block text-xs font-bold text-white/65">Sekolah / Yayasan</span><Input className="border-slate-700 bg-slate-800 text-white" {...form.register('nama_sekolah')} /></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Jenjang</span><Select className="border-slate-700 bg-slate-800 text-white" {...form.register('jenjang')}><option>SD / MI</option><option>SMP / MTs</option><option>SMA / MA</option><option>SMK</option><option>Yayasan / Multi-Unit</option></Select></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Kabupaten / Kota</span><Input className="border-slate-700 bg-slate-800 text-white" {...form.register('kabupaten_kota')} /></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Jumlah siswa</span><Select className="border-slate-700 bg-slate-800 text-white" {...form.register('rentang_siswa')}><option>&lt; 150 siswa</option><option>150 - 300 siswa</option><option>301 - 600 siswa</option><option>601 - 1.000 siswa</option><option>&gt; 1.000 siswa</option></Select></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Nomor WhatsApp</span><Input type="tel" className="border-slate-700 bg-slate-800 text-white" {...form.register('no_wa')} /></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Paket minat</span><Select className="border-slate-700 bg-slate-800 text-white" {...form.register('paket_minat')}><option value="konsultasi">Konsultasi</option>{packages.map((item) => {
          const code=item.package_code||item.code||item.kode||''
          const name=item.package_name||item.name||item.nama||code
          return <option key={item.id} value={code}>{name}</option>
        })}</Select></label>
        <label><span className="mb-1 block text-xs font-bold text-white/65">Kebutuhan utama</span><Select className="border-slate-700 bg-slate-800 text-white" {...form.register('kebutuhan_utama')}><option>Jadwalkan Demo Produk</option><option>Konsultasi Implementasi & Migrasi</option><option>Permintaan Uji Coba (Trial)</option><option>Penawaran Yayasan / Multi-Unit</option><option>Kemitraan Regional / Reseller</option></Select></label>
        <label className="sm:col-span-2"><span className="mb-1 block text-xs font-bold text-white/65">Catatan tambahan</span><Textarea className="border-slate-700 bg-slate-800 text-white" rows={3} {...form.register('catatan')} /></label>
        <label className="flex items-center gap-2 text-xs font-semibold sm:col-span-2"><input className="accent-teal-nos" type="checkbox" {...form.register('butuh_custom_domain')} /> Saya membutuhkan custom domain sekolah.</label>
        <input type="hidden" {...form.register('ref')} />
        <div className="sm:col-span-2"><Button type="submit" className="w-full" disabled={submit.isPending}><Send size={15} /> {submit.isPending ? 'Mengirim…' : 'Kirim Permintaan Demo'}</Button></div>
      </form>
    </Card>
  )
}
