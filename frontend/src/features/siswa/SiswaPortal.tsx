import { useState } from 'react'
import { NavLink, useLocation, useNavigate } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { BookOpen, CalendarDays, ClipboardList, Home, LayoutDashboard, LogOut, Megaphone, MessageSquare, MonitorCheck, Moon, ShieldAlert, Sun, UserRound } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Card, CardHeader, EmptyState } from '../../components/ui/ui'
import { cn } from '../../lib/utils'
import { formatDate, PortalError, PortalLoading } from '../portal/PortalUi'
import { SiswaDashboard } from './SiswaDashboard'
import { SiswaLearning } from './SiswaLearning'
import { SiswaExams } from './SiswaExams'
import { SiswaProfile } from './SiswaProfile'
import { SiswaExamRoom } from './SiswaExamRoom'
import type { StudentDashboard } from './types'
import { StudentSafetyPanel } from '../portal/SafetyPanels'
import { MessengerPage } from '../messenger/MessengerPage'

const nav = [
  { key: '', label: 'Beranda', icon: Home },
  { key: 'jadwal', label: 'Jadwal', icon: CalendarDays },
  { key: 'tugas', label: 'Tugas', icon: ClipboardList },
  { key: 'ujian', label: 'Ujian', icon: MonitorCheck },
  { key: 'pesan', label: 'Pesan', icon: MessageSquare },
  { key: 'profil', label: 'Profil', icon: UserRound },
  { key: 'keselamatan', label: 'SOS & TPPK', icon: ShieldAlert },
] as const

