import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { apiFetch } from '../lib/api-client'
import type { BootstrapData } from '../types/api'
import AppShell from './AppShell'
import ExecutiveDashboardPage from '../features/eksekutif/ExecutiveDashboardPage'
import { Skeleton } from '../components/ui/ui'

const AiStudioPage = lazy(() => import('../features/ai-studio/AiStudioPage'))
const PresensiPage = lazy(() => import('../features/presensi/PresensiPage'))
const KeuanganPage = lazy(() => import('../features/keuangan/KeuanganPage'))
const KurikulumPage = lazy(() => import('../features/kurikulum/KurikulumPage'))
const DataMasterPage = lazy(() => import('../features/master/DataMasterPage'))
const CbtPage = lazy(() => import('../features/cbt/CbtPage'))
const RaporPage = lazy(() => import('../features/rapor/RaporPage'))
const BkPage = lazy(() => import('../features/bk/BkPage'))
const PerpustakaanPage = lazy(() => import('../features/perpustakaan/PerpustakaanPage'))
const SarprasPage = lazy(() => import('../features/sarpras/SarprasPage'))
const HumasPage = lazy(() => import('../features/humas/HumasPage'))
const UsersPage = lazy(() => import('../features/users/UsersPage'))
const KesiswaanPage = lazy(() => import('../features/kesiswaan/KesiswaanPage'))

const PageFallback = () => <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>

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
          element={<Suspense fallback={<PageFallback />}><AiStudioPage boot={data} /></Suspense>}
        />
        <Route
          path="presensi"
          element={<Suspense fallback={<PageFallback />}><PresensiPage boot={data} /></Suspense>}
        />
        <Route
          path="keuangan"
          element={<Suspense fallback={<PageFallback />}><KeuanganPage boot={data} /></Suspense>}
        />
        <Route
          path="kurikulum"
          element={<Suspense fallback={<PageFallback />}><KurikulumPage boot={data} /></Suspense>}
        />
        <Route
          path="master"
          element={<Suspense fallback={<PageFallback />}><DataMasterPage boot={data} /></Suspense>}
        />
        <Route
          path="cbt"
          element={<Suspense fallback={<PageFallback />}><CbtPage boot={data} /></Suspense>}
        />
        <Route
          path="rapor"
          element={<Suspense fallback={<PageFallback />}><RaporPage boot={data} /></Suspense>}
        />
        <Route
          path="bk"
          element={<Suspense fallback={<PageFallback />}><BkPage boot={data} /></Suspense>}
        />
        <Route
          path="perpustakaan"
          element={<Suspense fallback={<PageFallback />}><PerpustakaanPage /></Suspense>}
        />
        <Route
          path="sarpras"
          element={<Suspense fallback={<PageFallback />}><SarprasPage /></Suspense>}
        />
        <Route
          path="humas"
          element={<Suspense fallback={<PageFallback />}><HumasPage /></Suspense>}
        />
        <Route
          path="users"
          element={<Suspense fallback={<PageFallback />}><UsersPage boot={data} /></Suspense>}
        />
        <Route
          path="kesiswaan"
          element={<Suspense fallback={<PageFallback />}><KesiswaanPage /></Suspense>}
        />
        <Route path="*" element={<div className="p-6">Halaman tidak ditemukan.</div>} />
      </Route>
    </Routes>
  )
}
