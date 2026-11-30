import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { CheckCircle2 } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatRupiah, Honeypot } from './PublicUi'
import { RsvpSchema, type AlumniReunion, type RsvpForm } from './types'

export default function AlumniRsvpDialog({ event, open, onClose, onSuccess }: { event: AlumniReunion | null; open: boolean; onClose: () => void; onSuccess: () => void }) {
  const { toast } = useToast()
  const form = useForm<RsvpForm>({ resolver: zodResolver(RsvpSchema), defaultValues: { website: '', id_reuni: event?.id ?? 0, nama_peserta: '', tahun_angkatan: '', no_hp: '', status_kehadiran: 'hadir', jumlah_orang: 1, pesan_kesan: '' } })
  const submit = useMutation({ mutationFn: (values: RsvpForm) => publicApiFetch('/public/alumni/rsvp', { method: 'POST', body: values }), onSuccess: () => { toast('RSVP berhasil dicatat.', 'success'); onClose(); form.reset(); onSuccess() }, onError: (e: Error) => toast(e.message, 'error') })
  if (!event) return null
  return (
    <Dialog open={open} onClose={onClose} title="Konfirmasi Kehadiran Reuni">
      <form className="space-y-3" onSubmit={form.handleSubmit((values) => submit.mutate({ ...values, id_reuni: event.id }))}>
        <Honeypot register={form.register} />
        <div className="rounded-lg border border-[var(--border)] p-3 text-sm"><p className="font-bold">{event.judul_reuni}</p><p className="mt-1 text-xs text-[var(--muted)]">{event.tanggal_acara} • {event.lokasi_tempat}{event.biaya_kontribusi > 0 ? ` • ${formatRupiah(event.biaya_kontribusi)}` : ''}</p></div>
        <label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Nama peserta</span><Input {...form.register('nama_peserta')} /></label>
        <div className="grid gap-3 sm:grid-cols-2"><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Tahun angkatan</span><Input {...form.register('tahun_angkatan')} /></label><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Nomor WhatsApp</span><Input type="tel" {...form.register('no_hp')} /></label></div>
        <div className="grid gap-3 sm:grid-cols-2"><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Status kehadiran</span><Select {...form.register('status_kehadiran')}><option value="hadir">Hadir</option><option value="tidak_hadir">Tidak Hadir</option><option value="ragu">Masih Ragu</option></Select></label><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Jumlah orang</span><Input type="number" min={1} max={10} {...form.register('jumlah_orang')} /></label></div>
        <label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Pesan / kesan</span><Textarea rows={3} {...form.register('pesan_kesan')} /></label>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={submit.isPending}><CheckCircle2 size={14} /> {submit.isPending ? 'Menyimpan…' : 'Konfirmasi RSVP'}</Button></div>
      </form>
    </Dialog>
  )
}
