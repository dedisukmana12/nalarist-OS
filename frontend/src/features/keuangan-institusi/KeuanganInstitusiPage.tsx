import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Banknote, BookOpenCheck, Landmark, PieChart, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Input } from '../../components/ui/ui'
import { QueryState } from '../keuangan/KeuanganShared'
import RkasTab from './RkasTab'
import BkuTab from './BkuTab'
import PayrollTab from './PayrollTab'
import type { InstitutionOverview } from './types'
import ModuleHub from '../../components/ui/ModuleHub'

export default function KeuanganInstitusiPage({ boot }: { boot: BootstrapData }) {
  const [year, setYear] = useState(new Date().getFullYear()); const [month, setMonth] = useState(new Date().toISOString().slice(0, 7))
  const query = useQuery({ queryKey: ['keuangan-institusi-overview', year, month], queryFn: async () => (await apiFetch<InstitutionOverview>('/keuangan/institusi/overview?tahun=' + year + '&bulan=' + month)).data })
  const data = query.data
  return <div className="space-y-5">
    <QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />
    {data && <ModuleHub
      title="Keuangan Institusi"
      description={`RKAS, Buku Kas Umum, dan Payroll GTK • ${boot.school.nama}`}
      actions={<div className="flex flex-wrap items-center gap-2">{data.coa && <Badge tone="info">{data.coa.label}</Badge>}<Badge tone={data.can_input ? 'success' : 'info'}>{data.can_input ? 'Input: Admin / Bendahara' : 'Approval: Kepsek / Admin'}</Badge><Input aria-label="Tahun" type="number" className="max-w-28" min="2000" max="2200" value={year} onChange={(e) => setYear(Number(e.target.value))} /><Input aria-label="Bulan" type="month" className="max-w-40" value={month} onChange={(e) => setMonth(e.target.value)} /><Button size="sm" variant="outline" onClick={() => query.refetch()} disabled={query.isFetching}><RefreshCw size={13} /> Muat Ulang</Button></div>}
      items={[
        { id: 'rkas', label: 'RKAS Sekolah', description: 'Rencana Kerja & Anggaran Sekolah beserta realisasi serapan.', icon: PieChart, badge: data.summary.pending_count, content: <><RkasTab data={data} year={year} canInput={data.can_input} onChanged={() => query.refetch()} /><p className="mt-4 rounded-xl border border-[var(--border)] p-3 text-xs text-[var(--muted)]">Pagu RKAS {data.summary.total_pagu.toLocaleString('id-ID')} • Serapan {data.summary.serapan_persen}%</p></> },
        { id: 'bku', label: 'Buku Kas Umum (BKU)', description: 'Pencatatan kas masuk/keluar dan persetujuan kepala sekolah.', icon: BookOpenCheck, badge: data.summary.pending_count, content: <BkuTab data={data} year={year} canInput={data.can_input} canApprove={data.can_approve} /> },
        { id: 'payroll', label: 'Payroll & Slip Gaji GTK', description: 'Penggajian guru/staf, komponen tunjangan, dan bukti transfer.', icon: Banknote, content: <><PayrollTab data={data} month={month} canInput={data.can_input} /><p className="mt-4 rounded-xl border border-[var(--border)] p-3 text-xs text-[var(--muted)]">Data gaji hanya dapat diakses Admin, Bendahara, dan Kepala Sekolah.</p></> },
      ]}
    />}
  </div>
}
