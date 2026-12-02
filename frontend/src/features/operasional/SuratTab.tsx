import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Send, Trash2, CheckCircle2, Pencil, Archive } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { DisposisiSchema, SuratSchema, type DisposisiForm, type DisposisiItem, type SuratForm, type SuratItem, type SuratOverview } from './types'

export default function SuratTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const [suratOpen, setSuratOpen] = useState(false); const [editingSurat, setEditingSurat] = useState(false); const [dispOpen, setDispOpen] = useState(false); const [deleting, setDeleting] = useState<SuratItem | null>(null)
  const [nomorSurat, setNomorSurat] = useState('')
  const [templateId, setTemplateId] = useState('')
  const [isiSurat, setIsiSurat] = useState('')
  const [lampiranUrl, setLampiranUrl] = useState('')
  const [dispositionDrafts, setDispositionDrafts] = useState<Record<number, { status: string; note: string }>>({})
  const query = useQuery({ queryKey: ['op-surat'], queryFn: async () => (await apiFetch<SuratOverview>('/operasional/surat')).data })
  const suratForm = useForm<SuratForm>({ resolver: zodResolver(SuratSchema), defaultValues: { jenis: 'keluar', tanggal_surat: new Date().toISOString().slice(0, 10), pengirim_tujuan: '', perihal: '', ringkasan: '', sifat: 'biasa', status: 'tercatat', kode_klasifikasi: '421' } })
  const dispForm = useForm<DisposisiForm>({ resolver: zodResolver(DisposisiSchema), defaultValues: { id_surat: 0, kepada_jabatan: 'Guru Mapel', instruksi: '', batas_waktu: '' } })
  const nextNomor = useMutation({
    mutationFn: async () => (await apiFetch<{ nomor_surat: string }>('/operasional/surat/next-nomor?kode=' + encodeURIComponent(suratForm.getValues('kode_klasifikasi') || '421'))).data,
    onSuccess: (result) => { setNomorSurat(result.nomor_surat); toast('Nomor surat otomatis siap digunakan.', 'success') },
    onError: (e: Error) => toast(e.message, 'error'),
  })
  const saveSurat = useMutation({
    mutationFn: (values: SuratForm) => apiFetch('/operasional/surat/save', {
      method: 'POST',
      body: {
        ...values,
        nomor_surat: editingSurat ? nomorSurat : '',
        isi_surat_html: isiSurat,
        file_lampiran_url: lampiranUrl,
        template_id: templateId ? Number(templateId) : undefined,
      },
    }),
    onSuccess: () => { toast('Surat berhasil disimpan.', 'success'); setSuratOpen(false); suratForm.reset(); setNomorSurat(''); setTemplateId(''); setIsiSurat(''); setLampiranUrl(''); void qc.invalidateQueries({ queryKey: ['op-surat'] }) },
    onError: (e: Error) => toast(e.message, 'error'),
  })
  const saveDisp = useMutation({ mutationFn: (values: DisposisiForm) => apiFetch('/operasional/surat/disposisi', { method: 'POST', body: values }), onSuccess: () => { toast('Disposisi berhasil diterbitkan.', 'success'); setDispOpen(false); dispForm.reset(); void qc.invalidateQueries({ queryKey: ['op-surat'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  const updateDisp = useMutation({
    mutationFn: (values: { id: number; status: string; note: string }) => apiFetch('/operasional/surat/disposisi/update', { method: 'POST', body: { id: values.id, status_tindak_lanjut: values.status, catatan_pelaksana: values.note } }),
    onSuccess: (_result, values) => { toast('Disposisi diperbarui.', 'success'); setDispositionDrafts((current) => { const next = { ...current }; delete next[values.id]; return next }); void qc.invalidateQueries({ queryKey: ['op-surat'] }) },
    onError: (e: Error) => toast(e.message, 'error'),
  })
  const deleteSurat = useMutation({ mutationFn: (id: number) => apiFetch('/operasional/surat/delete', { method: 'POST', body: { id } }), onSuccess: () => { toast('Surat dihapus.', 'success'); setDeleting(null); void qc.invalidateQueries({ queryKey: ['op-surat'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  const archiveSurat = useMutation({ mutationFn: (row: SuratItem) => { const document = row as SuratItem & { isi_surat_html?: string | null; file_lampiran_url?: string | null }; return apiFetch('/operasional/surat/save', { method: 'POST', body: { id: row.id, jenis: row.jenis, kode_klasifikasi: row.kode_klasifikasi, tanggal_surat: row.tanggal_surat, pengirim_tujuan: row.pengirim_tujuan, perihal: row.perihal, ringkasan: row.ringkasan ?? '', sifat: row.sifat, status: 'arsip', isi_surat_html: document.isi_surat_html ?? '', file_lampiran_url: document.file_lampiran_url ?? '' } }) }, onSuccess: () => { toast('Surat diarsipkan.', 'success'); void qc.invalidateQueries({ queryKey: ['op-surat'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  if (query.isLoading) return <div className="text-sm text-[var(--muted)]">Memuat agenda surat…</div>
  const data = query.data
  const suratColumns: DataTableColumn<SuratItem>[] = [
    { key: 'nomor', header: 'Nomor', render: (row) => <div><div className="font-bold">{row.nomor_surat}</div><div className="text-xs text-[var(--muted)]">{row.tanggal_surat} • {row.jenis}</div></div> },
    { key: 'perihal', header: 'Perihal', render: (row) => <div><div className="font-semibold">{row.perihal}</div><div className="text-xs text-[var(--muted)]">{row.pengirim_tujuan}</div></div> },
    { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status}</Badge> },
    { key: 'aksi', header: 'Aksi', headerClassName: 'text-right', render: (row) => <div className="flex justify-end gap-1.5"><a className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs" href={`/api/v1/operasional/surat/verifikasi/${row.verify_token}`} target="_blank" rel="noreferrer">Verifikasi</a>{canManage && <><Button size="sm" variant="outline" onClick={() => { const document = row as SuratItem & { isi_surat_html?: string | null; file_lampiran_url?: string | null }; setEditingSurat(true); suratForm.reset({ id: row.id, jenis: row.jenis, kode_klasifikasi: row.kode_klasifikasi, tanggal_surat: row.tanggal_surat, pengirim_tujuan: row.pengirim_tujuan, perihal: row.perihal, ringkasan: row.ringkasan ?? '', sifat: row.sifat as SuratForm['sifat'], status: row.status as SuratForm['status'] }); setNomorSurat(row.nomor_surat); setIsiSurat(document.isi_surat_html ?? ''); setLampiranUrl(document.file_lampiran_url ?? ''); setTemplateId(''); setSuratOpen(true) }}><Pencil size={13} /></Button>{row.status !== 'arsip' && <Button size="sm" variant="outline" onClick={() => archiveSurat.mutate(row)} disabled={archiveSurat.isPending}><Archive size={13} /></Button>}<Button size="sm" variant="outline" onClick={() => setDeleting(row)}><Trash2 size={13} className="text-red-500" /></Button></>}</div> },
  ]
  const dispColumns: DataTableColumn<DisposisiItem>[] = [
    { key: 'surat', header: 'Surat', render: (row) => <div><div className="font-bold">{row.nomor_surat}</div><div className="text-xs text-[var(--muted)]">{row.perihal}</div></div> },
    { key: 'penerima', header: 'Penerima', render: (row) => row.nama_penerima || row.kepada_jabatan },
    { key: 'instruksi', header: 'Instruksi', render: (row) => row.instruksi },
    { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status_tindak_lanjut === 'selesai' ? 'success' : 'warning'}>{row.status_tindak_lanjut}</Badge> },
    { key: 'aksi', header: 'Tindak Lanjut', render: (row) => {
      const draft = dispositionDrafts[row.id]
      return <div className="min-w-56 space-y-2">
        <select aria-label={`Status disposisi ${row.nomor_surat}`} value={draft?.status ?? row.status_tindak_lanjut} onChange={(event) => setDispositionDrafts((current) => ({ ...current, [row.id]: { status: event.target.value, note: current[row.id]?.note ?? '' } }))} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2 py-1 text-xs">
          <option value="diproses">Diproses</option><option value="selesai">Selesai</option><option value="tertunda">Tertunda</option>
        </select>
        <Input aria-label={`Catatan tindak lanjut ${row.nomor_surat}`} value={draft?.note ?? ''} onChange={(event) => setDispositionDrafts((current) => ({ ...current, [row.id]: { status: current[row.id]?.status ?? row.status_tindak_lanjut, note: event.target.value } }))} placeholder="Catatan tindak lanjut" />
        <Button size="sm" variant="outline" disabled={updateDisp.isPending} onClick={() => updateDisp.mutate({ id: row.id, status: draft?.status ?? row.status_tindak_lanjut, note: draft?.note ?? '' })}><CheckCircle2 size={13} /> Simpan</Button>
      </div>
    } },
  ]
  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-4">{Object.entries(data?.stats ?? {}).map(([label, value]) => <div key={label} className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">{label.replace(/_/g, ' ')}</div><div className="text-xl font-extrabold">{value}</div></div>)}</div>
      <Card><CardHeader className="flex items-center justify-between"><span>Agenda Surat</span>{canManage && <div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => setDispOpen(true)}><Send size={13} /> Disposisi</Button><Button size="sm" onClick={() => { setEditingSurat(false); suratForm.reset({ jenis: 'keluar', tanggal_surat: new Date().toISOString().slice(0, 10), pengirim_tujuan: '', perihal: '', ringkasan: '', sifat: 'biasa', status: 'tercatat', kode_klasifikasi: '421' }); setNomorSurat(''); setTemplateId(''); setIsiSurat(''); setLampiranUrl(''); setSuratOpen(true) }}><Plus size={13} /> Surat Baru</Button></div>}</CardHeader><DataTable columns={suratColumns} rows={data?.surat_list ?? []} getRowKey={(row) => row.id} emptyTitle="Belum ada surat" /></Card>
      <Card><CardHeader>Disposisi</CardHeader><DataTable columns={dispColumns} rows={data?.disposisi_list ?? []} getRowKey={(row) => row.id} emptyTitle="Belum ada disposisi" /></Card>
      <Dialog open={suratOpen} onClose={() => setSuratOpen(false)} title={editingSurat ? 'Edit Surat' : 'Catat Surat Baru'}><form className="space-y-3" onSubmit={suratForm.handleSubmit((values) => saveSurat.mutate(values))}>
        <div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Jenis</label><Select {...suratForm.register('jenis')}><option value="keluar">Keluar</option><option value="masuk">Masuk</option></Select></div><div><label className="mb-1 block text-xs font-semibold">Tanggal</label><Input type="date" {...suratForm.register('tanggal_surat')} /></div><div><label className="mb-1 block text-xs font-semibold">Klasifikasi</label><Select {...suratForm.register('kode_klasifikasi')}>{data?.klasifikasi_list.map((item) => <option key={item.id} value={item.kode}>{item.kode} — {item.nama_klasifikasi}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Sifat</label><Select {...suratForm.register('sifat')}><option value="biasa">Biasa</option><option value="penting">Penting</option><option value="segera">Segera</option><option value="rahasia">Rahasia</option></Select></div></div>
        {suratForm.watch('jenis') === 'keluar' && <div className="space-y-1"><label className="block text-xs font-semibold">Nomor Surat Otomatis</label><div className="flex gap-2"><Input value={nomorSurat} readOnly placeholder="Ambil nomor untuk melihat nomor berikutnya" /><Button type="button" variant="outline" disabled={nextNomor.isPending || editingSurat} onClick={() => nextNomor.mutate()}>{nextNomor.isPending ? 'Mengambil…' : 'Ambil Nomor Otomatis'}</Button></div><p className="text-xs text-[var(--muted)]">Nomor final dibuat ulang saat disimpan untuk menghindari benturan nomor.</p></div>}
        <div><label className="mb-1 block text-xs font-semibold">Template</label><select value={templateId} onChange={(event) => { const value = event.target.value; setTemplateId(value); const selected = data?.template_list.find((item) => String(item.id) === value) as (SuratOverview['template_list'][number] & { isi_template?: string; isi_surat_html?: string; konten?: string }) | undefined; if (selected) setIsiSurat(selected.isi_surat_html ?? selected.isi_template ?? selected.konten ?? '') }} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Tanpa template</option>{data?.template_list.map((item) => <option key={item.id} value={item.id}>{item.nama_template}</option>)}</select></div>
        <div><label className="mb-1 block text-xs font-semibold">Pengirim/Tujuan</label><Input {...suratForm.register('pengirim_tujuan')} /></div><div><label className="mb-1 block text-xs font-semibold">Perihal</label><Input {...suratForm.register('perihal')} /></div><div><label className="mb-1 block text-xs font-semibold">Ringkasan</label><Textarea {...suratForm.register('ringkasan')} rows={3} /></div>
        <div><label className="mb-1 block text-xs font-semibold">Isi Surat</label><Textarea value={isiSurat} onChange={(event) => setIsiSurat(event.target.value)} rows={6} /></div><div><label className="mb-1 block text-xs font-semibold">URL / Tautan Lampiran</label><Input type="url" value={lampiranUrl} onChange={(event) => setLampiranUrl(event.target.value)} placeholder="https://..." /></div>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setSuratOpen(false)}>Batal</Button><Button type="submit" disabled={saveSurat.isPending}>Simpan</Button></div>
      </form></Dialog>
      <Dialog open={dispOpen} onClose={() => setDispOpen(false)} title="Terbitkan Disposisi"><form className="space-y-3" onSubmit={dispForm.handleSubmit((values) => saveDisp.mutate(values))}><div><label className="mb-1 block text-xs font-semibold">Surat</label><Select {...dispForm.register('id_surat')}><option value={0}>Pilih surat</option>{data?.surat_list.map((row) => <option key={row.id} value={row.id}>{row.nomor_surat} — {row.perihal}</option>)}</Select></div><div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Kepada Jabatan</label><Input {...dispForm.register('kepada_jabatan')} /></div><div><label className="mb-1 block text-xs font-semibold">ID Guru Penerima</label><Input type="number" {...dispForm.register('kepada_guru_id')} /></div></div><div><label className="mb-1 block text-xs font-semibold">Instruksi</label><Textarea {...dispForm.register('instruksi')} rows={3} /></div><div><label className="mb-1 block text-xs font-semibold">Batas Waktu</label><Input type="date" {...dispForm.register('batas_waktu')} /></div><div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setDispOpen(false)}>Batal</Button><Button type="submit" disabled={saveDisp.isPending}>Terbitkan</Button></div></form></Dialog>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && deleteSurat.mutate(deleting.id)} title="Hapus surat?" description={deleting?.perihal} confirmLabel="Hapus" loading={deleteSurat.isPending} />
    </div>
  )
}
