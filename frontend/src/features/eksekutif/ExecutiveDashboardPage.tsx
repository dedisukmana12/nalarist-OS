import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { createColumnHelper, flexRender, getCoreRowModel, getFilteredRowModel, useReactTable } from '@tanstack/react-table'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { AlertTriangle, CheckCircle2, HeartPulse, RefreshCw, Search } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import {
  IntervensiFormSchema, type BootstrapData, type EwsItem, type ExecutiveSummary, type IntervensiForm, type IntervensiItem, type RiskLevel,
} from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import OnboardingBanner from '../settings/OnboardingBanner'

const riskTone = (l: RiskLevel) => (l === 'kritis' ? 'danger' : l === 'sedang' ? 'warning' : 'info') as 'danger' | 'warning' | 'info'

function Kpi({ label, value, hint }: { label: string; value: React.ReactNode; hint?: string }) {
  return (
    <Card className="p-4">
      <div className="text-xs font-semibold text-[var(--muted)]">{label}</div>
      <div className="mt-1 text-2xl font-extrabold">{value}</div>
      {hint && <div className="mt-0.5 text-xs text-[var(--muted)]">{hint}</div>}
    </Card>
  )
}

const col = createColumnHelper<EwsItem>()

export default function ExecutiveDashboardPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [level, setLevel] = useState<'semua' | RiskLevel>('semua')
  const [search, setSearch] = useState('')
  const [target, setTarget] = useState<EwsItem | null>(null)

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['eksekutif-summary'],
    queryFn: async () => (await apiFetch<ExecutiveSummary>('/eksekutif/summary')).data,
  })

  const rows = useMemo(
    () => (data?.ews_radar ?? []).filter((r) => level === 'semua' || r.level_risiko === level),
    [data, level],
  )

  const columns = useMemo(() => [
    col.accessor('nama_siswa', {
      header: 'Siswa & Kelas',
      cell: (c) => (<div><div className="font-bold">{c.getValue()}</div><div className="text-xs text-[var(--muted)]">{c.row.original.nama_kelas} • {c.row.original.nis}</div></div>),
    }),
    col.accessor('sinyal_text', { header: 'Sinyal Risiko', cell: (c) => <span className="text-xs">{c.getValue()}</span> }),
    col.accessor('skor_risiko', {
      header: 'Skor',
      cell: (c) => <Badge tone={riskTone(c.row.original.level_risiko)}>{c.getValue()} ({c.row.original.level_risiko.toUpperCase()})</Badge>,
    }),
    col.display({
      id: 'aksi', header: '',
      cell: (c) => (<Button size="sm" variant="outline" onClick={() => setTarget(c.row.original)}><HeartPulse size={13} /> Intervensi</Button>),
    }),
  ], [])

  const table = useReactTable({
    data: rows, columns, state: { globalFilter: search }, onGlobalFilterChange: setSearch,
    globalFilterFn: (row, _id, v) => {
      const q = String(v).toLowerCase()
      const o = row.original
      return `${o.nama_siswa} ${o.nis} ${o.nama_kelas}`.toLowerCase().includes(q)
    },
    getCoreRowModel: getCoreRowModel(), getFilteredRowModel: getFilteredRowModel(),
  })

  const statusMut = useMutation({
    mutationFn: (v: { id: number; status: IntervensiItem['status'] }) => apiFetch('/eksekutif/intervensi/status', { method: 'POST', body: v }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['eksekutif-summary'] }),
  })

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat data</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const k = data.kpis
  const counts = {
    semua: data.ews_radar.length,
    kritis: data.ews_radar.filter((r) => r.level_risiko === 'kritis').length,
    sedang: data.ews_radar.filter((r) => r.level_risiko === 'sedang').length,
    pantau: data.ews_radar.filter((r) => r.level_risiko === 'pantau').length,
  }
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold">Executive Dashboard & Radar EWS</h1>
          <p className="text-sm text-[var(--muted)]">Ringkasan mutu sekolah lintas bidang • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap items-center gap-2">
          <Link to="/app/rapor" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold">Rapor Merdeka</Link>
          {boot.user.permissions.keuangan_institusi.view && <Link to="/keuangan-institusi" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold">RKAS/BKU</Link>}
          <a href="/app/sdm" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold">SDM GTK</a>
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      <OnboardingBanner boot={boot} />

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Kpi label="Peserta Didik" value={k.total_siswa.toLocaleString('id-ID')} />
        <Kpi label="Kehadiran GTK Hari Ini" value={`${k.gtk_hadir_hari_ini} / ${k.total_guru + k.total_tendik}`} />
        <Kpi label="Rata-rata Nilai Merdeka" value={Number(k.rata_nilai_rm).toFixed(1)} hint={`${k.projek_p5} projek P5 / 8DPL`} />
        <Kpi label="Siswa di Radar EWS" value={data.ews_radar.length} />
        <Kpi label="Saldo Kas Institusi" value={formatRupiah(k.saldo_institusi)} hint={`Serapan RKAS ${k.serapan_rkas}%`} />
        <Kpi label="Remedial Berjalan" value={k.remedial_aktif} hint={`TP bimbingan: ${k.tp_perlu_bimbingan}`} />
        <Kpi label="Kasus BK Aktif" value={k.bk_aktif} />
        <Kpi label="Disposisi Surat Aktif" value={k.disposisi_aktif} />
      </div>

      <div className="grid gap-4 lg:grid-cols-5">
        <Card className="lg:col-span-3">
          <CardHeader className="flex flex-wrap items-center gap-2">
            <AlertTriangle size={15} className="text-red-500" /> Early Warning System — Prioritas Intervensi
            <div className="ml-auto flex items-center gap-1">
              {(['semua', 'kritis', 'sedang', 'pantau'] as const).map((l) => (
                <Button key={l} size="sm" className="capitalize" variant={level === l ? 'primary' : 'outline'} onClick={() => setLevel(l)}>{l} ({counts[l]})</Button>
              ))}
            </div>
          </CardHeader>
          <div className="relative p-3">
            <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" placeholder="Cari nama / NIS / kelas…" value={search} onChange={(e) => setSearch(e.target.value)} />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                {table.getHeaderGroups().map((hg) => (
                  <tr key={hg.id}>{hg.headers.map((h) => <th key={h.id} className="px-4 py-2">{flexRender(h.column.columnDef.header, h.getContext())}</th>)}</tr>
                ))}
              </thead>
              <tbody>
                {table.getRowModel().rows.length === 0 ? (
                  <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]"><CheckCircle2 className="mx-auto mb-1 text-emerald-500" /> Tidak ada siswa dengan sinyal risiko.</td></tr>
                ) : table.getRowModel().rows.map((r) => (
                  <tr key={r.id} className="border-t border-[var(--border)]">
                    {r.getVisibleCells().map((c) => <td key={c.id} className="px-4 py-2.5">{flexRender(c.column.columnDef.cell, c.getContext())}</td>)}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>

        <Card className="lg:col-span-2">
          <CardHeader>Log Tindak Lanjut Intervensi</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {data.intervensi_list.length === 0 && <div className="p-6 text-center text-sm text-[var(--muted)]">Belum ada log tindak lanjut.</div>}
            {data.intervensi_list.map((iv) => (
              <div key={iv.id} className="flex items-start gap-3 p-3">
                <div className="min-w-0 flex-1">
                  <div className="text-sm font-bold">{iv.nama_siswa ?? '-'}</div>
                  <div className="flex flex-wrap items-center gap-1.5 text-xs text-[var(--muted)]">
                    <Badge tone={riskTone(iv.level_risiko)}>{iv.level_risiko.toUpperCase()}</Badge> {iv.penanggung_jawab}
                  </div>
                  {iv.ringkasan_sinyal && <div className="mt-1 text-[11px] text-[var(--muted)]">{iv.ringkasan_sinyal}</div>}
                  <div className="mt-1 text-xs">{iv.rencana_intervensi}</div>
                </div>
                {iv.status === 'selesai'
                  ? <Badge tone="success">Selesai</Badge>
                  : <Button size="sm" variant="success" disabled={statusMut.isPending} onClick={() => statusMut.mutate({ id: iv.id, status: 'selesai' })}>Tuntas</Button>}
              </div>
            ))}
          </div>
        </Card>
      </div>

      <IntervensiDialog target={target} onClose={() => setTarget(null)} />
    </div>
  )
}

