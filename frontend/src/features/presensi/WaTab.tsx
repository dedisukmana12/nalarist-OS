import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { MessageCircle, Play, RefreshCw, Send } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { QueryError, TabEmpty } from './PresensiShared'
import type { WaConfig, WaData, WaOutbox } from './types'

const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export default function WaTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [config, setConfig] = useState<WaConfig | null>(null)
  const [token, setToken] = useState('')
  const [bridgeSecret, setBridgeSecret] = useState('')
  const [status, setStatus] = useState('')
  const [testPhone, setTestPhone] = useState('')
  const [testMessage, setTestMessage] = useState('')
  const [action, setAction] = useState<'process' | 'retry' | 'connect' | 'logout' | null>(null)
  const [testConfirm, setTestConfirm] = useState(false)
  const query = useQuery({ queryKey: ['presensi-wa'], queryFn: async () => (await apiFetch<WaData>('/presensi/wa/overview')).data })
  useEffect(() => { if (query.data) setConfig(query.data.config) }, [query.data])
  const invalidate = () => qc.invalidateQueries({ queryKey: ['presensi-wa'] })
  const save = useMutation({ mutationFn: () => apiFetch<{ config: WaConfig }>('/presensi/wa/save', { method: 'POST', body: { ...config, api_token: token, bridge_secret: bridgeSecret } }), onSuccess: (response) => { setConfig(response.data.config); setToken(''); setBridgeSecret(''); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const process = useMutation({ mutationFn: () => apiFetch(action === 'retry' ? '/presensi/wa/retry' : '/presensi/wa/process', { method: 'POST', body: action === 'retry' ? { include_mode_off: true } : {} }), onSuccess: (response) => { invalidate(); setAction(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const bridge = useMutation({ mutationFn: (value: 'connect' | 'logout') => apiFetch('/presensi/wa/action', { method: 'POST', body: { aksi: value } }), onSuccess: (response) => { setAction(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const test = useMutation({ mutationFn: () => apiFetch('/presensi/wa/test', { method: 'POST', body: { tujuan: testPhone, pesan: testMessage } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const checkStatus = useMutation({ mutationFn: () => apiFetch<{ bridge: Record<string, unknown> }>('/presensi/wa/status'), onSuccess: (response) => setStatus(JSON.stringify(response.data.bridge)), onError: (error: Error) => toast(error.message, 'error') })
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data || !config) return <><QueryError error={query.error} /><TabEmpty title="WhatsApp Center belum tersedia" /></>
  const data = query.data
  const update = <K extends keyof WaConfig>(field: K, value: WaConfig[K]) => setConfig((current) => current ? { ...current, [field]: value } : current)
  return <div className="space-y-4"><QueryError error={query.error} />
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><MessageCircle size={16} /> Provider & Koneksi</span><div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => checkStatus.mutate()}><RefreshCw size={13} /> Cek Status</Button><Button size="sm" disabled={save.isPending} onClick={() => save.mutate()}>Simpan Config</Button></div></CardHeader><div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
      <label className="text-xs font-bold">Mode<select value={config.mode} onChange={(event) => update('mode', event.target.value)} className={`${selectClass} mt-1`}><option value="app_only">Hanya Aplikasi NOS Parent</option><option value="self_hosted_bridge">WA Mandiri (Bridge)</option><option value="cloud_api">Cloud API</option></select></label>
      <label className="text-xs font-bold">Provider<select value={config.provider} onChange={(event) => update('provider', event.target.value)} className={`${selectClass} mt-1`}><option value="fonnte">Fonnte</option><option value="wablas">Wablas</option><option value="woowa">Woowa</option><option value="custom_http">Custom HTTP</option></select></label>
      <label className="text-xs font-bold">Sender Number<Input value={config.sender_number ?? ''} onChange={(event) => update('sender_number', event.target.value)} className="mt-1" /></label>
      <label className="text-xs font-bold">API URL<Input value={config.api_url} onChange={(event) => update('api_url', event.target.value)} className="mt-1" /></label>
      <label className="text-xs font-bold">API Token<input value={token} onChange={(event) => setToken(event.target.value)} placeholder={config.api_token ? '******** (biarkan sama)' : 'Token API'} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" type="password" /></label>
      <label className="text-xs font-bold">Bridge Host<Input value={config.bridge_host} onChange={(event) => update('bridge_host', event.target.value)} className="mt-1" /></label>
      <label className="text-xs font-bold">Bridge Port<Input type="number" value={config.bridge_port} onChange={(event) => update('bridge_port', Number(event.target.value))} className="mt-1" /></label>
      <label className="text-xs font-bold">Bridge Secret<input value={bridgeSecret} onChange={(event) => setBridgeSecret(event.target.value)} placeholder={config.bridge_secret ? '******** (biarkan sama)' : 'Bridge secret'} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" type="password" /></label>
      <label className="text-xs font-bold">Jeda Minimum (detik)<Input type="number" value={config.jeda_min_detik} onChange={(event) => update('jeda_min_detik', Number(event.target.value))} className="mt-1" /></label>
      <label className="text-xs font-bold">Jeda Maksimum (detik)<Input type="number" value={config.jeda_maks_detik} onChange={(event) => update('jeda_maks_detik', Number(event.target.value))} className="mt-1" /></label>
      <label className="text-xs font-bold">Maksimal Percobaan<Input type="number" value={config.maks_percobaan} onChange={(event) => update('maks_percobaan', Number(event.target.value))} className="mt-1" /></label>
    </div>{status && <pre className="m-4 max-h-40 overflow-auto rounded-lg bg-black/5 p-3 text-xs dark:bg-white/5">{status}</pre>}<div className="flex flex-wrap gap-2 border-t border-[var(--border)] p-3"><Button size="sm" variant="outline" onClick={() => setAction('connect')}>Connect Bridge</Button><Button size="sm" variant="outline" onClick={() => setAction('logout')}>Logout Bridge</Button><Button size="sm" variant="outline" onClick={() => setAction('retry')}>Retry Gagal / Mode Off</Button><Button size="sm" onClick={() => setAction('process')}><Play size={13} /> Proses Antrean</Button></div></Card>
    <Card><CardHeader>Uji Kirim Pesan</CardHeader><div className="grid gap-3 p-4 sm:grid-cols-[220px_1fr_auto]"><Input value={testPhone} onChange={(event) => setTestPhone(event.target.value)} placeholder="Nomor tujuan, mis. 0812…" /><Textarea value={testMessage} onChange={(event) => setTestMessage(event.target.value)} placeholder="Pesan uji" rows={2} /><Button disabled={test.isPending} onClick={() => setTestConfirm(true)}><Send size={13} /> Kirim Uji</Button></div></Card>
    <Card><CardHeader>Antrean WhatsApp</CardHeader><div className="flex gap-3 border-b border-[var(--border)] p-3 text-xs"><span>Total: <strong>{data.stats.total ?? 0}</strong></span><span>Antri: <strong>{data.stats.antri ?? 0}</strong></span><span>Terkirim: <strong>{data.stats.terkirim ?? 0}</strong></span><span>Gagal: <strong>{data.stats.gagal ?? 0}</strong></span></div><DataTable<WaOutbox> rows={data.outbox} getRowKey={(row) => row.id} emptyTitle="Antrean WhatsApp kosong" columns={[
      { key: 'tujuan', header: 'Tujuan', render: (row) => <div><strong>{row.nama_penerima || row.tujuan}</strong><div className="text-xs text-[var(--muted)]">{row.tujuan}</div></div> }, { key: 'pesan', header: 'Pesan', render: (row) => <div className="max-w-md truncate text-xs" title={row.pesan}>{row.pesan}</div> }, { key: 'jenis', header: 'Jenis', render: (row) => row.jenis }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'terkirim' ? 'success' : row.status === 'gagal' ? 'danger' : 'warning'}>{row.status}</Badge> }, { key: 'percobaan', header: 'Retry', render: (row) => row.percobaan }, { key: 'jadwal', header: 'Jadwal', render: (row) => row.jadwal_kirim },
    ]} /></Card>
    <ConfirmDialog open={testConfirm} onClose={() => setTestConfirm(false)} onConfirm={() => { setTestConfirm(false); test.mutate() }} title="Kirim Pesan Uji?" description="Pesan akan dikirim melalui provider WhatsApp aktif dan dicatat pada outbox." confirmLabel="Kirim Uji" loading={test.isPending} />
    <ConfirmDialog open={Boolean(action)} onClose={() => setAction(null)} onConfirm={() => { if (action === 'connect' || action === 'logout') bridge.mutate(action); else process.mutate() }} title={action === 'process' ? 'Proses Antrean WA?' : action === 'retry' ? 'Retry Pesan?' : action === 'logout' ? 'Putuskan Bridge WA?' : 'Hubungkan Bridge WA?'} description="Aksi ini memproses koneksi atau antrean WhatsApp menurut konfigurasi tenant." confirmLabel="Lanjutkan" loading={process.isPending || bridge.isPending} />
  </div>
}
