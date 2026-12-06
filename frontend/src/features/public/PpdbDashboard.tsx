import { useState } from 'react'
import { Controller, useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery } from '@tanstack/react-query'
import { Bell, Calendar, CheckCheck, CheckCircle2, Clock, FileUp, LogOut, RefreshCw, UploadCloud } from 'lucide-react'
import { publicApiFetch, publicApiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Select } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDate, formatRupiah, Honeypot, PublicStatus } from './PublicUi'
import { DocumentUploadSchema, PaymentUploadSchema, type DocumentUploadForm, type PaymentUploadForm, type PpdbOverview, type PpdbParentNotification, type PpdbStatus } from './types'

export default function PpdbDashboard({ status, methods, onChanged, onLogout }: { status: PpdbStatus; methods: PpdbOverview['metode_bayar']; onChanged: () => void; onLogout: () => void }) {
  const { toast } = useToast()
  const [showNotif, setShowNotif] = useState(false)
  const docForm = useForm<DocumentUploadForm>({ resolver: zodResolver(DocumentUploadSchema), defaultValues: { website: '', jenis_berkas: 'kartu_keluarga', file_berkas: undefined as unknown as File } })
  const payForm = useForm<PaymentUploadForm>({ resolver: zodResolver(PaymentUploadSchema), defaultValues: { website: '', metode_id: methods[0]?.id ?? 0, bukti_bayar: undefined as unknown as File } })

  const notifQuery = useQuery({
    queryKey: ['public-ppdb-notifications', status.no_peserta],
    queryFn: async () => (await publicApiFetch<{ items: PpdbParentNotification[]; unread_count: number; preferences: { pref_whatsapp: boolean; pref_push: boolean; pref_in_app: boolean } }>('/public/ppdb/notifications')).data,
    refetchInterval: 60000,
  })

  const markReadMut = useMutation({
    mutationFn: (notificationId: number) => publicApiFetch('/public/ppdb/notifications/read', { method: 'POST', body: { notification_id: notificationId } }),
    onSuccess: () => { void notifQuery.refetch(); onChanged() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const savePrefMut = useMutation({
    mutationFn: (prefs: { pref_whatsapp?: boolean; pref_push?: boolean; pref_in_app?: boolean }) =>
      publicApiFetch('/public/ppdb/preferences', { method: 'POST', body: prefs }),
    onSuccess: (res) => { toast(res.message, 'success'); void notifQuery.refetch(); onChanged() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const uploadDoc = useMutation({ mutationFn: (values: DocumentUploadForm) => { const body = new FormData(); body.append('website', values.website ?? ''); body.append('jenis_berkas', values.jenis_berkas); body.append('file_berkas', values.file_berkas); return publicApiUpload('/public/ppdb/berkas', body) }, onSuccess: () => { toast('Berkas berhasil diunggah.', 'success'); docForm.reset(); onChanged(); void notifQuery.refetch() }, onError: (e: Error) => toast(e.message, 'error') })
  const uploadPay = useMutation({ mutationFn: (values: PaymentUploadForm) => { const body = new FormData(); body.append('website', values.website ?? ''); body.append('metode_id', String(values.metode_id)); body.append('bukti_bayar', values.bukti_bayar); return publicApiUpload('/public/ppdb/bukti-bayar', body) }, onSuccess: () => { toast('Bukti pembayaran berhasil diunggah.', 'success'); payForm.reset(); onChanged() }, onError: (e: Error) => toast(e.message, 'error') })
  const logout = useMutation({ mutationFn: () => publicApiFetch('/public/ppdb/logout', { method: 'POST', body: {} }), onSuccess: () => { onLogout(); toast('Anda telah keluar.', 'success') }, onError: (e: Error) => toast(e.message, 'error') })

  const unreadCount = notifQuery.data?.unread_count ?? status.unread_notifications ?? 0
  const prefs = notifQuery.data?.preferences ?? status.preferences ?? { pref_whatsapp: true, pref_push: true, pref_in_app: true }
  const timeline = status.timeline ?? []

  return (
    <div className="space-y-5">
      <Card className="overflow-hidden">
        <div className="bg-gradient-to-br from-emerald-700 to-teal-600 p-5 text-white sm:p-8">
          <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
              <p className="text-xs font-bold uppercase tracking-[0.18em] text-white/75">Portal Pemantauan Pendaftaran Orang Tua</p>
              <h2 className="mt-1 text-2xl font-black">{status.nama_lengkap}</h2>
              <p className="mt-1 font-mono text-sm text-white/85">{status.no_peserta}{status.stage_label ? ` • ${status.stage_label}` : ''}</p>
            </div>
            <div className="flex flex-wrap gap-2">
              <Button variant="outline" className="border-white/30 text-white hover:bg-white/10" onClick={() => { onChanged(); void notifQuery.refetch() }}>
                <RefreshCw size={14} /> Perbarui
              </Button>
              <Button variant="outline" className="border-white/30 text-white hover:bg-white/10" onClick={() => setShowNotif((v) => !v)}>
                <Bell size={14} /> Notifikasi {unreadCount > 0 && <span className="ml-1 rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-black text-slate-900">{unreadCount}</span>}
              </Button>
              <Button variant="outline" className="border-white/30 text-white hover:bg-white/10" onClick={() => logout.mutate()} disabled={logout.isPending}>
                <LogOut size={14} /> Keluar
              </Button>
            </div>
          </div>
          <div className="mt-6 grid gap-3 sm:grid-cols-4">
            <div className="rounded-xl bg-white/10 p-3"><p className="text-[11px] uppercase tracking-wide text-white/65">Pembayaran</p><div className="mt-1"><PublicStatus value={status.status_bayar} /></div></div>
            <div className="rounded-xl bg-white/10 p-3"><p className="text-[11px] uppercase tracking-wide text-white/65">Dokumen</p><div className="mt-1"><PublicStatus value={status.status_berkas} /></div></div>
            <div className="rounded-xl bg-white/10 p-3"><p className="text-[11px] uppercase tracking-wide text-white/65">Seleksi</p><div className="mt-1"><PublicStatus value={status.status_kelulusan} /></div></div>
            <div className="rounded-xl bg-white/10 p-3"><p className="text-[11px] uppercase tracking-wide text-white/65">Daftar Ulang</p><div className="mt-1"><PublicStatus value={status.status_daftar_ulang || 'belum'} /></div></div>
          </div>
        </div>
        <div className="grid gap-4 p-5 text-sm sm:grid-cols-3 sm:p-6">
          <div><p className="text-xs text-[var(--muted)]">Gelombang / Jalur</p><p className="font-bold">{status.nama_gelombang} • {status.nama_jalur}</p></div>
          <div><p className="text-xs text-[var(--muted)]">Biaya formulir</p><p className="font-bold">{status.biaya_daftar > 0 ? formatRupiah(status.biaya_daftar) : 'Gratis'}</p></div>
          <div><p className="text-xs text-[var(--muted)]">NISN (Tersamarkan)</p><p className="font-mono font-bold">{status.nisn_masked}</p></div>
          <div><p className="text-xs text-[var(--muted)]">Jadwal Seleksi</p><p className="font-bold">{status.jadwal_seleksi || 'Menunggu jadwal panitia'}</p></div>
          <div><p className="text-xs text-[var(--muted)]">Batas Akhir Daftar Ulang</p><p className="font-bold">{status.batas_daftar_ulang ? formatDate(status.batas_daftar_ulang) : 'Sesuai pengumuman panitia'}</p></div>
          <div><p className="text-xs text-[var(--muted)]">Kontak terdaftar</p><p className="font-bold">{status.no_hp_masked}</p></div>
        </div>
      </Card>

      {/* Notification Center & Channel Preferences */}
      {showNotif && (
        <Card className="p-5">
          <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border)] pb-3">
            <div className="flex items-center gap-2 font-bold"><Bell size={16} className="text-teal-nos" /> Pusat Notifikasi &amp; Preferensi Kanal</div>
            {unreadCount > 0 && (
              <Button size="sm" variant="outline" onClick={() => markReadMut.mutate(0)}><CheckCheck size={13} /> Tandai Semua Dibaca</Button>
            )}
          </div>
          <div className="mt-3 flex flex-wrap gap-4 rounded-lg bg-black/[0.02] p-3 text-xs dark:bg-white/[0.03]">
            <label className="flex items-center gap-2 font-semibold">
              <input type="checkbox" checked={prefs.pref_whatsapp} onChange={(e) => savePrefMut.mutate({ pref_whatsapp: e.target.checked })} /> Notifikasi WhatsApp
            </label>
            <label className="flex items-center gap-2 font-semibold">
              <input type="checkbox" checked={prefs.pref_push} onChange={(e) => savePrefMut.mutate({ pref_push: e.target.checked })} /> Push Notification Android
            </label>
            <label className="flex items-center gap-2 font-semibold">
              <input type="checkbox" checked={prefs.pref_in_app} onChange={(e) => savePrefMut.mutate({ pref_in_app: e.target.checked })} /> Notifikasi Portal Web
            </label>
          </div>
          <div className="mt-3 divide-y divide-[var(--border)]">
            {(notifQuery.data?.items ?? []).length === 0 && <p className="py-4 text-center text-xs text-[var(--muted)]">Belum ada riwayat notifikasi.</p>}
            {(notifQuery.data?.items ?? []).map((n) => (
              <div key={n.id} className={`flex flex-wrap items-start justify-between gap-2 py-3 text-xs ${n.is_read ? 'opacity-75' : ''}`}>
                <div>
                  <div className="flex items-center gap-2 font-bold">
                    {!n.is_read && <span className="h-2 w-2 rounded-full bg-teal-nos" />}
                    <span>{n.title}</span>
                    <span className="text-[10px] font-normal text-[var(--muted)]">{formatDate(n.created_at)}</span>
                  </div>
                  <p className="mt-1 text-[var(--muted)]">{n.body}</p>
                </div>
                {!n.is_read && <Button size="sm" variant="outline" onClick={() => markReadMut.mutate(n.id)}>Tandai Dibaca</Button>}
              </div>
            ))}
          </div>
        </Card>
      )}

      {/* 6-Step Admission Progress Timeline */}
      {timeline.length > 0 && (
        <Card className="p-5">
          <div className="mb-3 flex items-center gap-2 text-sm font-bold"><Clock size={16} className="text-teal-nos" /> Timeline Perkembangan Pendaftaran</div>
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {timeline.map((step, idx) => (
              <div key={step.key} className={`rounded-xl border p-3 text-xs ${step.state === 'done' ? 'border-emerald-500/40 bg-emerald-500/5' : step.state === 'attention' ? 'border-amber-500/50 bg-amber-500/10' : step.state === 'current' ? 'border-teal-nos bg-teal-nos/5' : 'border-[var(--border)]'}`}>
                <div className="flex items-center justify-between gap-2">
                  <span className="font-bold">{idx + 1}. {step.label}</span>
                  <Badge tone={step.state === 'done' ? 'success' : step.state === 'attention' ? 'warning' : step.state === 'current' ? 'info' : 'neutral'}>
                    {step.state === 'done' ? 'Selesai' : step.state === 'attention' ? 'Perhatian' : step.state === 'current' ? 'Berjalan' : 'Menunggu'}
                  </Badge>
                </div>
                <p className="mt-1 text-[11px] text-[var(--muted)]">{step.note}</p>
                {step.timestamp && <p className="mt-1 text-[10px] text-[var(--muted)]">{formatDate(step.timestamp)}</p>}
              </div>
            ))}
          </div>
        </Card>
      )}

      {/* Selection Result & Re-registration Instructions */}
      {status.status_kelulusan !== 'proses' && (
        <Card className="border-emerald-300 bg-emerald-50 p-5 dark:bg-emerald-950/30">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="text-xs font-bold uppercase tracking-wide text-emerald-700">Pengumuman Seleksi &amp; Daftar Ulang</p>
              <h3 className="mt-1 text-xl font-black text-emerald-900 dark:text-emerald-200">
                {status.status_kelulusan === 'lulus' ? 'Selamat, Ananda dinyatakan DITERIMA (LULUS).' : status.status_kelulusan === 'cadangan' ? 'Ananda berada dalam daftar cadangan.' : 'Belum dapat diterima pada seleksi ini.'}
              </h3>
              {status.catatan_seleksi && <p className="mt-1 text-sm text-emerald-800 dark:text-emerald-300">{status.catatan_seleksi}</p>}
              {status.daftar_ulang_instructions && (
                <div className="mt-2 flex items-start gap-2 rounded-lg bg-white/70 p-3 text-xs text-emerald-900 dark:bg-black/20 dark:text-emerald-200">
                  <Calendar size={15} className="mt-0.5 shrink-0" />
                  <div>
                    <div className="font-bold">Instruksi Daftar Ulang {status.batas_daftar_ulang ? `(Batas: ${formatDate(status.batas_daftar_ulang)})` : ''}</div>
                    <p className="mt-0.5">{status.daftar_ulang_instructions}</p>
                  </div>
                </div>
              )}
              {status.is_official_student && (
                <div className="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-700 px-3 py-1 text-xs font-bold text-white">
                  <CheckCircle2 size={13} /> Resmi menjadi Peserta Didik {status.kelas_diterima ? `(Kelas ${status.kelas_diterima})` : ''}
                </div>
              )}
            </div>
            <PublicStatus value={status.status_kelulusan} />
          </div>
        </Card>
      )}

      {status.catatan_berkas && (
        <Card className="border-amber-400/50 bg-amber-500/10 p-4 text-xs text-amber-800 dark:text-amber-200">
          <strong>Catatan Verifikasi Dokumen:</strong> {status.catatan_berkas}
        </Card>
      )}

      <div className="grid gap-5 lg:grid-cols-2">
        <Card><CardHeader>Unggah Berkas Persyaratan</CardHeader><form className="space-y-3 p-5" onSubmit={docForm.handleSubmit((values) => uploadDoc.mutate(values))}><Honeypot register={docForm.register} /><label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Jenis berkas</span><Select {...docForm.register('jenis_berkas')}><option value="kartu_keluarga">Kartu Keluarga</option><option value="akta_kelahiran">Akta Kelahiran</option><option value="ijazah_skhun">Ijazah/SKHUN</option><option value="rapor">Rapor</option><option value="pas_foto">Pas Foto</option><option value="sertifikat_prestasi">Sertifikat Prestasi</option><option value="kip_pkh">KIP/PKH</option><option value="lainnya">Lainnya</option></Select></label><Controller control={docForm.control} name="file_berkas" render={({ field }) => <Input type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={(event) => field.onChange(event.target.files?.[0])} />} /><p className="text-xs text-[var(--muted)]">PDF/JPG/PNG, maksimal 4 MB.</p><Button type="submit" disabled={uploadDoc.isPending}><FileUp size={14} /> {uploadDoc.isPending ? 'Mengunggah…' : 'Unggah Berkas'}</Button></form></Card>
        <Card><CardHeader>Bukti Pembayaran</CardHeader><form className="space-y-3 p-5" onSubmit={payForm.handleSubmit((values) => uploadPay.mutate(values))}><Honeypot register={payForm.register} /><label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Metode pembayaran</span><Select {...payForm.register('metode_id')}>{methods.map((method) => <option key={method.id} value={method.id}>{method.nama}</option>)}</Select></label><Controller control={payForm.control} name="bukti_bayar" render={({ field }) => <Input type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={(event) => field.onChange(event.target.files?.[0])} />} /><p className="text-xs text-[var(--muted)]">PDF/JPG/PNG, maksimal 3 MB.</p><Button type="submit" disabled={uploadPay.isPending}><UploadCloud size={14} /> {uploadPay.isPending ? 'Mengunggah…' : 'Unggah Bukti Bayar'}</Button></form></Card>
      </div>

      <Card><CardHeader>Status &amp; Riwayat Berkas</CardHeader>{status.berkas.length === 0 ? <p className="p-5 text-sm text-[var(--muted)]">Belum ada berkas diunggah.</p> : <div className="overflow-x-auto"><table className="w-full text-left text-xs"><thead><tr className="border-b border-[var(--border)]"><th className="p-3">Jenis</th><th className="p-3">Nama File</th><th className="p-3">Status</th><th className="p-3">Catatan Perbaikan</th><th className="p-3">Tanggal</th></tr></thead><tbody className="divide-y divide-[var(--border)]">{status.berkas.map((file) => <tr key={file.id}><td className="p-3 font-bold">{file.jenis_berkas.replace(/_/g, ' ')}</td><td className="p-3">{file.nama_file} ({file.ukuran_kb} KB)</td><td className="p-3"><PublicStatus value={file.status_verifikasi} /></td><td className="p-3 text-[var(--muted)]">{file.catatan || '-'}</td><td className="p-3">{formatDate(file.created_at)}</td></tr>)}</tbody></table></div>}</Card>
    </div>
  )
}
