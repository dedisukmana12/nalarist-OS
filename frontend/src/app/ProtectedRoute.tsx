import * as React from 'react'
import { useNavigate } from 'react-router-dom'
import { ShieldAlert } from 'lucide-react'
import type { BootstrapData, ModulePermission, PermissionModule } from '../types/api'
import { canAccessModule, defaultModuleForBoot, modulePaths } from '../lib/permissions'
import { tenantFeatureEnabled } from './permissions'
import { moduleFeatureKeyMap } from './navigation'
import { Button, Card } from '../components/ui/ui'

export function ProtectedRoute({ boot, module, ability = 'view', children }: {
  boot: BootstrapData
  module: PermissionModule
  ability?: keyof ModulePermission
  children: React.ReactNode
}) {
  const navigate = useNavigate()
  const featureKey = moduleFeatureKeyMap[module]
  const featureAllowed = !featureKey || tenantFeatureEnabled(boot, featureKey)
  if (featureAllowed && canAccessModule(boot, module, ability)) return <>{children}</>

  const fallbackModule = defaultModuleForBoot(boot)
  const personalPortal = boot.user.role === 'siswa' || boot.user.role === 'orangtua'

  return (
    <Card className="mx-auto mt-8 max-w-lg p-6 text-center">
      <ShieldAlert className="mx-auto mb-3 text-amber-600" size={32} />
      <h1 className="text-lg font-extrabold">Akses Ditolak</h1>
      <p className="mt-2 text-sm text-[var(--muted)]">
        Akun Anda tidak memiliki izin untuk membuka modul ini atau fitur tidak tersedia pada paket tenant.
      </p>
      <div className="mt-5 flex justify-center gap-2">
        {fallbackModule && (
          <Button type="button" onClick={() => navigate(modulePaths[fallbackModule])}>
            Kembali ke Menu yang Diizinkan
          </Button>
        )}
        {!personalPortal && (
          <Button type="button" variant="outline" onClick={() => { window.location.href = '/dashboard' }}>
            Tampilan Klasik
          </Button>
        )}
      </div>
    </Card>
  )
}
