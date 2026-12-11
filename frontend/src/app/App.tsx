import { lazy, Suspense, type ReactNode } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { apiFetch } from '../lib/api-client'
import type { BootstrapData, ModulePermission, PermissionModule } from '../types/api'
import { canAccessModule } from './permissions'
import AppShell from './AppShell'
import { ProtectedRoute } from './ProtectedRoute'
import ExecutiveDashboardPage from '../features/eksekutif/ExecutiveDashboardPage'
import { Skeleton } from '../components/ui/ui'

const AiStudioPage = lazy(() => import('../features/ai-studio/AiStudioPage'))
const PresensiPage = lazy(() => import('../features/presensi/PresensiPage'))
const MessengerPage = lazy(() => import('../features/messenger/MessengerPage').then((m) => ({ default: m.MessengerPage })))
const SdmPage = lazy(() => import('../features/sdm/SdmPage'))
const ElearningPage = lazy(() => import('../features/elearning/ElearningPage'))
const KeuanganPage = lazy(() => import('../features/keuangan/KeuanganPage'))
const KeuanganInstitusiPage = lazy(() => import('../features/keuangan-institusi/KeuanganInstitusiPage'))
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
const PpdbAdminPage = lazy(() => import('../features/ppdb/PpdbAdminPage'))
const MyReferralPage = lazy(() => import('../features/ppdb/MyReferralPage'))
const OperasionalPage = lazy(() => import('../features/operasional/OperasionalPage'))
const WebprofilePage = lazy(() => import('../features/webprofile/WebprofilePage'))
const SettingsHubPage = lazy(() => import('../features/settings/SettingsHubPage'))
const SupportHelpPage = lazy(() => import('../features/settings/SupportHelpPage'))
const PublicApp = lazy(() => import('../features/public/PublicApp'))
const SiswaPortal = lazy(() => import('../features/siswa/SiswaPortal'))
const OrangtuaPortal = lazy(() => import('../features/orangtua/OrangtuaPortal'))
const SaasOwnerPage = lazy(() => import('../features/saasowner/SaasOwnerPage'))
const HomeLauncherPage = lazy(() => import('../features/home/HomeLauncherPage'))
const SaasLandingPage = lazy(() => import('../features/public/SaasLandingPage'))

const PageFallback = () => <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>

