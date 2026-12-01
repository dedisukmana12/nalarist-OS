import { useEffect, useMemo, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import {
  ArrowRight, BookOpen, Building2, CheckCircle2, ChevronRight, CircleDot, Clock3,
  Command, FileBadge, Grid3X3, ImageOff, Keyboard, Layers3, LifeBuoy, MessageCircle, RefreshCw, Rocket, Send,
  Save, School, Settings2, ShieldCheck, Sparkles, UploadCloud, UserRound, Users,
} from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Select, Skeleton, Textarea } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import { useToast } from '../../components/ui/Toast'
import { availableNavigation } from '../../app/navigation'
import { featurePresetFor, terminologyFor } from '../../lib/terminology'
import { SchoolProfileSchema, type OnboardingStatus, type SchoolProfileForm, type SchoolProfile } from './types'

const emptyProfile: SchoolProfileForm = {
  kode_sekolah: '', sekolah: '', nama_aplikasi: 'NOS', jenjang_label: '', jenjang_code: '', network_preset: 'umum', naungan: '',
  npsn: '', nss: '', alamat: '', desa: '', kecamatan: '', kabupaten: '', kota: '',
  provinsi: '', kode_pos: '', telp: '', email: '', web: '', kepsek: '', nip: '',
  kota_rapor: '', tanggal_rapor: '',
}

const tabs = [
  { key: 'profile', label: 'Profil & Identitas', icon: School },
  { key: 'setup', label: 'Setup Wizard 5 Langkah', icon: Rocket },
  { key: 'shortcuts', label: 'Shortcut & Panduan', icon: Grid3X3 },
  { key: 'support', label: 'Chat Support IT Nalarist', icon: LifeBuoy },
] as const

type TabKey = typeof tabs[number]['key']

