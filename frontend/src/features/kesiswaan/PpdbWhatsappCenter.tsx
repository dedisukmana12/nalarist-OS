import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Eye, MessageCircle, Play, Plus, RefreshCw, RotateCcw, Send, Settings2, Wifi } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface WaTemplate {
  id: number
  event_key: string | null
  name: string
  category: 'auto_status' | 'bulk_blast'
  body: string
  is_active: number
}

interface WaConfig {
  mode: string
  provider: string
  api_url: string
  sender_number: string
  phone_number_id: string
  webhook_verify_token: string
  has_api_token: boolean
  has_webhook_secret: boolean
  maks_percobaan: number
  rate_limit_per_minute: number
}

interface WaStats {
  total: number
  queued: number
  processing: number
  sent: number
  delivered: number
  read: number
  failed: number
  dead_letter: number
  skipped_opt_out: number
}

interface WaOverview {
  schema_ready: boolean
  config: WaConfig
  stats: WaStats
  templates: WaTemplate[]
  variables: string[]
  events: Record<string, string>
  gelombang: Array<{ id: number; nama: string }>
  jalur: Array<{ id: number; nama: string }>
  permissions: string[]
}

interface WaMessageRow {
  id: number
  peserta_id: number
  nama_siswa: string | null
  no_peserta: string | null
  event_key: string
  recipient_name: string | null
  recipient_role: string
  phone: string
  message_body: string
  delivery_status: string
  provider_mode: string | null
  attempts: number
  max_attempts: number
  failed_reason: string | null
  sent_at: string | null
  delivered_at: string | null
  read_at: string | null
  created_at: string
}

interface BlastPreview {
  total_matched: number
  eligible_count: number
  skipped_opt_out: number
  skipped_no_phone: number
  message_body: string
  idempotency_key: string
  sample_previews: Array<{
    peserta_id: number
    nama_siswa: string
    nomor_pendaftaran: string
    recipient_name: string
    recipient_role: string
    phone: string
    rendered_message: string
  }>
}

function deliveryTone(status: string): 'neutral' | 'info' | 'warning' | 'success' | 'danger' {
  if (status === 'read' || status === 'delivered' || status === 'sent') return 'success'
  if (status === 'queued' || status === 'processing') return 'info'
  if (status === 'skipped_opt_out') return 'warning'
  if (status === 'failed' || status === 'dead_letter') return 'danger'
  return 'neutral'
}

