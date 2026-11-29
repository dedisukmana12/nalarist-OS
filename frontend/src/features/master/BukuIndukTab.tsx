import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookMarked, Pencil, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, buildPagination, FormActions, FormField, invalidateMaster, MasterControls, selectClass, useDebounced } from './MasterShared'
import { studentStatusLabels, type BukuIndukList, type BukuIndukRow, type SiswaDetail } from './types'

const BookSchema = z.object({
  nama_panggilan: z.string(), bahasa: z.string(), rombel_awal: z.string(), jml_saudara_kandung: z.number().nonnegative(), jml_saudara_tiri: z.number().nonnegative(), jml_saudara_angkat: z.number().nonnegative(),
  yatim: z.number().nonnegative(), tinggal_bersama: z.string(), jarak: z.string(), gol_darah: z.string(), penyakit: z.string(), kelainan_fisik: z.string(), kegemaran: z.string(), beasiswa: z.string(),
  no_ijazah_sebelumnya: z.string(), tahun_lulus_sebelumnya: z.string(), pindahan_dari: z.string(), alasan_kepindahan: z.string(),
  agama_ayah: z.string(), tempat_lahir_ayah: z.string(), wn_ayah: z.string(), penghasilan_ayah: z.string(), hidup_meninggal_ayah: z.string(),
  agama_ibu: z.string(), tempat_lahir_ibu: z.string(), wn_ibu: z.string(), penghasilan_ibu: z.string(), hidup_meninggal_ibu: z.string(),
  tempat_lahir_wali: z.string(), agama_wali: z.string(), wn_wali: z.string(), penghasilan_wali: z.string(),
  status: z.number().int().min(1).max(4), tahun_lulus: z.number().nonnegative(), no_ijazah: z.string(), kelas_akhir: z.string(), lanjut_ke: z.string(), pindah_ke: z.string(), alasan_pindah: z.string(), tgl_pindah: z.string(), bekerja_di: z.string(), catatan_penting: z.string(),
})
type BookForm = z.infer<typeof BookSchema>
const defaults: BookForm = { nama_panggilan: '', bahasa: '', rombel_awal: '', jml_saudara_kandung: 0, jml_saudara_tiri: 0, jml_saudara_angkat: 0, yatim: 0, tinggal_bersama: '1', jarak: '', gol_darah: '', penyakit: '', kelainan_fisik: '', kegemaran: '', beasiswa: '', no_ijazah_sebelumnya: '', tahun_lulus_sebelumnya: '', pindahan_dari: '', alasan_kepindahan: '', agama_ayah: '', tempat_lahir_ayah: '', wn_ayah: '', penghasilan_ayah: '', hidup_meninggal_ayah: '', agama_ibu: '', tempat_lahir_ibu: '', wn_ibu: '', penghasilan_ibu: '', hidup_meninggal_ibu: '', tempat_lahir_wali: '', agama_wali: '', wn_wali: '', penghasilan_wali: '', status: 1, tahun_lulus: 0, no_ijazah: '', kelas_akhir: '', lanjut_ke: '', pindah_ke: '', alasan_pindah: '', tgl_pindah: '', bekerja_di: '', catatan_penting: '' }

