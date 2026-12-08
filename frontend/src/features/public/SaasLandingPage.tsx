import { useEffect, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { ArrowRight, Bot, CheckCircle2, CreditCard, GraduationCap, MonitorCheck, ShieldCheck, Smartphone, Sparkles, Users, Landmark, BookOpenCheck, ClipboardList } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatRupiah } from './PublicUi'
import SaasLeadForm from './SaasLeadForm'
import type { SaasLanding } from './types'
import type { SaasLeadPackage } from './SaasLeadForm'

const featureLabels: Record<string, string> = {
  akademik: 'Manajemen Akademik & Jadwal',
  elearning: 'E-Learning & Materi Ajar',
  cbt: 'Ujian Online (CBT)',
  rapor: 'Rapor Digital',
  presensi: 'Presensi Siswa & Guru',
  orangtua: 'Portal Orang Tua',
  keuangan: 'Keuangan & Tagihan SPP',
  ai: 'Asisten AI Guru',
  custom_domain: 'Domain Sekolah Sendiri (Custom Domain)',
}

const pillars = [
  { icon: GraduationCap, title: 'Akademik, Ujian & Rapor', text: 'Kelola jadwal, e-learning, ujian online (CBT), dan rapor digital dalam satu alur—tanpa input nilai berulang di akhir semester.' },
  { icon: CreditCard, title: 'Keuangan & Tagihan SPP', text: 'Catat tagihan SPP, pembayaran, dan kas institusi secara otomatis dengan riwayat transaksi transparan yang mudah dipantau bendahara dan yayasan.' },
  { icon: MonitorCheck, title: 'Operasional & Layanan Sekolah', text: 'Tertibkan administrasi harian mulai dari PPDB, persuratan, presensi, website sekolah, hingga layanan kesiswaan dan perpustakaan dalam satu dasbor terpusat.' },
  { icon: Smartphone, title: 'Komunikasi Orang Tua', text: 'Beri akses real-time bagi orang tua untuk memantau kehadiran, perkembangan belajar, dan status pembayaran anak langsung dari ponsel.' },
  { icon: Bot, title: 'Asisten AI untuk Guru', text: 'Bantu guru menyusun modul ajar, bahan latihan, dan bank soal ujian lebih cepat dengan kuota terukur sesuai kebutuhan sekolah.' },
  { icon: ShieldCheck, title: 'Keamanan & Privasi Data Sekolah', text: 'Data setiap sekolah tersimpan terpisah, akses dibatasi sesuai jabatan pengguna, dan seluruh aktivitas penting tercatat rapi mengikuti prinsip UU PDP.' },
]

const roles = [
  { icon: Landmark, title: 'Kepala Sekolah & Yayasan', text: 'Pantau kinerja akademik, kehadiran, tagihan, dan operasional melalui ringkasan yang mudah dibaca.' },
  { icon: BookOpenCheck, title: 'Wakil Kurikulum & Guru', text: 'Atur jadwal, materi, penilaian, ujian, dan rapor tanpa mengulang pencatatan di banyak tempat.' },
  { icon: ClipboardList, title: 'Operator & Staf TU', text: 'Kelola data siswa, presensi, surat, PPDB, dan layanan harian melalui alur yang tertata.' },
  { icon: Users, title: 'Bendahara Sekolah', text: 'Pantau tagihan, pembayaran, kas, dan bukti transaksi dengan riwayat yang mudah ditelusuri.' },
]

