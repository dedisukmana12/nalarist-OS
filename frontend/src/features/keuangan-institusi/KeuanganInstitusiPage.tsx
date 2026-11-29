import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Banknote, BookOpenCheck, Landmark, PieChart, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, CardHeader, Input, PageHeader } from '../../components/ui/ui'
import { Metric, QueryState } from '../keuangan/KeuanganShared'
import RkasTab from './RkasTab'
import BkuTab from './BkuTab'
import PayrollTab from './PayrollTab'
import type { InstitutionOverview } from './types'

type Tab = 'rkas' | 'bku' | 'payroll'
export default function KeuanganInstitusiPage({ boot }: { boot: BootstrapData }) {
  const [tab, setTab] = useState<Tab>('rkas'); const [year, setYear] = useState(new Date().getFullYear()); const [month, setMonth] = useState(new Date().toISOString().slice(0, 7))
  const query = useQuery({ queryKey: ['keuangan-institusi-overview', year, month], queryFn: async () => (await apiFetch<InstitutionOverview>('/keuangan/institusi/overview?tahun=' + year + '&bulan=' + month)).data })
  const data = query.data
  return <div className="space-y-6"><PageHeader title={<span className="flex items-center gap-2"><Landmark size={21} className="text-teal-nos" /> Keuangan Institusi</span>} description={<span>RKAS, Buku Kas Umum, dan Payroll GTK • {boot.school.nama}</span>} actions={<><Badge tone={data?.can_input ? 'success' : 'info'}>{data?.can_input ? 'Input: Admin / Bendahara' : 'Approval: Kepsek / Admin'}</Badge><Input type="number" className="max-w-28" min="2000" max="2200" value={year} onChange={(e) => setYear(Number(e.target.value))} /><Input type="month" className="max-w-40" value={month} onChange={(e) => setMonth(e.target.value)} /><Button size="sm" variant="outline" onClick={() => query.refetch()} disabled={query.isFetching}><RefreshCw size={13} /> Muat Ulang</Button></>} /><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />{data && <><div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><Metric label="Total Pagu RKAS" value={formatRupiah(data.summary.total_pagu)} hint={`Serapan ${data.summary.serapan_persen}%`} /><Metric label="Penerimaan Disetujui" value={formatRupiah(data.summary.total_masuk)} /><Metric label="Pengeluaran Disetujui" value={formatRupiah(data.summary.total_keluar)} /><Metric label="Saldo Kas Institusi" value={formatRupiah(data.summary.saldo_kas)} hint={`${data.summary.pending_count} BKU menunggu approval`} /></div><div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3 print-hidden"><Button size="sm" variant={tab === 'rkas' ? 'primary' : 'outline'} onClick={() => setTab('rkas')}><PieChart size={14} /> RKAS</Button><Button size="sm" variant={tab === 'bku' ? 'primary' : 'outline'} onClick={() => setTab('bku')}><BookOpenCheck size={14} /> BKU</Button><Button size="sm" variant={tab === 'payroll' ? 'primary' : 'outline'} onClick={() => setTab('payroll')}><Banknote size={14} /> Payroll GTK</Button></div>{tab === 'rkas' && <RkasTab data={data} year={year} canInput={data.can_input} onChanged={() => query.refetch()} />}{tab === 'bku' && <BkuTab data={data} year={year} canInput={data.can_input} canApprove={data.can_approve} />}{tab === 'payroll' && <PayrollTab data={data} month={month} canInput={data.can_input} />}<CardHeader className="rounded-xl border border-[var(--border)] text-xs font-normal text-[var(--muted)]">Data gaji hanya dapat diakses Admin, Bendahara, dan Kepala Sekolah. Input BKU/payroll dipisahkan dari approval.</CardHeader></>}</div>
}