export default function BukuIndukTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [status, setStatus] = useState(0)
  const [angkatan, setAngkatan] = useState('')
  const [editing, setEditing] = useState<BukuIndukRow | null>(null)
  const [syncing, setSyncing] = useState(false)
  const query = new URLSearchParams({ page: String(page), per_page: String(perPage), search: debounced })
  if (status) query.set('status', String(status)); if (angkatan) query.set('angkatan', angkatan)
  const list = useQuery({ queryKey: ['master-list', 'buku-induk', query.toString()], queryFn: async () => apiFetch<BukuIndukList>(`/master/buku-induk?${query}`) })
  const sync = useMutation({ mutationFn: () => apiFetch('/master/buku-induk/sync', { method: 'POST', body: { sync: 1 } }), onSuccess: (response) => { invalidateMaster(qc); setSyncing(false); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const columns = [
    { key: 'nama', header: 'Peserta Didik', render: (row: BukuIndukRow) => <div><div className="font-bold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.nis} / {row.nisn} • Angkatan {row.tahun_masuk || '-'}</div></div> },
    { key: 'status', header: 'Status Arsip', render: (row: BukuIndukRow) => <Badge tone={row.status === 1 ? 'success' : row.status === 2 ? 'info' : 'warning'}>{studentStatusLabels[row.status]}</Badge> },
    { key: 'kelas', header: 'Kelas Akhir', render: (row: BukuIndukRow) => row.kelas_akhir || '-' },
    { key: 'ijazah', header: 'Ijazah / Lanjut', render: (row: BukuIndukRow) => <span className="text-xs">{row.no_ijazah || '-'}<br />{row.lanjut_ke || row.pindah_ke || '-'}</span> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: BukuIndukRow) => <Button size="sm" variant="outline" onClick={() => setEditing(row)}><Pencil size={12} /> Edit Arsip</Button> }] : []),
  ]
  return <Card>
    <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="flex items-center gap-2 text-sm font-bold"><BookMarked size={16} className="text-teal-nos" /> Arsip Buku Induk</div><div className="text-xs text-[var(--muted)]">Arsip akademik siswa untuk lulus, pindah, dan keluar</div></div>{canManage && <Button size="sm" variant="outline" onClick={() => setSyncing(true)}><RefreshCw size={13} /> Sinkronkan</Button>}</div>
    <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching}>
      <select value={status} onChange={(event) => { setStatus(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Status</option>{Object.entries(studentStatusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>
      <select value={angkatan} onChange={(event) => { setAngkatan(event.target.value); setPage(1) }} className={`${selectClass} w-auto`}><option value="">Semua Angkatan</option>{list.data?.data.angkatan_options.map((item) => <option key={item.value} value={item.value}>{item.value}</option>)}</select>
    </MasterControls>
    <DataTable<BukuIndukRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_siswa} loading={list.isLoading} emptyTitle="Belum ada arsip buku induk" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
    {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    {editing && <BookDialog open onClose={() => setEditing(null)} student={editing} />}
    <ConfirmDialog open={syncing} onClose={() => setSyncing(false)} onConfirm={() => sync.mutate()} title="Sinkronkan Buku Induk?" description="Entri buku induk akan dibuat untuk siswa yang belum memiliki arsip. Data arsip yang sudah ada tidak ditimpa." confirmLabel="Sinkronkan" loading={sync.isPending} />
  </Card>
}

function BookDialog({ open, onClose, student }: { open: boolean; onClose: () => void; student: BukuIndukRow }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const detail = useQuery({ queryKey: ['master-detail', 'siswa', student.id_siswa], queryFn: async () => (await apiFetch<SiswaDetail>(`/master/detail/siswa?id_siswa=${student.id_siswa}`)).data })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<BookForm>({ resolver: zodResolver(BookSchema), defaultValues: defaults })
  useEffect(() => {
    if (!open) return
    const record = (detail.data?.buku_induk ?? {}) as Record<string, unknown>
    const values = Object.fromEntries(Object.keys(defaults).map((key) => [key, String(record[key] ?? defaults[key as keyof BookForm])])) as unknown as BookForm
    for (const key of ['jml_saudara_kandung', 'jml_saudara_tiri', 'jml_saudara_angkat', 'yatim', 'status', 'tahun_lulus'] as const) values[key] = Number(values[key]) || 0
    reset(values)
  }, [open, detail.data, reset])
  const save = useMutation({ mutationFn: (values: BookForm) => apiFetch('/master/buku-induk/save', { method: 'POST', body: { ...values, id_siswa: student.id_siswa } }), onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  const text = (name: keyof BookForm, label: string) => <FormField label={label} error={errors[name]?.message}><Input {...register(name)} /></FormField>
  return <Dialog open={open} onClose={onClose} wide title={`Buku Induk — ${student.nama}`}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-4">
    <div className="grid gap-3 sm:grid-cols-4">{text('nama_panggilan', 'Nama Panggilan')}{text('bahasa', 'Bahasa')}{text('rombel_awal', 'Rombel Awal')}<FormField label="Jml. Saudara Kandung"><Input type="number" {...register('jml_saudara_kandung', { valueAsNumber: true })} /></FormField><FormField label="Jml. Saudara Tiri"><Input type="number" {...register('jml_saudara_tiri', { valueAsNumber: true })} /></FormField><FormField label="Jml. Saudara Angkat"><Input type="number" {...register('jml_saudara_angkat', { valueAsNumber: true })} /></FormField><FormField label="Yatim"><Input type="number" {...register('yatim', { valueAsNumber: true })} /></FormField><FormField label="Tinggal Bersama"><Input {...register('tinggal_bersama')} maxLength={1} /></FormField>{text('jarak', 'Jarak')}{text('gol_darah', 'Golongan Darah')}</div>
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Penyakit / Riwayat Kesehatan"><Textarea {...register('penyakit')} rows={2} /></FormField><FormField label="Kelainan Fisik"><Textarea {...register('kelainan_fisik')} rows={2} /></FormField><FormField label="Kegemaran"><Textarea {...register('kegemaran')} rows={2} /></FormField><FormField label="Beasiswa"><Textarea {...register('beasiswa')} rows={2} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-3">{text('no_ijazah_sebelumnya', 'No. Ijazah Sebelumnya')}{text('tahun_lulus_sebelumnya', 'Tahun Lulus Sebelumnya')}{text('pindahan_dari', 'Pindahan Dari')}</div>
    <FormField label="Alasan Kepindahan"><Textarea {...register('alasan_kepindahan')} rows={2} /></FormField>
    <section><h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Data Orang Tua & Wali</h3><div className="grid gap-3 sm:grid-cols-3">{text('agama_ayah', 'Agama Ayah')}{text('tempat_lahir_ayah', 'Tempat Lahir Ayah')}{text('wn_ayah', 'Warga Negara Ayah')}{text('penghasilan_ayah', 'Penghasilan Ayah')}{text('hidup_meninggal_ayah', 'Status Ayah')}{text('agama_ibu', 'Agama Ibu')}{text('tempat_lahir_ibu', 'Tempat Lahir Ibu')}{text('wn_ibu', 'Warga Negara Ibu')}{text('penghasilan_ibu', 'Penghasilan Ibu')}{text('hidup_meninggal_ibu', 'Status Ibu')}{text('tempat_lahir_wali', 'Tempat Lahir Wali')}{text('agama_wali', 'Agama Wali')}{text('wn_wali', 'Warga Negara Wali')}{text('penghasilan_wali', 'Penghasilan Wali')}</div></section>
    <div className="grid gap-3 sm:grid-cols-4"><FormField label="Status" error={errors.status?.message}><select {...register('status', { valueAsNumber: true })} className={selectClass}>{Object.entries(studentStatusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select></FormField><FormField label="Tahun Lulus"><Input type="number" {...register('tahun_lulus', { valueAsNumber: true })} /></FormField>{text('no_ijazah', 'No. Ijazah')}{text('kelas_akhir', 'Kelas Akhir')}{text('lanjut_ke', 'Lanjut Ke')}{text('pindah_ke', 'Pindah Ke')}{text('tgl_pindah', 'Tanggal Pindah')}{text('bekerja_di', 'Bekerja Di')}</div>
    <FormField label="Alasan Pindah"><Input {...register('alasan_pindah')} /></FormField><FormField label="Catatan Penting"><Textarea {...register('catatan_penting')} rows={3} /></FormField>
    <ApiRowError error={detail.error} /><ApiRowError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} saveLabel="Simpan Arsip" />
  </form></Dialog>
}
