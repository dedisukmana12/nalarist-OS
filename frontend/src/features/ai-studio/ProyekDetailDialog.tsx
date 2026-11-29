import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { ArrowRight, CheckCircle2, Download, Loader2 } from 'lucide-react'
import { apiDownload, apiFetch } from '../../lib/api-client'
import { Badge, Button, Dialog } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import type { AiProyekItem } from './types'

const steps = [
  { key: 'tp', label: 'TP / ATP', path: 'derive-tp', rank: 1 },
  { key: 'prota', label: 'Prota / Promes', path: 'prota-promes', rank: 2 },
  { key: 'modul', label: 'Modul Ajar DOCX', path: 'modul-ajar', rank: 3 },
  { key: 'lkpd', label: 'LKPD DOCX', path: 'lkpd', rank: 4 },
  { key: 'kisi', label: 'Kisi-kisi HOTS', path: 'kisi-kisi', rank: 5 },
  { key: 'cbt', label: 'Inject Bank Soal CBT', path: 'inject-cbt', rank: 6 },
]
const rankForStatus: Record<AiProyekItem['status_tahap'], number> = { draft: 0, tp_done: 1, prota_done: 2, modul_done: 3, complete: 6 }

export default function ProyekDetailDialog({ project, open, onClose, onChanged }: {
  project: AiProyekItem | null; open: boolean; onClose: () => void; onChanged: () => void
}) {
  const { toast } = useToast()
  const [downloading, setDownloading] = useState(false)
  const mutation = useMutation({
    mutationFn: async ({ path, id_proyek }: { path: string; id_proyek: number }) => apiFetch(`/ai/studio/proyek/${path}`, { method: 'POST', body: { id_proyek } }),
    onSuccess: (_data, variables) => {
      toast(`Tahap ${variables.path} berhasil diproses.`, 'success')
      onChanged()
      onClose()
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  if (!project) return null
  const currentRank = rankForStatus[project.status_tahap]
  const download = async () => {
    setDownloading(true)
    try { await apiDownload(`/ai/studio/proyek/bundle?id_proyek=${project.id}`, `Proyek_AI_${project.id}.zip`); toast('Arsip proyek diunduh.', 'success') }
    catch (error) { toast((error as Error).message, 'error') }
    finally { setDownloading(false) }
  }
  return (
    <Dialog open={open} onClose={onClose} title={project.judul_proyek} wide>
      <div className="space-y-5">
        <div className="flex flex-wrap gap-2"><Badge tone="info">{project.nama_mapel || 'Umum'}</Badge><Badge tone="neutral">Fase {project.fase} • Kelas {project.tingkat}</Badge><Badge tone={project.status_tahap === 'complete' ? 'success' : 'warning'}>{project.status_tahap}</Badge></div>
        <div className="grid gap-3 sm:grid-cols-2">
          {steps.map((step, index) => {
            const done = currentRank >= step.rank
            const available = currentRank + 1 >= step.rank || currentRank >= 3
            return (
              <div key={step.key} className="rounded-xl border border-[var(--border)] p-4">
                <div className="mb-2 flex items-center justify-between"><div className="text-sm font-bold">{index + 1}. {step.label}</div>{done ? <CheckCircle2 size={18} className="text-emerald-600" /> : <Badge tone={available ? 'info' : 'neutral'}>{available ? 'Siap' : 'Menunggu'}</Badge>}</div>
                <Button size="sm" variant={done ? 'outline' : 'primary'} disabled={!available || mutation.isPending} onClick={() => mutation.mutate({ path: step.path, id_proyek: project.id })}>
                  {mutation.isPending && mutation.variables?.path === step.path ? <Loader2 size={13} className="animate-spin" /> : <ArrowRight size={13} />} {done ? 'Proses Ulang' : 'Jalankan'}
                </Button>
              </div>
            )
          })}
        </div>
        <div className="flex justify-end"><Button variant="outline" onClick={download} disabled={downloading}><Download size={14} /> {downloading ? 'Menyiapkan…' : 'Unduh ZIP Proyek'}</Button></div>
      </div>
    </Dialog>
  )
}
