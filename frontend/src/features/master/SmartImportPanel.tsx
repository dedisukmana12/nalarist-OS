import { useMemo, useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Download, Eye, Upload, WandSparkles } from 'lucide-react'
import { apiUpload } from '../../lib/api-client'
import { Badge, Button, Card } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { invalidateMaster } from './MasterShared'

type Entity = 'siswa' | 'guru'
type Source = 'dapodik' | 'emis' | 'custom' | 'nos_template'

interface ImportPreview {
  headers: string[]
  suggested_mapping: Record<string, string>
  sample_rows: Array<Record<string, string>>
  total_rows: number
  header_row: number
}
interface ImportReport {
  total_rows: number; valid_count: number; invalid_count: number; created: number; updated: number
  would_create_classes?: string[]; classes_created?: number
  errors: Array<{ row: number; nama: string; messages: Record<string, string[]> }>
  warnings: Array<{ row: number; nama?: string; note?: string; messages?: Record<string, string[]> }>
  normalized_preview: Array<{ row: number; values: Record<string, string> }>
  accounts: Array<{ ok?: boolean; type?: string; username?: string; temporary_password?: string | null; error?: string; hubungan?: string }>
}

const sourceOptions: Array<{ value: Source; label: string }> = [
  { value: 'dapodik', label: 'Dapodik — Daftar PD / PTK' },
  { value: 'emis', label: 'EMIS Kemenag — Data Siswa / GTK' },
  { value: 'custom', label: 'Custom Column Mapper' },
  { value: 'nos_template', label: 'Template NOS' },
]

