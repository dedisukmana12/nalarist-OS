import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, Lock, Plus, ShieldCheck } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface DealLockRow {
  id: number; npsn: string; nama_sekolah: string; partner_name: string; commission_tier: string
  locked_until: string; status: 'locked' | 'converted' | 'released'; notes: string | null
}
interface HoldingRow {
  id: number; nama_grup: string; jenis: 'yayasan' | 'asosiasi'; kode_grup: string; pic_nama: string | null
  status: string; tenant_ids: number[]; unit_count: number
}
interface RopaRow {
  id: number; activity_name: string; data_category: string; legal_basis: string
  retention_period: string; security_control: string; dpo_pic: string | null; status: string
}
interface TenantLite { id: number; kode_tenant: string; nama_sekolah: string; status: string }

export default function EkosistemPdpPanel({ role, tenants }: { role: string; tenants: TenantLite[] }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const isOwner = role === 'owner'
  const query = useQuery({
    queryKey: ['saasowner-governance-fase-g'],
    queryFn: async () => (await apiFetch<{ deal_locks: DealLockRow[]; holdings: HoldingRow[]; ropa_logs: RopaRow[] }>('/saasowner/governance/fase-g')).data,
  })
  const [dealForm, setDealForm] = useState({ npsn: '', nama_sekolah: '', partner_name: '', commission_tier: 'acquisition_25', notes: '' })
  const [holdingForm, setHoldingForm] = useState({ nama_grup: '', jenis: 'yayasan', pic_nama: '', tenant_ids: [] as number[] })
  const [ropaForm, setRopaForm] = useState({ activity_name: '', data_category: '', legal_basis: 'UU No. 27/2022 PDP', retention_period: '5 tahun', security_control: 'DB-per-Tenant + RBAC', dpo_pic: 'DPO Nalarist OS' })

  const saveDeal = useMutation({
    mutationFn: (body: Record<string, unknown>) => apiFetch('/saasowner/governance/deal-lock/save', { method: 'POST', body }),
    onSuccess: (res) => { toast(res.message, 'success'); setDealForm({ npsn: '', nama_sekolah: '', partner_name: '', commission_tier: 'acquisition_25', notes: '' }); void qc.invalidateQueries({ queryKey: ['saasowner-governance-fase-g'] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const saveHolding = useMutation({
    mutationFn: () => apiFetch('/saasowner/governance/holding/save', { method: 'POST', body: holdingForm }),
    onSuccess: (res) => { toast(res.message, 'success'); setHoldingForm({ nama_grup: '', jenis: 'yayasan', pic_nama: '', tenant_ids: [] }); void qc.invalidateQueries({ queryKey: ['saasowner-governance-fase-g'] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const saveRopa = useMutation({
    mutationFn: () => apiFetch('/saasowner/governance/ropa/save', { method: 'POST', body: ropaForm }),
    onSuccess: (res) => { toast(res.message, 'success'); setRopaForm({ activity_name: '', data_category: '', legal_basis: 'UU No. 27/2022 PDP', retention_period: '5 tahun', security_control: 'DB-per-Tenant + RBAC', dpo_pic: 'DPO Nalarist OS' }); void qc.invalidateQueries({ queryKey: ['saasowner-governance-fase-g'] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const data = query.data
  const selectCls = 'rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-xs text-slate-100'

  return (
    <div className="space-y-5">
      {/* 1. Deal Registration Lock 90 Hari */}
      <Card className="border-slate-800 bg-slate-900/70 p-4 text-slate-100">
        <CardHeader className="flex flex-wrap items-center justify-between gap-2 border-slate-800 px-0 pt-0">
          <span className="flex items-center gap-2 font-bold"><Lock size={16} /> Deal Registration Lock 90 Hari (Proteksi NPSN Reseller)</span>
          <Badge tone="info">Komisi Akuisisi 20–25% • Retensi 10%</Badge>
        </CardHeader>
        <div className="mt-3 grid gap-2 sm:grid-cols-5">
          <Input placeholder="NPSN Sekolah (8 digit)" value={dealForm.npsn} onChange={(e) => setDealForm({ ...dealForm, npsn: e.target.value })} />
          <Input placeholder="Nama Sekolah / Madrasah" value={dealForm.nama_sekolah} onChange={(e) => setDealForm({ ...dealForm, nama_sekolah: e.target.value })} />
          <Input placeholder="Nama Mitra / Reseller" value={dealForm.partner_name} onChange={(e) => setDealForm({ ...dealForm, partner_name: e.target.value })} />
          <select className={selectCls} value={dealForm.commission_tier} onChange={(e) => setDealForm({ ...dealForm, commission_tier: e.target.value })}>
            <option value="acquisition_25">Akuisisi Thn-1 (25%)</option>
            <option value="acquisition_20">Akuisisi Thn-1 (20%)</option>
            <option value="retention_10">Retensi Tahunan (10%)</option>
          </select>
          <Button size="sm" disabled={saveDeal.isPending || dealForm.npsn.length < 6 || !dealForm.nama_sekolah.trim() || !dealForm.partner_name.trim()} onClick={() => saveDeal.mutate(dealForm)}><Plus size={13} /> Kunci NPSN 90 Hari</Button>
        </div>
        <div className="mt-3 divide-y divide-slate-800 text-xs">
          {(data?.deal_locks ?? []).map((row) => (
            <div key={row.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
              <div>
                <div className="font-bold">{row.nama_sekolah} <span className="font-mono text-teal-400">({row.npsn})</span></div>
                <div className="text-slate-400">Mitra: {row.partner_name} • Tier: {row.commission_tier} • Kunci s.d. {row.locked_until}</div>
              </div>
              <div className="flex items-center gap-2">
                <Badge tone={row.status === 'converted' ? 'success' : row.status === 'locked' ? 'warning' : 'neutral'}>{row.status.toUpperCase()}</Badge>
                {row.status === 'locked' && (
                  <>
                    <Button size="sm" variant="outline" onClick={() => saveDeal.mutate({ id: row.id, status: 'converted' })}>Konversi</Button>
                    <Button size="sm" variant="outline" onClick={() => saveDeal.mutate({ id: row.id, status: 'released' })}>Lepas</Button>
                  </>
                )}
              </div>
            </div>
          ))}
          {(data?.deal_locks ?? []).length === 0 && <div className="py-4 text-center text-slate-400">Belum ada prospek NPSN terkunci.</div>}
        </div>
      </Card>

      {/* 2. Holding Yayasan & Asosiasi Multi-Unit */}
      <Card className="border-slate-800 bg-slate-900/70 p-4 text-slate-100">
        <CardHeader className="flex flex-wrap items-center justify-between gap-2 border-slate-800 px-0 pt-0">
          <span className="flex items-center gap-2 font-bold"><Building2 size={16} /> Grup Holding Yayasan &amp; Asosiasi Multi-Unit</span>
          <Badge tone="info">Konsolidasi Tanpa Membuka Data Siswa Antar-Tenant</Badge>
        </CardHeader>
        {isOwner && (
          <div className="mt-3 space-y-2">
            <div className="grid gap-2 sm:grid-cols-4">
              <Input placeholder="Nama Yayasan / Asosiasi (mis. JSIT / Ma'arif)" value={holdingForm.nama_grup} onChange={(e) => setHoldingForm({ ...holdingForm, nama_grup: e.target.value })} />
              <select className={selectCls} value={holdingForm.jenis} onChange={(e) => setHoldingForm({ ...holdingForm, jenis: e.target.value })}><option value="yayasan">Holding Yayasan</option><option value="asosiasi">Konsorsium / Asosiasi</option></select>
              <Input placeholder="Nama PIC / Ketua" value={holdingForm.pic_nama} onChange={(e) => setHoldingForm({ ...holdingForm, pic_nama: e.target.value })} />
              <Button size="sm" disabled={saveHolding.isPending || holdingForm.nama_grup.trim().length < 3} onClick={() => saveHolding.mutate()}><Plus size={13} /> Simpan Grup</Button>
            </div>
            <div className="flex flex-wrap gap-2 rounded-lg border border-slate-800 p-2 text-xs">
              <span className="text-slate-400">Unit Tenant:</span>
              {tenants.map((t) => {
                const checked = holdingForm.tenant_ids.includes(t.id)
                return <label key={t.id} className="flex cursor-pointer items-center gap-1"><input type="checkbox" checked={checked} onChange={(e) => setHoldingForm({ ...holdingForm, tenant_ids: e.target.checked ? [...holdingForm.tenant_ids, t.id] : holdingForm.tenant_ids.filter((x) => x !== t.id) })} /> {t.nama_sekolah}</label>
              })}
            </div>
          </div>
        )}
        <div className="mt-3 divide-y divide-slate-800 text-xs">
          {(data?.holdings ?? []).map((h) => (
            <div key={h.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
              <div><div className="font-bold">{h.nama_grup} <span className="font-mono text-slate-400">[{h.kode_grup}]</span></div><div className="text-slate-400">Jenis: {h.jenis.toUpperCase()} • PIC: {h.pic_nama || '-'}</div></div>
              <Badge tone="success">{h.unit_count} Unit Tenant</Badge>
            </div>
          ))}
          {(data?.holdings ?? []).length === 0 && <div className="py-4 text-center text-slate-400">Belum ada grup Yayasan atau Asosiasi terdaftar.</div>}
        </div>
      </Card>

      {/* 3. Konsol Kepatuhan PSE & RoPA UU PDP */}
      <Card className="border-slate-800 bg-slate-900/70 p-4 text-slate-100">
        <CardHeader className="flex flex-wrap items-center justify-between gap-2 border-slate-800 px-0 pt-0">
          <span className="flex items-center gap-2 font-bold"><ShieldCheck size={16} /> Konsol Kepatuhan PSE &amp; RoPA (UU No. 27/2022 PDP)</span>
          <Badge tone="success">DB-per-Tenant • AES-256-GCM • Zero-SQL AI</Badge>
        </CardHeader>
        <div className="mt-3 grid gap-2 sm:grid-cols-4">
          <Input placeholder="Aktivitas Pemrosesan Data" value={ropaForm.activity_name} onChange={(e) => setRopaForm({ ...ropaForm, activity_name: e.target.value })} />
          <Input placeholder="Kategori Data" value={ropaForm.data_category} onChange={(e) => setRopaForm({ ...ropaForm, data_category: e.target.value })} />
          <Input placeholder="Kontrol Keamanan" value={ropaForm.security_control} onChange={(e) => setRopaForm({ ...ropaForm, security_control: e.target.value })} />
          <Button size="sm" disabled={saveRopa.isPending || ropaForm.activity_name.trim().length < 3} onClick={() => saveRopa.mutate()}><Plus size={13} /> Catat RoPA</Button>
        </div>
        <div className="mt-3 divide-y divide-slate-800 text-xs">
          {(data?.ropa_logs ?? []).map((r) => (
            <div key={r.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
              <div>
                <div className="font-bold">{r.activity_name}</div>
                <div className="text-slate-400">Kategori: {r.data_category} • Dasar Hukum: {r.legal_basis}</div>
                <div className="text-slate-500">Retensi: {r.retention_period} • Kontrol: {r.security_control}</div>
              </div>
              <Badge tone={r.status === 'compliant' ? 'success' : 'warning'}>{r.status.toUpperCase()}</Badge>
            </div>
          ))}
        </div>
      </Card>
    </div>
  )
}
