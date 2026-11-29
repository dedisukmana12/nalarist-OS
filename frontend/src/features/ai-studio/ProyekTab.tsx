import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Play, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import type { AiProyekItem, AiStudioOverview } from './types'
import CreateProyekDialog from './CreateProyekDialog'
import ProyekDetailDialog from './ProyekDetailDialog'

const badge = (status: AiProyekItem['status_tahap']) => {
  if (status === 'complete') return { tone: 'success' as const, label: 'Paket Lengkap' }
  if (status === 'modul_done') return { tone: 'info' as const, label: 'Modul Ajar Siap' }
  if (status === 'prota_done') return { tone: 'info' as const, label: 'Prota & Promes Siap' }
  if (status === 'tp_done') return { tone: 'warning' as const, label: 'TP & ATP Siap' }
  return { tone: 'neutral' as const, label: 'Draft Proyek' }
}

export default function ProyekTab({ data, boot: _boot, onChanged }: { data: AiStudioOverview; boot: BootstrapData; onChanged: () => void }) {
  const { toast } = useToast()
  const [createOpen, setCreateOpen] = useState(false)
  const [active, setActive] = useState<AiProyekItem | null>(null)
  const [deleting, setDeleting] = useState<AiProyekItem | null>(null)
  const deleteMutation = useMutation({
    mutationFn: (id: number) => apiFetch('/ai/studio/proyek/delete', { method: 'POST', body: { id } }),
    onSuccess: () => { toast('Proyek ajar dihapus.', 'success'); setDeleting(null); onChanged() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const columns: DataTableColumn<AiProyekItem>[] = [
    { key: 'judul', header: 'Judul Proyek', render: (row) => <div><div className="font-bold">{row.judul_proyek}</div><div className="text-xs text-[var(--muted)]">ID #{row.id}</div></div> },
    { key: 'mapel', header: 'Mapel & Sasaran', render: (row) => <div className="flex flex-wrap gap-1"><Badge tone="neutral">{row.nama_mapel || 'Umum'}</Badge><Badge tone="info">Fase {row.fase} • Kelas {row.tingkat}</Badge></div> },
    { key: 'status', header: 'Tahap Estafet', render: (row) => { const item = badge(row.status_tahap); return <Badge tone={item.tone}>{item.label}</Badge> } },
    { key: 'aksi', header: 'Aksi', headerClassName: 'text-right', render: (row) => (
      <div className="flex justify-end gap-1.5">
        <Button size="sm" onClick={() => setActive(row)}><Play size={12} /> Buka Alur</Button>
        <Button size="sm" variant="outline" onClick={() => setDeleting(row)} aria-label={`Hapus ${row.judul_proyek}`}><Trash2 size={13} className="text-red-500" /></Button>
      </div>
    ) },
  ]
  return (
    <div className="space-y-3">
      <div className="flex justify-end"><Button size="sm" onClick={() => setCreateOpen(true)}><Plus size={14} /> Proyek Baru</Button></div>
      <DataTable columns={columns} rows={data.proyek_list} getRowKey={(row) => row.id} emptyTitle="Belum ada proyek ajar" emptyDescription="Mulai alur CP → TP/ATP → Prota/Promes → Modul → LKPD → CBT." emptyAction={<Button size="sm" onClick={() => setCreateOpen(true)}><Plus size={14} /> Buat Proyek</Button>} />
      <CreateProyekDialog open={createOpen} onClose={() => setCreateOpen(false)} mapelList={data.mapel_list} onSuccess={onChanged} />
      <ProyekDetailDialog project={active} open={Boolean(active)} onClose={() => setActive(null)} onChanged={onChanged} />
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && deleteMutation.mutate(deleting.id)} title="Hapus proyek ajar?" description={`Proyek “${deleting?.judul_proyek ?? ''}” beserta media terkait akan dihapus.`} confirmLabel="Hapus Proyek" loading={deleteMutation.isPending} />
    </div>
  )
}