export default function SiswaPortal({ boot }: { boot: BootstrapData }) {
  const location = useLocation()
  const navigate = useNavigate()
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')
  const relative = location.pathname.replace(/^\/app\/siswa\/?/, '').replace(/^\/siswa\/?/, '').replace(/\/+$/, '')
  const section = relative.split('/')[0] || ''
  const dashboard = useQuery({ queryKey: ['siswa-dashboard'], queryFn: async () => (await apiFetch<StudentDashboard>('/siswa/dashboard')).data, enabled: section === '' })
  const announcements = useQuery({ queryKey: ['siswa-announcements'], queryFn: async () => (await apiFetch<Array<{ id_post: number; text: string; tanggal: string }>>('/siswa/announcements')).data, enabled: section === 'pengumuman' })
  const toggleTheme = () => { const next = !dark; setDark(next); document.documentElement.setAttribute('data-theme', next ? 'dark' : 'light'); try { localStorage.setItem('nos.theme', next ? 'dark' : 'light') } catch { /* ignore */ } }
  if (relative.startsWith('ujian/')) return <SiswaExamRoom />

  const mobilePrimaryNav = nav.slice(0, 5)
  return (
    <div className="min-h-screen bg-[var(--bg)]">
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-[var(--border)] bg-[var(--surface)] p-4 lg:flex lg:flex-col">
        <div className="mb-6"><div className="font-extrabold text-emerald-nos">{boot.school.nama_aplikasi}</div><div className="text-xs text-[var(--muted)]">Portal Mandiri Siswa</div></div>
        <nav className="space-y-1">{nav.map((item) => { const Icon = item.icon; return <NavLink key={item.key} to={item.key ? `/siswa/${item.key}` : '/siswa'} end={!item.key} className={({ isActive }) => cn('flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition', isActive ? 'bg-teal-nos text-white' : 'text-slate-700 hover:bg-black/5 dark:text-slate-200 dark:hover:bg-white/10')}><Icon size={17} /> {item.label}</NavLink> })}</nav>
        <div className="mt-auto space-y-2 border-t border-[var(--border)] pt-3"><div className="px-2 text-xs"><div className="font-bold">{boot.user.nama}</div><div className="text-[var(--muted)]">{boot.user.role}</div></div><button onClick={toggleTheme} className="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-[var(--muted)]">{dark ? <Sun size={15} /> : <Moon size={15} />} Ganti tema</button><a href="/auth/logout" className="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold text-red-600"><LogOut size={15} /> Keluar</a></div>
      </aside>
      <div className="min-w-0 lg:pl-64">
        <header className="sticky top-0 z-20 border-b border-[var(--border)] bg-[var(--surface)]/95 px-4 py-2.5 backdrop-blur lg:hidden"><div className="flex items-center justify-between gap-2"><div><div className="text-sm font-extrabold text-emerald-nos">{boot.school.nama_aplikasi}</div><div className="text-[11px] text-[var(--muted)]">Portal Siswa • {boot.tenant.code}</div></div><div className="flex items-center gap-1"><NavLink to="/siswa/keselamatan" aria-label="SOS dan TPPK" className="grid h-11 w-11 place-items-center rounded-xl text-amber-600 hover:bg-black/5 dark:hover:bg-white/10"><ShieldAlert size={19} /></NavLink><button onClick={toggleTheme} aria-label="Ganti tema" className="grid h-11 w-11 place-items-center rounded-xl hover:bg-black/5 dark:hover:bg-white/10">{dark ? <Sun size={19} /> : <Moon size={19} />}</button><a href="/auth/logout" aria-label="Keluar" className="grid h-11 w-11 place-items-center rounded-xl text-red-600 hover:bg-black/5 dark:hover:bg-white/10"><LogOut size={19} /></a></div></div></header>
        <main className="mx-auto max-w-6xl p-4 pb-24 sm:p-6 lg:pb-8">
          {section === '' && (dashboard.isLoading ? <PortalLoading /> : dashboard.error || !dashboard.data ? <PortalError message={(dashboard.error as Error | null)?.message ?? 'Beranda tidak tersedia.'} onRetry={() => void dashboard.refetch()} /> : <SiswaDashboard data={dashboard.data} onNavigate={(target) => navigate(target ? `/siswa/${target}` : '/siswa')} />)}
          {(section === 'jadwal' || section === 'tugas') && <SiswaLearning key={section} initialTab={section} />}
          {section === 'ujian' && <SiswaExams />}
          {section === 'profil' && <SiswaProfile />}
          {section === 'pesan' && <MessengerPage />}
          {section === 'keselamatan' && <StudentSafetyPanel />}
          {section === 'pengumuman' && (announcements.isLoading ? <PortalLoading /> : announcements.error ? <PortalError message={(announcements.error as Error).message} /> : <Card><CardHeader className="flex items-center gap-2"><Megaphone size={16} /> Pengumuman Sekolah</CardHeader><div className="divide-y divide-[var(--border)]">{(announcements.data ?? []).map((item) => <div key={item.id_post} className="p-4"><div className="text-xs text-[var(--muted)]">{formatDate(item.tanggal)}</div><p className="mt-1 whitespace-pre-line text-sm">{item.text}</p></div>)}{(announcements.data?.length ?? 0) === 0 && <EmptyState title="Belum ada pengumuman" />}</div></Card>)}
          {!['', 'jadwal', 'tugas', 'ujian', 'profil', 'pesan', 'pengumuman', 'keselamatan'].includes(section) && <EmptyState title="Halaman tidak ditemukan" action={<button className="text-sm font-bold text-teal-nos" onClick={() => navigate('/siswa')}>Kembali ke Beranda</button>} />}
        </main>
      </div>
      <nav aria-label="Navigasi Siswa" className="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-[var(--border)] bg-[var(--surface)] pb-[env(safe-area-inset-bottom)] lg:hidden">{mobilePrimaryNav.map((item) => { const Icon = item.icon; return <NavLink key={item.key} to={item.key ? `/siswa/${item.key}` : '/siswa'} end={!item.key} className={({ isActive }) => cn('flex min-h-[56px] flex-col items-center justify-center gap-1 py-2 text-[11px] font-bold', isActive ? 'text-teal-nos' : 'text-[var(--muted)]')}><Icon size={20} /> {item.label}</NavLink> })}</nav>
    </div>
  )
}
