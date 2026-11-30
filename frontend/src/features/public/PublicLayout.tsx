import { NavLink, Outlet } from 'react-router-dom'
import { Globe2, GraduationCap, Users, School, ArrowUpRight } from 'lucide-react'
import { cn } from '../../lib/utils'

const links = [
  { to: '/public/portal', label: 'Website Sekolah', icon: School },
  { to: '/public/ppdb', label: 'PPDB Online', icon: GraduationCap },
  { to: '/public/alumni', label: 'Alumni', icon: Users },
  { to: '/public/landing', label: 'NOS SaaS', icon: Globe2 },
]

export default function PublicLayout() {
  return (
    <div className="min-h-screen bg-[var(--bg)]">
      <header className="sticky top-0 z-40 border-b border-[var(--border)] bg-[var(--surface)]/95 backdrop-blur">
        <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
          <NavLink to="/public/portal" className="flex items-center gap-2">
            <span className="grid h-9 w-9 place-items-center rounded-xl bg-teal-nos text-sm font-black text-white">N</span>
            <span><span className="block text-sm font-extrabold leading-tight">NOS Public</span><span className="block text-[10px] font-semibold uppercase tracking-[0.16em] text-[var(--muted)]">School & Community</span></span>
          </NavLink>
          <nav className="flex flex-wrap items-center gap-1">
            {links.map(({ to, label, icon: Icon }) => (
              <NavLink key={to} to={to} className={({ isActive }) => cn('inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition', isActive ? 'bg-teal-nos text-white' : 'text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/5')}>
                <Icon size={14} /> {label}
              </NavLink>
            ))}
          </nav>
        </div>
      </header>
      <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-10"><Outlet /></main>
      <footer className="mt-10 border-t border-[var(--border)] bg-[var(--surface)]">
        <div className="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-[var(--muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <p>© {new Date().getFullYear()} NOS — Nalarist Operating System. Public services by tenant.</p>
          <NavLink to="/public/landing" className="inline-flex items-center gap-1 font-bold text-teal-nos">Kenali NOS SaaS <ArrowUpRight size={13} /></NavLink>
        </div>
      </footer>
    </div>
  )
}
