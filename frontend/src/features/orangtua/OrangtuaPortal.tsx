import { useEffect, useState } from 'react'
import { NavLink, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Bell, BookOpen, Download, Home, LogOut, Megaphone, Menu, MessageCircle, MessageSquare, MonitorCheck, Moon, ShieldAlert, Sun as SunIcon, Wallet } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Card, CardHeader, EmptyState } from '../../components/ui/ui'
import { cn } from '../../lib/utils'
import { formatDate, PortalError, PortalLoading } from '../portal/PortalUi'
import { ParentOverviewPage } from './ParentOverview'
import { ParentAcademicPage } from './ParentAcademic'
import { ParentExamsPage } from './ParentExams'
import { ParentFinancePage } from './ParentFinance'
import { ParentServicesPage } from './ParentServices'
import { ParentAdmissionPage } from './ParentAdmission'
import type { ParentChild, ParentOverview } from './types'
import { ParentSafetyPanel } from '../portal/SafetyPanels'
import { MessengerPage } from '../messenger/MessengerPage'

const nav = [
  { key: '', label: 'Beranda', icon: Home },
  { key: 'akademik', label: 'Akademik', icon: BookOpen },
  { key: 'ujian', label: 'Ujian', icon: MonitorCheck },
  { key: 'keuangan', label: 'Keuangan', icon: Wallet },
  { key: 'pesan', label: 'Pesan', icon: MessageSquare },
  { key: 'layanan', label: 'NOS Care', icon: MessageCircle },
  { key: 'pengumuman', label: 'Info', icon: Megaphone },
  { key: 'ppdb', label: 'PPDB', icon: Bell },
  { key: 'keselamatan', label: 'Keselamatan', icon: ShieldAlert },
] as const

interface InstallPrompt extends Event { prompt: () => Promise<void>; userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }> }

