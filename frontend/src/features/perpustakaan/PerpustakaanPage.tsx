import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { BellRing, BookMarked, BookOpenCheck, Pencil, Plus, RefreshCw, RotateCcw, Search, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable, Pagination } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import ModuleHub from '../../components/ui/ModuleHub'

interface BukuItem {
  id: number; judul: string; pengarang: string; penerbit: string; tahun_terbit: number
  isbn: string; barcode_buku: string; kategori: string; lokasi_rak: string
  format_buku: 'fisik' | 'digital' | 'hybrid'; stok_total: number; stok_tersedia: number
  file_gdrive_url: string | null; cover_gdrive_url: string | null; sinopsis: string | null
  sumber_karya: string; is_active: number
}
interface SirkulasiItem {
  id: number; kode_transaksi: string; id_buku: number; id_siswa: number
  tanggal_pinjam: string; batas_kembali: string; tanggal_kembali: string | null
  kondisi_kembali: 'baik' | 'rusak_ringan' | 'rusak_berat' | 'hilang' | null
  status: 'dipinjam' | 'kembali' | 'terlambat' | 'hilang'; denda: number; catatan: string
  judul: string | null; barcode_buku: string | null; nama_siswa: string | null; nis: string | null
}
interface WaOutboxItem {
  id: number; tujuan: string; nama_penerima: string | null; jenis: string; ref_id: number | null
  status: 'antri' | 'diproses' | 'terkirim' | 'gagal' | 'dilewati_mode_off'
  jadwal_kirim: string; terkirim_at: string | null; percobaan: number; error: string | null
}
interface SiswaOption { id_siswa: number; nama: string; nis: string }
interface PerpusOverview {
  stats: { total_judul: number; total_fisik: number; total_digital: number; total_karya_guru: number; sedang_dipinjam: number }
  buku_list: BukuItem[]; sirkulasi_list: SirkulasiItem[]; wa_outbox_list: WaOutboxItem[]
  siswa_options: SiswaOption[]; can_manage: boolean
}

const formatTone: Record<BukuItem['format_buku'], 'info' | 'success' | 'warning'> = { fisik: 'info', digital: 'success', hybrid: 'warning' }
const waTone: Record<WaOutboxItem['status'], 'success' | 'warning' | 'danger' | 'info' | 'neutral'> = {
  terkirim: 'success', antri: 'warning', diproses: 'info', gagal: 'danger', dilewati_mode_off: 'neutral',
}
const fieldClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm'
const safeHttpUrl = (value: string | null | undefined) => value && /^https?:\/\//i.test(value) ? value : null

