import { useQuery } from '@tanstack/react-query'
import { BarChart3, Printer } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { QueryError } from './KurikulumShared'
import type { BebanKerja } from './types'

export default function BebanKerjaTab() {
  const query = useQuery({ queryKey: ['kurikulum-beban-kerja'], queryFn: async () => (await apiFetch<{ items: BebanKerja[] }>('/kurikulum/beban-kerja')).data })
  return <div className="space-y-4" id="kurikulum-print"><QueryError error={query.error} /><Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><BarChart3 size={16} /> Beban Kerja Guru &amp; SK Pembagian Tugas</span><Button size="sm" variant="outline" onClick={() => window.print()}><Printer size={13} /> Cetak SK</Button></CardHeader><DataTable<BebanKerja> rows={query.data?.items ?? []} getRowKey={(row) => row.id_guru} loading={query.isLoading} emptyTitle="Belum ada data guru" columns={[
    { key: 'guru', header: 'Guru', render: (row) => <div><strong>{row.nama_guru}</strong><div className="text-xs text-[var(--muted)]">{row.nip}</div></div> }, { key: 'jabatan', header: 'Jabatan', render: (row) => row.nama_jabatan }, { key: 'wali', header: 'Wali Kelas', render: (row) => row.kelas_wali }, { key: 'jtm', header: 'JTM', render: (row) => row.jtm }, { key: 'ekuivalensi', header: 'Ekuivalensi', render: (row) => row.ekuivalensi }, { key: 'total', header: 'Total JP', render: (row) => <strong>{row.total_jp}</strong> }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'ideal' ? 'success' : row.status === 'overload' ? 'danger' : 'warning'}>{row.status}</Badge> },
  ]} /></Card></div>
}
