import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FileText, Pencil, Plus, Printer, Trash2 } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import type { RaporOptions } from './types'

interface NarasiRow { id: number; id_siswa: number; nama: string; nis: string; nama_kelas: string; semester: string | null; status: 'draft' | 'final'; tanggal: string | null; refleksi_ortu: string | null; catatan_guru?: string | null }
interface NarasiDetail { report: NarasiRow; items: Array<{ domain: string; label: string; deskripsi: string | null; status: string }>; lampiran: Array<{ id: number; url: string; nama_file: string }> }
const domains = [
  ['agama_budi_pekerti', 'Agama & Budi Pekerti'],
  ['jati_diri', 'Jati Diri'],
  ['literasi_matematika_sains_teknologi_rekayasa_seni', 'Dasar Literasi, Matematika, Sains, Teknologi, Rekayasa & Seni'],
] as const
const emptyItems = () => domains.map(([domain]) => ({ domain, status: 'mulai', deskripsi: '' }))

export default function NarasiTab() {
  const qc = useQueryClient(); const { toast } = useToast()
  const [open, setOpen] = useState(false); const [editing, setEditing] = useState<NarasiRow | null>(null); const [deleting, setDeleting] = useState<NarasiRow | null>(null)
  const [studentId, setStudentId] = useState(0); const [status, setStatus] = useState('draft'); const [tanggal, setTanggal] = useState(new Date().toISOString().slice(0, 10))
  const [refleksi, setRefleksi] = useState(''); const [catatan, setCatatan] = useState(''); const [items, setItems] = useState(emptyItems()); const [files, setFiles] = useState<File[]>([])
  const list = useQuery({ queryKey: ['rapor-narasi'], queryFn: async () => (await apiFetch<{ items: NarasiRow[] }>('/rapor/narasi')).data })
  const options = useQuery({ queryKey: ['rapor-options'], queryFn: async () => (await apiFetch<RaporOptions>('/rapor/options')).data })
  const reset = () => { setEditing(null); setStudentId(0); setStatus('draft'); setTanggal(new Date().toISOString().slice(0, 10)); setRefleksi(''); setCatatan(''); setItems(emptyItems()); setFiles([]) }
  const openForm = async (row?: NarasiRow) => {
    reset()
    if (!row) { setOpen(true); return }
    try {
      const detail = await apiFetch<NarasiDetail>(`/rapor/narasi/detail?id=${row.id}`)
      setEditing(row); setStudentId(row.id_siswa); setStatus(row.status); setTanggal(row.tanggal ?? ''); setRefleksi(row.refleksi_ortu ?? '')
      setCatatan(detail.data.report.catatan_guru ?? '')
      setItems(domains.map(([domain]) => { const found = detail.data.items.find((item) => item.domain === domain); return { domain, status: found?.status ?? 'mulai', deskripsi: found?.deskripsi ?? '' } }))
      setOpen(true)
    } catch (error) {
      toast((error as Error).message, 'error')
    }
  }
  const save = useMutation({
    mutationFn: () => {
      const form = new FormData(); form.append('id', String(editing?.id ?? 0)); form.append('id_siswa', String(studentId)); form.append('status', status); form.append('tanggal', tanggal); form.append('refleksi_ortu', refleksi); form.append('catatan_guru', catatan)
      items.forEach((item, index) => { form.append(`items[${index}][domain]`, item.domain); form.append(`items[${index}][status]`, item.status); form.append(`items[${index}][deskripsi]`, item.deskripsi) })
      files.forEach((file) => form.append('lampiran[]', file))
      return apiUpload('/rapor/narasi/save', form)
    },
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-narasi'] }); setOpen(false); toast('Rapor narasi disimpan.', 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/rapor/narasi/delete', { method: 'POST', body: { id } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-narasi'] }); setDeleting(null); toast('Rapor narasi dihapus.', 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <div className="space-y-4">
    <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><FileText size={16} /> Rapor Narasi Perkembangan Anak</span><Button size="sm" onClick={() => openForm()}><Plus size={13} /> Buat Rapor</Button></CardHeader>
      <DataTable<NarasiRow> rows={list.data?.items ?? []} getRowKey={(row) => row.id} loading={list.isLoading} emptyTitle="Belum ada rapor narasi" columns={[
        { key: 'siswa', header: 'Anak / Kelas', render: (row) => <div><div className="font-bold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nama_kelas}</div></div> },
        { key: 'semester', header: 'Semester', render: (row) => row.semester ?? '-' },
        { key: 'tanggal', header: 'Tanggal', render: (row) => row.tanggal ?? '-' },
        { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'final' ? 'success' : 'warning'}>{row.status}</Badge> },
        { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex flex-wrap justify-end gap-1"><Button size="sm" variant="outline" onClick={() => openForm(row)}><Pencil size={12} /> Edit</Button><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold" href={`/api/v1/rapor/narasi/print?id=${row.id}`} target="_blank" rel="noreferrer"><Printer size={12} /> Cetak</a><Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /></Button></div> },
      ]} />
    </Card>
    <Dialog open={open} onClose={() => setOpen(false)} title={`${editing ? 'Edit' : 'Buat'} Rapor Narasi`} wide>
      <form className="space-y-3" onSubmit={(event) => { event.preventDefault(); save.mutate() }}>
        <div className="grid gap-3 sm:grid-cols-3"><label className="text-xs font-semibold">Anak<Select value={studentId} onChange={(event) => setStudentId(Number(event.target.value))} required><option value={0}>Pilih anak</option>{options.data?.students.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}</option>)}</Select></label><label className="text-xs font-semibold">Status<Select value={status} onChange={(event) => setStatus(event.target.value)}><option value="draft">Draft</option><option value="final">Final</option></Select></label><label className="text-xs font-semibold">Tanggal<Input type="date" value={tanggal} onChange={(event) => setTanggal(event.target.value)} required /></label></div>
        {domains.map(([domain, label], index) => <div key={domain} className="rounded-xl border border-[var(--border)] p-3"><div className="flex flex-wrap items-center justify-between gap-2"><div className="text-sm font-bold">{label}</div><Select value={items[index].status} onChange={(event) => setItems((current) => current.map((item, itemIndex) => itemIndex === index ? { ...item, status: event.target.value } : item))}><option value="mulai">Mulai Berkembang</option><option value="berkembang">Berkembang Sesuai Harapan</option><option value="sesuai">Sangat Baik</option><option value="sangat_baik">Luar Biasa</option></Select></div><Textarea className="mt-2" rows={3} value={items[index].deskripsi} onChange={(event) => setItems((current) => current.map((item, itemIndex) => itemIndex === index ? { ...item, deskripsi: event.target.value } : item))} placeholder="Narasi observasi guru…" /></div>)}
        <label className="block text-xs font-semibold">Refleksi Orang Tua<Textarea rows={3} value={refleksi} onChange={(event) => setRefleksi(event.target.value)} /></label>
        <label className="block text-xs font-semibold">Catatan Guru<Textarea rows={2} value={catatan} onChange={(event) => setCatatan(event.target.value)} /></label>
        <label className="block text-xs font-semibold">Lampiran Foto / Karya Anak<input className="mt-1 block w-full text-xs" type="file" multiple accept="image/png,image/jpeg,image/webp,application/pdf" onChange={(event) => setFiles(Array.from(event.target.files ?? []))} /></label>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button><Button type="submit" disabled={save.isPending || !studentId}>{save.isPending ? 'Menyimpan…' : 'Simpan Rapor'}</Button></div>
      </form>
    </Dialog>
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Rapor Narasi?" confirmLabel="Hapus" loading={remove.isPending} />
  </div>
}
