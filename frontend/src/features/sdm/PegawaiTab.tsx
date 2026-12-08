import { useEffect, useMemo, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, BriefcaseBusiness, KeyRound, Pencil, Plus, Search, Trash2, Upload, UserCheck, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, FormActions, FormField, invalidateMaster, useMasterList } from '../master/MasterShared'
import SmartImportPanel from '../master/SmartImportPanel'
import { positionLabels, type GuruDetail, type JabatanRow } from '../master/types'
import { SdmError, selectClass } from './SdmShared'
import type { JtmCompliance, Pegawai } from './types'

const Schema = z.object({
  nama_lengkap: z.string().trim().min(2, 'Nama minimal 2 karakter'),
  jenis_ptk: z.enum(['guru', 'tendik']),
  kode_guru: z.string().trim().max(6),
  username: z.string().trim().max(50),
  nip: z.string().trim(),
  nuptk_pegid: z.string().trim(),
  jabatan: z.string().trim(),
  unit_kerja: z.string().trim(),
  status_kepegawaian: z.string(),
  pangkat_golongan: z.string().trim(),
  pendidikan_terakhir: z.string().trim(),
  sertifikasi: z.enum(['sudah', 'belum']),
  tmt_kerja: z.string(),
  no_hp: z.string().trim(),
  email: z.union([z.string().email('Email tidak valid'), z.literal('')]),
  status_aktif: z.number(),
  tugas_tambahan_jtm: z.number().int().min(0).max(24).optional(),
  beban_jtm_manual: z.union([z.number().int().min(0).max(60), z.nan(), z.null()]).optional(),
  auto_create_account: z.boolean().optional(),
})
type Form = z.infer<typeof Schema>
const defaults: Form = {
  nama_lengkap: '', jenis_ptk: 'guru', kode_guru: '', username: '', nip: '', nuptk_pegid: '',
  jabatan: '', unit_kerja: '', status_kepegawaian: 'GTY', pangkat_golongan: '', pendidikan_terakhir: 'S1',
  sertifikasi: 'belum', tmt_kerja: '', no_hp: '', email: '', status_aktif: 1,
  tugas_tambahan_jtm: 0, beban_jtm_manual: null, auto_create_account: true,
}

interface GeneratedCredential { username: string; password: string; nama: string }
interface SavePegawaiResp {
  id: number
  id_guru: number | null
  account?: { ok: boolean; username?: string; temporary_password?: string; nama?: string; error?: string }
}