function IntervensiDialog({ target, onClose }: { target: EwsItem | null; onClose: () => void }) {
  const qc = useQueryClient()
  const { register, handleSubmit, reset, setError, formState: { errors } } = useForm<IntervensiForm>({
    resolver: zodResolver(IntervensiFormSchema),
    values: target ? {
      id_siswa: target.id_siswa, level_risiko: target.level_risiko, ringkasan_sinyal: target.sinyal_text,
      penanggung_jawab: 'Wali Kelas & Guru BK', rencana_intervensi: '',
    } : undefined,
  })
  const mut = useMutation({
    mutationFn: (v: IntervensiForm) => apiFetch('/eksekutif/intervensi', { method: 'POST', body: v }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['eksekutif-summary'] }); reset(); onClose() },
    onError: (e: unknown) => {
      if (e instanceof ApiError) setError('rencana_intervensi', { message: e.message })
    },
  })

  return (
    <Dialog open={!!target} onClose={onClose} title={`Tindak Lanjut: ${target?.nama_siswa ?? ''}`}>
      <form onSubmit={handleSubmit((v) => mut.mutate(v))} className="space-y-3">
        {mut.isError && <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700 dark:bg-red-950 dark:text-red-300">{(mut.error as Error).message}</div>}
        <div className="rounded-lg border border-[var(--border)] p-2 text-xs">Sinyal: {target?.sinyal_text}</div>
        <div>
          <label className="text-xs font-bold">Penanggung Jawab (PIC)</label>
          <Input {...register('penanggung_jawab')} />
          {errors.penanggung_jawab && <p className="text-xs text-red-600">{errors.penanggung_jawab.message}</p>}
        </div>
        <div>
          <label className="text-xs font-bold">Rencana Intervensi / Pendampingan</label>
          <Textarea rows={3} {...register('rencana_intervensi')} placeholder="Contoh: Home visit orang tua, remedial intensif, konseling BK" />
          {errors.rencana_intervensi && <p className="text-xs text-red-600">{errors.rencana_intervensi.message}</p>}
        </div>
        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" onClick={onClose}>Batal</Button>
          <Button type="submit" disabled={mut.isPending}>{mut.isPending ? 'Menyimpan…' : 'Simpan Rencana'}</Button>
        </div>
      </form>
    </Dialog>
  )
}
