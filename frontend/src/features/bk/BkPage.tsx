import { useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, ClipboardList, HeartHandshake, LockKeyhole, Plus, RefreshCw, Search, ShieldAlert } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'

type JenisLayanan = 'bimbingan_karir_kuliah' | 'konseling_pribadi' | 'bimbingan_belajar' | 'konseling_sosial' | 'penjuruan_timteng_ptn' | 'pemanggilan_ortu'
type StatusKasus = 'dalam_proses' | 'tuntas_selesai' | 'alih_tangan_ahli' | 'pantau_lanjutan'
type Urgensi = 'rendah' | 'sedang' | 'tinggi_kritis'
type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral'

interface KonselingItem {
  id: number
  id_siswa: number
  id_guru_bk: number
  tanggal_konseling: string
  jenis_layanan: JenisLayanan
  topik_bahasan: string
  gejala_masalah: string | null
  analisis_latar_belakang: string | null
  tindakan_solusi: string | null
  rencana_tindak_lanjut: string | null
  status_kasus: StatusKasus
  tingkat_urgensi: Urgensi
  is_rahasia: number
  nama_siswa: string | null
  nis: string | null
  nama_guru_bk: string | null
}

interface RekapSiswa {
  id_siswa: number
  nama_siswa: string
  nis: string
  nama_kelas: string | null
  poin_pelanggaran: number
  poin_prestasi: number
  total_catatan: number
  status_sanksi: string
}