export default function PegawaiTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const [jenisFilter, setJenisFilter] = useState<'' | 'guru' | 'tendik'>('')
  const [open, setOpen] = useState(false)
  const [importOpen, setImportOpen] = useState(false)
  const [editing, setEditing] = useState<Pegawai | null>(null)
  const [assignmentsFor, setAssignmentsFor] = useState<Pegawai | null>(null)
  const [deleting, setDeleting] = useState<Pegawai | null>(null)
  const [credential, setCredential] = useState<GeneratedCredential | null>(null)

  const query = useQuery({ queryKey: ['sdm-pegawai'], queryFn: async () => (await apiFetch<{ items: Pegawai[] }>('/sdm/pegawai')).data.items })
  const jtmQuery = useQuery({ queryKey: ['sdm-jtm'], queryFn: async () => (await apiFetch<JtmCompliance>('/sdm/jtm')).data })

  const remove = useMutation({
    mutationFn: (row: Pegawai) => apiFetch('/sdm/pegawai/delete', { method: 'POST', body: { id: row.id } }),
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['sdm-pegawai'] })
      qc.invalidateQueries({ queryKey: ['sdm-jtm'] })
      invalidateMaster(qc)
      setDeleting(null)
      toast(response.message, 'success')
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase()
    return (query.data ?? []).filter((row) => {
      if (jenisFilter && row.jenis_ptk !== jenisFilter) return false
      if (!q) return true
      return [row.nama_lengkap, row.nip, row.nuptk_pegid, row.username, row.kode_guru, row.jabatan, row.email]
        .some((v) => String(v ?? '').toLowerCase().includes(q))
    })
  }, [query.data, search, jenisFilter])

  const jtm = jtmQuery.data
  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span className="flex items-center gap-2 font-bold"><Users size={16} /> Direktori GTK (Guru &amp; Tendik)</span>
            <p className="text-xs font-normal text-[var(--muted)]">Satu pintu identitas, akun login, tugas akademik, dan kepegawaian SDM.</p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" onClick={() => setImportOpen(true)}><Upload size={13} /> Import Dapodik / EMIS</Button>
            <Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}><Plus size={13} /> Tambah GTK</Button>
          </div>
        </CardHeader>
        <SdmError error={query.error} />
        <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] px-4 py-3">
          <div className="relative min-w-56 flex-1">
            <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari nama, NIP, NUPTK, username..." />
          </div>
          <select value={jenisFilter} onChange={(e) => setJenisFilter(e.target.value as '' | 'guru' | 'tendik')} className={selectClass}>
            <option value="">Semua GTK</option>
            <option value="guru">Guru</option>
            <option value="tendik">Tendik</option>
          </select>
        </div>
        {jtm && jtm.kurang_sertifikasi > 0 && (
          <div className="mx-4 mt-3 flex items-start gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
            <AlertTriangle size={16} className="mt-0.5 shrink-0" />
            <div><strong>Peringatan Dini 24 JTM (Permendikdasmen 4/2025):</strong> Terdapat <strong>{jtm.kurang_sertifikasi} guru bersertifikasi</strong> dengan beban mengajar di bawah 24 JTM. Lengkapi jadwal pelajaran atau ekuivalensi tugas tambahan (Wali Kelas +2 JTM, Waka/Ka Lab/Ka Perpus +12 JTM) agar pencairan TPG tidak terkendala.</div>
          </div>
        )}
        <DataTable<Pegawai>
          rows={filtered}
          getRowKey={(row) => row.id}
          loading={query.isLoading}
          emptyTitle="Belum ada data GTK"
          columns={[
            {
              key: 'nama', header: 'GTK & Akun',
              render: (row) => (
                <div>
                  <div className="flex flex-wrap items-center gap-1.5 font-bold">
                    <span>{row.nama_lengkap}</span>
                    {row.kode_guru && <Badge tone="neutral">{row.kode_guru}</Badge>}
                  </div>
                  <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-[var(--muted)]">
                    <span>{row.nip || row.nuptk_pegid || '-'}</span>
                    <span>•</span>
                    {row.has_account ? (
                      <span className="inline-flex items-center gap-1 font-mono text-teal-700 dark:text-teal-300"><UserCheck size={11} /> @{row.username}</span>
                    ) : (
                      <span className="text-amber-600 dark:text-amber-400">Belum punya akun</span>
                    )}
                  </div>
                </div>
              ),
            },
            { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone={row.jenis_ptk === 'guru' ? 'info' : 'neutral'}>{row.jenis_ptk.toUpperCase()}</Badge> },
            {
              key: 'jabatan', header: 'Jabatan & Tugas Akademik',
              render: (row) => (
                <div className="space-y-1 text-xs">
                  <div>{row.jabatan || '-'} {row.unit_kerja ? <span className="text-[var(--muted)]">• {row.unit_kerja}</span> : null}</div>
                  {row.jabatan_labels && row.jabatan_labels.length > 0 && (
                    <div className="flex flex-wrap gap-1">
                      {row.jabatan_labels.map((label) => <Badge key={label} tone="info">{label}</Badge>)}
                    </div>
                  )}
                </div>
              ),
            },
            {
              key: 'jtm', header: 'Beban 24 JTM',
              render: (row) => {
                if (row.jenis_ptk !== 'guru') return <span className="text-xs text-[var(--muted)]">—</span>
                const item = jtm?.by_pegawai?.[String(row.id)]
                if (!item) return <span className="text-xs text-[var(--muted)]">-</span>
                return (
                  <div>
                    <Badge tone={item.status === 'memenuhi' ? 'success' : item.status === 'kurang_tpg' ? 'danger' : 'warning'}>{item.total_jtm}/24 JTM</Badge>
                    <div className="mt-0.5 text-[10px] text-[var(--muted)]">{item.status === 'memenuhi' ? 'Memenuhi TPG' : item.status === 'kurang_tpg' ? `Kurang ${item.kurang_jtm} JTM (TPG)` : `Kurang ${item.kurang_jtm} JTM`}</div>
                  </div>
                )
              },
            },
            { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status_aktif ? 'success' : 'neutral'}>{row.status_aktif ? 'Aktif' : 'Nonaktif'}</Badge> },
            {
              key: 'aksi', header: 'Aksi',
              render: (row) => (
                <div className="flex justify-end gap-1.5">
                  {row.jenis_ptk === 'guru' && row.id_guru ? (
                    <Button size="sm" variant="outline" onClick={() => setAssignmentsFor(row)}><BriefcaseBusiness size={12} /> Tugas</Button>
                  ) : null}
                  <Button size="sm" variant="outline" onClick={() => { setEditing(row); setOpen(true) }} aria-label="Edit GTK"><Pencil size={12} /></Button>
                  <Button size="sm" variant="danger" onClick={() => setDeleting(row)} aria-label="Hapus GTK"><Trash2 size={12} /></Button>
                </div>
              ),
            },
          ]}
        />
        <PegawaiDialog open={open} onClose={() => { setOpen(false); setEditing(null) }} pegawai={editing} onCredential={setCredential} />
        <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Profil GTK?" description="Pegawai dengan riwayat presensi/cuti/PKG tidak dapat dihapus permanen. Nonaktifkan status sebagai gantinya." confirmLabel="Hapus" loading={remove.isPending} />
        {assignmentsFor && assignmentsFor.id_guru && <AssignmentDialog open onClose={() => setAssignmentsFor(null)} pegawai={assignmentsFor} />}
      </Card>

      <Dialog open={importOpen} onClose={() => { setImportOpen(false); qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); qc.invalidateQueries({ queryKey: ['sdm-jtm'] }) }} wide title="Import Dapodik / EMIS — Guru & GTK">
        <SmartImportPanel entity="guru" canManage />
      </Dialog>

      <Dialog open={Boolean(credential)} onClose={() => setCredential(null)} title="Akun Login GTK Berhasil Dibuat">
        {credential && (
          <div className="space-y-3 text-sm">
            <p className="text-xs text-[var(--muted)]">Simpan password sementara berikut. Password hanya ditampilkan sekali ini.</p>
            <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 dark:bg-white/[0.03]">
              <div className="font-bold">{credential.nama}</div>
              <div className="mt-2 flex items-center justify-between text-xs">
                <span className="text-[var(--muted)]">Username</span>
                <code className="rounded bg-teal-500/15 px-2 py-0.5 font-mono font-bold text-teal-700 dark:text-teal-300">@{credential.username}</code>
              </div>
              <div className="mt-1.5 flex items-center justify-between text-xs">
                <span className="text-[var(--muted)]">Password Sementara</span>
                <code className="rounded bg-amber-500/15 px-2 py-0.5 font-mono font-bold">{credential.password}</code>
              </div>
            </div>
            <div className="flex justify-end"><Button size="sm" onClick={() => setCredential(null)}>Selesai</Button></div>
          </div>
        )}
      </Dialog>
    </div>
  )
}

