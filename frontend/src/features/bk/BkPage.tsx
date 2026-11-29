import { useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { AlertTriangle, Award, Bot, ClipboardList, HeartHandshake, LockKeyhole, Pencil, Plus, RefreshCw, Search, ShieldAlert, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Dialog, Input, PageHeader, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'

type JenisLayanan = 'bimbingan_karir_kuliah' | 'konseling_pribadi' | 'bimbingan_belajar' | 'konseling_sosial' | 'penjuruan_timteng_ptn' | 'pemanggilan_ortu'
type StatusKasus = 'dalam_proses' | 'tuntas_selesai' | 'alih_tangan_ahli' | 'pantau_lanjutan'
type Urgensi = 'rendah' | 'sedang' | 'tinggi_kritis'
type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral'
type BidangPrestasi = 'keagamaan_tahfidz' | 'akademik_sains' | 'seni_sastra' | 'olahraga' | 'kepemimpinan_organisasi' | 'akhlak_teladan'

interface KonselingItem {
  id: number; id_siswa: number; id_guru_bk: number; tanggal_konseling: string
  jenis_layanan: JenisLayanan; topik_bahasan: string; gejala_masalah?: string | null
  analisis_latar_belakang?: string | null; tindakan_solusi?: string | null
  rencana_tindak_lanjut?: string | null; status_kasus: StatusKasus
  tingkat_urgensi: Urgensi; is_rahasia: number; nama_siswa: string | null
  nis: string | null; nama_guru_bk: string | null
}

interface PrestasiItem {
  id: number; id_siswa: number; id_kategori: number | null; nama_prestasi: string
  bidang: BidangPrestasi; tingkat: string; peringkat: string; poin_prestasi: number
  tanggal_perolehan: string; penyelenggara: string | null; catatan_apresiasi: string | null
  is_tampil_web: number; nama_siswa: string | null; nis: string | null
}

interface KategoriPrestasi {
  id: number; nama_kategori: string; tingkat: string; poin_penghargaan: number; keterangan: string | null
}

interface RekapSiswa {
  id_siswa: number; nama_siswa: string; nis: string; nama_kelas: string | null
  poin_pelanggaran: number; poin_prestasi: number; total_catatan: number; status_sanksi: string
}

interface BkOverview {
  period: { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
  stats: { total_konseling: number; total_tuntas: number; kasus_aktif: number; urgensi_tinggi: number; total_poin_pelanggaran: number; total_poin_prestasi: number }
  catatan_konseling: KonselingItem[]; prestasi_list: PrestasiItem[]; kategori_prestasi: KategoriPrestasi[]
  rekap_kedisiplinan: RekapSiswa[]; thresholds: { sp1: number; sp2: number; sp3: number }
  siswa_options: Array<{ id_siswa: number; nama: string; nis: string; nama_kelas: string | null }>
  guru_options: Array<{ id_guru: number; nama_guru: string }>
  permissions: { can_read_confidential: boolean; can_write: boolean; can_delete: boolean; ai_available: boolean }
}

interface CatatanForm {
  id_siswa: string; id_guru_bk: string; tanggal_konseling: string; jenis_layanan: JenisLayanan
  topik_bahasan: string; gejala_masalah: string; analisis_latar_belakang: string
  tindakan_solusi: string; rencana_tindak_lanjut: string; status_kasus: StatusKasus
  tingkat_urgensi: Urgensi; is_rahasia: boolean
}

type CatatanPayload = Omit<CatatanForm, 'id_siswa' | 'id_guru_bk'> & { id_siswa: number; id_guru_bk: number }
type DeleteTarget = { kind: 'catatan' | 'prestasi'; id: number; label: string }

const PrestasiSchema = z.object({
  id_siswa: z.number().int().positive('Pilih siswa.'),
  id_kategori: z.number().int().nonnegative(),
  nama_prestasi: z.string().trim().min(3, 'Nama prestasi minimal 3 karakter.').max(255),
  bidang: z.enum(['keagamaan_tahfidz', 'akademik_sains', 'seni_sastra', 'olahraga', 'kepemimpinan_organisasi', 'akhlak_teladan']),
  tingkat: z.string().trim().min(2, 'Tingkat wajib diisi.'),
  peringkat: z.string().trim().min(2, 'Peringkat wajib diisi.'),
  poin_prestasi: z.number().int().min(0).max(1000),
  tanggal_perolehan: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Tanggal tidak valid.'),
  penyelenggara: z.string(),
  catatan_apresiasi: z.string(),
  is_tampil_web: z.boolean(),
})
type PrestasiForm = z.infer<typeof PrestasiSchema>

const fieldClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

function today(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

function emptyCatatan(): CatatanForm {
  return {
    id_siswa: '', id_guru_bk: '', tanggal_konseling: today(), jenis_layanan: 'konseling_pribadi',
    topik_bahasan: '', gejala_masalah: '', analisis_latar_belakang: '', tindakan_solusi: '',
    rencana_tindak_lanjut: '', status_kasus: 'dalam_proses', tingkat_urgensi: 'sedang', is_rahasia: true,
  }
}

const emptyPrestasi: PrestasiForm = {
  id_siswa: 0, id_kategori: 0, nama_prestasi: '', bidang: 'akademik_sains', tingkat: 'Kabupaten',
  peringkat: 'Juara 1', poin_prestasi: 20, tanggal_perolehan: today(), penyelenggara: '',
  catatan_apresiasi: '', is_tampil_web: true,
}

const label = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
const statusTone = (status: StatusKasus): BadgeTone => status === 'tuntas_selesai' ? 'success' : status === 'alih_tangan_ahli' ? 'info' : 'warning'
const urgencyTone = (urgensi: Urgensi): BadgeTone => urgensi === 'tinggi_kritis' ? 'danger' : urgensi === 'sedang' ? 'warning' : 'neutral'
const sanctionTone = (status: string): BadgeTone => status === 'SP3' ? 'danger' : status === 'SP2' ? 'warning' : status === 'SP1' ? 'info' : 'success'

export default function BkPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [tab, setTab] = useState<'konseling' | 'prestasi' | 'kedisiplinan'>('konseling')
  const [q, setQ] = useState('')
  const [formOpen, setFormOpen] = useState(false)
  const [form, setForm] = useState<CatatanForm>(emptyCatatan)
  const [prestasiOpen, setPrestasiOpen] = useState(false)
  const [editPrestasiId, setEditPrestasiId] = useState(0)
  const [deleteTarget, setDeleteTarget] = useState<DeleteTarget | null>(null)
  const [aiOpen, setAiOpen] = useState(false)
  const [kasus, setKasus] = useState('')
  const [kategoriAi, setKategoriAi] = useState('pribadi')
  const [advisorResult, setAdvisorResult] = useState('')
  const canReadConfidential = boot.user.permissions.bk.read_confidential
  const canWrite = boot.user.permissions.bk.write
  const canDelete = boot.user.permissions.bk.delete

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['bk-overview', canReadConfidential, canWrite],
    queryFn: async () => (await apiFetch<BkOverview>('/bk/overview')).data,
  })

  const prestasiForm = useForm<PrestasiForm>({ resolver: zodResolver(PrestasiSchema), defaultValues: emptyPrestasi })

  const saveCatatanMut = useMutation({
    mutationFn: (payload: CatatanPayload) => apiFetch<{ id: number }>('/bk/catatan/save', { method: 'POST', body: payload }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      toast(res.message, 'success'); setForm(emptyCatatan()); setFormOpen(false)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const savePrestasiMut = useMutation({
    mutationFn: ({ values, id }: { values: PrestasiForm; id: number }) =>
      apiFetch('/bk/prestasi/save', { method: 'POST', body: { ...values, id } }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      toast(res.message, 'success'); prestasiForm.reset(emptyPrestasi); setEditPrestasiId(0); setPrestasiOpen(false)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const deleteMut = useMutation({
    mutationFn: (target: DeleteTarget) => apiFetch(`/bk/${target.kind}/delete`, { method: 'POST', body: { id: target.id } }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      toast(res.message, 'success'); setDeleteTarget(null)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const aiMut = useMutation({
    mutationFn: () => apiFetch<{ advisor_result: string; model: string }>('/bk/ai-advisor', { method: 'POST', body: { kasus, kategori: kategoriAi } }),
    onSuccess: (res) => { setAdvisorResult(res.data.advisor_result); toast(res.message, 'success') },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const filteredKonseling = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.catatan_konseling ?? []).filter((row) => !term || `${row.nama_siswa ?? ''} ${row.nis ?? ''} ${row.topik_bahasan} ${row.nama_guru_bk ?? ''}`.toLowerCase().includes(term))
  }, [data?.catatan_konseling, q])
  const filteredPrestasi = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.prestasi_list ?? []).filter((row) => !term || `${row.nama_siswa ?? ''} ${row.nis ?? ''} ${row.nama_prestasi} ${row.peringkat}`.toLowerCase().includes(term))
  }, [data?.prestasi_list, q])
  const filteredRekap = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.rekap_kedisiplinan ?? []).filter((row) => !term || `${row.nama_siswa} ${row.nis} ${row.nama_kelas ?? ''}`.toLowerCase().includes(term))
  }, [data?.rekap_kedisiplinan, q])

  function updateForm<K extends keyof CatatanForm>(key: K, value: CatatanForm[K]) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  function submitCatatan(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    saveCatatanMut.mutate({ ...form, id_siswa: Number(form.id_siswa), id_guru_bk: form.id_guru_bk ? Number(form.id_guru_bk) : 0 })
  }

  function openPrestasi(item?: PrestasiItem) {
    prestasiForm.reset(item ? {
      id_siswa: item.id_siswa, id_kategori: item.id_kategori ?? 0, nama_prestasi: item.nama_prestasi,
      bidang: item.bidang, tingkat: item.tingkat, peringkat: item.peringkat, poin_prestasi: item.poin_prestasi,
      tanggal_perolehan: item.tanggal_perolehan, penyelenggara: item.penyelenggara ?? '',
      catatan_apresiasi: item.catatan_apresiasi ?? '', is_tampil_web: Boolean(item.is_tampil_web),
    } : emptyPrestasi)
    setEditPrestasiId(item?.id ?? 0)
    setPrestasiOpen(true)
  }

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return <Card className="mx-auto mt-10 max-w-md p-6 text-center">
      <div className="mb-1 font-bold text-red-600">Gagal memuat Bimbingan Konseling</div>
      <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
      <Button onClick={() => refetch()}>Coba Lagi</Button>
    </Card>
  }

  const aiAvailable = boot.tenant.features.ai !== false && data.permissions.ai_available
  const cards = [
    { title: 'Total Catatan Konseling', value: data.stats.total_konseling, hint: `${data.stats.total_tuntas} kasus tuntas`, icon: ClipboardList },
    { title: 'Kasus Aktif', value: data.stats.kasus_aktif, hint: 'Perlu tindak lanjut', icon: HeartHandshake },
    { title: 'Urgensi Tinggi', value: data.stats.urgensi_tinggi, hint: 'Memerlukan perhatian mendesak', icon: AlertTriangle },
    { title: 'Poin Pelanggaran', value: data.stats.total_poin_pelanggaran, hint: `${data.stats.total_poin_prestasi} poin prestasi`, icon: ShieldAlert },
  ]

  return <div className="space-y-6">
    <PageHeader
      title={<span className="flex items-center gap-2"><HeartHandshake size={21} className="text-teal-nos" /> Bimbingan Konseling</span>}
      description={`Konseling, prestasi siswa, dan rekap kedisiplinan • ${boot.school.nama}`}
      actions={<>
        <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>
        {aiAvailable && <Button size="sm" variant="outline" onClick={() => setAiOpen(true)}><Bot size={14} /> AI Advisor</Button>}
        {canWrite && <Button size="sm" onClick={() => { setForm(emptyCatatan()); setFormOpen(true) }}><Plus size={14} /> Catatan Baru</Button>}
        {!canWrite && <Badge tone="neutral">Akses baca</Badge>}
      </>}
    />

    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {cards.map(({ title, value, hint, icon: Icon }) => <Card key={title} className="p-4">
        <div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]"><span>{title}</span><Icon size={16} className="text-teal-nos" /></div>
        <div className="mt-1 text-2xl font-extrabold">{value}</div><div className="mt-0.5 text-xs text-[var(--muted)]">{hint}</div>
      </Card>)}
    </div>

    <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">
      <Button size="sm" variant={tab === 'konseling' ? 'primary' : 'outline'} onClick={() => setTab('konseling')}><ClipboardList size={14} /> Catatan Konseling ({data.catatan_konseling.length})</Button>
      <Button size="sm" variant={tab === 'prestasi' ? 'primary' : 'outline'} onClick={() => setTab('prestasi')}><Award size={14} /> Prestasi Siswa ({data.prestasi_list.length})</Button>
      <Button size="sm" variant={tab === 'kedisiplinan' ? 'primary' : 'outline'} onClick={() => setTab('kedisiplinan')}><ShieldAlert size={14} /> Rekap Kedisiplinan ({data.rekap_kedisiplinan.length})</Button>
      <div className="relative ml-auto w-full sm:w-64"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input className="pl-8" placeholder="Cari siswa, NIS, atau topik…" value={q} onChange={(event) => setQ(event.target.value)} /></div>
    </div>

    {tab === 'konseling' && <DataTable<KonselingItem>
      rows={filteredKonseling} getRowKey={(row) => row.id} emptyTitle="Belum ada catatan konseling" emptyDescription="Tidak ada catatan yang sesuai dengan pencarian."
      columns={[
        { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa ?? `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis ?? '-'}</div></div> },
        { key: 'tanggal', header: 'Tanggal & Layanan', render: (row) => <div className="text-xs"><div>{row.tanggal_konseling}</div><div className="mt-1 text-[var(--muted)]">{label(row.jenis_layanan)}</div></div> },
        { key: 'topik', header: 'Topik', render: (row) => <div className="max-w-xs"><div className="flex items-start gap-1.5 font-semibold">{row.is_rahasia ? <LockKeyhole size={13} className="mt-0.5 shrink-0 text-amber-600" /> : null}<span>{row.topik_bahasan}</span></div>{canReadConfidential && row.rencana_tindak_lanjut && <div className="mt-1 text-xs text-[var(--muted)]">Tindak lanjut: {row.rencana_tindak_lanjut}</div>}</div> },
        { key: 'guru', header: 'Guru BK', render: (row) => <span className="text-xs">{row.nama_guru_bk ?? '-'}</span> },
        { key: 'status', header: 'Status', render: (row) => <div className="flex flex-wrap gap-1"><Badge tone={statusTone(row.status_kasus)}>{label(row.status_kasus)}</Badge><Badge tone={urgencyTone(row.tingkat_urgensi)}>{label(row.tingkat_urgensi)}</Badge></div> },
        ...(canDelete ? [{ key: 'aksi', header: 'Aksi', render: (row: KonselingItem) => <Button size="sm" variant="danger" onClick={() => setDeleteTarget({ kind: 'catatan', id: row.id, label: row.topik_bahasan })}><Trash2 size={13} /> Hapus</Button> }] : []),
      ]}
    />}

    {tab === 'prestasi' && <>
      {canWrite && <div className="flex justify-end"><Button size="sm" onClick={() => openPrestasi()}><Plus size={14} /> Tambah Prestasi</Button></div>}
      <DataTable<PrestasiItem>
        rows={filteredPrestasi} getRowKey={(row) => row.id} emptyTitle="Belum ada prestasi siswa" emptyDescription="Catat capaian akademik, keagamaan, seni, olahraga, atau kepemimpinan siswa."
        columns={[
          { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa ?? `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis ?? '-'}</div></div> },
          { key: 'prestasi', header: 'Prestasi & Kategori', render: (row) => <div><div className="font-bold">{row.nama_prestasi}</div><div className="mt-0.5 text-xs text-[var(--muted)]">{data.kategori_prestasi.find((item) => item.id === row.id_kategori)?.nama_kategori ?? label(row.bidang)}</div></div> },
          { key: 'capaian', header: 'Capaian', render: (row) => <div><Badge tone="success">{row.peringkat}</Badge><div className="mt-1 text-xs text-[var(--muted)]">{row.tingkat} • {row.tanggal_perolehan}</div></div> },
          { key: 'poin', header: 'Poin', render: (row) => <span className="font-bold text-teal-700 dark:text-teal-300">+{row.poin_prestasi}</span> },
          ...(canWrite ? [{ key: 'aksi', header: 'Aksi', render: (row: PrestasiItem) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => openPrestasi(row)}><Pencil size={13} /> Edit</Button>{canDelete && <Button size="sm" variant="danger" onClick={() => setDeleteTarget({ kind: 'prestasi', id: row.id, label: row.nama_prestasi })}><Trash2 size={13} /> Hapus</Button>}</div> }] : []),
        ]}
      />
    </>}

    {tab === 'kedisiplinan' && <DataTable<RekapSiswa>
      rows={filteredRekap} getRowKey={(row) => row.id_siswa} emptyTitle="Belum ada rekap kedisiplinan" emptyDescription={`Ambang SP1 ${data.thresholds.sp1} • SP2 ${data.thresholds.sp2} • SP3 ${data.thresholds.sp3} poin.`}
      columns={[
        { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis}</div></div> },
        { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas ?? '-' },
        { key: 'pelanggaran', header: 'Pelanggaran', render: (row) => <span className="font-bold text-red-600 dark:text-red-400">{row.poin_pelanggaran}</span> },
        { key: 'prestasi', header: 'Prestasi', render: (row) => <span className="font-bold text-emerald-600 dark:text-emerald-400">{row.poin_prestasi}</span> },
        { key: 'catatan', header: 'Total Catatan', render: (row) => row.total_catatan },
        { key: 'status', header: 'Status', render: (row) => <Badge tone={sanctionTone(row.status_sanksi)}>{row.status_sanksi}</Badge> },
      ]}
    />}

    {canWrite && <Dialog open={formOpen} onClose={() => setFormOpen(false)} title="Catatan Konseling Baru">
      <form onSubmit={submitCatatan} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-xs font-semibold"><span>Siswa</span><select required className={fieldClass} value={form.id_siswa} onChange={(event) => updateForm('id_siswa', event.target.value)}><option value="">Pilih siswa</option>{data.siswa_options.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}{student.nama_kelas ? ` (${student.nama_kelas})` : ''}</option>)}</select></label>
          <label className="space-y-1 text-xs font-semibold"><span>Tanggal Konseling</span><Input required type="date" value={form.tanggal_konseling} onChange={(event) => updateForm('tanggal_konseling', event.target.value)} /></label>
        </div>
        {boot.user.role === 'admin' && data.guru_options.length > 0 && <label className="block space-y-1 text-xs font-semibold"><span>Guru BK Penanggung Jawab</span><select className={fieldClass} value={form.id_guru_bk} onChange={(event) => updateForm('id_guru_bk', event.target.value)}><option value="">Administrator (tanpa penugasan guru)</option>{data.guru_options.map((guru) => <option key={guru.id_guru} value={guru.id_guru}>{guru.nama_guru}</option>)}</select></label>}
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-xs font-semibold"><span>Jenis Layanan</span><select className={fieldClass} value={form.jenis_layanan} onChange={(event) => updateForm('jenis_layanan', event.target.value as JenisLayanan)}><option value="konseling_pribadi">Konseling Pribadi</option><option value="bimbingan_belajar">Bimbingan Belajar</option><option value="konseling_sosial">Konseling Sosial</option><option value="bimbingan_karir_kuliah">Bimbingan Karir / Kuliah</option><option value="penjuruan_timteng_ptn">Penjurusan Timteng PTN</option><option value="pemanggilan_ortu">Pemanggilan Orang Tua</option></select></label>
          <label className="space-y-1 text-xs font-semibold"><span>Status Kasus</span><select className={fieldClass} value={form.status_kasus} onChange={(event) => updateForm('status_kasus', event.target.value as StatusKasus)}><option value="dalam_proses">Dalam Proses</option><option value="pantau_lanjutan">Pantau Lanjutan</option><option value="tuntas_selesai">Tuntas / Selesai</option><option value="alih_tangan_ahli">Alih Tangan Ahli</option></select></label>
        </div>
        <label className="block space-y-1 text-xs font-semibold"><span>Topik Bahasan</span><Input required minLength={3} maxLength={255} value={form.topik_bahasan} onChange={(event) => updateForm('topik_bahasan', event.target.value)} /></label>
        {([['gejala_masalah', 'Gejala / Masalah'], ['analisis_latar_belakang', 'Analisis Latar Belakang'], ['tindakan_solusi', 'Tindakan / Solusi'], ['rencana_tindak_lanjut', 'Rencana Tindak Lanjut']] as Array<[keyof CatatanForm, string]>).map(([key, title]) => <label key={key} className="block space-y-1 text-xs font-semibold"><span>{title}</span><Textarea rows={2} value={String(form[key])} onChange={(event) => updateForm(key, event.target.value as never)} /></label>)}
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-xs font-semibold"><span>Tingkat Urgensi</span><select className={fieldClass} value={form.tingkat_urgensi} onChange={(event) => updateForm('tingkat_urgensi', event.target.value as Urgensi)}><option value="rendah">Rendah</option><option value="sedang">Sedang</option><option value="tinggi_kritis">Tinggi / Kritis</option></select></label>
          <label className="flex items-center gap-2 self-end rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold"><input type="checkbox" checked={form.is_rahasia} onChange={(event) => updateForm('is_rahasia', event.target.checked)} /><LockKeyhole size={13} /> Catatan rahasia</label>
        </div>
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setFormOpen(false)}>Batal</Button><Button type="submit" disabled={saveCatatanMut.isPending}>{saveCatatanMut.isPending ? 'Menyimpan…' : 'Simpan Catatan'}</Button></div>
      </form>
    </Dialog>}

    {canWrite && <Dialog open={prestasiOpen} onClose={() => setPrestasiOpen(false)} title={editPrestasiId ? 'Edit Prestasi Siswa' : 'Tambah Prestasi Siswa'}>
      <form onSubmit={prestasiForm.handleSubmit((values) => savePrestasiMut.mutate({ values, id: editPrestasiId }))} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-xs font-semibold"><span>Siswa</span><select className={fieldClass} {...prestasiForm.register('id_siswa', { valueAsNumber: true })}><option value={0}>Pilih siswa</option>{data.siswa_options.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}</option>)}</select>{prestasiForm.formState.errors.id_siswa && <p className="text-xs text-red-600">{prestasiForm.formState.errors.id_siswa.message}</p>}</label>
          <label className="space-y-1 text-xs font-semibold"><span>Kategori Prestasi</span><select className={fieldClass} {...prestasiForm.register('id_kategori', { valueAsNumber: true, onChange: (event) => { const kategori = data.kategori_prestasi.find((item) => item.id === Number(event.target.value)); if (kategori) prestasiForm.setValue('poin_prestasi', kategori.poin_penghargaan, { shouldValidate: true }) } })}><option value={0}>Tanpa kategori</option>{data.kategori_prestasi.map((item) => <option key={item.id} value={item.id}>{item.nama_kategori} ({item.poin_penghargaan} poin)</option>)}</select></label>
        </div>
        <label className="block space-y-1 text-xs font-semibold"><span>Nama Prestasi</span><Input {...prestasiForm.register('nama_prestasi')} />{prestasiForm.formState.errors.nama_prestasi && <p className="text-xs text-red-600">{prestasiForm.formState.errors.nama_prestasi.message}</p>}</label>
        <div className="grid gap-3 sm:grid-cols-3">
          <label className="space-y-1 text-xs font-semibold"><span>Bidang</span><select className={fieldClass} {...prestasiForm.register('bidang')}>{['keagamaan_tahfidz', 'akademik_sains', 'seni_sastra', 'olahraga', 'kepemimpinan_organisasi', 'akhlak_teladan'].map((item) => <option key={item} value={item}>{label(item)}</option>)}</select></label>
          <label className="space-y-1 text-xs font-semibold"><span>Tingkat</span><Input {...prestasiForm.register('tingkat')} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Peringkat</span><Input {...prestasiForm.register('peringkat')} /></label>
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-xs font-semibold"><span>Poin Prestasi</span><Input type="number" min={0} max={1000} {...prestasiForm.register('poin_prestasi', { valueAsNumber: true })} /></label>
          <label className="space-y-1 text-xs font-semibold"><span>Tanggal Perolehan</span><Input type="date" {...prestasiForm.register('tanggal_perolehan')} /></label>
        </div>
        <label className="block space-y-1 text-xs font-semibold"><span>Penyelenggara</span><Input {...prestasiForm.register('penyelenggara')} /></label>
        <label className="block space-y-1 text-xs font-semibold"><span>Catatan Apresiasi</span><Textarea rows={2} {...prestasiForm.register('catatan_apresiasi')} /></label>
        <label className="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" {...prestasiForm.register('is_tampil_web')} /> Tampilkan di web madrasah</label>
        <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setPrestasiOpen(false)}>Batal</Button><Button type="submit" disabled={savePrestasiMut.isPending}>{savePrestasiMut.isPending ? 'Menyimpan…' : 'Simpan Prestasi'}</Button></div>
      </form>
    </Dialog>}

    <Dialog open={aiOpen} onClose={() => setAiOpen(false)} title="AI Advisor BK">
      <div className="space-y-3">
        <p className="text-xs text-[var(--muted)]">Gunakan deskripsi umum tanpa nama, NIS, atau detail identitas siswa. AI tidak membuat diagnosis klinis.</p>
        <label className="block space-y-1 text-xs font-semibold"><span>Kategori</span><select className={fieldClass} value={kategoriAi} onChange={(event) => setKategoriAi(event.target.value)}><option value="pribadi">Konseling Pribadi</option><option value="karir">Karir / Kuliah</option><option value="belajar">Bimbingan Belajar</option><option value="sosial">Konseling Sosial</option><option value="anti_perundungan">Pencegahan Perundungan</option></select></label>
        <label className="block space-y-1 text-xs font-semibold"><span>Situasi / Topik</span><Textarea rows={5} minLength={10} maxLength={4000} value={kasus} onChange={(event) => setKasus(event.target.value)} placeholder="Deskripsikan situasi yang dihadapi secara anonim…" /></label>
        <div className="flex justify-end"><Button disabled={aiMut.isPending || kasus.trim().length < 10} onClick={() => { setAdvisorResult(''); aiMut.mutate() }}><Bot size={14} />{aiMut.isPending ? 'Menyusun…' : 'Minta Rekomendasi'}</Button></div>
        {advisorResult && <div className="max-h-80 overflow-y-auto whitespace-pre-wrap rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 text-sm dark:bg-white/[0.02]">{advisorResult}</div>}
      </div>
    </Dialog>

    <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => deleteTarget && deleteMut.mutate(deleteTarget)} title="Hapus Data BK?" description={`Data "${deleteTarget?.label ?? ''}" akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`} confirmLabel="Hapus" loading={deleteMut.isPending} />
  </div>
}
