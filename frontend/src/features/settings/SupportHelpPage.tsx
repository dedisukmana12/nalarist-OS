import { useEffect, useMemo, useState } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import {
  BookOpen, ChevronRight, Command, Copy, Grid3X3, HelpCircle, Keyboard,
  LifeBuoy, MessageCircle, Send, ShieldCheck,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { availableNavigation } from '../../app/navigation'
import { Badge, Button, Card, CardHeader, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

export interface TenantHelpdeskTicket {
  id: number
  subject: string
  status: string
  level: number
  sla_minutes: number
  created_at: string
}

export interface HelpdeskMessage {
  id: number
  ticket_id: number
  sender_type: 'school' | 'support'
  sender_name: string
  message: string
  created_at: string
}

function formatChatTime(value: string): string {
  const date = new Date(value.replace(' ', 'T'))
  return Number.isNaN(date.getTime()) ? value : date.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
}

export function SupportChatPanel({
  requesterName,
  canManage = true,
}: {
  requesterName: string
  canManage?: boolean
}) {
  const { toast } = useToast()
  const [selectedTicketId, setSelectedTicketId] = useState<number | null>(null)
  const [subject, setSubject] = useState('')
  const [description, setDescription] = useState('')
  const [level, setLevel] = useState('1')
  const [reply, setReply] = useState('')

  const tickets = useQuery({
    queryKey: ['settings-support-tickets'],
    queryFn: async () => (await apiFetch<{ items: TenantHelpdeskTicket[] }>('/settings/support-tickets')).data.items,
    refetchInterval: 8000,
  })

  useEffect(() => {
    if (tickets.isFetching) return
    if (!selectedTicketId && tickets.data?.length) setSelectedTicketId(tickets.data[0].id)
    if (selectedTicketId && tickets.data && !tickets.data.some((ticket) => ticket.id === selectedTicketId)) {
      setSelectedTicketId(tickets.data[0]?.id ?? null)
    }
  }, [selectedTicketId, tickets.data, tickets.isFetching])

  const messages = useQuery({
    queryKey: ['settings-support-messages', selectedTicketId],
    queryFn: async () => (await apiFetch<{ items: HelpdeskMessage[] }>(`/settings/support/messages?ticket_id=${selectedTicketId}`)).data.items,
    enabled: selectedTicketId !== null,
    refetchInterval: selectedTicketId !== null ? 4000 : false,
  })

  const createTicket = useMutation({
    mutationFn: () => apiFetch<{ id: number; sla_minutes: number }>('/settings/support-ticket', {
      method: 'POST',
      body: { subject, description, level: Number(level) },
    }),
    onSuccess: async (response) => {
      setSubject('')
      setDescription('')
      toast(`Tiket #${response.data.id} terkirim. Target SLA ${response.data.sla_minutes} menit.`, 'success')
      await tickets.refetch()
      setSelectedTicketId(response.data.id)
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const sendReply = useMutation({
    mutationFn: () => apiFetch('/settings/support/message', {
      method: 'POST',
      body: { ticket_id: selectedTicketId, message: reply },
    }),
    onSuccess: async () => {
      setReply('')
      await messages.refetch()
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const activeTicket = tickets.data?.find((ticket) => ticket.id === selectedTicketId)

  return (
    <div className={`grid gap-4 ${canManage ? 'xl:grid-cols-[320px_minmax(0,1fr)_340px]' : 'xl:grid-cols-[320px_minmax(0,1fr)]'}`}>
      <Card className="p-4">
        <CardHeader className="flex items-center gap-2"><LifeBuoy size={16} /> Percakapan Support IT</CardHeader>
        <p className="mt-1 text-xs text-[var(--muted)]">Sekolah dan akun {requesterName} otomatis dicatat pada tiket. Percakapan hanya menampilkan tiket tenant ini.</p>
        {tickets.error && <p role="alert" className="mt-3 text-xs text-red-600">{(tickets.error as Error).message}</p>}
        <div className="mt-3 max-h-[28rem] space-y-2 overflow-y-auto">
          {(tickets.data ?? []).map((ticket) => (
            <button type="button" key={ticket.id} onClick={() => setSelectedTicketId(ticket.id)} className={`w-full cursor-pointer rounded-xl border p-3 text-left ${selectedTicketId === ticket.id ? 'border-teal-500 bg-teal-500/10' : 'border-[var(--border)] hover:bg-black/[0.03] dark:hover:bg-white/[0.04]'}`}>
              <span className="block text-xs font-bold">{ticket.subject}</span>
              <span className="mt-1 block text-[10px] text-[var(--muted)]">Level {ticket.level} • {ticket.status.replace('_', ' ')}</span>
            </button>
          ))}
          {!tickets.isLoading && (tickets.data ?? []).length === 0 && <p className="py-4 text-center text-xs text-[var(--muted)]">Belum ada tiket. Mulai percakapan baru.</p>}
        </div>
      </Card>

      <Card className="flex min-h-[32rem] flex-col p-4">
        <CardHeader className="flex items-center gap-2"><MessageCircle size={16} />{activeTicket?.subject ?? 'Pilih percakapan'}</CardHeader>
        {activeTicket && <div className="text-[10px] text-[var(--muted)]">SLA Level {activeTicket.level} • {activeTicket.sla_minutes} menit • {activeTicket.status.replace('_', ' ')}</div>}
        {messages.error && <p role="alert" className="mt-2 text-xs text-red-600">{(messages.error as Error).message}</p>}
        <div className="mt-3 flex-1 space-y-2 overflow-y-auto rounded-xl bg-black/[0.025] p-3 dark:bg-white/[0.03]">
          {(messages.data ?? []).map((item) => {
            const fromSupport = item.sender_type === 'support'
            return (
              <div key={item.id} className={`flex ${fromSupport ? 'justify-start' : 'justify-end'}`}>
                <div className={`max-w-[85%] rounded-2xl px-3 py-2 text-xs ${fromSupport ? 'bg-[var(--surface)]' : 'bg-teal-600 text-white'}`}>
                  <div className={`mb-1 text-[10px] font-bold ${fromSupport ? 'text-teal-700 dark:text-teal-300' : 'text-white/75'}`}>{item.sender_name} • {formatChatTime(item.created_at)}</div>
                  <p className="whitespace-pre-wrap">{item.message}</p>
                </div>
              </div>
            )
          })}
          {selectedTicketId && !messages.isLoading && (messages.data ?? []).length === 0 && <p className="text-center text-xs text-[var(--muted)]">Belum ada pesan.</p>}
          {!selectedTicketId && <p className="text-center text-xs text-[var(--muted)]">Pilih tiket atau buat percakapan baru.</p>}
        </div>
        {canManage && (
          <div className="mt-3 flex gap-2">
            <Input value={reply} onChange={(event) => setReply(event.target.value)} maxLength={8000} disabled={!selectedTicketId} placeholder="Tulis balasan ke Support…" onKeyDown={(event) => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); if (reply.trim() && !sendReply.isPending) sendReply.mutate() } }} />
            <Button aria-label="Kirim balasan" disabled={!selectedTicketId || !reply.trim() || sendReply.isPending} onClick={() => sendReply.mutate()}><Send size={14} /></Button>
          </div>
        )}
      </Card>

      {canManage && (
        <Card className="p-4">
          <CardHeader>Buat Tiket Baru</CardHeader>
          <div className="mt-3 space-y-3">
            <label className="block">
              <span className="mb-1 block text-xs font-semibold">Prioritas SLA</span>
              <Select value={level} onChange={(event) => setLevel(event.target.value)}>
                <option value="1">Level 1 — Maks. 1 jam</option>
                <option value="2">Level 2 — Maks. 4 jam</option>
                <option value="3">Level 3 — Maks. 15 menit (kritis)</option>
              </Select>
            </label>
            <label className="block">
              <span className="mb-1 block text-xs font-semibold">Subjek kendala<span className="ml-0.5 text-red-500">*</span></span>
              <Input value={subject} onChange={(event) => setSubject(event.target.value)} maxLength={255} placeholder="Contoh: Gagal menyimpan jadwal" />
            </label>
            <label className="block">
              <span className="mb-1 block text-xs font-semibold">Deskripsi</span>
              <Textarea rows={5} value={description} onChange={(event) => setDescription(event.target.value)} maxLength={8000} placeholder="Tuliskan langkah dan pesan error." />
            </label>
            {createTicket.error && <p role="alert" className="text-xs text-red-600">{(createTicket.error as Error).message}</p>}
            <Button className="w-full" disabled={!subject.trim() || createTicket.isPending} onClick={() => createTicket.mutate()}><LifeBuoy size={14} />{createTicket.isPending ? 'Mengirim…' : 'Kirim Tiket Support IT'}</Button>
          </div>
        </Card>
      )}
    </div>
  )
}

export default function SupportHelpPage({ boot }: { boot: BootstrapData }) {
  const { toast } = useToast()
  const shortcuts = useMemo(() => availableNavigation(boot), [boot])
  const canViewSupportTickets = Boolean(boot.user.permissions.settings?.view)
  const canManageSupportTickets = Boolean(boot.user.permissions.settings?.manage)

  const copyDiagnostic = async () => {
    const diagnostic = [
      `Sekolah: ${boot.school.nama}`,
      `Pengguna: ${boot.user.nama} (${boot.user.role})`,
      `Periode: ${boot.period?.tahun ?? '-'} (${boot.period?.semester ?? '-'})`,
      `Halaman: ${window.location.href}`,
      `Waktu: ${new Date().toISOString()}`,
    ].join('\n')
    try {
      await navigator.clipboard.writeText(diagnostic)
      toast('Ringkasan diagnostik disalin ke clipboard.', 'success')
    } catch {
      toast('Gagal menyalin ke clipboard.', 'error')
    }
  }

  return (
    <div className="space-y-5">
      <header className="flex flex-col gap-3 border-b border-[var(--border)] pb-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <div className="inline-flex items-center gap-1.5 text-xs font-bold text-teal-700 dark:text-teal-300">
            <LifeBuoy size={14} /> Pusat Bantuan Staf &amp; Pendidik
          </div>
          <h1 className="mt-1 text-2xl font-black tracking-tight text-[var(--text)]">Bantuan &amp; Support IT</h1>
          <p className="mt-1 text-sm text-[var(--muted)]">
            Panduan navigasi cepat, daftar modul sesuai peran Anda, dan saluran eskalasi kendala operasional di {boot.school.nama}.
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Badge tone="info"><ShieldCheck size={12} className="mr-1" /> {boot.user.nama} • {boot.user.role}</Badge>
          <Button size="sm" variant="outline" onClick={copyDiagnostic}>
            <Copy size={13} /> Salin Info Diagnostik
          </Button>
        </div>
      </header>

      <div className="grid gap-4 sm:grid-cols-3">
        <Card className="p-4">
          <div className="flex items-center gap-2 text-sm font-bold"><Command size={15} className="text-teal-600" /> Pencarian Cepat (Ctrl+K)</div>
          <p className="mt-1.5 text-xs leading-relaxed text-[var(--muted)]">
            Tekan <kbd className="rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px]">Ctrl+K</kbd> dari halaman mana pun untuk membuka modul, fitur, atau halaman sesuai hak akses Anda.
          </p>
        </Card>
        <Card className="p-4">
          <div className="flex items-center gap-2 text-sm font-bold"><Grid3X3 size={15} className="text-teal-600" /> App Launcher 9-Titik</div>
          <p className="mt-1.5 text-xs leading-relaxed text-[var(--muted)]">
            Klik ikon kotak 9-titik di kanan atas untuk berpindah antar modul dan menyematkan modul yang paling sering Anda gunakan.
          </p>
        </Card>
        <Card className="p-4">
          <div className="flex items-center gap-2 text-sm font-bold"><Keyboard size={15} className="text-teal-600" /> Navigasi Keyboard</div>
          <p className="mt-1.5 text-xs leading-relaxed text-[var(--muted)]">
            Gunakan tombol panah <kbd className="rounded border border-[var(--border)] px-1 text-[10px]">↑</kbd>/<kbd className="rounded border border-[var(--border)] px-1 text-[10px]">↓</kbd> dan <kbd className="rounded border border-[var(--border)] px-1 text-[10px]">Enter</kbd> di pencarian cepat, serta <kbd className="rounded border border-[var(--border)] px-1 text-[10px]">Esc</kbd> untuk menutup dialog.
          </p>
        </Card>
      </div>

      <Card>
        <CardHeader className="flex items-center gap-2"><Grid3X3 size={15} /> Modul yang Tersedia untuk Anda ({shortcuts.length})</CardHeader>
        <div className="grid gap-2 p-4 sm:grid-cols-2 lg:grid-cols-3">
          {shortcuts.map((item) => {
            const Icon = item.icon
            return (
              <Link
                key={`${item.groupKey}-${item.path}`}
                to={item.path}
                className="group flex items-center gap-3 rounded-xl border border-[var(--border)] p-3 transition hover:border-teal-500/40 hover:bg-teal-500/5"
              >
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-500/10 text-teal-700 dark:text-teal-300">
                  <Icon size={17} />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-xs font-bold">{item.label}</span>
                  <span className="block truncate text-[10px] text-[var(--muted)]">{item.groupLabel}</span>
                </span>
                <ChevronRight size={14} className="text-[var(--muted)] transition group-hover:translate-x-0.5" />
              </Link>
            )
          })}
        </div>
      </Card>

      <Card>
        <CardHeader className="flex items-center gap-2"><BookOpen size={15} /> Panduan Operasional &amp; FAQ Singkat</CardHeader>
        <div className="grid gap-3 p-4 md:grid-cols-2">
          <div className="rounded-xl border border-[var(--border)] p-3 text-xs">
            <div className="flex items-center gap-1.5 font-bold text-[var(--text)]"><HelpCircle size={14} className="text-teal-600" /> Jadwal, Presensi &amp; Jurnal KBM</div>
            <p className="mt-1 text-[var(--muted)]">Pastikan tahun pelajaran dan semester aktif sudah dipilih oleh Admin. Guru dapat membuka presensi harian langsung dari halaman beranda atau menu Presensi &amp; Radar KBM.</p>
          </div>
          <div className="rounded-xl border border-[var(--border)] p-3 text-xs">
            <div className="flex items-center gap-1.5 font-bold text-[var(--text)]"><HelpCircle size={14} className="text-teal-600" /> Perangkat Ajar, CBT &amp; Rapor</div>
            <p className="mt-1 text-[var(--muted)]">Tautkan Tujuan Pembelajaran (TP) pada Bank Soal CBT agar hasil rekap ujian otomatis terhubung ke Rapor Merdeka dan daftar remedial.</p>
          </div>
          <div className="rounded-xl border border-[var(--border)] p-3 text-xs">
            <div className="flex items-center gap-1.5 font-bold text-[var(--text)]"><HelpCircle size={14} className="text-teal-600" /> Akses Menu &amp; Wewenang</div>
            <p className="mt-1 text-[var(--muted)]">Daftar menu disesuaikan otomatis dengan SK Tugas dan role akun Anda. Hubungi Admin Sekolah jika memerlukan penyesuaian penugasan mapel atau kelas.</p>
          </div>
          <div className="rounded-xl border border-[var(--border)] p-3 text-xs">
            <div className="flex items-center gap-1.5 font-bold text-[var(--text)]"><HelpCircle size={14} className="text-teal-600" /> Keamanan Akun</div>
            <p className="mt-1 text-[var(--muted)]">Jangan membagikan kredensial akun atau token ujian. Gunakan tombol keluar setelah selesai memakai perangkat bersama di ruang guru atau laboratorium.</p>
          </div>
        </div>
      </Card>

      {canViewSupportTickets ? (
        <SupportChatPanel requesterName={boot.user.nama} canManage={canManageSupportTickets} />
      ) : (
        <Card className="p-5">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="space-y-1">
              <div className="flex items-center gap-2 text-sm font-bold text-[var(--text)]">
                <LifeBuoy size={16} className="text-teal-600" /> Eskalasi Kendala Teknis ke Admin IT Sekolah
              </div>
              <p className="text-xs leading-relaxed text-[var(--muted)]">
                Tiket Support IT tingkat lembaga dikelola oleh Admin / Operator Sekolah ({boot.school.nama}). Jika Anda mengalami kendala akses, jadwal, atau error aplikasi, salin ringkasan diagnostik berikut lalu kirimkan beserta tangkapan layar ke Admin IT sekolah Anda.
              </p>
            </div>
            <Button variant="outline" size="sm" onClick={copyDiagnostic} className="shrink-0">
              <Copy size={13} /> Salin Info Diagnostik
            </Button>
          </div>
        </Card>
      )}
    </div>
  )
}
