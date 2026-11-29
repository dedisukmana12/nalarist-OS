import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Eye, Pencil, Plus, Settings2, Trash2 } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { QueryState } from './KeuanganShared'
import { FinanceDataTable } from './FinanceDataTable'
import { DiscountDialog, ItemDialog, MethodDialog, PolicyDialog, TariffDialog } from './MasterDialogs'
import type { FinanceDiscount, FinanceItem, FinanceMaster, FinanceMethod } from './types'

type MasterTab = 'item' | 'tarif' | 'metode' | 'keringanan' | 'kebijakan'
export default function MasterTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [tab, setTab] = useState<MasterTab>('item')
  const [item, setItem] = useState<FinanceItem | null>(null); const [itemOpen, setItemOpen] = useState(false); const [tariffItem, setTariffItem] = useState<FinanceItem | null>(null)
  const [method, setMethod] = useState<FinanceMethod | null>(null); const [methodOpen, setMethodOpen] = useState(false); const [discount, setDiscount] = useState<FinanceDiscount | null>(null); const [discountOpen, setDiscountOpen] = useState(false); const [policyOpen, setPolicyOpen] = useState(false)
  const [deleteTarget, setDeleteTarget] = useState<{ kind: 'item' | 'metode' | 'keringanan'; id: number } | null>(null)
  const query = useQuery({ queryKey: ['keuangan-master'], queryFn: async () => (await apiFetch<FinanceMaster>('/keuangan/master')).data })
  const remove = useMutation({ mutationFn: () => apiFetch('/keuangan/master/' + deleteTarget?.kind + '/delete', { method: 'POST', body: { id: deleteTarget?.id } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['keuangan-master'] }); qc.invalidateQueries({ queryKey: ['keuangan-options'] }); setDeleteTarget(null); toast('Data master dinonaktifkan.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Data gagal dihapus.', 'error') })
  const data = query.data
  const itemColumns = [
    { key: 'kode', header: 'Kode', render: (row: FinanceItem) => <span className="font-mono text-xs">{row.kode}</span> },
    { key: 'nama', header: 'Item', render: (row: FinanceItem) => <><div className="font-semibold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.keterangan}</div></> },
    { key: 'periode', header: 'Periode', render: (row: FinanceItem) => row.jenis_periode },
    { key: 'sifat', header: 'Sifat', render: (row: FinanceItem) => <Badge tone={row.sifat_tagihan === 'wajib' ? 'info' : 'neutral'}>{row.sifat_tagihan}</Badge> },
    { key: 'nominal', header: 'Nominal', render: (row: FinanceItem) => <strong>{formatRupiah(row.nominal_default)}</strong> },
    { key: 'status', header: 'Status', render: (row: FinanceItem) => <Badge tone={row.aktif ? 'success' : 'neutral'}>{row.aktif ? 'aktif' : 'nonaktif'}</Badge> },
    { key: 'aksi', header: 'Aksi', render: (row: FinanceItem) => <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => { setItem(row); setItemOpen(true) }}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setDeleteTarget({ kind: 'item', id: row.id })}><Trash2 size={12} /></Button></div> },
  ]
  const tariffColumns = [
    { key: 'item', header: 'Item', render: (row: FinanceItem) => <strong>{row.nama}</strong> },
    { key: 'default', header: 'Nominal Default', render: (row: FinanceItem) => formatRupiah(row.nominal_default) },
    { key: 'override', header: 'Override Kelas', render: (row: FinanceItem) => `${row.tarif_kelas_count ?? 0} kelas` },
    { key: 'aksi', header: 'Aksi', render: (row: FinanceItem) => <Button size="sm" variant="outline" onClick={() => setTariffItem(row)}><Settings2 size={12} /> Atur Tarif</Button> },
  ]
  const methodColumns = [
    { key: 'kode', header: 'Kode', render: (row: FinanceMethod) => <span className="font-mono text-xs">{row.kode}</span> },
    { key: 'nama', header: 'Metode', render: (row: FinanceMethod) => <><div className="font-semibold">{row.nama}</div>{row.qris_image && <a href={'/api/v1/keuangan/bukti?metode_id=' + row.id} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-xs text-teal-700"><Eye size={11} /> QRIS</a>}</> },
    { key: 'tipe', header: 'Tipe', render: (row: FinanceMethod) => row.tipe },
    { key: 'tujuan', header: 'Tujuan', render: (row: FinanceMethod) => <>{row.nomor_tujuan || '-'}<div className="text-xs text-[var(--muted)]">{row.atas_nama}</div></> },
    { key: 'status', header: 'Status', render: (row: FinanceMethod) => <Badge tone={row.aktif ? 'success' : 'neutral'}>{row.aktif ? 'aktif' : 'nonaktif'}</Badge> },
    { key: 'aksi', header: 'Aksi', render: (row: FinanceMethod) => <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => { setMethod(row); setMethodOpen(true) }}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setDeleteTarget({ kind: 'metode', id: row.id })}><Trash2 size={12} /></Button></div> },
  ]
  const discountColumns = [
    { key: 'siswa', header: 'Siswa', render: (row: FinanceDiscount) => <strong>{row.nama_siswa}</strong> },
    { key: 'item', header: 'Item', render: (row: FinanceDiscount) => row.nama_item ?? 'Semua item' },
    { key: 'potongan', header: 'Potongan', render: (row: FinanceDiscount) => `${row.nilai}${row.tipe_potongan === 'persen' ? '%' : ' rupiah'}` },
    { key: 'alasan', header: 'Alasan', render: (row: FinanceDiscount) => row.alasan },
    { key: 'status', header: 'Status', render: (row: FinanceDiscount) => <Badge tone={row.aktif ? 'success' : 'neutral'}>{row.aktif ? 'aktif' : 'nonaktif'}</Badge> },
    { key: 'aksi', header: 'Aksi', render: (row: FinanceDiscount) => <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => { setDiscount(row); setDiscountOpen(true) }}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setDeleteTarget({ kind: 'keringanan', id: row.id })}><Trash2 size={12} /></Button></div> },
  ]
  return <Card><CardHeader className="flex flex-wrap items-center gap-2 print-hidden"><span>Master Tarif &amp; Kebijakan</span><Button size="sm" variant="outline" className="ml-auto" onClick={() => setPolicyOpen(true)}><Settings2 size={13} /> Kebijakan</Button></CardHeader><div className="flex flex-wrap gap-2 border-b border-[var(--border)] p-3 print-hidden">{([['item', 'Item Pembayaran'], ['tarif', 'Tarif Kelas'], ['metode', 'Metode Bayar'], ['keringanan', 'Keringanan'], ['kebijakan', 'Kebijakan Sekolah']] as const).map(([id, label]) => <Button key={id} size="sm" variant={tab === id ? 'primary' : 'outline'} onClick={() => setTab(id)}>{label}</Button>)}</div><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />
    {data && tab === 'item' && <><div className="flex justify-end p-3"><Button size="sm" onClick={() => { setItem(null); setItemOpen(true) }}><Plus size={13} /> Tambah Item</Button></div><FinanceDataTable columns={itemColumns} rows={data.items} getRowKey={(row) => row.id} emptyTitle="Belum ada item pembayaran" /></>}
    {data && tab === 'tarif' && <FinanceDataTable columns={tariffColumns} rows={data.items} getRowKey={(row) => row.id} emptyTitle="Belum ada item" />}
    {data && tab === 'metode' && <><div className="flex justify-end p-3"><Button size="sm" onClick={() => { setMethod(null); setMethodOpen(true) }}><Plus size={13} /> Tambah Metode</Button></div><FinanceDataTable columns={methodColumns} rows={data.metodes} getRowKey={(row) => row.id} emptyTitle="Belum ada metode pembayaran" /></>}
    {data && tab === 'keringanan' && <><div className="flex justify-end p-3"><Button size="sm" onClick={() => { setDiscount(null); setDiscountOpen(true) }}><Plus size={13} /> Tambah Keringanan</Button></div><FinanceDataTable columns={discountColumns} rows={data.keringanan} getRowKey={(row) => row.id} emptyTitle="Belum ada keringanan" /></>}
    {data && tab === 'kebijakan' && <div className="space-y-3 p-4"><div className="text-sm font-semibold">Kebijakan Keuangan Sekolah</div><div className="grid gap-2 text-sm sm:grid-cols-2">{Object.entries(data.config).map(([key, value]) => <div key={key} className="flex justify-between rounded-lg border border-[var(--border)] p-2"><span>{key.replace(/_/g, ' ')}</span><strong>{value}</strong></div>)}</div><Button size="sm" onClick={() => setPolicyOpen(true)}><Settings2 size={13} /> Ubah Kebijakan</Button></div>}
    <ItemDialog open={itemOpen} onClose={() => setItemOpen(false)} item={item} /><TariffDialog open={tariffItem !== null} onClose={() => setTariffItem(null)} item={tariffItem} classes={data?.classes ?? []} /><MethodDialog open={methodOpen} onClose={() => setMethodOpen(false)} method={method} /><DiscountDialog open={discountOpen} onClose={() => setDiscountOpen(false)} discount={discount} students={data?.students ?? []} items={data?.items ?? []} periodId={data?.period.id_tp ?? 0} /><PolicyDialog open={policyOpen} onClose={() => setPolicyOpen(false)} config={data?.config ?? { walikelas_lihat_tagihan: '0', kas_kelas_aktif: '1', ortu_lihat_kas_kelas: '1', kwitansi_prefix: 'KWT-NOS', auto_apply_deposit: '0' }} />
    <ConfirmDialog open={deleteTarget !== null} onClose={() => setDeleteTarget(null)} onConfirm={() => remove.mutate()} title="Nonaktifkan Data Master" description="Data historis tidak dihapus. Master hanya akan dinonaktifkan." confirmLabel="Nonaktifkan" loading={remove.isPending} />
  </Card>
}
