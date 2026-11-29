import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery } from '@tanstack/react-query'
import { Save, PlugZap, ListTree } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import { AiSettingsSchema, type AiSettings, type AiSettingsForm } from './types'

type UsageLog = AiSettings['usage_logs'][number]

export default function SettingsTab() {
  const { toast } = useToast()
  const { data, isLoading, refetch } = useQuery({ queryKey: ['ai-settings'], queryFn: async () => (await apiFetch<AiSettings>('/ai/settings')).data })
  const form = useForm<AiSettingsForm>({ resolver: zodResolver(AiSettingsSchema), defaultValues: { ai_provider: 'mantahost', ai_api_url: '', ai_model: '', ai_api_key: '', ai_timeout: 180 } })
  useEffect(() => {
    if (data) form.reset({ ai_provider: data.provider, ai_api_url: data.api_url, ai_model: data.model, ai_api_key: '', ai_timeout: data.timeout })
  }, [data, form])
  const saveMutation = useMutation({
    mutationFn: (values: AiSettingsForm) => apiFetch('/ai/settings/save', { method: 'POST', body: values }),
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
  const columns: DataTableColumn<UsageLog>[] = [
    { key: 'time', header: 'Waktu', render: (row) => row.created_at },
    { key: 'provider', header: 'Provider', render: (row) => row.provider },
    { key: 'model', header: 'Model', render: (row) => row.model },
    { key: 'credits', header: 'Kredit', render: (row) => <Badge tone="neutral">{row.credits_used}</Badge> },
  ]
  return (
    <div className="space-y-5">
      <div className="grid gap-3 sm:grid-cols-3"><div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Mode</div><div className="mt-1 text-xl font-extrabold uppercase">{data.mode}</div></div><div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Kredit Terpakai</div><div className="mt-1 text-xl font-extrabold">{quota?.used ?? 0}/{quota?.limit ?? 0}</div></div><div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Sisa Kredit</div><div className="mt-1 text-xl font-extrabold">{quota?.remaining ?? 0}</div></div></div>
      <Card><CardHeader>Konfigurasi Provider</CardHeader><form className="space-y-4 p-4" onSubmit={form.handleSubmit((values) => saveMutation.mutate(values))}><div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Provider</label><Select {...form.register('ai_provider')} disabled={data.mode === 'managed'}>{Object.entries(data.presets).map(([key, preset]) => <option key={key} value={key}>{preset.label}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Model</label><Input {...form.register('ai_model')} disabled={data.mode === 'managed'} /></div><div className="sm:col-span-2"><label className="mb-1 block text-xs font-semibold">Endpoint URL</label><Input {...form.register('ai_api_url')} disabled={data.mode === 'managed'} /></div><div><label className="mb-1 block text-xs font-semibold">API Key</label><Input type="password" {...form.register('ai_api_key')} placeholder={data.masked_api_key || 'Masukkan key baru'} disabled={data.mode === 'managed'} autoComplete="new-password" /></div><div><label className="mb-1 block text-xs font-semibold">Timeout (detik)</label><Input type="number" {...form.register('ai_timeout')} disabled={data.mode === 'managed'} /></div></div>{data.mode === 'managed' && <Badge tone="info">Provider dan kunci dikelola oleh NOS SaaS pada mode Managed.</Badge>}<div className="flex flex-wrap justify-end gap-2"><Button type="button" variant="outline" onClick={() => modelsMutation.mutate()} disabled={data.mode === 'managed' || modelsMutation.isPending}><ListTree size={14} /> Ambil Model</Button><Button type="button" variant="outline" onClick={() => testMutation.mutate()} disabled={testMutation.isPending}><PlugZap size={14} /> Tes Koneksi</Button><Button type="submit" disabled={data.mode === 'managed' || saveMutation.isPending}><Save size={14} /> Simpan</Button></div></form></Card>
      <Card><CardHeader>Riwayat Penggunaan Kredit</CardHeader><DataTable columns={columns} rows={data.usage_logs} getRowKey={(row) => row.id} emptyTitle="Belum ada penggunaan AI" /></Card>
    </div>
  )
}