export default function PpdbWhatsappCenter() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [subtab, setSubtab] = useState<'dashboard' | 'templates' | 'blast' | 'history'>('dashboard')

  // Config form state
  const [cfgDraft, setCfgDraft] = useState<Partial<WaConfig & { api_token: string; webhook_secret: string }>>({})
  const [connResult, setConnResult] = useState<{ ok: boolean; status: string; message: string } | null>(null)

  // Template dialog state
  const [editTpl, setEditTpl] = useState<{ id: number; name: string; category: 'auto_status' | 'bulk_blast'; event_key: string; body: string; is_active: boolean } | null>(null)
  const [tplPreviewText, setTplPreviewText] = useState('')

  // Blast composer state
  const [blastName, setBlastName] = useState('')
  const [blastWaveId, setBlastWaveId] = useState(0)
  const [blastJalurId, setBlastJalurId] = useState(0)
  const [blastStatus, setBlastStatus] = useState('')
  const [blastDocIncomplete, setBlastDocIncomplete] = useState(false)
  const [blastNotRereg, setBlastNotRereg] = useState(false)
  const [blastManualIds, setBlastManualIds] = useState('')
  const [blastTemplateId, setBlastTemplateId] = useState(0)
  const [blastBody, setBlastBody] = useState('')
  const [blastPreview, setBlastPreview] = useState<BlastPreview | null>(null)
  const [confirmBlast, setConfirmBlast] = useState(false)

  // History filters
  const [msgStatus, setMsgStatus] = useState('all')
  const [msgSearch, setMsgSearch] = useState('')

  const overviewQuery = useQuery({
    queryKey: ['ppdb-wa-overview'],
    queryFn: async () => (await apiFetch<WaOverview>('/ppdb/wa/overview')).data,
  })

  const msgParams = new URLSearchParams({ per_page: '50' })
  if (msgStatus !== 'all') msgParams.set('status', msgStatus)
  if (msgSearch.trim()) msgParams.set('search', msgSearch.trim())

  const historyQuery = useQuery({
    queryKey: ['ppdb-wa-messages', msgParams.toString()],
    queryFn: async () => (await apiFetch<{ items: WaMessageRow[]; stats: WaStats }>(`/ppdb/wa/messages?${msgParams.toString()}`)).data,
    enabled: subtab === 'history' || subtab === 'dashboard',
  })

  const invalidate = () => {
    qc.invalidateQueries({ queryKey: ['ppdb-wa-overview'] })
    qc.invalidateQueries({ queryKey: ['ppdb-wa-messages'] })
  }

  const saveConfigMut = useMutation({
    mutationFn: () => {
      const base = overviewQuery.data?.config
      return apiFetch('/ppdb/wa/config/save', {
        method: 'POST',
        body: { ...base, ...cfgDraft },
      })
    },
    onSuccess: (res) => { toast(res.message, 'success'); setCfgDraft({}); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const testConnMut = useMutation({
    mutationFn: () => apiFetch<{ ok: boolean; status: string; message: string }>('/ppdb/wa/connection/test', { method: 'POST', body: {} }),
    onSuccess: (res) => { setConnResult(res.data); toast(res.data.message, res.data.ok ? 'success' : 'info') },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const processQueueMut = useMutation({
    mutationFn: () => apiFetch<{ processed: number; sent: number; failed: number; dead_letter: number }>('/ppdb/wa/queue/process', { method: 'POST', body: { limit: 25, ignore_schedule: true } }),
    onSuccess: (res) => {
      toast(`Diproses: ${res.data.processed} (Terkirim: ${res.data.sent}, Gagal: ${res.data.failed}, Dead-letter: ${res.data.dead_letter})`, 'info')
      invalidate()
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const saveTplMut = useMutation({
    mutationFn: () => apiFetch('/ppdb/wa/templates/save', { method: 'POST', body: editTpl }),
    onSuccess: (res) => { toast(res.message, 'success'); setEditTpl(null); setTplPreviewText(''); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const toggleTplMut = useMutation({
    mutationFn: ({ id, is_active }: { id: number; is_active: boolean }) =>
      apiFetch('/ppdb/wa/templates/toggle', { method: 'POST', body: { id, is_active } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const previewTplMut = useMutation({
    mutationFn: (body: string) => apiFetch<{ rendered: string }>('/ppdb/wa/templates/preview', { method: 'POST', body: { body } }),
    onSuccess: (res) => setTplPreviewText(res.data.rendered),
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const buildBlastFilters = () => {
    const f: Record<string, unknown> = {}
    if (blastWaveId > 0) f.gelombang_id = blastWaveId
    if (blastJalurId > 0) f.jalur_id = blastJalurId
    if (blastStatus) f.status_kelulusan = blastStatus
    if (blastDocIncomplete) f.doc_incomplete = true
    if (blastNotRereg) f.not_reregistered = true
    if (blastManualIds.trim()) {
      f.manual_ids = blastManualIds.split(',').map((s) => Number(s.trim())).filter((n) => n > 0)
    }
    return f
  }

  const previewBlastMut = useMutation({
    mutationFn: () =>
      apiFetch<BlastPreview>('/ppdb/wa/blast/preview', {
        method: 'POST',
        body: { filters: buildBlastFilters(), template_id: blastTemplateId || null, message_body: blastBody },
      }),
    onSuccess: (res) => { setBlastPreview(res.data); setConfirmBlast(false); toast(`Preview siap: ${res.data.eligible_count} penerima valid.`, 'info') },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const executeBlastMut = useMutation({
    mutationFn: () =>
      apiFetch('/ppdb/wa/blast/execute', {
        method: 'POST',
        body: {
          name: blastName || undefined,
          filters: buildBlastFilters(),
          template_id: blastTemplateId || null,
          message_body: blastPreview?.message_body ?? blastBody,
          idempotency_key: blastPreview?.idempotency_key ?? '',
          confirm_blast: confirmBlast,
        },
      }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      setBlastPreview(null)
      setConfirmBlast(false)
      invalidate()
      setSubtab('history')
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const retryMut = useMutation({
    mutationFn: (id: number) => apiFetch('/ppdb/wa/messages/retry', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  if (overviewQuery.isLoading) {
    return <Card className="p-5 text-sm text-[var(--muted)]">Memuat WhatsApp Center PPDB…</Card>
  }
  if (overviewQuery.isError) {
    return <Card className="p-5 text-sm text-red-600">{(overviewQuery.error as Error).message}</Card>
  }

  const data = overviewQuery.data!
  const cfg = { ...data.config, ...cfgDraft }

  return (
    <div className="space-y-4">
      <Card className="p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div className="flex items-center gap-2 text-sm font-bold">
              <MessageCircle size={16} className="text-teal-nos" />
              WhatsApp Center PPDB — Automasi &amp; Autoblast
            </div>
            <p className="mt-1 text-xs text-[var(--muted)]">
              Notifikasi otomatis status pendaftaran ke orang tua/wali, Template Manager, Bulk Blast terfilter, dan monitoring pengiriman berbasis antrean.
            </p>
          </div>
          <div className="flex flex-wrap gap-1.5">
            {([
              ['dashboard', 'Dashboard & Koneksi'],
              ['templates', `Template (${data.templates.length})`],
              ['blast', 'Bulk Blast'],
              ['history', `Riwayat (${data.stats.total})`],
            ] as const).map(([key, label]) => (
              <Button key={key} size="sm" variant={subtab === key ? 'primary' : 'outline'} onClick={() => setSubtab(key)}>
                {label}
              </Button>
            ))}
          </div>
        </div>

        {/* Summary Stats */}
        <div className="mt-4 grid gap-2 sm:grid-cols-3 lg:grid-cols-6">
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Antrean</div><div className="text-lg font-extrabold">{data.stats.queued}</div></div>
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Terkirim</div><div className="text-lg font-extrabold text-emerald-600">{data.stats.sent}</div></div>
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Delivered</div><div className="text-lg font-extrabold text-emerald-600">{data.stats.delivered}</div></div>
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Dibaca</div><div className="text-lg font-extrabold text-teal-nos">{data.stats.read}</div></div>
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Gagal / Dead-Letter</div><div className="text-lg font-extrabold text-red-600">{data.stats.failed + data.stats.dead_letter}</div></div>
          <div className="rounded-xl border border-[var(--border)] p-2.5"><div className="text-[11px] text-[var(--muted)]">Opt-Out Dilewati</div><div className="text-lg font-extrabold text-amber-600">{data.stats.skipped_opt_out}</div></div>
        </div>
      </Card>

      {subtab === 'dashboard' && (
        <Card className="space-y-4 p-4 text-xs">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="flex items-center gap-2 font-bold"><Settings2 size={15} /> Pengaturan Provider &amp; Koneksi WhatsApp</div>
            <div className="flex flex-wrap gap-2">
              <Button size="sm" variant="outline" disabled={testConnMut.isPending} onClick={() => testConnMut.mutate()}>
                <Wifi size={13} /> Uji Koneksi
              </Button>
              <Button size="sm" variant="outline" disabled={processQueueMut.isPending} onClick={() => processQueueMut.mutate()}>
                <Play size={13} /> Proses Antrean ({data.stats.queued})
              </Button>
            </div>
          </div>

          {connResult && (
            <div className={`rounded-lg border p-2.5 ${connResult.ok ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300'}`}>
              <strong>Status ({connResult.status}):</strong> {connResult.message}
            </div>
          )}

          <div className="grid gap-3 sm:grid-cols-3">
            <label className="font-semibold">
              Mode Pengiriman
              <select value={cfg.mode} onChange={(e) => setCfgDraft((c) => ({ ...c, mode: e.target.value }))} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <option value="cloud_api">WhatsApp Business Cloud API / Provider Resmi</option>
                <option value="sandbox">Sandbox / Mock (Simulasi Uji Coba)</option>
                <option value="app_only">Nonaktif (Hanya Portal Aplikasi)</option>
              </select>
            </label>
            <label className="font-semibold">
              Provider Adapter
              <select value={cfg.provider} onChange={(e) => setCfgDraft((c) => ({ ...c, provider: e.target.value }))} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <option value="meta_cloud_api">Meta WhatsApp Business Platform (Official)</option>
                <option value="fonnte">Fonnte</option>
                <option value="wablas">Wablas</option>
                <option value="woowa">WooWA</option>
                <option value="custom_http">Custom HTTP Provider</option>
                <option value="sandbox">Sandbox</option>
              </select>
            </label>
            <label className="font-semibold">
              Phone Number ID / Identitas Sender
              <Input className="mt-1" value={cfg.phone_number_id ?? ''} onChange={(e) => setCfgDraft((c) => ({ ...c, phone_number_id: e.target.value }))} placeholder="Mis. 102938475610293" />
            </label>
            <label className="font-semibold">
              API Endpoint
              <Input className="mt-1" value={cfg.api_url ?? ''} onChange={(e) => setCfgDraft((c) => ({ ...c, api_url: e.target.value }))} placeholder="https://graph.facebook.com/v20.0/{id}/messages" />
            </label>
            <label className="font-semibold">
              Access Token / API Key {data.config.has_api_token && <Badge tone="success">Tersimpan</Badge>}
              <Input className="mt-1" type="password" value={cfgDraft.api_token ?? ''} onChange={(e) => setCfgDraft((c) => ({ ...c, api_token: e.target.value }))} placeholder="Kosongkan jika tidak diubah" />
            </label>
            <label className="font-semibold">
              Webhook Secret (HMAC-SHA256) {data.config.has_webhook_secret && <Badge tone="success">Tersimpan</Badge>}
              <Input className="mt-1" type="password" value={cfgDraft.webhook_secret ?? ''} onChange={(e) => setCfgDraft((c) => ({ ...c, webhook_secret: e.target.value }))} placeholder="Kosongkan jika tidak diubah" />
            </label>
            <label className="font-semibold">
              Webhook Verify Token
              <Input className="mt-1" value={cfg.webhook_verify_token ?? ''} onChange={(e) => setCfgDraft((c) => ({ ...c, webhook_verify_token: e.target.value }))} placeholder="Token verifikasi GET webhook Meta" />
            </label>
            <label className="font-semibold">
              Maks. Percobaan Retry
              <Input className="mt-1" type="number" min={1} max={10} value={cfg.maks_percobaan ?? 3} onChange={(e) => setCfgDraft((c) => ({ ...c, maks_percobaan: Number(e.target.value) }))} />
            </label>
            <label className="font-semibold">
              Rate Limit (Pesan / Menit)
              <Input className="mt-1" type="number" min={1} max={300} value={cfg.rate_limit_per_minute ?? 30} onChange={(e) => setCfgDraft((c) => ({ ...c, rate_limit_per_minute: Number(e.target.value) }))} />
            </label>
          </div>

          <div className="flex items-center justify-between pt-2">
            <span className="text-[11px] text-[var(--muted)]">Webhook Endpoint: <code>/api/v1/public/ppdb/wa/webhook</code> (dilindungi verifikasi signature HMAC)</span>
            <Button size="sm" disabled={saveConfigMut.isPending} onClick={() => saveConfigMut.mutate()}>
              {saveConfigMut.isPending ? 'Menyimpan…' : 'Simpan Konfigurasi'}
            </Button>
          </div>
        </Card>
      )}

      {subtab === 'templates' && (
        <Card className="space-y-3 p-4 text-xs">
          <div className="flex items-center justify-between">
            <div className="font-bold">Template Notifikasi Otomatis &amp; Bulk Blast</div>
            <Button size="sm" onClick={() => { setEditTpl({ id: 0, name: '', category: 'bulk_blast', event_key: '', body: '', is_active: true }); setTplPreviewText('') }}>
              <Plus size={13} /> Buat Template
            </Button>
          </div>
          <div className="flex flex-wrap gap-1.5 text-[11px]">
            <span className="text-[var(--muted)]">Variabel tersedia:</span>
            {data.variables.map((v) => <code key={v} className="rounded bg-black/5 px-1.5 py-0.5 dark:bg-white/10">{`{{${v}}}`}</code>)}
          </div>
          <div className="divide-y divide-[var(--border)] rounded-lg border border-[var(--border)]">
            {data.templates.map((tpl) => (
              <div key={tpl.id} className="flex flex-wrap items-start justify-between gap-3 p-3">
                <div className="max-w-2xl">
                  <div className="flex flex-wrap items-center gap-2 font-bold">
                    <span>{tpl.name}</span>
                    <Badge tone={tpl.category === 'auto_status' ? 'info' : 'neutral'}>{tpl.event_key ? `Event: ${tpl.event_key}` : 'Blast Manual'}</Badge>
                    <Badge tone={tpl.is_active ? 'success' : 'warning'}>{tpl.is_active ? 'Aktif' : 'Nonaktif'}</Badge>
                  </div>
                  <p className="mt-1 whitespace-pre-line text-[11px] text-[var(--muted)]">{tpl.body}</p>
                </div>
                <div className="flex gap-1.5">
                  <Button size="sm" variant="outline" onClick={() => toggleTplMut.mutate({ id: tpl.id, is_active: !tpl.is_active })}>
                    {tpl.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                  </Button>
                  <Button size="sm" variant="outline" onClick={() => { setEditTpl({ id: tpl.id, name: tpl.name, category: tpl.category, event_key: tpl.event_key ?? '', body: tpl.body, is_active: Boolean(tpl.is_active) }); setTplPreviewText('') }}>
                    Edit
                  </Button>
                </div>
              </div>
            ))}
          </div>
        </Card>
      )}

      {subtab === 'blast' && (
        <Card className="space-y-4 p-4 text-xs">
          <div className="font-bold">Bulk WhatsApp Blast Composer</div>
          <div className="grid gap-3 sm:grid-cols-3">
            <label className="font-semibold">
              Nama Kampanye
              <Input className="mt-1" value={blastName} onChange={(e) => setBlastName(e.target.value)} placeholder="Mis. Pengingat Daftar Ulang Gelombang 1" />
            </label>
            <label className="font-semibold">
              Filter Gelombang
              <select value={blastWaveId} onChange={(e) => setBlastWaveId(Number(e.target.value))} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <option value={0}>Semua Gelombang</option>
                {data.gelombang.map((g) => <option key={g.id} value={g.id}>{g.nama}</option>)}
              </select>
            </label>
            <label className="font-semibold">
              Filter Jalur / Program
              <select value={blastJalurId} onChange={(e) => setBlastJalurId(Number(e.target.value))} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <option value={0}>Semua Jalur</option>
                {data.jalur.map((j) => <option key={j.id} value={j.id}>{j.nama}</option>)}
              </select>
            </label>
            <label className="font-semibold">
              Filter Status Seleksi
              <select value={blastStatus} onChange={(e) => setBlastStatus(e.target.value)} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <option value="">Semua Status</option>
                <option value="proses">Proses</option>
                <option value="lulus">Diterima (Lulus)</option>
                <option value="cadangan">Cadangan</option>
                <option value="tidak_lulus">Tidak Diterima</option>
              </select>
            </label>
            <label className="font-semibold">
              Pilih ID Pendaftar Manual (opsional, pisah koma)
              <Input className="mt-1" value={blastManualIds} onChange={(e) => setBlastManualIds(e.target.value)} placeholder="Mis. 12, 15, 19" />
            </label>
            <label className="font-semibold">
              Gunakan Template (opsional)
              <select
                value={blastTemplateId}
                onChange={(e) => {
                  const id = Number(e.target.value)
                  setBlastTemplateId(id)
                  const found = data.templates.find((t) => t.id === id)
                  if (found) setBlastBody(found.body)
                }}
                className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2"
              >
                <option value={0}>— Tulis Pesan Manual —</option>
                {data.templates.map((t) => <option key={t.id} value={t.id}>{t.name}</option>)}
              </select>
            </label>
          </div>

          <div className="flex flex-wrap gap-4">
            <label className="flex items-center gap-2"><input type="checkbox" checked={blastDocIncomplete} onChange={(e) => setBlastDocIncomplete(e.target.checked)} /> Hanya pendaftar dengan dokumen belum lengkap / perlu revisi</label>
            <label className="flex items-center gap-2"><input type="checkbox" checked={blastNotRereg} onChange={(e) => setBlastNotRereg(e.target.checked)} /> Hanya pendaftar diterima yang belum daftar ulang</label>
          </div>

          <label className="block font-semibold">
            Isi Pesan (mendukung variabel personalisasi; NIK/No. KK dilarang)
            <Textarea className="mt-1" rows={4} value={blastBody} onChange={(e) => setBlastBody(e.target.value)} placeholder="Assalamu'alaikum {{nama_orang_tua}}, ..." />
          </label>

          <div className="flex justify-end gap-2">
            <Button size="sm" variant="outline" disabled={previewBlastMut.isPending} onClick={() => previewBlastMut.mutate()}>
              <Eye size={13} /> Preview Penerima &amp; Pesan
            </Button>
          </div>

          {blastPreview && (
            <div className="space-y-3 rounded-xl border border-teal-nos/40 bg-teal-nos/5 p-3">
              <div className="flex flex-wrap gap-3 font-bold">
                <span>Cocok Filter: {blastPreview.total_matched}</span>
                <span className="text-emerald-600">Siap Kirim: {blastPreview.eligible_count}</span>
                <span className="text-amber-600">Opt-Out/No Consent: {blastPreview.skipped_opt_out}</span>
                <span className="text-[var(--muted)]">Tanpa Nomor Valid: {blastPreview.skipped_no_phone}</span>
              </div>
              {blastPreview.sample_previews.length > 0 && (
                <div className="space-y-2">
                  <div className="font-semibold">Contoh Personalisasi (maks. 5 penerima):</div>
                  {blastPreview.sample_previews.map((s) => (
                    <div key={s.peserta_id} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                      <div className="font-bold">{s.recipient_name} ({s.phone}) — Siswa: {s.nama_siswa} ({s.nomor_pendaftaran})</div>
                      <pre className="mt-1 whitespace-pre-wrap font-sans text-[11px] text-[var(--muted)]">{s.rendered_message}</pre>
                    </div>
                  ))}
                </div>
              )}
              <label className="flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/5 p-2">
                <input type="checkbox" checked={confirmBlast} onChange={(e) => setConfirmBlast(e.target.checked)} className="mt-0.5" />
                <span>Saya telah memeriksa jumlah penerima ({blastPreview.eligible_count}) dan contoh pesan, serta mengonfirmasi pengiriman massal ke antrean WhatsApp.</span>
              </label>
              <div className="flex justify-end">
                <Button size="sm" disabled={!confirmBlast || blastPreview.eligible_count === 0 || executeBlastMut.isPending} onClick={() => executeBlastMut.mutate()}>
                  <Send size={13} /> {executeBlastMut.isPending ? 'Menjadwalkan…' : 'Konfirmasi & Masukkan Antrean'}
                </Button>
              </div>
            </div>
          )}
        </Card>
      )}

      {subtab === 'history' && (
        <Card className="space-y-3 p-4 text-xs">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="font-bold">Riwayat &amp; Monitoring Pengiriman WhatsApp</div>
            <div className="flex flex-wrap gap-2">
              <select value={msgStatus} onChange={(e) => setMsgStatus(e.target.value)} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2 py-1.5 text-xs">
                <option value="all">Semua Status</option>
                <option value="queued">Queued</option>
                <option value="sent">Sent</option>
                <option value="delivered">Delivered</option>
                <option value="read">Read</option>
                <option value="failed">Failed</option>
                <option value="dead_letter">Dead Letter</option>
                <option value="skipped_opt_out">Skipped Opt-Out</option>
              </select>
              <Input value={msgSearch} onChange={(e) => setMsgSearch(e.target.value)} placeholder="Cari nama / nomor…" className="w-48 text-xs" />
              <Button size="sm" variant="outline" onClick={() => historyQuery.refetch()}><RefreshCw size={12} /> Muat Ulang</Button>
            </div>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-[var(--border)] text-[11px] uppercase text-[var(--muted)]">
                <tr>
                  <th className="p-2">Penerima &amp; Nomor</th>
                  <th className="p-2">Jenis / Event</th>
                  <th className="p-2">Pesan</th>
                  <th className="p-2">Status &amp; Percobaan</th>
                  <th className="p-2 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--border)]">
                {(historyQuery.data?.items ?? []).length === 0 && (
                  <tr><td colSpan={5} className="p-5 text-center text-[var(--muted)]">Belum ada riwayat pengiriman WhatsApp.</td></tr>
                )}
                {(historyQuery.data?.items ?? []).map((m) => (
                  <tr key={m.id}>
                    <td className="p-2">
                      <div className="font-bold">{m.recipient_name || '-'}</div>
                      <div className="text-[11px] text-[var(--muted)]">{m.phone} • {m.nama_siswa || '-'} ({m.no_peserta || '-'})</div>
                    </td>
                    <td className="p-2">
                      <Badge tone="neutral">{m.event_key}</Badge>
                      <div className="mt-1 text-[10px] text-[var(--muted)]">{m.sent_at || m.created_at}</div>
                    </td>
                    <td className="max-w-xs p-2">
                      <div className="line-clamp-2 text-[11px]">{m.message_body}</div>
                      {m.failed_reason && <div className="mt-1 text-[10px] text-red-600">Alasan: {m.failed_reason}</div>}
                    </td>
                    <td className="p-2">
                      <Badge tone={deliveryTone(m.delivery_status)}>{m.delivery_status}</Badge>
                      <div className="mt-1 text-[10px] text-[var(--muted)]">Percobaan: {m.attempts}/{m.max_attempts}</div>
                    </td>
                    <td className="p-2 text-right">
                      {(m.delivery_status === 'failed' || m.delivery_status === 'dead_letter') && (
                        <Button size="sm" variant="outline" onClick={() => retryMut.mutate(m.id)}>
                          <RotateCcw size={12} /> Coba Ulang
                        </Button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {/* Template Edit Dialog */}
      <Dialog open={Boolean(editTpl)} onClose={() => setEditTpl(null)} wide title={editTpl?.id ? 'Edit Template WhatsApp' : 'Buat Template WhatsApp'}>
        {editTpl && (
          <div className="space-y-3 text-xs">
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="font-semibold">
                Nama Template
                <Input className="mt-1" value={editTpl.name} onChange={(e) => setEditTpl({ ...editTpl, name: e.target.value })} />
              </label>
              <label className="font-semibold">
                Event Otomatis (kosongkan untuk Blast Manual)
                <select value={editTpl.event_key} onChange={(e) => setEditTpl({ ...editTpl, event_key: e.target.value, category: e.target.value ? 'auto_status' : 'bulk_blast' })} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                  <option value="">— Template Blast Manual —</option>
                  {Object.entries(data.events).map(([k, label]) => <option key={k} value={k}>{label} ({k})</option>)}
                </select>
              </label>
            </div>
            <label className="block font-semibold">
              Isi Pesan Template
              <Textarea className="mt-1" rows={5} value={editTpl.body} onChange={(e) => setEditTpl({ ...editTpl, body: e.target.value })} />
            </label>
            <div className="flex items-center justify-between">
              <label className="flex items-center gap-2"><input type="checkbox" checked={editTpl.is_active} onChange={(e) => setEditTpl({ ...editTpl, is_active: e.target.checked })} /> Aktifkan template</label>
              <Button size="sm" variant="outline" onClick={() => previewTplMut.mutate(editTpl.body)}><Eye size={12} /> Preview</Button>
            </div>
            {tplPreviewText && (
              <div className="rounded-lg border border-[var(--border)] bg-black/[0.03] p-2.5 dark:bg-white/[0.04]">
                <div className="font-bold">Hasil Preview:</div>
                <pre className="mt-1 whitespace-pre-wrap font-sans text-[11px]">{tplPreviewText}</pre>
              </div>
            )}
            <div className="flex justify-end gap-2 pt-2">
              <Button size="sm" variant="outline" onClick={() => setEditTpl(null)}>Batal</Button>
              <Button size="sm" disabled={saveTplMut.isPending} onClick={() => saveTplMut.mutate()}>Simpan Template</Button>
            </div>
          </div>
        )}
      </Dialog>
    </div>
  )
}
