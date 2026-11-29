import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Presentation, Image as ImageIcon, Clapperboard, Download, Send, Trash2, Plus } from 'lucide-react'
import { z } from 'zod'
import { apiDownload, apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { GenerateGambarSchema, GenerateSlideSchema, type AiMediaItem, type AiStudioOverview, type GenerateGambarForm, type GenerateSlideForm } from './types'

const PublishSchema = z.object({ judul_materi: z.string().min(3), deskripsi: z.string().optional(), id_kelas: z.string().optional() })

export default function MediaTab({ data, boot: _boot, onChanged }: { data: AiStudioOverview; boot: BootstrapData; onChanged: () => void }) {
  const { toast } = useToast()
  const [tab, setTab] = useState<'slide' | 'visual' | 'media'>('slide')
  const [slideOpen, setSlideOpen] = useState(false)
  const [visualOpen, setVisualOpen] = useState(false)
  const [storyOpen, setStoryOpen] = useState(false)
  const [publishing, setPublishing] = useState<AiMediaItem | null>(null)
  const [deleting, setDeleting] = useState<AiMediaItem | null>(null)
  const [storyTopic, setStoryTopic] = useState('')
  const [storyMapel, setStoryMapel] = useState(0)
  const slideForm = useForm<GenerateSlideForm>({ resolver: zodResolver(GenerateSlideSchema), defaultValues: { topik: '', id_mapel: 0, fase: 'E', durasi: '2 JP', gaya: 'modern_emerald' } })
  const visualForm = useForm<GenerateGambarForm>({ resolver: zodResolver(GenerateGambarSchema), defaultValues: { deskripsi: '', id_mapel: 0, gaya: 'diagram_schematic', rasio: '16:9', target_kelas: 'sma' } })
  const publishForm = useForm<z.infer<typeof PublishSchema>>({ resolver: zodResolver(PublishSchema) })
  const invalidate = () => onChanged()
  const slideMutation = useMutation({
    mutationFn: (values: GenerateSlideForm) => apiFetch('/ai/media/slide', { method: 'POST', body: values }),
    onSuccess: () => { toast('Presentasi PPTX berhasil dibuat.', 'success'); setSlideOpen(false); slideForm.reset(); invalidate() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const visualMutation = useMutation({
    mutationFn: (values: GenerateGambarForm) => apiFetch('/ai/media/visual', { method: 'POST', body: values }),
    onSuccess: () => { toast('Visual edukasi berhasil dibuat.', 'success'); setVisualOpen(false); visualForm.reset(); invalidate() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const storyMutation = useMutation({
    mutationFn: () => apiFetch('/ai/media/storyboard', { method: 'POST', body: { topik: storyTopic, id_mapel: storyMapel, durasi: '3 menit' } }),
    onSuccess: () => { toast('Storyboard video berhasil dibuat.', 'success'); setStoryOpen(false); setStoryTopic(''); invalidate() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const publishMutation = useMutation({
    mutationFn: () => apiFetch('/ai/media/publish', { method: 'POST', body: { id_media: publishing?.id, ...publishForm.getValues(), id_kelas: publishForm.getValues('id_kelas') } }),
    onSuccess: () => { toast('Media diterbitkan ke e-learning.', 'success'); setPublishing(null); publishForm.reset(); invalidate() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const deleteMutation = useMutation({
    mutationFn: (id: number) => apiFetch('/ai/media/delete', { method: 'POST', body: { id_media: id } }),
    onSuccess: () => { toast('Media dihapus.', 'success'); setDeleting(null); invalidate() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const download = async (media: AiMediaItem) => {
    try { await apiDownload(`/ai/media/download?id_media=${media.id}`, media.file_path.split('/').pop() ?? 'media') }
    catch (error) { toast((error as Error).message, 'error') }
  }
  const columns: DataTableColumn<AiMediaItem>[] = [
    { key: 'judul', header: 'Media', render: (row) => <div><div className="font-bold">{row.judul_media}</div><div className="text-xs text-[var(--muted)]">{row.judul_proyek || 'Tanpa proyek'} • {(row.file_size / 1024).toFixed(1)} KB</div></div> },
    { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone="neutral">{row.jenis_media}</Badge> },
    { key: 'status', header: 'Publikasi', render: (row) => <Badge tone={row.terbit_ke_materi ? 'success' : 'warning'}>{row.terbit_ke_materi ? 'Terbit' : 'Draft'}</Badge> },
    { key: 'aksi', header: 'Aksi', headerClassName: 'text-right', render: (row) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => download(row)}><Download size={13} /></Button><Button size="sm" variant="outline" onClick={() => { setPublishing(row); publishForm.reset({ judul_materi: row.judul_media, deskripsi: '', id_kelas: '' }) }}><Send size={13} /> Terbit</Button><Button size="sm" variant="outline" onClick={() => setDeleting(row)}><Trash2 size={13} className="text-red-500" /></Button></div> },
  ]
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        <Button size="sm" variant={tab === 'slide' ? 'primary' : 'outline'} onClick={() => setTab('slide')}><Presentation size={14} /> Slide PPTX</Button>
        <Button size="sm" variant={tab === 'visual' ? 'primary' : 'outline'} onClick={() => setTab('visual')}><ImageIcon size={14} /> Visual SVG</Button>
        <Button size="sm" variant={tab === 'media' ? 'primary' : 'outline'} onClick={() => setTab('media')}><Clapperboard size={14} /> Pustaka Media</Button>
      </div>
      {tab === 'slide' && <Card><CardHeader className="flex items-center justify-between"><span>Generator Presentasi Ajar</span><Button size="sm" onClick={() => setSlideOpen(true)}><Plus size={13} /> Buat Slide</Button></CardHeader><div className="p-5 text-sm text-[var(--muted)]">Susun 5–10 slide pembelajaran bermakna dan unduh `.pptx` asli.</div></Card>}
      {tab === 'visual' && <Card><CardHeader className="flex items-center justify-between"><span>Generator Visual Edukasi</span><Button size="sm" onClick={() => setVisualOpen(true)}><Plus size={13} /> Buat Visual</Button></CardHeader><div className="p-5 text-sm text-[var(--muted)]">Buat diagram SVG resolusi tinggi untuk materi, LKPD, dan presentasi.</div></Card>}
      {tab === 'media' && <DataTable columns={columns} rows={data.media_list} getRowKey={(row) => row.id} emptyTitle="Pustaka media masih kosong" emptyDescription="Buat slide, visual, atau storyboard untuk mulai mengumpulkan media ajar." />}

      <Dialog open={slideOpen} onClose={() => setSlideOpen(false)} title="Generator Slide PPTX">
        <form className="space-y-3" onSubmit={slideForm.handleSubmit((values) => slideMutation.mutate(values))}>
          <div><label className="mb-1 block text-xs font-semibold">Topik</label><Input {...slideForm.register('topik')} />{slideForm.formState.errors.topik && <p className="text-xs text-red-600">{slideForm.formState.errors.topik.message}</p>}</div>
          <div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Mapel</label><Select {...slideForm.register('id_mapel')}><option value={0}>Pilih mapel</option>{data.mapel_list.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Fase</label><Select {...slideForm.register('fase')}>{['A', 'B', 'C', 'D', 'E', 'F'].map((f) => <option key={f} value={f}>Fase {f}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Durasi</label><Input {...slideForm.register('durasi')} /></div><div><label className="mb-1 block text-xs font-semibold">Gaya</label><Select {...slideForm.register('gaya')}><option value="modern_emerald">Modern Emerald</option><option value="minimalis">Minimalis</option><option value="klasik">Klasik</option></Select></div></div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setSlideOpen(false)}>Batal</Button><Button type="submit" disabled={slideMutation.isPending || data.mapel_list.length === 0}>{slideMutation.isPending ? 'Membuat…' : 'Generate PPTX'}</Button></div>
        </form>
      </Dialog>
      <Dialog open={visualOpen} onClose={() => setVisualOpen(false)} title="Generator Visual SVG">
        <form className="space-y-3" onSubmit={visualForm.handleSubmit((values) => visualMutation.mutate(values))}>
          <div><label className="mb-1 block text-xs font-semibold">Deskripsi</label><Textarea {...visualForm.register('deskripsi')} rows={3} /></div>
          <div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Mapel</label><Select {...visualForm.register('id_mapel')}><option value={0}>Pilih mapel</option>{data.mapel_list.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Rasio</label><Select {...visualForm.register('rasio')}><option>16:9</option><option>4:3</option><option>1:1</option></Select></div><div><label className="mb-1 block text-xs font-semibold">Gaya</label><Select {...visualForm.register('gaya')}><option value="diagram_schematic">Diagram Schematik</option><option value="vector_edu">Vector Edukasi</option></Select></div><div><label className="mb-1 block text-xs font-semibold">Target Kelas</label><Select {...visualForm.register('target_kelas')}><option value="sma">SMA/MA</option><option value="smp">SMP/MTs</option><option value="sd">SD/MI</option></Select></div></div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setVisualOpen(false)}>Batal</Button><Button type="submit" disabled={visualMutation.isPending || data.mapel_list.length === 0}>{visualMutation.isPending ? 'Membuat…' : 'Generate SVG'}</Button></div>
        </form>
      </Dialog>
      <Dialog open={storyOpen} onClose={() => setStoryOpen(false)} title="Storyboard Video">
        <div className="space-y-3"><div><label className="mb-1 block text-xs font-semibold">Topik</label><Input value={storyTopic} onChange={(event) => setStoryTopic(event.target.value)} /></div><div><label className="mb-1 block text-xs font-semibold">Mapel</label><Select value={storyMapel} onChange={(event) => setStoryMapel(Number(event.target.value))}><option value={0}>Pilih mapel</option>{data.mapel_list.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}</Select></div><div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setStoryOpen(false)}>Batal</Button><Button onClick={() => storyMutation.mutate()} disabled={storyMutation.isPending || !storyTopic || !storyMapel}>Buat Storyboard</Button></div></div>
      </Dialog>
      <Dialog open={Boolean(publishing)} onClose={() => setPublishing(null)} title="Terbit Media ke E-Learning">
        <form className="space-y-3" onSubmit={publishForm.handleSubmit(() => publishMutation.mutate())}><div><label className="mb-1 block text-xs font-semibold">Judul Materi</label><Input {...publishForm.register('judul_materi')} /></div><div><label className="mb-1 block text-xs font-semibold">Deskripsi</label><Textarea {...publishForm.register('deskripsi')} rows={3} /></div><div><label className="mb-1 block text-xs font-semibold">ID Kelas (pisahkan koma)</label><Input {...publishForm.register('id_kelas')} placeholder="Kosongkan untuk semua kelas yang diizinkan" /></div><div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setPublishing(null)}>Batal</Button><Button type="submit" disabled={publishMutation.isPending}>Terbitkan</Button></div></form>
      </Dialog>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && deleteMutation.mutate(deleting.id)} title="Hapus media?" description={`Media “${deleting?.judul_media ?? ''}” akan dihapus permanen.`} confirmLabel="Hapus Media" loading={deleteMutation.isPending} />
      <Button size="sm" variant="outline" onClick={() => setStoryOpen(true)}><Clapperboard size={14} /> Storyboard Video</Button>
    </div>
  )
}
