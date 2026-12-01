import { useMemo, useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, CalendarClock, ClipboardCheck, PackagePlus, Pencil, Plus, Printer, RefreshCw, Search, Trash2, Wallet, Wrench } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import { formatRupiah } from '../../lib/utils'
import { Badge, Button, Card, Dialog, Input, PageHeader, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'

type Resource = 'inventaris' | 'pemeliharaan' | 'proker' | 'peminjaman' | 'usulan'
type FormValues = Record<string, string | number | null>
type Row = { id: number; [key: string]: string | number | null }
interface InventarisItem extends Row { kode_barang: string; nama_barang: string; kategori: string; lokasi_ruang: string; jumlah: number; satuan: string; tahun_perolehan: number; sumber_dana: string; nilai_perolehan: number; kondisi: string; keterangan: string }
interface PemeliharaanItem extends Row { jenis: string; tanggal_lapor: string; pelapor: string; uraian: string; biaya: number; status: string; kode_barang: string | null; nama_barang: string | null; lokasi_ruang: string | null }
interface ProkerItem extends Row { siklus: string; bidang: string; nama_program: string; indikator_mutu: string; target_waktu: string; pic_nama: string; status: string; realisasi_persen: number }
interface PeminjamanItem extends Row { id_tp: number; id_inventaris: number | null; nama_fasilitas: string; peminjam_nama: string; keperluan: string; tanggal_pinjam: string; tanggal_kembali: string | null; jumlah: number; status: string; catatan: string }
interface UsulanItem extends Row { id_tp: number; jenis: string; nomor_dokumen: string | null; tanggal: string; nama_item: string; spesifikasi_alasan: string; jumlah: number; estimasi_nilai: number; prioritas: string; status: string }
interface SarprasOverview {
  stats: { inv_total: number; inv_baik: number; inv_ringan: number; inv_berat: number; inv_nilai: number; maint_total: number; maint_selesai: number; pinjam_aktif: number; pinjam_total: number; usulan_pengadaan: number; usulan_hapus: number }
  proker_stats: { total: number; selesai: number; avg_persen: number }
  proker_list: ProkerItem[]; inventaris_list: InventarisItem[]; pemeliharaan_list: PemeliharaanItem[]
  peminjaman_list: PeminjamanItem[]; usulan_list: UsulanItem[]; can_manage: boolean
}

const resourceLabels: Record<Resource, string> = { inventaris: 'Inventaris', pemeliharaan: 'Pemeliharaan', proker: 'Program Kerja', peminjaman: 'Peminjaman Fasilitas', usulan: 'Usulan Sarpras' }
const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm'
const labelText = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
const kondisiTone: Record<string, 'success' | 'warning' | 'danger'> = { baik: 'success', rusak_ringan: 'warning', rusak_berat: 'danger' }
const numericFields = new Set(['id_inventaris', 'jumlah', 'nilai_perolehan', 'biaya', 'realisasi_persen', 'estimasi_nilai', 'urutan'])

function today() {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}
function defaultForms(): Record<Resource, FormValues> {
  return {
    inventaris: { kode_barang: '', nama_barang: '', kategori: 'elektronik_it', lokasi_ruang: 'Ruang Guru', jumlah: 1, satuan: 'Unit', nilai_perolehan: 0, kondisi: 'baik', tahun_perolehan: new Date().getFullYear(), sumber_dana: 'BOS Madrasah', keterangan: '' },
    pemeliharaan: { id_inventaris: 0, jenis: 'perbaikan', tanggal_lapor: today(), pelapor: '', uraian: '', biaya: 0, status: 'dilaporkan', catatan_penyelesaian: '' },
    proker: { nama_program: '', siklus: 'semester', bidang: 'Sarana Prasarana', indikator_mutu: '', target_waktu: '', pic_nama: '', status: 'berjalan', realisasi_persen: 25, urutan: 1 },
    peminjaman: { id_inventaris: 0, nama_fasilitas: '', peminjam_nama: '', keperluan: '', tanggal_pinjam: today(), tanggal_kembali: today(), jumlah: 1, status: 'diajukan', catatan: '' },
    usulan: { jenis: 'pengadaan', nomor_dokumen: '', tanggal: today(), nama_item: '', spesifikasi_alasan: '', jumlah: 1, estimasi_nilai: 0, prioritas: 'sedang', status: 'diusulkan' },
  }
}
function Select({ label, value, onChange, children }: { label: string; value: string | number; onChange: (value: string) => void; children: ReactNode }) {
  return <label className="space-y-1 text-xs font-semibold"><span>{label}</span><select className={inputClass} value={value} onChange={(event) => onChange(event.target.value)}>{children}</select></label>
}

export default function SarprasPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [tab, setTab] = useState<Resource>('inventaris')
  const [q, setQ] = useState('')
  const [activeResource, setActiveResource] = useState<Resource | null>(null)
  const [editId, setEditId] = useState(0)
  const [forms, setForms] = useState(defaultForms)
  const [deleteTarget, setDeleteTarget] = useState<{ resource: Resource; id: number; label: string } | null>(null)

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({ queryKey: ['sarpras-overview'], queryFn: async () => (await apiFetch<SarprasOverview>('/sarpras/overview')).data })
  const refresh = (message: string) => { toast(message, 'success'); qc.invalidateQueries({ queryKey: ['sarpras-overview'] }) }
  const saveMut = useMutation({
    mutationFn: ({ resource, id, payload }: { resource: Resource; id: number; payload: FormValues }) => apiFetch(`/sarpras/${resource}/save`, { method: 'POST', body: { ...payload, id } }),
    onSuccess: (res) => { refresh(res.message); setActiveResource(null); setEditId(0) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const deleteMut = useMutation({
    mutationFn: ({ resource, id }: { resource: Resource; id: number }) => apiFetch(`/sarpras/${resource}/delete`, { method: 'POST', body: { id } }),
    onSuccess: (res) => { refresh(res.message); setDeleteTarget(null) },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  async function printKir() {
    try {
      const { data: result } = await apiFetch<{ items: InventarisItem[] }>('/sarpras/print/kir')
      if (!printTables('Kartu Inventaris Ruangan (KIR)', [{
        headers: ['Kode', 'Barang', 'Kategori', 'Lokasi', 'Jumlah', 'Tahun', 'Sumber Dana', 'Nilai', 'Kondisi'],
        rows: result.items.map((row) => [row.kode_barang, row.nama_barang, row.kategori, row.lokasi_ruang, `${row.jumlah} ${row.satuan}`, row.tahun_perolehan, row.sumber_dana, row.nilai_perolehan, row.kondisi]),
      }])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  async function printBaHapus(id: number) {
    try {
      const { data: result } = await apiFetch<{ item: UsulanItem }>(`/sarpras/print/ba-hapus?id=${id}`)
      const row = result.item
      if (!printTables('Berita Acara Penghapusan Aset', [{
        headers: ['Data', 'Keterangan'],
        rows: [['Nomor dokumen', row.nomor_dokumen], ['Tanggal', row.tanggal], ['Nama aset', row.nama_item], ['Jumlah', row.jumlah], ['Alasan / spesifikasi', row.spesifikasi_alasan], ['Estimasi nilai', row.estimasi_nilai], ['Status', row.status]],
      }])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  async function printLaporan() {
    try {
      const { data: result } = await apiFetch<{ stats: Record<string, number>; proker_stats: { total: number; selesai: number; avg_persen: number }; inventaris: InventarisItem[]; usulan: UsulanItem[] }>('/sarpras/print/laporan')
      if (!printTables('Laporan Sarana dan Prasarana', [
        { title: 'Ringkasan', headers: ['Indikator', 'Jumlah'], rows: [...Object.entries(result.stats), ['Jumlah program kerja', result.proker_stats.total], ['Program kerja selesai', result.proker_stats.selesai], ['Rata-rata realisasi', `${result.proker_stats.avg_persen}%`]] },
        { title: 'Inventaris', headers: ['Kode', 'Barang', 'Lokasi', 'Jumlah', 'Kondisi', 'Nilai'], rows: result.inventaris.map((row) => [row.kode_barang, row.nama_barang, row.lokasi_ruang, row.jumlah, row.kondisi, row.nilai_perolehan]) },
        { title: 'Usulan Pengadaan / Penghapusan', headers: ['Jenis', 'Item', 'Jumlah', 'Tanggal', 'Status'], rows: result.usulan.map((row) => [row.jenis, row.nama_item, row.jumlah, row.tanggal, row.status]) },
      ])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  const term = q.trim().toLowerCase()
  const filtered = useMemo(() => {
    if (!data) return {} as Record<Resource, Row[]>
    const matches = (values: Array<string | number | null>) => !term || values.join(' ').toLowerCase().includes(term)
    return {
      inventaris: data.inventaris_list.filter((row) => matches([row.kode_barang, row.nama_barang, row.lokasi_ruang, row.kategori])),
      pemeliharaan: data.pemeliharaan_list.filter((row) => matches([row.uraian, row.pelapor, row.nama_barang])),
      proker: data.proker_list.filter((row) => matches([row.nama_program, row.indikator_mutu, row.pic_nama])),
      peminjaman: data.peminjaman_list.filter((row) => matches([row.nama_fasilitas, row.peminjam_nama, row.keperluan, row.status])),
      usulan: data.usulan_list.filter((row) => matches([row.nama_item, row.jenis, row.nomor_dokumen, row.status])),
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
  if (isError || !data) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-rose-600">Gagal memuat data Sarana & Prasarana</div><p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p><Button onClick={() => refetch()}>Coba Lagi</Button></Card>

  const canDelete = (_resource: Resource) => true
  const actions = (resource: Resource, row: Row, title: string) => data.can_manage ? <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => openForm(resource, row)}><Pencil size={13} /> Edit</Button>{canDelete(resource) && <Button size="sm" variant="danger" onClick={() => setDeleteTarget({ resource, id: row.id, label: title })}><Trash2 size={13} /> Hapus</Button>}</div> : null
  function actionColumns<T extends Row>(resource: Resource): Array<DataTableColumn<T>> {
    if (!data?.can_manage) return []
    return [{ key: 'aksi', header: 'Aksi', render: (row: T) => actions(resource, row, String(row.nama_barang ?? row.nama_program ?? row.nama_fasilitas ?? row.nama_item ?? row.id)) }]
  }
  const statCards = [
    { label: 'Total Aset Inventaris', value: data.stats.inv_total.toLocaleString('id-ID'), hint: `${data.stats.inv_baik} baik • ${data.stats.inv_ringan + data.stats.inv_berat} perlu perbaikan`, icon: Building2, tone: 'text-slate-900 dark:text-white' },
    { label: 'Nilai Perolehan Aset', value: formatRupiah(data.stats.inv_nilai), hint: 'Akumulasi buku induk inventaris BMN', icon: Wallet, tone: 'text-teal-nos' },
    { label: 'Pemeliharaan & 7K', value: data.stats.maint_total.toLocaleString('id-ID'), hint: `${data.stats.maint_selesai} tiket selesai ditangani`, icon: Wrench, tone: 'text-sky-600 dark:text-sky-400' },
    { label: 'Peminjaman Aktif', value: data.stats.pinjam_aktif.toLocaleString('id-ID'), hint: `${data.stats.usulan_pengadaan} usulan pengadaan • ${data.stats.usulan_hapus} penghapusan`, icon: CalendarClock, tone: 'text-amber-600 dark:text-amber-400' },
  ]
  const tabs: Array<{ id: Resource; label: string; icon: ReactNode; count: number }> = [
    { id: 'inventaris', label: 'Inventaris KIR', icon: <Building2 size={14} />, count: data.inventaris_list.length },
    { id: 'pemeliharaan', label: 'Pemeliharaan & 7K', icon: <Wrench size={14} />, count: data.pemeliharaan_list.length },
    { id: 'peminjaman', label: 'Peminjaman Fasilitas', icon: <CalendarClock size={14} />, count: data.peminjaman_list.length },
    { id: 'usulan', label: 'Pengadaan / Penghapusan', icon: <PackagePlus size={14} />, count: data.usulan_list.length },
    { id: 'proker', label: 'Program Kerja', icon: <ClipboardCheck size={14} />, count: data.proker_list.length },
  ]

  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><Building2 size={22} className="text-teal-nos" /> Sarana & Prasarana</span>} description="Inventaris KIR/BMN, pemeliharaan 7K, peminjaman fasilitas, pengadaan, dan penghapusan aset." actions={<>
      <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>
      <Button size="sm" variant="outline" onClick={printKir}><Printer size={13} /> Cetak KIR</Button>
      <Button size="sm" variant="outline" onClick={printLaporan}><Printer size={13} /> Cetak Laporan</Button>
      {data.can_manage && <Button size="sm" onClick={() => openForm(tab)}><Plus size={14} /> Tambah {resourceLabels[tab]}</Button>}
    </>} />
    <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">{statCards.map(({ label, value, hint, icon: Icon, tone }) => <Card key={label} className="p-4"><div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]"><span>{label}</span><span className="rounded-lg bg-teal-500/10 p-1.5 text-teal-nos"><Icon size={15} /></span></div><div className={`mt-2 text-2xl font-extrabold tabular-nums ${tone}`}>{value}</div><div className="mt-1 text-xs text-[var(--muted)]">{hint}</div></Card>)}</div>
    <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">{tabs.map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon} {item.label} ({item.count})</Button>)}<div className="relative ml-auto w-full sm:w-64"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input value={q} onChange={(event) => setQ(event.target.value)} placeholder="Cari data sarpras..." className="pl-8" /></div></div>

    {tab === 'inventaris' && <DataTable<InventarisItem> rows={filtered.inventaris as InventarisItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada inventaris" emptyDescription="Aset fasilitas madrasah akan tampil di sini." columns={[
      { key: 'kode', header: 'Kode', render: (row) => <span className="font-mono text-xs font-semibold text-teal-700 dark:text-teal-300">{row.kode_barang}</span> },
      { key: 'nama', header: 'Nama Barang & Kategori', render: (row) => <div><div className="font-bold">{row.nama_barang}</div><div className="text-xs text-[var(--muted)]">{labelText(row.kategori)} • {row.sumber_dana} ({row.tahun_perolehan})</div></div> },
      { key: 'lokasi', header: 'Lokasi', render: (row) => row.lokasi_ruang },
      { key: 'jumlah', header: 'Jumlah', render: (row) => `${row.jumlah} ${row.satuan}` },
      { key: 'nilai', header: 'Nilai Perolehan', render: (row) => formatRupiah(Number(row.nilai_perolehan || 0)) },
      { key: 'kondisi', header: 'Kondisi', render: (row) => <Badge tone={kondisiTone[row.kondisi] || 'neutral'}>{labelText(row.kondisi).toUpperCase()}</Badge> },
      ...actionColumns<InventarisItem>('inventaris'),
    ]} />}
    {tab === 'pemeliharaan' && <DataTable<PemeliharaanItem> rows={filtered.pemeliharaan as PemeliharaanItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada tiket pemeliharaan" emptyDescription="Laporan kerusakan dan inspeksi 7K akan tampil di sini." columns={[
      { key: 'tanggal', header: 'Tanggal & Jenis', render: (row) => <div className="text-xs"><div className="font-semibold">{row.tanggal_lapor}</div><div className="text-[var(--muted)]">{labelText(row.jenis)}</div></div> },
      { key: 'uraian', header: 'Uraian', render: (row) => <div><div className="font-bold">{row.uraian}</div>{row.nama_barang && <div className="text-xs text-[var(--muted)]">Aset: {row.nama_barang} ({row.lokasi_ruang})</div>}</div> },
      { key: 'pelapor', header: 'Pelapor', render: (row) => row.pelapor || 'Tim Sarpras' },
      { key: 'biaya', header: 'Biaya', render: (row) => formatRupiah(Number(row.biaya || 0)) },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'diproses' ? 'info' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<PemeliharaanItem>('pemeliharaan'),
    ]} />}
    {tab === 'peminjaman' && <DataTable<PeminjamanItem> rows={filtered.peminjaman as PeminjamanItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada peminjaman fasilitas" emptyDescription="Booking ruang, lab, aula, dan alat pembelajaran." columns={[
      { key: 'tanggal', header: 'Tanggal', render: (row) => <div className="text-xs"><div className="font-semibold">{row.tanggal_pinjam}</div><div className="text-[var(--muted)]">s.d. {row.tanggal_kembali || '-'}</div></div> },
      { key: 'fasilitas', header: 'Fasilitas & Keperluan', render: (row) => <div><div className="font-bold">{row.nama_fasilitas}</div><div className="text-xs text-[var(--muted)]">{row.keperluan}</div></div> },
      { key: 'peminjam', header: 'Peminjam', render: (row) => <div><div className="font-semibold">{row.peminjam_nama}</div><div className="text-xs text-[var(--muted)]">Jumlah: {row.jumlah}</div></div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'dikembalikan' ? 'success' : row.status === 'dipinjam' ? 'info' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<PeminjamanItem>('peminjaman'),
    ]} />}
    {tab === 'usulan' && <DataTable<UsulanItem> rows={filtered.usulan as UsulanItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada usulan sarpras" emptyDescription="Usulan pengadaan RKAM dan penghapusan aset." columns={[
      { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone={row.jenis === 'penghapusan' ? 'danger' : 'info'}>{labelText(row.jenis).toUpperCase()}</Badge> },
      { key: 'item', header: 'Item & Spesifikasi', render: (row) => <div><div className="font-bold">{row.nama_item}</div><div className="text-xs text-[var(--muted)]">{row.spesifikasi_alasan}</div></div> },
      { key: 'dokumen', header: 'Dokumen / Tanggal', render: (row) => <div className="text-xs"><div className="font-mono">{row.nomor_dokumen || '-'}</div><div className="text-[var(--muted)]">{row.tanggal}</div></div> },
      { key: 'nilai', header: 'Jumlah / Estimasi', render: (row) => <div><div>{row.jumlah} unit</div><div className="text-xs text-[var(--muted)]">{formatRupiah(Number(row.estimasi_nilai || 0))}</div></div> },
      { key: 'status', header: 'Prioritas / Status', render: (row) => <div><Badge tone={row.prioritas === 'tinggi' ? 'danger' : row.prioritas === 'sedang' ? 'warning' : 'neutral'}>{row.prioritas.toUpperCase()}</Badge><div className="mt-1 text-xs text-[var(--muted)]">{row.status.toUpperCase()}</div></div> },
      ...(data.can_manage ? [{ key: 'cetak_ba', header: 'Cetak', render: (row: UsulanItem) => row.jenis === 'penghapusan' ? <Button size="sm" variant="outline" onClick={() => printBaHapus(row.id)}><Printer size={13} /> BA Hapus</Button> : null }] : []),
      ...actionColumns<UsulanItem>('usulan'),
    ]} />}
    {tab === 'proker' && <DataTable<ProkerItem> rows={filtered.proker as ProkerItem[]} getRowKey={(row) => row.id} emptyTitle="Belum ada program kerja sarpras" emptyDescription="Program kerja dan RKAM Wakil Kepala Sarpras." columns={[
      { key: 'siklus', header: 'Siklus', render: (row) => <Badge tone="info">{row.siklus.toUpperCase()}</Badge> },
      { key: 'nama', header: 'Nama Program & Indikator', render: (row) => <div><div className="font-bold">{row.nama_program}</div><div className="text-xs text-[var(--muted)]">{row.indikator_mutu || row.bidang}</div></div> },
      { key: 'target', header: 'Target', render: (row) => row.target_waktu || '-' },
      { key: 'realisasi', header: 'Realisasi', render: (row) => `${row.realisasi_persen}%` },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'berjalan' ? 'info' : 'warning'}>{row.status.toUpperCase()}</Badge> },
      ...actionColumns<ProkerItem>('proker'),
    ]} />}

    {activeResource && <Dialog open onClose={() => setActiveResource(null)} title={`${editId ? 'Edit' : 'Tambah'} ${resourceLabels[activeResource]}`}>
      <form onSubmit={(event) => submitForm(event, activeResource)} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        {activeResource === 'inventaris' && <>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Nama Barang *</span><Input required minLength={2} value={String(forms.inventaris.nama_barang ?? '')} onChange={(event) => setField('inventaris', 'nama_barang', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Kode Barang</span><Input value={String(forms.inventaris.kode_barang ?? '')} onChange={(event) => setField('inventaris', 'kode_barang', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Kategori" value={forms.inventaris.kategori ?? ''} onChange={(value) => setField('inventaris', 'kategori', value)}>{['elektronik_it', 'mebel', 'ruang_bangunan', 'lab_peraga', 'buku_perpus', 'habis_pakai'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Lokasi Ruang</span><Input value={String(forms.inventaris.lokasi_ruang ?? '')} onChange={(event) => setField('inventaris', 'lokasi_ruang', event.target.value)} /></label></div>
          <div className="grid gap-3 sm:grid-cols-4"><label className="space-y-1 text-xs font-semibold"><span>Jumlah</span><Input type="number" min={1} value={Number(forms.inventaris.jumlah ?? 1)} onChange={(event) => setField('inventaris', 'jumlah', Number(event.target.value))} /></label><label className="space-y-1 text-xs font-semibold"><span>Satuan</span><Input value={String(forms.inventaris.satuan ?? '')} onChange={(event) => setField('inventaris', 'satuan', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Nilai (Rp)</span><Input type="number" min={0} value={Number(forms.inventaris.nilai_perolehan ?? 0)} onChange={(event) => setField('inventaris', 'nilai_perolehan', Number(event.target.value))} /></label><Select label="Kondisi" value={forms.inventaris.kondisi ?? ''} onChange={(value) => setField('inventaris', 'kondisi', value)}><option value="baik">Baik</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option></Select></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tahun Perolehan</span><Input type="number" value={Number(forms.inventaris.tahun_perolehan ?? new Date().getFullYear())} onChange={(event) => setField('inventaris', 'tahun_perolehan', Number(event.target.value))} /></label><label className="space-y-1 text-xs font-semibold"><span>Sumber Dana</span><Input value={String(forms.inventaris.sumber_dana ?? '')} onChange={(event) => setField('inventaris', 'sumber_dana', event.target.value)} /></label></div>
        </>}
        {activeResource === 'pemeliharaan' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Jenis" value={forms.pemeliharaan.jenis ?? ''} onChange={(value) => setField('pemeliharaan', 'jenis', value)}><option value="perbaikan">Perbaikan</option><option value="perawatan_berkala">Perawatan Berkala</option><option value="inspeksi_7k">Inspeksi 7K</option></Select><Select label="Aset" value={forms.pemeliharaan.id_inventaris ?? 0} onChange={(value) => setField('pemeliharaan', 'id_inventaris', Number(value))}><option value={0}>Tanpa aset tertentu</option>{data.inventaris_list.map((item) => <option key={item.id} value={item.id}>{item.nama_barang}</option>)}</Select></div>
          <label className="space-y-1 text-xs font-semibold"><span>Uraian *</span><Textarea required minLength={3} rows={3} value={String(forms.pemeliharaan.uraian ?? '')} onChange={(event) => setField('pemeliharaan', 'uraian', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-semibold"><span>Pelapor</span><Input value={String(forms.pemeliharaan.pelapor ?? '')} onChange={(event) => setField('pemeliharaan', 'pelapor', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Biaya (Rp)</span><Input type="number" min={0} value={Number(forms.pemeliharaan.biaya ?? 0)} onChange={(event) => setField('pemeliharaan', 'biaya', Number(event.target.value))} /></label><Select label="Status" value={forms.pemeliharaan.status ?? ''} onChange={(value) => setField('pemeliharaan', 'status', value)}><option value="dilaporkan">Dilaporkan</option><option value="diproses">Diproses</option><option value="selesai">Selesai</option></Select></div>
        </>}
        {activeResource === 'proker' && <>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Program *</span><Input required minLength={3} value={String(forms.proker.nama_program ?? '')} onChange={(event) => setField('proker', 'nama_program', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-3"><Select label="Siklus" value={forms.proker.siklus ?? ''} onChange={(value) => setField('proker', 'siklus', value)}>{['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><Select label="Status" value={forms.proker.status ?? ''} onChange={(value) => setField('proker', 'status', value)}>{['belum', 'berjalan', 'selesai', 'tertunda'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Realisasi (%)</span><Input type="number" min={0} max={100} value={Number(forms.proker.realisasi_persen ?? 0)} onChange={(event) => setField('proker', 'realisasi_persen', Number(event.target.value))} /></label></div>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Bidang</span><Input value={String(forms.proker.bidang ?? '')} onChange={(event) => setField('proker', 'bidang', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Target Waktu</span><Input value={String(forms.proker.target_waktu ?? '')} onChange={(event) => setField('proker', 'target_waktu', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Indikator Mutu</span><Textarea rows={2} value={String(forms.proker.indikator_mutu ?? '')} onChange={(event) => setField('proker', 'indikator_mutu', event.target.value)} /></label>
        </>}
        {activeResource === 'peminjaman' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Aset Terkait" value={forms.peminjaman.id_inventaris ?? 0} onChange={(value) => setField('peminjaman', 'id_inventaris', Number(value))}><option value={0}>Fasilitas / ruang umum</option>{data.inventaris_list.map((item) => <option key={item.id} value={item.id}>{item.nama_barang}</option>)}</Select><label className="space-y-1 text-xs font-semibold"><span>Nama Fasilitas *</span><Input required minLength={2} value={String(forms.peminjaman.nama_fasilitas ?? '')} onChange={(event) => setField('peminjaman', 'nama_fasilitas', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Peminjam *</span><Input required minLength={2} value={String(forms.peminjaman.peminjam_nama ?? '')} onChange={(event) => setField('peminjaman', 'peminjam_nama', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Keperluan *</span><Textarea required minLength={3} rows={2} value={String(forms.peminjaman.keperluan ?? '')} onChange={(event) => setField('peminjaman', 'keperluan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-4"><label className="space-y-1 text-xs font-semibold"><span>Tgl Pinjam</span><Input type="date" value={String(forms.peminjaman.tanggal_pinjam ?? '')} onChange={(event) => setField('peminjaman', 'tanggal_pinjam', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Tgl Kembali</span><Input type="date" value={String(forms.peminjaman.tanggal_kembali ?? '')} onChange={(event) => setField('peminjaman', 'tanggal_kembali', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Jumlah</span><Input type="number" min={1} value={Number(forms.peminjaman.jumlah ?? 1)} onChange={(event) => setField('peminjaman', 'jumlah', Number(event.target.value))} /></label><Select label="Status" value={forms.peminjaman.status ?? ''} onChange={(value) => setField('peminjaman', 'status', value)}><option value="diajukan">Diajukan</option><option value="dipinjam">Dipinjam</option><option value="dikembalikan">Dikembalikan</option></Select></div>
        </>}
        {activeResource === 'usulan' && <>
          <div className="grid gap-3 sm:grid-cols-2"><Select label="Jenis Usulan" value={forms.usulan.jenis ?? ''} onChange={(value) => setField('usulan', 'jenis', value)}><option value="pengadaan">Pengadaan</option><option value="penghapusan">Penghapusan Aset</option></Select><label className="space-y-1 text-xs font-semibold"><span>Nomor Dokumen</span><Input value={String(forms.usulan.nomor_dokumen ?? '')} onChange={(event) => setField('usulan', 'nomor_dokumen', event.target.value)} /></label></div>
          <label className="space-y-1 text-xs font-semibold"><span>Nama Item *</span><Input required minLength={2} value={String(forms.usulan.nama_item ?? '')} onChange={(event) => setField('usulan', 'nama_item', event.target.value)} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Spesifikasi / Alasan Penghapusan</span><Textarea rows={3} value={String(forms.usulan.spesifikasi_alasan ?? '')} onChange={(event) => setField('usulan', 'spesifikasi_alasan', event.target.value)} /></label>
          <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Tanggal</span><Input type="date" value={String(forms.usulan.tanggal ?? '')} onChange={(event) => setField('usulan', 'tanggal', event.target.value)} /></label><label className="space-y-1 text-xs font-semibold"><span>Estimasi Nilai (Rp)</span><Input type="number" min={0} value={Number(forms.usulan.estimasi_nilai ?? 0)} onChange={(event) => setField('usulan', 'estimasi_nilai', Number(event.target.value))} /></label></div>
          <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-semibold"><span>Jumlah</span><Input type="number" min={1} value={Number(forms.usulan.jumlah ?? 1)} onChange={(event) => setField('usulan', 'jumlah', Number(event.target.value))} /></label><Select label="Prioritas" value={forms.usulan.prioritas ?? ''} onChange={(value) => setField('usulan', 'prioritas', value)}><option value="tinggi">Tinggi</option><option value="sedang">Sedang</option><option value="rendah">Rendah</option></Select><Select label="Status" value={forms.usulan.status ?? ''} onChange={(value) => setField('usulan', 'status', value)}>{['diusulkan', 'disetujui', 'terealisasi', 'ditolak'].map((item) => <option key={item} value={item}>{labelText(item)}</option>)}</Select></div>
        </>}
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setActiveResource(null)}>Batal</Button><Button type="submit" disabled={saveMut.isPending}>{saveMut.isPending ? 'Menyimpan…' : 'Simpan Data'}</Button></div>
      </form>
    </Dialog>}
    <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => deleteTarget && deleteMut.mutate(deleteTarget)} title="Hapus Data Sarpras?" description={`Data "${deleteTarget?.label ?? ''}" akan dihapus permanen.`} confirmLabel="Hapus" loading={deleteMut.isPending} />
  </div>
}
