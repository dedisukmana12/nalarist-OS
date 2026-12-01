import { useMemo, useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardCheck, Handshake, MessageSquareHeart, Newspaper, Pencil, Plus, RefreshCw, Search, Trash2, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input, PageHeader, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'

type Resource = 'kemitraan' | 'tamu' | 'komite' | 'proker' | 'publikasi'
type FormValues = Record<string, string | number | null>
type Row = { id: number; [key: string]: string | number | null }
interface KemitraanItem extends Row { nama_mitra: string; kategori: string; nomor_mou: string; ruang_lingkup: string; tanggal_mulai: string; tanggal_berakhir: string | null; pic_mitra: string; status: string }
interface TamuItem extends Row { jenis: string; tanggal: string; nama_tamu_pemohon: string; instansi: string; keperluan_informasi: string; penerima_petugas: string; status: string }
interface KomiteItem extends Row { jenis: string; nama_atau_agenda: string; jabatan_atau_pengirim: string; tanggal: string; uraian: string; tindak_lanjut: string; status: string }
interface ProkerItem extends Row { siklus: string; bidang: string; nama_program: string; indikator_mutu: string; regulasi_acuan: string; target_waktu: string; pic_nama: string; status: string; realisasi_persen: number; catatan: string }
interface PublikasiItem extends Row { tanggal: string; kanal: string; judul_konten: string; tautan_url: string | null; penulis: string; status: string; catatan: string }
interface HumasOverview {
  stats: { komite_pengurus: number; komite_rapat: number; komite_aspirasi: number; mou_aktif: number; mou_total: number; pub_terbit: number; pub_total: number; tamu_total: number; ppid_total: number }
  proker_stats: { total: number; selesai: number; avg_persen: number }
  proker_list: ProkerItem[]; publikasi_list: PublikasiItem[]; kemitraan_list: KemitraanItem[]
  komite_list: KomiteItem[]; tamu_ppid_list: TamuItem[]; can_manage: boolean
}

const resourceLabels: Record<Resource, string> = { kemitraan: 'Kemitraan / MoU', tamu: 'Tamu / PPID', komite: 'Komite / Aspirasi', proker: 'Program Kerja Humas', publikasi: 'Publikasi' }
const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm'
const labelText = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
const numericFields = new Set(['realisasi_persen', 'urutan'])
const safeExternalUrl = (value: string | null) => value && /^https?:\/\//i.test(value) ? value : null

function today() {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}
function defaultForms(): Record<Resource, FormValues> {
  return {
    kemitraan: { nama_mitra: '', kategori: 'kemenag_pemerintah', nomor_mou: '', ruang_lingkup: '', tanggal_mulai: today(), tanggal_berakhir: '', pic_mitra: '', status: 'aktif' },
    tamu: { jenis: 'buku_tamu', tanggal: today(), nama_tamu_pemohon: '', instansi: '', keperluan_informasi: '', penerima_petugas: 'Wakil Kepala Humas / Piket', status: 'selesai' },
    komite: { jenis: 'aspirasi', nama_atau_agenda: '', jabatan_atau_pengirim: '', tanggal: today(), uraian: '', tindak_lanjut: '', status: 'aktif' },
    proker: { siklus: 'semester', bidang: 'Kehumasan', nama_program: '', indikator_mutu: '', regulasi_acuan: '', target_waktu: '', pic_nama: 'Wakil Kepala Humas', status: 'berjalan', realisasi_persen: 25, catatan: '', urutan: 1 },
    publikasi: { tanggal: today(), kanal: 'website', judul_konten: '', tautan_url: '', penulis: 'Tim Humas Madrasah', status: 'terbit', catatan: '' },
  }
}
function Select({ label, value, onChange, children }: { label: string; value: string | number; onChange: (value: string) => void; children: ReactNode }) {
  return <label className="space-y-1 text-xs font-semibold"><span>{label}</span><select className={inputClass} value={value} onChange={(event) => onChange(event.target.value)}>{children}</select></label>
}

export default function HumasPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [tab, setTab] = useState<Resource>('kemitraan')
  const [q, setQ] = useState('')
  const [activeResource, setActiveResource] = useState<Resource | null>(null)
  const [editId, setEditId] = useState(0)
  const [forms, setForms] = useState(defaultForms)
  const [deleteTarget, setDeleteTarget] = useState<{ resource: Resource; id: number; label: string } | null>(null)

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({ queryKey: ['humas-overview'], queryFn: async () => (await apiFetch<HumasOverview>('/humas/overview')).data })
  const refresh = (message: string) => { toast(message, 'success'); qc.invalidateQueries({ queryKey: ['humas-overview'] }) }
  const saveMut = useMutation({
    mutationFn: ({ resource, id, payload }: { resource: Resource; id: number; payload: FormValues }) => apiFetch(`/humas/${resource}/save`, { method: 'POST', body: { ...payload, id } }),
    onSuccess: (res) => { refresh(res.message); setActiveResource(null); setEditId(0) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const deleteMut = useMutation({
    mutationFn: ({ resource, id }: { resource: Resource; id: number }) => apiFetch(`/humas/${resource}/delete`, { method: 'POST', body: { id } }),
    onSuccess: (res) => { refresh(res.message); setDeleteTarget(null) },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const term = q.trim().toLowerCase()
  const filtered = useMemo(() => {
    if (!data) return {} as Record<Resource, Row[]>
    const matches = (values: Array<string | number | null>) => !term || values.join(' ').toLowerCase().includes(term)
    return {
      kemitraan: data.kemitraan_list.filter((row) => matches([row.nama_mitra, row.nomor_mou, row.ruang_lingkup])),
      tamu: data.tamu_ppid_list.filter((row) => matches([row.nama_tamu_pemohon, row.instansi, row.keperluan_informasi])),
      komite: data.komite_list.filter((row) => matches([row.nama_atau_agenda, row.jabatan_atau_pengirim, row.uraian])),
      proker: data.proker_list.filter((row) => matches([row.nama_program, row.indikator_mutu, row.pic_nama])),
      publikasi: data.publikasi_list.filter((row) => matches([row.judul_konten, row.kanal, row.penulis, row.status])),
    }
  }, [data, term])

  function setField(resource: Resource, key: string, value: string | number) { setForms((current) => ({ ...current, [resource]: { ...current[resource], [key]: value } })) }
  function openForm(resource: Resource, row?: Row) {
    setActiveResource(resource); setEditId(row?.id ?? 0)
    setForms((current) => ({ ...current, [resource]: row ? { ...row } : defaultForms()[resource] }))
  }
  function submitForm(event: FormEvent<HTMLFormElement>, resource: Resource) {
    event.preventDefault()
    const payload: FormValues = {}
    for (const [key, value] of Object.entries(forms[resource])) {
      if (key !== 'id') payload[key] = numericFields.has(key) ? Number(value || 0) : value
    }
    saveMut.mutate({ resource, id: editId, payload })
  }

  if (isLoading) return <div className="space-y-4"><div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">{[1, 2, 3, 4].map((item) => <Skeleton key={item} className="h-24" />)}</div><Skeleton className="h-80" /></div>
  if (isError || !data) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-rose-600">Gagal memuat data Humas & Kemitraan</div><p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p><Button onClick={() => refetch()}>Coba Lagi</Button></Card>

  const canDelete = (resource: Resource) => ['kemitraan', 'tamu', 'komite', 'proker', 'publikasi'].includes(resource)
  const actions = (resource: Resource, row: Row, title: string) => data.can_manage ? <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => openForm(resource, row)}><Pencil size={13} /> Edit</Button>{canDelete(resource) && <Button size="sm" variant="danger" onClick={() => setDeleteTarget({ resource, id: row.id, label: title })}><Trash2 size={13} /> Hapus</Button>}</div> : null
  function actionColumns<T extends Row>(resource: Resource): Array<DataTableColumn<T>> {
    if (!data?.can_manage) return []
    return [{ key: 'aksi', header: 'Aksi', render: (row: T) => actions(resource, row, String(row.nama_mitra ?? row.nama_tamu_pemohon ?? row.nama_atau_agenda ?? row.nama_program ?? row.judul_konten ?? row.id)) }]
  }
  const statCards = [
    { label: 'Kemitraan & MoU Aktif', value: data.stats.mou_aktif.toLocaleString('id-ID'), hint: `Dari ${data.stats.mou_total} instansi mitra terdaftar`, icon: Handshake, tone: 'text-slate-900 dark:text-white' },
    { label: 'Buku Tamu & PPID', value: (data.stats.tamu_total + data.stats.ppid_total).toLocaleString('id-ID'), hint: `${data.stats.tamu_total} kunjungan • ${data.stats.ppid_total} PPID`, icon: Users, tone: 'text-teal-nos' },
    { label: 'Komite & Aspirasi', value: (data.stats.komite_pengurus + data.stats.komite_rapat + data.stats.komite_aspirasi).toLocaleString('id-ID'), hint: `${data.stats.komite_aspirasi} aspirasi • ${data.stats.komite_rapat} rapat`, icon: MessageSquareHeart, tone: 'text-sky-600 dark:text-sky-400' },
    { label: 'Program Kerja Humas', value: `${data.proker_stats.avg_persen}%`, hint: `${data.proker_stats.selesai} dari ${data.proker_stats.total} proker tuntas`, icon: ClipboardCheck, tone: 'text-amber-600 dark:text-amber-400' },
  ]
  const tabs: Array<{ id: Resource; label: string; icon: ReactNode; count: number }> = [
    { id: 'kemitraan', label: 'Kemitraan & MoU', icon: <Handshake size={14} />, count: data.kemitraan_list.length },
    { id: 'tamu', label: 'Buku Tamu & PPID', icon: <Users size={14} />, count: data.tamu_ppid_list.length },
    { id: 'komite', label: 'Komite & Aspirasi', icon: <MessageSquareHeart size={14} />, count: data.komite_list.length },
    { id: 'proker', label: 'Proker Humas', icon: <ClipboardCheck size={14} />, count: data.proker_list.length },
    { id: 'publikasi', label: 'Publikasi', icon: <Newspaper size={14} />, count: data.publikasi_list.length },
  ]

  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><Handshake size={22} className="text-teal-nos" /> Humas & Kemitraan</span>} description="Kemitraan MoU, PPID, komite, program kerja humas, dan publikasi." actions={<>
      <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>
      {data.can_manage && <Button size="sm" onClick={() => openForm(tab)}><Plus size={14} /> Tambah {resourceLabels[tab]}</Button>}
    </>} />
    <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">{statCards.map(({ label, value, hint, icon: Icon, tone }) => <Card key={label} className="p-4"><div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]"><span>{label}</span><span className="rounded-lg bg-teal-500/10 p-1.5 text-teal-nos"><Icon size={15} /></span></div><div className={`mt-2 text-2xl font-extrabold tabular-nums ${tone}`}>{value}</div><div className="mt-1 text-xs text-[var(--muted)]">{hint}</div></Card>)}</div>
    <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">{tabs.map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon} {item.label} ({item.count})</Button>)}<div className="relative ml-auto w-full sm:w-64"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input value={q} onChange={(event) => setQ(event.target.value)} placeholder="Cari data humas..." className="pl-8" /></div></div>

    {tab === 'kemitraan' && <DataTable<KemitraanItem> rows={filtered.kemitraan as KemitraanItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada kemitraan/MoU" emptyDescription="Register kerja sama instansi akan tampil di sini." columns={[
      { key: 'mitra', header: 'Instansi Mitra', render: (row) => <div><div className="font-bold">{row.nama_mitra}</div><div className="text-xs text-[var(--muted)]">{labelText(row.kategori)} {row.pic_mitra ? `• PIC: ${row.pic_mitra}` : ''}</div></div> },
      { key: 'mou', header: 'Nomor MoU & Ruang Lingkup', render: (row) => <div><div className="font-mono text-xs font-semibold text-teal-700 dark:text-teal-300">{row.nomor_mou || '-'}</div><div className="text-xs text-[var(--muted)]">{row.ruang_lingkup || '-'}</div></div> },
      { key: 'masa', header: 'Masa Berlaku', render: (row) => <div className="text-xs"><div>Mulai: {row.tanggal_mulai}</div><div className="text-[var(--muted)]">Berakhir: {row.tanggal_berakhir || '-'}</div></div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'aktif' ? 'success' : row.status === 'segera_berakhir' ? 'warning' : 'neutral'}>{labelText(row.status).toUpperCase()}</Badge> },
      ...actionColumns<KemitraanItem>('kemitraan'),
    ]} />}
    {tab === 'tamu' && <DataTable<TamuItem> rows={filtered.tamu as TamuItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada tamu atau PPID" emptyDescription="Kunjungan dan permohonan informasi publik akan tampil di sini." columns={[
      { key: 'tanggal', header: 'Tanggal & Jenis', render: (row) => <div className="text-xs"><div className="font-semibold">{row.tanggal}</div><Badge tone={row.jenis === 'ppid' ? 'info' : 'neutral'} className="mt-1">{row.jenis === 'ppid' ? 'PPID' : 'BUKU TAMU'}</Badge></div> },
      { key: 'nama', header: 'Nama Tamu / Pemohon', render: (row) => <div><div className="font-bold">{row.nama_tamu_pemohon}</div><div className="text-xs text-[var(--muted)]">{row.instansi || 'Umum'}</div></div> },
      { key: 'keperluan', header: 'Keperluan', render: (row) => <div><div>{row.keperluan_informasi}</div><div className="text-xs text-[var(--muted)]">Penerima: {row.penerima_petugas}</div></div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge> },
    ]} />}
    {tab === 'komite' && <DataTable<KomiteItem> rows={filtered.komite as KomiteItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada komite atau aspirasi" emptyDescription="Notula rapat dan tindak lanjut aspirasi wali murid." columns={[
      { key: 'kategori', header: 'Kategori & Tanggal', render: (row) => <div className="text-xs"><Badge tone={row.jenis === 'aspirasi' ? 'warning' : row.jenis === 'rapat' ? 'info' : 'neutral'}>{row.jenis.toUpperCase()}</Badge><div className="mt-1 text-[var(--muted)]">{row.tanggal}</div></div> },
      { key: 'agenda', header: 'Nama / Agenda', render: (row) => <div><div className="font-bold">{row.nama_atau_agenda}</div><div className="text-xs text-[var(--muted)]">{row.jabatan_atau_pengirim || '-'}</div></div> },
      { key: 'uraian', header: 'Uraian & Tindak Lanjut', render: (row) => <div className="text-xs"><div>{row.uraian || '-'}</div>{row.tindak_lanjut && <div className="mt-1 font-medium text-teal-700 dark:text-teal-300">TL: {row.tindak_lanjut}</div>}</div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' || row.status === 'aktif' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge> },
    ]} />}
    {tab === 'proker' && <DataTable<ProkerItem> rows={filtered.proker as ProkerItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada proker humas" emptyDescription="Program kerja Humas dan target publikasi." columns={[
      { key: 'siklus', header: 'Siklus', render: (row) => <Badge tone="info">{row.siklus.toUpperCase()}</Badge> },
      { key: 'nama', header: 'Nama Program & Indikator', render: (row) => <div><div className="font-bold">{row.nama_program}</div><div className="text-xs text-[var(--muted)]">{row.indikator_mutu || row.bidang}</div></div> },
      { key: 'target', header: 'Target / Regulasi', render: (row) => <div className="text-xs"><div>{row.target_waktu || '-'}</div><div className="text-[var(--muted)]">{row.regulasi_acuan}</div></div> },
      { key: 'realisasi', header: 'Realisasi', render: (row) => `${row.realisasi_persen}%` },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'berjalan' ? 'info' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<ProkerItem>('proker'),
    ]} />}
    {tab === 'publikasi' && <DataTable<PublikasiItem> rows={filtered.publikasi as PublikasiItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada publikasi" emptyDescription="Berita, pengumuman, dan konten media sosial madrasah." columns={[
      { key: 'tanggal', header: 'Tanggal', render: (row) => row.tanggal },
      { key: 'judul', header: 'Judul Konten', render: (row) => <div><div className="font-bold">{row.judul_konten}</div>{safeExternalUrl(row.tautan_url) && <a href={safeExternalUrl(row.tautan_url) || undefined} target="_blank" rel="noreferrer" className="text-xs text-teal-700 underline dark:text-teal-300">{row.tautan_url}</a>}</div> },
      { key: 'kanal', header: 'Kanal', render: (row) => <Badge tone="info">{labelText(row.kanal).toUpperCase()}</Badge> },
      { key: 'penulis', header: 'Penulis', render: (row) => row.penulis || '-' },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'terbit' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<PublikasiItem>('publikasi'),
    ]} />}

    {activeResource && <Dialog open onClose={() => setActiveResource(null)} title={`${editId ? 'Edit' : 'Tambah'} ${resourceLabels[activeResource]}`}>
      <form onSubmit={(event) => submitForm(event, activeResource)} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        {activeResource === 'kemitraan' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Instansi Mitra *</span><Input required minLength={2} value={String(forms.kemitraan.nama_mitra ?? '')} onChange={(event) => setField('kemitraan', 'nama_mitra', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori" value={forms.kemitraan.kategori ?? ''} onChange={(value) => setField('kemitraan', 'kategori', value)}>{['kemenag_pemerintah', 'kesehatan', 'perguruan_tinggi', 'pesantren', 'dudi', 'lembaga_sosial'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Nomor MoU</span><Input value={String(forms.kemitraan.nomor_mou ?? '')} onChange={(event) => setField('kemitraan', 'nomor_mou', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Ruang Lingkup</span><Textarea rows={2} value={String(forms.kemitraan.ruang_lingkup ?? '')} onChange={(event) => setField('kemitraan', 'ruang_lingkup', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-semibold"><span>Mulai</span><Input type="date" value={String(forms.kemitraan.tanggal_mulai ?? '')} onChange={(event) => setField('kemitraan', 'tanggal_mulai', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Berakhir</span><Input type="date" value={String(forms.kemitraan.tanggal_berakhir ?? '')} onChange={(event) => setField('kemitraan', 'tanggal_berakhir', event.target.value)} /></label><Select label="Status" value={forms.kemitraan.status ?? ''} onChange={(value) => setField('kemitraan', 'status', value)}>{['aktif', 'segera_berakhir', 'selesai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>PIC Mitra</span><Input value={String(forms.kemitraan.pic_mitra ?? '')} onChange={(event) => setField('kemitraan', 'pic_mitra', event.target.value)} /></label>
        </>}
        {activeResource === 'tamu' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Jenis Layanan" value={forms.tamu.jenis ?? ''} onChange={(value) => setField('tamu', 'jenis', value)}><option value="buku_tamu">Buku Tamu</option><option value="ppid">Permohonan PPID</option></Select><label className="space-y-1 text-xs font-semibold"><span>Instansi</span><Input value={String(forms.tamu.instansi ?? '')} onChange={(event) => setField('tamu', 'instansi', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Tamu / Pemohon *</span><Input required minLength={2} value={String(forms.tamu.nama_tamu_pemohon ?? '')} onChange={(event) => setField('tamu', 'nama_tamu_pemohon', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Keperluan / Informasi *</span><Textarea required minLength={3} rows={3} value={String(forms.tamu.keperluan_informasi ?? '')} onChange={(event) => setField('tamu', 'keperluan_informasi', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.tamu.tanggal ?? '')} onChange={(event) => setField('tamu', 'tanggal', event.target.value)} /></label><Select label="Status" value={forms.tamu.status ?? ''} onChange={(value) => setField('tamu', 'status', value)}>{['tercatat', 'diproses', 'selesai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
        </>}
        {activeResource === 'komite' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori" value={forms.komite.jenis ?? ''} onChange={(value) => setField('komite', 'jenis', value)}>{['aspirasi', 'rapat', 'pengurus'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Pengirim / Jabatan</span><Input value={String(forms.komite.jabatan_atau_pengirim ?? '')} onChange={(event) => setField('komite', 'jabatan_atau_pengirim', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Agenda / Topik / Nama *</span><Input required minLength={2} value={String(forms.komite.nama_atau_agenda ?? '')} onChange={(event) => setField('komite', 'nama_atau_agenda', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Uraian</span><Textarea rows={3} value={String(forms.komite.uraian ?? '')} onChange={(event) => setField('komite', 'uraian', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.komite.tanggal ?? '')} onChange={(event) => setField('komite', 'tanggal', event.target.value)} /></label><Select label="Status" value={forms.komite.status ?? ''} onChange={(value) => setField('komite', 'status', value)}>{['aktif', 'diproses', 'selesai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
        </>}
        {activeResource === 'proker' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Program *</span><Input required minLength={3} value={String(forms.proker.nama_program ?? '')} onChange={(event) => setField('proker', 'nama_program', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><Select label="Siklus" value={forms.proker.siklus ?? ''} onChange={(value) => setField('proker', 'siklus', value)}>{['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Status" value={forms.proker.status ?? ''} onChange={(value) => setField('proker', 'status', value)}>{['belum', 'berjalan', 'selesai', 'tertunda'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Realisasi (%)</span><Input type="number" min={0} max={100} value={Number(forms.proker.realisasi_persen ?? 0)} onChange={(event) => setField('proker', 'realisasi_persen', Number(event.target.value))} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Bidang</span><Input value={String(forms.proker.bidang ?? '')} onChange={(event) => setField('proker', 'bidang', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Target Waktu</span><Input value={String(forms.proker.target_waktu ?? '')} onChange={(event) => setField('proker', 'target_waktu', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Indikator Mutu</span><Textarea rows={2} value={String(forms.proker.indikator_mutu ?? '')} onChange={(event) => setField('proker', 'indikator_mutu', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Regulasi Acuan</span><Input value={String(forms.proker.regulasi_acuan ?? '')} onChange={(event) => setField('proker', 'regulasi_acuan', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>PIC</span><Input value={String(forms.proker.pic_nama ?? '')} onChange={(event) => setField('proker', 'pic_nama', event.target.value)} /></label></div>
        </>}
        {activeResource === 'publikasi' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Judul Konten *</span><Input required minLength={3} value={String(forms.publikasi.judul_konten ?? '')} onChange={(event) => setField('publikasi', 'judul_konten', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><Select label="Kanal" value={forms.publikasi.kanal ?? ''} onChange={(value) => setField('publikasi', 'kanal', value)}>{['website', 'instagram', 'youtube', 'portal_kemenag', 'media_lokal', 'buletin'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.publikasi.tanggal ?? '')} onChange={(event) => setField('publikasi', 'tanggal', event.target.value)} /></label><Select label="Status" value={forms.publikasi.status ?? ''} onChange={(value) => setField('publikasi', 'status', value)}><option value="draft">Draft</option><option value="terbit">Terbit</option></Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Tautan URL</span><Input type="url" value={String(forms.publikasi.tautan_url ?? '')} onChange={(event) => setField('publikasi', 'tautan_url', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Penulis</span><Input value={String(forms.publikasi.penulis ?? '')} onChange={(event) => setField('publikasi', 'penulis', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Catatan</span><Textarea rows={2} value={String(forms.publikasi.catatan ?? '')} onChange={(event) => setField('publikasi', 'catatan', event.target.value)} /></label>
        </>}
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setActiveResource(null)}>Batal</Button><Button type="submit" disabled={saveMut.isPending}>{saveMut.isPending ? 'Menyimpan…' : 'Simpan Data'}</Button></div>
      </form>
    </Dialog>}
    <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => deleteTarget && deleteMut.mutate(deleteTarget)} title="Hapus Data Humas?" description={`Data "${deleteTarget?.label ?? ''}" akan dihapus permanen.`} confirmLabel="Hapus" loading={deleteMut.isPending} />
  </div>
}
