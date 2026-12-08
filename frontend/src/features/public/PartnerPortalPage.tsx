import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Copy, Handshake, LogOut, ShieldCheck, UserPlus, Wallet } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'

interface PartnerInfo {
  id: number
  code: string
  username: string
  nama: string
  partner_type: 'referral' | 'implementator' | 'association'
  contact_name?: string | null
  no_wa?: string | null
  email?: string | null
  setup_rate: number
  recurring_rate: number
  payout_mode: 'direct' | 'saved'
  saving_goal_label?: string | null
  bank_name?: string | null
  bank_account_no?: string | null
  bank_account_holder?: string | null
}

interface PartnerLeadItem {
  id: number
  nama_sekolah: string
  jenjang: string
  jumlah_siswa: number
  kabupaten_kota: string
  nama_pic: string
  jabatan: string
  no_wa: string
  paket_minat: string
  status: string
  catatan?: string | null
  next_followup_date?: string | null
  created_at: string
  updated_at?: string | null
}

interface PartnerCommissionItem {
  id: number
  commission_type: string
  base_amount: number
  percent: number
  commission_amount: number
  status: string
  package_name?: string | null
  nama_sekolah?: string | null
  paid_out_amount: number
  eligible_payout_at?: string | null
  paid_at?: string | null
  created_at: string
}

interface PartnerDashboardData {
  partner: PartnerInfo
  summary: {
    total_leads: number
    closing_leads: number
    waiting_balance: number
    saved_balance: number
    ready_balance: number
    paid_total: number
  }
  leads: PartnerLeadItem[]
  commissions: PartnerCommissionItem[]
  packages: Array<{ package_code: string; package_name: string }>
}

const selectDark = 'border-slate-700 bg-slate-900 text-slate-100 [color-scheme:dark] [&>option]:bg-slate-900 [&>option]:text-slate-100'

function formatRupiah(n: number): string {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n) || 0)
}

function leadStatusLabel(status: string): { label: string; tone: 'info' | 'warning' | 'success' | 'danger' | 'neutral' } {
  switch (status) {
    case 'lead_baru': return { label: 'Lead Baru', tone: 'neutral' }
    case 'dihubungi': return { label: 'Sudah Dihubungi', tone: 'info' }
    case 'jadwal_demo': return { label: 'Jadwal Demo', tone: 'info' }
    case 'trial': return { label: 'Sedang Trial', tone: 'warning' }
    case 'menunggu_bos': return { label: 'Menunggu Dana BOS', tone: 'warning' }
    case 'closing': return { label: 'Closing / Aktif', tone: 'success' }
    case 'batal': return { label: 'Batal', tone: 'danger' }
    default: return { label: status, tone: 'neutral' }
  }
}

