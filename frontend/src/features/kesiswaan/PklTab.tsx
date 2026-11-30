import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BriefcaseBusiness, Pencil, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'

interface Student { id_siswa: number; nama: string; nis: string }
interface Grade { aspek: string; nilai: number; deskripsi: string }
interface PklRow { id: number; id_siswa: number; nama: string; nis: string; nama_kelas: string | null; perusahaan: string; lokasi: string | null; bidang: string | null; pembimbing_sekolah: string | null; pembimbing_industri: string | null; tanggal_mulai: string | null; tanggal_selesai: string | null; status: string; catatan: string | null; grades: Grade[]; rata_rata: number | null }
const blankGrades = (): Grade[] => [{ aspek: 'Disiplin & Tanggung Jawab', nilai: 0, deskripsi: '' }, { aspek: 'Kompetensi Teknis', nilai: 0, deskripsi: '' }, { aspek: 'Produktivitas & Kualitas', nilai: 0, deskripsi: '' }]

export default function PklTab({ students, canManage }: { students: Student[]; canManage: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const list = useQuery({ queryKey: ['smk-pkl'], queryFn: async () => (await apiFetch<{ items: PklRow[] }>('/kesiswaan/pkl')).data })
  const [open, setOpen] = useState(false); const [editing, setEditing] = useState<PklRow | null>(null); const [deleting, setDeleting] = useState<PklRow | null>(null)
  const [form, setForm] = useState({ id_siswa: 0, perusahaan: '', lokasi: '', bidang: '', pembimbing_sekolah: '', pembimbing_industri: '', tanggal_mulai: '', tanggal_selesai: '', status: 'direncanakan', catatan: '', grades: blankGrades() })
  const openForm = (row?: PklRow) => {
    setEditing(row ?? null); setOpen(true)
    setForm(row ? { id_siswa: row.id_siswa, perusahaan: row.perusahaan, lokasi: row.lokasi ?? '', bidang: row.bidang ?? '', pembimbing_sekolah: row.pembimbing_sekolah ?? '', pembimbing_industri: row.pembimbing_industri ?? '', tanggal_mulai: row.tanggal_mulai ?? '', tanggal_selesai: row.tanggal_selesai ?? '', status: row.status, catatan: row.catatan ?? '', grades: row.grades.length ? row.grades : blankGrades() } : { id_siswa: 0, perusahaan: '', lokasi: '', bidang: '', pembimbing_sekolah: '', pembimbing_industri: '', tanggal_mulai: '', tanggal_selesai: '', status: 'direncanakan', catatan: '', grades: blankGrades() })
  }
  const save = useMutation({ mutationFn: () => apiFetch('/kesiswaan/pkl/save', { method: 'POST', body: { ...form, id: editing?.id ?? 0 } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['smk-pkl'] }); setOpen(false); toast('Data PKL disimpan.', 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/kesiswaan/pkl/delete', { method: 'POST', body: { id } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['smk-pkl'] }); setDeleting(null); toast('Data PKL dihapus.', 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><BriefcaseBusiness size={16} /> PKL / Prakerin & BKK</span>{canManage && <Button size="sm" onClick={() => openForm()}><Plus size={13} /> Tambah Penempatan</Button>}</CardHeader>
    <DataTable<PklRow> rows={list.data?.items ?? []} getRowKey={(row) => row.id} loading={list.isLoading} emptyTitle="Belum ada penempatan PKL" columns={[
      { key: 'siswa', header: 'Siswa / Kelas', render: (row) => <div><div className="font-bold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nama_kelas ?? '-'}</div></div> },
      { key: 'industri', header: 'DU/DI & Bidang', render: (row) => <div><div className="font-bold">{row.perusahaan}</div><div className="text-xs text-[var(--muted)]">{[row.lokasi, row.bidang].filter(Boolean).join(' • ')}</div></div> },
      { key: 'pembimbing', header: 'Pembimbing', render: (row) => <div className="text-xs"><div>Sekolah: {row.pembimbing_sekolah || '-'}</div><div>Industri: {row.pembimbing_industri || '-'}</div></div> },
      { key: 'periode', header: 'Periode', render: (row) => <div className="text-xs">{row.tanggal_mulai ?? '-'}<br />{row.tanggal_selesai ?? '-'}</div> },
      { key: 'nilai', header: 'Nilai', render: (row) => <Badge tone={row.rata_rata !== null && row.rata_rata >= 75 ? 'success' : 'warning'}>{row.rata_rata ?? 'Belum dinilai'}</Badge> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone="info">{row.status}</Badge> },
      ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: PklRow) => <div className="flex justify-end gap-1"><Button size="sm" variant="outline" onClick={() => openForm(row)}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /></Button></div> }] : []),
    ]} />
    <Dialog open={open} onClose={() => setOpen(false)} title={`${editing ? 'Edit' : 'Tambah'} Penempatan PKL`} wide><form className="space-y-3" onSubmit={(event) => { event.preventDefault(); save.mutate() }}>
      <div className="grid gap-3 sm:grid-cols-2"><label className="text-xs font-semibold">Siswa<Select value={form.id_siswa} onChange={(event) => setForm({ ...form, id_siswa: Number(event.target.value) })} required><option value={0}>Pilih siswa</option>{students.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} ({student.nis})</option>)}</Select></label><label className="text-xs font-semibold">Status<Select value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>{['direncanakan', 'berlangsung', 'selesai', 'dibatalkan'].map((status) => <option key={status} value={status}>{status}</option>)}</Select></label></div>
      <label className="block text-xs font-semibold">Nama DU/DI / Industri *<Input required value={form.perusahaan} onChange={(event) => setForm({ ...form, perusahaan: event.target.value })} /></label>
      <div className="grid gap-3 sm:grid-cols-2"><label className="text-xs font-semibold">Lokasi<Input value={form.lokasi} onChange={(event) => setForm({ ...form, lokasi: event.target.value })} /></label><label className="text-xs font-semibold">Bidang<Input value={form.bidang} onChange={(event) => setForm({ ...form, bidang: event.target.value })} /></label></div>
      <div className="grid gap-3 sm:grid-cols-2"><label className="text-xs font-semibold">Pembimbing Sekolah<Input value={form.pembimbing_sekolah} onChange={(event) => setForm({ ...form, pembimbing_sekolah: event.target.value })} /></label><label className="text-xs font-semibold">Pembimbing Industri<Input value={form.pembimbing_industri} onChange={(event) => setForm({ ...form, pembimbing_industri: event.target.value })} /></label></div>
      <div className="grid gap-3 sm:grid-cols-2"><label className="text-xs font-semibold">Tanggal Mulai<Input type="date" value={form.tanggal_mulai} onChange={(event) => setForm({ ...form, tanggal_mulai: event.target.value })} /></label><label className="text-xs font-semibold">Tanggal Selesai<Input type="date" value={form.tanggal_selesai} onChange={(event) => setForm({ ...form, tanggal_selesai: event.target.value })} /></label></div>
      <div className="space-y-2 rounded-xl border border-[var(--border)] p-3"><div className="text-xs font-bold">Penilaian Industri</div>{form.grades.map((grade, index) => <div key={index} className="grid gap-2 sm:grid-cols-[1fr_100px]"><Input value={grade.aspek} onChange={(event) => setForm({ ...form, grades: form.grades.map((item, itemIndex) => itemIndex === index ? { ...item, aspek: event.target.value } : item) })} /><Input type="number" min={0} max={100} value={grade.nilai} onChange={(event) => setForm({ ...form, grades: form.grades.map((item, itemIndex) => itemIndex === index ? { ...item, nilai: Number(event.target.value) } : item) })} /><Textarea className="sm:col-span-2" rows={2} value={grade.deskripsi} onChange={(event) => setForm({ ...form, grades: form.grades.map((item, itemIndex) => itemIndex === index ? { ...item, deskripsi: event.target.value } : item) })} placeholder="Deskripsi capaian" /></div>)}</div>
      <label className="block text-xs font-semibold">Catatan<Textarea rows={2} value={form.catatan} onChange={(event) => setForm({ ...form, catatan: event.target.value })} /></label>
      <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button><Button type="submit" disabled={save.isPending || !form.id_siswa}>{save.isPending ? 'Menyimpan…' : 'Simpan PKL'}</Button></div>
    </form></Dialog>
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Data PKL?" confirmLabel="Hapus" loading={remove.isPending} />
  </Card>
}
