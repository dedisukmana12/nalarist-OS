import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Blocks, Building2, Layers, Package, Plus, Search, Sparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select, Skeleton, Textarea } from '../../components/ui/ui'

type Role = 'owner' | 'accounting' | 'staff_ops'

interface AddonOverviewResponse {
  addon_key: string
  addon_name: string
  default_enabled: boolean
  summary: {
    total_packages: number
    packages_enabled_count: number
    total_tenants: number
    tenants_enabled_count: number
    total_blueprints: number
    active_blueprints_count: number
  }
  packages: Array<{
    id: number
    package_code: string
    package_name: string
    price_monthly: number
    ai_quota_monthly: number
    is_active: boolean
    addon_enabled: boolean
  }>
  tenants: Array<{
    id: number
    kode_tenant: string
    nama_sekolah: string
    status: string
    package_id: number
    package_name: string
    package_enabled: boolean
    override_state: 'inherit' | 'enabled' | 'disabled'
    effective_enabled: boolean
    ai_studio_enabled: boolean
  }>
  global_blueprints: Array<{
    id: number
    blueprint_code: string
    title: string
    category: string
    target_platform: string
    jenjang_scope: string
    description: string
    system_instruction: string
    output_contract: string
    version: number
    is_active: boolean
  }>
  external_platforms: Array<{ code: string; name: string; short_name: string }>
  categories: Array<{ code: string; label: string }>
}

const ownerSelectClass = 'border-slate-700 bg-slate-900 text-slate-100 [color-scheme:dark] [&>option]:bg-slate-900 [&>option]:text-slate-100'