export default function SmartImportPanel({ entity, canManage }: { entity: Entity; canManage: boolean }) {
  const { toast } = useToast()
  const qc = useQueryClient()
  const [file, setFile] = useState<File | null>(null)
  const [source, setSource] = useState<Source>('dapodik')
  const [mapping, setMapping] = useState<Record<string, string>>({})
  const [preview, setPreview] = useState<ImportPreview | null>(null)
  const [report, setReport] = useState<ImportReport | null>(null)
  const [autoRombel, setAutoRombel] = useState(true)
  const [autoAccounts, setAutoAccounts] = useState(true)
  const [allowUnverified, setAllowUnverified] = useState(true)

  const previewMutation = useMutation({
    mutationFn: async () => {
      if (!file) throw new Error('Pilih berkas CSV atau XLSX terlebih dahulu.')
      const form = new FormData(); form.append('file', file); form.append('entity_type', entity); form.append('source_mode', source)
      const response = await apiUpload<ImportPreview>('/master/import/preview', form)
      setPreview(response.data); setMapping(response.data.suggested_mapping); setReport(null)
      return response
    },
    onSuccess: (response) => toast(`${response.data.total_rows} baris terdeteksi. Periksa pemetaan kolom.`, 'info'),
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const runMutation = useMutation({
    mutationFn: async (dryRun: boolean) => {
      if (!file) throw new Error('Pilih berkas CSV atau XLSX terlebih dahulu.')
      const form = new FormData(); form.append('file', file); form.append('entity_type', entity); form.append('source_mode', source)
      form.append('mapping', JSON.stringify(mapping)); form.append('dry_run', dryRun ? '1' : '0')
      form.append('auto_create_rombel', autoRombel ? '1' : '0'); form.append('auto_generate_accounts', autoAccounts ? '1' : '0')
      form.append('allow_unverified_identity', allowUnverified ? '1' : '0')
      const response = await apiUpload<ImportReport>('/master/import/run', form)
      setReport(response.data)
      return response
    },
    onSuccess: (response, dryRun) => { toast(response.message, dryRun ? 'info' : 'success'); if (!dryRun) invalidateMaster(qc) },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const mappingFields = useMemo(() => Object.keys(mapping), [mapping])
  if (!canManage) return null

  return <Card className="p-4">
    <div className="flex flex-wrap items-start justify-between gap-3">
      <div><div className="flex items-center gap-2 text-sm font-bold"><WandSparkles size={16} className="text-teal-nos" /> Smart Import 5 Menit — {entity === 'siswa' ? 'Siswa' : 'Guru / PTK'}</div><p className="mt-1 text-xs text-[var(--muted)]">Dapodik, EMIS, mapper kolom bebas, dan template NOS. Dry-run membersihkan tanggal, gender, HP, serta identifier Excel.</p></div>
      <div className="flex flex-wrap gap-2">
        {entity === 'siswa' ? (
          <>
            <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/import/template?type=siswa&standard=dapodik&format=xlsx"><Download size={13} /> Template Dapodik</a>
            <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/import/template?type=siswa&standard=emis&format=xlsx"><Download size={13} /> Template EMIS</a>
            <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/import/template?type=siswa&standard=nos&format=csv"><Download size={13} /> Template NOS CSV</a>
          </>
        ) : (
          <>
            <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href={`/api/v1/master/import/template?type=${entity}&format=xlsx`}><Download size={13} /> Template XLSX</a>
            <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href={`/api/v1/master/import/template?type=${entity}&format=csv`}><Download size={13} /> Template CSV</a>
          </>
        )}
      </div>
    </div>
    <div className="mt-3 grid gap-2 md:grid-cols-3">
      <label className="text-xs font-semibold">Sumber berkas<select value={source} onChange={(event) => { setSource(event.target.value as Source); setPreview(null); setMapping({}); setReport(null) }} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-sm">{sourceOptions.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}</select></label>
      <label className="text-xs font-semibold">Berkas CSV / XLSX<input type="file" accept=".csv,.xlsx" onChange={(event) => { setFile(event.target.files?.[0] ?? null); setPreview(null); setMapping({}); setReport(null) }} className="mt-1 block w-full text-xs" /></label>
      <div className="flex items-end gap-2"><Button size="sm" variant="outline" disabled={!file || previewMutation.isPending} onClick={() => previewMutation.mutate()}><Eye size={13} /> Preview Header</Button><Badge tone="info">{preview ? `${preview.total_rows} baris` : 'Native CSV/XLSX'}</Badge></div>
    </div>
    {preview && <div className="mt-3 rounded-lg border border-[var(--border)] p-3">
      <div className="text-xs font-bold">Pemetaan kolom <span className="font-normal text-[var(--muted)]">(header terbaca di baris {preview.header_row})</span></div>
      <div className="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">{mappingFields.map((field) => <label key={field} className="text-[11px] font-semibold">{field.replace(/_/g, ' ')}<select value={mapping[field] ?? ''} onChange={(event) => setMapping((current) => ({ ...current, [field]: event.target.value }))} className="mt-1 block w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs font-normal"><option value="">— abaikan —</option>{preview.headers.filter(Boolean).map((header) => <option key={header} value={header}>{header}</option>)}</select></label>)}</div>
      {preview.sample_rows.length > 0 && <details className="mt-3 text-xs"><summary className="cursor-pointer font-semibold">Lihat contoh data mentah</summary><pre className="mt-2 max-h-40 overflow-auto rounded-lg bg-black/5 p-2 text-[10px] dark:bg-white/5">{JSON.stringify(preview.sample_rows, null, 2)}</pre></details>}
    </div>}
    <div className="mt-3 flex flex-wrap items-center gap-3 text-xs">
      {entity === 'siswa' && <label className="flex items-center gap-2"><input type="checkbox" checked={autoRombel} onChange={(event) => setAutoRombel(event.target.checked)} /> Auto-create rombel &amp; tempatkan siswa</label>}
      <label className="flex items-center gap-2"><input type="checkbox" checked={allowUnverified} onChange={(event) => setAllowUnverified(event.target.checked)} /> Mode Import Luwes (NISN/NIK/NIP belum lengkap diberi penanda sementara)</label>
      <label className="flex items-center gap-2"><input type="checkbox" checked={autoAccounts} onChange={(event) => setAutoAccounts(event.target.checked)} /> Auto-generate akun {entity === 'siswa' ? 'siswa & orang tua' : 'guru'}</label>
      <div className="ml-auto flex gap-2"><Button size="sm" variant="outline" disabled={!file || runMutation.isPending} onClick={() => runMutation.mutate(true)}><Eye size={13} /> Dry-Run</Button><Button size="sm" disabled={!file || runMutation.isPending} onClick={() => runMutation.mutate(false)}><Upload size={13} /> Simpan Import</Button></div>
    </div>
    {runMutation.error && <div className="mt-3 rounded-lg bg-red-500/10 p-3 text-xs text-red-600">{(runMutation.error as Error).message}</div>}
    {report && <div className="mt-3 rounded-lg border border-[var(--border)] p-3 text-xs">
      <div className="flex flex-wrap gap-3 font-bold"><span>{report.total_rows} baris</span><span className="text-emerald-600">{report.valid_count} valid</span><span className="text-red-600">{report.invalid_count} error</span><span>{report.created} dibuat</span><span>{report.updated} diperbarui</span>{report.classes_created ? <span>{report.classes_created} rombel dibuat</span> : null}</div>
      {report.would_create_classes && report.would_create_classes.length > 0 && <div className="mt-2 text-[11px] text-[var(--muted)]">Rombel yang akan dibuat: {report.would_create_classes.join(', ')}</div>}
      {report.normalized_preview.length > 0 && <details className="mt-2"><summary className="cursor-pointer font-semibold">Hasil normalisasi</summary><pre className="mt-2 max-h-40 overflow-auto rounded-lg bg-black/5 p-2 text-[10px] dark:bg-white/5">{JSON.stringify(report.normalized_preview, null, 2)}</pre></details>}
      {report.warnings.length > 0 && <div className="mt-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-2 text-[11px] text-amber-700 dark:text-amber-300"><strong>Catatan Identitas Sementara ({report.warnings.length} baris):</strong> {report.warnings.slice(0, 5).map((w) => `Baris ${w.row} (${w.nama || '-'}): ${w.note || 'Perlu verifikasi'}`).join(' • ')}</div>}
      {report.errors.length > 0 && <div className="mt-2 max-h-40 overflow-y-auto"><table className="w-full"><thead><tr><th className="text-left">Baris</th><th className="text-left">Nama</th><th className="text-left">Error</th></tr></thead><tbody>{report.errors.map((item) => <tr key={item.row}><td>{item.row}</td><td>{item.nama || '-'}</td><td>{Object.entries(item.messages).map(([field, messages]) => <div key={field}><strong>{field}:</strong> {messages.join(', ')}</div>)}</td></tr>)}</tbody></table></div>}
      {report.accounts.length > 0 && <div className="mt-3"><div className="font-bold">Akun yang dihasilkan</div><div className="mt-1 space-y-1">{report.accounts.map((account, index) => <div key={`${account.username}-${index}`} className="rounded-lg bg-black/[0.03] p-2 dark:bg-white/[0.04]"><span className="font-semibold">{account.type} {account.hubungan ? `(${account.hubungan})` : ''}</span>: {account.username || account.error || '-'} {account.temporary_password ? <code className="ml-2 rounded bg-amber-500/15 px-1.5 py-0.5">{account.temporary_password}</code> : null}</div>)}</div></div>}
    </div>}
  </Card>
}
