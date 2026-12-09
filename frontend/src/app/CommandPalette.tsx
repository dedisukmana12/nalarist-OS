import { useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ArrowRight, CornerDownLeft, Search, Settings, X } from 'lucide-react'
import type { AvailableNavigationItem } from './navigation'
import type { SettingsModalTab } from './SettingsModal'
import { cn } from '../lib/utils'
import { useFocusTrap } from '../hooks/useFocusTrap'

interface QuickSettingsAction {
  tab: SettingsModalTab
  label: string
  description: string
  keywords: string[]
}

const SETTINGS_QUICK_ACTIONS: QuickSettingsAction[] = [
  { tab: 'profil', label: 'Pengaturan: Profil & Legalitas Lembaga', description: 'NPSN, NSM, kop surat, logo, kepala sekolah', keywords: ['profil', 'sekolah', 'npsn', 'nsm', 'kop', 'logo', 'stempel', 'alamat'] },
  { tab: 'regulasi', label: 'Pengaturan: Mode Regulasi & Kurikulum', description: 'Ubah kurikulum Kemendikdasmen vs Kemenag, jenjang', keywords: ['ubah kurikulum', 'kemenag', 'kemendikdasmen', 'regulasi', 'jenjang', 'madrasah'] },
  { tab: 'kalender', label: 'Pengaturan: Tahun Ajaran & Titimangsa Rapor', description: 'Ganti tahun ajaran, semester aktif, tanggal rapor', keywords: ['ganti tahun ajaran', 'tahun ajaran', 'semester', 'titimangsa', 'kalender'] },
  { tab: 'mapel', label: 'Pengaturan: Master Mata Pelajaran', description: 'Tambah mapel dan struktur mata pelajaran', keywords: ['tambah mapel', 'mapel', 'mata pelajaran', 'koding'] },
  { tab: 'rombel', label: 'Pengaturan: Rombel & Kelas', description: 'Rombongan belajar, daya tampung, wali kelas', keywords: ['rombel', 'kelas', 'ruang'] },
  { tab: 'pengguna', label: 'Pengaturan: Pengguna, SK Tugas & RBAC', description: 'Akun PTK, siswa, orang tua, Guru Wali vs Wali Kelas', keywords: ['rbac', 'sk tugas', 'guru wali', 'pengguna', 'akun'] },
  { tab: 'integrasi', label: 'Pengaturan: Jembatan API & Web Publik', description: 'Dapodik port 5774, EMIS 4.0, Website Sekolah', keywords: ['dapodik', 'emis', 'cms', 'website publik', 'api'] },
]

type PaletteEntry =
  | { kind: 'nav'; key: string; label: string; subtitle: string; icon: AvailableNavigationItem['icon']; item: AvailableNavigationItem }
  | { kind: 'settings'; key: string; label: string; subtitle: string; tab: SettingsModalTab }

