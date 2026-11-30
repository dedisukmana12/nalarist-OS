import { useState } from 'react'
import { NavLink, Outlet } from 'react-router-dom'
import { LayoutDashboard, Sparkles, QrCode, Wallet, Landmark, BookOpen, Database, MonitorCheck, Award, HeartHandshake, Library, Building2, Handshake, Trophy, Users, Home, Moon, Sun, Menu, ExternalLink, X, CalendarRange, FileText, Globe2 } from 'lucide-react'
import type { BootstrapData } from '../types/api'
import { canAccessModule } from '../lib/permissions'
import { cn } from '../lib/utils'

export default function AppShell({ boot }: { boot: BootstrapData }) {
  const [open, setOpen] = useState(() => (typeof window !== 'undefined' ? window.innerWidth >= 768 : true))
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')

  const toggleTheme = () => {
    const next = !dark
    setDark(next)
    document.documentElement.setAttribute('data-theme', next ? 'dark' : 'light')
    try { localStorage.setItem('nos.theme', next ? 'dark' : 'light') } catch { /* ignore */ }
  }

  if (boot.user.role === 'siswa' || boot.user.role === 'orangtua') return <Outlet />

  const item = 'flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition'
  const inactiveItem = 'text-slate-700 dark:text-slate-200 hover:bg-black/5 dark:hover:bg-white/10'

  return (
    <div className="flex min-h-screen">
      {open && <div className="fixed inset-0 z-30 bg-black/40 md:hidden" onClick={() => setOpen(false)} />}
      <aside className={cn('fixed inset-y-0 left-0 z-40 md:static shrink-0 border-r border-[var(--border)] bg-[var(--surface)] transition-all duration-200', open ? 'w-64 translate-x-0' : 'w-0 -translate-x-full md:translate-x-0 overflow-hidden border-r-0')}>
        <div className="flex items-center justify-between p-4 border-b border-[var(--border)]">
          <div className="min-w-0">
            <div className="font-extrabold text-emerald-nos dark:text-emerald-400">{boot.school.nama_aplikasi}</div>
            <div className="text-xs text-[var(--muted)] truncate">{boot.school.nama}</div>
          </div>
          <button onClick={() => setOpen(false)} aria-label="Tutup menu" className="md:hidden cursor-pointer text-[var(--muted)] hover:text-[var(--text)]">
            <X size={18} />
          </button>
        </div>
        <nav className="p-3 space-y-1">
          {canAccessModule(boot, 'eksekutif') && (
            <NavLink
              to="eksekutif"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <LayoutDashboard size={16} /> Dashboard Eksekutif
            </NavLink>
          )}
          {canAccessModule(boot, 'ai_studio') && (
            <NavLink
              to="ai-studio"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Sparkles size={16} /> AI Suite & Co-Pilot
            </NavLink>
          )}
          {canAccessModule(boot, 'presensi') && (
            <NavLink
              to="presensi"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <QrCode size={16} /> Presensi & Radar KBM
            </NavLink>
          )}
          {canAccessModule(boot, 'sdm') && (
            <NavLink
              to="sdm"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Users size={16} /> SDM & Presensi GTK
            </NavLink>
          )}
          {canAccessModule(boot, 'elearning') && (
            <NavLink
              to="elearning"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <CalendarRange size={16} /> E-Learning &amp; Jadwal
            </NavLink>
          )}
          {(canAccessModule(boot, 'keuangan') || canAccessModule(boot, 'keuangan', 'kas_kelas')) && (
            <NavLink
              to="keuangan"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Wallet size={16} /> Keuangan
            </NavLink>
          )}
          {canAccessModule(boot, 'keuangan_institusi') && (
            <NavLink
              to="keuangan-institusi"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Landmark size={16} /> Keuangan Institusi
            </NavLink>
          )}
          {canAccessModule(boot, 'kurikulum') && (
            <NavLink
              to="kurikulum"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <BookOpen size={16} /> Kurikulum & Perangkat
            </NavLink>
          )}
          {canAccessModule(boot, 'master') && (
            <NavLink
              to="master"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Database size={16} /> Data Master
            </NavLink>
          )}
          {canAccessModule(boot, 'cbt') && (
            <NavLink
              to="cbt"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <MonitorCheck size={16} /> CBT Command Center
            </NavLink>
          )}
          {canAccessModule(boot, 'rapor') && (
            <NavLink
              to="rapor"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Award size={16} /> Rapor Merdeka & 8DPL
            </NavLink>
          )}
          {canAccessModule(boot, 'bk') && (
            <NavLink
              to="bk"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <HeartHandshake size={16} /> Bimbingan Konseling
            </NavLink>
          )}
          {canAccessModule(boot, 'kesiswaan') && (
            <NavLink
              to="kesiswaan"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Trophy size={16} /> Kesiswaan &amp; Talenta
            </NavLink>
          )}
          {canAccessModule(boot, 'perpustakaan') && (
            <NavLink
              to="perpustakaan"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Library size={16} /> E-Perpustakaan
            </NavLink>
          )}
          {canAccessModule(boot, 'sarpras') && (
            <NavLink
              to="sarpras"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Building2 size={16} /> Sarana &amp; Prasarana
            </NavLink>
          )}
          {canAccessModule(boot, 'humas') && (
            <NavLink
              to="humas"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Handshake size={16} /> Humas &amp; Kemitraan
            </NavLink>
          )}
          {canAccessModule(boot, 'operasional') && (
            <NavLink
              to="operasional"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <FileText size={16} /> Operasional Sekolah
            </NavLink>
          )}
          {canAccessModule(boot, 'webprofile') && (
            <NavLink
              to="webprofile"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Globe2 size={16} /> Website Profil CMS
            </NavLink>
          )}
          {canAccessModule(boot, 'users') && (
            <NavLink
              to="users"
              onClick={() => { if (window.innerWidth < 768) setOpen(false) }}
              className={({ isActive }) => cn(item, isActive ? 'bg-teal-nos text-white' : inactiveItem)}
            >
              <Users size={16} /> Manajemen Akun User
            </NavLink>
          )}
          <a href="/dashboard" className={cn(item, inactiveItem)}>
            <Home size={16} /> Tampilan Klasik <ExternalLink size={12} className="ml-auto opacity-60" />
          </a>
        </nav>
      </aside>

      <div className="flex-1 min-w-0 flex flex-col">
        <header className="flex items-center gap-3 border-b border-[var(--border)] bg-[var(--surface)] px-4 py-2.5">
          <button onClick={() => setOpen(!open)} aria-label="Menu" className="cursor-pointer"><Menu size={20} /></button>
          <div className="text-xs text-[var(--muted)]">
            TP {boot.period.tahun ?? '-'} • Smt {boot.period.semester ?? '-'}
          </div>
          <div className="ml-auto flex items-center gap-3">
            <span className="rounded-full bg-teal-500/15 px-2.5 py-0.5 text-[11px] font-bold text-teal-700 dark:text-teal-300">{boot.tenant.code}</span>
            <div className="text-right leading-tight">
              <div className="text-sm font-bold">{boot.user.nama}</div>
              <div className="text-[11px] text-[var(--muted)]">{boot.user.jabatan?.label ?? boot.user.role}</div>
            </div>
            <button onClick={toggleTheme} aria-label="Ganti tema" className="cursor-pointer">
              {dark ? <Sun size={18} /> : <Moon size={18} />}
            </button>
          </div>
        </header>
        <main className="p-4 md:p-6"><Outlet /></main>
      </div>
    </div>
  )
}
