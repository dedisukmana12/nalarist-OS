import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { apiFetch } from '../lib/api-client'
import type { BootstrapData } from '../types/api'
import AppShell from './AppShell'
import ExecutiveDashboardPage from '../features/eksekutif/ExecutiveDashboardPage'
import { Skeleton } from '../components/ui/ui'

const AiStudioPage = lazy(() => import('../features/ai-studio/AiStudioPage'))

export default function App() {
  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ['bootstrap'],
    queryFn: async () => (await apiFetch<BootstrapData>('/bootstrap')).data,
  })

  if (isLoading) {
    return <div className="p-8 space-y-3"><Skeleton className="h-10 w-64" /><Skeleton className="h-40 w-full" /></div>
  }
  if (error || !data) {
    return (
      <div className="mx-auto mt-16 max-w-md rounded-xl border border-[var(--border)] bg-[var(--surface)] p-6 text-center shadow-sm">
        <div className="mb-1 font-bold text-red-600">Gagal memuat aplikasi</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message ?? 'Terjadi kesalahan.'}</p>
        <div className="flex justify-center gap-2">
          <button onClick={() => refetch()} className="cursor-pointer rounded-lg bg-teal-nos px-4 py-2 text-sm font-semibold text-white">Coba Lagi</button>
          <a href="/dashboard" className="rounded-lg border border-[var(--border)] px-4 py-2 text-sm font-semibold">Tampilan Klasik</a>
        </div>
      </div>
    )
  }

  return (
    <Routes>
      <Route element={<AppShell boot={data} />}>
        <Route index element={<Navigate to="eksekutif" replace />} />
        <Route path="eksekutif" element={<ExecutiveDashboardPage boot={data} />} />
        <Route
          path="ai-studio"
          element={
            <Suspense fallback={<div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>}>
              <AiStudioPage boot={data} />
            </Suspense>
          }
        />
        <Route path="*" element={<div className="p-6">Halaman tidak ditemukan.</div>} />
      </Route>
    </Routes>
  )
}
