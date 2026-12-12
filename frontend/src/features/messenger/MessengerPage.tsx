import { useEffect, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, MessageCircle, MessageSquare, Send, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { EmptyState } from '../../components/ui/ui'
import { cn } from '../../lib/utils'

// ---------------------------------------------------------------------------
// Types
// ---------------------------------------------------------------------------

interface MessageRoom {
  id: number
  room_type: 'direct' | 'group'
  context_type: string | null
  context_id: number | null
  tahun_ajaran: string
  nama_room: string | null
  created_at: string
  unread_count: number
  last_message: {
    body_preview: string
    sent_at: string
    sender_type: string
    sender_id: number
    is_emergency: number
  } | null
}

interface Message {
  id: number
  room_id: number
  sender_type: 'guru' | 'siswa' | 'orangtua' | 'admin'
  sender_id: number
  sender_name?: string
  body: string
  is_emergency: number
  sent_at: string
  read_at: string | null
}

interface MessengerPageProps {
  tahunAjaran?: string
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function formatTime(ts: string): string {
  if (!ts) return ''
  const d = new Date(ts)
  return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

function senderLabel(type: string): string {
  const map: Record<string, string> = {
    guru: 'Guru',
    orangtua: 'Orang Tua',
    siswa: 'Siswa',
    admin: 'Admin',
  }
  return map[type] ?? type
}

function contextLabel(contextType: string | null): string {
  if (contextType === 'wali_kelas') return 'Wali Kelas'
  if (contextType === 'mapel_kelas') return 'Guru Mapel'
  return 'Grup'
}

// ---------------------------------------------------------------------------
// RoomItem
// ---------------------------------------------------------------------------

function RoomItem({
  room,
  selected,
  onClick,
}: {
  room: MessageRoom
  selected: boolean
  onClick: () => void
}) {
  const preview = room.last_message?.body_preview ?? ''
  const truncated = preview.length > 60 ? preview.slice(0, 60) + '…' : preview
  const isGroup = room.room_type === 'group'

  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        'w-full text-left px-4 py-3 border-b border-[var(--border)] transition hover:bg-[var(--hover)] focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500',
        selected && 'bg-teal-50 dark:bg-teal-900/20',
      )}
      aria-pressed={selected}
    >
      <div className="flex items-start gap-2">
        {isGroup ? (
          <Users size={16} className="mt-0.5 shrink-0 text-indigo-500" aria-hidden="true" />
        ) : (
          <MessageCircle size={16} className="mt-0.5 shrink-0 text-teal-600" aria-hidden="true" />
        )}
        <div className="min-w-0 flex-1">
          <div className="flex items-center justify-between gap-2">
            <span className="truncate text-sm font-semibold text-[var(--text)]">
              {room.nama_room ?? (isGroup ? `Grup #${room.id}` : `Ruang #${room.id}`)}
            </span>
            {room.unread_count > 0 && (
              <span
                aria-label={`${room.unread_count} pesan belum dibaca`}
                className="ml-1 shrink-0 rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white"
              >
                {room.unread_count > 99 ? '99+' : room.unread_count}
              </span>
            )}
          </div>
          {isGroup && (
            <span className="text-[10px] font-medium text-indigo-500 uppercase tracking-wide">
              {contextLabel(room.context_type)}
            </span>
          )}
          {truncated && (
            <p className="mt-0.5 truncate text-xs text-[var(--muted)]">{truncated}</p>
          )}
        </div>
      </div>
    </button>
  )
}

// ---------------------------------------------------------------------------
// MessageBubble
// ---------------------------------------------------------------------------

function MessageBubble({
  msg,
  isLast,
  isGroup,
}: {
  msg: Message
  isLast: boolean
  isGroup: boolean
}) {
  const isEmergency = msg.is_emergency === 1
  const isRead = msg.read_at !== null

  return (
    <div
      className={cn(
        'rounded-xl px-4 py-2.5 text-sm max-w-[80%]',
        isEmergency
          ? 'border border-red-400 bg-red-100 text-red-900 dark:bg-red-900/30 dark:text-red-200'
          : 'bg-[var(--surface)] text-[var(--text)] border border-[var(--border)]',
      )}
    >
      <div className="mb-0.5 flex items-center gap-2 text-[11px] font-semibold text-[var(--muted)]">
        {isEmergency && <AlertTriangle size={12} className="text-red-500" aria-label="Pesan darurat" />}
        {/* In group rooms, always show sender name/label */}
        <span>{isGroup ? (msg.sender_name ?? senderLabel(msg.sender_type)) : senderLabel(msg.sender_type)}</span>
        <span>·</span>
        <time dateTime={msg.sent_at}>{formatTime(msg.sent_at)}</time>
      </div>
      <p className="whitespace-pre-line leading-relaxed">{msg.body}</p>
      {isLast && isRead && (
        <p className="mt-1 text-right text-[11px] text-[var(--muted)]">Dibaca</p>
      )}
    </div>
  )
}

// ---------------------------------------------------------------------------
// MessengerPage
// ---------------------------------------------------------------------------