function PegawaiDialog({ open, onClose, pegawai, onCredential }: {
  open: boolean; onClose: () => void; pegawai: Pegawai | null; onCredential: (c: GeneratedCredential) => void
}) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  const jenis = watch('jenis_ptk')
  const hasAccount = Boolean(pegawai?.has_account)

  useEffect(() => {
    if (!open) return
    reset(pegawai ? {
      nama_lengkap: pegawai.nama_lengkap, jenis_ptk: pegawai.jenis_ptk, kode_guru: pegawai.kode_guru ?? '',
      username: pegawai.username ?? '', nip: pegawai.nip ?? '', nuptk_pegid: pegawai.nuptk_pegid ?? '',
      jabatan: pegawai.jabatan ?? '', unit_kerja: pegawai.unit_kerja ?? '', status_kepegawaian: pegawai.status_kepegawaian ?? 'GTY',
      pangkat_golongan: pegawai.pangkat_golongan ?? '', pendidikan_terakhir: pegawai.pendidikan_terakhir ?? 'S1',
      sertifikasi: (pegawai.sertifikasi as 'sudah' | 'belum') ?? 'belum', tmt_kerja: pegawai.tmt_kerja ?? '',
      no_hp: pegawai.no_hp ?? '', email: pegawai.email ?? '', status_aktif: pegawai.status_aktif,
      tugas_tambahan_jtm: pegawai.tugas_tambahan_jtm ?? 0, beban_jtm_manual: pegawai.beban_jtm_manual ?? null,
      auto_create_account: false,
    } : defaults)
  }, [open, pegawai, reset])

  const save = useMutation({
    mutationFn: (values: Form) => apiFetch<SavePegawaiResp>('/sdm/pegawai/save', {
      method: 'POST',
      body: {
        ...values,
        id: pegawai?.id ?? 0,
        id_guru: pegawai?.id_guru ?? 0,
        beban_jtm_manual: typeof values.beban_jtm_manual === 'number' && !Number.isNaN(values.beban_jtm_manual) ? values.beban_jtm_manual : '',
      },
    }),
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['sdm-pegawai'] })
      qc.invalidateQueries({ queryKey: ['sdm-jtm'] })
      qc.invalidateQueries({ queryKey: ['users-overview'] })
      qc.invalidateQueries({ queryKey: ['users-unlinked'] })
      invalidateMaster(qc)
      toast(response.message, 'success')
      const acc = response.data.account
      onClose()
      if (acc?.ok && acc.username && acc.temporary_password) {
        onCredential({ username: acc.username, password: acc.temporary_password, nama: acc.nama ?? '' })
      }
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  return (
    <Dialog open={open} onClose={onClose} wide title={pegawai ? 'Edit Profil GTK' : 'Tambah Profil GTK'}>
      <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-4">
        <section>
          <h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Identitas &amp; Akun Login</h3>
          <div className="grid gap-3 sm:grid-cols-3">
            <FormField label="Nama Lengkap" error={errors.nama_lengkap?.message}><Input {...register('nama_lengkap')} /></FormField>
            <FormField label="Jenis GTK">
              <select {...register('jenis_ptk')} className={selectClass}>
                <option value="guru">Guru (Pendidik)</option>
                <option value="tendik">Tendik (Tenaga Kependidikan)</option>
              </select>
            </FormField>
            <FormField label="Kode Guru (opsional)"><Input {...register('kode_guru')} maxLength={6} placeholder="Mis. GR01" /></FormField>
            <FormField label="Username Login" error={errors.username?.message}><Input {...register('username')} placeholder="Otomatis jika kosong" /></FormField>
            <FormField label="Email" error={errors.email?.message}><Input type="email" {...register('email')} /></FormField>
            <FormField label="No. HP"><Input {...register('no_hp')} /></FormField>
          </div>
          {!hasAccount && (
            <label className="mt-3 flex items-center gap-2 rounded-lg border border-teal-nos/30 bg-teal-nos/5 px-3 py-2 text-xs font-semibold">
              <input type="checkbox" {...register('auto_create_account')} />
              <KeyRound size={13} className="text-teal-nos" />
              <span>Buat akun login otomatis (Ion Auth) sekaligus tampilkan password sementara</span>
            </label>
          )}
        </section>

        <section>
          <h3 className="mb-2 text-xs font-extrabold uppercase tracking-wide text-teal-nos">Kepegawaian &amp; Beban Kerja (SDM)</h3>
          <div className="grid gap-3 sm:grid-cols-3">
            <FormField label="NIP"><Input {...register('nip')} /></FormField>
            <FormField label="NUPTK / PegID"><Input {...register('nuptk_pegid')} /></FormField>
            <FormField label="Status Kepegawaian">
              <select {...register('status_kepegawaian')} className={selectClass}>
                {['PNS', 'PPPK', 'GTY', 'GTT', 'PTY', 'PTT'].map((v) => <option key={v}>{v}</option>)}
              </select>
            </FormField>
            <FormField label="Jabatan"><Input {...register('jabatan')} placeholder="Mis. Guru Matematika / Staf TU" /></FormField>
            <FormField label="Unit Kerja"><Input {...register('unit_kerja')} placeholder="Mis. Pendidik / Tata Usaha" /></FormField>
            <FormField label="Pangkat / Golongan"><Input {...register('pangkat_golongan')} /></FormField>
            <FormField label="Pendidikan Terakhir"><Input {...register('pendidikan_terakhir')} /></FormField>
            <FormField label="Sertifikasi">
              <select {...register('sertifikasi')} className={selectClass}>
                <option value="belum">Belum</option>
                <option value="sudah">Sudah</option>
              </select>
            </FormField>
            <FormField label="TMT Kerja"><Input type="date" {...register('tmt_kerja')} /></FormField>
            <FormField label="Status Aktif">
              <select {...register('status_aktif', { valueAsNumber: true })} className={selectClass}>
                <option value={1}>Aktif</option>
                <option value={0}>Nonaktif</option>
              </select>
            </FormField>
            {jenis === 'guru' && (
              <>
                <FormField label="Ekuivalensi Tugas Tambahan (JTM)"><Input type="number" min={0} max={24} {...register('tugas_tambahan_jtm', { valueAsNumber: true })} placeholder="0 (otomatis)" /></FormField>
                <FormField label="Override Total JTM (opsional)"><Input type="number" min={0} max={60} {...register('beban_jtm_manual', { valueAsNumber: true })} placeholder="Kosongkan = dari jadwal" /></FormField>
              </>
            )}
          </div>
        </section>

        <ApiRowError error={save.error} />
        <FormActions pending={save.isPending} onClose={onClose} />
      </form>
    </Dialog>
  )
}