export default function SettingsHubPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [searchParams] = useSearchParams()
  const requestedTab = searchParams.get('tab')
  const tab: TabKey | null = tabs.some((item) => item.key === requestedTab) ? requestedTab as TabKey : null
  const [files, setFiles] = useState<{ logo?: File; kop?: File; stempel?: File }>({})

  const profileQuery = useQuery({
    queryKey: ['settings-profile'],
    queryFn: async () => (await apiFetch<SchoolProfile>('/settings/profile')).data,
  })
  const onboardingQuery = useQuery({
    queryKey: ['settings-onboarding'],
    queryFn: async () => (await apiFetch<OnboardingStatus>('/settings/onboarding-status')).data,
  })

  const form = useForm<SchoolProfileForm>({ resolver: zodResolver(SchoolProfileSchema), defaultValues: emptyProfile })
  useEffect(() => {
    if (!profileQuery.data) return
    const profile = profileQuery.data
    form.reset({
      kode_sekolah: profile.kode_sekolah, sekolah: profile.sekolah, nama_aplikasi: profile.nama_aplikasi,
      jenjang_label: profile.jenjang_label, jenjang_code: profile.jenjang_code, network_preset: profile.network_preset, naungan: profile.naungan, npsn: profile.npsn, nss: profile.nss,
      alamat: profile.alamat, desa: profile.desa, kecamatan: profile.kecamatan, kabupaten: profile.kabupaten,
      kota: profile.kota, provinsi: profile.provinsi, kode_pos: profile.kode_pos, telp: profile.telp,
      email: profile.email, web: profile.web, kepsek: profile.kepsek, nip: profile.nip,
      kota_rapor: profile.kota_rapor, tanggal_rapor: profile.tanggal_rapor ?? '',
    })
  }, [profileQuery.data, form])

  const saveMutation = useMutation({
    mutationFn: (values: SchoolProfileForm) => {
      const payload = new FormData()
      Object.entries(values).forEach(([key, value]) => {
        if (typeof value === 'string') payload.append(key, value)
      })
      if (files.logo) payload.append('logo', files.logo)
      if (files.kop) payload.append('kop', files.kop)
      if (files.stempel) payload.append('stempel', files.stempel)
      return apiUpload<SchoolProfile>('/settings/profile/save', payload)
    },
    onSuccess: async () => {
      toast('Profil sekolah berhasil disimpan.', 'success')
      setFiles({})
      await Promise.all([
        qc.invalidateQueries({ queryKey: ['settings-profile'] }),
        qc.invalidateQueries({ queryKey: ['settings-onboarding'] }),
        qc.invalidateQueries({ queryKey: ['bootstrap'] }),
      ])
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const shortcuts = useMemo(() => availableNavigation(boot), [boot])
  const presetPreview = featurePresetFor(form.watch('jenjang_code') || profileQuery.data?.jenjang_code || 'sd', form.watch('network_preset') || profileQuery.data?.network_preset || 'umum')
  const terminologyPreview = terminologyFor(form.watch('jenjang_code') || profileQuery.data?.jenjang_code || 'sd', form.watch('network_preset') || profileQuery.data?.network_preset || 'umum')
  const applyPreset = useMutation({
    mutationFn: () => apiFetch('/settings/feature-preset', { method: 'POST', body: { jenjang_code: form.getValues('jenjang_code'), network_preset: form.getValues('network_preset') } }),
    onSuccess: async () => { toast('Preset fitur jenjang diterapkan.', 'success'); await Promise.all([qc.invalidateQueries({ queryKey: ['bootstrap'] }), qc.invalidateQueries({ queryKey: ['settings-profile'] })]) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return (
    <div className="space-y-5">
      <ModuleHub
        title="Pengaturan Sekolah"
        description="Pusat identitas, kop surat, kesiapan operasional, dan pintasan aplikasi NOS."
        items={tabs.map((item) => ({ id: item.key, label: item.label, description: `Buka ${item.label.toLowerCase()}.`, icon: item.icon, content: null }))}
        actions={tab ? <Badge tone="info"><ShieldCheck size={12} className="mr-1" /> Admin / Kepala Sekolah</Badge> : undefined}
      />

      {tab === 'profile' && (
        profileQuery.isLoading ? <SettingsSkeleton /> : profileQuery.error || !profileQuery.data ? (
          <Card className="p-6 text-center"><div className="font-bold text-red-600">Gagal memuat profil sekolah</div><p className="mt-1 text-sm text-[var(--muted)]">{(profileQuery.error as Error | null)?.message ?? 'Data tidak tersedia.'}</p><Button className="mt-4" onClick={() => profileQuery.refetch()}>Coba Lagi</Button></Card>
        ) : (
          <form className="space-y-4" onSubmit={form.handleSubmit((values) => saveMutation.mutate(values))} noValidate>
            <Card>
              <CardHeader className="flex items-center gap-2"><Layers3 size={15} /> Profil Jenjang &amp; Preset Jaringan</CardHeader>
              <div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <Field label="Jenjang" required error={form.formState.errors.jenjang_code?.message}><Select {...form.register('jenjang_code')}>{Object.entries(profileQuery.data.jenjang_code_options).map(([code, label]) => <option key={code} value={code}>{label}</option>)}</Select></Field>
                <Field label="Preset jaringan" required error={form.formState.errors.network_preset?.message}><Select {...form.register('network_preset')}>{Object.entries(profileQuery.data.network_preset_options).map(([code, label]) => <option key={code} value={code}>{label}</option>)}</Select></Field>
                <Field label="Kategori akademik legacy" required error={form.formState.errors.jenjang_label?.message}><Select {...form.register('jenjang_label')}>{profileQuery.data.jenjang_options.map((option) => <option key={option} value={option}>{option}</option>)}</Select></Field>
              </div>
              <div className="border-t border-[var(--border)] p-4">
                <div className="flex flex-wrap items-center gap-2 text-xs"><Badge tone="info">{terminologyPreview.jenjang_label}</Badge><Badge tone="neutral">{terminologyPreview.network_label}</Badge><span className="text-[var(--muted)]">{terminologyPreview.student_organization} • {terminologyPreview.orientation} • {terminologyPreview.report_export}</span></div>
                <div className="mt-3 flex flex-wrap gap-1.5">{Object.entries(presetPreview).map(([key, enabled]) => <Badge key={key} tone={enabled ? 'success' : 'neutral'}>{key.replace(/_/g, ' ')}: {enabled ? 'aktif' : 'nonaktif'}</Badge>)}</div>
                <div className="mt-3 flex justify-end"><Button type="button" variant="outline" onClick={() => applyPreset.mutate()} disabled={applyPreset.isPending}><Sparkles size={14} /> Terapkan Preset Fitur</Button></div>
              </div>
            </Card>

            <Card>
              <CardHeader className="flex items-center gap-2"><Building2 size={15} /> Identitas Sekolah</CardHeader>
              <div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <Field label="Nama sekolah" required error={form.formState.errors.sekolah?.message} className="sm:col-span-2"><Input {...form.register('sekolah')} maxLength={50} /></Field>
                <Field label="Nama aplikasi" required error={form.formState.errors.nama_aplikasi?.message}><Input {...form.register('nama_aplikasi')} maxLength={100} /></Field>
                <Field label="Kode sekolah" error={form.formState.errors.kode_sekolah?.message}><Input {...form.register('kode_sekolah')} maxLength={10} /></Field>
                <Field label="Naungan" required error={form.formState.errors.naungan?.message}><Select {...form.register('naungan')}><option value="">Pilih naungan</option>{profileQuery.data.naungan_options.map((option) => <option key={option} value={option}>{option}</option>)}</Select></Field>
                <Field label="NPSN" error={form.formState.errors.npsn?.message}><Input {...form.register('npsn')} maxLength={10} inputMode="numeric" /></Field>
                <Field label="NSS" error={form.formState.errors.nss?.message}><Input {...form.register('nss')} maxLength={20} inputMode="numeric" /></Field>
              </div>
            </Card>

            <Card>
              <CardHeader className="flex items-center gap-2"><School size={15} /> Alamat & Kontak</CardHeader>
              <div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <Field label="Alamat lengkap" error={form.formState.errors.alamat?.message} className="sm:col-span-2 lg:col-span-3"><Textarea rows={2} {...form.register('alamat')} maxLength={2000} /></Field>
                <Field label="Desa / Kelurahan" error={form.formState.errors.desa?.message}><Input {...form.register('desa')} maxLength={100} /></Field>
                <Field label="Kecamatan" error={form.formState.errors.kecamatan?.message}><Input {...form.register('kecamatan')} maxLength={50} /></Field>
                <Field label="Kabupaten" error={form.formState.errors.kabupaten?.message}><Input {...form.register('kabupaten')} maxLength={100} /></Field>
                <Field label="Kota" error={form.formState.errors.kota?.message}><Input {...form.register('kota')} maxLength={30} /></Field>
                <Field label="Provinsi" error={form.formState.errors.provinsi?.message}><Input {...form.register('provinsi')} maxLength={100} /></Field>
                <Field label="Kode pos" error={form.formState.errors.kode_pos?.message}><Input {...form.register('kode_pos')} maxLength={5} inputMode="numeric" /></Field>
                <Field label="Telepon" error={form.formState.errors.telp?.message}><Input {...form.register('telp')} maxLength={20} inputMode="tel" /></Field>
                <Field label="Email" error={form.formState.errors.email?.message}><Input type="email" {...form.register('email')} /></Field>
                <Field label="Website" error={form.formState.errors.web?.message} className="sm:col-span-2"><Input type="url" {...form.register('web')} placeholder="https://sekolah.sch.id" /></Field>
              </div>
            </Card>

            <Card>
              <CardHeader className="flex items-center gap-2"><FileBadge size={15} /> Kepala Sekolah, Rapor & Legalisir</CardHeader>
              <div className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <Field label="Nama kepala sekolah" required error={form.formState.errors.kepsek?.message} className="sm:col-span-2"><Input {...form.register('kepsek')} maxLength={50} /></Field>
                <Field label="NIP" error={form.formState.errors.nip?.message}><Input {...form.register('nip')} maxLength={30} inputMode="numeric" /></Field>
                <Field label="Kota rapor" error={form.formState.errors.kota_rapor?.message}><Input {...form.register('kota_rapor')} maxLength={100} /></Field>
                <Field label="Tanggal rapor" error={form.formState.errors.tanggal_rapor?.message}><Input type="date" {...form.register('tanggal_rapor')} /></Field>
              </div>
              <div className="grid gap-3 border-t border-[var(--border)] p-4 lg:grid-cols-3">
                <UploadField label="Logo kiri" help="PNG/JPG/WEBP • maks. 2 MB" currentUrl={profileQuery.data.logo_url} file={files.logo} onChange={(file) => setFiles((current) => ({ ...current, logo: file }))} />
                <UploadField label="Kop surat" help="PNG/JPG/WEBP/PDF • maks. 3 MB" currentUrl={profileQuery.data.kop_url} file={files.kop} onChange={(file) => setFiles((current) => ({ ...current, kop: file }))} accept="image/png,image/jpeg,image/webp,application/pdf" />
                <UploadField label="Stempel sekolah" help="PNG/JPG/WEBP • maks. 2 MB" currentUrl={profileQuery.data.stempel_url} file={files.stempel} onChange={(file) => setFiles((current) => ({ ...current, stempel: file }))} />
              </div>
            </Card>

            {saveMutation.isError && <div role="alert" className="rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-300">{(saveMutation.error as Error).message}</div>}
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-[var(--surface)] p-3">
              <p className="text-[11px] text-[var(--muted)]">Perubahan identitas langsung digunakan pada kop surat, rapor, dan portal publik.</p>
              <Button type="submit" disabled={saveMutation.isPending}><Save size={14} />{saveMutation.isPending ? 'Menyimpan…' : 'Simpan Profil'}</Button>
            </div>
          </form>
        )
      )}

      {tab === 'setup' && (
        onboardingQuery.isLoading ? <SettingsSkeleton /> : onboardingQuery.error || !onboardingQuery.data ? (
          <Card className="p-6 text-center"><div className="font-bold text-red-600">Gagal memuat status setup</div><Button className="mt-4" onClick={() => onboardingQuery.refetch()}>Coba Lagi</Button></Card>
        ) : <SetupWizard status={onboardingQuery.data} onRefresh={() => onboardingQuery.refetch()} refreshing={onboardingQuery.isFetching} />
      )}

      {tab === 'shortcuts' && <ShortcutsGuide boot={boot} items={shortcuts} />}

      {tab === 'support' && <SupportChatPanel requesterName={boot.user.nama} />}
    </div>
  )
}

interface TenantHelpdeskTicket { id: number; subject: string; status: string; level: number; sla_minutes: number; created_at: string }
interface HelpdeskMessage { id: number; ticket_id: number; sender_type: 'school' | 'support'; sender_name: string; message: string; created_at: string }

function SupportChatPanel({ requesterName }: { requesterName: string }) {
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
    <div className="grid gap-4 xl:grid-cols-[320px_minmax(0,1fr)_340px]">
      <Card className="p-4">
        <CardHeader className="flex items-center gap-2"><LifeBuoy size={16} /> Percakapan Support IT</CardHeader>
        <p className="mt-1 text-xs text-[var(--muted)]">Sekolah dan akun {requesterName} otomatis dicatat pada tiket. Percakapan hanya menampilkan tiket tenant ini.</p>
        {tickets.error && <p role="alert" className="mt-3 text-xs text-red-600">{(tickets.error as Error).message}</p>}
        <div className="mt-3 max-h-[28rem] space-y-2 overflow-y-auto">
          {(tickets.data ?? []).map((ticket) => (
            <button type="button" key={ticket.id} onClick={() => setSelectedTicketId(ticket.id)} className={`w-full rounded-xl border p-3 text-left ${selectedTicketId === ticket.id ? 'border-teal-500 bg-teal-500/10' : 'border-[var(--border)] hover:bg-black/[0.03] dark:hover:bg-white/[0.04]'}`}>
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
            return <div key={item.id} className={`flex ${fromSupport ? 'justify-start' : 'justify-end'}`}>
              <div className={`max-w-[85%] rounded-2xl px-3 py-2 text-xs ${fromSupport ? 'bg-[var(--surface)]' : 'bg-teal-600 text-white'}`}>
                <div className={`mb-1 text-[10px] font-bold ${fromSupport ? 'text-teal-700 dark:text-teal-300' : 'text-white/75'}`}>{item.sender_name} • {formatChatTime(item.created_at)}</div>
                <p className="whitespace-pre-wrap">{item.message}</p>
              </div>
            </div>
          })}
          {selectedTicketId && !messages.isLoading && (messages.data ?? []).length === 0 && <p className="text-center text-xs text-[var(--muted)]">Belum ada pesan.</p>}
          {!selectedTicketId && <p className="text-center text-xs text-[var(--muted)]">Pilih tiket atau buat percakapan baru.</p>}
        </div>
        <div className="mt-3 flex gap-2">
          <Input value={reply} onChange={(event) => setReply(event.target.value)} maxLength={8000} disabled={!selectedTicketId} placeholder="Tulis balasan ke Support…" onKeyDown={(event) => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); if (reply.trim() && !sendReply.isPending) sendReply.mutate() } }} />
          <Button aria-label="Kirim balasan" disabled={!selectedTicketId || !reply.trim() || sendReply.isPending} onClick={() => sendReply.mutate()}><Send size={14} /></Button>
        </div>
      </Card>

      <Card className="p-4">
        <CardHeader>Buat Tiket Baru</CardHeader>
        <div className="mt-3 space-y-3">
          <Field label="Prioritas SLA">
            <Select value={level} onChange={(event) => setLevel(event.target.value)}>
              <option value="1">Level 1 — Maks. 1 jam</option>
              <option value="2">Level 2 — Maks. 4 jam</option>
              <option value="3">Level 3 — Maks. 15 menit (kritis)</option>
            </Select>
          </Field>
          <Field label="Subjek kendala" required><Input value={subject} onChange={(event) => setSubject(event.target.value)} maxLength={255} placeholder="Contoh: Gagal menyimpan jadwal" /></Field>
          <Field label="Deskripsi"><Textarea rows={5} value={description} onChange={(event) => setDescription(event.target.value)} maxLength={8000} placeholder="Tuliskan langkah dan pesan error." /></Field>
          {createTicket.error && <p role="alert" className="text-xs text-red-600">{(createTicket.error as Error).message}</p>}
          <Button className="w-full" disabled={!subject.trim() || createTicket.isPending} onClick={() => createTicket.mutate()}><LifeBuoy size={14} />{createTicket.isPending ? 'Mengirim…' : 'Kirim Tiket Support IT'}</Button>
        </div>
      </Card>
    </div>
  )
}

function formatChatTime(value: string): string {
  const date = new Date(value.replace(' ', 'T'))
  return Number.isNaN(date.getTime()) ? value : date.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
}

function Field({ label, required, error, className, children }: { label: string; required?: boolean; error?: string; className?: string; children: React.ReactNode }) {
  return <label className={`block ${className ?? ''}`}><span className="mb-1 block text-xs font-semibold">{label}{required && <span className="ml-0.5 text-red-500">*</span>}</span>{children}{error && <span className="mt-1 block text-[11px] text-red-600">{error}</span>}</label>
}

function UploadField({ label, help, currentUrl, file, onChange, accept = 'image/png,image/jpeg,image/webp' }: {
  label: string; help: string; currentUrl: string | null; file?: File; onChange: (file: File | undefined) => void; accept?: string
}) {
  const objectUrl = useMemo(() => file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null, [file])
  useEffect(() => () => { if (objectUrl) URL.revokeObjectURL(objectUrl) }, [objectUrl])
  const previewUrl = objectUrl ?? currentUrl
  const currentIsPdf = !file && Boolean(currentUrl?.toLowerCase().includes('.pdf'))
  const fileIsPdf = file?.type === 'application/pdf'
  return (
    <div className="rounded-xl border border-dashed border-[var(--border)] p-3">
      <div className="mb-2 flex items-center justify-between gap-2"><div><div className="text-xs font-bold">{label}</div><div className="text-[10px] text-[var(--muted)]">{help}</div></div><UploadCloud size={16} className="text-teal-600" /></div>
      <div className="mb-2 flex h-24 items-center justify-center overflow-hidden rounded-lg bg-black/[0.03] px-2 text-center dark:bg-white/[0.04]">
        {previewUrl && !currentIsPdf && !fileIsPdf ? <img src={previewUrl} alt={`Pratinjau ${label}`} className="h-full max-w-full object-contain" /> : file ? <span className="truncate text-[11px] text-[var(--muted)]">{file.name}</span> : currentUrl ? <a href={currentUrl} target="_blank" rel="noreferrer" className="text-xs font-semibold text-teal-700 underline dark:text-teal-300">Lihat berkas saat ini</a> : <ImageOff size={22} className="text-[var(--muted)]" />}
      </div>
      <input aria-label={`Unggah ${label}`} type="file" accept={accept} className="block w-full text-[11px] text-[var(--muted)] file:mr-2 file:rounded-md file:border-0 file:bg-teal-500/10 file:px-2 file:py-1.5 file:text-[11px] file:font-bold file:text-teal-700 dark:file:text-teal-300" onChange={(event) => onChange(event.target.files?.[0])} />
      {file && <button type="button" onClick={() => onChange(undefined)} className="mt-1 cursor-pointer text-[10px] text-red-600">Batalkan pemilihan</button>}
    </div>
  )
}

function SetupWizard({ status, onRefresh, refreshing }: { status: OnboardingStatus; onRefresh: () => void; refreshing: boolean }) {
  return (
    <div className="space-y-4">
      <Card className="bg-gradient-to-br from-teal-500/10 to-emerald-500/5 p-4">
        <div className="flex flex-wrap items-center gap-3">
          <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-nos text-white"><Rocket size={23} /></div>
          <div className="min-w-0 flex-1"><div className="text-sm font-extrabold">{status.is_complete ? 'Setup sekolah selesai' : 'Setup Wizard 5 Langkah'}</div><div className="mt-0.5 text-xs text-[var(--muted)]">{status.is_complete ? 'NOS siap digunakan untuk operasional, evaluasi, dan layanan digital sekolah.' : 'Selesaikan lima fondasi berikut. Status dihitung otomatis dari data sekolah nyata.'}</div></div>
          <div className="text-right"><div className="text-2xl font-extrabold text-teal-700 dark:text-teal-300">{status.percent}%</div><div className="text-[10px] text-[var(--muted)]">{status.completed} dari {status.total} langkah</div></div>
          <Button variant="outline" size="sm" onClick={onRefresh} disabled={refreshing}><RefreshCw size={13} className={refreshing ? 'animate-spin' : ''} /> Muat Ulang</Button>
        </div>
        <div className="mt-3 h-2 overflow-hidden rounded-full bg-black/10 dark:bg-white/10"><div className="h-full rounded-full bg-teal-nos transition-all" style={{ width: `${status.percent}%` }} /></div>
      </Card>

      <div className="grid gap-3 lg:grid-cols-2">
        {status.steps.map((step, index) => (
          <Card key={step.key} className={step.completed ? 'border-emerald-500/30' : ''}>
            <div className="flex gap-3 p-4">
              <div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-extrabold ${step.completed ? 'bg-emerald-500 text-white' : 'bg-teal-500/10 text-teal-700 dark:text-teal-300'}`}>{step.completed ? <CheckCircle2 size={18} /> : index + 1}</div>
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2"><h3 className="text-sm font-extrabold">{step.title}</h3><Badge tone={step.completed ? 'success' : 'warning'}>{step.completed ? 'Selesai' : 'Perlu Tindakan'}</Badge></div>
                <p className="mt-1 text-xs text-[var(--muted)]">{step.description}</p>
                <Link to={`/app${step.action_path}`} className="mt-3 inline-flex items-center gap-1 text-xs font-bold text-teal-700 hover:underline dark:text-teal-300">{step.action_label}<ArrowRight size={13} /></Link>
              </div>
            </div>
          </Card>
        ))}
      </div>

      <Card>
        <CardHeader className="flex items-center gap-2"><Layers3 size={15} /> Ringkasan Data Pembentuk Status</CardHeader>
        <div className="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-6">
          {[
            ['Mapel', status.counts.mapel], ['Guru', status.counts.guru], ['Kelas', status.counts.kelas],
            ['Siswa', status.counts.siswa], ['Config Presensi', status.counts.presensi_config], ['Pos Tarif Aktif', status.counts.pos_tarif],
          ].map(([label, value]) => <div key={String(label)} className="rounded-xl bg-black/[0.025] p-3 dark:bg-white/[0.03]"><div className="text-[10px] font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-xl font-extrabold">{value}</div></div>)}
        </div>
      </Card>
    </div>
  )
}

function ShortcutsGuide({ boot, items }: { boot: BootstrapData; items: ReturnType<typeof availableNavigation> }) {
  const guide = [
    { icon: Command, title: 'Ctrl+K', text: 'Buka quick search dari halaman mana pun, ketik nama modul, lalu tekan Enter.' },
    { icon: Grid3X3, title: 'App Launcher', text: 'Klik ikon sembilan titik di kanan atas untuk melihat semua aplikasi yang sesuai role.' },
    { icon: Keyboard, title: 'Navigasi Keyboard', text: 'Gunakan ↑/↓ untuk memilih hasil, Enter untuk membuka, dan Esc untuk menutup.' },
    { icon: Settings2, title: 'Pipeline 5 Tahap', text: 'Sidebar mengelompokkan menu dari persiapan data hingga pimpinan dan pengaturan.' },
  ]
  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex items-center gap-2"><Grid3X3 size={15} /> Shortcut Modul — {boot.user.nama}</CardHeader>
        <div className="grid gap-2 p-4 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((item) => { const Icon = item.icon; return <Link key={`${item.groupKey}-${item.path}`} to={item.path} className="group flex items-center gap-3 rounded-xl border border-[var(--border)] p-3 transition hover:border-teal-500/40 hover:bg-teal-500/5"><span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-500/10 text-teal-700 dark:text-teal-300"><Icon size={17} /></span><span className="min-w-0 flex-1"><span className="block truncate text-xs font-bold">{item.label}</span><span className="block truncate text-[10px] text-[var(--muted)]">{item.groupLabel}</span></span><ChevronRight size={14} className="text-[var(--muted)] transition group-hover:translate-x-0.5" /></Link> })}
        </div>
      </Card>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <CardHeader className="flex items-center gap-2"><Clock3 size={15} /> Panduan 2 Menit</CardHeader>
          <div className="space-y-3 p-4">
            {[
              ['00:00 — 00:30', 'Kenali pipeline', 'Buka kelima grup sidebar. Grup aktif otomatis terbuka sesuai halaman yang Anda kunjungi.'],
              ['00:30 — 01:00', 'Temukan modul', 'Tekan Ctrl+K dan cari “presensi”, “rapor”, atau kata kunci fitur. Pilih dengan Enter.'],
              ['01:00 — 01:30', 'Gunakan launcher', 'Klik ikon sembilan titik untuk berpindah aplikasi tanpa kembali ke sidebar.'],
              ['01:30 — 02:00', 'Selesaikan setup', 'Buka Setup Wizard dan tindak lanjuti langkah yang belum selesai sesuai prioritas.'],
            ].map(([time, title, text]) => <div key={time} className="flex gap-3"><span className="w-24 shrink-0 text-[10px] font-bold text-teal-700 dark:text-teal-300">{time}</span><div><div className="text-xs font-bold">{title}</div><p className="mt-0.5 text-[11px] text-[var(--muted)]">{text}</p></div></div>)}
          </div>
        </Card>

        <Card>
          <CardHeader className="flex items-center gap-2"><BookOpen size={15} /> Tips Harian</CardHeader>
          <div className="space-y-3 p-4 text-xs text-[var(--muted)]">
            <div className="flex gap-2"><CircleDot size={14} className="mt-0.5 shrink-0 text-teal-600" /><span>Gunakan quick search untuk pekerjaan lintas modul; hasil hanya menampilkan menu yang Anda miliki izinnya.</span></div>
            <div className="flex gap-2"><Users size={14} className="mt-0.5 shrink-0 text-teal-600" /><span>Role Admin dan Kepala Sekolah dapat membuka Pengaturan Sekolah dan memantau kelengkapan setup.</span></div>
            <div className="flex gap-2"><Sparkles size={14} className="mt-0.5 shrink-0 text-teal-600" /><span>NOS AI Studio memakai NOS AI Engine. Provider BYOK dapat dipilih melalui tab Pengaturan AI di Studio.</span></div>
            <div className="flex gap-2"><UserRound size={14} className="mt-0.5 shrink-0 text-teal-600" /><span>Identitas sekolah yang diperbarui otomatis menjadi dasar kop surat, rapor, dan portal publik.</span></div>
          </div>
        </Card>
      </div>
    </div>
  )
}

function SettingsSkeleton() {
  return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /><Skeleton className="h-64" /></div>
}
