import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarClock, KeyRound, RefreshCw, Save } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'
import type { CbtOverview } from './types'

export function OverviewTab({ boot, overview, onNotice }: { boot: BootstrapData; overview: CbtOverview; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const canManage = boot.user.permissions.cbt.manage
  const [auto, setAuto] = useState(false)
  const [jarak, setJarak] = useState(15)
  const tokenQuery = useQuery({
    queryKey: ['cbt-token'],
    queryFn: async () => apiFetch<{ token: string; auto: number; jarak: number; updated: string | null }>('/cbt/token'),
    enabled: overview.stats.token_visible,
  })
  const refresh = useMutation({
    mutationFn: () => apiFetch<{ token: string }>('/cbt/token/refresh', { method: 'POST', body: {} }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['cbt-overview'] }); qc.invalidateQueries({ queryKey: ['cbt-token'] }); onNotice(`Token baru: ${response.data.token}`) },
  })
  const saveSettings = useMutation({
    mutationFn: () => apiFetch('/cbt/token/settings', { method: 'POST', body: { auto, jarak } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['cbt-token'] }); onNotice('Pengaturan token berhasil disimpan.') },
  })
  const token = tokenQuery.data?.data
  useEffect(() => {
    if (!token) return
    setAuto(Boolean(token.auto))
    setJarak(token.jarak || 15)
  }, [token?.auto, token?.jarak])

  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[
          ['Bank Soal', overview.stats.total_bank],
          ['Butir Soal', overview.stats.total_soal.toLocaleString('id-ID')],
          ['Jadwal Aktif', overview.stats.jadwal_aktif],
        ].map(([label, value]) => <Card key={label} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}
        <Card className="p-4">
          <div className="flex items-center justify-between gap-2">
            <div><div className="text-xs font-semibold text-[var(--muted)]">Token Ujian</div><div className="mt-1 text-2xl font-extrabold tracking-[0.2em] text-teal-nos">{token?.token ?? overview.stats.token_aktif}</div></div>
            {canManage && <Button size="sm" variant="outline" onClick={() => refresh.mutate()} disabled={refresh.isPending}><RefreshCw size={14} className={refresh.isPending ? 'animate-spin' : ''} /> Baru</Button>}
          </div>
          {tokenQuery.isLoading && overview.stats.token_visible && <Skeleton className="mt-2 h-3 w-32" />}
        </Card>
      </div>

      {canManage && overview.stats.token_visible && (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-3">
            <span className="flex items-center gap-2"><KeyRound size={16} /> Kontrol Token Manual & Otomatis</span>
            <Badge tone={token?.auto ? 'success' : 'neutral'}>{token?.auto ? 'Otomatis' : 'Manual'}</Badge>
          </CardHeader>
          <div className="flex flex-wrap items-end gap-3 p-4">
            <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" checked={auto} onChange={(event) => setAuto(event.target.checked)} className="h-4 w-4" /> Rotasi otomatis</label>
            <label className="w-40 text-xs font-semibold">Interval (menit)<Input className="mt-1" type="number" min={1} max={1440} value={jarak} onChange={(event) => setJarak(Number(event.target.value))} /></label>
            <Button size="sm" onClick={() => saveSettings.mutate()} disabled={saveSettings.isPending}><Save size={14} /> Simpan Pengaturan</Button>
            {(refresh.error || saveSettings.error) && <span className="text-xs font-semibold text-red-600">{(refresh.error as Error | null)?.message || (saveSettings.error as Error | null)?.message}</span>}
          </div>
        </Card>
      )}

      <Card>
        <CardHeader className="flex items-center gap-2"><CalendarClock size={16} /> Jadwal Ujian Terbaru</CardHeader>
        <div className="divide-y divide-[var(--border)]">
          {overview.jadwal_list.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada jadwal ujian.</div>}
          {overview.jadwal_list.slice(0, 8).map((schedule) => (
            <div key={schedule.id_jadwal} className="flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
              <div><div className="font-bold">{schedule.bank_kode || `#${schedule.id_jadwal}`} — {schedule.nama_mapel || schedule.bank_nama || 'Ujian CBT'}</div><div className="text-xs text-[var(--muted)]">{schedule.tgl_mulai} s/d {schedule.tgl_selesai} • {schedule.durasi_ujian} menit • {schedule.nama_jenis || '-'}</div></div>
              <Badge tone={Number(schedule.status) === 1 ? 'success' : 'neutral'}>{Number(schedule.status) === 1 ? 'Aktif' : 'Nonaktif'}</Badge>
            </div>
          ))}
        </div>
      </Card>
    </div>
  )
}
