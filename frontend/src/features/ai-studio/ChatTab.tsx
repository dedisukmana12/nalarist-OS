import { useEffect, useRef, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { z } from 'zod'
import { Plus, Send, Download, Trash2, Archive, Pin } from 'lucide-react'
import { apiDownload, apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, Select, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import type { AiChatMessage, AiChatSession, AiSkill } from './types'

const MessageSchema = z.object({ message: z.string().max(12000).optional() })
type MessageForm = z.infer<typeof MessageSchema>

interface SendResult { reply: string; assistant_message_id: number; user_message_id: number; session: AiChatSession }

export default function ChatTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [sessionId, setSessionId] = useState(0)
  const [scope, setScope] = useState('')
  const [skill, setSkill] = useState('asisten_umum')
  const [attachment, setAttachment] = useState<File | null>(null)
  const [deleting, setDeleting] = useState<AiChatSession | null>(null)
  const endRef = useRef<HTMLDivElement | null>(null)
  const form = useForm<MessageForm>({ resolver: zodResolver(MessageSchema), defaultValues: { message: '' } })
  const skillsQuery = useQuery({ queryKey: ['ai-chat-skills', scope], queryFn: async () => (await apiFetch<{ default_scope: string; skills: AiSkill[] }>(`/ai/chat/skills?scope=${scope}`)).data })
  const sessionsQuery = useQuery({ queryKey: ['ai-chat-sessions'], queryFn: async () => (await apiFetch<{ sessions: AiChatSession[] }>('/ai/chat/sessions')).data })
  const messagesQuery = useQuery({ queryKey: ['ai-chat-messages', sessionId], queryFn: async () => (await apiFetch<{ session: AiChatSession; messages: AiChatMessage[] }>(`/ai/chat/messages?session_id=${sessionId}`)).data, enabled: sessionId > 0 })
  useEffect(() => { if (skillsQuery.data && !scope) setScope(skillsQuery.data.default_scope) }, [skillsQuery.data, scope])
  useEffect(() => { if (!sessionId && sessionsQuery.data?.sessions.length) setSessionId(sessionsQuery.data.sessions[0].id) }, [sessionsQuery.data, sessionId])
  useEffect(() => { endRef.current?.scrollIntoView({ behavior: 'smooth' }) }, [messagesQuery.data?.messages.length])

  const sessionAction = useMutation({
    mutationFn: (body: Record<string, unknown>) => apiFetch<{ session?: AiChatSession }>('/ai/chat/session', { method: 'POST', body }),
    onSuccess: (response) => { if (response.data.session?.id) setSessionId(response.data.session.id); void qc.invalidateQueries({ queryKey: ['ai-chat-sessions'] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const sendMutation = useMutation({
    mutationFn: async () => {
      const data = new FormData()
      data.append('message', form.getValues('message') ?? '')
      if (sessionId) data.append('session_id', String(sessionId))
      data.append('scope', scope)
      data.append('skill', skill)
      if (attachment) data.append('attachment', attachment)
      return apiUpload<SendResult>('/ai/chat/send', data)
    },
    onSuccess: (response) => {
      if (response.data.session?.id) setSessionId(response.data.session.id)
      form.reset({ message: '' }); setAttachment(null)
      void qc.invalidateQueries({ queryKey: ['ai-chat-messages', sessionId] })
      void qc.invalidateQueries({ queryKey: ['ai-chat-sessions'] })
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const createSession = () => sessionAction.mutate({ action: 'create', title: 'Percakapan Baru', scope, skill })
  const removeSession = () => { if (!deleting) return; sessionAction.mutate({ action: 'delete', session_id: deleting.id }, { onSuccess: () => { setDeleting(null); if (sessionId === deleting.id) setSessionId(0) } }) }
  const exportMessage = async (id: number) => { try { await apiDownload(`/ai/chat/export?message_id=${id}`, `AI_Chat_${id}.docx`) } catch (error) { toast((error as Error).message, 'error') } }
  const sessions = sessionsQuery.data?.sessions ?? []
  const messages = messagesQuery.data?.messages ?? []

  return (
    <div className="grid gap-4 lg:grid-cols-[280px_1fr]">
      <Card className="flex max-h-[720px] flex-col">
        <div className="border-b border-[var(--border)] p-3"><Button size="sm" className="w-full" onClick={createSession}><Plus size={14} /> Percakapan Baru</Button></div>
        <div className="flex-1 space-y-1 overflow-y-auto p-2">
          {sessions.map((session) => (
            <button key={session.id} onClick={() => { setSessionId(session.id); setScope(session.scope); setSkill(session.preset) }} className={`w-full rounded-lg px-3 py-2 text-left text-sm ${sessionId === session.id ? 'bg-teal-500/15 font-bold' : 'hover:bg-black/5 dark:hover:bg-white/10'}`}>
              <div className="flex items-center gap-1">{session.is_pinned ? <Pin size={11} /> : null}<span className="truncate">{session.title}</span></div>
              <div className="mt-0.5 text-[11px] text-[var(--muted)]">{session.message_count ?? 0} pesan • {session.scope}</div>
            </button>
          ))}
          {!sessions.length && <div className="p-4 text-center text-xs text-[var(--muted)]">Belum ada percakapan.</div>}
        </div>
      </Card>
      <Card className="flex min-h-[560px] flex-col">
        <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] p-3">
          <Select value={scope} onChange={(event) => setScope(event.target.value)} className="max-w-[220px]"><option value="dinas">Dinas / Kemendikdasmen</option><option value="kemenag">Kemenag / KBC</option></Select>
          <Select value={skill} onChange={(event) => setSkill(event.target.value)} className="max-w-[260px]"><option value="asisten_umum">Asisten Umum</option>{(skillsQuery.data?.skills ?? []).map((item) => <option key={item.code} value={item.code}>{item.label}</option>)}</Select>
          {sessionId > 0 && <><Button size="sm" variant="outline" onClick={() => sessionAction.mutate({ action: 'pin', session_id: sessionId, pinned: !sessions.find((item) => item.id === sessionId)?.is_pinned })}><Pin size={13} /></Button><Button size="sm" variant="outline" onClick={() => sessionAction.mutate({ action: 'archive', session_id: sessionId, archived: true })}><Archive size={13} /></Button><Button size="sm" variant="outline" onClick={() => setDeleting(sessions.find((item) => item.id === sessionId) ?? null)}><Trash2 size={13} className="text-red-500" /></Button></>}
        </div>
        <div className="flex-1 space-y-4 overflow-y-auto p-4">
          {messages.map((message) => (
            <div key={message.id} className={`flex ${message.role === 'user' ? 'justify-end' : 'justify-start'}`}>
              <div className={`max-w-[85%] rounded-2xl px-4 py-3 text-sm ${message.role === 'user' ? 'bg-teal-nos text-white' : 'border border-[var(--border)] bg-black/[0.02] dark:bg-white/[0.03]'}`}>
                <div className="whitespace-pre-wrap break-words">{message.content}</div>
                {message.role === 'assistant' && <div className="mt-2 flex flex-wrap items-center gap-2 border-t border-black/10 pt-2 text-[11px] opacity-80">{message.cited_sources?.map((source) => <Badge key={source.doc_code} tone="neutral">{source.doc_code}</Badge>)}<Button size="sm" variant="ghost" onClick={() => exportMessage(message.id)}><Download size={12} /> DOCX</Button></div>}
              </div>
            </div>
          ))}
          {!messages.length && <div className="py-16 text-center text-sm text-[var(--muted)]">Pilih skill dan mulai bertanya. Konteks sekolah difilter sesuai role Anda.</div>}
          <div ref={endRef} />
        </div>
        <form className="border-t border-[var(--border)] p-3" onSubmit={form.handleSubmit(() => sendMutation.mutate())}>
          <Textarea {...form.register('message')} rows={3} placeholder="Tulis pertanyaan pendidikan, kurikulum, atau perangkat ajar…" />
          <div className="mt-2 flex flex-wrap items-center gap-2"><input type="file" className="text-xs" onChange={(event) => setAttachment(event.target.files?.[0] ?? null)} /><span className="text-xs text-[var(--muted)]">{attachment ? attachment.name : 'Lampiran opsional (DOCX/PDF/XLSX/PPTX/TXT)'}</span><Button size="sm" className="ml-auto" type="submit" disabled={sendMutation.isPending || (!form.watch('message')?.trim() && !attachment)}><Send size={13} /> {sendMutation.isPending ? 'Memproses…' : 'Kirim'}</Button></div>
        </form>
      </Card>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={removeSession} title="Hapus percakapan?" description={`Percakapan “${deleting?.title ?? ''}” akan dihapus permanen.`} confirmLabel="Hapus" loading={sessionAction.isPending} />
    </div>
  )
}
