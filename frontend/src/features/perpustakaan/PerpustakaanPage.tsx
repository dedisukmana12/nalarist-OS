import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookMarked, BookOpenCheck, Library, Plus, RefreshCw, RotateCcw, Search, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

interface BukuItem {
  id: number
  judul: string
  pengarang: string
  penerbit: string
  tahun_terbit: number
  isbn: string
  barcode_buku: string
  kategori: string
  lokasi_rak: string
  format_buku: 'fisik' | 'digital' | 'hybrid'
  stok_total: number
  stok_tersedia: number
  sumber_karya: string
  is_active: number
}

interface SirkulasiItem {
  id: number
  kode_transaksi: string
  id_buku: number
  id_siswa: number
  tanggal_pinjam: string
  batas_kembali: string
  tanggal_kembali: string | null
  status: 'dipinjam' | 'kembali' | 'terlambat'
  denda: number
  catatan: string
  judul: string | null
  barcode_buku: string | null
  nama_siswa: string | null
  nis: string | null
}

interface SiswaOption {
  id_siswa: number
  nama: string
  nis: string
}

interface PerpusOverview {
  stats: {
    total_judul: number
    total_fisik: number
    total_digital: number
    total_karya_guru: number
    sedang_dipinjam: number
  }
  buku_list: BukuItem[]
  sirkulasi_list: SirkulasiItem[]
  siswa_options: SiswaOption[]
  can_manage: boolean
}

const formatTone: Record<BukuItem['format_buku'], 'info' | 'success' | 'warning'> = {
  fisik: 'info',
  digital: 'success',
  hybrid: 'warning',
}