export default function AddonPlugPlayPanel({ role }: { role: Role }) {
  const qc = useQueryClient()
  const isOwner = role === 'owner'
  const [subTab, setSubTab] = useState<'tenants' | 'packages' | 'blueprints'>('tenants')
  const [q, setQ] = useState('')
  const [notice, setNotice] = useState('')

  // Blueprint editor state
  const [editId, setEditId] = useState<number>(0)
  const [bpCode, setBpCode] = useState('')
  const [bpTitle, setBpTitle] = useState('')
  const [bpCategory, setBpCategory] = useState('slide_presentasi')
  const [bpPlatform, setBpPlatform] = useState('canva')
  const [bpDesc, setBpDesc] = useState('')
  const [bpSys, setBpSys] = useState('')
  const [bpOut, setBpOut] = useState('')

  const addonQuery = useQuery({
    queryKey: ['saasowner-addon-intelligence-prompt'],
    queryFn: async () => (await apiFetch<AddonOverviewResponse>('/saasowner/addons/intelligence-prompt')).data,
  })

  const pkgToggleMut = useMutation({
    mutationFn: ({ package_id, enabled }: { package_id: number; enabled: boolean }) =>
      apiFetch('/saasowner/addons/intelligence-prompt/package-toggle', { method: 'POST', body: { package_id, enabled } }),
    onSuccess: () => {
      setNotice('Bundel Add-On pada paket berhasil diperbarui.')
      void qc.invalidateQueries({ queryKey: ['saasowner-addon-intelligence-prompt'] })
      void qc.invalidateQueries({ queryKey: ['saasowner-packages'] })
      void qc.invalidateQueries({ queryKey: ['saasowner-bootstrap'] })
    },
  })

  const tenantToggleMut = useMutation({
    mutationFn: ({ tenant_id, mode }: { tenant_id: number; mode: 'enable' | 'disable' | 'inherit' }) =>
      apiFetch('/saasowner/addons/intelligence-prompt/tenant-toggle', { method: 'POST', body: { tenant_id, mode } }),
    onSuccess: () => {
      setNotice('Status Plug & Play Add-On sekolah berhasil diperbarui.')
      void qc.invalidateQueries({ queryKey: ['saasowner-addon-intelligence-prompt'] })
      void qc.invalidateQueries({ queryKey: ['saasowner-tenant-monitoring'] })
      void qc.invalidateQueries({ queryKey: ['saasowner-bootstrap'] })
    },
  })

  const bpSaveMut = useMutation({
    mutationFn: () =>
      apiFetch('/saasowner/addons/intelligence-prompt/blueprint-save', {
        method: 'POST',
        body: {
          id: editId,
          blueprint_code: bpCode,
          title: bpTitle,
          category: bpCategory,
          target_platform: bpPlatform,
          description: bpDesc,
          system_instruction: bpSys,
          output_contract: bpOut,
          is_active: 1,
        },
      }),
    onSuccess: () => {
      setNotice('Blueprint Global NOS Intelligence Prompt berhasil disimpan.')
      setEditId(0); setBpCode(''); setBpTitle(''); setBpDesc(''); setBpSys(''); setBpOut('')
      void qc.invalidateQueries({ queryKey: ['saasowner-addon-intelligence-prompt'] })
    },
  })

  const bpToggleMut = useMutation({
    mutationFn: ({ id, is_active }: { id: number; is_active: boolean }) =>
      apiFetch('/saasowner/addons/intelligence-prompt/blueprint-toggle', { method: 'POST', body: { id, is_active } }),
    onSuccess: () => void qc.invalidateQueries({ queryKey: ['saasowner-addon-intelligence-prompt'] }),
  })

  if (addonQuery.isLoading) return <Skeleton className="h-64" />
  if (addonQuery.error || !addonQuery.data) {
    return (
      <Card className="border-slate-800 bg-slate-900 p-6">
        <div className="font-bold text-red-400">Gagal memuat konsol Plug &amp; Play Add-On</div>
        <p className="mt-1 text-xs text-slate-400">{(addonQuery.error as Error | null)?.message}</p>
      </Card>
    )
  }

  const data = addonQuery.data
  const filteredTenants = data.tenants.filter(
    (t) =>
      !q.trim() ||
      t.nama_sekolah.toLowerCase().includes(q.toLowerCase()) ||
      t.kode_tenant.toLowerCase().includes(q.toLowerCase()) ||
      t.package_name.toLowerCase().includes(q.toLowerCase()),
  )

  return (
    <div className="space-y-5">
      {/* Summary Header Cards */}
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="border-slate-800 bg-slate-900 p-4">
          <div className="flex items-center justify-between text-xs text-slate-400">
            <span>Paket Add-On Utama</span>
            <Sparkles size={15} className="text-teal-400" />
          </div>
          <div className="mt-1 text-lg font-extrabold text-teal-300">{data.addon_name}</div>
          <div className="mt-1 text-[11px] text-slate-400">Kebijakan Default: OFF (Add-On Berbayar Terpisah)</div>
        </Card>
        <Card className="border-slate-800 bg-slate-900 p-4">
          <div className="text-xs text-slate-400">Sekolah Mengaktifkan Add-On</div>
          <div className="mt-1 text-2xl font-black text-emerald-300">
            {data.summary.tenants_enabled_count} <span className="text-sm font-normal text-slate-400">/ {data.summary.total_tenants}</span>
          </div>
          <div className="mt-1 text-[11px] text-slate-400">Muncul otomatis sebagai sub-menu di NOS AI Studio</div>
        </Card>
        <Card className="border-slate-800 bg-slate-900 p-4">
          <div className="text-xs text-slate-400">Bundel Paket Berlangganan</div>
          <div className="mt-1 text-2xl font-black text-sky-300">
            {data.summary.packages_enabled_count} <span className="text-sm font-normal text-slate-400">/ {data.summary.total_packages}</span>
          </div>
          <div className="mt-1 text-[11px] text-slate-400">Paket yang menyertakan add-on secara bundel</div>
        </Card>
        <Card className="border-slate-800 bg-slate-900 p-4">
          <div className="text-xs text-slate-400">Blueprint Global Guru</div>
          <div className="mt-1 text-2xl font-black text-amber-300">
            {data.summary.active_blueprints_count} <span className="text-sm font-normal text-slate-400">Aktif</span>
          </div>
          <div className="mt-1 text-[11px] text-slate-400">Canva • CapCut • Omni/LLM • PPTX • Visual Edu</div>
        </Card>
      </div>

      {notice && (
        <div className="rounded-xl border border-teal-500/40 bg-teal-950/40 px-4 py-2.5 text-xs text-teal-200">
          {notice}
        </div>
      )}

      {/* Sub-Tabs */}
      <div className="flex flex-wrap gap-2">
        <Button size="sm" variant={subTab === 'tenants' ? 'primary' : 'outline'} onClick={() => setSubTab('tenants')}>
          <Building2 size={14} /> Aktivasi Plug &amp; Play per Sekolah ({data.tenants.length})
        </Button>
        <Button size="sm" variant={subTab === 'packages' ? 'primary' : 'outline'} onClick={() => setSubTab('packages')}>
          <Package size={14} /> Bundel Paket Langganan ({data.packages.length})
        </Button>
        <Button size="sm" variant={subTab === 'blueprints' ? 'primary' : 'outline'} onClick={() => setSubTab('blueprints')}>
          <Layers size={14} /> Katalog Blueprint Global ({data.global_blueprints.length})
        </Button>
      </div>

      {subTab === 'tenants' && (
        <Card className="border-slate-800 bg-slate-900">
          <CardHeader className="flex flex-wrap items-center justify-between gap-2 border-slate-800">
            <span>Saklar Plug &amp; Play Add-On per Sekolah (Tenant Override)</span>
            <div className="relative w-64">
              <Search size={14} className="absolute left-3 top-2.5 text-slate-400" />
              <Input
                className="border-slate-700 bg-slate-950 pl-8 text-xs text-slate-100"
                placeholder="Cari sekolah / kode tenant..."
                value={q}
                onChange={(e) => setQ(e.target.value)}
              />
            </div>
          </CardHeader>
          <div className="overflow-x-auto p-4">
            <table className="w-full border-collapse text-left text-xs">
              <thead>
                <tr className="border-b border-slate-800 text-slate-400">
                  <th className="py-2 pr-3">Sekolah / Tenant</th>
                  <th className="py-2 px-3">Paket Utama</th>
                  <th className="py-2 px-3">Default Paket</th>
                  <th className="py-2 px-3">Status Efektif</th>
                  <th className="py-2 pl-3 text-right">Kontrol Plug &amp; Play</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800/70">
                {filteredTenants.map((t) => (
                  <tr key={t.id}>
                    <td className="py-2.5 pr-3">
                      <div className="font-bold text-slate-100">{t.nama_sekolah}</div>
                      <div className="text-[11px] text-slate-400">{t.kode_tenant} • {t.status}</div>
                    </td>
                    <td className="py-2.5 px-3 text-slate-300">{t.package_name}</td>
                    <td className="py-2.5 px-3">
                      <Badge tone={t.package_enabled ? 'info' : 'neutral'}>
                        {t.package_enabled ? 'Bundel ON' : 'Default OFF'}
                      </Badge>
                    </td>
                    <td className="py-2.5 px-3">
                      <div className="flex items-center gap-1.5">
                        <Badge tone={t.effective_enabled ? 'success' : 'neutral'}>
                          {t.effective_enabled ? 'AKTIF DI AI STUDIO' : 'NONAKTIF'}
                        </Badge>
                        {t.override_state !== 'inherit' && (
                          <Badge tone="warning">Override</Badge>
                        )}
                      </div>
                    </td>
                    <td className="py-2.5 pl-3 text-right">
                      {isOwner ? (
                        <div className="inline-flex flex-wrap justify-end gap-1.5">
                          <Button
                            size="sm"
                            variant={t.override_state === 'enabled' ? 'success' : 'outline'}
                            disabled={tenantToggleMut.isPending}
                            onClick={() => tenantToggleMut.mutate({ tenant_id: t.id, mode: 'enable' })}
                          >
                            Aktifkan ON
                          </Button>
                          <Button
                            size="sm"
                            variant={t.override_state === 'disabled' ? 'danger' : 'outline'}
                            disabled={tenantToggleMut.isPending}
                            onClick={() => tenantToggleMut.mutate({ tenant_id: t.id, mode: 'disable' })}
                          >
                            Kunci OFF
                          </Button>
                          {t.override_state !== 'inherit' && (
                            <Button
                              size="sm"
                              variant="ghost"
                              disabled={tenantToggleMut.isPending}
                              onClick={() => tenantToggleMut.mutate({ tenant_id: t.id, mode: 'inherit' })}
                            >
                              Ikuti Paket
                            </Button>
                          )}
                        </div>
                      ) : (
                        <span className="text-[11px] text-slate-400">Hanya Owner</span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {subTab === 'packages' && (
        <Card className="border-slate-800 bg-slate-900">
          <CardHeader className="border-slate-800">
            Bundel NOS Intelligence Prompt pada Katalog Paket (`saas_packages`)
          </CardHeader>
          <div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            {data.packages.map((pkg) => (
              <div key={pkg.id} className="flex flex-col justify-between rounded-xl border border-slate-800 bg-slate-950 p-4 text-xs">
                <div>
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-sm font-bold text-slate-100">{pkg.package_name}</span>
                    <Badge tone={pkg.addon_enabled ? 'success' : 'neutral'}>
                      {pkg.addon_enabled ? 'TERMASUK BUNDEL' : 'ADD-ON TERPISAH (OFF)'}
                    </Badge>
                  </div>
                  <div className="mt-1 text-[11px] text-slate-400">
                    Kode: {pkg.package_code} • Kuota NOS AI: {pkg.ai_quota_monthly} kredit/bln
                  </div>
                </div>
                {isOwner && (
                  <div className="mt-4 pt-3 border-t border-slate-800 flex justify-end">
                    <Button
                      size="sm"
                      variant={pkg.addon_enabled ? 'danger' : 'primary'}
                      disabled={pkgToggleMut.isPending}
                      onClick={() => pkgToggleMut.mutate({ package_id: pkg.id, enabled: !pkg.addon_enabled })}
                    >
                      <Blocks size={13} />
                      {pkg.addon_enabled ? 'Lepas dari Bundel Paket' : 'Sertakan ke Bundel Paket'}
                    </Button>
                  </div>
                )}
              </div>
            ))}
          </div>
        </Card>
      )}

      {subTab === 'blueprints' && (
        <div className="grid gap-4 lg:grid-cols-12">
          {isOwner && (
            <Card className="border-slate-800 bg-slate-900 lg:col-span-5">
              <CardHeader className="border-slate-800">
                {editId > 0 ? 'Edit Blueprint Global' : '+ Tambah Blueprint Global Baru'}
              </CardHeader>
              <div className="space-y-3 p-4 text-xs">
                <label className="block text-slate-300">
                  Kode Blueprint
                  <Input className="mt-1 border-slate-700 bg-slate-950" value={bpCode} onChange={(e) => setBpCode(e.target.value)} placeholder="BP-CANVA-MODUL-01" />
                </label>
                <label className="block text-slate-300">
                  Judul Blueprint Guru
                  <Input className="mt-1 border-slate-700 bg-slate-950" value={bpTitle} onChange={(e) => setBpTitle(e.target.value)} placeholder="Judul template prompt..." />
                </label>
                <div className="grid grid-cols-2 gap-2">
                  <label className="block text-slate-300">
                    Target Platform Eksternal
                    <Select className={`mt-1 ${ownerSelectClass}`} value={bpPlatform} onChange={(e) => setBpPlatform(e.target.value)}>
                      {data.external_platforms.map((p) => <option key={p.code} value={p.code}>{p.short_name}</option>)}
                    </Select>
                  </label>
                  <label className="block text-slate-300">
                    Kategori Bahan Ajar
                    <Select className={`mt-1 ${ownerSelectClass}`} value={bpCategory} onChange={(e) => setBpCategory(e.target.value)}>
                      {data.categories.map((c) => <option key={c.code} value={c.code}>{c.label}</option>)}
                    </Select>
                  </label>
                </div>
                <label className="block text-slate-300">
                  Deskripsi Singkat
                  <Textarea rows={2} className="mt-1 border-slate-700 bg-slate-950" value={bpDesc} onChange={(e) => setBpDesc(e.target.value)} />
                </label>
                <label className="block text-slate-300">
                  Instruksi Sistem Pedagogis
                  <Textarea rows={2} className="mt-1 border-slate-700 bg-slate-950" value={bpSys} onChange={(e) => setBpSys(e.target.value)} />
                </label>
                <label className="block text-slate-300">
                  Kontrak Format Output *
                  <Textarea rows={3} className="mt-1 border-slate-700 bg-slate-950" value={bpOut} onChange={(e) => setBpOut(e.target.value)} placeholder="Struktur wajib hasil prompt..." />
                </label>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    disabled={bpSaveMut.isPending || !bpCode.trim() || !bpTitle.trim() || !bpOut.trim()}
                    onClick={() => bpSaveMut.mutate()}
                  >
                    <Plus size={13} /> {editId > 0 ? 'Simpan Perubahan' : 'Simpan Blueprint Global'}
                  </Button>
                  {editId > 0 && (
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => {
                        setEditId(0); setBpCode(''); setBpTitle(''); setBpDesc(''); setBpSys(''); setBpOut('')
                      }}
                    >
                      Batal
                    </Button>
                  )}
                </div>
              </div>
            </Card>
          )}

          <Card className={`border-slate-800 bg-slate-900 ${isOwner ? 'lg:col-span-7' : 'lg:col-span-12'}`}>
            <CardHeader className="border-slate-800">Daftar Blueprint Global Platform (Tersedia untuk Semua Sekolah Berlisensi)</CardHeader>
            <div className="space-y-2.5 p-4 text-xs">
              {data.global_blueprints.map((bp) => (
                <div key={bp.id} className="rounded-xl border border-slate-800 bg-slate-950 p-3.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <Badge tone="info">{bp.target_platform.toUpperCase()}</Badge>
                      <span className="font-bold text-slate-100">{bp.title}</span>
                      <Badge tone="neutral">v{bp.version}</Badge>
                    </div>
                    <Badge tone={bp.is_active ? 'success' : 'neutral'}>{bp.is_active ? 'AKTIF' : 'NONAKTIF'}</Badge>
                  </div>
                  <p className="mt-1.5 text-[11px] text-slate-400">{bp.description}</p>
                  <div className="mt-1 text-[11px] text-teal-300/90">Kontrak Output: {bp.output_contract}</div>
                  {isOwner && (
                    <div className="mt-2.5 flex gap-2">
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => {
                          setEditId(bp.id); setBpCode(bp.blueprint_code); setBpTitle(bp.title)
                          setBpCategory(bp.category); setBpPlatform(bp.target_platform)
                          setBpDesc(bp.description); setBpSys(bp.system_instruction); setBpOut(bp.output_contract)
                        }}
                      >
                        Edit
                      </Button>
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => bpToggleMut.mutate({ id: bp.id, is_active: !bp.is_active })}
                      >
                        {bp.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                      </Button>
                    </div>
                  )}
                </div>
              ))}
            </div>
          </Card>
        </div>
      )}
    </div>
  )
}
