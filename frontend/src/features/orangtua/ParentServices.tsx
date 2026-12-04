import { useEffect, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Bot, CheckCheck, ChevronDown, MessageCircle, Send, ShieldCheck, UserRoundCheck } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDateTime, PortalError, PortalLoading, SectionTitle, textValue } from '../portal/PortalUi'
import type { ParentMessage, ParentServices, ParentThread } from './types'

export function ParentServicesPage({ childId }: { childId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [message, setMessage] = useState('')
  const [threadId, setThreadId] = useState(0)
  const [reply, setReply] = useState('')
  const [escalateOpen, setEscalateOpen] = useState(false)
  const [escalate, setEscalate] = useState({ tujuan: 'wali_kelas', kategori: 'umum', subjek: '', catatan: '' })
  const endRef = useRef<HTMLDivElement | null>(null)
  const suffix = `?child=${childId}`
  const services = useQuery({ queryKey: ['parent-services', childId], queryFn: async () => (await apiFetch<ParentServices>('/orangtua/services' + suffix)).data })
  const consentQuery = useQuery({
    queryKey: ['parent-consent', childId],
    queryFn: async () => (await apiFetch<{ consent_learning_data: number; consent_media_publication: number; consent_ai_assistant: number; signed_at: string | null; is_signed: boolean }>('/orangtua/consent' + suffix)).data,
  })
  const [consentForm, setConsentForm] = useState({ consent_learning_data: true, consent_media_publication: false, consent_ai_assistant: true })
  useEffect(() => {
    if (consentQuery.data) {
      setConsentForm({
        consent_learning_data: Boolean(consentQuery.data.consent_learning_data),
        consent_media_publication: Boolean(consentQuery.data.consent_media_publication),
        consent_ai_assistant: Boolean(consentQuery.data.consent_ai_assistant),
      })
    }
  }, [consentQuery.data])
  const saveConsent = useMutation({
    mutationFn: () => apiFetch('/orangtua/consent/save', { method: 'POST', body: { child: childId, ...consentForm } }),
    onSuccess: (res) => { toast(res.message, 'success'); void qc.invalidateQueries({ queryKey: ['parent-consent', childId] }) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const thread = useQuery({ queryKey: ['parent-thread', threadId, childId], queryFn: async () => (await apiFetch<{ thread: ParentThread; messages: ParentMessage[] }>(`/orangtua/services/thread?id=${threadId}${suffix}`)).data, enabled: threadId > 0 })
  const sendAi = useMutation({ mutationFn: () => apiFetch<{ reply: string }>('/orangtua/services/ai', { method: 'POST', body: { child: childId, message } }), onSuccess: () => { setMessage(''); void qc.invalidateQueries({ queryKey: ['parent-services', childId] }) }, onError: (error: Error) => toast(error.message, 'error') })
  const sendReply = useMutation({ mutationFn: () => apiFetch('/orangtua/services/reply', { method: 'POST', body: { child: childId, thread_id: threadId, message: reply } }), onSuccess: () => { setReply(''); void qc.invalidateQueries({ queryKey: ['parent-thread', threadId, childId] }); void qc.invalidateQueries({ queryKey: ['parent-services', childId] }) }, onError: (error: Error) => toast(error.message, 'error') })
  const handoff = useMutation({ mutationFn: () => apiFetch('/orangtua/services/escalate', { method: 'POST', body: { child: childId, thread_id: services.data?.ai_thread.id, ...escalate } }), onSuccess: () => { toast('Percakapan diteruskan ke petugas sekolah.', 'success'); setEscalateOpen(false); void qc.invalidateQueries({ queryKey: ['parent-services', childId] }) }, onError: (error: Error) => toast(error.message, 'error') })
  const markRead = useMutation({ mutationFn: (blastId: number) => apiFetch('/orangtua/services/blast-read', { method: 'POST', body: { child: childId, blast_id: blastId } }), onSuccess: () => void qc.invalidateQueries({ queryKey: ['parent-services', childId] }) })
  useEffect(() => { endRef.current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }) }, [services.data?.ai_messages.length])
  useEffect(() => { setThreadId(0) }, [childId])
  if (services.isLoading) return <PortalLoading />
  if (services.error || !services.data) return <PortalError message={(services.error as Error | null)?.message ?? 'Layanan belum tersedia.'} onRetry={() => void services.refetch()} />
  const data = services.data
  return (
    <div className="space-y-4">
      <SectionTitle title="NOS Care & Komunikasi Sekolah" description="FAQ, chat dua arah, pengumuman, dan asisten CS dengan konteks anak Anda saja." />
      <div className="grid gap-4 xl:grid-cols-[1.15fr_.85fr]">
        <Card className="flex min-h-[560px] flex-col"><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><Bot size={17} /> NOS Care AI</span><Button size="sm" variant="outline" onClick={() => setEscalateOpen(true)}><UserRoundCheck size={13} /> Sambungkan ke Petugas</Button></CardHeader><div className="flex-1 space-y-3 overflow-y-auto p-4" style={{ maxHeight: 480 }}>{data.ai_messages.map((item) => <div key={item.id} className={`flex ${item.sender_type === 'parent' ? 'justify-end' : 'justify-start'}`}><div className={`max-w-[85%] rounded-2xl px-3.5 py-2.5 text-sm ${item.sender_type === 'parent' ? 'bg-teal-nos text-white' : 'bg-black/[.04] dark:bg-white/[.06]'}`}><p className="whitespace-pre-line">{item.message}</p><div className={`mt-1 text-[10px] ${item.sender_type === 'parent' ? 'text-white/65' : 'text-[var(--muted)]'}`}>{formatDateTime(item.created_at)}</div></div></div>)}{data.ai_messages.length === 0 && <EmptyState title="Selamat datang di NOS Care" description="Tanyakan prosedur izin, tagihan, jadwal, atau layanan sekolah." />}<div ref={endRef} /></div><div className="border-t border-[var(--border)] p-3"><div className="flex gap-2"><Input value={message} onChange={(event) => setMessage(event.target.value)} placeholder="Tulis pertanyaan Anda…" onKeyDown={(event) => { if (event.key === 'Enter' && message.trim()) sendAi.mutate() }} /><Button onClick={() => sendAi.mutate()} disabled={sendAi.isPending || !message.trim()}><Send size={15} /></Button></div><div className="mt-2 flex items-center gap-1 text-[10px] text-[var(--muted)]"><ShieldCheck size={11} /> Zero-trust: hanya data anak pada akun ini & FAQ sekolah.</div></div></Card>
        <div className="space-y-4"><Card><CardHeader className="flex items-center gap-2"><MessageCircle size={16} /> Chat Sekolah</CardHeader><div className="divide-y divide-[var(--border)]">{data.threads.map((item) => <button key={item.id} onClick={() => setThreadId(item.id)} className={`w-full p-3.5 text-left ${threadId === item.id ? 'bg-teal-nos/10' : ''}`}><div className="flex items-center justify-between gap-2"><b className="text-sm">{item.subjek}</b><Badge tone="info">{textValue(item.status)}</Badge></div><div className="text-xs text-[var(--muted)]">{textValue(item.nama_siswa)} • {textValue(item.tujuan)} • {formatDateTime(item.last_message_at)}</div></button>)}{data.threads.length === 0 && <EmptyState title="Belum ada percakapan sekolah" description="Gunakan tombol Sambungkan ke Petugas untuk memulai." />}</div>{thread.data && <div className="border-t border-[var(--border)] p-3"><div className="mb-2 max-h-64 space-y-2 overflow-y-auto">{thread.data.messages.map((item) => <div key={item.id} className={`rounded-xl p-2 text-xs ${item.sender_type === 'parent' ? 'ml-8 bg-teal-nos/10' : 'mr-8 bg-black/[.04] dark:bg-white/[.06]'}`}><b>{item.sender_type === 'parent' ? 'Anda' : 'Sekolah'}</b><p className="whitespace-pre-line">{item.message}</p></div>)}</div><div className="flex gap-2"><Input value={reply} onChange={(event) => setReply(event.target.value)} placeholder="Balas petugas…" /><Button size="sm" onClick={() => sendReply.mutate()} disabled={sendReply.isPending || !reply.trim()}><Send size={13} /></Button></div></div>}</Card><Card><CardHeader>Pengumuman / Blast</CardHeader><div className="divide-y divide-[var(--border)]">{data.blasts.map((blast) => <div key={blast.id} className="p-3.5"><div className="flex items-center justify-between gap-2"><b className="text-sm">{blast.judul}</b>{blast.read_at ? <CheckCheck size={15} className="text-emerald-500" /> : <Button size="sm" variant="ghost" onClick={() => markRead.mutate(blast.id)}>Tandai dibaca</Button>}</div><p className="mt-1 whitespace-pre-line text-xs">{blast.pesan}</p><div className="mt-1 text-[10px] text-[var(--muted)]">{formatDateTime(blast.created_at)}</div></div>)}{data.blasts.length === 0 && <EmptyState title="Belum ada blast" />}</div></Card></div>
      </div>
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <span className="flex items-center gap-2"><ShieldCheck size={16} /> Persetujuan Digital &amp; Privasi Data Anak (UU PDP &amp; PP 17/2025)</span>
          <Badge tone={consentQuery.data?.is_signed ? 'success' : 'warning'}>{consentQuery.data?.is_signed ? 'Sudah Disetujui' : 'Perlu Konfirmasi'}</Badge>
        </CardHeader>
        <div className="space-y-2.5 p-4 text-xs">
          <p className="text-[var(--muted)]">Sesuai UU No. 27/2022 (UU PDP) dan PP No. 17/2025, orang tua/wali memegang kendali atas pemrosesan data dan publikasi digital anak di bawah usia 16 tahun.</p>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={consentForm.consent_learning_data} onChange={(e) => setConsentForm({ ...consentForm, consent_learning_data: e.target.checked })} /> Izinkan pemrosesan data profil belajar &amp; rapor akademik di NOS</label>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={consentForm.consent_media_publication} onChange={(e) => setConsentForm({ ...consentForm, consent_media_publication: e.target.checked })} /> Izinkan publikasi foto/video kegiatan anak di website &amp; media sosial sekolah</label>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={consentForm.consent_ai_assistant} onChange={(e) => setConsentForm({ ...consentForm, consent_ai_assistant: e.target.checked })} /> Izinkan pendampingan Tutor AI edukatif (zero-trust, tanpa data pribadi sensitif)</label>
          <div className="flex flex-wrap items-center justify-between gap-2 pt-2">
            <span className="text-[11px] text-[var(--muted)]">{consentQuery.data?.signed_at ? `Terakhir ditandatangani digital: ${formatDateTime(consentQuery.data.signed_at)}` : 'Belum ditandatangani secara digital.'}</span>
            <Button size="sm" onClick={() => saveConsent.mutate()} disabled={saveConsent.isPending}><ShieldCheck size={13} /> Simpan Persetujuan Digital</Button>
          </div>
        </div>
      </Card>
      <Card><CardHeader>FAQ Sekolah</CardHeader><div className="divide-y divide-[var(--border)]">{data.faqs.map((faq) => <details key={faq.id} className="group p-3.5"><summary className="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-semibold"><span>{faq.pertanyaan}</span><ChevronDown size={15} className="transition group-open:rotate-180" /></summary><p className="mt-2 text-sm text-[var(--muted)]">{faq.jawaban}</p></details>)}{data.faqs.length === 0 && <EmptyState title="FAQ belum tersedia" />}</div></Card>

      <Dialog open={escalateOpen} onClose={() => setEscalateOpen(false)} title="Sambungkan ke Petugas Sekolah"><div className="space-y-3"><label className="block text-xs font-semibold">Tujuan<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={escalate.tujuan} onChange={(event) => setEscalate({ ...escalate, tujuan: event.target.value })}><option value="wali_kelas">Wali Kelas</option><option value="bk">Guru BK</option><option value="kesiswaan">Waka Kesiswaan</option><option value="admin">Admin / Tata Usaha</option></select></label><label className="block text-xs font-semibold">Kategori<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={escalate.kategori} onChange={(event) => setEscalate({ ...escalate, kategori: event.target.value })}><option value="umum">Umum</option><option value="akademik">Akademik</option><option value="kedisiplinan">Kedisiplinan</option><option value="izin">Izin</option><option value="administrasi">Administrasi</option></select></label><label className="block text-xs font-semibold">Subjek<Input className="mt-1" value={escalate.subjek} onChange={(event) => setEscalate({ ...escalate, subjek: event.target.value })} /></label><label className="block text-xs font-semibold">Catatan<Textarea className="mt-1" value={escalate.catatan} onChange={(event) => setEscalate({ ...escalate, catatan: event.target.value })} /></label><div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setEscalateOpen(false)}>Batal</Button><Button onClick={() => handoff.mutate()} disabled={handoff.isPending}><UserRoundCheck size={14} /> Teruskan</Button></div></div></Dialog>
    </div>
  )
}