export function MessengerPage({ tahunAjaran }: MessengerPageProps) {
  const qc = useQueryClient()
  const [selectedRoomId, setSelectedRoomId] = useState<number | null>(null)
  const [messageBody, setMessageBody] = useState('')
  const [isEmergency, setIsEmergency] = useState(false)
  const messagesEndRef = useRef<HTMLDivElement>(null)

  const tahun = tahunAjaran ?? ''

  // --- Rooms query (5-second polling) ---
  const roomsQuery = useQuery({
    queryKey: ['messenger-rooms', tahun],
    queryFn: async () => {
      const res = await apiFetch<{ rooms: MessageRoom[] }>(
        `/messenger/rooms${tahun ? `?tahun_ajaran=${encodeURIComponent(tahun)}` : ''}`,
      )
      return res.data.rooms
    },
    refetchInterval: 5000,
  })

  // --- Messages query (5-second polling when room selected) ---
  const messagesQuery = useQuery({
    queryKey: ['messenger-messages', selectedRoomId],
    queryFn: async () => {
      const res = await apiFetch<{ messages: Message[] }>(
        `/messenger/rooms/${selectedRoomId}/messages`,
      )
      return res.data.messages
    },
    enabled: selectedRoomId !== null,
    refetchInterval: selectedRoomId !== null ? 5000 : false,
  })

  // --- Send message mutation ---
  const sendMutation = useMutation({
    mutationFn: async ({ body, emergency }: { body: string; emergency: boolean }) => {
      return apiFetch(`/messenger/rooms/${selectedRoomId}/messages/send`, {
        method: 'POST',
        body: { body, is_emergency: emergency },
      })
    },
    onSuccess: () => {
      setMessageBody('')
      setIsEmergency(false)
      void qc.invalidateQueries({ queryKey: ['messenger-messages', selectedRoomId] })
      void qc.invalidateQueries({ queryKey: ['messenger-rooms', tahun] })
    },
  })

  // --- Mark read when room is opened ---
  useEffect(() => {
    if (selectedRoomId === null) return
    void apiFetch(`/messenger/rooms/${selectedRoomId}/read`, { method: 'POST' }).catch(() => {/* best-effort */})
    void qc.invalidateQueries({ queryKey: ['messenger-rooms', tahun] })
  }, [selectedRoomId, tahun, qc])

  // --- Auto-scroll to bottom when messages load/update ---
  useEffect(() => {
    if (messagesEndRef.current && typeof messagesEndRef.current.scrollIntoView === 'function') {
      messagesEndRef.current.scrollIntoView({ behavior: 'smooth' })
    }
  }, [messagesQuery.data])

  const handleSend = () => {
    const body = messageBody.trim()
    if (!body || selectedRoomId === null) return
    sendMutation.mutate({ body, emergency: isEmergency })
  }

  const handleKeyDown = (e: React.KeyboardEvent<HTMLTextAreaElement>) => {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
      e.preventDefault()
      handleSend()
    }
  }

  const rooms = roomsQuery.data ?? []
  const messages = messagesQuery.data ?? []

  const dmRooms = rooms.filter((r) => r.room_type === 'direct')
  const groupRooms = rooms.filter((r) => r.room_type === 'group')

  const selectedRoom = rooms.find((r) => r.id === selectedRoomId) ?? null
  const isGroupRoom = selectedRoom?.room_type === 'group'

  return (
    <div className="flex h-[calc(100vh-10rem)] min-h-[400px] overflow-hidden rounded-xl border border-[var(--border)] bg-[var(--bg)]">
      {/* Sidebar — room list */}
      <aside className="flex w-72 shrink-0 flex-col border-r border-[var(--border)] bg-[var(--surface)]">
        <div className="border-b border-[var(--border)] px-4 py-3">
          <h2 className="text-sm font-bold text-[var(--text)]">💬 Pesan</h2>
        </div>

        <div
          className="flex-1 overflow-y-auto"
          aria-live="polite"
          aria-label="Daftar percakapan"
        >
          {roomsQuery.isLoading && (
            <p className="p-4 text-xs text-[var(--muted)]">Memuat percakapan…</p>
          )}

          {/* Group rooms section */}
          {!roomsQuery.isLoading && groupRooms.length > 0 && (
            <>
              <div className="flex items-center gap-1.5 px-4 py-2 text-[10px] font-bold uppercase tracking-widest text-indigo-500">
                <Users size={11} aria-hidden="true" />
                Grup Kelas
              </div>
              {groupRooms.map((room) => (
                <RoomItem
                  key={room.id}
                  room={room}
                  selected={selectedRoomId === room.id}
                  onClick={() => setSelectedRoomId(room.id)}
                />
              ))}
            </>
          )}

          {/* Empty state for no group rooms */}
          {!roomsQuery.isLoading && groupRooms.length === 0 && (
            <div className="px-4 py-3">
              <p className="text-xs text-[var(--muted)] italic">
                Grup kelas Anda akan muncul di sini setelah admin melakukan sinkronisasi.
              </p>
            </div>
          )}

          {/* Direct message rooms section */}
          {!roomsQuery.isLoading && dmRooms.length > 0 && (
            <>
              <div className="flex items-center gap-1.5 px-4 py-2 text-[10px] font-bold uppercase tracking-widest text-teal-600">
                <MessageSquare size={11} aria-hidden="true" />
                Pesan Langsung
              </div>
              {dmRooms.map((room) => (
                <RoomItem
                  key={room.id}
                  room={room}
                  selected={selectedRoomId === room.id}
                  onClick={() => setSelectedRoomId(room.id)}
                />
              ))}
            </>
          )}

          {/* Global empty state */}
          {!roomsQuery.isLoading && rooms.length === 0 && (
            <EmptyState title="Belum ada percakapan" />
          )}
        </div>
      </aside>

      {/* Main — thread panel */}
      <div className="flex flex-1 flex-col">
        {selectedRoomId === null ? (
          <div className="flex flex-1 items-center justify-center">
            <EmptyState title="Pilih percakapan di sebelah kiri" />
          </div>
        ) : (
          <>
            {/* Thread header */}
            {selectedRoom && (
              <div className="border-b border-[var(--border)] bg-[var(--surface)] px-4 py-2.5 flex items-center gap-2">
                {isGroupRoom ? (
                  <Users size={16} className="text-indigo-500 shrink-0" aria-hidden="true" />
                ) : (
                  <MessageCircle size={16} className="text-teal-600 shrink-0" aria-hidden="true" />
                )}
                <div>
                  <span className="text-sm font-semibold text-[var(--text)]">
                    {selectedRoom.nama_room ?? (isGroupRoom ? `Grup #${selectedRoom.id}` : `Ruang #${selectedRoom.id}`)}
                  </span>
                  {isGroupRoom && (
                    <span className="ml-2 text-[10px] font-medium text-indigo-500 uppercase tracking-wide">
                      {contextLabel(selectedRoom.context_type)}
                    </span>
                  )}
                </div>
              </div>
            )}

            {/* Message list */}
            <div
              className="flex-1 overflow-y-auto space-y-3 p-4"
              role="log"
              aria-live="polite"
              aria-label="Thread pesan"
            >
              {messagesQuery.isLoading && (
                <p className="text-center text-xs text-[var(--muted)]">Memuat pesan…</p>
              )}
              {!messagesQuery.isLoading && messages.length === 0 && (
                <EmptyState title="Belum ada pesan di percakapan ini" />
              )}
              {messages.map((msg, i) => (
                <MessageBubble
                  key={msg.id}
                  msg={msg}
                  isLast={i === messages.length - 1}
                  isGroup={isGroupRoom ?? false}
                />
              ))}
              <div ref={messagesEndRef} />
            </div>

            {/* Input area */}
            <div className="border-t border-[var(--border)] bg-[var(--surface)] p-3">
              <div className="flex flex-col gap-2">
                <label htmlFor="msg-body" className="sr-only">
                  Tulis pesan
                </label>
                <textarea
                  id="msg-body"
                  rows={3}
                  className={cn(
                    'w-full resize-none rounded-lg border p-2.5 text-sm focus:outline-none focus:ring-2',
                    isEmergency
                      ? 'border-red-400 bg-red-50 focus:ring-red-400 dark:bg-red-900/20'
                      : 'border-[var(--border)] bg-[var(--bg)] focus:ring-teal-500',
                  )}
                  placeholder={
                    isEmergency
                      ? '⚠️ Pesan Darurat — tulis pesan di sini…'
                      : 'Tulis pesan… (Ctrl+Enter untuk kirim)'
                  }
                  value={messageBody}
                  onChange={(e) => setMessageBody(e.target.value)}
                  onKeyDown={handleKeyDown}
                  aria-label="Isi pesan"
                  maxLength={5000}
                />
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={() => setIsEmergency((v) => !v)}
                    aria-pressed={isEmergency}
                    aria-label={isEmergency ? 'Nonaktifkan mode darurat' : 'Aktifkan mode darurat'}
                    className={cn(
                      'flex min-h-[44px] items-center gap-1.5 rounded-lg border px-3 py-2 text-sm font-semibold transition',
                      isEmergency
                        ? 'border-red-400 bg-red-500 text-white hover:bg-red-600'
                        : 'border-[var(--border)] bg-[var(--surface)] text-[var(--muted)] hover:bg-[var(--hover)]',
                    )}
                  >
                    <AlertTriangle size={15} />
                    Darurat
                  </button>

                  <button
                    type="button"
                    onClick={handleSend}
                    disabled={sendMutation.isPending || !messageBody.trim()}
                    aria-label="Kirim pesan"
                    className="ml-auto flex min-h-[44px] items-center gap-2 rounded-lg bg-teal-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:opacity-50"
                  >
                    <Send size={15} />
                    {sendMutation.isPending ? 'Mengirim…' : 'Kirim'}
                  </button>
                </div>

                {sendMutation.isError && (
                  <p role="alert" className="text-xs text-red-600">
                    Gagal mengirim pesan. Coba lagi.
                  </p>
                )}
              </div>
            </div>
          </>
        )}
      </div>
    </div>
  )
}