const faqItems = [
  { question: 'Apakah ada biaya setup atau biaya tersembunyi?', answer: 'Biaya paket dan komponen yang berlaku ditampilkan secara terbuka pada katalog. Tidak ada biaya setup tambahan di luar penawaran yang disepakati; rincian paket final dikonfirmasi sebelum implementasi.' },
  { question: 'Apakah Nalarist OS membantu migrasi data Excel, Dapodik, atau EMIS?', answer: 'Ya. Tim implementasi membantu memetakan format data sekolah, memeriksa konsistensi, lalu mendampingi migrasi data siswa, kelas, guru, dan struktur tagihan dari Excel, Dapodik, atau EMIS.' },
  { question: 'Apakah guru senior mudah menggunakan sistem ini?', answer: 'Pendampingan dilakukan sesuai peran dan alur kerja. Guru berlatih menggunakan fitur yang dibutuhkan sehari-hari, dengan panduan dan sesi praktik agar dapat mulai bekerja secara bertahap.' },
  { question: 'Siapa pemilik data sekolah dan bagaimana jaminan ekspornya?', answer: 'Sekolah tetap memiliki data yang dimasukkan ke sistem. Sekolah dapat meminta arsip ekspor data dalam format yang dapat digunakan kembali selama periode portabilitas 30 hari, sesuai kebijakan retensi dan ketentuan layanan.' },
  { question: 'Apa arti kuota kredit AI pada paket?', answer: 'Kredit AI adalah batas pemakaian bulanan untuk membantu membuat modul ajar, bahan latihan, atau paket soal. Kuota paket diperbarui sesuai periode layanan; saldo top-up ditampilkan terpisah dan mengikuti ketentuan akun.' },
  { question: 'Apakah Nalarist OS mendukung sekolah dan madrasah lintas jenjang?', answer: 'Nalarist OS dirancang untuk kebutuhan Sekolah dan Madrasah pada jenjang SD/MI, SMP/MTs, SMA/MA, dan SMK. Untuk yayasan dengan beberapa unit, tim dapat membantu menentukan konfigurasi yang sesuai.' },
]

const rolePreviews = [
  { id: 'principal', label: 'Kepala Sekolah', title: 'Ringkasan untuk pimpinan', text: 'Pantau tren kehadiran, progres belajar, tagihan, dan tindak lanjut yang membutuhkan perhatian.', points: ['Kehadiran dan aktivitas sekolah', 'Ringkasan akademik per jenjang', 'Pemantauan tagihan dan kas'] },
  { id: 'teacher', label: 'Guru & Wali Kelas', title: 'Ruang kerja guru', text: 'Lihat kelas yang diampu, presensi, tugas, penilaian, dan bahan ajar dalam satu alur.', points: ['Jurnal dan presensi kelas', 'Tugas, nilai, dan rapor', 'Modul ajar berbantuan AI'] },
  { id: 'operator', label: 'Operator / TU', title: 'Administrasi yang tertata', text: 'Kelola data induk, layanan siswa, surat, dan proses penerimaan dengan status yang jelas.', points: ['Data siswa dan rombongan belajar', 'PPDB dan persuratan', 'Layanan sekolah terpusat'] },
  { id: 'treasurer', label: 'Bendahara', title: 'Kontrol keuangan sekolah', text: 'Tinjau tagihan, pembayaran, kas, dan bukti transaksi tanpa rekap terpisah.', points: ['Rekap tagihan SPP', 'Kas masuk dan keluar', 'Riwayat transaksi dan kwitansi'] },
]

function humanizeFeature(feature: string): string {
  const key = feature.trim().toLowerCase().replace(/[\s-]+/g, '_')
  return featureLabels[key] ?? feature
}

interface LandingPackage extends SaasLeadPackage {
  tagline?:string|null;target_segment?:string|null;description?:string|null;price_monthly:number;price_annual:number
  setup_fee:number;max_siswa:number;ai_quota_monthly:number;include_custom_domain:boolean|number
  include_exambrowser:boolean|number;features:string[];badge_text?:string|null;is_highlighted:boolean|number
}
type LandingResponse=Omit<SaasLanding,'packages'>&{packages:LandingPackage[];urls?:{platform_url?:string;demo_url?:string;demo_host?:string;platform_hosts?:string[]}}

const ENV_DEMO_URL = String(import.meta.env.VITE_DEMO_URL || '').trim()