function AuthenticatedApp() {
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
        </div>
      </div>
    )
  }

  const guarded = (module: PermissionModule, node: ReactNode, ability: keyof ModulePermission = 'view') => (
    <ProtectedRoute boot={data} module={module} ability={ability}>{node}</ProtectedRoute>
  )
  return (
    <Routes>
      <Route element={<AppShell boot={data} />}>
        <Route
          index
          element={data.user.role === 'siswa'
            ? <Navigate to="siswa" replace />
            : data.user.role === 'orangtua'
              ? <Navigate to="orangtua" replace />
              : <Suspense fallback={<PageFallback />}><HomeLauncherPage boot={data} /></Suspense>}
        />
        <Route path="eksekutif" element={guarded('eksekutif', <ExecutiveDashboardPage boot={data} />)} />
        <Route
          path="ai-studio"
          element={guarded('ai_studio', <Suspense fallback={<PageFallback />}><AiStudioPage boot={data} /></Suspense>)}
        />
        <Route
          path="presensi"
          element={guarded('presensi', <Suspense fallback={<PageFallback />}><PresensiPage boot={data} /></Suspense>)}
        />
        <Route
          path="pesan"
          element={guarded('presensi', <Suspense fallback={<PageFallback />}><MessengerPage /></Suspense>)}
        />
        <Route
          path="sdm"
          element={guarded('sdm', <Suspense fallback={<PageFallback />}><SdmPage boot={data} /></Suspense>)}
        />
        <Route
          path="elearning"
          element={guarded('elearning', <Suspense fallback={<PageFallback />}><ElearningPage boot={data} /></Suspense>)}
        />
        <Route
          path="keuangan"
          element={guarded('keuangan', <Suspense fallback={<PageFallback />}><KeuanganPage boot={data} /></Suspense>, canAccessModule(data, 'keuangan', 'view') ? 'view' : 'kas_kelas')}
        />
        <Route
          path="keuangan-institusi"
          element={guarded('keuangan_institusi', <Suspense fallback={<PageFallback />}><KeuanganInstitusiPage boot={data} /></Suspense>)}
        />
        <Route
          path="kurikulum"
          element={guarded('kurikulum', <Suspense fallback={<PageFallback />}><KurikulumPage boot={data} /></Suspense>)}
        />
        <Route
          path="master"
          element={guarded('master', <Suspense fallback={<PageFallback />}><DataMasterPage boot={data} /></Suspense>)}
        />
        <Route
          path="ppdb"
          element={guarded('kesiswaan', <Suspense fallback={<PageFallback />}><PpdbAdminPage boot={data} /></Suspense>, 'manage')}
        />
        <Route
          path="referral-saya"
          element={<Suspense fallback={<PageFallback />}><MyReferralPage boot={data} /></Suspense>}
        />
        <Route
          path="cbt"
          element={guarded('cbt', <Suspense fallback={<PageFallback />}><CbtPage boot={data} /></Suspense>)}
        />
        <Route
          path="rapor"
          element={guarded('rapor', <Suspense fallback={<PageFallback />}><RaporPage boot={data} /></Suspense>)}
        />
        <Route
          path="bk"
          element={guarded('bk', <Suspense fallback={<PageFallback />}><BkPage boot={data} /></Suspense>)}
        />
        <Route
          path="perpustakaan"
          element={guarded('perpustakaan', <Suspense fallback={<PageFallback />}><PerpustakaanPage /></Suspense>)}
        />
        <Route
          path="sarpras"
          element={guarded('sarpras', <Suspense fallback={<PageFallback />}><SarprasPage /></Suspense>)}
        />
        <Route
          path="humas"
          element={guarded('humas', <Suspense fallback={<PageFallback />}><HumasPage /></Suspense>)}
        />
        <Route
          path="users"
          element={guarded('users', <Suspense fallback={<PageFallback />}><UsersPage boot={data} /></Suspense>)}
        />
        <Route
          path="kesiswaan"
          element={guarded('kesiswaan', <Suspense fallback={<PageFallback />}><KesiswaanPage boot={data} /></Suspense>)}
        />
        <Route
          path="operasional"
          element={guarded('operasional', <Suspense fallback={<PageFallback />}><OperasionalPage boot={data} /></Suspense>)}
        />
        <Route
          path="webprofile"
          element={guarded('webprofile', <Suspense fallback={<PageFallback />}><WebprofilePage /></Suspense>)}
        />
        <Route
          path="pengaturan"
          element={guarded('settings', <Suspense fallback={<PageFallback />}><SettingsHubPage boot={data} /></Suspense>)}
        />
        <Route
          path="bantuan"
          element={<Suspense fallback={<PageFallback />}><SupportHelpPage boot={data} /></Suspense>}
        />
        <Route path="siswa/ujian/:idJadwal" element={guarded('siswa', <Suspense fallback={<PageFallback />}><SiswaPortal boot={data} /></Suspense>)} />
        <Route path="siswa/*" element={guarded('siswa', <Suspense fallback={<PageFallback />}><SiswaPortal boot={data} /></Suspense>)} />
        <Route path="orangtua/*" element={guarded('orangtua', <Suspense fallback={<PageFallback />}><OrangtuaPortal boot={data} /></Suspense>)} />
        <Route path="*" element={<div className="p-6">Halaman tidak ditemukan.</div>} />
      </Route>
    </Routes>
  )
}

export default function App() {
  const path = window.location.pathname.replace(/\/+$/, '')
  const isAppPath = path === '/app' || path.startsWith('/app/')
  if (!isAppPath) return <Suspense fallback={<PageFallback />}><SaasLandingPage /></Suspense>
  const isPublic = path === '/app/public' || path.startsWith('/app/public/')
  const isSaasOwner = path === '/app/saasowner' || path.startsWith('/app/saasowner/')
  if (isPublic) return <Suspense fallback={<PageFallback />}><PublicApp /></Suspense>
  if (isSaasOwner) return <Suspense fallback={<PageFallback />}><SaasOwnerPage /></Suspense>
  return <AuthenticatedApp />
}
