import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery } from '@tanstack/react-query'
import { CloudCog, ListTree, PlugZap, Save, Sparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import { AiSettingsSchema, type AiSettings, type AiSettingsForm } from './types'

type UsageLog = AiSettings['usage_logs'][number]

export default function SettingsTab() {
  const { toast } = useToast()
  const { data, isLoading, refetch } = useQuery({ queryKey: ['ai-settings'], queryFn: async () => (await apiFetch<AiSettings>('/ai/settings')).data })
  const form = useForm<AiSettingsForm & { daily_limit_per_user: number }>({ resolver: zodResolver(AiSettingsSchema), defaultValues: { ai_provider: 'openai', ai_api_url: '', ai_model: '', ai_api_key: '', ai_timeout: 180, daily_limit_per_user: 40 } })
  const provider = form.watch('ai_provider')
  const selectedPreset = data?.presets[provider]

  useEffect(() => {
    if (data) form.reset({ ai_provider: data.provider, ai_api_url: data.api_url, ai_model: data.model, ai_api_key: '', ai_timeout: data.timeout, daily_limit_per_user: data.daily_limit_per_user })
  }, [data, form])

  const saveMutation = useMutation({
    mutationFn: (values: Partial<AiSettingsForm> & { daily_limit_per_user: number }) => apiFetch('/ai/settings/save', { method: 'POST', body: values }),
    onSuccess: () => { toast('Pengaturan AI disimpan.', 'success'); form.resetField('ai_api_key'); void refetch() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const testMutation = useMutation({
    mutationFn: () => apiFetch<{ model: string; latency_ms: number }>('/ai/settings/test', { method: 'POST', body: form.getValues() }),
    onSuccess: (response) => toast(`Koneksi berhasil: ${response.data.model} (${response.data.latency_ms} ms).`, 'success'),
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const modelsMutation = useMutation({
    mutationFn: () => apiFetch<{ models: string[] }>('/ai/settings/models', { method: 'POST', body: form.getValues() }),
    onSuccess: (response) => { if (response.data.models.length) form.setValue('ai_model', response.data.models[0]); toast(`${response.data.models.length} model tersedia.`, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  if (isLoading || !data) return <div className="text-sm text-[var(--muted)]">Memuat pengaturan AI…</div>
  const quota = data.quota
  const managed = data.mode === 'managed'
  const providerEntries = Object.entries(data.presets).filter(([, preset]) => managed || !preset.managed)
  const columns: DataTableColumn<UsageLog>[] = [
    { key: 'time', header: 'Waktu', render: (row) => row.created_at },
    { key: 'provider', header: 'Provider', render: (row) => row.provider },
    { key: 'model', header: 'Model', render: (row) => row.model },
    { key: 'credits', header: 'Kredit', render: (row) => <Badge tone="neutral">{row.credits_used}</Badge> },
  ]

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-center gap-3 rounded-2xl border border-teal-500/25 bg-gradient-to-r from-teal-500/10 to-emerald-500/5 p-4">
        <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-nos text-white"><Sparkles size={21} /></div>
        <div className="min-w-0 flex-1"><div className="text-sm font-extrabold">{data.engine_label}</div><div className="text-xs text-[var(--muted)]">Mesin AI terpadu untuk materi, asesmen, media ajar, dan co-pilot sekolah.</div></div>
        <Badge tone={managed ? 'success' : 'info'}>{managed ? 'NOS Managed AI Cloud (Rekomendasi)' : 'Bring Your Own Key (BYOK)'}</Badge>
      </div>

      <div className="grid gap-3 sm:grid-cols-3">
        <div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Mode</div><div className="mt-1 text-xl font-extrabold uppercase">{data.mode}</div></div>
        <div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Kredit Terpakai</div><div className="mt-1 text-xl font-extrabold">{quota?.used ?? 0}/{quota?.limit ?? 0}</div></div>
        <div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Sisa Kredit</div><div className="mt-1 text-xl font-extrabold">{quota?.remaining ?? 0}</div></div>
      </div>

      <Card>
        <CardHeader className="flex items-center gap-2"><CloudCog size={15} /> Konfigurasi Provider</CardHeader>
        <form className="space-y-4 p-4" onSubmit={form.handleSubmit((values) => saveMutation.mutate(managed ? { daily_limit_per_user: form.getValues('daily_limit_per_user') } : { ...values, daily_limit_per_user: form.getValues('daily_limit_per_user') }))}>
          <div className="grid gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-semibold">Provider</label>
              <Select
                {...form.register('ai_provider')}
                disabled={managed}
                onChange={(event) => {
                  const next = event.target.value
                  const preset = data.presets[next]
                  form.setValue('ai_provider', next)
                  if (preset) {
                    form.setValue('ai_api_url', preset.url)
                    form.setValue('ai_model', preset.default_model)
                  }
                }}
              >
                {providerEntries.map(([key, preset]) => <option key={key} value={key}>{preset.label}</option>)}
              </Select>
              {selectedPreset?.notes && <p className="mt-1 text-[10px] text-[var(--muted)]">{selectedPreset.notes}</p>}
            </div>
            <div><label className="mb-1 block text-xs font-semibold">Model</label><Input {...form.register('ai_model')} disabled={managed} list="ai-model-options" /><datalist id="ai-model-options">{selectedPreset?.models.map((model) => <option key={model} value={model} />)}</datalist></div>
            <div className="sm:col-span-2"><label className="mb-1 block text-xs font-semibold">Endpoint URL</label><Input {...form.register('ai_api_url')} disabled={managed} placeholder={managed ? 'Dikelola oleh NOS Managed AI Cloud' : 'https://…/chat/completions'} /></div>
            <div><label className="mb-1 block text-xs font-semibold">API Key</label><Input type="password" {...form.register('ai_api_key')} placeholder={managed ? 'Dikelola oleh NOS' : (data.masked_api_key || 'Masukkan key baru')} disabled={managed} autoComplete="new-password" /></div>
            <div><label className="mb-1 block text-xs font-semibold">Timeout (detik)</label><Input type="number" {...form.register('ai_timeout')} disabled={managed} /></div>
            <div><label className="mb-1 block text-xs font-semibold">Batas Harian Kredit per Guru</label><Input type="number" {...form.register('daily_limit_per_user')} /></div>
          </div>
          {managed && <div className="flex items-start gap-2 rounded-xl border border-teal-500/25 bg-teal-500/5 p-3 text-xs text-[var(--muted)]"><CloudCog size={16} className="mt-0.5 shrink-0 text-teal-600" /><span>Provider, endpoint, model, dan kunci dikelola oleh <strong className="text-[var(--text)]">NOS Managed AI Cloud</strong>. Anda cukup memantau kuota dan penggunaan kredit.</span></div>}
          <div className="flex flex-wrap justify-end gap-2">
            <Button type="button" variant="outline" onClick={() => modelsMutation.mutate()} disabled={managed || modelsMutation.isPending}><ListTree size={14} /> Ambil Model</Button>
            <Button type="button" variant="outline" onClick={() => testMutation.mutate()} disabled={testMutation.isPending}><PlugZap size={14} /> Tes Koneksi</Button>
            <Button type="submit" disabled={saveMutation.isPending}><Save size={14} /> Simpan</Button>
          </div>
        </form>
      </Card>
      <Card><CardHeader>Riwayat Penggunaan Kredit</CardHeader><DataTable columns={columns} rows={data.usage_logs} getRowKey={(row) => row.id} emptyTitle="Belum ada penggunaan AI" /></Card>
    </div>
  )
}
