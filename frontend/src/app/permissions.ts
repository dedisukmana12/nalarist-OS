import type { BootstrapData } from '../types/api'

export { canAccessModule, defaultModuleForBoot, modulePaths } from '../lib/permissions'

export function tenantFeatureEnabled(boot: BootstrapData, feature: string): boolean {
  if (feature === 'master' || feature === 'users' || feature === 'settings') return true
  const features = Object.entries(boot.tenant).find(([key]) => key === 'features')?.[1]
  if (typeof features !== 'object' || features === null || Array.isArray(features)) return true
  if (!(feature in features)) return true

  const setting = Object.entries(features).find(([key]) => key === feature)?.[1]
  return setting === true
}
