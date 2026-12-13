import { useEffect, useRef, useState } from 'react'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { X, Send, MessageCircle, Loader2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { sanitizeHtml } from '../../lib/sanitize'
import { cn } from '../../lib/utils'

// ---------------------------------------------------------------------------
// Types
// ---------------------------------------------------------------------------

interface QuotaData {
  total: number
  used: number
  remaining: number
  bulan: string
}

interface ChatMessage {
  role: 'user' | 'ryu'
  text: string
}

const FALLBACK_GREETING = 'Halo! Saya RYU, asisten AI NOS. Ada yang bisa saya bantu?'

// ---------------------------------------------------------------------------
// RyuWidget — floating chat button + drawer panel
// ---------------------------------------------------------------------------

export default function RyuWidget() {
  const [open, setOpen] = useState(false)
  const [messages, setMessages] = useState<ChatMessage[]>([])
  const [input, setInput] = useState('')
  const [greetingLoading, setGreetingLoading] = useState(false)
  const bottomRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLTextAreaElement>(null)
  const greetingFetchedRef = useRef(false)
  const qc = useQueryClient()

  // Fetch quota
  const quotaQuery = useQuery({
    queryKey: ['ryu-quota'],
    queryFn: async () => {
      const res = await apiFetch<{ quota: QuotaData }>('/api/v1/ai/ryu/quota')
      return res.data.quota
    },
    staleTime: 60_000,
  })

  // Fetch proactive greeting on mount (once only)
  useEffect(() => {
    if (greetingFetchedRef.current) return
    greetingFetchedRef.current = true
    setGreetingLoading(true)
    apiFetch<{ greeting: string }>('/api/v1/ai/ryu/greeting')
      .then((res) => {
        const text = res.data?.greeting ?? FALLBACK_GREETING
        setTimeout(() => {
          setMessages([{ role: 'ryu', text }])
          setGreetingLoading(false)
        }, 500)
      })
      .catch(() => {
        setMessages([{ role: 'ryu', text: FALLBACK_GREETING }])
        setGreetingLoading(false)
      })
  }, [])

  // Send message mutation
  const sendMutation = useMutation({
    mutationFn: async (message: string) => {
      const res = await apiFetch<{ response: string; quota_remaining: number }>(
        '/api/v1/ai/ryu/chat',
        { method: 'POST', body: { message } }
      )
      return res.data
    },
    onSuccess: (data) => {
      setMessages((prev) => [
        ...prev,
        { role: 'ryu', text: data.response },
      ])
      qc.invalidateQueries({ queryKey: ['ryu-quota'] })
    },
    onError: () => {
      setMessages((prev) => [
        ...prev,
        { role: 'ryu', text: 'RYU tidak tersedia saat ini. Silakan coba lagi.' },
      ])
    },
  })

  // Scroll to bottom when messages change
  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages])

  // Focus input when drawer opens
  useEffect(() => {
    if (open) {
      setTimeout(() => inputRef.current?.focus(), 100)
    }
  }, [open])

  // Close on Escape
  useEffect(() => {
    if (!open) return
    const handleKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setOpen(false)
    }
    window.addEventListener('keydown', handleKey)
    return () => window.removeEventListener('keydown', handleKey)
  }, [open])

  const handleSend = () => {
    const text = input.trim()
    if (!text || sendMutation.isPending) return
    setMessages((prev) => [...prev, { role: 'user', text }])
    setInput('')
    sendMutation.mutate(text)
  }

  const handleKeyDown = (e: React.KeyboardEvent<HTMLTextAreaElement>) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault()
      handleSend()
    }
  }

  const quota = quotaQuery.data

  return (
    <>
      {/* Floating trigger button */}
      <button
        onClick={() => setOpen(true)}
        aria-label="Buka RYU — Asisten AI"
        className={cn(
          'fixed bottom-6 right-6 z-40',
          'flex items-center gap-2 px-4 py-3 rounded-full shadow-lg',
          'bg-indigo-600 text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2',
          'min-h-[44px] text-sm font-medium transition-all',
          open && 'hidden'
        )}
      >
        <MessageCircle size={18} aria-hidden="true" />
        <span>RYU</span>
      </button>

      {/* Drawer overlay */}
      {open && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="RYU - Asisten AI"
          className="fixed inset-0 z-50 flex items-end justify-end pointer-events-none"
        >
          {/* Backdrop */}
          <div
            className="absolute inset-0 bg-black/30 pointer-events-auto"
            onClick={() => setOpen(false)}
            aria-hidden="true"
          />

          {/* Panel */}
          <div
            className={cn(
              'relative pointer-events-auto',
              'w-full max-w-sm h-[600px] max-h-[90vh]',
              'flex flex-col bg-white dark:bg-gray-900 rounded-t-2xl sm:rounded-2xl shadow-2xl',
              'sm:m-4'
            )}
          >
            {/* Header */}
            <div className="flex items-center justify-between px-4 py-3 border-b border-gray-200 dark:border-gray-700">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-white text-xs font-bold">
                  R
                </div>
                <div>
                  <p className="text-sm font-semibold text-gray-900 dark:text-gray-100">RYU — Asisten AI</p>
                  {quota && (
                    <p className="text-xs text-gray-500 dark:text-gray-400">
                      Sisa kuota: {quota.remaining.toLocaleString('id-ID')} token
                    </p>
                  )}
                </div>
              </div>
              <button
                onClick={() => setOpen(false)}
                aria-label="Tutup RYU"
                className="p-2 rounded-md text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[44px] min-w-[44px] flex items-center justify-center"
              >
                <X size={18} aria-hidden="true" />
              </button>
            </div>

            {/* Chat area */}
            <div
              className="flex-1 overflow-y-auto px-4 py-3 space-y-3"
              aria-live="polite"
              aria-label="Riwayat percakapan dengan RYU"
            >
              {messages.length === 0 && greetingLoading && (
                <div className="flex justify-start">
                  <div className="bg-gray-100 dark:bg-gray-800 rounded-2xl rounded-bl-sm px-3 py-2 flex items-center gap-2">
                    <div className="flex items-center gap-1" aria-label="RYU sedang menyiapkan sapaan">
                      <div className="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce [animation-delay:-0.3s]" />
                      <div className="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce [animation-delay:-0.15s]" />
                      <div className="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce" />
                    </div>
                  </div>
                </div>
              )}
              {messages.length === 0 && !greetingLoading && (
                <div className="text-center text-sm text-gray-400 dark:text-gray-500 mt-8">
                  <p>👋 Halo! Saya RYU.</p>
                  <p className="mt-1">Tanyakan apa saja tentang kegiatan sekolah.</p>
                </div>
              )}
              {messages.map((msg, i) => (
                <div
                  key={i}
                  className={cn(
                    'flex',
                    msg.role === 'user' ? 'justify-end' : 'justify-start'
                  )}
                >
                  {msg.role === 'ryu' && (
                    <div className="w-7 h-7 rounded-full bg-indigo-600 flex items-center justify-center text-white text-xs font-bold mr-2 flex-shrink-0 self-end">
                      🤖
                    </div>
                  )}
                  <div
                    className={cn(
                      'max-w-[85%] rounded-2xl px-3 py-2 text-sm',
                      msg.role === 'user'
                        ? 'bg-indigo-600 text-white rounded-br-sm'
                        : 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-gray-100 rounded-bl-sm'
                    )}
                  >
                    {msg.role === 'ryu' ? (
                      <span
                        // RYU responses are sanitized through DOMPurify
                        dangerouslySetInnerHTML={{ __html: sanitizeHtml(msg.text) }}
                      />
                    ) : (
                      <span>{msg.text}</span>
                    )}
                  </div>
                </div>
              ))}
              {sendMutation.isPending && (
                <div className="flex justify-start">
                  <div className="bg-gray-100 dark:bg-gray-800 rounded-2xl rounded-bl-sm px-3 py-2 flex items-center gap-2">
                    <Loader2 size={14} className="animate-spin text-indigo-600" aria-hidden="true" />
                    <span className="text-sm text-gray-500 dark:text-gray-400">RYU sedang membalas…</span>
                  </div>
                </div>
              )}
              <div ref={bottomRef} />
            </div>

            {/* Input area */}
            <div className="border-t border-gray-200 dark:border-gray-700 px-3 py-3">
              <div className="flex items-end gap-2">
                <textarea
                  ref={inputRef}
                  value={input}
                  onChange={(e) => setInput(e.target.value)}
                  onKeyDown={handleKeyDown}
                  placeholder="Ketik pertanyaan Anda…"
                  rows={1}
                  disabled={sendMutation.isPending}
                  aria-label="Tulis pesan untuk RYU"
                  className={cn(
                    'flex-1 resize-none rounded-xl border border-gray-300 dark:border-gray-600',
                    'px-3 py-2 text-sm bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100',
                    'placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500',
                    'min-h-[44px] max-h-32 overflow-y-auto',
                    'disabled:opacity-50'
                  )}
                  style={{ height: 'auto' }}
                  onInput={(e) => {
                    const t = e.currentTarget
                    t.style.height = 'auto'
                    t.style.height = Math.min(t.scrollHeight, 128) + 'px'
                  }}
                />
                <button
                  onClick={handleSend}
                  disabled={!input.trim() || sendMutation.isPending}
                  aria-label="Kirim pesan ke RYU"
                  className={cn(
                    'flex-shrink-0 p-3 rounded-xl min-h-[44px] min-w-[44px] flex items-center justify-center',
                    'bg-indigo-600 text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500',
                    'disabled:opacity-40 disabled:cursor-not-allowed transition-colors'
                  )}
                >
                  {sendMutation.isPending
                    ? <Loader2 size={16} className="animate-spin" aria-hidden="true" />
                    : <Send size={16} aria-hidden="true" />
                  }
                </button>
              </div>
              <p className="text-xs text-gray-400 mt-1 text-center">
                Enter untuk kirim · Shift+Enter untuk baris baru
              </p>
            </div>
          </div>
        </div>
      )}
    </>
  )
}
