import type { BootstrapData } from '../types/api'

export { canAccessModule, defaultModuleForBoot, modulePaths } from '../lib/permissions'

export function tenantFeatureEnabled(boot: BootstrapData, feature: string): boolean {
  const features = Object.entries(boot.tenant).find(([key]) => key === 'features')?.[1]
  if (typeof features !== 'object' || features === null) return true

  const setting = Object.entries(features).find(([key]) => key === feature)?.[1]
  return setting === true
}
