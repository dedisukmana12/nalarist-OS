import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Printer } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import { Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { SdmEmpty, SdmError } from './SdmShared'

interface RekapRow {
  id: number
  nama_lengkap: string
  jenis_ptk: string
  jabatan: string | null
  status_kepegawaian: string
  jml_hadir: number
  jml_terlambat: number
  jml_izin: number
  jml_sakit: number
  jml_cuti: number
  jml_dinas: number
  jml_alpha: number
}

export default function RekapTab() {
  const { toast } = useToast()
  const [month, setMonth] = useState(new Date().toISOString().slice(0, 7))
  const query = useQuery({
    queryKey: ['sdm-rekap', month],
    queryFn: async () => (await apiFetch<{ bulan: string; items: RekapRow[] }>(`/sdm/rekap?bulan=${encodeURIComponent(month)}`)).data,
  })
  const columns: Array<DataTableColumn<RekapRow>> = [
    { key: 'pegawai', header: 'Pegawai', render: (row) => <div><strong>{row.nama_lengkap}</strong><div className="text-xs text-[var(--muted)]">{row.jabatan || row.jenis_ptk}</div></div> },
    { key: 'hadir', header: 'Hadir', render: (row) => row.jml_hadir },
    { key: 'terlambat', header: 'Terlambat', render: (row) => row.jml_terlambat },
    { key: 'izin', header: 'Izin', render: (row) => row.jml_izin },
    { key: 'sakit', header: 'Sakit', render: (row) => row.jml_sakit },
    { key: 'cuti', header: 'Cuti', render: (row) => row.jml_cuti },
    { key: 'dinas', header: 'Dinas Luar', render: (row) => row.jml_dinas },
    { key: 'alpha', header: 'Alpha', render: (row) => row.jml_alpha },
  ]
  const print = () => {
    if (!query.data) return
    const opened = printTables('Rekap Presensi Bulanan GTK', [{
      headers: ['Pegawai', 'Jenis', 'Jabatan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Cuti', 'Dinas Luar', 'Alpha'],
      rows: query.data.items.map((row) => [row.nama_lengkap, row.jenis_ptk, row.jabatan, row.jml_hadir, row.jml_terlambat, row.jml_izin, row.jml_sakit, row.jml_cuti, row.jml_dinas, row.jml_alpha]),
    }], `Bulan ${query.data.bulan}`)
    if (!opened) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
  }
  if (query.isLoading) return <SdmEmpty title="Memuat rekap SDM…" />
  if (!query.data) return <><SdmError error={query.error} /><SdmEmpty title="Rekap SDM belum tersedia" /></>
  return <Card>
    <CardHeader className="flex flex-wrap items-center justify-between gap-2">
      <span>Rekap Presensi Bulanan GTK</span>
      <div className="flex gap-2"><Input type="month" value={month} onChange={(event) => setMonth(event.target.value)} className="w-40" /><Button size="sm" variant="outline" onClick={print}><Printer size={13} /> Cetak Rekap</Button></div>
    </CardHeader>
    <SdmError error={query.error} />
    <DataTable<RekapRow> rows={query.data.items} getRowKey={(row) => row.id} loading={query.isFetching} emptyTitle="Belum ada data pegawai aktif" columns={columns} />
  </Card>
}
