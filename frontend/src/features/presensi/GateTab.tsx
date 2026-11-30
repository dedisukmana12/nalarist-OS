import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { QrCode, ScanLine, Search } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { QueryError, TabEmpty } from './PresensiShared'
import type { GateData, GateLog, ScanResult } from './types'

const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export default function GateTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [raw, setRaw] = useState('')
  const [mode, setMode] = useState('masuk')
  const [studentId, setStudentId] = useState(0)
  const [search, setSearch] = useState('')
  const [selected, setSelected] = useState<number[]>([])
  const [cutoff, setCutoff] = useState(false)
  const [result, setResult] = useState<ScanResult | null>(null)
  const query = useQuery({ queryKey: ['presensi-gate'], queryFn: async () => (await apiFetch<GateData>('/presensi/gate')).data })
  const searchQuery = useQuery({ queryKey: ['presensi-gate-search', search], queryFn: async () => (await apiFetch<{ items: Array<{ id_siswa: number; nama: string; nis: string; nama_kelas: string }> }>(`/presensi/gate/search?q=${encodeURIComponent(search)}`)).data.items, enabled: search.length >= 2 })
  useEffect(() => { if (query.data) setMode(query.data.default_mode) }, [query.data])
  const scan = useMutation({
    mutationFn: () => apiFetch<ScanResult>('/presensi/gate/scan', { method: 'POST', body: { raw_code: raw, id_siswa: studentId, jenis: mode, metode: raw ? 'qr_scan' : 'manual_piket' } }),
    onSuccess: (response) => { setResult(response.data); setRaw(''); setStudentId(0); qc.invalidateQueries({ queryKey: ['presensi-gate'] }); qc.invalidateQueries({ queryKey: ['presensi-overview'] }); toast(response.data.message, response.data.code === 'not_found' ? 'error' : 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const markCutoff = useMutation({
    mutationFn: () => apiFetch('/presensi/gate/cutoff', { method: 'POST', body: { siswa_ids: selected, kirim_wa: true } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['presensi-gate'] }); setSelected([]); setCutoff(false); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data) return <><QueryError error={query.error} /><TabEmpty title="Scanner gerbang belum tersedia" /></>
  const data = query.data
  return <div className="space-y-4">
    <QueryError error={query.error} />
    <div className="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
      <Card className="p-4"><div className="flex items-center gap-2 text-sm font-bold"><ScanLine size={17} className="text-teal-nos" /> Scanner Gerbang</div><p className="mt-1 text-xs text-[var(--muted)]">Fokus otomatis untuk keyboard atau USB barcode scanner. Kartu QR/NIS dapat dipindai langsung.</p>
        <div className="mt-3 grid gap-3 sm:grid-cols-[140px_1fr]"><label className="text-xs font-bold">Mode Scan<select value={mode} onChange={(event) => setMode(event.target.value)} className={`${selectClass} mt-1`}><option value="masuk">Masuk</option><option value="pulang">Pulang</option><option value="izin_pulang">Izin Pulang</option></select></label><label className="text-xs font-bold">QR / Barcode / NIS<Input autoFocus value={raw} onChange={(event) => setRaw(event.target.value)} onKeyDown={(event) => { if (event.key === 'Enter') { event.preventDefault(); if (raw || studentId) scan.mutate() } }} placeholder="Pindai kartu…" className="mt-1" /></label></div>
        <div className="mt-3"><label className="text-xs font-bold">Atau cari siswa manual<div className="relative mt-1"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input className="pl-8" value={search} onChange={(event) => { setSearch(event.target.value); setStudentId(0) }} placeholder="Nama atau NIS" /></div>{searchQuery.data && search.length >= 2 && <div className="mt-1 max-h-40 overflow-y-auto rounded-lg border border-[var(--border)]">{searchQuery.data.map((item) => <button key={item.id_siswa} type="button" onClick={() => { setStudentId(item.id_siswa); setSearch(`${item.nis} — ${item.nama}`) }} className="block w-full px-3 py-2 text-left text-xs hover:bg-black/5 dark:hover:bg-white/5">{item.nis} — {item.nama} ({item.nama_kelas})</button>)}</div>}</label></div>
        <Button className="mt-3 w-full" disabled={(!raw && !studentId) || scan.isPending} onClick={() => scan.mutate()}><QrCode size={15} /> Proses Scan</Button>
        {result && <div className={`mt-3 rounded-lg border p-3 text-sm ${result.security_hold_alert ? 'border-red-600 bg-red-700 font-extrabold text-white' : result.code === 'not_found' ? 'border-red-300 text-red-700' : 'border-emerald-300 text-emerald-700'}`}><strong>{result.security_hold_alert ? result.security_hold_message : result.message}</strong>{result.student && <div className="text-xs">{result.student.nama} • {result.student.nama_kelas || '-'} • WA: {result.wa_queued_count ?? 0}</div>}</div>}
      </Card>
      <Card><CardHeader>Ringkasan Hari Ini</CardHeader><div className="grid grid-cols-2 gap-3 p-3">{Object.entries(data.stats).map(([key, value]) => <div key={key} className="rounded-lg bg-black/[0.03] p-3 dark:bg-white/[0.04]"><div className="text-xs text-[var(--muted)]">{key.replace(/_/g, ' ')}</div><div className="text-xl font-extrabold">{value}</div></div>)}</div></Card>
    </div>
    <Card><CardHeader className="flex items-center justify-between"><span>Belum Scan ({data.unscanned.length})</span><Button size="sm" variant="danger" disabled={selected.length === 0} onClick={() => setCutoff(true)}>Tandai Alfa ({selected.length})</Button></CardHeader>
      <DataTable rows={data.unscanned} getRowKey={(row) => row.id_siswa} emptyTitle="Semua siswa telah dipindai" columns={[
        { key: 'pilih', header: '', render: (row) => <input type="checkbox" checked={selected.includes(row.id_siswa)} onChange={(event) => setSelected((current) => event.target.checked ? [...current, row.id_siswa] : current.filter((id) => id !== row.id_siswa))} /> },
        { key: 'nama', header: 'Siswa', render: (row) => row.nama }, { key: 'nis', header: 'NIS', render: (row) => row.nis }, { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas || '-' },
      ]} />
    </Card>
    <Card><CardHeader>Log Terbaru</CardHeader><DataTable<GateLog> rows={data.recent_logs} getRowKey={(row) => row.id} emptyTitle="Belum ada log" columns={[
      { key: 'nama', header: 'Siswa', render: (row) => row.nama }, { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone="info">{row.jenis}</Badge> }, { key: 'status', header: 'Status', render: (row) => row.status.replace(/_/g, ' ') }, { key: 'waktu', header: 'Waktu', render: (row) => row.waktu },
    ]} /></Card>
    <ConfirmDialog open={cutoff} onClose={() => setCutoff(false)} onConfirm={() => markCutoff.mutate()} title="Tandai Alfa Cut-off?" description={`${selected.length} siswa akan dicatat tanpa keterangan dan notifikasi WA dijadwalkan sesuai kebijakan.`} confirmLabel="Tandai Alfa" loading={markCutoff.isPending} />
  </div>
}
