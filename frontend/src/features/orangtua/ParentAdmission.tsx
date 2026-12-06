import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Bell, CheckCheck, Clock, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDate, PortalError, PortalLoading } from '../portal/PortalUi'
import type { PpdbParentNotification, PpdbTimelineStep } from '../public/types'

interface AdmissionItem {
  peserta_id: number
  no_peserta: string
  nama_lengkap: string
  nama_gelombang: string
  nama_jalur: string
  stage: string
  stage_label: string
  status_bayar: string
  status_berkas: string
  catatan_berkas: string | null
  status_kelulusan: string
  catatan_seleksi: string | null
  jadwal_seleksi: string | null
  status_daftar_ulang: string
  batas_daftar_ulang: string | null
  daftar_ulang_instructions: string | null
  is_official_student: boolean
  kelas_diterima: string | null
  timeline: PpdbTimelineStep[]
  unread_notifications: number
  preferences: { pref_whatsapp: boolean; pref_push: boolean; pref_in_app: boolean }
}

export function ParentAdmissionPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [selectedId, setSelectedId] = useState<number>(0)

  const listQuery = useQuery({
    queryKey: ['parent-admission-list'],
    queryFn: async () => (await apiFetch<{ items: AdmissionItem[]; total_unread: number }>('/orangtua/admission/list')).data,
    refetchInterval: 60000,
  })

  const items = listQuery.data?.items ?? []
  const active = items.find((i) => i.peserta_id === selectedId) ?? items[0] ?? null

  const notifQuery = useQuery({
    queryKey: ['parent-admission-notifs', active?.peserta_id ?? 0],
    queryFn: async () => (await apiFetch<{ items: PpdbParentNotification[]; unread_count: number; preferences: AdmissionItem['preferences'] }>(`/orangtua/admission/notifications?peserta_id=${active?.peserta_id}`)).data,
    enabled: Boolean(active),
  })

  const markReadMut = useMutation({
    mutationFn: (notificationId: number) =>
      apiFetch('/orangtua/admission/notifications/read', { method: 'POST', body: { peserta_id: active?.peserta_id, notification_id: notificationId } }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['parent-admission-list'] })
      qc.invalidateQueries({ queryKey: ['parent-admission-notifs'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const prefMut = useMutation({
    mutationFn: (prefs: Partial<AdmissionItem['preferences']>) =>
      apiFetch('/orangtua/admission/preferences', { method: 'POST', body: { peserta_id: active?.peserta_id, ...prefs } }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      qc.invalidateQueries({ queryKey: ['parent-admission-list'] })
      qc.invalidateQueries({ queryKey: ['parent-admission-notifs'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  if (listQuery.isLoading) return <PortalLoading />
  if (listQuery.error) return <PortalError message={(listQuery.error as Error).message} onRetry={() => void listQuery.refetch()} />
  if (!active) {
    return (
      <Card className="p-6">
        <EmptyState title="Belum ada data pendaftaran PPDB terhubung" description="Data pendaftaran PPDB anak yang terhubung dengan akun orang tua Anda akan muncul di sini." />
      </Card>
    )
  }

  const prefs = notifQuery.data?.preferences ?? active.preferences
  const unread = notifQuery.data?.unread_count ?? active.unread_notifications

  return (
    <div className="space-y-4">
      <Card className="p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div className="text-sm font-extrabold">{active.nama_lengkap}</div>
            <div className="text-xs text-[var(--muted)]">{active.no_peserta} • {active.nama_gelombang} • {active.nama_jalur}</div>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            {items.length > 1 && (
              <select value={active.peserta_id} onChange={(e) => setSelectedId(Number(e.target.value))} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs">
                {items.map((it) => <option key={it.peserta_id} value={it.peserta_id}>{it.nama_lengkap} ({it.no_peserta})</option>)}
              </select>
            )}
            <Badge tone={active.is_official_student ? 'success' : 'info'}>{active.stage_label}</Badge>
            <Button size="sm" variant="outline" onClick={() => { void listQuery.refetch(); void notifQuery.refetch() }}><RefreshCw size={12} /> Perbarui</Button>
          </div>
        </div>
        <div className="mt-3 grid gap-2 text-xs sm:grid-cols-3">
          <div className="rounded-lg bg-black/[0.02] p-2.5 dark:bg-white/[0.03]"><span className="text-[var(--muted)]">Jadwal Seleksi:</span><div className="font-bold">{active.jadwal_seleksi || 'Menunggu jadwal'}</div></div>
          <div className="rounded-lg bg-black/[0.02] p-2.5 dark:bg-white/[0.03]"><span className="text-[var(--muted)]">Batas Daftar Ulang:</span><div className="font-bold">{active.batas_daftar_ulang ? formatDate(active.batas_daftar_ulang) : 'Sesuai panitia'}</div></div>
          <div className="rounded-lg bg-black/[0.02] p-2.5 dark:bg-white/[0.03]"><span className="text-[var(--muted)]">Status Seleksi:</span><div className="font-bold uppercase">{active.status_kelulusan}</div></div>
        </div>
      </Card>

      <Card className="p-4">
        <div className="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-teal-nos"><Clock size={14} /> Timeline Pendaftaran</div>
        <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
          {active.timeline.map((step, idx) => (
            <div key={step.key} className={`rounded-xl border p-3 text-xs ${step.state === 'done' ? 'border-emerald-500/40 bg-emerald-500/5' : step.state === 'attention' ? 'border-amber-500/40 bg-amber-500/10' : 'border-[var(--border)]'}`}>
              <div className="flex items-center justify-between font-bold">
                <span>{idx + 1}. {step.label}</span>
                <Badge tone={step.state === 'done' ? 'success' : step.state === 'attention' ? 'warning' : 'neutral'}>{step.state}</Badge>
              </div>
              <p className="mt-1 text-[11px] text-[var(--muted)]">{step.note}</p>
            </div>
          ))}
        </div>
      </Card>

      <Card className="p-4 text-xs">
        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border)] pb-2.5">
          <div className="flex items-center gap-2 font-bold"><Bell size={14} className="text-teal-nos" /> Notifikasi Pendaftaran {unread > 0 && <Badge tone="warning">{unread} baru</Badge>}</div>
          {unread > 0 && <Button size="sm" variant="outline" onClick={() => markReadMut.mutate(0)}><CheckCheck size={12} /> Tandai Semua Dibaca</Button>}
        </div>
        <div className="mt-2.5 flex flex-wrap gap-4 rounded-lg bg-black/[0.02] p-2.5 dark:bg-white/[0.03]">
          <label className="flex items-center gap-1.5 font-semibold"><input type="checkbox" checked={prefs.pref_whatsapp} onChange={(e) => prefMut.mutate({ pref_whatsapp: e.target.checked })} /> WhatsApp</label>
          <label className="flex items-center gap-1.5 font-semibold"><input type="checkbox" checked={prefs.pref_push} onChange={(e) => prefMut.mutate({ pref_push: e.target.checked })} /> Push Android</label>
          <label className="flex items-center gap-1.5 font-semibold"><input type="checkbox" checked={prefs.pref_in_app} onChange={(e) => prefMut.mutate({ pref_in_app: e.target.checked })} /> In-App</label>
        </div>
        <div className="mt-2 divide-y divide-[var(--border)]">
          {(notifQuery.data?.items ?? []).length === 0 && <p className="py-4 text-center text-[var(--muted)]">Belum ada notifikasi.</p>}
          {(notifQuery.data?.items ?? []).map((n) => (
            <div key={n.id} className="flex items-start justify-between gap-2 py-2.5">
              <div>
                <div className="font-bold">{!n.is_read && <span className="mr-1.5 inline-block h-2 w-2 rounded-full bg-teal-nos" />}{n.title}</div>
                <p className="mt-0.5 text-[var(--muted)]">{n.body}</p>
                <span className="text-[10px] text-[var(--muted)]">{formatDate(n.created_at)}</span>
              </div>
              {!n.is_read && <Button size="sm" variant="outline" onClick={() => markReadMut.mutate(n.id)}>Dibaca</Button>}
            </div>
          ))}
        </div>
      </Card>
    </div>
  )
}
