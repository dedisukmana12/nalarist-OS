import { Navigate, Route, Routes } from 'react-router-dom'
import PublicLayout from './PublicLayout'
import PortalPage from './PortalPage'
import PortalPostPage from './PortalPostPage'
import PpdbPage from './PpdbPage'
import PpdbReferralPortalPage from './PpdbReferralPortalPage'
import AlumniPage from './AlumniPage'
import SuratVerificationPage from './SuratVerificationPage'
import SaasLandingPage from './SaasLandingPage'
import PartnerPortalPage from './PartnerPortalPage'

const PLATFORM_HOSTS = [
  String(import.meta.env.VITE_PLATFORM_HOSTS || ''),
  String(import.meta.env.VITE_LANDING_DOMAIN || ''),
]
  .join(',')
  .split(',')
  .map((h) => h.trim().toLowerCase())
  .filter(Boolean)

export default function PublicApp() {
  const isPlatformHost =
    typeof window !== 'undefined' &&
    PLATFORM_HOSTS.includes(window.location.hostname.toLowerCase())

  return (
    <Routes>
      <Route path="/public/landing" element={<SaasLandingPage />} />
      <Route path="/public/mitra" element={<PartnerPortalPage />} />
      <Route path="/public" element={<PublicLayout />}>
        <Route index element={<Navigate to={isPlatformHost ? '/public/landing' : 'portal'} replace />} />
        <Route path="portal" element={<PortalPage />} />
        <Route path="portal/read/:slug" element={<PortalPostPage />} />
        <Route path="ppdb" element={<PpdbPage />} />
        <Route path="ppdb/referral" element={<PpdbReferralPortalPage />} />
        <Route path="alumni" element={<AlumniPage />} />
        <Route path="surat/:token" element={<SuratVerificationPage />} />
        <Route path="*" element={<Navigate to={isPlatformHost ? '/public/landing' : 'portal'} replace />} />
      </Route>
    </Routes>
  )
}