export default function SaasLandingPage() {

  const [legal, setLegal] = useState<'privacy' | 'terms' | 'portability' | null>(null)
  const [previewRole, setPreviewRole] = useState(rolePreviews[0].id)
  const [annualPricing, setAnnualPricing] = useState(false)
  const { data, isLoading, error } = useQuery({ queryKey: ['public-saas-landing'], queryFn: async () => (await publicApiFetch<LandingResponse>('/public/saas/landing')).data })
  const DEMO_AUTH_URL = ENV_DEMO_URL || data?.urls?.demo_url || (typeof window !== 'undefined' ? `${window.location.origin}/auth` : '/auth')
  useEffect(() => {
    document.title = 'Nalarist OS — Aplikasi Manajemen Sekolah & Madrasah Terpadu'
    const description = 'Kelola akademik, presensi, CBT, rapor, keuangan SPP, dan asisten AI guru dalam satu sistem. Harga transparan, patuh UU PDP. Jadwalkan demo gratis.'
    let meta = document.querySelector<HTMLMetaElement>('meta[name="description"]')
    if (!meta) {
      meta = document.createElement('meta')
      meta.name = 'description'
      document.head.appendChild(meta)
    }
    meta.content = description
    const structuredData = {
      '@context': 'https://schema.org',
      '@graph': [
        {
          '@type': 'SoftwareApplication',
          name: 'Nalarist OS',
          applicationCategory: 'EducationalApplication',
          operatingSystem: 'Web, Android',
          description,
          offers: (data?.packages ?? []).map(item => ({
            '@type': 'Offer',
            name: item.package_name,
            price: annualPricing ? item.price_annual : item.price_monthly,
            priceCurrency: 'IDR',
            category: annualPricing ? 'annual' : 'monthly',
          })),
        },
        {
          '@type': 'FAQPage',
          mainEntity: faqItems.map(item => ({
            '@type': 'Question',
            name: item.question,
            acceptedAnswer: { '@type': 'Answer', text: item.answer },
          })),
        },
      ],
    }
    let script = document.getElementById('nalarist-landing-structured-data')
    if (!script) {
      script = document.createElement('script')
      script.id = 'nalarist-landing-structured-data'
      script.setAttribute('type', 'application/ld+json')
      document.head.appendChild(script)
    }
    script.textContent = JSON.stringify(structuredData)
  }, [data?.packages, annualPricing])
  if (isLoading) return <div className="space-y-4"><Skeleton className="h-80 w-full" /><Skeleton className="h-64 w-full" /></div>
  if (error || !data) return <EmptyState title="Landing page belum dapat dimuat" description={error instanceof Error ? error.message : 'Silakan coba lagi.'} />
  const selectedPreview = rolePreviews.find(item => item.id === previewRole) ?? rolePreviews[0]
  const whatsappUrl = `https://wa.me/6285175212285?text=${encodeURIComponent('Halo Nalarist OS, saya ingin menjadwalkan demo untuk sekolah atau madrasah kami.')}`

  return (
    <div className="min-h-screen scroll-smooth bg-slate-950 text-white">
      <header className="sticky top-0 z-40 border-b border-slate-800 bg-slate-950/95 backdrop-blur">
        <div className="mx-auto max-w-7xl px-4 py-3 sm:px-6">
          <div className="flex items-center justify-between gap-3">
            <a href="#" className="shrink-0 text-lg font-black" aria-label="Nalarist OS, beranda"><span className="text-teal-nos">Nalarist</span> OS</a>
            <nav className="hidden items-center gap-5 text-sm text-slate-200 lg:flex">
              <a href="#fitur" className="whitespace-nowrap transition hover:text-teal-nos">Fitur</a>
              <a href="#peran" className="whitespace-nowrap transition hover:text-teal-nos">Peran Sekolah</a>
              <a href="#harga" className="whitespace-nowrap transition hover:text-teal-nos">Harga</a>
              <a href="#implementasi" className="whitespace-nowrap transition hover:text-teal-nos">Implementasi</a>
              <a href="#faq" className="whitespace-nowrap transition hover:text-teal-nos">FAQ</a>
            </nav>
            <div className="hidden shrink-0 items-center gap-2 sm:flex">
              <a href="/app/public/mitra" className="rounded-lg border border-teal-500/50 px-3 py-2 text-sm font-semibold text-teal-300 transition hover:bg-teal-950/40">Portal &amp; Daftar Mitra</a>
              <a href={DEMO_AUTH_URL} className="rounded-lg border border-slate-500 px-3 py-2 text-sm font-semibold text-slate-200 transition hover:bg-white/10">Coba Tampilan Demo</a>
              <a href="#demo-form" className="rounded-lg bg-teal-nos px-3 py-2 text-sm font-bold text-white transition hover:bg-emerald-nos">Jadwalkan Demo Gratis</a>
            </div>
          </div>
          <nav className="mt-3 flex gap-5 overflow-x-auto pb-1 text-xs text-slate-200 lg:hidden" aria-label="Navigasi landing">
            <a href="#fitur" className="whitespace-nowrap">Fitur</a><a href="#peran" className="whitespace-nowrap">Peran Sekolah</a><a href="#harga" className="whitespace-nowrap">Harga</a><a href="#implementasi" className="whitespace-nowrap">Implementasi</a><a href="#faq" className="whitespace-nowrap">FAQ</a>
          </nav>
          <div className="mt-2 flex gap-2 sm:hidden">
            <a href="/app/public/mitra" className="flex-1 rounded-lg border border-teal-500/50 px-2 py-2 text-center text-xs font-semibold text-teal-300">Daftar Mitra</a>
            <a href={DEMO_AUTH_URL} className="flex-1 rounded-lg border border-slate-500 px-2 py-2 text-center text-xs font-semibold text-slate-200">Demo</a>
            <a href="#demo-form" className="flex-1 rounded-lg bg-teal-nos px-2 py-2 text-center text-xs font-bold text-white">Jadwalkan Demo</a>
          </div>
        </div>
      </header>

      <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 sm:py-12">
        <div className="space-y-16">
          <section className="relative overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/60 px-5 py-9 shadow-2xl sm:px-10 sm:py-14">
            <div className="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-teal-nos/25 blur-3xl" />
            <div className="relative grid gap-9 lg:grid-cols-[1.05fr_.95fr] lg:items-center">
              <div>
                <Badge tone="success" className="bg-white/10 text-white"><Sparkles size={12} className="mr-1" /> Sistem Manajemen Sekolah & Madrasah Terintegrasi</Badge>
                <h1 className="mt-5 text-4xl font-black leading-[1.08] tracking-tight sm:text-5xl xl:text-6xl">Kelola Akademik, Keuangan, dan Operasional Sekolah dalam Satu Sistem Terpadu</h1>
                <p className="mt-5 max-w-2xl text-base leading-8 text-slate-200">Tinggalkan rekap manual yang terpisah-pisah. Nalarist OS menyatukan data siswa, presensi, ujian, rapor, tagihan SPP, hingga asisten AI guru—siap dipakai sekolah dan madrasah dengan pendampingan implementasi penuh.</p>
                <div className="mt-7 flex flex-wrap gap-3">
                  <a href="#demo-form" className="inline-flex items-center gap-2 rounded-xl bg-teal-nos px-5 py-3 text-sm font-extrabold text-white transition hover:bg-emerald-nos">Jadwalkan Demo Gratis <ArrowRight size={16} /></a>
                  <a href={whatsappUrl} target="_blank" rel="noreferrer" className="inline-flex items-center gap-2 rounded-xl border border-white/30 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">Tanya via WhatsApp</a>
                  <a href={DEMO_AUTH_URL} className="inline-flex items-center gap-2 rounded-xl border border-white/30 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">Coba Tampilan Demo</a>
                </div>
                <div className="mt-7 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-300">
                  <span><strong className="text-white">{data.stats.modules}+</strong> modul terintegrasi</span>
                  <span><strong className="text-white">{data.stats.tenants}</strong> sekolah terhubung</span>
                  <span><strong className="text-white">DB Terisolasi</strong> per sekolah</span>
                </div>
              </div>
              <div className="rounded-2xl border border-white/15 bg-white/[0.06] p-4 backdrop-blur-sm sm:p-5">
                <div className="flex flex-wrap items-start justify-between gap-2 border-b border-white/10 pb-4">
                  <div><p className="text-xs font-bold uppercase tracking-[0.12em] text-slate-300">Tampilan Simulasi — Contoh Data Sekolah (SMP/MTs & SMA/MA Nusantara)</p><p className="mt-1 font-bold">Ringkasan dashboard sekolah</p></div>
                  <Badge tone="info">Data Simulasi</Badge>
                </div>
                <div className="mt-4 grid grid-cols-2 gap-3">
                  {[
                    ['Siswa Aktif', '420 Siswa', '14 Rombel Terdaftar'],
                    ['Kehadiran Hari Ini', '96,8%', 'Gerbang QR & Jurnal KBM'],
                    ['Tagihan SPP Bulan Ini', '89% Terkumpul', 'Rekap Kas & Kwitansi Otomatis'],
                    ['Asisten AI Guru', '142 Dokumen', 'Modul Ajar & Bank Soal CBT'],
                  ].map(([label, value, detail]) => <div key={label} className="rounded-xl border border-white/5 bg-white/[0.06] p-3 sm:p-4"><p className="text-[11px] font-semibold text-slate-300">{label}</p><p className="mt-1 text-lg font-black leading-tight sm:text-xl">{value}</p><p className="mt-1 text-[11px] leading-5 text-slate-300">{detail}</p></div>)}
                </div>
                <div className="mt-4 flex gap-1 overflow-x-auto rounded-xl bg-slate-950/70 p-1" role="tablist" aria-label="Pratinjau berdasarkan peran">
                  {rolePreviews.map(item=><button key={item.id} type="button" role="tab" aria-selected={previewRole===item.id} onClick={()=>setPreviewRole(item.id)} className={`whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold transition ${previewRole===item.id?'bg-teal-nos text-white':'text-slate-300 hover:bg-white/10'}`}>{item.label}</button>)}
                </div>
                <div className="mt-3 rounded-xl border border-teal-400/20 bg-teal-400/5 p-4" role="tabpanel">
                  <p className="font-bold">{selectedPreview.title}</p><p className="mt-1 text-sm leading-6 text-slate-200">{selectedPreview.text}</p>
                  <div className="mt-3 flex flex-wrap gap-2">{selectedPreview.points.map(point=><span key={point} className="rounded-full border border-slate-700 bg-slate-950/70 px-2.5 py-1 text-[11px] text-slate-200">{point}</span>)}</div>
                </div>
              </div>
            </div>
          </section>

          <section id="peran" className="scroll-mt-28">
            <div className="max-w-3xl"><p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">Manfaat per Peran</p><h2 className="mt-2 text-3xl font-black">Manfaat Nyata untuk Setiap Peran di Sekolah</h2><p className="mt-2 text-slate-300">Setiap pengguna melihat tugas dan informasi yang relevan dengan tanggung jawabnya.</p></div>
            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {roles.map(({icon:Icon,title,text})=><Card key={title} className="border-slate-800 bg-slate-900/70 p-5 text-white"><span className="grid h-11 w-11 place-items-center rounded-xl bg-teal-nos/10 text-teal-nos"><Icon size={22}/></span><h3 className="mt-4 font-black">{title}</h3><p className="mt-2 text-sm leading-6 text-slate-300">{text}</p></Card>)}
            </div>
          </section>

          <section id="fitur" className="scroll-mt-28">
            <div className="max-w-2xl">
              <p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">All-in-One School OS</p>
              <h2 className="mt-2 text-3xl font-black">Lebih sedikit administrasi. Lebih banyak fokus belajar.</h2>
            </div>
            <div className="mt-7 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
              {pillars.map(({ icon: Icon, title, text }) => (
                <Card key={title} className="border-slate-800 bg-slate-900/70 p-5 text-white">
                  <span className="grid h-11 w-11 place-items-center rounded-xl bg-teal-nos/10 text-teal-nos"><Icon size={22} /></span>
                  <h3 className="mt-4 text-lg font-black text-white">{title}</h3>
                  <p className="mt-2 text-sm leading-6 text-slate-300">{text}</p>
                </Card>
              ))}
            </div>
          </section>

          <section id="harga" className="scroll-mt-24">
            <div className="text-center">
              <p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">Paket Transparan</p>
              <h2 className="mt-2 text-3xl font-black">Sesuaikan dengan skala sekolah Anda.</h2>
              <p className="mt-2 text-sm text-slate-300">Pilih kapasitas siswa yang sesuai. Biaya langganan &amp; implementasi transparan, dapat ditingkatkan kapan saja.</p>
            </div>
            <div className="mt-5 flex justify-center">
              <div className="inline-flex rounded-xl border border-slate-700 bg-slate-900 p-1" role="group" aria-label="Periode harga">
                <button type="button" onClick={()=>setAnnualPricing(false)} aria-pressed={!annualPricing} className={`rounded-lg px-4 py-2 text-sm font-bold ${!annualPricing?'bg-teal-nos text-white':'text-slate-300'}`}>Bulanan</button>
                <button type="button" onClick={()=>setAnnualPricing(true)} aria-pressed={annualPricing} className={`rounded-lg px-4 py-2 text-sm font-bold ${annualPricing?'bg-teal-nos text-white':'text-slate-300'}`}>Tahunan (Hemat 2 Bulan)</button>
              </div>
            </div>
            <div className="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
              {data.packages.map((item, index) => {
                const hasHighlightedPackage=data.packages.some(packageItem=>packageFlag(packageItem.is_highlighted))
                const highlighted=packageFlag(item.is_highlighted)||(!hasHighlightedPackage&&index===Math.floor(data.packages.length/2))
                const maxStudents=Number(item.max_siswa)
                const capacity=maxStudents===0?'Tanpa batas siswa':`${maxStudents.toLocaleString('id-ID')} siswa`
                const features=Array.isArray(item.features)?item.features:[]
                return <Card key={item.package_code||item.code||String(item.id)} className={`relative flex h-full flex-col justify-between border-slate-800 bg-slate-900/70 p-6 text-white ${highlighted?'border-teal-nos shadow-lg shadow-teal-nos/10':''}`}>
                  <div>
                    {(item.badge_text||highlighted)&&<Badge tone={highlighted?'success':'info'} className="absolute right-4 top-4">{item.badge_text||'Paling Diminati'}</Badge>}
                    <p className="pr-24 text-xs font-bold uppercase tracking-wide text-teal-nos">{item.target_segment||capacity}</p>
                    <h3 className="mt-2 text-xl font-black text-white">{item.package_name||item.name||item.nama}</h3>
                    {(item.tagline||item.target_segment)&&<p className="mt-1 text-sm text-slate-300">{item.tagline||item.target_segment}</p>}
                    <p className="mt-4 text-2xl font-black text-white">{formatRupiah(annualPricing?item.price_annual:item.price_monthly)}<span className="text-xs font-semibold text-slate-300"> / {annualPricing?'tahun':'bulan'}</span></p>
                    <div className="mt-3 space-y-1 text-xs leading-5 text-slate-300"><p>Biaya setup: {formatRupiah(item.setup_fee)}</p><p>Kapasitas: {capacity}</p><p>{Number(item.ai_quota_monthly).toLocaleString('id-ID')} kredit AI / bulan (setara ±{Number(item.ai_quota_monthly).toLocaleString('id-ID')} pembuatan modul ajar / paket soal)</p></div>
                    <ul className="mt-4 space-y-2 text-sm text-slate-200">
                      {packageFlag(item.include_custom_domain)&&<li className="flex items-center gap-2"><CheckCircle2 size={14} className="shrink-0 text-teal-nos"/>Domain Sekolah Sendiri (Custom Domain)</li>}
                      {packageFlag(item.include_exambrowser)&&<li className="flex items-center gap-2"><CheckCircle2 size={14} className="shrink-0 text-teal-nos"/>ExamBrowser</li>}
                      {features.map((feature,featureIndex)=><li key={`${featureIndex}-${feature}`} className="flex items-start gap-2"><CheckCircle2 size={14} className="mt-0.5 shrink-0 text-teal-nos"/><span>{humanizeFeature(feature)}</span></li>)}
                    </ul>
                  </div>
                  <a href="#demo-form" className="mt-6 block"><Button variant={highlighted?'primary':'outline'} className={`w-full ${highlighted?'':'border-white/25 text-white hover:bg-white/10'}`}>Pilih Paket</Button></a>
                </Card>
              })}
              {data.packages.length===3&&<Card className="flex h-full flex-col justify-between border-teal-700/60 bg-gradient-to-br from-teal-950/70 to-slate-900 p-6 text-white"><div><Badge tone="info">Untuk Organisasi</Badge><p className="mt-4 text-xs font-bold uppercase tracking-wide text-teal-300">Layanan konsultasi</p><h3 className="mt-2 text-xl font-black">Yayasan / Multi-Unit (&gt;600 Siswa)</h3><p className="mt-2 text-sm leading-6 text-slate-200">Rancang pengelolaan beberapa unit sekolah bersama tim implementasi Nalarist OS.</p><ul className="mt-4 space-y-2 text-sm text-slate-200"><li>• Konsultasi kapasitas lintas unit</li><li>• Pemetaan kebutuhan dan implementasi</li><li>• Penawaran sesuai struktur yayasan</li></ul></div><a href="#demo-form" className="mt-6 block"><Button className="w-full">Konsultasi Paket Yayasan</Button></a></Card>}
              {data.packages.length===0&&<div className="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 text-center text-sm text-slate-300 sm:col-span-2 xl:col-span-4">Belum ada paket aktif untuk ditampilkan.</div>}
            </div>
            <div className="mt-5 rounded-2xl border border-slate-800 bg-slate-900/60 p-5 text-sm leading-6 text-slate-200">
              <p>Nama, fitur, kapasitas, kuota AI, dan harga paket sekolah di atas mengikuti katalog aktif. Hubungi kami untuk penawaran yayasan dan kebutuhan multi-unit.</p>
            </div>
          </section>

          <section id="implementasi" className="scroll-mt-28 grid gap-5 lg:grid-cols-[1fr_420px]">
            <div className="space-y-4">
              <Card className="bg-slate-900/50 border border-slate-800 p-6 text-white">
                <h2 className="text-2xl font-black">Implementasi 30 Hari dengan Pendampingan Penuh</h2>
                <p className="mt-2 text-sm leading-7 text-slate-200">Tim Nalarist OS mendampingi persiapan, migrasi, pelatihan, dan evaluasi agar sistem siap digunakan dalam kegiatan sekolah.</p>
              </Card>
              <div className="grid gap-3 sm:grid-cols-2">
                {[
                  ['1', 'Pemetaan & Simulasi', 'Memetakan alur kerja sekolah Anda dan mensimulasikan sistem sebelum data dipindahkan.'],
                  ['2', 'Migrasi Data Rapi', 'Tim kami membantu memindahkan data siswa, kelas, guru, dan struktur tagihan dari Dapodik/EMIS/Excel secara aman.'],
                  ['3', 'Pelatihan Operator, Guru & Bendahara', 'Sesi pendampingan praktis sesuai peran masing-masing agar seluruh tim langsung siap pakai.'],
                  ['4', 'Evaluasi 30 Hari Pertama', 'Pemantauan penggunaan bulan pertama secara intensif untuk memastikan sistem berjalan lancar.'],
                ].map(([number, title, description]) => (
                  <Card key={number} className="border-slate-800 bg-slate-900/70 p-4 text-white">
                    <span className="text-xs font-black text-teal-nos">LANGKAH {number}</span>
                    <p className="mt-1 font-bold text-white">{title}</p><p className="mt-2 text-sm leading-6 text-slate-300">{description}</p>
                  </Card>
                ))}
              </div>
            </div>
            <SaasLeadForm packages={data.packages} />
          </section>

          <section id="faq" className="scroll-mt-28">
            <div className="max-w-3xl"><p className="text-xs font-bold uppercase tracking-[0.2em] text-teal-nos">FAQ</p><h2 className="mt-2 text-3xl font-black">Pertanyaan yang Sering Diajukan</h2></div>
            <div className="mt-6 space-y-3">
              {faqItems.map(item=><details key={item.question} className="rounded-xl border border-slate-800 bg-slate-900/70 p-4"><summary className="cursor-pointer font-bold text-white">{item.question}</summary><p className="mt-3 text-sm leading-7 text-slate-200">{item.answer}</p></details>)}
            </div>
          </section>

          <section className="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 text-sm text-white">
            <div className="font-black">Kepatuhan, Privasi & Portabilitas Data</div>
            <p className="mt-2 text-slate-200">Nalarist OS mengikuti prinsip UU PDP: data siswa tetap milik sekolah, akses dibatasi sesuai peran, dan tersedia hak ekspor arsip selama 30 hari setelah berhenti berlangganan.</p>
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
                <div className="mt-3 space-y-3 text-sm leading-7 text-slate-200">
                  {legal === 'privacy' && (
                    <>
                      <p>Sekolah menentukan tujuan dan akses data; Nalarist OS memproses data hanya untuk menyediakan layanan yang diminta sekolah.</p>
                      <p>Setiap sekolah memiliki ruang data terpisah. Hak akses mengikuti jabatan pengguna, dan aktivitas penting dicatat untuk membantu penelusuran.</p>
                      <p>Sekolah dapat mengajukan akses, koreksi, dan penghapusan sesuai kewajiban hukum serta masa retensi. Insiden privasi ditangani melalui saluran dukungan resmi.</p>
                    </>
                  )}
                  {legal === 'terms' && (
                    <>
                      <p>Permintaan dukungan dikategorikan menurut dampak: gangguan umum, gangguan fungsi utama, dan kondisi kritis yang menghentikan layanan sekolah. Target waktu respons dikonfirmasi dalam dokumen SLA dan kontrak sebelum layanan aktif.</p>
                      <p>Pembaruan terencana diinformasikan sebelumnya dan dijadwalkan untuk meminimalkan gangguan kegiatan belajar. Prosedur pemulihan dan pencadangan mengikuti kebijakan operasional layanan.</p>
                      <p>Jam layanan dukungan: Senin–Sabtu, 08.00–17.00 WIB melalui WhatsApp Bisnis dan email resmi.</p>
                    </>
                  )}
                  {legal === 'portability' && (
                    <>
                      <p>Dalam 30 hari setelah penghentian layanan, sekolah dapat mengajukan ekspor data yang menjadi haknya, termasuk data akademik, keuangan, dan presensi dalam format yang dapat diproses kembali.</p>
                      <p>Permintaan diverifikasi kepada admin sekolah. Setelah periode ekspor berakhir dan kewajiban retensi terpenuhi, data ditangani sesuai ketentuan kontrak dan kebijakan privasi.</p>
                    </>
                  )}
                </div>
              </div>
            </div>
          )}
        </div>
      </main>

      <footer className="mt-16 border-t border-slate-800 bg-slate-950/50 py-8 text-center text-sm text-slate-300">
        <p>&copy; {new Date().getFullYear()} Nalarist OS</p>
        <p className="mt-2 font-semibold text-slate-200">Nalarist OS — Divisi Solusi Pendidikan Digital</p>
        <div className="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-2">
          <a href="https://wa.me/6285175212285" className="hover:text-teal-300">WhatsApp Bisnis: +62 851-7521-2285</a>
          <a href="mailto:halo@nalarist.id" className="hover:text-teal-300">Email: halo@nalarist.id</a>
        </div>
        <p className="mt-2">Jam Layanan Dukungan: Senin–Sabtu, 08.00–17.00 WIB</p>
      </footer>
    </div>
  )
}

function packageFlag(value:boolean|number|undefined):boolean{
  return value===true||Number(value)===1
}
