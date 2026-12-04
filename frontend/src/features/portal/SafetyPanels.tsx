import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, LocateFixed, ShieldAlert, Siren } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

const inputClass = 'mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm'

async function getGps(): Promise<{ latitude: number; longitude: number; accuracy: number }> {
  return await new Promise((resolve, reject) => {
    if (!navigator.geolocation) return reject(new Error('GPS tidak tersedia pada perangkat ini'))
    navigator.geolocation.getCurrentPosition(
      (pos) => resolve({ latitude: pos.coords.latitude, longitude: pos.coords.longitude, accuracy: pos.coords.accuracy }),
      () => reject(new Error('Izin lokasi ditolak atau GPS tidak tersedia')),
      { enableHighAccuracy: true, timeout: 12000, maximumAge: 10000 },
    )
  })
}

export function StudentSafetyPanel() {
  const { toast } = useToast()
  const qc = useQueryClient()
  const [confirmSos, setConfirmSos] = useState(false)
  const [tppkTicket, setTppkTicket] = useState<string | null>(null)
  const pendingPing = useQuery({
    queryKey: ['safety-ping-pending'],
    queryFn: async () => (await apiFetch<{ ping_id: number | null; requested_at: string | null }>('/safety/ping/pending')).data,
    refetchInterval: 30000,
  })
  const sos = useMutation({
    mutationFn: async (note: string) => { const gps = await getGps(); return apiFetch<{ id: number; maps_url: string }>('/safety/sos/student', { method: 'POST', body: { ...gps, note } }) },
    onSuccess: (res) => { setConfirmSos(false); toast(res.message, 'success'); qc.invalidateQueries() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const tppk = useMutation({
    mutationFn: async (data: FormData) => apiUpload<{ id: number; ticket_code?: string }>('/safety/tppk/report', data),
    onSuccess: (res) => { if (res.data?.ticket_code) setTppkTicket(res.data.ticket_code); toast(res.message, 'success'); qc.invalidateQueries() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const pingResponse = useMutation({
    mutationFn: async () => {
      const pingId = pendingPing.data?.ping_id
      if (!pingId) throw new Error('Tidak ada permintaan lokasi aktif dari orang tua.')
      const gps = await getGps()
      return apiFetch('/safety/ping/response', { method: 'POST', body: { ...gps, ping_id: pingId } })
    },
    onSuccess: (res) => { toast(res.message, 'success'); void qc.invalidateQueries({ queryKey: ['safety-ping-pending'] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  function report(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    tppk.mutate(form)
  }
  return <div className="space-y-4">
    <Card className="border-red-300 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30">
      <div className="flex items-start gap-3"><Siren className="mt-0.5 text-red-600" /><div className="flex-1"><div className="font-extrabold text-red-700 dark:text-red-300">SOS Darurat</div><p className="mt-1 text-xs text-[var(--muted)]">Konfirmasi singkat diperlukan. Lokasi GPS akan dikirim ke orang tua dan piket.</p>
      {!confirmSos ? <Button className="mt-3" variant="danger" onClick={() => setConfirmSos(true)}>Aktifkan SOS</Button> : <div className="mt-3 flex gap-2"><Button variant="danger" disabled={sos.isPending} onClick={() => sos.mutate('Darurat siswa')}>{sos.isPending ? 'Mengirim...' : 'YA, KIRIM SOS SEKARANG'}</Button><Button variant="outline" onClick={() => setConfirmSos(false)}>Batal</Button></div>}</div></div>
    </Card>
    <Card className="p-4"><CardHeader className="flex items-center gap-2"><LocateFixed size={16} /> Tanggapan Permintaan Lokasi</CardHeader><p className="mb-3 text-xs text-[var(--muted)]">Kirim lokasi aman hanya saat diminta orang tua.</p>{pendingPing.error&&<p className="mb-3 text-xs text-red-600">{(pendingPing.error as Error).message}</p>}<Button variant="outline" disabled={pingResponse.isPending||pendingPing.isLoading||!pendingPing.data?.ping_id} onClick={() => pingResponse.mutate()}><LocateFixed size={15} /> {pendingPing.data?.ping_id?'Kirim Lokasi Aman':'Tidak Ada Permintaan Aktif'}</Button></Card>
    <Card className="p-4"><CardHeader className="flex items-center gap-2"><ShieldAlert size={16} /> Laporkan Perundungan / Kekerasan (Kanal Rahasia TPPK)</CardHeader>
      <p className="mt-1 text-xs text-[var(--muted)]">Dilindungi Permendikbudristek No. 46/2023 (PPKSP). Laporan anonim tidak menampilkan identitas pelapor dan hanya dapat diakses Tim TPPK / Guru BK berwenang.</p>
      {tppkTicket && <div className="mt-2 rounded-lg border border-teal-500/40 bg-teal-500/10 p-2.5 text-xs text-teal-800 dark:text-teal-200">Laporan rahasia diterima. Simpan kode tiket Anda: <strong className="font-mono">{tppkTicket}</strong></div>}
      <form onSubmit={report} className="mt-3 grid gap-3">
        <label className="text-xs font-bold">Kategori<select name="category" className={inputClass}><option value="perundungan">Perundungan</option><option value="fisik">Kekerasan fisik</option><option value="verbal">Verbal</option><option value="digital">Digital</option><option value="seksual">Seksual</option><option value="intoleransi">Intoleransi</option><option value="ancaman">Ancaman</option></select></label>
        <label className="text-xs font-bold">Ringkasan kejadian<Textarea name="summary" required className={inputClass} placeholder="Ceritakan kejadian secara ringkas..." /></label>
        <label className="text-xs font-bold"><input type="checkbox" name="is_anonymous" value="1" className="mr-2" /> Kirim sebagai anonim</label>
        <label className="text-xs font-bold">Bukti foto/PDF (opsional)<input name="evidence" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" className={inputClass} /></label>
        <Button type="submit" disabled={tppk.isPending}>{tppk.isPending ? 'Mengirim...' : 'Kirim Laporan TPPK Rahasia'}</Button>
      </form>
    </Card>
  </div>
}

export function StaffSafetyPanel() {
  const { toast } = useToast()
  const qc = useQueryClient()
  const monitor = useQuery({ queryKey: ['safety-monitor'], queryFn: async () => (await apiFetch<{ sos: unknown[]; truancy: unknown[]; hold_tickets: unknown[] }>('/safety/monitor')).data })
  const sos = useMutation({
    mutationFn: async (note: string) => { let gps: { latitude: number; longitude: number; accuracy: number } = { latitude: 0, longitude: 0, accuracy: 0 }; try { gps = await getGps() } catch { /* coarse staff SOS remains allowed */ } return apiFetch('/safety/sos/staff', { method: 'POST', body: { ...gps, note } }) },
    onSuccess: (res) => { toast(res.message, 'success'); qc.invalidateQueries({ queryKey: ['safety-monitor'] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const [note, setNote] = useState('')
  if (monitor.isLoading) return <Card className="p-5 text-sm">Memuat monitor keselamatan...</Card>
  if (monitor.error) return <Card className="p-5 text-sm text-red-600">{(monitor.error as Error).message}</Card>
  return <div className="space-y-4">
    <Card className="border-red-300 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30"><div className="flex items-center gap-2 font-extrabold text-red-700"><Siren size={18} /> SOS Darurat Lapangan</div><div className="mt-3 flex flex-col gap-2 sm:flex-row"><Input value={note} onChange={(e) => setNote(e.target.value)} placeholder="Kondisi medis/keamanan" /><Button variant="danger" disabled={sos.isPending} onClick={() => sos.mutate(note || 'Darurat lapangan')}>Aktifkan SOS</Button></div></Card>
    <div className="grid gap-3 sm:grid-cols-3">
      <Card className="p-4"><div className="text-xs text-[var(--muted)]">SOS Aktif</div><div className="mt-1 text-2xl font-extrabold text-red-600">{monitor.data?.sos.length ?? 0}</div></Card>
      <Card className="p-4"><div className="text-xs text-[var(--muted)]">Peringatan Bolos</div><div className="mt-1 text-2xl font-extrabold text-amber-600">{monitor.data?.truancy.length ?? 0}</div></Card>
      <Card className="p-4"><div className="text-xs text-[var(--muted)]">Hold Anak Belum Pulang</div><div className="mt-1 text-2xl font-extrabold text-red-600">{monitor.data?.hold_tickets.length ?? 0}</div></Card>
    </div>
  </div>
}

export function ParentSafetyPanel({ childId }: { childId: number }) {
  const { toast } = useToast()
  const qc = useQueryClient()
  const [lastContact, setLastContact] = useState('')
  const [note, setNote] = useState('')
  const [parentTicket, setParentTicket] = useState<string | null>(null)
  const report = useMutation({
    mutationFn: (alreadyHome: boolean) => apiFetch('/safety/missing-report?id_siswa=' + childId, { method: 'POST', body: { last_contact_at: lastContact, note, already_home: alreadyHome } }),
    onSuccess: (res) => { toast(res.message, 'success'); qc.invalidateQueries() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const ping = useMutation({
    mutationFn: () => apiFetch('/safety/ping?id_siswa=' + childId, { method: 'POST', body: {} }),
    onSuccess: (res) => toast(res.message, 'success'),
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const tppk = useMutation({
    mutationFn: (data: FormData) => apiUpload<{ id: number; ticket_code?: string }>('/safety/tppk/report', data),
    onSuccess: (res) => { if (res.data?.ticket_code) setParentTicket(res.data.ticket_code); toast(res.message, 'success') },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  function submitTppk(event: FormEvent<HTMLFormElement>) { event.preventDefault(); tppk.mutate(new FormData(event.currentTarget)) }
  return <div className="space-y-4">
    <Card className="border-red-300 p-4 dark:border-red-900"><CardHeader className="flex items-center gap-2 text-red-700"><AlertTriangle size={16} /> Laporkan Anak Belum Pulang</CardHeader><div className="mt-3 grid gap-3 sm:grid-cols-2"><label className="text-xs font-bold">Waktu terakhir kontak<Input type="datetime-local" value={lastContact} onChange={(e) => setLastContact(e.target.value)} className="mt-1" /></label><label className="text-xs font-bold">Catatan<Textarea value={note} onChange={(e) => setNote(e.target.value)} className="mt-1" /></label></div><div className="mt-3 flex flex-wrap gap-2"><Button variant="danger" disabled={report.isPending} onClick={() => report.mutate(false)}>Laporkan Belum Pulang</Button><Button variant="outline" disabled={report.isPending} onClick={() => report.mutate(true)}>Sudah Pulang ke Rumah</Button><Button variant="outline" disabled={ping.isPending} onClick={() => ping.mutate()}><LocateFixed size={15} /> Ping Lokasi Anak</Button></div></Card>
    <Card className="p-4"><CardHeader className="flex items-center gap-2"><ShieldAlert size={16} /> Lapor Senyap TPPK (PPKSP)</CardHeader><p className="mt-1 text-xs text-[var(--muted)]">Kerahasiaan pelapor dilindungi Permendikbudristek 46/2023. Hanya Tim TPPK &amp; BK berwenang yang dapat membaca laporan ini.</p>{parentTicket && <div className="mt-2 rounded-lg border border-teal-500/40 bg-teal-500/10 p-2.5 text-xs text-teal-800 dark:text-teal-200">Laporan diterima. Kode tiket rahasia: <strong className="font-mono">{parentTicket}</strong></div>}<form onSubmit={submitTppk} className="mt-3 grid gap-3"><select name="category" className={inputClass}><option value="perundungan">Perundungan</option><option value="fisik">Kekerasan fisik</option><option value="verbal">Verbal</option><option value="digital">Digital</option><option value="seksual">Seksual</option><option value="ancaman">Ancaman</option></select><Textarea name="summary" required placeholder="Ringkasan laporan rahasia" /><label className="text-xs"><input type="checkbox" name="is_anonymous" value="1" className="mr-2" /> Anonim</label><input name="evidence" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" className={inputClass}/><Button type="submit" disabled={tppk.isPending}>Kirim Rahasia ke Tim TPPK</Button></form></Card>
  </div>
}
