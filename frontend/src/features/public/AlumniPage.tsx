import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, CalendarDays, LogOut, MapPin, Search, Users } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState, Input, Select, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDate, formatRupiah, PublicStatus } from './PublicUi'
import AlumniAuth from './AlumniAuth'
import AlumniForum from './AlumniForum'
import AlumniRsvpDialog from './AlumniRsvpDialog'
import type { AlumniOverview, AlumniReunion } from './types'

type Tab = 'directory' | 'organisation' | 'reunion' | 'forum'

export default function AlumniPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [tab, setTab] = useState<Tab>('directory')
  const [search, setSearch] = useState('')
  const [year, setYear] = useState('')
  const [applied, setApplied] = useState({ q: '', year: '' })
  const [rsvpEvent, setRsvpEvent] = useState<AlumniReunion | null>(null)
  const query = useQuery({ queryKey: ['public-alumni', applied.q, applied.year], queryFn: async () => (await publicApiFetch<AlumniOverview>(`/public/alumni/overview?q=${encodeURIComponent(applied.q)}&tahun=${encodeURIComponent(applied.year)}`)).data })
  const logout = useMutation({ mutationFn: () => publicApiFetch('/public/alumni/logout', { method: 'POST', body: {} }), onSuccess: () => { toast('Anda telah keluar.', 'success'); void qc.invalidateQueries({ queryKey: ['public-alumni'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  const refresh = () => void qc.invalidateQueries({ queryKey: ['public-alumni'] })
  if (query.isLoading) return <div className="space-y-4"><Skeleton className="h-56 w-full" /><Skeleton className="h-72 w-full" /></div>
  if (query.error || !query.data) return <EmptyState title="Portal alumni belum dapat dimuat" description={query.error instanceof Error ? query.error.message : 'Silakan coba lagi.'} />
  const data = query.data
  return (
    <div className="space-y-8">
      <section className="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-teal-900 p-6 text-white sm:p-10">
        <div className="grid gap-8 lg:grid-cols-[1.3fr_.7fr] lg:items-center"><div><Badge tone="success" className="bg-white/15 text-white"><Users size={13} className="mr-1" /> Komunitas Alumni</Badge><h1 className="mt-4 text-3xl font-black leading-tight sm:text-4xl">Satu Almamater, Lintas Generasi.</h1><p className="mt-3 max-w-2xl text-sm leading-7 text-white/75">Temukan jejaring alumni, ikut organisasi, konfirmasi kehadiran reuni, dan berbagi peluang dalam ruang komunitas {data.school.name}.</p><div className="mt-6 grid max-w-lg grid-cols-3 gap-3"><div className="rounded-xl bg-white/10 p-3"><p className="text-2xl font-black">{data.stats.total_alumni}</p><p className="text-[11px] uppercase tracking-wide text-white/60">Alumni</p></div><div className="rounded-xl bg-white/10 p-3"><p className="text-2xl font-black">{data.stats.total_reuni}</p><p className="text-[11px] uppercase tracking-wide text-white/60">Reuni</p></div><div className="rounded-xl bg-white/10 p-3"><p className="text-2xl font-black">{data.stats.total_loker}</p><p className="text-[11px] uppercase tracking-wide text-white/60">Loker</p></div></div></div><div>{data.profile ? <Card className="p-5"><p className="text-xs font-bold uppercase tracking-wide text-teal-nos">Sesi Alumni</p><h2 className="mt-1 text-lg font-black">{data.profile.nama_lengkap}</h2><p className="mt-1 text-sm text-[var(--muted)]">Angkatan {data.profile.tahun_lulus} • {data.profile.no_hp_masked}</p><Button variant="outline" size="sm" className="mt-4" onClick={() => logout.mutate()} disabled={logout.isPending}><LogOut size={13} /> Keluar</Button></Card> : <AlumniAuth onSuccess={refresh} />}</div></div>
      </section>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">{([['directory', 'Direktori'], ['organisation', 'Organisasi'], ['reunion', 'Reuni & RSVP'], ['forum', 'Forum']] as Array<[Tab, string]>).map(([value, label]) => <Button key={value} size="sm" variant={tab === value ? 'primary' : 'outline'} onClick={() => setTab(value)}>{label}</Button>)}</div>

      {tab === 'directory' && <div className="space-y-4"><Card className="p-4"><form className="flex flex-col gap-3 sm:flex-row sm:items-end" onSubmit={(event) => { event.preventDefault(); setApplied({ q: search, year }) }}><label className="flex-1"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Cari nama, kampus, atau kota</span><Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Kata kunci alumni…" /></label><label className="sm:w-44"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Tahun lulus</span><Select value={year} onChange={(event) => setYear(event.target.value)}><option value="">Semua tahun</option>{data.years.map((item) => <option key={item} value={item}>{item}</option>)}</Select></label><Button type="submit"><Search size={14} /> Cari</Button></form></Card>{data.directory.length === 0 ? <Card><EmptyState title="Alumni tidak ditemukan" description="Coba kata kunci atau tahun lulus lain." /></Card> : <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{data.directory.map((profile, index) => <Card key={`${profile.nama_lengkap}-${index}`} className="p-5"><div className="flex items-start gap-3">{profile.foto_profil_url ? <img src={profile.foto_profil_url} alt={profile.nama_lengkap} className="h-14 w-14 rounded-full object-cover" loading="lazy" /> : <span className="grid h-14 w-14 place-items-center rounded-full bg-teal-nos/10 font-black text-teal-nos">{profile.nama_lengkap.slice(0, 2).toUpperCase()}</span>}<div><p className="font-black">{profile.nama_lengkap}</p><p className="text-xs text-[var(--muted)]">Angkatan {profile.tahun_lulus}</p><div className="mt-1"><Badge tone={profile.is_verified ? 'success' : 'neutral'}>{profile.is_verified ? 'Terverifikasi' : 'Alumni'}</Badge></div></div></div><div className="mt-4 space-y-1 text-xs text-[var(--muted)]">{profile.instansi_kampus && <p>{profile.instansi_kampus}{profile.jabatan_jurusan ? ` • ${profile.jabatan_jurusan}` : ''}</p>}{(profile.kota_domisili || profile.negara_domisili) && <p className="inline-flex items-center gap-1"><MapPin size={12} /> {[profile.kota_domisili, profile.negara_domisili].filter(Boolean).join(', ')}</p>}{profile.bio_singkat && <p className="pt-2 leading-5">{profile.bio_singkat}</p>}</div></Card>)}</div>}</div>}

      {tab === 'organisation' && <div className="grid gap-5 lg:grid-cols-2">{data.organisations.map((org) => <Card key={org.id} className="p-5"><div className="flex items-start justify-between gap-3"><div><Badge tone="info">{org.level_organisasi}</Badge><h2 className="mt-2 text-xl font-black">{org.nama_organisasi}</h2><p className="mt-1 text-sm text-[var(--muted)]">Periode {org.periode_bakti}{org.tahun_angkatan ? ` • Angkatan ${org.tahun_angkatan}` : ''}</p></div><Building2 className="text-teal-nos" size={26} /></div>{org.visi_misi && <p className="mt-4 whitespace-pre-line text-sm leading-6 text-[var(--muted)]">{org.visi_misi}</p>}<div className="mt-4 border-t border-[var(--border)] pt-4"><p className="mb-2 text-xs font-bold uppercase tracking-wide text-[var(--muted)]">Pengurus</p><div className="space-y-2">{org.pengurus.map((person) => <div key={person.id} className="flex items-center justify-between rounded-lg bg-black/[0.025] px-3 py-2 text-xs dark:bg-white/[0.03]"><span className="font-bold">{person.nama_pejabat}</span><span className="text-[var(--muted)]">{person.jabatan}</span></div>)}</div></div></Card>)}</div>}

      {tab === 'reunion' && <div className="grid gap-4 lg:grid-cols-2">{data.reunions.map((event) => <Card key={event.id} className="p-5"><div className="flex items-start justify-between gap-3"><div><Badge tone="info">{event.skala.replace(/_/g, ' ')}</Badge><h2 className="mt-2 text-xl font-black">{event.judul_reuni}</h2></div><PublicStatus value={event.status_acara} /></div><div className="mt-4 space-y-2 text-sm text-[var(--muted)]"><p className="inline-flex items-center gap-2"><CalendarDays size={15} /> {formatDate(event.tanggal_acara)} • {event.waktu_acara}</p><p className="inline-flex items-center gap-2"><MapPin size={15} /> {event.lokasi_tempat}</p>{event.biaya_kontribusi > 0 && <p className="font-bold text-[var(--text)]">Kontribusi: {formatRupiah(event.biaya_kontribusi)}</p>}</div><p className="mt-3 text-sm leading-6 text-[var(--muted)]">{event.deskripsi_acara}</p><div className="mt-5 flex gap-2"><Button size="sm" onClick={() => setRsvpEvent(event)} disabled={event.status_acara === 'selesai'}>Konfirmasi Kehadiran</Button>{event.link_maps && <a href={event.link_maps} target="_blank" rel="noreferrer" className="inline-flex items-center rounded-lg border border-[var(--border)] px-3 py-1 text-xs font-bold">Lihat Lokasi</a>}</div></Card>)}</div>}

      {tab === 'forum' && <AlumniForum posts={data.forum} profile={data.profile} onChanged={refresh} />}
      <AlumniRsvpDialog event={rsvpEvent} open={Boolean(rsvpEvent)} onClose={() => setRsvpEvent(null)} onSuccess={refresh} />
    </div>
  )
}
