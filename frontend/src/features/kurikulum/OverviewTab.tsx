import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { CheckCircle2, FileCheck2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { PerangkatDetailDialog, VerifyDialog } from './PerangkatDialogs'
import { FormField, QueryError, selectClass } from './KurikulumShared'
import type { KurikulumOptions, KurikulumOverview, PerangkatAjar } from './types'

export default function OverviewTab({ data, canManage, onOpenPerangkat }: { data: KurikulumOverview; canManage: boolean; onOpenPerangkat: () => void }) {
  const [status, setStatus] = useState(''); const [guru, setGuru] = useState(0); const [mapel, setMapel] = useState(0)
  const [verifyId, setVerifyId] = useState(0); const [detailId, setDetailId] = useState(0)
  const options = useQuery({ queryKey: ['kurikulum-options'], queryFn: async () => (await apiFetch<KurikulumOptions>('/kurikulum/options')).data })
  const params = new URLSearchParams({ status, id_guru: String(guru), id_mapel: String(mapel), per_page: '100' })
  const query = useQuery({ queryKey: ['kurikulum-verification', status, guru, mapel], queryFn: async () => (await apiFetch<{ items: PerangkatAjar[] }>(`/kurikulum/perangkat?${params.toString()}`)).data })
  const rows = query.data?.items ?? []
  return <div className="space-y-4">
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {[{ label: 'Progres Dokumen', value: (data.progress.bab_pct ?? 0) + '%' }, { label: 'Perangkat Ajar', value: data.perangkat_stats.total ?? 0 }, { label: 'Disahkan', value: data.perangkat_stats.disahkan ?? 0 }, { label: 'Bank CP', value: data.cp_bank_count }].map((item) => (
        <Card key={item.label} className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">{item.label}</div>
          <div className="mt-1 text-2xl font-extrabold">{item.value}</div>
        </Card>
      ))}
    </div>
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><FileCheck2 size={16} /> {canManage ? 'Antrean Verifikasi Perangkat Ajar' : 'Perangkat Ajar Saya'}</span><Button size="sm" variant="outline" onClick={onOpenPerangkat}>Kelola Perangkat Ajar</Button></CardHeader>
      <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-3"><FormField label="Status"><select value={status} onChange={(event) => setStatus(event.target.value)} className={selectClass}><option value="">Semua</option>{['draft', 'diajukan', 'revisi', 'disahkan'].map((item) => <option key={item} value={item}>{item}</option>)}</select></FormField>{canManage && <FormField label="Guru"><select value={guru} onChange={(event) => setGuru(Number(event.target.value))} className={selectClass}><option value={0}>Semua guru</option>{options.data?.gurus.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}<FormField label="Mapel"><select value={mapel} onChange={(event) => setMapel(Number(event.target.value))} className={selectClass}><option value={0}>Semua mapel</option>{options.data?.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField></div>
      <QueryError error={query.error} />
      <DataTable<PerangkatAjar> rows={rows} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada perangkat ajar" columns={[
        { key: 'judul', header: 'Judul', render: (row) => <button type="button" onClick={() => setDetailId(row.id)} className="cursor-pointer text-left font-bold text-teal-nos hover:underline">{row.judul}</button> },
        { key: 'guru', header: 'Guru / Mapel', render: (row) => `${row.nama_guru || '-'} • ${row.nama_mapel || '-'}` },
        { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status_verifikasi === 'disahkan' ? 'success' : row.status_verifikasi === 'revisi' ? 'danger' : 'warning'}>{row.status_verifikasi}</Badge> },
        { key: 'catatan', header: 'Catatan Revisi', render: (row) => row.catatan_wakamad || '-' },
        ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: PerangkatAjar) => <Button size="sm" variant="outline" disabled={row.status_verifikasi === 'disahkan'} onClick={() => setVerifyId(row.id)}><CheckCircle2 size={13} /> Verifikasi</Button> }] : []),
      ]} />
    </Card>
    <PerangkatDetailDialog open={detailId > 0} onClose={() => setDetailId(0)} id={detailId} />
    <VerifyDialog open={verifyId > 0} onClose={() => setVerifyId(0)} id={verifyId} />
  </div>
}