export default function CommandPalette({ open, onClose, items, onOpenSettingsTab }: {
  open: boolean
  onClose: () => void
  items: AvailableNavigationItem[]
  onOpenSettingsTab?: (tab: SettingsModalTab) => void
}) {
  const navigate = useNavigate()
  const inputRef = useRef<HTMLInputElement>(null)
  const dialogRef = useRef<HTMLDivElement>(null)
  const [query, setQuery] = useState('')
  const [selected, setSelected] = useState(0)

  useFocusTrap(dialogRef, open)

  const results = useMemo<PaletteEntry[]>(() => {
    const term = query.trim().toLocaleLowerCase('id-ID')
    const navEntries: PaletteEntry[] = items
      .filter((item) => !term || [item.label, item.description, item.groupLabel, ...item.keywords]
        .join(' ')
        .toLocaleLowerCase('id-ID')
        .includes(term))
      .map((item) => ({
        kind: 'nav',
        key: `nav-${item.groupKey}-${item.path}`,
        label: item.label,
        subtitle: `${item.groupLabel} • ${item.description}`,
        icon: item.icon,
        item,
      }))

    if (!onOpenSettingsTab || !term) return navEntries

    const settingsEntries: PaletteEntry[] = SETTINGS_QUICK_ACTIONS
      .filter((act) => [act.label, act.description, ...act.keywords]
        .join(' ')
        .toLocaleLowerCase('id-ID')
        .includes(term))
      .map((act) => ({
        kind: 'settings',
        key: `settings-${act.tab}`,
        label: act.label,
        subtitle: `Pengaturan Lembaga • ${act.description}`,
        tab: act.tab,
      }))

    return [...settingsEntries, ...navEntries]
  }, [items, onOpenSettingsTab, query])

  useEffect(() => {
    if (!open) return
    setQuery('')
    setSelected(0)
    const timer = window.setTimeout(() => inputRef.current?.focus(), 20)
    return () => window.clearTimeout(timer)
  }, [open])

  useEffect(() => {
    if (!open) return
    const prev = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      document.body.style.overflow = prev
    }
  }, [open])

  useEffect(() => setSelected(0), [query])

  if (!open) return null

  const choose = (entry: PaletteEntry) => {
    if (entry.kind === 'settings') {
      onClose()
      onOpenSettingsTab?.(entry.tab)
      return
    }
    navigate(entry.item.path)
    onClose()
  }

  return (
    <div className="fixed inset-0 z-[70] flex items-start justify-center bg-black/50 px-4 pt-[12vh]" onMouseDown={onClose}>
      <div
        ref={dialogRef}
        role="dialog"
        aria-modal="true"
        aria-label="Universal Omnibox dan pencarian cepat"
        className="w-full max-w-2xl overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-2xl"
        onMouseDown={(event) => event.stopPropagation()}
        onKeyDown={(event) => {
          if (event.key === 'Escape') onClose()
          if (event.key === 'ArrowDown') {
            event.preventDefault()
            setSelected((current) => results.length ? (current + 1) % results.length : 0)
          }
          if (event.key === 'ArrowUp') {
            event.preventDefault()
            setSelected((current) => results.length ? (current - 1 + results.length) % results.length : 0)
          }
          if (event.key === 'Enter' && results[selected]) {
            event.preventDefault()
            choose(results[selected])
          }
        }}
      >
        <div className="flex items-center gap-3 border-b border-[var(--border)] px-4">
          <Search size={18} className="shrink-0 text-[var(--muted)]" />
          <input
            ref={inputRef}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            placeholder="Cari modul, fitur, atau pengaturan (mis. ubah kurikulum, tahun ajaran)…"
            aria-label="Cari aplikasi atau pengaturan"
            className="h-14 min-w-0 flex-1 bg-transparent text-sm outline-none"
          />
          <kbd className="hidden rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px] text-[var(--muted)] sm:inline">ESC</kbd>
          <button type="button" onClick={onClose} aria-label="Tutup quick search" className="cursor-pointer text-[var(--muted)] hover:text-[var(--text)]"><X size={18} /></button>
        </div>
        <div className="max-h-[52vh] overflow-y-auto p-2">
          {results.length === 0 ? (
            <div className="px-4 py-10 text-center">
              <div className="text-sm font-bold">Tidak ada hasil</div>
              <p className="mt-1 text-xs text-[var(--muted)]">Coba kata kunci seperti “rapor”, “presensi”, atau “tahun ajaran”.</p>
            </div>
          ) : results.map((entry, index) => {
            const Icon = entry.kind === 'nav' ? entry.icon : Settings
            return (
              <button
                key={entry.key}
                type="button"
                onMouseEnter={() => setSelected(index)}
                onClick={() => choose(entry)}
                className={cn(
                  'flex w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5 text-left transition',
                  selected === index ? 'bg-teal-nos text-white' : 'hover:bg-black/5 dark:hover:bg-white/10',
                )}
              >
                <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', selected === index ? 'bg-white/15' : 'bg-teal-500/10 text-teal-700 dark:text-teal-300')}>
                  <Icon size={17} />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-bold">{entry.label}</span>
                  <span className={cn('block truncate text-[11px]', selected === index ? 'text-white/75' : 'text-[var(--muted)]')}>{entry.subtitle}</span>
                </span>
                {selected === index ? <CornerDownLeft size={15} className="shrink-0 opacity-75" /> : <ArrowRight size={14} className="shrink-0 opacity-30" />}
              </button>
            )
          })}
        </div>
        <div className="flex items-center justify-between border-t border-[var(--border)] px-4 py-2 text-[10px] text-[var(--muted)]">
          <span>↑↓ navigasi • Enter buka • Esc tutup</span>
          <span>{results.length} hasil</span>
        </div>
      </div>
    </div>
  )
}
