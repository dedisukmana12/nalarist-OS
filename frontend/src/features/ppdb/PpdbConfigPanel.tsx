import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarDays, Pencil, Plus, Power, Route, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'

interface WaveRow {
  id: number
  nama: string
  id_tp: number
  tgl_mulai: string
  tgl_selesai: string
  tgl_pengumuman: string | null
  kuota: number
  biaya_daftar: number
  keterangan: string | null
  aktif: number
  total_pendaftar: number
}

interface PathRow {
  id: number
  kode: string
  nama: string
  deskripsi: string | null
  syarat_khusus: string | null
  aktif: number
  total_pendaftar: number
}

interface ConfigPayload {
  period: { id_tp: number; tahun: string; id_smt: number }
  gelombang: WaveRow[]
  jalur: PathRow[]
}

const todayIso = () => new Date().toISOString().slice(0, 10)
const plusDaysIso = (days: number) => new Date(Date.now() + days * 86400000).toISOString().slice(0, 10)

export default function PpdbConfigPanel() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [waveDialog, setWaveDialog] = useState<{ open: boolean; row: WaveRow | null }>({ open: false, row: null })
  const [pathDialog, setPathDialog] = useState<{ open: boolean; row: PathRow | null }>({ open: false, row: null })
  const [deleting, setDeleting] = useState<{ kind: 'gelombang' | 'jalur'; id: number; nama: string } | null>(null)

  const q = useQuery({
    queryKey: ['ppdb-config'],
    queryFn: async () => (await apiFetch<ConfigPayload>('/ppdb/config')).data,
  })

  const invalidateAll = () => {
    void qc.invalidateQueries({ queryKey: ['ppdb-config'] })
    void qc.invalidateQueries({ queryKey: ['public-ppdb-overview'] })
    void qc.invalidateQueries({ queryKey: ['ppdb-applicants'] })
  }

  const toggleWave = useMutation({
    mutationFn: (row: WaveRow) => apiFetch('/ppdb/gelombang/toggle', { method: 'POST', body: { id: row.id, aktif: row.aktif ? 0 : 1 } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateAll() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const togglePath = useMutation({
    mutationFn: (row: PathRow) => apiFetch('/ppdb/jalur/toggle', { method: 'POST', body: { id: row.id, aktif: row.aktif ? 0 : 1 } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateAll() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const removeMut = useMutation({
    mutationFn: (item: { kind: 'gelombang' | 'jalur'; id: number }) =>
      apiFetch(item.kind === 'gelombang' ? '/ppdb/gelombang/delete' : '/ppdb/jalur/delete', { method: 'POST', body: { id: item.id } }),
    onSuccess: (res) => { toast(res.message, 'success'); setDeleting(null); invalidateAll() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  if (q.isLoading) return <div className="space-y-4"><Skeleton className="h-44" /><Skeleton className="h-44" /></div>
  if (q.error || !q.data) {
    return (
      <Card className="p-6 text-center">
        <div className="font-bold text-rose-600">Gagal memuat konfigurasi PPDB</div>
        <p className="mt-1 text-xs text-[var(--muted)]">{q.error instanceof Error ? q.error.message : 'Terjadi kesalahan.'}</p>
        <Button size="sm" className="mt-3" onClick={() => q.refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const { gelombang, jalur, period } = q.data

  return (
    <div className="space-y-6">
      {/* Gelombang PPDB */}
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span className="flex items-center gap-2 font-bold"><CalendarDays size={16} /> Gelombang Pendaftaran PPDB</span>
            <p className="text-xs font-normal text-[var(--muted)]">Periode aktif: {period.tahun}. Aktifkan minimal satu gelombang dengan rentang tanggal hari ini agar Form Pendaftaran terbuka.</p>
          </div>
          <Button size="sm" onClick={() => setWaveDialog({ open: true, row: null })}><Plus size={13} /> Tambah Gelombang</Button>
        </CardHeader>
        <div className="divide-y divide-[var(--border)]">
          {gelombang.length === 0 ? (
            <div className="p-6 text-center text-sm text-[var(--muted)]">Belum ada gelombang PPDB. Klik <strong>Tambah Gelombang</strong> untuk membuka pendaftaran.</div>
          ) : gelombang.map((w) => (
            <div key={w.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
              <div>
                <div className="flex flex-wrap items-center gap-2 font-bold">
                  <span>{w.nama}</span>
                  <Badge tone={w.aktif ? 'success' : 'neutral'}>{w.aktif ? 'AKTIF' : 'NONAKTIF'}</Badge>
                  <Badge tone="info">{w.total_pendaftar} / {w.kuota} pendaftar</Badge>
                </div>
                <div className="mt-1 text-xs text-[var(--muted)]">
                  Pendaftaran: <strong>{w.tgl_mulai}</strong> s.d. <strong>{w.tgl_selesai}</strong>
                  {w.tgl_pengumuman ? ` • Pengumuman: ${w.tgl_pengumuman}` : ''}
                  {` • Biaya: ${w.biaya_daftar > 0 ? `Rp ${w.biaya_daftar.toLocaleString('id-ID')}` : 'Gratis'}`}
                </div>
                {w.keterangan && <div className="mt-1 text-xs text-[var(--muted)]">{w.keterangan}</div>}
              </div>
              <div className="flex flex-wrap gap-1.5">
                <Button size="sm" variant="outline" onClick={() => toggleWave.mutate(w)} disabled={toggleWave.isPending}>
                  <Power size={12} /> {w.aktif ? 'Nonaktifkan' : 'Aktifkan'}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setWaveDialog({ open: true, row: w })}><Pencil size={12} /></Button>
                <Button size="sm" variant="danger" disabled={w.total_pendaftar > 0} onClick={() => setDeleting({ kind: 'gelombang', id: w.id, nama: w.nama })}><Trash2 size={12} /></Button>
              </div>
            </div>
          ))}
        </div>
      </Card>

      {/* Jalur Pendaftaran */}
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span className="flex items-center gap-2 font-bold"><Route size={16} /> Jalur Pendaftaran</span>
            <p className="text-xs font-normal text-[var(--muted)]">Kelola jalur zonasi/domisili, prestasi, afirmasi, atau reguler yang tampil di Form Pendaftaran.</p>
          </div>
          <Button size="sm" onClick={() => setPathDialog({ open: true, row: null })}><Plus size={13} /> Tambah Jalur</Button>
        </CardHeader>
        <div className="divide-y divide-[var(--border)]">
          {jalur.length === 0 ? (
            <div className="p-6 text-center text-sm text-[var(--muted)]">Belum ada jalur pendaftaran.</div>
          ) : jalur.map((j) => (
            <div key={j.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
              <div>
                <div className="flex flex-wrap items-center gap-2 font-bold">
                  <Badge tone="neutral">{j.kode}</Badge>
                  <span>{j.nama}</span>
                  <Badge tone={j.aktif ? 'success' : 'neutral'}>{j.aktif ? 'AKTIF' : 'NONAKTIF'}</Badge>
                  <span className="text-xs font-normal text-[var(--muted)]">({j.total_pendaftar} pendaftar)</span>
                </div>
                {j.deskripsi && <div className="mt-1 text-xs text-[var(--muted)]">{j.deskripsi}</div>}
                {j.syarat_khusus && <div className="mt-0.5 text-xs text-[var(--muted)]">Syarat: {j.syarat_khusus}</div>}
              </div>
              <div className="flex flex-wrap gap-1.5">
                <Button size="sm" variant="outline" onClick={() => togglePath.mutate(j)} disabled={togglePath.isPending}>
                  <Power size={12} /> {j.aktif ? 'Nonaktifkan' : 'Aktifkan'}
                </Button>
                <Button size="sm" variant="outline" onClick={() => setPathDialog({ open: true, row: j })}><Pencil size={12} /></Button>
                <Button size="sm" variant="danger" disabled={j.total_pendaftar > 0} onClick={() => setDeleting({ kind: 'jalur', id: j.id, nama: j.nama })}><Trash2 size={12} /></Button>
              </div>
            </div>
          ))}
        </div>
      </Card>

      <WaveFormDialog
        open={waveDialog.open}
        row={waveDialog.row}
        onClose={() => setWaveDialog({ open: false, row: null })}
        onSaved={invalidateAll}
      />
      <PathFormDialog
        open={pathDialog.open}
        row={pathDialog.row}
        onClose={() => setPathDialog({ open: false, row: null })}
        onSaved={invalidateAll}
      />
      <ConfirmDialog
        open={Boolean(deleting)}
        onClose={() => setDeleting(null)}
        onConfirm={() => deleting && removeMut.mutate({ kind: deleting.kind, id: deleting.id })}
        title={`Hapus ${deleting?.kind === 'gelombang' ? 'Gelombang' : 'Jalur'}?`}
        description={`Data "${deleting?.nama ?? ''}" akan dihapus permanen.`}
        confirmLabel="Hapus"
        loading={removeMut.isPending}
      />
    </div>
  )
}

function WaveFormDialog({ open, row, onClose, onSaved }: { open: boolean; row: WaveRow | null; onClose: () => void; onSaved: () => void }) {
  const { toast } = useToast()
  const [nama, setNama] = useState('')
  const [tglMulai, setTglMulai] = useState(todayIso())
  const [tglSelesai, setTglSelesai] = useState(plusDaysIso(60))
  const [tglPengumuman, setTglPengumuman] = useState('')
  const [kuota, setKuota] = useState(100)
  const [biaya, setBiaya] = useState(0)
  const [keterangan, setKeterangan] = useState('')
  const [aktif, setAktif] = useState(true)

  useEffect(() => {
    if (!open) return
    setNama(row?.nama ?? 'Gelombang 1')
    setTglMulai(row?.tgl_mulai ?? todayIso())
    setTglSelesai(row?.tgl_selesai ?? plusDaysIso(60))
    setTglPengumuman(row?.tgl_pengumuman ?? '')
    setKuota(row?.kuota ?? 100)
    setBiaya(row?.biaya_daftar ?? 0)
    setKeterangan(row?.keterangan ?? '')
    setAktif(row ? row.aktif === 1 : true)
  }, [open, row])

  const save = useMutation({
    mutationFn: () => apiFetch('/ppdb/gelombang/save', {
      method: 'POST',
      body: { id: row?.id ?? 0, nama, tgl_mulai: tglMulai, tgl_selesai: tglSelesai, tgl_pengumuman: tglPengumuman, kuota, biaya_daftar: biaya, keterangan, aktif: aktif ? 1 : 0 },
    }),
    onSuccess: (res) => { toast(res.message, 'success'); onSaved(); onClose() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  return (
    <Dialog open={open} onClose={onClose} title={row ? 'Edit Gelombang PPDB' : 'Tambah Gelombang PPDB'}>
      <div className="space-y-3 text-xs">
        <label className="block space-y-1 font-semibold"><span>Nama Gelombang</span><Input value={nama} onChange={(e) => setNama(e.target.value)} placeholder="Mis. Gelombang 1 TP 2026/2027" /></label>
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="block space-y-1 font-semibold"><span>Tanggal Mulai</span><Input type="date" value={tglMulai} onChange={(e) => setTglMulai(e.target.value)} /></label>
          <label className="block space-y-1 font-semibold"><span>Tanggal Selesai</span><Input type="date" value={tglSelesai} onChange={(e) => setTglSelesai(e.target.value)} /></label>
          <label className="block space-y-1 font-semibold"><span>Tanggal Pengumuman (opsional)</span><Input type="date" value={tglPengumuman} onChange={(e) => setTglPengumuman(e.target.value)} /></label>
          <label className="block space-y-1 font-semibold"><span>Kuota Peserta</span><Input type="number" min={1} value={kuota} onChange={(e) => setKuota(Number(e.target.value))} /></label>
          <label className="block space-y-1 font-semibold"><span>Biaya Pendaftaran (Rp)</span><Input type="number" min={0} value={biaya} onChange={(e) => setBiaya(Number(e.target.value))} /></label>
          <label className="flex items-center gap-2 pt-5 font-semibold"><input type="checkbox" checked={aktif} onChange={(e) => setAktif(e.target.checked)} /> Aktifkan gelombang sekarang</label>
        </div>
        <label className="block space-y-1 font-semibold"><span>Keterangan (opsional)</span><Textarea rows={2} value={keterangan} onChange={(e) => setKeterangan(e.target.value)} /></label>
        <div className="flex justify-end gap-2 pt-2"><Button variant="outline" onClick={onClose}>Batal</Button><Button onClick={() => save.mutate()} disabled={save.isPending}>{save.isPending ? 'Menyimpan…' : 'Simpan'}</Button></div>
      </div>
    </Dialog>
  )
}

function PathFormDialog({ open, row, onClose, onSaved }: { open: boolean; row: PathRow | null; onClose: () => void; onSaved: () => void }) {
  const { toast } = useToast()
  const [kode, setKode] = useState('')
  const [nama, setNama] = useState('')
  const [deskripsi, setDeskripsi] = useState('')
  const [syarat, setSyarat] = useState('')
  const [aktif, setAktif] = useState(true)

  useEffect(() => {
    if (!open) return
    setKode(row?.kode ?? '')
    setNama(row?.nama ?? '')
    setDeskripsi(row?.deskripsi ?? '')
    setSyarat(row?.syarat_khusus ?? '')
    setAktif(row ? row.aktif === 1 : true)
  }, [open, row])

  const save = useMutation({
    mutationFn: () => apiFetch('/ppdb/jalur/save', {
      method: 'POST',
      body: { id: row?.id ?? 0, kode, nama, deskripsi, syarat_khusus: syarat, aktif: aktif ? 1 : 0 },
    }),
    onSuccess: (res) => { toast(res.message, 'success'); onSaved(); onClose() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  return (
    <Dialog open={open} onClose={onClose} title={row ? 'Edit Jalur Pendaftaran' : 'Tambah Jalur Pendaftaran'}>
      <div className="space-y-3 text-xs">
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="block space-y-1 font-semibold"><span>Kode Jalur</span><Input value={kode} onChange={(e) => setKode(e.target.value.toUpperCase())} placeholder="Mis. REGULER / PRESTASI" /></label>
          <label className="block space-y-1 font-semibold"><span>Nama Jalur</span><Input value={nama} onChange={(e) => setNama(e.target.value)} placeholder="Mis. Jalur Reguler" /></label>
        </div>
        <label className="block space-y-1 font-semibold"><span>Deskripsi (opsional)</span><Textarea rows={2} value={deskripsi} onChange={(e) => setDeskripsi(e.target.value)} /></label>
        <label className="block space-y-1 font-semibold"><span>Syarat Khusus (opsional)</span><Textarea rows={2} value={syarat} onChange={(e) => setSyarat(e.target.value)} /></label>
        <label className="flex items-center gap-2 font-semibold"><input type="checkbox" checked={aktif} onChange={(e) => setAktif(e.target.checked)} /> Jalur aktif</label>
        <div className="flex justify-end gap-2 pt-2"><Button variant="outline" onClick={onClose}>Batal</Button><Button onClick={() => save.mutate()} disabled={save.isPending}>{save.isPending ? 'Menyimpan…' : 'Simpan'}</Button></div>
      </div>
    </Dialog>
  )
}
