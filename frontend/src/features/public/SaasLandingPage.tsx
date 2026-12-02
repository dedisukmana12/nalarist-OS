import { useEffect, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { ArrowRight, Bot, CheckCircle2, CreditCard, GraduationCap, MonitorCheck, ShieldCheck, Smartphone, Sparkles } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatRupiah } from './PublicUi'
import SaasLeadForm from './SaasLeadForm'
import type { SaasLanding } from './types'
import type { SaasLeadPackage } from './SaasLeadForm'

const pillars = [
  { icon: GraduationCap, title: 'Akademik & Rapor', text: 'Kurikulum, asesmen, CBT, rapor 8DPL, dan intervenasi belajar dalam satu alur data.' },
  { icon: CreditCard, title: 'Keuangan Transparan', text: 'Tagihan, kas, institusi, pembayaran, dan audit trail dengan kontrol peran yang ketat.' },
  { icon: MonitorCheck, title: 'Operasional Sekolah', text: 'E-Surat, PPDB, tahfidz, UKS, kantin, akreditasi, hingga CMS website sekolah.' },
  { icon: Smartphone, title: 'Mobile & Orang Tua', text: 'Portal orang tua dan aplikasi Android berlogo sekolah untuk informasi harian.' },
  { icon: Bot, title: 'Managed AI Guru', text: 'Asisten perencanaan ajar, media belajar, dan knowledge base dengan kuota paket.' },
  { icon: ShieldCheck, title: 'Multi-Tenant Aman', text: 'Isolasi database, object-level authorization, CSRF, dan audit untuk setiap sekolah.' },
]

interface LandingPackage extends SaasLeadPackage {
  tagline?:string|null;target_segment?:string|null;description?:string|null;price_monthly:number;price_annual:number
  setup_fee:number;max_siswa:number;ai_quota_monthly:number;include_custom_domain:boolean|number
  include_exambrowser:boolean|number;features:string[];badge_text?:string|null;is_highlighted:boolean|number
}
type LandingResponse=Omit<SaasLanding,'packages'>&{packages:LandingPackage[]}

