import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Clock, LogIn, LogOut } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import { SdmEmpty, SdmError, selectClass } from './SdmShared'
import type { Pegawai, PresensiData, PresensiHarian } from './types'

export default function PresensiTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [date, setDate] = useState(new Date().toISOString().slice(0, 10))
  const [rows, setRows] = useState<Record<number, PresensiHarian>>({})
  const query = useQuery({ queryKey: ['sdm-presensi', date], queryFn: async () => (await apiFetch<PresensiData>(`/sdm/presensi?tanggal=${date}`)).data })
  useEffect(() => { if (query.data) setRows(query.data.presensi_map) }, [query.data])
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['sdm-presensi'] }); qc.invalidateQueries({ queryKey: ['sdm-overview'] }) }
  const checkin = useMutation({ mutationFn: (mode: 'masuk' | 'pulang') => apiFetch('/sdm/checkin', { method: 'POST', body: { mode } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const save = useMutation({ mutationFn: () => apiFetch('/sdm/presensi/save', { method: 'POST', body: { tanggal: date, rows: Object.values(rows) } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  function update(id: number, field: keyof PresensiHarian, value: string) { setRows((current) => ({ ...current, [id]: { ...(current[id] ?? { id, id_pegawai: id, tanggal: date, jam_masuk: null, jam_pulang: null, status: 'hadir', keterangan: null }), [field]: value } })) }
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data) return <><SdmError error={query.error} /><SdmEmpty title="Presensi GTK belum tersedia" /></>
  const data = query.data
  return <div className="space-y-4"><SdmError error={query.error} />
    {!data.can_manage && <Card className="flex flex-wrap items-center justify-between gap-3 p-4"><div><strong>Check-in Mandiri</strong><div className="text-xs text-[var(--muted)]">Presensi masuk/pulang hanya untuk profil SDM Anda.</div></div><div className="flex gap-2"><Button size="sm" variant="outline" disabled={checkin.isPending} onClick={() => checkin.mutate('masuk')}><LogIn size={13} /> Check-in</Button><Button size="sm" disabled={checkin.isPending} onClick={() => checkin.mutate('pulang')}><LogOut size={13} /> Check-out</Button></div></Card>}
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><Clock size={16} /> Presensi Harian GTK</span><div className="flex gap-2"><Input type="date" value={date} onChange={(event) => setDate(event.target.value)} className="w-40" />{data.can_manage && <Button size="sm" disabled={save.isPending} onClick={() => save.mutate()}>Simpan Presensi</Button>}</div></CardHeader>
      <DataTable<Pegawai> rows={data.pegawai} getRowKey={(row) => row.id} emptyTitle="Belum ada pegawai" columns={[
        { key: 'nama', header: 'Pegawai', render: (row) => <div><strong>{row.nama_lengkap}</strong><div className="text-xs text-[var(--muted)]">{row.jabatan || row.jenis_ptk}</div></div> },
        { key: 'status', header: 'Status', render: (row) => data.can_manage ? <select value={rows[row.id]?.status ?? 'hadir'} onChange={(event) => update(row.id, 'status', event.target.value)} className={selectClass}>{['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'dinas_luar', 'alpha'].map((value) => <option key={value}>{value}</option>)}</select> : <Badge tone={rows[row.id]?.status === 'hadir' ? 'success' : rows[row.id]?.status === 'terlambat' ? 'warning' : 'neutral'}>{rows[row.id]?.status ?? 'belum'}</Badge> },
        { key: 'masuk', header: 'Masuk', render: (row) => data.can_manage ? <Input type="time" value={rows[row.id]?.jam_masuk ?? ''} onChange={(event) => update(row.id, 'jam_masuk', event.target.value)} className="w-32" /> : rows[row.id]?.jam_masuk || '-' },
        { key: 'pulang', header: 'Pulang', render: (row) => data.can_manage ? <Input type="time" value={rows[row.id]?.jam_pulang ?? ''} onChange={(event) => update(row.id, 'jam_pulang', event.target.value)} className="w-32" /> : rows[row.id]?.jam_pulang || '-' },
        ...(data.can_manage ? [{ key: 'ket', header: 'Keterangan', render: (row: Pegawai) => <Input value={rows[row.id]?.keterangan ?? ''} onChange={(event) => update(row.id, 'keterangan', event.target.value)} /> }] : []),
      ]} />
    </Card>
  </div>
}