function AssignmentDialog({ open, onClose, pegawai }: { open: boolean; onClose: () => void; pegawai: Pegawai }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const guruId = pegawai.id_guru ?? 0
  const [position, setPosition] = useState(5)
  const [classId, setClassId] = useState(0)
  const [deleting, setDeleting] = useState<JabatanRow | null>(null)
  const detail = useQuery({ queryKey: ['master-detail', 'guru', guruId], queryFn: async () => (await apiFetch<GuruDetail>(`/master/detail/guru?id_guru=${guruId}`)).data, enabled: guruId > 0 })
  const classes = useMasterList<{ id_kelas: number; nama_kelas: string }>('/master/kelas', { per_page: 100 })
  const add = useMutation({
    mutationFn: () => apiFetch('/master/guru/jabatan/save', { method: 'POST', body: { id_guru: guruId, id_jabatan: position, id_kelas: position === 4 ? classId : 0 } }),
    onSuccess: (response) => { invalidateMaster(qc); qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); toast(response.message, 'success'); setClassId(0) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const remove = useMutation({
    mutationFn: (row: JabatanRow) => apiFetch('/master/guru/jabatan/delete', { method: 'POST', body: { id_jabatan_guru: row.id_jabatan_guru } }),
    onSuccess: (response) => { invalidateMaster(qc); qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); setDeleting(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return (
    <Dialog open={open} onClose={onClose} wide title={`Tugas / Jabatan Akademik — ${pegawai.nama_lengkap}`}>
      <div className="space-y-4">
        <div className="rounded-lg border border-teal-nos/30 bg-teal-nos/5 p-3 text-xs">Setiap baris disimpan secara terpisah. Menambah tugas baru tidak akan menghapus jabatan lain, dan policy membaca agregasi seluruh jabatan aktif.</div>
        <div className="flex flex-wrap items-end gap-2">
          <FormField label="Jabatan / Tugas" className="min-w-[220px] flex-1">
            <select value={position} onChange={(event) => setPosition(Number(event.target.value))} className={selectClass}>
              {Object.entries(positionLabels).map(([id, label]) => <option key={id} value={id}>{label}</option>)}
            </select>
          </FormField>
          {position === 4 && (
            <FormField label="Kelas" className="min-w-[200px]">
              <select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={selectClass}>
                <option value={0}>Pilih kelas</option>
                {classes.data?.data.items.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}
              </select>
            </FormField>
          )}
          <Button size="sm" disabled={add.isPending || (position === 4 && !classId)} onClick={() => add.mutate()}><Plus size={13} /> Tambah Tugas</Button>
        </div>
        <div className="space-y-2">
          {detail.isLoading ? <div className="text-sm text-[var(--muted)]">Memuat jabatan…</div> : detail.data?.jabatan.length === 0 ? <div className="rounded-lg border border-[var(--border)] p-6 text-center text-sm text-[var(--muted)]">Belum ada jabatan aktif.</div> : detail.data?.jabatan.map((row) => (
            <div key={row.id_jabatan_guru} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[var(--border)] p-3">
              <div>
                <div className="text-sm font-bold">{detail.data?.jabatan_options[row.id_jabatan] ?? `Jabatan ${row.id_jabatan}`}</div>
                <div className="text-xs text-[var(--muted)]">{row.id_kelas ? `Kelas ID ${row.id_kelas}` : 'Tugas struktural / mapel'}</div>
              </div>
              <Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /> Hapus Tugas</Button>
            </div>
          ))}
        </div>
        <ApiRowError error={add.error} />
        <ApiRowError error={detail.error} />
      </div>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Tugas / Jabatan?" description="Hanya baris tugas ini yang dihapus; jabatan lain tetap tersimpan." confirmLabel="Hapus Tugas" loading={remove.isPending} />
    </Dialog>
  )
}