export default function PerpustakaanPage() {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'katalog' | 'sirkulasi'>('katalog')
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [formatFilter, setFormatFilter] = useState('')
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const [showBukuDialog, setShowBukuDialog] = useState(false)
  const [editId, setEditId] = useState(0)
  const [judul, setJudul] = useState('')
  const [pengarang, setPengarang] = useState('')
  const [penerbit, setPenerbit] = useState('')
  const [tahunTerbit, setTahunTerbit] = useState(String(new Date().getFullYear()))
  const [barcodeBuku, setBarcodeBuku] = useState('')
  const [kategori, setKategori] = useState('Umum')
  const [lokasiRak, setLokasiRak] = useState('')
  const [formatBuku, setFormatBuku] = useState<'fisik' | 'digital' | 'hybrid'>('fisik')
  const [stokTotal, setStokTotal] = useState('5')

  const [showPinjamDialog, setShowPinjamDialog] = useState(false)
  const [pinjamBarcode, setPinjamBarcode] = useState('')
  const [pinjamSiswaId, setPinjamSiswaId] = useState('')
  const [pinjamDurasi, setPinjamDurasi] = useState('7')
  const [pinjamCatatan, setPinjamCatatan] = useState('')

  const queryKey = ['perpustakaan-overview', page, search, formatFilter]

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey,
    queryFn: async () => {
      const qs = new URLSearchParams({
        page: String(page),
        per_page: '20',
        search,
        format: formatFilter,
      })
      const res = await apiFetch<PerpusOverview>(`/api/v1/perpustakaan/overview?${qs.toString()}`)
      return res
    },
  })

  const payload = data?.data
  const meta = data?.meta

  const saveBukuMut = useMutation({
    mutationFn: () =>
      apiFetch('/api/v1/perpustakaan/buku/save', {
        method: 'POST',
        body: JSON.stringify({
          id: editId,
          judul,
          pengarang,
          penerbit,
          tahun_terbit: Number(tahunTerbit) || new Date().getFullYear(),
          barcode_buku: barcodeBuku,
          kategori,
          lokasi_rak: lokasiRak,
          format_buku: formatBuku,
          stok_total: Number(stokTotal) || 1,
          stok_tersedia: Number(stokTotal) || 1,
        }),
      }),
    onSuccess: (res) => {
      setMsg({ type: 'ok', text: res.message || 'Katalog buku disimpan.' })
      setShowBukuDialog(false)
      qc.invalidateQueries({ queryKey: ['perpustakaan-overview'] })
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const deleteBukuMut = useMutation({
    mutationFn: (id: number) =>
      apiFetch('/api/v1/perpustakaan/buku/delete', {
        method: 'POST',
        body: JSON.stringify({ id }),
      }),
    onSuccess: (res) => {
      setMsg({ type: 'ok', text: res.message || 'Buku dihapus.' })
      qc.invalidateQueries({ queryKey: ['perpustakaan-overview'] })
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const pinjamMut = useMutation({
    mutationFn: () =>
      apiFetch('/api/v1/perpustakaan/pinjam', {
        method: 'POST',
        body: JSON.stringify({
          barcode_buku: pinjamBarcode,
          id_siswa: Number(pinjamSiswaId),
          durasi: Number(pinjamDurasi) || 7,
          catatan: pinjamCatatan,
        }),
      }),
    onSuccess: (res) => {
      setMsg({ type: 'ok', text: res.message || 'Peminjaman dicatat.' })
      setShowPinjamDialog(false)
      setPinjamBarcode('')
      setPinjamCatatan('')
      qc.invalidateQueries({ queryKey: ['perpustakaan-overview'] })
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const kembaliMut = useMutation({
    mutationFn: (sirkulasiId: number) =>
      apiFetch('/api/v1/perpustakaan/kembali', {
        method: 'POST',
        body: JSON.stringify({ sirkulasi_id: sirkulasiId, kondisi: 'baik' }),
      }),
    onSuccess: (res) => {
      setMsg({ type: 'ok', text: res.message || 'Pengembalian buku berhasil.' })
      qc.invalidateQueries({ queryKey: ['perpustakaan-overview'] })
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const openNewBuku = () => {
    setEditId(0)
    setJudul('')
    setPengarang('')
    setPenerbit('')
    setTahunTerbit(String(new Date().getFullYear()))
    setBarcodeBuku('')
    setKategori('Umum')
    setLokasiRak('')
    setFormatBuku('fisik')
    setStokTotal('5')
    setShowBukuDialog(true)
  }

  const openEditBuku = (b: BukuItem) => {
    setEditId(b.id)
    setJudul(b.judul)
    setPengarang(b.pengarang)
    setPenerbit(b.penerbit || '')
    setTahunTerbit(String(b.tahun_terbit || new Date().getFullYear()))
    setBarcodeBuku(b.barcode_buku || '')
    setKategori(b.kategori || 'Umum')
    setLokasiRak(b.lokasi_rak || '')
    setFormatBuku(b.format_buku || 'fisik')
    setStokTotal(String(b.stok_total ?? 1))
    setShowBukuDialog(true)
  }

  const handleSaveBuku = (e: FormEvent) => {
    e.preventDefault()
    saveBukuMut.mutate()
  }

  const handlePinjam = (e: FormEvent) => {
    e.preventDefault()
    pinjamMut.mutate()
  }

  if (isLoading) {
    return (
      <div className="space-y-4">
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {[1, 2, 3, 4].map((i) => <Skeleton key={i} className="h-24" />)}
        </div>
        <Skeleton className="h-80" />
      </div>
    )
  }

  if (isError || !payload) {
    return (
      <Card>
        <p className="text-sm text-rose-600">{(error as Error)?.message || 'Gagal memuat data E-Perpustakaan.'}</p>
        <Button className="mt-3" onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-xl font-bold flex items-center gap-2">
            <Library className="text-teal-nos" size={22} /> E-Perpustakaan &amp; Sirkulasi
          </h1>
          <p className="text-xs text-[var(--muted)]">Manajemen katalog buku fisik &amp; digital serta sirkulasi peminjaman barcode.</p>
        </div>
        <div className="flex items-center gap-2">
          <Button variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={14} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {payload.can_manage && (
            <>
              <Button variant="outline" onClick={() => setShowPinjamDialog(true)}>
                <BookOpenCheck size={14} /> Catat Peminjaman
              </Button>
              <Button onClick={openNewBuku}>
                <Plus size={14} /> Tambah Buku
              </Button>
            </>
          )}
        </div>
      </div>

      {msg && (
        <div
          className={`flex items-center justify-between rounded-xl border px-4 py-2.5 text-sm ${
            msg.type === 'ok'
              ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
              : 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300'
          }`}
        >
          <span>{msg.text}</span>
          <button onClick={() => setMsg(null)} className="text-xs underline">Tutup</button>
        </div>
      )}

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Card>
          <p className="text-xs text-[var(--muted)]">Total Judul Buku</p>
          <p className="mt-1 text-2xl font-bold">{payload.stats.total_judul}</p>
        </Card>
        <Card>
          <p className="text-xs text-[var(--muted)]">Total Eksemplar Fisik</p>
          <p className="mt-1 text-2xl font-bold text-teal-nos">{payload.stats.total_fisik}</p>
        </Card>
        <Card>
          <p className="text-xs text-[var(--muted)]">Koleksi Digital / Hybrid</p>
          <p className="mt-1 text-2xl font-bold text-sky-600 dark:text-sky-400">{payload.stats.total_digital}</p>
        </Card>
        <Card>
          <p className="text-xs text-[var(--muted)]">Sedang Dipinjam</p>
          <p className="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{payload.stats.sedang_dipinjam}</p>
        </Card>
      </div>

      <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-2">
        <button
          onClick={() => setTab('katalog')}
          className={`rounded-lg px-3.5 py-1.5 text-sm font-medium transition ${
            tab === 'katalog' ? 'bg-teal-nos text-white' : 'text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/5'
          }`}
        >
          Katalog Buku ({meta?.total ?? payload.buku_list.length})
        </button>
        <button
          onClick={() => setTab('sirkulasi')}
          className={`rounded-lg px-3.5 py-1.5 text-sm font-medium transition ${
            tab === 'sirkulasi' ? 'bg-teal-nos text-white' : 'text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/5'
          }`}
        >
          Riwayat Sirkulasi ({payload.sirkulasi_list.length})
        </button>
      </div>

      {tab === 'katalog' ? (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-2">
            <span>Katalog Koleksi Perpustakaan</span>
            <div className="flex flex-wrap items-center gap-2 font-normal">
              <div className="relative">
                <Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" />
                <Input
                  value={search}
                  onChange={(e) => { setSearch(e.target.value); setPage(1) }}
                  placeholder="Cari judul, pengarang, barcode..."
                  className="pl-8 w-56"
                />
              </div>
              <select
                value={formatFilter}
                onChange={(e) => { setFormatFilter(e.target.value); setPage(1) }}
                className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-1.5 text-sm"
              >
                <option value="">Semua Format</option>
                <option value="fisik">Fisik</option>
                <option value="digital">Digital</option>
                <option value="hybrid">Hybrid</option>
              </select>
            </div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-[var(--border)] text-xs text-[var(--muted)]">
                  <th className="py-2 pr-3">Barcode</th>
                  <th className="py-2 pr-3">Judul &amp; Pengarang</th>
                  <th className="py-2 pr-3">Kategori / Rak</th>
                  <th className="py-2 pr-3">Format</th>
                  <th className="py-2 pr-3">Stok</th>
                  {payload.can_manage && <th className="py-2 text-right">Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {payload.buku_list.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 text-center text-[var(--muted)]">Belum ada buku yang sesuai filter.</td>
                  </tr>
                ) : (
                  payload.buku_list.map((b) => (
                    <tr key={b.id} className="border-b border-[var(--border)]/60">
                      <td className="py-2.5 pr-3 font-mono text-xs">{b.barcode_buku}</td>
                      <td className="py-2.5 pr-3">
                        <div className="font-medium">{b.judul}</div>
                        <div className="text-xs text-[var(--muted)]">{b.pengarang} {b.penerbit ? `• ${b.penerbit}` : ''}</div>
                      </td>
                      <td className="py-2.5 pr-3 text-xs">
                        <div>{b.kategori || 'Umum'}</div>
                        <div className="text-[var(--muted)]">{b.lokasi_rak || '-'}</div>
                      </td>
                      <td className="py-2.5 pr-3">
                        <Badge tone={formatTone[b.format_buku] || 'neutral'}>{b.format_buku.toUpperCase()}</Badge>
                      </td>
                      <td className="py-2.5 pr-3 font-medium">
                        {b.stok_tersedia} / {b.stok_total}
                      </td>
                      {payload.can_manage && (
                        <td className="py-2.5 text-right whitespace-nowrap space-x-1">
                          <Button variant="outline" size="sm" onClick={() => openEditBuku(b)}>Edit</Button>
                          <Button
                            variant="danger"
                            size="sm"
                            onClick={() => {
                              if (window.confirm(`Hapus buku "${b.judul}"?`)) deleteBukuMut.mutate(b.id)
                            }}
                          >
                            <Trash2 size={13} />
                          </Button>
                        </td>
                      )}
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          {meta && (meta.total_pages ?? 1) > 1 && (
            <div className="mt-4 flex items-center justify-between text-xs text-[var(--muted)] px-4 pb-4">
              <span>Halaman {meta.page} dari {meta.total_pages ?? 1} ({meta.total} buku)</span>
              <div className="flex gap-2">
                <Button variant="outline" size="sm" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>Sebelumnya</Button>
                <Button variant="outline" size="sm" disabled={page >= (meta.total_pages ?? 1)} onClick={() => setPage((p) => p + 1)}>Berikutnya</Button>
              </div>
            </div>
          )}
        </Card>
      ) : (
        <Card>
          <CardHeader>Sirkulasi Peminjaman &amp; Pengembalian</CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-[var(--border)] text-xs text-[var(--muted)]">
                  <th className="py-2 pr-3">Kode</th>
                  <th className="py-2 pr-3">Peminjam</th>
                  <th className="py-2 pr-3">Buku</th>
                  <th className="py-2 pr-3">Tgl Pinjam / Batas</th>
                  <th className="py-2 pr-3">Status</th>
                  {payload.can_manage && <th className="py-2 text-right">Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {payload.sirkulasi_list.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 text-center text-[var(--muted)]">Belum ada riwayat sirkulasi.</td>
                  </tr>
                ) : (
                  payload.sirkulasi_list.map((s) => (
                    <tr key={s.id} className="border-b border-[var(--border)]/60">
                      <td className="py-2.5 pr-3 font-mono text-xs">{s.kode_transaksi}</td>
                      <td className="py-2.5 pr-3">
                        <div className="font-medium">{s.nama_siswa || '-'}</div>
                        <div className="text-xs text-[var(--muted)]">NIS: {s.nis || '-'}</div>
                      </td>
                      <td className="py-2.5 pr-3">
                        <div className="font-medium">{s.judul || '-'}</div>
                        <div className="text-xs font-mono text-[var(--muted)]">{s.barcode_buku || '-'}</div>
                      </td>
                      <td className="py-2.5 pr-3 text-xs">
                        <div>Pinjam: {s.tanggal_pinjam}</div>
                        <div className="text-[var(--muted)]">Batas: {s.batas_kembali}</div>
                      </td>
                      <td className="py-2.5 pr-3">
                        <Badge tone={s.status === 'kembali' ? 'success' : s.status === 'terlambat' ? 'danger' : 'warning'}>
                          {s.status.toUpperCase()}
                        </Badge>
                        {Number(s.denda) > 0 && (
                          <div className="mt-1 text-xs text-rose-600">Denda: Rp {Number(s.denda).toLocaleString('id-ID')}</div>
                        )}
                      </td>
                      {payload.can_manage && (
                        <td className="py-2.5 text-right">
                          {s.status === 'dipinjam' ? (
                            <Button
                              variant="outline"
                              size="sm"
                              onClick={() => kembaliMut.mutate(s.id)}
                              disabled={kembaliMut.isPending}
                            >
                              <RotateCcw size={13} /> Kembalikan
                            </Button>
                          ) : (
                            <span className="text-xs text-[var(--muted)]">Selesai ({s.tanggal_kembali || '-'})</span>
                          )}
                        </td>
                      )}
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      <Dialog open={showBukuDialog} onClose={() => setShowBukuDialog(false)} title={editId > 0 ? 'Edit Katalog Buku' : 'Tambah Buku Baru'}>
        <form onSubmit={handleSaveBuku} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Judul Buku *</label>
            <Input required value={judul} onChange={(e) => setJudul(e.target.value)} placeholder="Contoh: Algoritma & Pemrograman" />
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Pengarang *</label>
              <Input required value={pengarang} onChange={(e) => setPengarang(e.target.value)} placeholder="Nama penulis" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Penerbit</label>
              <Input value={penerbit} onChange={(e) => setPenerbit(e.target.value)} placeholder="Nama penerbit" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
              <label className="mb-1 block text-xs font-medium">Barcode (Opsional)</label>
              <Input value={barcodeBuku} onChange={(e) => setBarcodeBuku(e.target.value)} placeholder="Otomatis jika kosong" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Kategori</label>
              <Input value={kategori} onChange={(e) => setKategori(e.target.value)} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Lokasi Rak</label>
              <Input value={lokasiRak} onChange={(e) => setLokasiRak(e.target.value)} placeholder="Rak A1" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
              <label className="mb-1 block text-xs font-medium">Format</label>
              <select
                value={formatBuku}
                onChange={(e) => setFormatBuku(e.target.value as 'fisik' | 'digital' | 'hybrid')}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-1.5 text-sm"
              >
                <option value="fisik">Fisik</option>
                <option value="digital">Digital</option>
                <option value="hybrid">Hybrid</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Tahun Terbit</label>
              <Input type="number" value={tahunTerbit} onChange={(e) => setTahunTerbit(e.target.value)} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Stok Total</label>
              <Input type="number" min={0} value={stokTotal} onChange={(e) => setStokTotal(e.target.value)} />
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setShowBukuDialog(false)}>Batal</Button>
            <Button type="submit" disabled={saveBukuMut.isPending}>
              <BookMarked size={14} /> {saveBukuMut.isPending ? 'Menyimpan...' : 'Simpan Buku'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={showPinjamDialog} onClose={() => setShowPinjamDialog(false)} title="Catat Peminjaman Buku">
        <form onSubmit={handlePinjam} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Barcode Buku *</label>
            <Input
              required
              value={pinjamBarcode}
              onChange={(e) => setPinjamBarcode(e.target.value)}
              placeholder="Scan atau ketik barcode buku (contoh: BK-2026-0001)"
            />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Siswa Peminjam *</label>
            <select
              required
              value={pinjamSiswaId}
              onChange={(e) => setPinjamSiswaId(e.target.value)}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-1.5 text-sm"
            >
              <option value="">-- Pilih Siswa --</option>
              {payload.siswa_options.map((sw) => (
                <option key={sw.id_siswa} value={sw.id_siswa}>
                  {sw.nama} ({sw.nis})
                </option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Durasi Pinjam (Hari)</label>
              <Input type="number" min={1} max={60} value={pinjamDurasi} onChange={(e) => setPinjamDurasi(e.target.value)} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Catatan</label>
              <Input value={pinjamCatatan} onChange={(e) => setPinjamCatatan(e.target.value)} placeholder="Opsional" />
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setShowPinjamDialog(false)}>Batal</Button>
            <Button type="submit" disabled={pinjamMut.isPending}>
              <BookOpenCheck size={14} /> {pinjamMut.isPending ? 'Memproses...' : 'Catat Peminjaman'}
            </Button>
          </div>
        </form>
      </Dialog>
    </div>
  )
}
