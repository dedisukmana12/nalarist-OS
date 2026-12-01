import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BarChart3, FilePenLine, Plus, Printer, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { PlenoDialog } from './PlenoDialog'
import { QueryError, formatDate } from './KurikulumShared'
import type { LaporanData, PlenoItem } from './types'

export default function PlenoLaporanTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [section, setSection] = useState<'pleno' | 'laporan'>('pleno')
  const [open, setOpen] = useState(false); const [editing, setEditing] = useState<PlenoItem | null>(null); const [deleting, setDeleting] = useState<PlenoItem | null>(null)
  const pleno = useQuery({ queryKey: ['kurikulum-pleno'], queryFn: async () => (await apiFetch<{ items: PlenoItem[]; stats: Record<string, number> }>('/kurikulum/pleno')).data })
  const laporan = useQuery({ queryKey: ['kurikulum-laporan'], queryFn: async () => (await apiFetch<LaporanData>('/kurikulum/laporan')).data, enabled: section === 'laporan' })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/pleno/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-pleno'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  async function printPleno(id: number) {
    try {
      const { data: result } = await apiFetch<{ item: PlenoItem }>(`/kurikulum/pleno/print?id=${id}`)
      const row = result.item
      if (!printTables('Berita Acara Asesmen / TKA / Pleno', [{
        headers: ['Data', 'Keterangan'],
        rows: [['Nomor BA', row.nomor_ba], ['Jenis', row.jenis.replace(/_/g, ' ')], ['Tanggal', formatDate(row.tanggal)], ['Judul', row.judul], ['Pimpinan rapat', row.pimpinan_rapat], ['Jumlah hadir', row.jumlah_hadir], ['Peserta siswa', row.total_peserta_siswa], ['Ringkasan keputusan', row.ringkasan_keputusan], ['Tindak lanjut', row.tindak_lanjut], ['Status', row.status]],
      }])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }
  return <div className="space-y-4"><div className="flex flex-wrap gap-2"><Button size="sm" variant={section === 'pleno' ? 'primary' : 'outline'} onClick={() => setSection('pleno')}>Asesmen &amp; Pleno</Button><Button size="sm" variant={section === 'laporan' ? 'primary' : 'outline'} onClick={() => setSection('laporan')}><BarChart3 size={13} /> Laporan Kurikulum</Button></div><QueryError error={pleno.error} /><QueryError error={laporan.error} />
    {section === 'pleno' ? <Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span>Berita Acara Asesmen / TKA / Pleno</span><Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}><Plus size={13} /> Berita Acara</Button></CardHeader><div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-4">{[['Pleno', pleno.data?.stats.pleno_total], ['Disahkan', pleno.data?.stats.pleno_disahkan], ['Peserta TKA', pleno.data?.stats.tka_peserta], ['Bank Soal', pleno.data?.stats.bank_soal]].map(([label, value]) => <div key={label} className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">{label}</div><strong className="text-xl">{value ?? 0}</strong></div>)}</div><DataTable<PlenoItem> rows={pleno.data?.items ?? []} getRowKey={(row) => row.id} loading={pleno.isLoading} emptyTitle="Belum ada berita acara" columns={[
      { key: 'judul', header: 'Judul', render: (row) => <div><strong>{row.judul}</strong><div className="text-xs text-[var(--muted)]">{row.nomor_ba || '-'}</div></div> }, { key: 'jenis', header: 'Jenis', render: (row) => row.jenis.replace(/_/g, ' ') }, { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tanggal) }, { key: 'peserta', header: 'Peserta', render: (row) => `${row.jumlah_hadir} hadir • ${row.total_peserta_siswa} siswa` }, { key: 'keputusan', header: 'Keputusan', render: (row) => <span className="text-xs">{row.ringkasan_keputusan || '-'}</span> }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'disahkan' ? 'success' : 'neutral'}>{row.status}</Badge> }, { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" aria-label="Cetak berita acara" onClick={() => printPleno(row.id)}><Printer size={13} /></Button><Button size="sm" variant="ghost" onClick={() => { setEditing(row); setOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleting(row)}><Trash2 size={13} className="text-red-600" /></Button></div> },
    ]} /></Card> : <div className="space-y-4" id="kurikulum-print"><div className="flex justify-end print-hidden"><Button size="sm" variant="outline" onClick={() => window.print()}><Printer size={13} /> Cetak Laporan</Button></div>{laporan.data && <><div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{Object.entries(laporan.data.evidence).map(([key, value]) => <Card key={key} className="p-4"><div className="text-xs font-semibold uppercase text-[var(--muted)]">{key.replace(/_/g, ' ')}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}</div><Card><CardHeader>Ringkasan Kesiapan Kurikulum</CardHeader><div className="grid gap-3 p-4 text-sm sm:grid-cols-2"><p>Progres bab: <strong>{laporan.data.progress.bab_pct ?? 0}%</strong></p><p>Progres discovery: <strong>{laporan.data.progress.discovery_pct ?? 0}%</strong></p><p>Perangkat disahkan: <strong>{laporan.data.perangkat_stats.disahkan ?? 0}</strong> / {laporan.data.perangkat_stats.total ?? 0}</p><p>Supervisi selesai: <strong>{laporan.data.supervisi_stats.selesai ?? 0}</strong> / {laporan.data.supervisi_stats.total ?? 0}</p></div></Card></>}</div>}
    <PlenoDialog open={open} onClose={() => { setOpen(false); setEditing(null) }} record={editing} /><ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Berita Acara?" loading={remove.isPending} />
  </div>
}