interface BkOverview {
  period: { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
  stats: {
    total_konseling: number
    total_tuntas: number
    kasus_aktif: number
    urgensi_tinggi: number
    total_poin_pelanggaran: number
    total_poin_prestasi: number
  }
  catatan_konseling: KonselingItem[]
  rekap_kedisiplinan: RekapSiswa[]
  thresholds: { sp1: number; sp2: number; sp3: number }
  siswa_options: Array<{ id_siswa: number; nama: string; nis: string; nama_kelas: string | null }>
  guru_options: Array<{ id_guru: number; nama_guru: string }>
}

interface CatatanForm {
  id_siswa: string
  id_guru_bk: string
  tanggal_konseling: string
  jenis_layanan: JenisLayanan
  topik_bahasan: string
  gejala_masalah: string
  analisis_latar_belakang: string
  tindakan_solusi: string
  rencana_tindak_lanjut: string
  status_kasus: StatusKasus
  tingkat_urgensi: Urgensi
  is_rahasia: boolean
}

type CatatanPayload = Omit<CatatanForm, 'id_siswa' | 'id_guru_bk'> & { id_siswa: number; id_guru_bk: number }

const fieldClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

function today(): string {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${now.getFullYear()}-${month}-${day}`
}

function emptyForm(): CatatanForm {
  return {
    id_siswa: '',
    id_guru_bk: '',
    tanggal_konseling: today(),
    jenis_layanan: 'konseling_pribadi',
    topik_bahasan: '',
    gejala_masalah: '',
    analisis_latar_belakang: '',
    tindakan_solusi: '',
    rencana_tindak_lanjut: '',
    status_kasus: 'dalam_proses',
    tingkat_urgensi: 'sedang',
    is_rahasia: true,
  }
}

function label(value: string): string {
  return value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
}

function statusTone(status: StatusKasus): BadgeTone {
  if (status === 'tuntas_selesai') return 'success'
  if (status === 'alih_tangan_ahli') return 'info'
  return 'warning'
}

function urgencyTone(urgensi: Urgensi): BadgeTone {
  if (urgensi === 'tinggi_kritis') return 'danger'
  if (urgensi === 'sedang') return 'warning'
  return 'neutral'
}

function sanctionTone(status: string): BadgeTone {
  if (status === 'SP3') return 'danger'
  if (status === 'SP2') return 'warning'
  if (status === 'SP1') return 'info'
  return 'success'
}

export default function BkPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'konseling' | 'kedisiplinan'>('konseling')
  const [q, setQ] = useState('')
  const [formOpen, setFormOpen] = useState(false)
  const [form, setForm] = useState<CatatanForm>(emptyForm)
  const [notice, setNotice] = useState<string | null>(null)
  const canReadConfidential = boot.user.permissions.bk_confidential_read
  const canWrite = boot.user.permissions.bk_write

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['bk-overview', canReadConfidential, canWrite],
    queryFn: async () => (await apiFetch<BkOverview>('/bk/overview')).data,
  })

  const saveMut = useMutation({
    mutationFn: (payload: CatatanPayload) => apiFetch<{ id: number }>('/bk/catatan/save', { method: 'POST', body: payload }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      setNotice(res.message)
      setForm(emptyForm())
      setFormOpen(false)
    },
  })

  const filteredKonseling = useMemo(() => {
    const rows = data?.catatan_konseling ?? []
    const term = q.trim().toLowerCase()
    if (!term) return rows
    return rows.filter((row) => `${row.nama_siswa ?? ''} ${row.nis ?? ''} ${row.topik_bahasan} ${row.nama_guru_bk ?? ''}`.toLowerCase().includes(term))
  }, [data, q])

  const filteredRekap = useMemo(() => {
    const rows = data?.rekap_kedisiplinan ?? []
    const term = q.trim().toLowerCase()
    if (!term) return rows
    return rows.filter((row) => `${row.nama_siswa} ${row.nis} ${row.nama_kelas ?? ''}`.toLowerCase().includes(term))
  }, [data, q])

  function updateForm<K extends keyof CatatanForm>(key: K, value: CatatanForm[K]) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  function submitForm(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    saveMut.mutate({
      ...form,
      id_siswa: Number(form.id_siswa),
      id_guru_bk: form.id_guru_bk ? Number(form.id_guru_bk) : 0,
    })
  }

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Bimbingan Konseling</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const cards = [
    { title: 'Total Catatan Konseling', value: data.stats.total_konseling, hint: `${data.stats.total_tuntas} kasus tuntas`, icon: ClipboardList },
    { title: 'Kasus Aktif', value: data.stats.kasus_aktif, hint: 'Perlu tindak lanjut', icon: HeartHandshake },
    { title: 'Urgensi Tinggi', value: data.stats.urgensi_tinggi, hint: 'Memerlukan perhatian mendesak', icon: AlertTriangle },
    { title: 'Poin Pelanggaran', value: data.stats.total_poin_pelanggaran, hint: `${data.stats.total_poin_prestasi} poin prestasi`, icon: ShieldAlert },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="flex items-center gap-2 text-xl font-extrabold">
            <HeartHandshake size={21} className="text-teal-nos" /> Bimbingan Konseling
          </h1>
          <p className="text-sm text-[var(--muted)]">Konseling, pendampingan siswa, dan rekapitulasi kedisiplinan • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/bk" className="inline-flex items-center rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold">Tampilan Klasik</a>
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {canWrite && (
            <Button size="sm" onClick={() => { setNotice(null); setFormOpen(true) }}>
              <Plus size={14} /> Catatan Baru
            </Button>
          )}
          {!canWrite && <Badge tone="neutral">Akses baca</Badge>}
        </div>
      </div>

      {notice && <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm text-emerald-700 dark:text-emerald-300">{notice}</div>}

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {cards.map(({ title, value, hint, icon: Icon }) => (
          <Card key={title} className="p-4">
            <div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]">
              <span>{title}</span><Icon size={16} className="text-teal-nos" />
            </div>
            <div className="mt-1 text-2xl font-extrabold">{value}</div>
            <div className="mt-0.5 text-xs text-[var(--muted)]">{hint}</div>
          </Card>
        ))}
      </div>

      <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'konseling' ? 'primary' : 'outline'} onClick={() => setTab('konseling')}>
          <ClipboardList size={14} /> Catatan Konseling ({data.catatan_konseling.length})
        </Button>
        <Button size="sm" variant={tab === 'kedisiplinan' ? 'primary' : 'outline'} onClick={() => setTab('kedisiplinan')}>
          <ShieldAlert size={14} /> Rekap Kedisiplinan ({data.rekap_kedisiplinan.length})
        </Button>
        <div className="relative ml-auto w-full sm:w-64">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
          <Input className="pl-8" placeholder="Cari siswa, NIS, atau topik…" value={q} onChange={(event) => setQ(event.target.value)} />
        </div>
      </div>

      {tab === 'konseling' && (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-2">
            <span>Riwayat Layanan Konseling</span>
            <span className="inline-flex items-center gap-1 text-[11px] font-normal text-[var(--muted)]"><LockKeyhole size={12} /> Catatan rahasia hanya untuk tenaga pendidik yang berwenang.</span>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Siswa</th>
                  <th className="px-4 py-2">Tanggal & Layanan</th>
                  <th className="px-4 py-2">Topik</th>
                  <th className="px-4 py-2">Guru BK</th>
                  <th className="px-4 py-2">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredKonseling.length === 0 ? (
                  <tr><td colSpan={5} className="px-4 py-8 text-center text-[var(--muted)]">Belum ada catatan konseling yang sesuai.</td></tr>
                ) : filteredKonseling.map((row) => (
                  <tr key={row.id} className="border-t border-[var(--border)] align-top">
                    <td className="px-4 py-3">
                      <div className="font-bold">{row.nama_siswa ?? `Siswa #${row.id_siswa}`}</div>
                      <div className="text-xs text-[var(--muted)]">NIS {row.nis ?? '-'}</div>
                    </td>
                    <td className="px-4 py-3 text-xs">
                      <div>{row.tanggal_konseling}</div>
                      <div className="mt-1 text-[var(--muted)]">{label(row.jenis_layanan)}</div>
                    </td>
                    <td className="max-w-xs px-4 py-3">
                      <div className="flex items-start gap-1.5 font-semibold">
                        {row.is_rahasia ? <LockKeyhole size={13} className="mt-0.5 shrink-0 text-amber-600" /> : null}
                        <span>{row.topik_bahasan}</span>
                      </div>
                      {canReadConfidential && row.rencana_tindak_lanjut && <div className="mt-1 text-xs text-[var(--muted)]">Tindak lanjut: {row.rencana_tindak_lanjut}</div>}
                    </td>
                    <td className="px-4 py-3 text-xs">{row.nama_guru_bk ?? '-'}</td>
                    <td className="px-4 py-3">
                      <div className="flex flex-wrap gap-1">
                        <Badge tone={statusTone(row.status_kasus)}>{label(row.status_kasus)}</Badge>
                        <Badge tone={urgencyTone(row.tingkat_urgensi)}>{label(row.tingkat_urgensi)}</Badge>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'kedisiplinan' && (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-2">
            <span>Rekapitulasi Poin Kedisiplinan Siswa</span>
            <span className="text-[11px] font-normal text-[var(--muted)]">Ambang SP1 {data.thresholds.sp1} • SP2 {data.thresholds.sp2} • SP3 {data.thresholds.sp3} poin</span>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Siswa</th>
                  <th className="px-4 py-2">Kelas</th>
                  <th className="px-4 py-2">Pelanggaran</th>
                  <th className="px-4 py-2">Prestasi</th>
                  <th className="px-4 py-2">Total Catatan</th>
                  <th className="px-4 py-2">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredRekap.length === 0 ? (
                  <tr><td colSpan={6} className="px-4 py-8 text-center text-[var(--muted)]">Belum ada rekap kedisiplinan pada periode aktif.</td></tr>
                ) : filteredRekap.map((row) => (
                  <tr key={row.id_siswa} className="border-t border-[var(--border)]">
                    <td className="px-4 py-3">
                      <div className="font-bold">{row.nama_siswa}</div>
                      <div className="text-xs text-[var(--muted)]">NIS {row.nis}</div>
                    </td>
                    <td className="px-4 py-3 text-xs">{row.nama_kelas ?? '-'}</td>
                    <td className="px-4 py-3 font-bold text-red-600 dark:text-red-400">{row.poin_pelanggaran}</td>
                    <td className="px-4 py-3 font-bold text-emerald-600 dark:text-emerald-400">{row.poin_prestasi}</td>
                    <td className="px-4 py-3 text-xs">{row.total_catatan}</td>
                    <td className="px-4 py-3"><Badge tone={sanctionTone(row.status_sanksi)}>{row.status_sanksi}</Badge></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {canWrite && (
        <Dialog open={formOpen} onClose={() => setFormOpen(false)} title="Catatan Konseling Baru">
        <form onSubmit={submitForm} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
          <div className="grid gap-3 sm:grid-cols-2">
            <label className="space-y-1 text-xs font-semibold">
              <span>Siswa</span>
              <select required className={fieldClass} value={form.id_siswa} onChange={(event) => updateForm('id_siswa', event.target.value)}>
                <option value="">Pilih siswa</option>
                {data.siswa_options.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}{student.nama_kelas ? ` (${student.nama_kelas})` : ''}</option>)}
              </select>
            </label>
            <label className="space-y-1 text-xs font-semibold">
              <span>Tanggal Konseling</span>
              <Input required type="date" value={form.tanggal_konseling} onChange={(event) => updateForm('tanggal_konseling', event.target.value)} />
            </label>
          </div>

          {boot.user.role === 'admin' && data.guru_options.length > 0 && (
            <label className="block space-y-1 text-xs font-semibold">
              <span>Guru BK Penanggung Jawab</span>
              <select className={fieldClass} value={form.id_guru_bk} onChange={(event) => updateForm('id_guru_bk', event.target.value)}>
                <option value="">Administrator (tanpa penugasan guru)</option>
                {data.guru_options.map((guru) => <option key={guru.id_guru} value={guru.id_guru}>{guru.nama_guru}</option>)}
              </select>
            </label>
          )}

          <div className="grid gap-3 sm:grid-cols-2">
            <label className="space-y-1 text-xs font-semibold">
              <span>Jenis Layanan</span>
              <select className={fieldClass} value={form.jenis_layanan} onChange={(event) => updateForm('jenis_layanan', event.target.value as JenisLayanan)}>
                <option value="konseling_pribadi">Konseling Pribadi</option>
                <option value="bimbingan_belajar">Bimbingan Belajar</option>
                <option value="konseling_sosial">Konseling Sosial</option>
                <option value="bimbingan_karir_kuliah">Bimbingan Karir / Kuliah</option>
                <option value="penjuruan_timteng_ptn">Penjurusan Timteng PTN</option>
                <option value="pemanggilan_ortu">Pemanggilan Orang Tua</option>
              </select>
            </label>
            <label className="space-y-1 text-xs font-semibold">
              <span>Status Kasus</span>
              <select className={fieldClass} value={form.status_kasus} onChange={(event) => updateForm('status_kasus', event.target.value as StatusKasus)}>
                <option value="dalam_proses">Dalam Proses</option>
                <option value="pantau_lanjutan">Pantau Lanjutan</option>
                <option value="tuntas_selesai">Tuntas / Selesai</option>
                <option value="alih_tangan_ahli">Alih Tangan Ahli</option>
              </select>
            </label>
          </div>

          <label className="block space-y-1 text-xs font-semibold">
            <span>Topik Bahasan</span>
            <Input required minLength={3} maxLength={255} placeholder="Ringkasan topik konseling" value={form.topik_bahasan} onChange={(event) => updateForm('topik_bahasan', event.target.value)} />
          </label>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Gejala / Masalah</span>
            <Textarea rows={2} value={form.gejala_masalah} onChange={(event) => updateForm('gejala_masalah', event.target.value)} />
          </label>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Analisis Latar Belakang</span>
            <Textarea rows={2} value={form.analisis_latar_belakang} onChange={(event) => updateForm('analisis_latar_belakang', event.target.value)} />
          </label>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Tindakan / Solusi</span>
            <Textarea rows={2} value={form.tindakan_solusi} onChange={(event) => updateForm('tindakan_solusi', event.target.value)} />
          </label>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Rencana Tindak Lanjut</span>
            <Textarea rows={2} value={form.rencana_tindak_lanjut} onChange={(event) => updateForm('rencana_tindak_lanjut', event.target.value)} />
          </label>

          <div className="grid gap-3 sm:grid-cols-2">
            <label className="space-y-1 text-xs font-semibold">
              <span>Tingkat Urgensi</span>
              <select className={fieldClass} value={form.tingkat_urgensi} onChange={(event) => updateForm('tingkat_urgensi', event.target.value as Urgensi)}>
                <option value="rendah">Rendah</option>
                <option value="sedang">Sedang</option>
                <option value="tinggi_kritis">Tinggi / Kritis</option>
              </select>
            </label>
            <label className="flex items-center gap-2 self-end rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold">
              <input type="checkbox" checked={form.is_rahasia} onChange={(event) => updateForm('is_rahasia', event.target.checked)} />
              <LockKeyhole size={13} /> Catatan rahasia
            </label>
          </div>

          {saveMut.error && <div role="alert" className="rounded-lg border border-red-500/40 bg-red-500/10 px-3 py-2 text-xs text-red-700 dark:text-red-300">{(saveMut.error as Error).message}</div>}
          <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
            <Button type="button" variant="outline" onClick={() => setFormOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveMut.isPending}>{saveMut.isPending ? 'Menyimpan…' : 'Simpan Catatan'}</Button>
          </div>
        </form>
        </Dialog>
      )}
    </div>
  )
}