export default function OrangtuaPortal({ boot }: { boot: BootstrapData }) {
  const location = useLocation()
  const navigate = useNavigate()
  const [params, setParams] = useSearchParams()
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')
  const [moreOpen, setMoreOpen] = useState(false)
  const [installPrompt, setInstallPrompt] = useState<InstallPrompt | null>(null)
  const childrenQuery = useQuery({ queryKey: ['parent-children'], queryFn: async () => (await apiFetch<{ items: ParentChild[] }>('/orangtua/children')).data.items })
  const relative = location.pathname.replace(/^\/app\/orangtua\/?/, '').replace(/^\/orangtua\/?/, '').replace(/\/+$/, '')
  const section = relative.split('/')[0] || ''
  const requested = Number(params.get('child') || 0)
  const activeChild = childrenQuery.data?.find((child) => child.id_siswa === requested) ?? childrenQuery.data?.[0] ?? null
  const childSuffix = activeChild ? `?child=${activeChild.id_siswa}` : ''
  const announcements = useQuery({ queryKey: ['parent-announcements'], queryFn: async () => (await apiFetch<{ items: Array<{ id_post: number; text: string; tanggal: string }> }>('/orangtua/announcements')).data.items, enabled: section === 'pengumuman' })
  useEffect(() => { const handler = (event: Event) => { event.preventDefault(); setInstallPrompt(event as InstallPrompt) }; window.addEventListener('beforeinstallprompt', handler); return () => window.removeEventListener('beforeinstallprompt', handler) }, [])
  const toggleTheme = () => { const next = !dark; setDark(next); document.documentElement.setAttribute('data-theme', next ? 'dark' : 'light'); try { localStorage.setItem('nos.theme', next ? 'dark' : 'light') } catch { /* ignore */ } }
  const install = async () => { if (!installPrompt) return; await installPrompt.prompt(); const choice = await installPrompt.userChoice; if (choice.outcome === 'accepted') setInstallPrompt(null) }

  if (childrenQuery.isLoading) return <PortalLoading />
  if (childrenQuery.error) return <PortalError message={(childrenQuery.error as Error).message} onRetry={() => void childrenQuery.refetch()} />
  if (!activeChild) return <div className="mx-auto mt-16 max-w-lg"><Card className="p-6 text-center"><EmptyState title="Belum ada anak terhubung" description="Hubungi admin/tata usaha untuk menautkan akun orang tua ke data siswa." /></Card></div>

  const mobilePrimaryKeys = new Set(['', 'akademik', 'keuangan', 'pesan', 'layanan'])
  const mobilePrimaryNav = nav.filter((item) => mobilePrimaryKeys.has(item.key))
  const mobileSecondaryNav = nav.filter((item) => !mobilePrimaryKeys.has(item.key))
  const isMoreActive = mobileSecondaryNav.some((item) => item.key === section)

  return (
    <div className="min-h-screen bg-[var(--bg)]">
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-[var(--border)] bg-[var(--surface)] p-4 lg:flex lg:flex-col">
        <div className="mb-5"><div className="font-extrabold text-emerald-nos">{boot.school.nama_aplikasi}</div><div className="text-xs text-[var(--muted)]">Portal Orang Tua • PWA Ready</div></div>
        <label className="mb-4 block text-[11px] font-bold text-[var(--muted)]">ANAK AKTIF<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-sm font-semibold" value={activeChild.id_siswa} onChange={(event) => setParams({ child: event.target.value })}>{childrenQuery.data?.map((child) => <option key={child.id_siswa} value={child.id_siswa}>{child.nama} — {child.nama_kelas ?? '-'}</option>)}</select></label>
        <nav className="space-y-1">{nav.map((item) => { const Icon = item.icon; return <NavLink key={item.key} to={(item.key ? `/orangtua/${item.key}` : '/orangtua') + childSuffix} end={!item.key} className={({ isActive }) => cn('flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition', isActive ? 'bg-teal-nos text-white' : 'text-slate-700 hover:bg-black/5 dark:text-slate-200 dark:hover:bg-white/10')}><Icon size={17} /> {item.label}</NavLink> })}</nav>
        <div className="mt-auto space-y-2 border-t border-[var(--border)] pt-3">{installPrompt && <button onClick={() => void install()} className="flex w-full items-center gap-2 rounded-lg bg-teal-nos/10 px-2 py-2 text-xs font-bold text-teal-nos"><Download size={15} /> Install Aplikasi</button>}<div className="px-2 text-xs"><div className="font-bold">{boot.user.nama}</div><div className="text-[var(--muted)]">Orang Tua • {boot.tenant.code}</div></div><button onClick={toggleTheme} className="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-[var(--muted)]">{dark ? <SunIcon size={15} /> : <Moon size={15} />} Ganti tema</button><a href="/auth/logout" className="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-red-600"><LogOut size={15} /> Keluar</a></div>
      </aside>
      <div className="min-w-0 lg:pl-64">
        <header className="sticky top-0 z-20 border-b border-[var(--border)] bg-[var(--surface)]/95 px-4 py-2.5 backdrop-blur"><div className="flex flex-wrap items-center gap-2"><div className="min-w-0 flex-1"><div className="truncate text-sm font-extrabold text-emerald-nos">{boot.school.nama_aplikasi}</div><div className="text-[11px] text-[var(--muted)]">Portal Orang Tua • {activeChild.nama}</div></div><select aria-label="Pilih anak aktif" className="max-w-[200px] rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs font-semibold lg:hidden" value={activeChild.id_siswa} onChange={(event) => setParams({ child: event.target.value })}>{childrenQuery.data?.map((child) => <option key={child.id_siswa} value={child.id_siswa}>{child.nama} — {child.nama_kelas ?? '-'}</option>)}</select>{installPrompt && <button onClick={() => void install()} aria-label="Install aplikasi" className="grid h-11 w-11 place-items-center rounded-xl bg-teal-nos/10 text-teal-nos lg:hidden"><Download size={18} /></button>}<button onClick={toggleTheme} aria-label="Ganti tema" className="grid h-11 w-11 place-items-center rounded-xl hover:bg-black/5 dark:hover:bg-white/10 lg:hidden">{dark ? <SunIcon size={19} /> : <Moon size={19} />}</button><a href="/auth/logout" aria-label="Keluar" className="grid h-11 w-11 place-items-center rounded-xl text-red-600 hover:bg-black/5 dark:hover:bg-white/10 lg:hidden"><LogOut size={19} /></a></div></header>
        <main className="mx-auto max-w-6xl p-4 pb-24 sm:p-6 lg:pb-8">
          {section === '' && <ParentOverviewWrapper childId={activeChild.id_siswa} onNavigate={(target) => navigate((target ? `/orangtua/${target}` : '/orangtua') + childSuffix)} />}
          {section === 'akademik' && <ParentAcademicPage childId={activeChild.id_siswa} />}
          {section === 'ujian' && <ParentExamsPage childId={activeChild.id_siswa} />}
          {section === 'keuangan' && <ParentFinancePage childId={activeChild.id_siswa} />}
          {section === 'layanan' && <ParentServicesPage childId={activeChild.id_siswa} />}
          {section === 'pesan' && <MessengerPage />}
          {section === 'ppdb' && <ParentAdmissionPage />}
          {section === 'keselamatan' && <ParentSafetyPanel childId={activeChild.id_siswa} />}
          {section === 'pengumuman' && (announcements.isLoading ? <PortalLoading /> : announcements.error ? <PortalError message={(announcements.error as Error).message} /> : <Card><CardHeader className="flex items-center gap-2"><Megaphone size={16} /> Pengumuman Sekolah</CardHeader><div className="divide-y divide-[var(--border)]">{(announcements.data ?? []).map((item) => <div key={item.id_post} className="p-4"><div className="text-xs text-[var(--muted)]">{formatDate(item.tanggal)}</div><p className="mt-1 whitespace-pre-line text-sm">{item.text}</p></div>)}{(announcements.data?.length ?? 0) === 0 && <EmptyState title="Belum ada pengumuman" />}</div></Card>)}
          {!['', 'akademik', 'ujian', 'keuangan', 'layanan', 'pesan', 'pengumuman', 'ppdb', 'keselamatan'].includes(section) && <EmptyState title="Halaman tidak ditemukan" action={<button className="text-sm font-bold text-teal-nos" onClick={() => navigate('/orangtua' + childSuffix)}>Kembali ke Beranda</button>} />}
        </main>
      </div>
      {moreOpen && (
        <div className="fixed inset-0 z-40 flex items-end bg-black/40 lg:hidden" onClick={() => setMoreOpen(false)}>
          <div className="w-full rounded-t-2xl border-t border-[var(--border)] bg-[var(--surface)] p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]" onClick={(e) => e.stopPropagation()}>
            <div className="mb-3 flex items-center justify-between"><span className="text-sm font-extrabold">Menu Lainnya</span><button type="button" onClick={() => setMoreOpen(false)} className="rounded-lg px-2 py-1 text-xs font-bold text-[var(--muted)]">Tutup</button></div>
            <div className="grid grid-cols-2 gap-2">
              {mobileSecondaryNav.map((item) => {
                const Icon = item.icon
                return <NavLink key={item.key} to={`/orangtua/${item.key}${childSuffix}`} onClick={() => setMoreOpen(false)} className={({ isActive }) => cn('flex items-center gap-3 rounded-xl border p-3 text-sm font-bold', isActive ? 'border-teal-nos bg-teal-nos/10 text-teal-nos' : 'border-[var(--border)]')}><Icon size={18} /> {item.label}</NavLink>
              })}
            </div>
          </div>
        </div>
      )}
      <nav aria-label="Navigasi Orang Tua" className="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-[var(--border)] bg-[var(--surface)] pb-[env(safe-area-inset-bottom)] lg:hidden">
        {mobilePrimaryNav.map((item) => { const Icon = item.icon; return <NavLink key={item.key} to={(item.key ? `/orangtua/${item.key}` : '/orangtua') + childSuffix} end={!item.key} className={({ isActive }) => cn('flex min-h-[56px] flex-col items-center justify-center gap-1 py-2 text-[11px] font-bold', isActive ? 'text-teal-nos' : 'text-[var(--muted)]')}><Icon size={20} /> {item.label}</NavLink> })}
        <button type="button" onClick={() => setMoreOpen(true)} className={cn('flex min-h-[56px] flex-col items-center justify-center gap-1 py-2 text-[11px] font-bold', isMoreActive || moreOpen ? 'text-teal-nos' : 'text-[var(--muted)]')}><Menu size={20} /> Lainnya</button>
      </nav>
    </div>
  )
}

function ParentOverviewWrapper({ childId, onNavigate }: { childId: number; onNavigate: (section: string) => void }) {
  const query = useQuery({ queryKey: ['parent-overview', childId], queryFn: async () => (await apiFetch<ParentOverview>('/orangtua/dashboard?child=' + childId)).data })
  if (query.isLoading) return <PortalLoading />
  if (query.error || !query.data) return <PortalError message={(query.error as Error | null)?.message ?? 'Beranda tidak tersedia.'} onRetry={() => void query.refetch()} />
  return <ParentOverviewPage data={query.data} onNavigate={onNavigate} />
}
