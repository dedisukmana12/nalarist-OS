import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpen, RefreshCw, CheckCircle2, FileCheck2, ClipboardList, ExternalLink, Check, RotateCcw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Skeleton } from '../../components/ui/ui'

interface KurikulumOverview {
  dokumen: { id: number; judul: string; mode_naungan: string; status: string; updated_at: string | null }
  progress: { percent?: number; total_bab?: number; selesai_bab?: number }
  babs: Array<{ id: number; nomor_bab?: string; judul_bab?: string; status?: string }>
  proker_stats: Record<string, number>
  proker_list: Array<{ id: number; nama_program?: string; siklus?: string; status?: string }>
  perangkat_stats: Record<string, number>
  perangkat_list: Array<{
    id: number; judul?: string; jenis?: string; fase?: string; tingkat?: string
    nama_guru?: string; nama_mapel?: string; status_verifikasi?: string
  }>
  cp_bank_count: number
}

export default function KurikulumPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'perangkat' | 'dokumen' | 'proker'>('perangkat')
  const [notice, setNotice] = useState<string | null>(null)

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['kurikulum-overview'],
    queryFn: async () => (await apiFetch<KurikulumOverview>('/kurikulum/overview')).data,
  })

  const verifyMut = useMutation({
    mutationFn: (v: { id: number; status_verifikasi: 'disahkan' | 'revisi' }) =>
      apiFetch('/kurikulum/perangkat/verify', { method: 'POST', body: v }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['kurikulum-overview'] })
      setNotice(res.message)
    },
  })

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Kurikulum</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const canVerify = boot.user.role === 'admin' || boot.user.jabatan?.is_kepsek || boot.user.jabatan?.is_waka

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <BookOpen size={20} className="text-teal-nos" /> Kurikulum & Perangkat Ajar
          </h1>
          <p className="text-sm text-[var(--muted)]">
            {data.dokumen.judul} ({data.dokumen.mode_naungan.toUpperCase()}) • {boot.school.nama}
          </p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/kurikulum/editor" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Editor KURMA/KSP <ExternalLink size={12} />
          </a>
          <a href="/kurikulum/export_docx" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Ekspor DOCX <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      {notice && (
        <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm text-emerald-700 dark:text-emerald-300">
          {notice}
        </div>
      )}

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Progres Dokumen Induk</div>
          <div className="mt-1 text-2xl font-extrabold">{data.progress?.percent ?? 0}%</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Status: {data.dokumen.status}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Perangkat Ajar Guru</div>
          <div className="mt-1 text-2xl font-extrabold">{data.perangkat_list?.length ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Disahkan: {data.perangkat_stats?.disahkan ?? 0}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Bank CP Resmi 2025</div>
          <div className="mt-1 text-2xl font-extrabold">{data.cp_bank_count}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">BSKAP 046/2025 & KMA 1503</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Program Kerja Kurikulum</div>
          <div className="mt-1 text-2xl font-extrabold">{data.proker_list?.length ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Selesai: {data.proker_stats?.selesai ?? 0}</div>
        </Card>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'perangkat' ? 'primary' : 'outline'} onClick={() => setTab('perangkat')}>
          <FileCheck2 size={14} /> Perangkat Ajar ({data.perangkat_list?.length ?? 0})
        </Button>
        <Button size="sm" variant={tab === 'dokumen' ? 'primary' : 'outline'} onClick={() => setTab('dokumen')}>
          <CheckCircle2 size={14} /> Bab KURMA/KSP ({data.babs?.length ?? 0})
        </Button>
        <Button size="sm" variant={tab === 'proker' ? 'primary' : 'outline'} onClick={() => setTab('proker')}>
          <ClipboardList size={14} /> Program Kerja ({data.proker_list?.length ?? 0})
        </Button>
      </div>

      {tab === 'perangkat' && (
        <Card>
          <CardHeader>Verifikasi Perangkat Ajar Guru (ATP, Prota, Promes, Modul Ajar)</CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Judul & Jenis</th>
                  <th className="px-4 py-2">Guru / Mapel</th>
                  <th className="px-4 py-2">Status</th>
                  {canVerify && <th className="px-4 py-2 text-right">Verifikasi</th>}
                </tr>
              </thead>
              <tbody>
                {(data.perangkat_list ?? []).length === 0 ? (
                  <tr><td colSpan={canVerify ? 4 : 3} className="py-8 text-center text-[var(--muted)]">Belum ada perangkat ajar yang diajukan.</td></tr>
                ) : (data.perangkat_list ?? []).map((p) => (
                  <tr key={p.id} className="border-t border-[var(--border)]">
                    <td className="px-4 py-2.5"><div className="font-bold">{p.judul ?? '-'}</div><div className="text-xs text-[var(--muted)]">{p.jenis?.toUpperCase()} • Fase {p.fase}</div></td>
                    <td className="px-4 py-2.5 text-xs">{p.nama_guru ?? '-'} • {p.nama_mapel ?? '-'}</td>
                    <td className="px-4 py-2.5">
                      <Badge tone={p.status_verifikasi === 'disahkan' ? 'success' : p.status_verifikasi === 'revisi' ? 'danger' : 'warning'}>
                        {p.status_verifikasi ?? 'draft'}
                      </Badge>
                    </td>
                    {canVerify && (
                      <td className="px-4 py-2.5 text-right">
                        <div className="inline-flex gap-1.5">
                          {p.status_verifikasi !== 'disahkan' && (
                            <Button size="sm" variant="success" disabled={verifyMut.isPending} onClick={() => verifyMut.mutate({ id: p.id, status_verifikasi: 'disahkan' })}>
                              <Check size={12} /> Sahkan
                            </Button>
                          )}
                          {p.status_verifikasi !== 'revisi' && (
                            <Button size="sm" variant="outline" disabled={verifyMut.isPending} onClick={() => verifyMut.mutate({ id: p.id, status_verifikasi: 'revisi' })}>
                              <RotateCcw size={12} /> Revisi
                            </Button>
                          )}
                        </div>
                      </td>
                    )}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'dokumen' && (
        <Card>
          <CardHeader>Struktur Bab Dokumen Induk</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {(data.babs ?? []).map((b) => (
              <div key={b.id} className="flex items-center justify-between p-3.5 text-sm">
                <div className="font-bold">{b.nomor_bab ? `${b.nomor_bab} — ` : ''}{b.judul_bab ?? '-'}</div>
                <Badge tone={b.status === 'selesai' ? 'success' : 'neutral'}>{b.status ?? 'draft'}</Badge>
              </div>
            ))}
          </div>
        </Card>
      )}

      {tab === 'proker' && (
        <Card>
          <CardHeader>Program Kerja Kurikulum</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {(data.proker_list ?? []).length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada program kerja tercatat.</div>}
            {(data.proker_list ?? []).map((pr) => (
              <div key={pr.id} className="flex items-center justify-between p-3.5 text-sm">
                <div><div className="font-bold">{pr.nama_program ?? '-'}</div><div className="text-xs text-[var(--muted)]">{pr.siklus ?? '-'}</div></div>
                <Badge tone={pr.status === 'selesai' ? 'success' : 'info'}>{pr.status ?? 'rencana'}</Badge>
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
