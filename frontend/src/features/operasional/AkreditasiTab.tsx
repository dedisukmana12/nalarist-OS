import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, CheckCircle2, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { BuktiSchema, type AkreditasiOverview, type BuktiForm } from './types'

export default function AkreditasiTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [open, setOpen] = useState(false); const [deleting, setDeleting] = useState<number | null>(null)
  const query = useQuery({ queryKey: ['op-akreditasi'], queryFn: async () => (await apiFetch<AkreditasiOverview>('/operasional/akreditasi')).data })
  const form = useForm<BuktiForm>({ resolver: zodResolver(BuktiSchema), defaultValues: { id_butir: 0, tahun: new Date().getFullYear(), judul_dokumen: '', tautan_url: '', catatan: '' } })
  const save = useMutation({ mutationFn: (values: BuktiForm) => apiFetch('/operasional/akreditasi/bukti', { method: 'POST', body: values }), onSuccess: () => { toast('Bukti akreditasi disimpan.', 'success'); setOpen(false); form.reset(); void qc.invalidateQueries({ queryKey: ['op-akreditasi'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  const verify = useMutation({ mutationFn: (id: number) => apiFetch('/operasional/akreditasi/bukti/verifikasi', { method: 'POST', body: { id, status_verifikasi: 'terverifikasi' } }), onSuccess: () => { toast('Bukti terverifikasi.', 'success'); void qc.invalidateQueries({ queryKey: ['op-akreditasi'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/operasional/akreditasi/bukti/delete', { method: 'POST', body: { id } }), onSuccess: () => { toast('Bukti dihapus.', 'success'); setDeleting(null); void qc.invalidateQueries({ queryKey: ['op-akreditasi'] }) }, onError: (e: Error) => toast(e.message, 'error') })
  if (query.isLoading || !query.data) return <div className="text-sm text-[var(--muted)]">Memuat akreditasi…</div>
  const audit = query.data.audit
  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-3"><div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Skor Kesiapan</div><div className="text-2xl font-extrabold">{audit.skor_siap}%</div></div><div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs text-[var(--muted)]">Butir Siap</div><div className="text-2xl font-extrabold">{audit.siap_butir}/{audit.total_butir}</div></div><div className="flex items-end justify-end"><Button size="sm" onClick={() => setOpen(true)}><Plus size={13} /> Upload Bukti</Button></div></div>
      <div className="grid gap-3 lg:grid-cols-2">{audit.items.map((item) => <Card key={item.butir.id} className="p-4"><div className="mb-2 flex items-start justify-between gap-2"><div><div className="font-bold">{item.butir.kode_butir} — {item.butir.indikator}</div><div className="text-xs text-[var(--muted)]">{item.butir.komponen}</div></div><Badge tone={item.is_ready ? 'success' : 'warning'}>{item.is_ready ? 'Siap' : 'Belum'}</Badge></div><div className="text-xs text-[var(--muted)]">Data otomatis: {item.auto_records}</div><div className="mt-2 space-y-1">{item.bukti_list.map((bukti) => <div key={bukti.id} className="flex items-center gap-2 rounded-lg border border-[var(--border)] px-2 py-1 text-xs"><span className="flex-1">{bukti.judul_dokumen}</span><Badge tone={bukti.status_verifikasi === 'terverifikasi' ? 'success' : 'neutral'}>{bukti.status_verifikasi}</Badge>{bukti.status_verifikasi !== 'terverifikasi' && <Button size="sm" variant="outline" onClick={() => verify.mutate(bukti.id)}><CheckCircle2 size={12} /></Button>}<Button size="sm" variant="outline" onClick={() => setDeleting(bukti.id)}><Trash2 size={12} className="text-red-500" /></Button></div>)}</div></Card>)}</div>
      <Dialog open={open} onClose={() => setOpen(false)} title="Upload Bukti Akreditasi"><form className="space-y-3" onSubmit={form.handleSubmit((values) => save.mutate(values))}><div><label className="mb-1 block text-xs font-semibold">Butir</label><Select {...form.register('id_butir')}><option value={0}>Pilih butir</option>{audit.items.map((item) => <option key={item.butir.id} value={item.butir.id}>{item.butir.kode_butir} — {item.butir.indikator}</option>)}</Select></div><div><label className="mb-1 block text-xs font-semibold">Judul Dokumen</label><Input {...form.register('judul_dokumen')} /></div><div><label className="mb-1 block text-xs font-semibold">Tautan URL</label><Input {...form.register('tautan_url')} /></div><div><label className="mb-1 block text-xs font-semibold">Catatan</label><Textarea {...form.register('catatan')} rows={3} /></div><div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button><Button type="submit" disabled={save.isPending}>Simpan</Button></div></form></Dialog>
      <ConfirmDialog open={deleting !== null} onClose={() => setDeleting(null)} onConfirm={() => deleting !== null && remove.mutate(deleting)} title="Hapus bukti?" confirmLabel="Hapus" loading={remove.isPending} />
    </div>
  )
}