export default function PartnerPortalPage() {
  const qc = useQueryClient()
  const [authTab, setAuthTab] = useState<'login' | 'register'>('register')
  const [portalTab, setPortalTab] = useState<'leads' | 'commissions'>('leads')
  const [copied, setCopied] = useState(false)

  // Login states
  const [identifier, setIdentifier] = useState('')
  const [loginPassword, setLoginPassword] = useState('')

  // Self-registration states
  const [regType, setRegType] = useState<'referral' | 'implementator' | 'association'>('referral')
  const [regNama, setRegNama] = useState('')
  const [regPic, setRegPic] = useState('')
  const [regWa, setRegWa] = useState('')
  const [regEmail, setRegEmail] = useState('')
  const [regBank, setRegBank] = useState('')
  const [regBankNo, setRegBankNo] = useState('')
  const [regBankHolder, setRegBankHolder] = useState('')
  const [regUsername, setRegUsername] = useState('')
  const [regPassword, setRegPassword] = useState('')
  const [pendingRegistration, setPendingRegistration] = useState<{ code: string; nama: string; username: string; message: string } | null>(null)

  // Lead submission states
  const [leadSchool, setLeadSchool] = useState('')
  const [leadLevel, setLeadLevel] = useState('SMA/SMK')
  const [leadStudents, setLeadStudents] = useState('')
  const [leadCity, setLeadCity] = useState('')
  const [leadPic, setLeadPic] = useState('')
  const [leadJabatan, setLeadJabatan] = useState('Kepala Sekolah / Waka')
  const [leadWa, setLeadWa] = useState('')
  const [leadPackage, setLeadPackage] = useState('')
  const [leadNotes, setLeadNotes] = useState('')
  const [leadNotice, setLeadNotice] = useState('')

  const dash = useQuery({
    queryKey: ['public-partner-dashboard'],
    queryFn: async () => (await publicApiFetch<PartnerDashboardData>('/public/saas/partner/dashboard')).data,
    retry: false,
  })

  const loginMut = useMutation({
    mutationFn: () => publicApiFetch('/public/saas/partner/login', { method: 'POST', body: { identifier, password: loginPassword } }),
    onSuccess: () => {
      setLoginPassword('')
      void qc.invalidateQueries({ queryKey: ['public-partner-dashboard'] })
    },
  })

  const registerMut = useMutation({
    mutationFn: () => publicApiFetch<{ id: number; code: string; username: string; nama: string; status?: string; verification_status?: string }>('/public/saas/partner/register', {
      method: 'POST',
      body: {
        partner_type: regType,
        nama: regNama,
        contact_name: regPic || regNama,
        no_wa: regWa,
        email: regEmail,
        bank_name: regBank,
        bank_account_no: regBankNo,
        bank_account_holder: regBankHolder,
        username: regUsername,
        password: regPassword,
      },
    }),
    onSuccess: (res) => {
      setRegPassword('')
      setRegNama('')
      setRegPic('')
      setRegWa('')
      setRegEmail('')
      setRegBank('')
      setRegBankNo('')
      setRegBankHolder('')
      setRegUsername('')
      setPendingRegistration({
        code: res.data?.code ?? '',
        nama: res.data?.nama ?? '',
        username: res.data?.username ?? '',
        message: res.message || 'Pendaftaran mitra diterima dan menunggu verifikasi tim SaaS Owner.',
      })
    },
  })

  const logoutMut = useMutation({
    mutationFn: () => publicApiFetch('/public/saas/partner/logout', { method: 'POST', body: {} }),
    onSuccess: () => {
      qc.removeQueries({ queryKey: ['public-partner-dashboard'] })
      void qc.invalidateQueries({ queryKey: ['public-partner-dashboard'] })
    },
  })

  const submitLeadMut = useMutation({
    mutationFn: () => publicApiFetch('/public/saas/partner/leads/save', {
      method: 'POST',
      body: {
        nama_sekolah: leadSchool,
        jenjang: leadLevel,
        jumlah_siswa: Number(leadStudents) || 0,
        kabupaten_kota: leadCity,
        nama_pic: leadPic,
        jabatan: leadJabatan,
        no_wa: leadWa,
        paket_minat: leadPackage,
        catatan: leadNotes,
      },
    }),
    onSuccess: () => {
      setLeadSchool('')
      setLeadStudents('')
      setLeadCity('')
      setLeadPic('')
      setLeadWa('')
      setLeadNotes('')
      setLeadNotice('Prospek sekolah Anda berhasil dicatat. Tim Nalarist OS akan menindaklanjuti dan statusnya tampil di bawah.')
      void qc.invalidateQueries({ queryKey: ['public-partner-dashboard'] })
    },
  })

  if (dash.isLoading) {
    return <main className="min-h-screen bg-slate-950 p-8 text-sm text-slate-400">Memuat Portal Mitra Nalarist OS…</main>
  }

  if (!dash.data) {
    return (
      <main className="min-h-screen bg-slate-950 px-4 py-10 text-slate-100">
        <div className="mx-auto max-w-2xl space-y-6">
          <div className="text-center">
            <a href="/app/public/landing" className="text-2xl font-black"><span className="text-teal-nos">Nalarist</span> OS</a>
            <h1 className="mt-2 text-2xl font-extrabold text-white">Portal Mitra, Reseller, Komunitas &amp; Jaringan</h1>
            <p className="mt-1 text-sm text-slate-400">Daftar mandiri untuk mendapatkan kode referral, ajukan prospek sekolah Anda, dan pantau progres serta komisi Anda secara transparan.</p>
          </div>

          <div className="grid grid-cols-2 gap-3">
            <button type="button" onClick={() => setAuthTab('register')} className={`cursor-pointer rounded-xl border p-3.5 text-sm font-bold transition ${authTab === 'register' ? 'border-teal-500/70 bg-teal-950/30 text-white' : 'border-slate-800 bg-slate-900 text-slate-300 hover:bg-slate-800/70'}`}>
              📝 Daftar Mitra Mandiri
            </button>
            <button type="button" onClick={() => setAuthTab('login')} className={`cursor-pointer rounded-xl border p-3.5 text-sm font-bold transition ${authTab === 'login' ? 'border-teal-500/70 bg-teal-950/30 text-white' : 'border-slate-800 bg-slate-900 text-slate-300 hover:bg-slate-800/70'}`}>
              🔐 Masuk Portal Mitra
            </button>
          </div>

          {authTab === 'register' ? (
            <Card className="border-slate-800 bg-slate-900 p-6 space-y-4">
              <div className="flex items-center gap-2 text-teal-300"><Handshake size={18} /><CardHeader>Formulir Pendaftaran Mitra Mandiri</CardHeader></div>
              {pendingRegistration && (
                <div role="status" className="rounded-xl border border-amber-500/50 bg-amber-950/40 p-4 text-xs text-amber-100 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <b className="text-sm text-amber-200">Pendaftaran Mitra Menunggu Verifikasi</b>
                    <Badge tone="warning">Pending Verification</Badge>
                  </div>
                  <p>{pendingRegistration.message}</p>
                  {pendingRegistration.code && (
                    <p className="text-amber-200/90">Nama: <b>{pendingRegistration.nama}</b> • Username: <b className="font-mono">{pendingRegistration.username}</b> • Calon Kode Referral: <b className="font-mono">{pendingRegistration.code}</b></p>
                  )}
                  <p className="text-amber-300/90">Akun dapat digunakan masuk setelah disetujui oleh tim SaaS Owner.</p>
                </div>
              )}
              <div className="grid gap-3 sm:grid-cols-2">
                <label className="text-xs text-slate-400 sm:col-span-2">Kategori Kemitraan
                  <Select className={`${selectDark} mt-1 rounded-xl`} value={regType} onChange={e => setRegType(e.target.value as 'referral' | 'implementator' | 'association')}>
                    <option value="referral">Mitra Reseller / Marketing Freelance (Referral)</option>
                    <option value="implementator">Mitra Implementator / Konsultan Sekolah</option>
                    <option value="association">Komunitas / Jaringan / Asosiasi Sekolah (KKM/MKKS)</option>
                  </Select>
                </label>
                <label className="text-xs text-slate-400">Nama Mitra / Komunitas<Input className="mt-1 rounded-xl" value={regNama} onChange={e => setRegNama(e.target.value)} placeholder="Nama Anda atau Nama Komunitas"/></label>
                <label className="text-xs text-slate-400">Nama PIC / Penanggung Jawab<Input className="mt-1 rounded-xl" value={regPic} onChange={e => setRegPic(e.target.value)} placeholder="Nama lengkap PIC"/></label>
                <label className="text-xs text-slate-400">Nomor WhatsApp Aktif<Input className="mt-1 rounded-xl" value={regWa} onChange={e => setRegWa(e.target.value)} placeholder="0851... atau 62851..."/></label>
                <label className="text-xs text-slate-400">Email<Input className="mt-1 rounded-xl" type="email" value={regEmail} onChange={e => setRegEmail(e.target.value)} placeholder="email@domain.com"/></label>
                <label className="text-xs text-slate-400">Nama Bank (untuk Pencairan Komisi)<Input className="mt-1 rounded-xl" value={regBank} onChange={e => setRegBank(e.target.value)} placeholder="BCA / Mandiri / BRI"/></label>
                <label className="text-xs text-slate-400">Nomor Rekening<Input className="mt-1 rounded-xl" value={regBankNo} onChange={e => setRegBankNo(e.target.value)} placeholder="Nomor rekening"/></label>
                <label className="text-xs text-slate-400 sm:col-span-2">Atas Nama Rekening<Input className="mt-1 rounded-xl" value={regBankHolder} onChange={e => setRegBankHolder(e.target.value)} placeholder="Nama pemilik rekening"/></label>
                <label className="text-xs text-slate-400">Username Login Mitra (min 4 char)<Input className="mt-1 rounded-xl" value={regUsername} onChange={e => setRegUsername(e.target.value)} placeholder="mis. budi.reseller"/></label>
                <label className="text-xs text-slate-400">Password (min 8 karakter)<Input className="mt-1 rounded-xl" type="password" value={regPassword} onChange={e => setRegPassword(e.target.value)} placeholder="Minimal 8 karakter"/></label>
              </div>
              {registerMut.error && <div className="rounded-xl border border-red-500/40 bg-red-950/40 p-3 text-xs text-red-200">{(registerMut.error as Error).message}</div>}
              <Button className="w-full rounded-xl py-2.5 font-bold" disabled={registerMut.isPending || !regNama.trim() || !regWa.trim() || regUsername.length < 4 || regPassword.length < 8} onClick={() => { setPendingRegistration(null); registerMut.mutate() }}>
                {registerMut.isPending ? 'Mengirim Pendaftaran…' : 'Ajukan Pendaftaran Mitra'}
              </Button>
            </Card>
          ) : (
            <Card className="border-slate-800 bg-slate-900 p-6 space-y-4">
              <div className="flex items-center gap-2 text-teal-300"><ShieldCheck size={18} /><CardHeader>Masuk Portal Mitra</CardHeader></div>
              <div className="space-y-3">
                <Input className="rounded-xl" value={identifier} onChange={e => setIdentifier(e.target.value)} placeholder="Username, Email, atau Kode Referral (MTR-...)"/>
                <Input className="rounded-xl" type="password" value={loginPassword} onChange={e => setLoginPassword(e.target.value)} placeholder="Password"/>
                {loginMut.error && <div className="rounded-xl border border-red-500/40 bg-red-950/40 p-3 text-xs text-red-200">{(loginMut.error as Error).message}</div>}
                <Button className="w-full rounded-xl py-2.5 font-bold" disabled={loginMut.isPending || !identifier.trim() || !loginPassword} onClick={() => loginMut.mutate()}>
                  {loginMut.isPending ? 'Memverifikasi…' : 'Masuk Portal Mitra'}
                </Button>
              </div>
            </Card>
          )}

          <div className="text-center text-xs text-slate-400">
            <a href="/app/public/landing" className="text-teal-nos hover:underline">← Kembali ke Halaman Utama Nalarist OS</a>
          </div>
        </div>
      </main>
    )
  }

  const { partner, summary, leads, commissions, packages } = dash.data
  const referralUrl = `${window.location.origin}/?ref=${encodeURIComponent(partner.code)}`

  return (
    <main className="min-h-screen bg-slate-950 p-4 text-slate-100">
      <div className="mx-auto max-w-6xl space-y-5">
        <header className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
          <div>
            <div className="text-xl font-extrabold"><span className="text-teal-nos">Nalarist</span> OS • Portal Mitra</div>
            <div className="text-xs text-slate-400">{partner.nama} • Kode: <b className="font-mono text-teal-300">{partner.code}</b> • Tarif Setup {partner.setup_rate}% / Recurring {partner.recurring_rate}%</div>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Button size="sm" variant="outline" className="rounded-xl border-slate-700 bg-slate-800/80 text-xs" onClick={() => { void navigator.clipboard.writeText(referralUrl); setCopied(true); setTimeout(() => setCopied(false), 2000) }}>
              {copied ? <Check size={14} /> : <Copy size={14} />} {copied ? 'Link Tersalin' : 'Salin Link Referral'}
            </Button>
            <Button size="sm" variant="outline" className="rounded-xl border-slate-700 bg-slate-800/80 text-xs" onClick={() => logoutMut.mutate()}><LogOut size={14} /> Keluar</Button>
          </div>
        </header>

        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">Total Prospek Saya</div><div className="mt-1 text-2xl font-black text-white">{summary.total_leads}</div><div className="mt-1 text-xs text-emerald-300">Closing: {summary.closing_leads} sekolah</div></Card>
          <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">Komisi Menunggu / Hold</div><div className="mt-1 text-xl font-black text-amber-300">{formatRupiah(summary.waiting_balance)}</div></Card>
          <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">Komisi Siap Cair + Tabungan</div><div className="mt-1 text-xl font-black text-teal-300">{formatRupiah(summary.ready_balance + summary.saved_balance)}</div></Card>
          <Card className="border-slate-800 bg-slate-900 p-4"><div className="text-xs text-slate-400">Total Komisi Sudah Cair</div><div className="mt-1 text-xl font-black text-emerald-300">{formatRupiah(summary.paid_total)}</div></Card>
        </div>

        <div className="grid grid-cols-2 gap-3">
          <button type="button" onClick={() => setPortalTab('leads')} className={`flex cursor-pointer items-center justify-between rounded-xl border p-3.5 text-xs font-bold transition ${portalTab === 'leads' ? 'border-teal-500/70 bg-teal-950/30 text-white' : 'border-slate-800 bg-slate-900 text-slate-300 hover:bg-slate-800/70'}`}>
            <span className="flex items-center gap-2"><UserPlus size={15} /> Input &amp; Pantau Prospek Saya</span>
            <Badge tone="info">{leads.length}</Badge>
          </button>
          <button type="button" onClick={() => setPortalTab('commissions')} className={`flex cursor-pointer items-center justify-between rounded-xl border p-3.5 text-xs font-bold transition ${portalTab === 'commissions' ? 'border-teal-500/70 bg-teal-950/30 text-white' : 'border-slate-800 bg-slate-900 text-slate-300 hover:bg-slate-800/70'}`}>
            <span className="flex items-center gap-2"><Wallet size={15} /> Riwayat Komisi Saya</span>
            <Badge tone="success">{commissions.length}</Badge>
          </button>
        </div>

        {portalTab === 'leads' ? (
          <div className="grid gap-4 lg:grid-cols-[1fr_1.3fr]">
            <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
              <CardHeader>Input Data Prospek Sekolah Baru</CardHeader>
              <p className="text-xs text-slate-400">Prospek otomatis tercatat atas kode referral <b>{partner.code}</b>. Anda hanya dapat melihat prospek yang Anda ajukan sendiri.</p>
              <Input className="rounded-xl" value={leadSchool} onChange={e => setLeadSchool(e.target.value)} placeholder="Nama Sekolah / Madrasah"/>
              <div className="grid grid-cols-2 gap-2">
                <Select className={`${selectDark} rounded-xl`} value={leadLevel} onChange={e => setLeadLevel(e.target.value)}>
                  <option value="SD/MI">SD / MI</option><option value="SMP/MTs">SMP / MTs</option><option value="SMA/SMK">SMA / SMK / MA</option><option value="Yayasan">Yayasan Terpadu</option>
                </Select>
                <Input className="rounded-xl" type="number" min="0" value={leadStudents} onChange={e => setLeadStudents(e.target.value)} placeholder="Estimasi Siswa"/>
              </div>
              <Input className="rounded-xl" value={leadCity} onChange={e => setLeadCity(e.target.value)} placeholder="Kabupaten / Kota"/>
              <div className="grid grid-cols-2 gap-2">
                <Input className="rounded-xl" value={leadPic} onChange={e => setLeadPic(e.target.value)} placeholder="Nama PIC / Kepala Sekolah"/>
                <Input className="rounded-xl" value={leadJabatan} onChange={e => setLeadJabatan(e.target.value)} placeholder="Jabatan PIC"/>
              </div>
              <Input className="rounded-xl" value={leadWa} onChange={e => setLeadWa(e.target.value)} placeholder="Nomor WhatsApp PIC"/>
              <Select className={`${selectDark} rounded-xl`} value={leadPackage} onChange={e => setLeadPackage(e.target.value)}>
                <option value="">Paket Minat (Opsional)</option>
                {packages.map(pkg => <option key={pkg.package_code} value={pkg.package_code}>{pkg.package_name}</option>)}
              </Select>
              <Textarea rows={2} className="rounded-xl" value={leadNotes} onChange={e => setLeadNotes(e.target.value)} placeholder="Catatan kebutuhan sekolah"/>
              {submitLeadMut.error && <div className="text-xs text-red-300">{(submitLeadMut.error as Error).message}</div>}
              {leadNotice && <div className="text-xs text-emerald-300">{leadNotice}</div>}
              <Button className="w-full rounded-xl" disabled={submitLeadMut.isPending || !leadSchool.trim() || !leadPic.trim() || !leadWa.trim()} onClick={() => { setLeadNotice(''); submitLeadMut.mutate() }}>
                {submitLeadMut.isPending ? 'Mengirim…' : 'Kirim Data Prospek'}
              </Button>
            </Card>

            <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
              <CardHeader>Status Progres Prospek Saya ({leads.length})</CardHeader>
              <div className="space-y-2.5">
                {leads.map(l => {
                  const st = leadStatusLabel(l.status)
                  return (
                    <div key={l.id} className="rounded-xl border border-slate-800 bg-slate-950 p-3.5 text-xs space-y-1.5">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <b className="text-sm text-white">{l.nama_sekolah}</b>
                        <Badge tone={st.tone}>{st.label}</Badge>
                      </div>
                      <div className="text-slate-300">{l.jenjang} • {l.jumlah_siswa} siswa • {l.kabupaten_kota}</div>
                      <div className="text-slate-400">PIC: {l.nama_pic} ({l.jabatan}) • WA: {l.no_wa}</div>
                      {l.catatan && <div className="text-slate-400">Catatan: {l.catatan}</div>}
                    </div>
                  )
                })}
                {!leads.length && <p className="text-xs text-slate-400">Belum ada prospek terdaftar atas akun Anda. Silakan input prospek di sebelah kiri atau bagikan link referral Anda.</p>}
              </div>
            </Card>
          </div>
        ) : (
          <Card className="border-slate-800 bg-slate-900 p-5 space-y-3">
            <CardHeader>Riwayat Komisi Saya ({commissions.length})</CardHeader>
            <p className="text-xs text-slate-400">Rekening pencairan terdaftar: <b>{partner.bank_name || 'Belum diisi'} {partner.bank_account_no || ''}</b> {partner.bank_account_holder ? `a.n. ${partner.bank_account_holder}` : ''}</p>
            <div className="space-y-2.5">
              {commissions.map(c => (
                <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-800 bg-slate-950 p-3.5 text-xs">
                  <div>
                    <b className="text-sm text-white">{c.nama_sekolah || 'Sekolah Mitra'}</b> • <span className="text-teal-300">{c.package_name || c.commission_type}</span>
                    <div className="mt-1 text-slate-400">Dasar: {formatRupiah(c.base_amount)} × {c.percent}% • Dibayar: {formatRupiah(c.paid_out_amount)}</div>
                  </div>
                  <div className="text-right">
                    <div className="text-sm font-bold text-emerald-300">{formatRupiah(c.commission_amount)}</div>
                    <Badge tone={c.status === 'paid' ? 'success' : c.status === 'ready_to_payout' ? 'info' : 'warning'}>{c.status}</Badge>
                  </div>
                </div>
              ))}
              {!commissions.length && <p className="text-xs text-slate-400">Belum ada komisi tercatat. Komisi otomatis terbentuk setelah prospek Anda melakukan pembayaran invoice resmi.</p>}
            </div>
          </Card>
        )}
      </div>
    </main>
  )
}
