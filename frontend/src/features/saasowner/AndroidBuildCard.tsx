import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, Loader2, RefreshCw, Smartphone } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'

type BuildStatus = 'none' | 'pending' | 'building' | 'ready' | 'failed'

interface BuildState {
  status: BuildStatus
  triggered_at: string | null
  completed_at: string | null
  apk_siswa_size: number | null
  apk_guru_size: number | null
  apk_orangtua_size: number | null
}

type DownloadRole = 'siswa' | 'guru' | 'orangtua'

const ROLE_LABELS: Record<DownloadRole, string> = {
  siswa: 'APK Siswa',
  guru: 'APK Guru',
  orangtua: 'APK Orang Tua',
}

const POLL_INTERVAL_MS = 10_000

function formatBytes(bytes: number | null): string {
  if (bytes === null || bytes <= 0) return ''
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

function formatDateTime(iso: string | null): string {
  if (!iso) return '—'
  try {
    return new Intl.DateTimeFormat('id-ID', {
      day: '2-digit', month: 'short', year: 'numeric',
      hour: '2-digit', minute: '2-digit',
    }).format(new Date(iso))
  } catch {
    return iso
  }
}

export function AndroidBuildCard({ kode }: { kode: string }) {
  const qc = useQueryClient()
  const queryKey = useMemo(() => ['android-build', kode], [kode])

  // Polling state
  const pollingRef = useRef<ReturnType<typeof setTimeout> | null>(null)
  const [confirmBuild, setConfirmBuild] = useState(false)
  const [confirmRetry, setConfirmRetry] = useState(false)
  const [downloadingRole, setDownloadingRole] = useState<DownloadRole | null>(null)
  const [downloadError, setDownloadError] = useState('')

  const statusQuery = useQuery({
    queryKey,
    queryFn: async () =>
      (await apiFetch<BuildState>(`/saasowner/tenants/${kode}/android-build/status`)).data,
    staleTime: 0,
  })

  const status = statusQuery.data?.status ?? 'none'
  const isActive = status === 'pending' || status === 'building'

  // Auto-poll while pending/building
  const schedulePoll = useCallback(() => {
    pollingRef.current = setTimeout(() => {
      void qc.invalidateQueries({ queryKey })
    }, POLL_INTERVAL_MS)
  }, [qc, queryKey])

  useEffect(() => {
    if (pollingRef.current) {
      clearTimeout(pollingRef.current)
      pollingRef.current = null
    }
    if (isActive) {
      schedulePoll()
    }
    return () => {
      if (pollingRef.current) clearTimeout(pollingRef.current)
    }
  }, [isActive, schedulePoll])

  const triggerBuild = useMutation({
    mutationFn: () =>
      apiFetch(`/saasowner/tenants/${kode}/android-build`, { method: 'POST' }),
    onSuccess: () => {
      setConfirmBuild(false)
      void qc.invalidateQueries({ queryKey })
    },
  })

  const retryBuild = useMutation({
    mutationFn: () =>
      apiFetch(`/saasowner/tenants/${kode}/android-build/retry`, { method: 'POST' }),
    onSuccess: () => {
      setConfirmRetry(false)
      void qc.invalidateQueries({ queryKey })
    },
  })

  async function handleDownload(role: DownloadRole) {
    setDownloadingRole(role)
    setDownloadError('')
    try {
      const res = await apiFetch<{ url: string; expires_at: string }>(
        `/saasowner/tenants/${kode}/android-build/download?role=${role}`,
      )
      window.open(res.data.url, '_blank', 'noopener,noreferrer')
    } catch (err) {
      setDownloadError((err as Error).message)
    } finally {
      setDownloadingRole(null)
    }
  }

  const data = statusQuery.data

  return (
    <Card className="border-slate-700 bg-slate-900 p-4 space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex items-center gap-2">
          <Smartphone size={16} className="text-teal-400" />
          <CardHeader>Build APK Android</CardHeader>
        </div>
        {isActive && (
          <div
            role="status"
            aria-live="polite"
            aria-label="Build sedang berjalan"
            className="flex items-center gap-1.5 text-xs text-amber-300"
          >
            <Loader2 size={14} className="animate-spin" aria-hidden="true" />
            <span>{status === 'pending' ? 'Menunggu giliran…' : 'Sedang build…'}</span>
          </div>
        )}
        {status === 'ready' && (
          <span className="rounded-full border border-emerald-700 bg-emerald-950/60 px-2 py-0.5 text-xs font-semibold text-emerald-300">
            ✓ APK Siap
          </span>
        )}
        {status === 'failed' && (
          <span className="rounded-full border border-red-700 bg-red-950/60 px-2 py-0.5 text-xs font-semibold text-red-300">
            ✗ Build Gagal
          </span>
        )}
      </div>

      {/* Status info */}
      {data && data.triggered_at && (
        <div className="text-xs text-slate-400 space-y-0.5">
          <div>Terakhir dipicu: {formatDateTime(data.triggered_at)}</div>
          {data.completed_at && <div>Selesai: {formatDateTime(data.completed_at)}</div>}
        </div>
      )}

      {statusQuery.isLoading && (
        <p className="text-xs text-slate-400">Memuat status build…</p>
      )}
      {statusQuery.error && (
        <div role="alert" className="rounded-lg border border-red-700/60 bg-red-950/40 px-3 py-2 text-xs text-red-300">
          {(statusQuery.error as Error).message}
        </div>
      )}

      {/* Trigger / Retry section */}
      <div className="flex flex-wrap gap-2">
        {status !== 'failed' && (
          <Button
            size="sm"
            variant="primary"
            disabled={isActive || triggerBuild.isPending}
            onClick={() => setConfirmBuild(true)}
            aria-label="Buka konfirmasi build APK"
            className="min-h-[44px] rounded-xl"
          >
            {isActive ? (
              <>
                <Loader2 size={14} className="animate-spin" aria-hidden="true" />
                <span className="ml-1">Build Berjalan…</span>
              </>
            ) : (
              'Build APK'
            )}
          </Button>
        )}
        {status === 'failed' && (
          <Button
            size="sm"
            variant="danger"
            disabled={retryBuild.isPending}
            onClick={() => setConfirmRetry(true)}
            aria-label="Buka konfirmasi retry build APK"
            className="min-h-[44px] rounded-xl"
          >
            <RefreshCw size={14} aria-hidden="true" />
            <span className="ml-1">Retry Build</span>
          </Button>
        )}
      </div>

      {/* API errors */}
      {triggerBuild.error && (
        <div role="alert" className="rounded-lg border border-red-700/60 bg-red-950/40 px-3 py-2 text-xs text-red-300">
          {(triggerBuild.error as Error).message}
        </div>
      )}
      {retryBuild.error && (
        <div role="alert" className="rounded-lg border border-red-700/60 bg-red-950/40 px-3 py-2 text-xs text-red-300">
          {(retryBuild.error as Error).message}
        </div>
      )}

      {/* Download section — only when ready */}
      {status === 'ready' && (
        <div className="space-y-3 rounded-xl border border-slate-700 bg-slate-800/60 p-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <span className="text-xs font-semibold text-slate-200">Unduh APK</span>
            <span className="rounded-lg border border-amber-700/60 bg-amber-950/40 px-2 py-0.5 text-[11px] text-amber-300">
              ⚠ Link berlaku 15 menit setelah dibuka
            </span>
          </div>
          <div className="flex flex-wrap gap-2">
            {(['siswa', 'guru', 'orangtua'] as DownloadRole[]).map((role) => {
              const sizeKey = `apk_${role}_size` as keyof BuildState
              const sizeVal = data?.[sizeKey] as number | null | undefined
              const isLoading = downloadingRole === role
              return (
                <button
                  key={role}
                  type="button"
                  disabled={isLoading || downloadingRole !== null}
                  onClick={() => void handleDownload(role)}
                  aria-label={`Unduh ${ROLE_LABELS[role]}`}
                  className="flex min-h-[44px] min-w-[44px] items-center gap-2 rounded-xl border border-slate-600 bg-slate-900 px-4 py-2 text-xs font-medium text-slate-200 transition hover:border-teal-500/60 hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {isLoading ? (
                    <Loader2 size={14} className="animate-spin" aria-hidden="true" />
                  ) : (
                    <Download size={14} aria-hidden="true" />
                  )}
                  <span>
                    {ROLE_LABELS[role]}
                    {sizeVal ? ` (${formatBytes(sizeVal)})` : ''}
                  </span>
                </button>
              )
            })}
          </div>
          {downloadError && (
            <div role="alert" className="rounded-lg border border-red-700/60 bg-red-950/40 px-3 py-2 text-xs text-red-300">
              {downloadError}
            </div>
          )}
        </div>
      )}

      {/* Confirm: trigger build */}
      <ConfirmDialog
        open={confirmBuild}
        onClose={() => setConfirmBuild(false)}
        onConfirm={() => triggerBuild.mutate()}
        loading={triggerBuild.isPending}
        title="Build APK Android"
        description={`Mulai build 3 APK white-label (Siswa, Guru, Orang Tua) untuk tenant "${kode}"? Build berlangsung di background dan bisa memakan beberapa menit.`}
        confirmLabel="Ya, Build Sekarang"
        variant="primary"
      />

      {/* Confirm: retry build */}
      <ConfirmDialog
        open={confirmRetry}
        onClose={() => setConfirmRetry(false)}
        onConfirm={() => retryBuild.mutate()}
        loading={retryBuild.isPending}
        title="Retry Build APK"
        description={`Ulangi proses build APK untuk tenant "${kode}"? Build sebelumnya gagal dan akan digantikan.`}
        confirmLabel="Ya, Retry Build"
        variant="danger"
      />
    </Card>
  )
}
