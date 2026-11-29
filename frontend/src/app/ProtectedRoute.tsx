import * as React from 'react'
import { useNavigate } from 'react-router-dom'
import { ShieldAlert } from 'lucide-react'
import type { BootstrapData, ModulePermission, PermissionModule } from '../types/api'
import { canAccessModule, modulePaths } from '../lib/permissions'
import { Button, Card } from '../components/ui/ui'

export function ProtectedRoute({ boot, module, ability = 'view', children }: {
  boot: BootstrapData
  module: PermissionModule
  ability?: keyof ModulePermission
  children: React.ReactNode
}) {
  const navigate = useNavigate()
  if (canAccessModule(boot, module, ability)) return <>{children}</>

  const fallbackModule = (Object.keys(modulePaths) as PermissionModule[]).find((candidate) => canAccessModule(boot, candidate) || (candidate === 'keuangan' && canAccessModule(boot, candidate, 'kas_kelas')))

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
        <Button type="button" variant="outline" onClick={() => { window.location.href = '/dashboard' }}>
          Tampilan Klasik
        </Button>
      </div>
    </Card>
  )
}
