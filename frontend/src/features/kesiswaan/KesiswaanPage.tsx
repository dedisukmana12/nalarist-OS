import { useMemo, useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpenCheck, BriefcaseBusiness, ClipboardCheck, Flag, HeartPulse, LockKeyhole, Pencil, Plus, Printer, RefreshCw, Search, ShieldAlert, Trash2, Trophy, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Dialog, Input, PageHeader, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import PklTab from './PklTab'
import { StaffSafetyPanel } from '../portal/SafetyPanels'

type Resource = 'prestasi' | 'osim' | 'layanan' | 'proker' | 'matsama' | 'jurnal' | 'tppk'
type FormValues = Record<string, string | number | null>
type Row = { id: number; [key: string]: string | number | null }

interface PrestasiItem extends Row { id_siswa: number; ajang: string; nama_lomba: string; bidang: string; tingkat: string; peringkat: string; tanggal: string; pembina_nama: string; status: string; nama_siswa: string | null; nis: string | null }
interface OsimItem extends Row { jenis: string; id_siswa: number | null; jabatan_sekbid: string; nama_kegiatan: string; tanggal: string; status: string; nama_siswa: string | null; nis: string | null }
interface LayananItem extends Row { jenis_layanan: string; id_siswa: number; tanggal: string; judul_keterangan: string; nominal_atau_tujuan: string; nomor_surat: string; tahap_atau_status: string; nama_siswa: string | null; nis: string | null }
interface ProkerItem extends Row { siklus: string; bidang: string; nama_program: string; tujuan: string; indikator_mutu: string; regulasi_acuan: string; target_waktu: string; pic_nama: string; status: string; realisasi_persen: number; catatan: string }
interface MatsamaItem extends Row { hari_ke: number; tanggal: string; waktu: string; kategori: string; materi: string; pemateri: string; tempat: string; status: string; catatan: string }
interface JurnalItem extends Row { id_ekstra: number; nama_ekstra: string | null; kode_ekstra: string | null; pembina_nama: string; tanggal: string; materi_latihan: string; jumlah_hadir: number; catatan: string }
interface TppkItem extends Row { kode_kasus: string; tanggal_lapor: string; kategori_kekerasan: string; id_siswa_terlapor: number | null; ringkasan_rahasia: string; langkah_penanganan: string; status: string; ditangani_oleh: string; nama_siswa: string | null; nis: string | null }
interface SiswaOption { id_siswa: number; nama: string; nis: string }
interface EkstraOption { id_ekstra: number; nama_ekstra: string; kode_ekstra: string }

interface KesiswaanOverview {
  stats: { siswa_aktif: number; ekstra_total: number; osim_pengurus: number; osim_kegiatan: number; jurnal_ekskul: number; prestasi_total: number; prestasi_juara: number; pip_total: number; uks_total: number; mutasi_total: number; matsama_total: number; tppk_total: number }
  proker_stats: { total: number; selesai: number; avg_persen: number }
  prestasi_list: PrestasiItem[]; osim_list: OsimItem[]; layanan_list: LayananItem[]; proker_list: ProkerItem[]
  matsama_list: MatsamaItem[]; jurnal_list: JurnalItem[]; tppk_list: TppkItem[]
  siswa_options: SiswaOption[]; ekstra_options: EkstraOption[]; can_manage: boolean; can_view_sensitive: boolean
}

const resourceLabels: Record<Resource, string> = {
  prestasi: 'Talenta & Prestasi', osim: 'Data OSIM', layanan: 'Layanan Siswa', proker: 'Program Kerja',
  matsama: 'Agenda MATSAMA', jurnal: 'Jurnal Ekskul', tppk: 'Kasus TPPK',
}
const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
const labelText = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
const numericFields = new Set(['id_siswa', 'id_ekstra', 'id_siswa_terlapor', 'hari_ke', 'jumlah_hadir', 'realisasi_persen', 'urutan'])

function defaultForms(): Record<Resource, FormValues> {
  return {
    prestasi: { id_siswa: 0, ajang: 'OMI_KSM', nama_lomba: '', bidang: '', tingkat: 'kabupaten', peringkat: 'Juara 1', tanggal: '', pembina_nama: '', status: 'juara', catatan: '' },
    osim: { jenis: 'kegiatan', id_siswa: 0, jabatan_sekbid: '', nama_kegiatan: '', tanggal: '', status: 'aktif', catatan: '', urutan: 1 },
    layanan: { jenis_layanan: 'pip', id_siswa: 0, tanggal: '', judul_keterangan: '', nominal_atau_tujuan: '', nomor_surat: '', tahap_atau_status: 'Tercatat', catatan: '' },
    proker: { siklus: 'semester', bidang: 'Pembinaan Kesiswaan', nama_program: '', tujuan: '', indikator_mutu: '', regulasi_acuan: '', target_waktu: '', pic_nama: '', status: 'berjalan', realisasi_persen: 30, catatan: '', urutan: 1 },
    matsama: { hari_ke: 1, tanggal: '', waktu: '07.30 - 09.00', kategori: 'budaya_madrasah', materi: '', pemateri: '', tempat: 'Aula Madrasah', status: 'terjadwal', catatan: '' },
    jurnal: { id_ekstra: 0, pembina_nama: '', tanggal: '', materi_latihan: '', jumlah_hadir: 0, catatan: '' },
    tppk: { kode_kasus: '', tanggal_lapor: '', kategori_kekerasan: 'perundungan', id_siswa_terlapor: 0, ringkasan_rahasia: '', langkah_penanganan: '', status: 'investigasi', ditangani_oleh: 'Tim TPPK & Guru BK' },
  }
}

function Select({ label, value, onChange, children }: { label: string; value: string | number; onChange: (value: string) => void; children: ReactNode }) {
  return <label className="space-y-1 text-xs font-semibold"><span>{label}</span><select className={inputClass} value={value} onChange={(event) => onChange(event.target.value)}>{children}</select></label>
}

export default function KesiswaanPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const terms = boot.school.terminology
  const labels = { ...resourceLabels, osim: `${terms.student_organization} & Kegiatan`, matsama: terms.orientation }
  const [tab, setTab] = useState<Resource>('prestasi')
  const [q, setQ] = useState('')
  const [activeResource, setActiveResource] = useState<Resource | null>(null)
  const [editId, setEditId] = useState(0)
  const [forms, setForms] = useState(defaultForms)
  const [deleteTarget, setDeleteTarget] = useState<{ resource: Resource; id: number; label: string } | null>(null)
  const [showPkl, setShowPkl] = useState(false)
  const [showSafety, setShowSafety] = useState(false)

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['kesiswaan-overview'],
    queryFn: async () => (await apiFetch<KesiswaanOverview>('/kesiswaan/overview')).data,
  })

  const refresh = (message: string) => {
    toast(message, 'success')
    qc.invalidateQueries({ queryKey: ['kesiswaan-overview'] })
  }

  const saveMut = useMutation({
    mutationFn: ({ resource, id, payload }: { resource: Resource; id: number; payload: FormValues }) =>
      apiFetch(`/kesiswaan/${resource}/save`, { method: 'POST', body: { ...payload, id } }),
    onSuccess: (res) => { refresh(res.message); setActiveResource(null); setEditId(0) },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const deleteMut = useMutation({
    mutationFn: ({ resource, id }: { resource: Resource; id: number }) =>
      apiFetch(`/kesiswaan/${resource}/delete`, { method: 'POST', body: { id } }),
    onSuccess: (res) => { refresh(res.message); setDeleteTarget(null) },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  async function printProker() {
    try {
      const { data: result } = await apiFetch<{ items: ProkerItem[]; stats: { total: number; selesai: number; avg_persen: number } }>('/kesiswaan/print/proker')
      if (!printTables('Program Kerja Kesiswaan', [
        { headers: ['Siklus', 'Program', 'Bidang', 'Indikator', 'Target', 'PIC', 'Status', 'Realisasi'], rows: result.items.map((row) => [row.siklus, row.nama_program, row.bidang, row.indikator_mutu, row.target_waktu, row.pic_nama, row.status, `${row.realisasi_persen}%`]) },
      ], `${result.stats.total} program • ${result.stats.selesai} selesai • Rata-rata ${result.stats.avg_persen}%`)) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  async function printOsim() {
    try {
      const { data: result } = await apiFetch<{ items: OsimItem[]; ekstra: EkstraOption[] }>('/kesiswaan/print/osim')
      if (!printTables(`Surat Keputusan Pengurus ${terms.student_organization}`, [
        { title: 'Susunan Pengurus', headers: ['Jabatan', 'Nama Siswa', 'NIS', 'Status'], rows: result.items.map((row) => [row.jabatan_sekbid, row.nama_siswa, row.nis, row.status]) },
        { title: 'Ekstrakurikuler', headers: ['Nama', 'Kode'], rows: result.ekstra.map((row) => [row.nama_ekstra, row.kode_ekstra]) },
      ])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  async function printMutasi(id: number) {
    try {
      const { data: result } = await apiFetch<{ item: LayananItem & { nama_siswa: string; nis: string; tempat_lahir: string; tanggal_lahir: string; jenis_kelamin: string; alamat: string } }>(`/kesiswaan/print/mutasi?id=${id}`)
      const row = result.item
      if (!printTables('Surat Keterangan Mutasi Siswa', [{
        headers: ['Data', 'Keterangan'],
        rows: [['Nama', row.nama_siswa], ['NIS', row.nis], ['Tempat, tanggal lahir', `${row.tempat_lahir || '-'}, ${row.tanggal_lahir || '-'}`], ['Jenis kelamin', row.jenis_kelamin], ['Jenis mutasi', row.jenis_layanan], ['Tanggal', row.tanggal], ['Tujuan / keterangan', row.nominal_atau_tujuan], ['Nomor surat', row.nomor_surat], ['Alamat', row.alamat]],
      }])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  async function printLaporan() {
    try {
      const { data: result } = await apiFetch<{ stats: Record<string, number>; proker_stats: { total: number; selesai: number; avg_persen: number }; prestasi: PrestasiItem[]; kegiatan_osim: OsimItem[] }>('/kesiswaan/print/laporan')
      if (!printTables('Laporan Kesiswaan', [
        { title: 'Ringkasan', headers: ['Indikator', 'Jumlah'], rows: [...Object.entries(result.stats), ['Jumlah program kerja', result.proker_stats.total], ['Program kerja selesai', result.proker_stats.selesai], ['Rata-rata realisasi', `${result.proker_stats.avg_persen}%`]] },
        { title: 'Prestasi', headers: ['Siswa', 'Kompetisi', 'Tingkat', 'Peringkat', 'Tanggal'], rows: result.prestasi.map((row) => [row.nama_siswa, row.nama_lomba, row.tingkat, row.peringkat, row.tanggal]) },
        { title: 'Kegiatan Organisasi Siswa', headers: ['Kegiatan', 'Tanggal', 'Status'], rows: result.kegiatan_osim.map((row) => [row.nama_kegiatan, row.tanggal, row.status]) },
      ])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  const term = q.trim().toLowerCase()
  const filtered = useMemo(() => {
    if (!data) return {} as Record<Resource, Row[]>
    const matches = (values: Array<string | number | null>) => !term || values.join(' ').toLowerCase().includes(term)
    return {
      prestasi: data.prestasi_list.filter((row) => matches([row.nama_siswa, row.nis, row.nama_lomba, row.ajang, row.peringkat])),
      osim: data.osim_list.filter((row) => matches([row.nama_kegiatan, row.jabatan_sekbid, row.nama_siswa])),
      layanan: data.layanan_list.filter((row) => matches([row.nama_siswa, row.judul_keterangan, row.jenis_layanan])),
      proker: data.proker_list.filter((row) => matches([row.nama_program, row.indikator_mutu, row.pic_nama])),
      matsama: data.matsama_list.filter((row) => matches([row.materi, row.pemateri, row.kategori])),
      jurnal: data.jurnal_list.filter((row) => matches([row.nama_ekstra, row.materi_latihan, row.pembina_nama])),
      tppk: data.tppk_list.filter((row) => matches([row.kode_kasus, row.nama_siswa, row.kategori_kekerasan, row.status])),
    }
  }, [data, term])

  function setField(resource: Resource, key: string, value: string | number) {
    setForms((current) => ({ ...current, [resource]: { ...current[resource], [key]: value } }))
  }

  function openForm(resource: Resource, row?: Row) {
    setActiveResource(resource)
    setEditId(row?.id ?? 0)
    if (row) setForms((current) => ({ ...current, [resource]: { ...row } }))
    else setForms((current) => ({ ...current, [resource]: defaultForms()[resource] }))
  }

  function submitForm(event: FormEvent<HTMLFormElement>, resource: Resource) {
    event.preventDefault()
    const payload: FormValues = {}
    for (const [key, value] of Object.entries(forms[resource])) {
      if (key === 'id') continue
      payload[key] = numericFields.has(key) ? Number(value || 0) : value
    }
    saveMut.mutate({ resource, id: editId, payload })
  }

  if (isLoading) return <div className="space-y-4"><div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">{[1, 2, 3, 4].map((item) => <Skeleton key={item} className="h-24" />)}</div><Skeleton className="h-80" /></div>
  if (isError || !data) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-rose-600">Gagal memuat data Kesiswaan</div><p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p><Button onClick={() => refetch()}>Coba Lagi</Button></Card>

  const canWrite = (resource: Resource) => resource === 'tppk' ? data.can_view_sensitive : data.can_manage
  const actions = (resource: Resource, row: Row, title: string) => canWrite(resource) ? <div className="flex justify-end gap-1.5">
    <Button size="sm" variant="outline" onClick={() => openForm(resource, row)}><Pencil size={13} /> Edit</Button>
    <Button size="sm" variant="danger" onClick={() => setDeleteTarget({ resource, id: row.id, label: title })}><Trash2 size={13} /> Hapus</Button>
  </div> : null
  function actionColumns<T extends Row>(resource: Resource): Array<DataTableColumn<T>> {
    if (!canWrite(resource)) return []
    return [
      ...(resource === 'layanan' ? [{ key: 'cetak_mutasi', header: 'Cetak', render: (row: T) => ['mutasi_masuk', 'mutasi_keluar'].includes(String(row.jenis_layanan)) ? <Button size="sm" variant="outline" onClick={() => printMutasi(row.id)}><Printer size={13} /> Mutasi</Button> : null }] : []),
      { key: 'aksi', header: 'Aksi', render: (row: T) => actions(resource, row, String(row.nama_lomba ?? row.nama_kegiatan ?? row.judul_keterangan ?? row.nama_program ?? row.materi ?? row.materi_latihan ?? row.kode_kasus ?? row.id)) },
    ]
  }
  const statCards = [
    { label: 'Talenta & Prestasi (OMI)', value: data.stats.prestasi_total.toLocaleString('id-ID'), hint: `${data.stats.prestasi_juara} raihan juara • KSM & MYRES`, icon: Trophy, tone: 'text-slate-900 dark:text-white' },
    { label: `${terms.student_organization} & Ekstrakurikuler`, value: (data.stats.osim_pengurus + data.stats.osim_kegiatan).toLocaleString('id-ID'), hint: `${data.stats.ekstra_total} ekskul • ${data.stats.jurnal_ekskul} jurnal latihan`, icon: Flag, tone: 'text-teal-nos' },
    { label: 'PIP, Beasiswa & UKS', value: (data.stats.pip_total + data.stats.uks_total + data.stats.mutasi_total).toLocaleString('id-ID'), hint: `${data.stats.pip_total} PIP/Beasiswa • ${data.stats.uks_total} layanan UKS`, icon: HeartPulse, tone: 'text-sky-600 dark:text-sky-400' },
    { label: 'Program Kerja Kesiswaan', value: `${data.proker_stats.avg_persen}%`, hint: `${data.proker_stats.selesai} dari ${data.proker_stats.total} proker tuntas`, icon: ClipboardCheck, tone: 'text-amber-600 dark:text-amber-400' },
  ]
  const tabs: Array<{ id: Resource; label: string; icon: ReactNode; count: number }> = [
    { id: 'prestasi', label: 'Talenta & Prestasi', icon: <Trophy size={14} />, count: data.prestasi_list.length },
    { id: 'osim', label: `${terms.student_organization} & Kegiatan`, icon: <Flag size={14} />, count: data.osim_list.length },
    { id: 'layanan', label: 'Layanan Siswa', icon: <HeartPulse size={14} />, count: data.layanan_list.length },
    { id: 'proker', label: 'Program Kerja', icon: <ClipboardCheck size={14} />, count: data.proker_list.length },
    { id: 'jurnal', label: 'Jurnal Ekskul', icon: <BookOpenCheck size={14} />, count: data.jurnal_list.length },
    { id: 'matsama', label: terms.orientation, icon: <Users size={14} />, count: data.matsama_list.length },
    ...(data.can_view_sensitive ? [{ id: 'tppk' as Resource, label: 'TPPK', icon: <ShieldAlert size={14} />, count: data.tppk_list.length }] : []),
  ]

  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><Trophy size={22} className="text-teal-nos" /> Kesiswaan, Talenta &amp; {terms.student_organization}</span>} description={`Program kerja, prestasi, ${terms.student_organization}, layanan siswa, ${terms.orientation}, jurnal ekskul, dan TPPK.`} actions={<>
      <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>
      {data.can_manage && <><Button size="sm" variant="outline" onClick={printLaporan}><Printer size={13} /> Cetak Laporan</Button>{tab === 'proker' && <Button size="sm" variant="outline" onClick={printProker}><Printer size={13} /> Cetak Proker</Button>}{tab === 'osim' && <Button size="sm" variant="outline" onClick={printOsim}><Printer size={13} /> Cetak SK {terms.student_organization}</Button>}</>}
      {canWrite(tab) && <Button size="sm" onClick={() => openForm(tab)}><Plus size={14} /> Tambah {labels[tab]}</Button>}
    </>} />

    <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">{statCards.map(({ label, value, hint, icon: Icon, tone }) => <Card key={label} className="p-4"><div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]"><span>{label}</span><span className="rounded-lg bg-teal-500/10 p-1.5 text-teal-nos"><Icon size={15} /></span></div><div className={`mt-2 text-2xl font-extrabold tabular-nums ${tone}`}>{value}</div><div className="mt-1 text-xs text-[var(--muted)]">{hint}</div></Card>)}</div>

    <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">
      {tabs.map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon} {item.label} ({item.count})</Button>)}
      {terms.industry_internship && <Button size="sm" variant={showPkl ? 'primary' : 'outline'} onClick={() => setShowPkl((current) => !current)}><BriefcaseBusiness size={14} /> {terms.industry_internship}</Button>}
      {data.can_view_sensitive && <Button size="sm" variant={showSafety ? 'primary' : 'outline'} onClick={() => setShowSafety((current) => !current)}><ShieldAlert size={14} /> Monitor Keselamatan</Button>}
      <div className="relative ml-auto w-full sm:w-64"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input value={q} onChange={(event) => setQ(event.target.value)} placeholder="Cari data kesiswaan..." className="pl-8" /></div>
    </div>

    {showPkl && terms.industry_internship && <PklTab students={data.siswa_options} canManage={data.can_manage} />}
    {showSafety && data.can_view_sensitive && <StaffSafetyPanel />}

    {tab === 'prestasi' && <DataTable<PrestasiItem> rows={filtered.prestasi as PrestasiItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada prestasi/lomba" emptyDescription="Catatan delegasi, pembinaan, dan capaian siswa." columns={[
      { key: 'siswa', header: 'Siswa Peserta', render: (row) => <div><div className="font-bold">{row.nama_siswa || `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS: {row.nis || '-'}</div></div> },
      { key: 'lomba', header: 'Ajang & Nama Kompetisi', render: (row) => <div><div className="font-bold">{row.nama_lomba}</div><div className="text-xs text-teal-700 dark:text-teal-300">{row.ajang.replace('_', ' ')} {row.bidang ? `• ${row.bidang}` : ''}</div></div> },
      { key: 'tingkat', header: 'Tingkat & Tanggal', render: (row) => <div className="text-xs"><div className="font-semibold uppercase">{row.tingkat}</div><div className="text-[var(--muted)]">{row.tanggal}</div></div> },
      { key: 'status', header: 'Capaian / Status', render: (row) => <Badge tone={row.status === 'juara' ? 'success' : row.status === 'berangkat' ? 'info' : 'warning'}>{row.peringkat || row.status.toUpperCase()}</Badge> },
      ...actionColumns<PrestasiItem>('prestasi'),
    ]} />}

    {tab === 'osim' && <DataTable<OsimItem> rows={filtered.osim as OsimItem[]} getRowKey={(row) => row.id} emptyTitle={`Belum ada data ${terms.student_organization}`} emptyDescription="Struktur pengurus dan agenda kepemimpinan siswa." columns={[
      { key: 'jenis', header: 'Kategori', render: (row) => <Badge tone={row.jenis === 'pengurus' ? 'info' : 'warning'}>{row.jenis.toUpperCase()}</Badge> },
      { key: 'nama', header: 'Jabatan / Nama Kegiatan', render: (row) => <div><div className="font-bold">{row.nama_kegiatan || row.jabatan_sekbid}</div><div className="text-xs text-[var(--muted)]">{[row.jabatan_sekbid, row.nama_siswa ? `Siswa: ${row.nama_siswa}` : ''].filter(Boolean).join(' • ')}</div></div> },
      { key: 'tanggal', header: 'Tanggal', render: (row) => row.tanggal },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' || row.status === 'aktif' ? 'success' : 'info'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<OsimItem>('osim'),
    ]} />}

    {tab === 'layanan' && <DataTable<LayananItem> rows={filtered.layanan as LayananItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada layanan siswa" emptyDescription="Catatan PIP, beasiswa, UKS, dan mutasi siswa." columns={[
      { key: 'jenis', header: 'Jenis Layanan', render: (row) => <Badge tone={row.jenis_layanan === 'pip' || row.jenis_layanan === 'beasiswa' ? 'success' : row.jenis_layanan === 'uks' ? 'warning' : 'info'}>{labelText(row.jenis_layanan).toUpperCase()}</Badge> },
      { key: 'siswa', header: 'Nama Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa || `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS: {row.nis || '-'}</div></div> },
      { key: 'keterangan', header: 'Keterangan / Tujuan', render: (row) => <div><div className="font-semibold">{row.judul_keterangan}</div><div className="text-xs text-[var(--muted)]">{row.nominal_atau_tujuan}</div></div> },
      { key: 'status', header: 'Tanggal & Status', render: (row) => <div className="text-xs"><div>{row.tanggal}</div><div className="font-semibold text-teal-700 dark:text-teal-300">{row.tahap_atau_status || 'Tercatat'}</div></div> },
      ...actionColumns<LayananItem>('layanan'),
    ]} />}

    {tab === 'proker' && <DataTable<ProkerItem> rows={filtered.proker as ProkerItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada program kerja" emptyDescription="Program kerja Wakil Kepala Bidang Kesiswaan." columns={[
      { key: 'siklus', header: 'Siklus', render: (row) => <Badge tone="info">{row.siklus.toUpperCase()}</Badge> },
      { key: 'nama', header: 'Nama Program & Indikator', render: (row) => <div><div className="font-bold">{row.nama_program}</div><div className="text-xs text-[var(--muted)]">{row.indikator_mutu || row.bidang}</div></div> },
      { key: 'target', header: 'Target Waktu', render: (row) => row.target_waktu || '-' },
      { key: 'realisasi', header: 'Realisasi', render: (row) => <span className="font-bold tabular-nums">{row.realisasi_persen}%</span> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'berjalan' ? 'info' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<ProkerItem>('proker'),
    ]} />}

    {tab === 'jurnal' && <DataTable<JurnalItem> rows={filtered.jurnal as JurnalItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada jurnal ekskul" emptyDescription="Catatan materi dan kehadiran latihan ekstrakurikuler." columns={[
      { key: 'ekstra', header: 'Ekstrakurikuler', render: (row) => <div><div className="font-bold">{row.nama_ekstra || `Ekstra #${row.id_ekstra}`}</div><div className="text-xs text-[var(--muted)]">{row.kode_ekstra}</div></div> },
      { key: 'materi', header: 'Materi Latihan', render: (row) => <div><div className="font-semibold">{row.materi_latihan}</div><div className="text-xs text-[var(--muted)]">{row.catatan}</div></div> },
      { key: 'pembina', header: 'Pembina', render: (row) => row.pembina_nama },
      { key: 'tanggal', header: 'Tanggal', render: (row) => row.tanggal },
      { key: 'hadir', header: 'Hadir', render: (row) => row.jumlah_hadir },
      ...actionColumns<JurnalItem>('jurnal'),
    ]} />}

    {tab === 'matsama' && <DataTable<MatsamaItem> rows={filtered.matsama as MatsamaItem[]} getRowKey={(row) => row.id} emptyTitle={`Belum ada agenda ${terms.orientation}`} emptyDescription={`Agenda ${terms.orientation}.`} columns={[
      { key: 'hari', header: 'Hari & Tanggal', render: (row) => <div><Badge tone="info">Hari {row.hari_ke}</Badge><div className="mt-1 text-xs text-[var(--muted)]">{row.tanggal} • {row.waktu}</div></div> },
      { key: 'materi', header: 'Materi', render: (row) => <div><div className="font-bold">{row.materi}</div><div className="text-xs text-[var(--muted)]">{labelText(row.kategori)}</div></div> },
      { key: 'pemateri', header: 'Pemateri / Tempat', render: (row) => <div className="text-xs"><div>{row.pemateri || '-'}</div><div className="text-[var(--muted)]">{row.tempat}</div></div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<MatsamaItem>('matsama'),
    ]} />}

    {tab === 'tppk' && data.can_view_sensitive && <DataTable<TppkItem> rows={filtered.tppk as TppkItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada kasus TPPK" emptyDescription="Catatan kasus hanya tampil bagi role yang berwenang." columns={[
      { key: 'kasus', header: 'Kode & Tanggal', render: (row) => <div><div className="font-mono font-bold">{row.kode_kasus}</div><div className="text-xs text-[var(--muted)]">{row.tanggal_lapor}</div></div> },
      { key: 'kategori', header: 'Kategori', render: (row) => <Badge tone="danger">{labelText(row.kategori_kekerasan)}</Badge> },
      { key: 'siswa', header: 'Siswa Terlapor', render: (row) => <div><div className="font-bold">{row.nama_siswa || 'Tidak disebutkan'}</div><div className="text-xs text-[var(--muted)]">{row.nis || '-'}</div></div> },
      { key: 'ringkasan', header: 'Ringkasan Rahasia', render: (row) => <div className="max-w-md"><div className="flex items-start gap-1.5"><LockKeyhole size={13} className="mt-0.5 shrink-0 text-amber-600" /><span>{row.ringkasan_rahasia}</span></div><div className="mt-1 text-xs text-[var(--muted)]">{row.langkah_penanganan}</div></div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<TppkItem>('tppk'),
    ]} />}

    {activeResource && <Dialog open onClose={() => setActiveResource(null)} title={`${editId ? 'Edit' : 'Tambah'} ${labels[activeResource]}`}>
      <form onSubmit={(event) => submitForm(event, activeResource)} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        {activeResource === 'tppk' && <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-2 text-xs text-amber-700 dark:text-amber-300"><LockKeyhole size={13} className="mr-1 inline" /> Data kasus bersifat rahasia dan hanya dapat diakses role yang berwenang.</div>}
        {activeResource === 'prestasi' && <>
          <Select label="Siswa Peserta *" value={forms.prestasi.id_siswa ?? 0} onChange={(value) => setField('prestasi', 'id_siswa', Number(value))}><option value={0}>Pilih siswa</option>{data.siswa_options.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} ({item.nis})</option>)}</Select>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Ajang" value={forms.prestasi.ajang ?? ''} onChange={(value) => setField('prestasi', 'ajang', value)}>{['OMI_KSM', 'OMI_MYRES', 'OSN', 'AKSIOMA', 'POSPEDA', 'LAINNYA'].map((item) => <option key={item} value={item}>{item.replace('_', ' ')}</option>)}</Select><Select label="Status" value={forms.prestasi.status ?? ''} onChange={(value) => setField('prestasi', 'status', value)}>{['pembinaan', 'berangkat', 'juara', 'partisipasi'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Lomba *</span><Input required minLength={3} value={String(forms.prestasi.nama_lomba ?? '')} onChange={(event) => setField('prestasi', 'nama_lomba', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-semibold"><span>Bidang</span><Input value={String(forms.prestasi.bidang ?? '')} onChange={(event) => setField('prestasi', 'bidang', event.target.value)} /></label><Select label="Tingkat" value={forms.prestasi.tingkat ?? ''} onChange={(value) => setField('prestasi', 'tingkat', value)}>{['madrasah', 'kabupaten', 'provinsi', 'nasional', 'internasional'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Peringkat</span><Input value={String(forms.prestasi.peringkat ?? '')} onChange={(event) => setField('prestasi', 'peringkat', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input required type="date" value={String(forms.prestasi.tanggal ?? '')} onChange={(event) => setField('prestasi', 'tanggal', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Pembina</span><Input value={String(forms.prestasi.pembina_nama ?? '')} onChange={(event) => setField('prestasi', 'pembina_nama', event.target.value)} /></label></div>
        </>}
        {activeResource === 'osim' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori" value={forms.osim.jenis ?? ''} onChange={(value) => setField('osim', 'jenis', value)}><option value="kegiatan">Kegiatan / LDKS</option><option value="pengurus">Pengurus Sekbid</option></Select><Select label="Siswa" value={forms.osim.id_siswa ?? 0} onChange={(value) => setField('osim', 'id_siswa', Number(value))}><option value={0}>OSIM Madrasah</option>{data.siswa_options.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} ({item.nis})</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Kegiatan / Program *</span><Input required value={String(forms.osim.nama_kegiatan ?? '')} onChange={(event) => setField('osim', 'nama_kegiatan', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Jabatan Sekbid</span><Input value={String(forms.osim.jabatan_sekbid ?? '')} onChange={(event) => setField('osim', 'jabatan_sekbid', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.osim.tanggal ?? '')} onChange={(event) => setField('osim', 'tanggal', event.target.value)} /></label><Select label="Status" value={forms.osim.status ?? ''} onChange={(value) => setField('osim', 'status', value)}>{['aktif', 'terjadwal', 'berjalan', 'selesai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
        </>}
        {activeResource === 'layanan' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Jenis Layanan" value={forms.layanan.jenis_layanan ?? ''} onChange={(value) => setField('layanan', 'jenis_layanan', value)}>{['pip', 'beasiswa', 'uks', 'mutasi_masuk', 'mutasi_keluar'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Siswa *" value={forms.layanan.id_siswa ?? 0} onChange={(value) => setField('layanan', 'id_siswa', Number(value))}><option value={0}>Pilih siswa</option>{data.siswa_options.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} ({item.nis})</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Judul / Keterangan *</span><Input required minLength={3} value={String(forms.layanan.judul_keterangan ?? '')} onChange={(event) => setField('layanan', 'judul_keterangan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Nominal / Tujuan</span><Input value={String(forms.layanan.nominal_atau_tujuan ?? '')} onChange={(event) => setField('layanan', 'nominal_atau_tujuan', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Nomor Surat</span><Input value={String(forms.layanan.nomor_surat ?? '')} onChange={(event) => setField('layanan', 'nomor_surat', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.layanan.tanggal ?? '')} onChange={(event) => setField('layanan', 'tanggal', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Tahap / Status</span><Input value={String(forms.layanan.tahap_atau_status ?? '')} onChange={(event) => setField('layanan', 'tahap_atau_status', event.target.value)} /></label></div>
        </>}
        {activeResource === 'proker' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Program *</span><Input required minLength={3} value={String(forms.proker.nama_program ?? '')} onChange={(event) => setField('proker', 'nama_program', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><Select label="Siklus" value={forms.proker.siklus ?? ''} onChange={(value) => setField('proker', 'siklus', value)}>{['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Status" value={forms.proker.status ?? ''} onChange={(value) => setField('proker', 'status', value)}>{['belum', 'berjalan', 'selesai', 'tertunda'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Realisasi (%)</span><Input type="number" min={0} max={100} value={Number(forms.proker.realisasi_persen ?? 0)} onChange={(event) => setField('proker', 'realisasi_persen', Number(event.target.value))} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Bidang</span><Input value={String(forms.proker.bidang ?? '')} onChange={(event) => setField('proker', 'bidang', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Target Waktu</span><Input value={String(forms.proker.target_waktu ?? '')} onChange={(event) => setField('proker', 'target_waktu', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Indikator Mutu</span><Textarea rows={2} value={String(forms.proker.indikator_mutu ?? '')} onChange={(event) => setField('proker', 'indikator_mutu', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Tujuan</span><Textarea rows={2} value={String(forms.proker.tujuan ?? '')} onChange={(event) => setField('proker', 'tujuan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Regulasi Acuan</span><Input value={String(forms.proker.regulasi_acuan ?? '')} onChange={(event) => setField('proker', 'regulasi_acuan', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>PIC</span><Input value={String(forms.proker.pic_nama ?? '')} onChange={(event) => setField('proker', 'pic_nama', event.target.value)} /></label></div>
        </>}
        {activeResource === 'jurnal' && <>
          <Select label="Ekstrakurikuler *" value={forms.jurnal.id_ekstra ?? 0} onChange={(value) => setField('jurnal', 'id_ekstra', Number(value))}><option value={0}>Pilih ekskul</option>{data.ekstra_options.map((item) => <option key={item.id_ekstra} value={item.id_ekstra}>{item.nama_ekstra} ({item.kode_ekstra})</option>)}</Select>
          <label className="space-y-1 text-xs font-semibold"><span>Materi Latihan *</span><Input required minLength={3} value={String(forms.jurnal.materi_latihan ?? '')} onChange={(event) => setField('jurnal', 'materi_latihan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-semibold"><span>Pembina</span><Input value={String(forms.jurnal.pembina_nama ?? '')} onChange={(event) => setField('jurnal', 'pembina_nama', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.jurnal.tanggal ?? '')} onChange={(event) => setField('jurnal', 'tanggal', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Jumlah Hadir</span><Input type="number" min={0} value={Number(forms.jurnal.jumlah_hadir ?? 0)} onChange={(event) => setField('jurnal', 'jumlah_hadir', Number(event.target.value))} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Catatan</span><Textarea rows={2} value={String(forms.jurnal.catatan ?? '')} onChange={(event) => setField('jurnal', 'catatan', event.target.value)} /></label>
        </>}
        {activeResource === 'matsama' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Materi *</span><Input required minLength={3} value={String(forms.matsama.materi ?? '')} onChange={(event) => setField('matsama', 'materi', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><Select label="Hari Ke" value={forms.matsama.hari_ke ?? 1} onChange={(value) => setField('matsama', 'hari_ke', Number(value))}>{[1, 2, 3, 4, 5, 6, 7].map((item) => <option key={item} value={item}>Hari {item}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.matsama.tanggal ?? '')} onChange={(event) => setField('matsama', 'tanggal', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Waktu</span><Input value={String(forms.matsama.waktu ?? '')} onChange={(event) => setField('matsama', 'waktu', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori" value={forms.matsama.kategori ?? ''} onChange={(value) => setField('matsama', 'kategori', value)}>{['moderasi_beragama', 'budaya_madrasah', 'anti_kekerasan', 'kurikulum_kbc', 'osim_ekskul', 'ibadah_karakter'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Status" value={forms.matsama.status ?? ''} onChange={(value) => setField('matsama', 'status', value)}><option value="terjadwal">Terjadwal</option><option value="selesai">Selesai</option></Select></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Pemateri</span><Input value={String(forms.matsama.pemateri ?? '')} onChange={(event) => setField('matsama', 'pemateri', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Tempat</span><Input value={String(forms.matsama.tempat ?? '')} onChange={(event) => setField('matsama', 'tempat', event.target.value)} /></label></div>
        </>}
        {activeResource === 'tppk' && <>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Kode Kasus</span><Input value={String(forms.tppk.kode_kasus ?? '')} onChange={(event) => setField('tppk', 'kode_kasus', event.target.value)} placeholder="Otomatis jika kosong" /></label><label className="space-y-1 text-xs font-semibold"><span>Tanggal Lapor</span><Input type="date" value={String(forms.tppk.tanggal_lapor ?? '')} onChange={(event) => setField('tppk', 'tanggal_lapor', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori Kekerasan" value={forms.tppk.kategori_kekerasan ?? ''} onChange={(value) => setField('tppk', 'kategori_kekerasan', value)}>{['perundungan', 'fisik', 'verbal', 'digital', 'seksual', 'intoleransi'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Siswa Terlapor" value={forms.tppk.id_siswa_terlapor ?? 0} onChange={(value) => setField('tppk', 'id_siswa_terlapor', Number(value))}><option value={0}>Tidak disebutkan</option>{data.siswa_options.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} ({item.nis})</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Ringkasan Rahasia *</span><Textarea required minLength={5} rows={3} value={String(forms.tppk.ringkasan_rahasia ?? '')} onChange={(event) => setField('tppk', 'ringkasan_rahasia', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Langkah Penanganan</span><Textarea rows={3} value={String(forms.tppk.langkah_penanganan ?? '')} onChange={(event) => setField('tppk', 'langkah_penanganan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Status" value={forms.tppk.status ?? ''} onChange={(value) => setField('tppk', 'status', value)}>{['investigasi', 'pendampingan', 'selesai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Ditangani Oleh</span><Input value={String(forms.tppk.ditangani_oleh ?? '')} onChange={(event) => setField('tppk', 'ditangani_oleh', event.target.value)} /></label></div>
        </>}
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setActiveResource(null)}>Batal</Button><Button type="submit" disabled={saveMut.isPending}>{saveMut.isPending ? 'Menyimpan…' : 'Simpan Data'}</Button></div>
      </form>
    </Dialog>}

    <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => deleteTarget && deleteMut.mutate(deleteTarget)} title="Hapus Data Kesiswaan?" description={`Data "${deleteTarget?.label ?? ''}" akan dihapus permanen.`} confirmLabel="Hapus" loading={deleteMut.isPending} />
  </div>
}
