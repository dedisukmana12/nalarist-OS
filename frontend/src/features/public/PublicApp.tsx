import { Navigate, Route, Routes } from 'react-router-dom'
import PublicLayout from './PublicLayout'
import PortalPage from './PortalPage'
import PortalPostPage from './PortalPostPage'
import PpdbPage from './PpdbPage'
import AlumniPage from './AlumniPage'
import SuratVerificationPage from './SuratVerificationPage'
import SaasLandingPage from './SaasLandingPage'

export default function PublicApp() {
  return (
    <Routes>
      <Route path="/public" element={<PublicLayout />}>
        <Route index element={<Navigate to="portal" replace />} />
        <Route path="portal" element={<PortalPage />} />
        <Route path="portal/read/:slug" element={<PortalPostPage />} />
        <Route path="ppdb" element={<PpdbPage />} />
        <Route path="alumni" element={<AlumniPage />} />
        <Route path="surat/:token" element={<SuratVerificationPage />} />
        <Route path="landing" element={<SaasLandingPage />} />
        <Route path="*" element={<Navigate to="portal" replace />} />
      </Route>
    </Routes>
  )
}