export default function SaasLandingPage() {
  const [legal, setLegal] = useState<'privacy' | 'terms' | 'portability' | null>(null)
  const { data, isLoading, error } = useQuery({ queryKey: ['public-saas-landing'], queryFn: async () => (await publicApiFetch<LandingResponse>('/public/saas/landing')).data })
  useEffect(() => { document.title = 'NOS — Platform SaaS Manajemen Sekolah & AI Multi-Jenjang | Nalarist OS' }, [])
  if (isLoading) return <div className="space-y-4"><Skeleton className="h-80 w-full" /><Skeleton className="h-64 w-full" /></div>
  if (error || !data) return <EmptyState title="Landing page belum dapat dimuat" description={error instanceof Error ? error.message : 'Silakan coba lagi.'} />
  
  return (
    <div className="bg-slate-950 text-white min-h-screen flex flex-col">
      <header className="border-b border-slate-800 bg-slate-950/80 backdrop-blur sticky top-0 z-40">
        <div className="mx-auto max-w-7xl px-6 py-4 flex items-center justify-between">
          <div className="font-black text-lg">
            <span className="text-teal-nos">Nalarist</span> OS
          </div>
          <nav className="flex gap-6 items-center text-sm">
            <a href="#fitur" className="hover:text-teal-nos transition">Fitur</a>
            <a href="#harga" className="hover:text-teal-nos transition">Harga</a>
            <a href="https://demo.nalarist-os.duckdns.org/auth" className="rounded-lg border border-teal-nos/50 px-4 py-2 hover:bg-teal-nos/10 transition">Demo Sekolah</a>
            <a href="https://owner.nalarist-os.duckdns.org/app/saasowner" className="rounded-lg bg-teal-nos px-4 py-2 font-semibold hover:bg-emerald-nos transition">Backoffice</a>
          </nav>
        </div>
      </header>

      <main className="flex-1 mx-auto max-w-7xl w-full px-6 py-14">
        <div className="space-y-14">
          <section className="relative overflow-hidden rounded-3xl bg-slate-900/50 border border-slate-800 px-6 py-14 text-white shadow-2xl sm:px-10 sm:py-20">
            <div className="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-teal-nos/30 blur-3xl" />
            <div className="relative grid gap-10 lg:grid-cols-[1.15fr_.85fr] lg:items-center">
              <div>
                <Badge tone="success" className="bg-white/10 text-white"><Sparkles size={12} className="mr-1" /> Platform SaaS Manajemen Sekolah</Badge>
                <h1 className="mt-5 text-4xl font-black leading-[1.08] tracking-tight sm:text-6xl">Nalarist OS — Operasional Sekolah & AI Multi-Jenjang</h1>
                <p className="mt-5 max-w-2xl text-base leading-8 text-white/70">Dari akademik, keuangan, operasional, hingga website publik dan AI guru. NOS membantu sekolah dan madrasah bertumbuh dengan data yang rapi, aman, dan saling terhubung.</p>
                <div className="mt-8 flex flex-wrap gap-3">
                  <a href="#demo" className="inline-flex items-center gap-2 rounded-xl bg-teal-nos px-5 py-3 text-sm font-extrabold text-white transition hover:bg-emerald-nos">Minta Demo Gratis <ArrowRight size={16} /></a>
                  <a href="https://demo.nalarist-os.duckdns.org/auth" className="inline-flex items-center gap-2 rounded-xl border border-white/25 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">Demo Sekolah Live</a>
                </div>
                <div className="mt-8 flex flex-wrap gap-6 text-xs text-white/60">
                  <span><strong className="text-white">{data.stats.modules}+</strong> modul terintegrasi</span>
                  <span><strong className="text-white">{data.stats.uptime}</strong> target ketersediaan</span>
                  <span><strong className="text-white">{data.stats.tenants}</strong> sekolah terhubung</span>
                </div>
              </div>
              <div className="rounded-2xl border border-white/15 bg-white/[0.06] p-5 backdrop-blur-sm">
                <div className="flex items-center justify-between border-b border-white/10 pb-4">
                  <div>
                    <p className="text-xs uppercase tracking-[0.18em] text-white/50">Pratinjau Command Center</p>
                    <p className="mt-1 font-bold">Contoh tampilan dashboard</p>
                  </div>
                  <Badge tone="info">Simulasi</Badge>
                </div>
                <div className="mt-4 grid grid-cols-2 gap-3">
                  {[['Siswa aktif', '—'], ['Kehadiran', '—'], ['Tagihan terkumpul', '—'], ['AI terpakai', '—']].map(([label, value]) => (
                    <div key={label} className="rounded-xl bg-white/[0.06] p-4">
                      <p className="text-[11px] uppercase tracking-wide text-white/50">{label}</p>
                      <p className="mt-2 text-2xl font-black">{value}</p>
                    </div>
                  ))}
                </div>
                <div className="mt-4 rounded-xl bg-emerald-400/10 p-4 text-xs leading-6 text-emerald-200">
                  <CheckCircle2 size={15} className="mr-1 inline" /> Data operasional hanya ditampilkan setelah sekolah masuk ke tenant masing-masing.
                </div>
              </div>
            </div>
          </section>

          <section id="fitur">
            <div className="max-w-2xl">
              <p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">All-in-One School OS</p>
              <h2 className="mt-2 text-3xl font-black">Lebih sedikit administrasi. Lebih banyak fokus belajar.</h2>
            </div>
            <div className="mt-7 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
              {pillars.map(({ icon: Icon, title, text }) => (
                <Card key={title} className="border-slate-800 bg-slate-900/70 p-5 text-white">
                  <span className="grid h-11 w-11 place-items-center rounded-xl bg-teal-nos/10 text-teal-nos"><Icon size={22} /></span>
                  <h3 className="mt-4 text-lg font-black text-white">{title}</h3>
                  <p className="mt-2 text-sm leading-6 text-white/65">{text}</p>
                </Card>
              ))}
            </div>
          </section>

          <section id="harga" className="scroll-mt-24">
            <div className="text-center">
              <p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">Paket Transparan</p>
              <h2 className="mt-2 text-3xl font-black">Sesuaikan dengan skala sekolah Anda.</h2>
              <p className="mt-2 text-sm text-white/65">Semua Paket Dapat Full Fitur Operasional Sekolah.</p>
            </div>
            <div className="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
              {data.packages.map((item) => {
                const highlighted=packageFlag(item.is_highlighted)
                const maxStudents=Number(item.max_siswa)
                const capacity=maxStudents===0?'Tanpa batas siswa':`${maxStudents.toLocaleString('id-ID')} siswa`
                const features=Array.isArray(item.features)?item.features:[]
                return <Card key={item.package_code||item.code||String(item.id)} className={`relative border-slate-800 bg-slate-900/70 p-6 text-white ${highlighted?'border-teal-nos shadow-lg shadow-teal-nos/10':''}`}>
                  {item.badge_text&&<Badge tone={highlighted?'success':'info'} className="absolute right-4 top-4">{item.badge_text}</Badge>}
                  <p className="text-xs font-bold uppercase tracking-wide text-teal-nos">{item.target_segment||capacity}</p>
                  <h3 className="mt-2 text-xl font-black text-white">{item.package_name||item.name||item.nama}</h3>
                  {(item.tagline||item.target_segment)&&<p className="mt-1 text-sm text-white/65">{item.tagline||item.target_segment}</p>}
                  <p className="mt-4 text-2xl font-black text-white">{formatRupiah(item.price_monthly)}<span className="text-xs font-semibold text-white/60"> / bln</span></p>
                  <p className="mt-1 text-sm font-semibold text-white/80">{formatRupiah(item.price_annual)} / thn</p>
                  <div className="mt-3 space-y-1 text-xs text-white/65"><p>Biaya setup: {formatRupiah(item.setup_fee)}</p><p>Kapasitas: {capacity}</p><p>{item.ai_quota_monthly} kredit AI / bulan</p></div>
                  <ul className="mt-4 space-y-2 text-sm text-white/85">
                    {packageFlag(item.include_custom_domain)&&<li className="flex items-center gap-2"><CheckCircle2 size={14} className="shrink-0 text-teal-nos"/>Custom domain</li>}
                    {packageFlag(item.include_exambrowser)&&<li className="flex items-center gap-2"><CheckCircle2 size={14} className="shrink-0 text-teal-nos"/>ExamBrowser</li>}
                    {features.map((feature,index)=><li key={`${index}-${feature}`} className="flex items-start gap-2"><CheckCircle2 size={14} className="mt-0.5 shrink-0 text-teal-nos"/><span>{feature}</span></li>)}
                  </ul>
                  <a href="#demo" className="mt-6 block"><Button variant={highlighted?'primary':'outline'} className={`w-full ${highlighted?'':'border-white/25 text-white hover:bg-white/10'}`}>Pilih Paket</Button></a>
                </Card>
              })}
              {data.packages.length===0&&<div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-center text-sm text-white/65 sm:col-span-2 xl:col-span-4">Belum ada paket aktif untuk ditampilkan.</div>}
            </div>
            <div className="mt-5 rounded-2xl border border-slate-800 bg-slate-900/60 p-5 text-sm leading-6 text-white/70">
              <p>Biaya setup dan fitur setiap paket mengikuti katalog aktif. Hubungi tim kami untuk penawaran sekolah multi-unit atau kebutuhan khusus.</p>
            </div>
          </section>

          <section className="grid gap-5 lg:grid-cols-[1fr_420px]">
            <div className="space-y-4">
              <Card className="bg-slate-900/50 border border-slate-800 p-6 text-white">
                <h2 className="text-2xl font-black">Implementasi terarah, bukan sekadar instalasi.</h2>
                <p className="mt-2 text-sm leading-7 text-white/65">Tim NOS membantu migrasi data, penyusunan role, pelatihan guru, dan evaluasi 30 hari pertama. Anda mendapatkan pendampingan agar sistem benar-benar digunakan.</p>
              </Card>
              <div className="grid gap-3 sm:grid-cols-2">
                {[['1', 'Assessment & simulasi'], ['2', 'Migrasi data aman'], ['3', 'Pelatihan peran'], ['4', 'Evaluasi & optimasi']].map(([number, title]) => (
                  <Card key={number} className="border-slate-800 bg-slate-900/70 p-4 text-white">
                    <span className="text-xs font-black text-teal-nos">LANGKAH {number}</span>
                    <p className="mt-1 font-bold text-white">{title}</p>
                  </Card>
                ))}
              </div>
            </div>
            <SaasLeadForm packages={data.packages} />
          </section>

          <section className="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 text-sm text-white">
            <div className="font-black">Kepatuhan, Privasi & Portabilitas Data</div>
            <p className="mt-2 text-white/65">NOS mengikuti prinsip UU PDP: data siswa tetap milik sekolah, minimisasi penggunaan, kontrol peran, dan hak ekspor arsip selama 30 hari setelah berhenti berlangganan.</p>
            <div className="mt-3 flex flex-wrap gap-2">
              <button type="button" className="text-teal-nos underline" onClick={() => setLegal('privacy')}>Kebijakan Privasi UU PDP</button>
              <button type="button" className="text-teal-nos underline" onClick={() => setLegal('terms')}>Ketentuan Layanan & SLA</button>
              <button type="button" className="text-teal-nos underline" onClick={() => setLegal('portability')}>Jaminan Ekspor 30 Hari</button>
            </div>
          </section>

          {legal && (
            <div className="fixed inset-0 z-50 grid place-items-center bg-slate-950/70 p-4" role="dialog" aria-modal="true">
              <div className="max-h-[80vh] max-w-xl overflow-y-auto rounded-2xl border border-slate-800 bg-slate-900 p-6 text-white">
                <div className="flex items-center justify-between">
                  <h3 className="text-lg font-black">
                    {legal === 'privacy' ? 'Kebijakan Privasi' : legal === 'terms' ? 'Ketentuan Layanan & SLA' : 'Portabilitas Data 30 Hari'}
                  </h3>
                  <button onClick={() => setLegal(null)}>Tutup</button>
                </div>
                <div className="mt-3 space-y-3 text-sm leading-7 text-white/70">
                  {legal === 'privacy' && (
                    <>
                      <p>Data siswa, wali, guru, dan transaksi diproses hanya untuk layanan sekolah yang sah.</p>
                      <p>Sekolah adalah pengendali data; NOS bertindak sebagai pemroses dan tidak menjual data lintas pelanggan.</p>
                      <p>Hak pemilik data mencakup akses, koreksi, penghapusan sesuai retensi, dan pelaporan insiden.</p>
                    </>
                  )}
                  {legal === 'terms' && (
                    <>
                      <p>SLA Level 1 maksimal 1 jam, Level 2 maksimal 4 jam, dan Level 3 darurat CBT/server maksimal 15 menit.</p>
                      <p>Perubahan server besar dijadwalkan di luar jam KBM/CBT dan mewajibkan backup serta rollback.</p>
                    </>
                  )}
                  {legal === 'portability' && (
                    <>
                      <p>Jika berlangganan dihentikan, sekolah dapat meminta bundle ekspor JSON/CSV dalam 30 hari untuk portabilitas data akademik, keuangan, dan presensi.</p>
                      <p>Snapshot arsip dibuat sebelum reset atau penghapusan dan retensi arsip mengikuti kontrak.</p>
                    </>
                  )}
                </div>
              </div>
            </div>
          )}
        </div>
      </main>

      <footer className="border-t border-slate-800 bg-slate-950/50 mt-20 py-8 text-center text-sm text-slate-400">
        <p>&copy; 2024 Nalarist OS. Platform SaaS Manajemen Sekolah & AI Multi-Jenjang.</p>
      </footer>
    </div>
  )
}

function packageFlag(value:boolean|number|undefined):boolean{
  return value===true||Number(value)===1
}
