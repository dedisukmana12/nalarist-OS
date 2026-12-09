import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { MessageCircle, Send } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Card, Input, Select } from '../../components/ui/ui'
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

function resolvePartnerRef(): string {
  try {
    const params = new URLSearchParams(window.location.search)
    const fromUrl = (params.get('ref') ?? '').trim().replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 40)
    if (fromUrl) {
      localStorage.setItem('nos.partner_ref', JSON.stringify({ code: fromUrl, ts: Date.now() }))
      return fromUrl
    }
    const stored = localStorage.getItem('nos.partner_ref')
    if (stored) {
      const parsed = JSON.parse(stored) as { code?: string; ts?: number }
      if (parsed.code && parsed.ts && (Date.now() - parsed.ts) < 30 * 86400 * 1000) {
        return parsed.code
      }
    }
  } catch { /* ignore storage errors */ }
  return 'landing_page'
}

export default function SaasLeadForm({ packages, selectedPackageCode, appliedPromoCode }: { packages: SaasLeadPackage[]; selectedPackageCode?: string; appliedPromoCode?: string }) {
  const { toast } = useToast()
  const [studentCount, setStudentCount] = useState('')
  const initialRef = resolvePartnerRef()
  const form = useForm<LeadForm>({ resolver: zodResolver(LeadSchema), defaultValues: { website: '', nama_pic: '', nama_sekolah: '', jabatan: '', jenjang: 'SMA / MA', kabupaten_kota: '', rentang_siswa: '150 - 300 siswa', no_wa: '', kebutuhan_utama: 'Jadwalkan Demo Produk', paket_minat: selectedPackageCode || 'konsultasi', promo_code: appliedPromoCode || '', butuh_custom_domain: false, ref: initialRef } })
  useEffect(() => {
    if (selectedPackageCode) {
      form.setValue('paket_minat', selectedPackageCode, { shouldValidate: true })
    }
  }, [selectedPackageCode, form])
  useEffect(() => {
    form.setValue('promo_code', appliedPromoCode || '', { shouldValidate: false })
  }, [appliedPromoCode, form])
  const submit = useMutation({ mutationFn: (values: LeadForm) => publicApiFetch<{ id: number }>('/public/saas/leads', { method: 'POST', body: values }), onSuccess: () => { toast('Permintaan demo berhasil dikirim. Tim Nalarist OS akan menghubungi Anda.', 'success'); form.reset(); setStudentCount('') }, onError: (e: Error) => toast(e.message, 'error') })
  const contactName = form.watch('nama_pic')
  const schoolName = form.watch('nama_sekolah')
  const whatsappText = `Halo Nalarist OS, saya ${contactName || '[nama]'} dari ${schoolName || '[nama sekolah]'} ingin menjadwalkan demo.`
  const whatsappUrl = `https://wa.me/6285175212285?text=${encodeURIComponent(whatsappText)}`
  function updateStudentCount(value: string) {
    setStudentCount(value)
    const count = Number(value)
    if (!Number.isFinite(count) || count < 1) return
    const range = count < 150 ? '< 150 siswa'
      : count <= 300 ? '150 - 300 siswa'
        : count <= 600 ? '301 - 600 siswa'
          : count <= 1000 ? '601 - 1.000 siswa' : '> 1.000 siswa'
    form.setValue('rentang_siswa', range, { shouldValidate: true })
  }
  function submitValues(values: LeadForm) {
    submit.mutate({
      ...values,
      kabupaten_kota: values.kabupaten_kota || 'Belum diinformasikan',
      rentang_siswa: form.getValues('rentang_siswa'),
      kebutuhan_utama: values.paket_minat === 'yayasan_multi_unit' ? 'Penawaran Yayasan / Multi-Unit' : 'Jadwalkan Demo Produk',
      catatan: [values.catatan, studentCount ? `Perkiraan jumlah siswa: ${studentCount}` : ''].filter(Boolean).join('\n'),
      butuh_custom_domain: values.butuh_custom_domain ?? false,
      promo_code: (values.promo_code || appliedPromoCode || '').trim().toUpperCase() || undefined,
      ref: values.ref || 'landing_page',
    })
  }
  return (
    <Card id="demo-form" className="scroll-mt-28 border-slate-800 bg-slate-900/70 p-5 text-white sm:p-7">
      <h2 className="text-2xl font-black text-white">Jadwalkan Demo Gratis</h2>
      <p className="mt-1 text-sm text-slate-300">Isi informasi singkat berikut agar tim Nalarist OS dapat menyiapkan demo yang sesuai kebutuhan sekolah Anda.</p>
      {appliedPromoCode && (
        <div className="mt-3 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-200">
          Kode promo / harga spesial <span className="font-mono">{appliedPromoCode}</span> akan otomatis dilampirkan pada permintaan Anda.
        </div>
      )}
      <form className="mt-5 space-y-4" onSubmit={form.handleSubmit(submitValues)}>
        <Honeypot register={form.register} />
        <fieldset><legend className="mb-1 block text-xs font-bold text-slate-200">Nama Lengkap & Jabatan</legend><div className="grid gap-3 sm:grid-cols-2"><Input required autoComplete="name" aria-label="Nama lengkap" placeholder="Bpk. Ahmad" className="border-slate-700 bg-slate-800 text-white" {...form.register('nama_pic')} /><Input required aria-label="Jabatan" placeholder="Kepala Sekolah / Waka Kurikulum" className="border-slate-700 bg-slate-800 text-white" {...form.register('jabatan')} /></div></fieldset>
        <label className="block"><span className="mb-1 block text-xs font-bold text-slate-200">Nama Sekolah / Madrasah / Yayasan</span><Input required className="border-slate-700 bg-slate-800 text-white" {...form.register('nama_sekolah')} /></label>
        <fieldset><legend className="mb-1 block text-xs font-bold text-slate-200">Jenjang & Perkiraan Jumlah Siswa</legend><div className="grid gap-3 sm:grid-cols-2"><Select required aria-label="Jenjang" className="border-slate-700 bg-slate-800 text-white" {...form.register('jenjang')}><option>SD / MI</option><option>SMP / MTs</option><option>SMA / MA</option><option>SMK</option><option>Yayasan / Multi-Unit</option></Select><Input required type="number" min="1" inputMode="numeric" aria-label="Perkiraan jumlah siswa" placeholder="Contoh: 420 siswa" value={studentCount} onChange={event=>updateStudentCount(event.target.value)} className="border-slate-700 bg-slate-800 text-white" /></div></fieldset>
        <label className="block"><span className="mb-1 block text-xs font-bold text-slate-200">Nomor WhatsApp Aktif</span><Input required type="tel" autoComplete="tel" placeholder="08xx atau 628xx" className="border-slate-700 bg-slate-800 text-white" {...form.register('no_wa')} /></label>
        <label className="block"><span className="mb-1 block text-xs font-bold text-slate-200">Paket / Kebutuhan Utama yang Diminati</span><Select className="border-slate-700 bg-slate-800 text-white" {...form.register('paket_minat')}><option value="konsultasi">Konsultasi paket yang sesuai</option><option value="yayasan_multi_unit">Paket Yayasan / Multi-Unit</option>{packages.map(item => {
          const code=item.package_code||item.code||item.kode||''
          const name=item.package_name||item.name||item.nama||code
          return <option key={item.id} value={code}>{name}</option>
        })}</Select></label>
        <input type="hidden" {...form.register('promo_code')} />
        <input type="hidden" {...form.register('ref')} />
        <div className="space-y-3">
          <Button type="submit" className="w-full" disabled={submit.isPending}><Send size={15} /> {submit.isPending ? 'Mengirim…' : 'Jadwalkan Demo Gratis'}</Button>
          <a href={whatsappUrl} target="_blank" rel="noreferrer" className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-600 px-4 py-2.5 text-sm font-bold text-slate-100 transition hover:bg-white/10"><MessageCircle size={16}/> Tanya Langsung via WhatsApp</a>
          <p className="text-center text-xs leading-5 text-slate-300">Tim kami merespons melalui WhatsApp pada jam kerja (Senin–Sabtu, 08.00–17.00 WIB).</p>
        </div>
      </form>
    </Card>
  )
}