export default function PerpustakaanPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [searchParams] = useSearchParams()
  const selectedTab = searchParams.get('tab')
  const tab = selectedTab === 'catalog' ? 'katalog' : selectedTab === 'circulation' ? 'sirkulasi' : selectedTab === 'wa' ? 'wa' : null
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [formatFilter, setFormatFilter] = useState('')
  const [showBukuDialog, setShowBukuDialog] = useState(false)
  const [editId, setEditId] = useState(0)
  const [judul, setJudul] = useState('')
  const [pengarang, setPengarang] = useState('')
  const [penerbit, setPenerbit] = useState('')
  const [tahunTerbit, setTahunTerbit] = useState(String(new Date().getFullYear()))
  const [barcodeBuku, setBarcodeBuku] = useState('')
  const [kategori, setKategori] = useState('Umum')
  const [lokasiRak, setLokasiRak] = useState('')
  const [formatBuku, setFormatBuku] = useState<BukuItem['format_buku']>('fisik')
  const [stokTotal, setStokTotal] = useState('5')
  const [stokTersedia, setStokTersedia] = useState('5')
  const [isbn, setIsbn] = useState('')
  const [fileGdriveUrl, setFileGdriveUrl] = useState('')
  const [coverGdriveUrl, setCoverGdriveUrl] = useState('')
  const [sinopsis, setSinopsis] = useState('')
  const [showPinjamDialog, setShowPinjamDialog] = useState(false)
  const [pinjamBarcode, setPinjamBarcode] = useState('')
  const [pinjamSiswaId, setPinjamSiswaId] = useState('')
  const [pinjamDurasi, setPinjamDurasi] = useState('7')
  const [pinjamCatatan, setPinjamCatatan] = useState('')
  const [returnTarget, setReturnTarget] = useState<SirkulasiItem | null>(null)
  const [kondisiKembali, setKondisiKembali] = useState<SirkulasiItem['kondisi_kembali']>('baik')
  const [deleteTarget, setDeleteTarget] = useState<BukuItem | null>(null)

  const queryKey = ['perpustakaan-overview', page, search, formatFilter]
  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey,
    queryFn: async () => {
      const qs = new URLSearchParams({ page: String(page), per_page: '20', search, format: formatFilter })
      return apiFetch<PerpusOverview>(`/perpustakaan/overview?${qs.toString()}`)
    },
  })
  const payload = data?.data
  const meta = data?.meta
  const invalidate = () => qc.invalidateQueries({ queryKey: ['perpustakaan-overview'] })

  const saveBukuMut = useMutation({
    mutationFn: () => apiFetch('/perpustakaan/buku/save', {
      method: 'POST', body: {
        id: editId, judul, pengarang, penerbit, tahun_terbit: Number(tahunTerbit) || new Date().getFullYear(),
        barcode_buku: barcodeBuku, kategori, lokasi_rak: lokasiRak, format_buku: formatBuku,
        stok_total: Number(stokTotal), stok_tersedia: Number(stokTersedia),
        isbn, file_gdrive_url: fileGdriveUrl, cover_gdrive_url: coverGdriveUrl, sinopsis,
      },
    }),
    onSuccess: (res) => { toast(res.message, 'success'); setShowBukuDialog(false); invalidate() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const deleteBukuMut = useMutation({
    mutationFn: (id: number) => apiFetch('/perpustakaan/buku/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); setDeleteTarget(null); invalidate() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const pinjamMut = useMutation({
    mutationFn: () => apiFetch('/perpustakaan/pinjam', {
      method: 'POST', body: { barcode_buku: pinjamBarcode, id_siswa: Number(pinjamSiswaId), durasi: Number(pinjamDurasi) || 7, catatan: pinjamCatatan },
    }),
    onSuccess: (res) => {
      toast(res.message, 'success'); setShowPinjamDialog(false); setPinjamBarcode(''); setPinjamCatatan(''); invalidate()
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const kembaliMut = useMutation({
    mutationFn: ({ id, kondisi }: { id: number; kondisi: string }) => apiFetch('/perpustakaan/kembali', { method: 'POST', body: { sirkulasi_id: id, kondisi } }),
    onSuccess: (res) => {
      const result = res.data as { denda?: number; terlambat_hari?: number }
      toast(`${res.message}${result.denda ? ` Denda: Rp ${Number(result.denda).toLocaleString('id-ID')}.` : ''}`, 'success')
      setReturnTarget(null); invalidate()
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  function openNewBuku() {
    setEditId(0); setJudul(''); setPengarang(''); setPenerbit(''); setTahunTerbit(String(new Date().getFullYear()))
    setBarcodeBuku(''); setKategori('Umum'); setLokasiRak(''); setFormatBuku('fisik'); setStokTotal('5'); setStokTersedia('5')
    setIsbn(''); setFileGdriveUrl(''); setCoverGdriveUrl(''); setSinopsis(''); setShowBukuDialog(true)
  }
  function openEditBuku(item: BukuItem) {
    setEditId(item.id); setJudul(item.judul); setPengarang(item.pengarang); setPenerbit(item.penerbit || '')
    setTahunTerbit(String(item.tahun_terbit || new Date().getFullYear())); setBarcodeBuku(item.barcode_buku || '')
    setKategori(item.kategori || 'Umum'); setLokasiRak(item.lokasi_rak || ''); setFormatBuku(item.format_buku || 'fisik')
    setStokTotal(String(item.stok_total ?? 1)); setStokTersedia(String(item.stok_tersedia ?? 0))
    setIsbn(item.isbn || ''); setFileGdriveUrl(item.file_gdrive_url || ''); setCoverGdriveUrl(item.cover_gdrive_url || '')
    setSinopsis(item.sinopsis || ''); setShowBukuDialog(true)
  }
  function openReturn(item: SirkulasiItem) { setReturnTarget(item); setKondisiKembali('baik') }
  const validStock = Number.isInteger(Number(stokTotal)) && Number.isInteger(Number(stokTersedia))
    && Number(stokTotal) >= 0 && Number(stokTersedia) >= 0 && Number(stokTersedia) <= Number(stokTotal)

  if (isLoading) return <div className="space-y-4"><div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">{[1, 2, 3, 4].map((item) => <Skeleton key={item} className="h-24" />)}</div><Skeleton className="h-80" /></div>
  if (isError || !payload) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-rose-600">Gagal memuat data E-Perpustakaan</div><p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p><Button onClick={() => refetch()}>Coba Lagi</Button></Card>

  const pagination = { page, totalPages: meta?.total_pages ?? 1, total: meta?.total, perPage: meta?.per_page, onPageChange: setPage, disabled: isFetching }

  return <div className="space-y-6">
    <ModuleHub title="E-Perpustakaan & Sirkulasi" description="Katalog fisik/digital, peminjaman barcode, pengembalian, denda, dan antrean notifikasi WhatsApp." actions={<Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>} items={[
      { id: 'catalog', label: 'Katalog Buku Fisik & Digital', description: 'Kelola koleksi buku, e-book, barcode, dan filter format.', icon: BookMarked, badge: meta?.total ?? payload.buku_list.length, content: <div className="mb-4 flex flex-wrap items-center gap-2"><div className="relative min-w-56 flex-1 sm:max-w-96"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }} placeholder="Cari judul, pengarang, ISBN, atau barcode..." className="pl-8" /></div><label className="flex items-center gap-2 text-xs text-[var(--muted)]">Format<select value={formatFilter} onChange={(event) => { setFormatFilter(event.target.value); setPage(1) }} className={fieldClass}><option value="">Semua Format</option><option value="fisik">Fisik</option><option value="digital">Digital</option><option value="hybrid">Hybrid</option></select></label>{payload.can_manage && <Button size="sm" onClick={openNewBuku}><Plus size={14} /> Tambah Buku</Button>}</div> },
      { id: 'circulation', label: 'Sirkulasi Peminjaman & Pengembalian', description: 'Catat peminjaman, pengembalian, dan denda buku.', icon: RotateCcw, badge: payload.stats.sedang_dipinjam, content: payload.can_manage ? <div className="mb-4"><Button size="sm" variant="outline" onClick={() => setShowPinjamDialog(true)}><BookOpenCheck size={14} /> Catat Peminjaman</Button></div> : null },
      { id: 'wa', label: 'Antrean Notifikasi WA', description: 'Pengingat jatuh tempo dan keterlambatan buku.', icon: BellRing, badge: payload.wa_outbox_list.length, content: <p className="mb-4 text-sm text-[var(--muted)]">Status antrean pengingat peminjaman dan keterlambatan buku.</p> },
    ]} />

    {tab === 'katalog' && <>
      <DataTable<BukuItem> rows={payload.buku_list} getRowKey={(row) => row.id} loading={isFetching} emptyTitle="Belum ada buku yang sesuai" emptyDescription="Ubah kata kunci atau tambahkan buku baru ke katalog." pagination={pagination} columns={[
        { key: 'barcode', header: 'Barcode', render: (row) => <span className="font-mono text-xs font-semibold text-teal-700 dark:text-teal-300">{row.barcode_buku}</span> },
        { key: 'judul', header: 'Judul & Pengarang', render: (row) => <div><div className="font-bold">{row.judul}</div><div className="text-xs text-[var(--muted)]">{row.pengarang} {row.penerbit ? `• ${row.penerbit}` : ''} {row.tahun_terbit ? `(${row.tahun_terbit})` : ''}</div>{safeHttpUrl(row.file_gdrive_url) && <a href={safeHttpUrl(row.file_gdrive_url) ?? undefined} target="_blank" rel="noreferrer" className="mt-1 inline-block text-xs font-semibold text-teal-700 underline dark:text-teal-300">Buka E-Book</a>}</div> },
        { key: 'kategori', header: 'Kategori / Rak', render: (row) => <div className="text-xs"><div className="font-semibold">{row.kategori || 'Umum'}</div><div className="text-[var(--muted)]">Rak: {row.lokasi_rak || '-'}</div></div> },
        { key: 'format', header: 'Format', render: (row) => <Badge tone={formatTone[row.format_buku] || 'neutral'}>{row.format_buku.toUpperCase()}</Badge> },
        { key: 'stok', header: 'Stok', render: (row) => <div><span className="font-bold tabular-nums">{row.stok_tersedia}</span><span className="text-xs text-[var(--muted)]"> / {row.stok_total}</span></div> },
        ...(payload.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: BukuItem) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => openEditBuku(row)}><Pencil size={13} /> Edit</Button><Button size="sm" variant="danger" onClick={() => setDeleteTarget(row)}><Trash2 size={13} /> Hapus</Button></div> }] : []),
      ]} />
    </>}

    {tab === 'sirkulasi' && <DataTable<SirkulasiItem> rows={payload.sirkulasi_list} getRowKey={(row) => row.id} emptyTitle="Belum ada riwayat sirkulasi" emptyDescription="Peminjaman dan pengembalian buku akan tercatat di sini." columns={[
      { key: 'kode', header: 'Kode Transaksi', render: (row) => <span className="font-mono text-xs font-semibold">{row.kode_transaksi}</span> },
      { key: 'peminjam', header: 'Peminjam', render: (row) => <div><div className="font-bold">{row.nama_siswa || '-'}</div><div className="text-xs text-[var(--muted)]">NIS: {row.nis || '-'}</div></div> },
      { key: 'buku', header: 'Buku', render: (row) => <div><div className="font-semibold">{row.judul || '-'}</div><div className="font-mono text-xs text-[var(--muted)]">{row.barcode_buku || '-'}</div></div> },
      { key: 'tanggal', header: 'Tgl Pinjam / Batas', render: (row) => <div className="text-xs"><div>Pinjam: {row.tanggal_pinjam}</div><div className="text-[var(--muted)]">Batas: {row.batas_kembali}</div></div> },
      { key: 'status', header: 'Status & Denda', render: (row) => <div><Badge tone={row.status === 'kembali' ? 'success' : row.status === 'terlambat' || row.status === 'hilang' ? 'danger' : 'warning'}>{row.status.toUpperCase()}</Badge>{row.kondisi_kembali && <div className="mt-1 text-xs text-[var(--muted)]">Kondisi: {row.kondisi_kembali.replace('_', ' ')}</div>}{Number(row.denda) > 0 && <div className="mt-1 text-xs font-semibold text-rose-600">Denda: Rp {Number(row.denda).toLocaleString('id-ID')}</div>}</div> },
      ...(payload.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: SirkulasiItem) => row.status === 'dipinjam' ? <Button size="sm" variant="outline" onClick={() => openReturn(row)}><RotateCcw size={13} /> Kembalikan</Button> : <span className="text-xs text-[var(--muted)]">Selesai ({row.tanggal_kembali || '-'})</span> }] : []),
    ]} />}

    {tab === 'wa' && payload.can_manage && <DataTable<WaOutboxItem> rows={payload.wa_outbox_list} getRowKey={(row) => row.id} emptyTitle="Belum ada notifikasi perpustakaan" emptyDescription="Peminjaman dan pengembalian dengan nomor kontak akan masuk ke antrean wa_outbox." columns={[
      { key: 'penerima', header: 'Penerima', render: (row) => <div><div className="font-bold">{row.nama_penerima || '-'}</div><div className="font-mono text-xs text-[var(--muted)]">{row.tujuan}</div></div> },
      { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone="info">{row.jenis === 'perpustakaan_pinjam' ? 'Peminjaman' : 'Pengembalian'}</Badge> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={waTone[row.status]}>{row.status.replace(/_/g, ' ').toUpperCase()}</Badge> },
      { key: 'jadwal', header: 'Jadwal / Terkirim', render: (row) => <div className="text-xs"><div>{row.jadwal_kirim}</div><div className="text-[var(--muted)]">{row.terkirim_at || `Percobaan: ${row.percobaan}`}</div></div> },
      { key: 'error', header: 'Keterangan', render: (row) => <span className="text-xs text-[var(--muted)]">{row.error || '-'}</span> },
    ]} />}

    <Dialog open={showBukuDialog} onClose={() => setShowBukuDialog(false)} title={editId > 0 ? 'Edit Katalog Buku' : 'Tambah Buku Baru'}>
      <form onSubmit={(event: FormEvent) => { event.preventDefault(); if (!validStock) { toast('Stok tersedia harus berada di antara 0 dan stok total.', 'error'); return } saveBukuMut.mutate() }} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        <label className="block space-y-1 text-xs font-medium"><span>Judul Buku *</span><Input required minLength={2} value={judul} onChange={(event) => setJudul(event.target.value)} /></label>
        <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-medium"><span>Pengarang *</span><Input required minLength={2} value={pengarang} onChange={(event) => setPengarang(event.target.value)} /></label><label className="space-y-1 text-xs font-medium"><span>Penerbit</span><Input value={penerbit} onChange={(event) => setPenerbit(event.target.value)} /></label></div>
        <div className="grid gap-3 sm:grid-cols-3"><label className="space-y-1 text-xs font-medium"><span>Barcode</span><Input value={barcodeBuku} onChange={(event) => setBarcodeBuku(event.target.value)} placeholder="Otomatis jika kosong" /></label><label className="space-y-1 text-xs font-medium"><span>ISBN</span><Input value={isbn} onChange={(event) => setIsbn(event.target.value)} /></label><label className="space-y-1 text-xs font-medium"><span>Kategori</span><Input value={kategori} onChange={(event) => setKategori(event.target.value)} /></label></div>
        <div className="grid gap-3 sm:grid-cols-4"><label className="space-y-1 text-xs font-medium"><span>Lokasi Rak</span><Input value={lokasiRak} onChange={(event) => setLokasiRak(event.target.value)} /></label><label className="space-y-1 text-xs font-medium"><span>Format</span><select value={formatBuku} onChange={(event) => setFormatBuku(event.target.value as BukuItem['format_buku'])} className={fieldClass}><option value="fisik">Fisik</option><option value="digital">Digital</option><option value="hybrid">Hybrid</option></select></label><label className="space-y-1 text-xs font-medium"><span>Tahun</span><Input type="number" value={tahunTerbit} onChange={(event) => setTahunTerbit(event.target.value)} /></label><label className="space-y-1 text-xs font-medium"><span>Stok Total</span><Input type="number" min={0} value={stokTotal} onChange={(event) => setStokTotal(event.target.value)} /></label></div>
        <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-medium"><span>Stok Tersedia</span><Input type="number" min={0} max={Number(stokTotal)} value={stokTersedia} onChange={(event) => setStokTersedia(event.target.value)} />{!validStock && <span className="text-xs text-rose-600">Stok tersedia tidak boleh melebihi stok total.</span>}</label><label className="space-y-1 text-xs font-medium"><span>URL E-Book / Google Drive</span><Input type="url" value={fileGdriveUrl} onChange={(event) => setFileGdriveUrl(event.target.value)} placeholder="https://..." /></label></div>
        <label className="block space-y-1 text-xs font-medium"><span>URL Cover</span><Input type="url" value={coverGdriveUrl} onChange={(event) => setCoverGdriveUrl(event.target.value)} placeholder="https://..." /></label>
        <label className="block space-y-1 text-xs font-medium"><span>Sinopsis</span><Textarea rows={3} value={sinopsis} onChange={(event) => setSinopsis(event.target.value)} /></label>
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setShowBukuDialog(false)}>Batal</Button><Button type="submit" disabled={saveBukuMut.isPending || !validStock}>{saveBukuMut.isPending ? 'Menyimpan…' : 'Simpan Buku'}</Button></div>
      </form>
    </Dialog>

    <Dialog open={showPinjamDialog} onClose={() => setShowPinjamDialog(false)} title="Catat Peminjaman Buku">
      <form onSubmit={(event: FormEvent) => { event.preventDefault(); pinjamMut.mutate() }} className="space-y-3">
        <label className="block space-y-1 text-xs font-medium"><span>Barcode Buku *</span><Input required autoFocus value={pinjamBarcode} onChange={(event) => setPinjamBarcode(event.target.value)} placeholder="Scan atau ketik barcode buku" /></label>
        <label className="block space-y-1 text-xs font-medium"><span>Siswa Peminjam *</span><select required value={pinjamSiswaId} onChange={(event) => setPinjamSiswaId(event.target.value)} className={fieldClass}><option value="">Pilih siswa</option>{payload.siswa_options.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} ({item.nis})</option>)}</select></label>
        <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-medium"><span>Durasi (Hari)</span><Input type="number" min={1} max={60} value={pinjamDurasi} onChange={(event) => setPinjamDurasi(event.target.value)} /></label><label className="space-y-1 text-xs font-medium"><span>Catatan</span><Input value={pinjamCatatan} onChange={(event) => setPinjamCatatan(event.target.value)} /></label></div>
        <p className="text-xs text-[var(--muted)]">Notifikasi WhatsApp akan masuk ke antrean `wa_outbox` sesuai mode gateway tenant.</p>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setShowPinjamDialog(false)}>Batal</Button><Button type="submit" disabled={pinjamMut.isPending}>{pinjamMut.isPending ? 'Memproses…' : 'Catat Peminjaman'}</Button></div>
      </form>
    </Dialog>

    <Dialog open={Boolean(returnTarget)} onClose={() => setReturnTarget(null)} title="Pengembalian Buku">
      <form onSubmit={(event: FormEvent) => { event.preventDefault(); if (returnTarget) kembaliMut.mutate({ id: returnTarget.id, kondisi: kondisiKembali || 'baik' }) }} className="space-y-3">
        <div className="rounded-lg border border-[var(--border)] p-3 text-sm"><div className="font-bold">{returnTarget?.judul}</div><div className="text-xs text-[var(--muted)]">{returnTarget?.nama_siswa} • Batas kembali {returnTarget?.batas_kembali}</div></div>
        <label className="block space-y-1 text-xs font-medium"><span>Kondisi Buku *</span><select value={kondisiKembali || 'baik'} onChange={(event) => setKondisiKembali(event.target.value as SirkulasiItem['kondisi_kembali'])} className={fieldClass}><option value="baik">Baik</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option><option value="hilang">Hilang</option></select></label>
        <p className="text-xs text-[var(--muted)]">Denda keterlambatan dihitung otomatis dengan tarif Rp 500 per hari. Kondisi pengembalian disimpan pada riwayat sirkulasi.</p>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setReturnTarget(null)}>Batal</Button><Button type="submit" disabled={kembaliMut.isPending}>{kembaliMut.isPending ? 'Memproses…' : 'Simpan Pengembalian'}</Button></div>
      </form>
    </Dialog>

    <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => deleteTarget && deleteBukuMut.mutate(deleteTarget.id)} title="Hapus Buku?" description={`Buku "${deleteTarget?.judul ?? ''}" akan dihapus dari katalog. Buku yang sedang dipinjam tidak dapat dihapus.`} confirmLabel="Hapus" loading={deleteBukuMut.isPending} />
  </div>
}
