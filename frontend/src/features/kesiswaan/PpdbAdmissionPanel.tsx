import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, CheckCircle2, ClipboardCheck, Copy, KeyRound, Layers, Megaphone, ShieldCheck, UserCheck, UserPlus, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface ApplicantRow {
  id: number
  no_peserta: string
  gelombang_id: number
  jalur_id: number
  nama_gelombang: string | null
  nama_jalur: string | null
  nisn: string
  nik: string | null
  nama_lengkap: string
  jenis_kelamin: string
  tempat_lahir: string | null
  tanggal_lahir: string | null
  sekolah_asal: string | null
  no_hp: string
  status_bayar: string
  status_berkas: string
  nilai_tes: string | null
  status_kelulusan: string
  status_daftar_ulang: string
  id_siswa_migrasi: number | null
  kelas_diterima: string | null
  migrated_at: string | null
  stage: string
  stage_label: string
  total_berkas: number
  referral_code?: string | null
  referrer_nama?: string | null
  referrer_kode?: string | null
  komisi_status?: string | null
}

interface PromotionResult {
  id_siswa: number
  nis: string
  username: string
  nama_lengkap: string
  accounts?: {
    student?: {
      ok: boolean
      username?: string
      nama?: string
      temporary_password?: string
      error?: string
    } | null
    parents?: Array<{
      username: string
      hubungan: string
      temporary_password: string | null
      existing: boolean
    }>
  }
}

interface PlacementClass {
  id_kelas: number
  nama_kelas: string
  kode_kelas?: string | null
  level_id?: number
  id_tp?: number
  id_smt?: number
  tahun?: string | null
  nama_smt?: string | null
  nama_jurusan?: string | null
  total_siswa: number
  max_capacity: number
  remaining_capacity: number
  over_capacity: boolean
}

interface ApplicantsPayload {
  items: ApplicantRow[]
  summary: {
    total: number
    calon_pendaftar: number
    diproses: number
    diterima: number
    menunggu_daftar_ulang: number
    siap_promosi: number
    siswa_resmi: number
    cadangan: number
    tidak_lulus: number
  }
  gelombang: Array<{ id: number; nama: string }>
  jalur: Array<{ id: number; nama: string }>
  classes: PlacementClass[]
  rombel_capacity?: { max_capacity: number; jenjang_label: string; regulasi: string }
  periods?: {
    tp: Array<{ id_tp: number; tahun: string; active: number }>
    smt: Array<{ id_smt: number; smt: string; nama_smt: string; active: number }>
    active_tp_id: number
    active_smt_id: number
    selected_tp_id: number
    selected_smt_id: number
  }
  permissions: string[]
  can_view_pii: boolean
}

interface BatchPromotionResult {
  mode: string
  promoted_count: number
  failed_count: number
  promoted: Array<{
    peserta_id: number
    nama_lengkap: string
    jenis_kelamin: string
    id_siswa: number
    nis: string
    id_kelas: number
    nama_kelas: string
    username: string
    accounts?: PromotionResult['accounts']
  }>
  failed: Array<{
    peserta_id: number
    nama_lengkap: string
    code: string
    message: string
  }>
}

interface DuplicateMatch {
  reason: string
  field: string
  student: { id_siswa: number; nis: string; nisn: string; nik: string; nama: string; tanggal_lahir: string | null }
}

interface PromotionPreviewPayload {
  peserta: ApplicantRow & { alamat_lengkap?: string; nama_ayah?: string; nama_ibu?: string }
  stage: string
  stage_label: string
  eligible: boolean
  needs_dual_approval: boolean
  checks: Record<string, { passed: boolean; label: string }>
  duplicate_check: {
    has_blocking_duplicate: boolean
    has_potential_duplicate: boolean
    blocking_matches: DuplicateMatch[]
    potential_matches: DuplicateMatch[]
  }
}

const stageMeta: Array<{ key: string; label: string; tone: 'neutral' | 'info' | 'warning' | 'success' | 'danger' }> = [
  { key: 'all', label: 'Semua', tone: 'neutral' },
  { key: 'calon_pendaftar', label: 'Calon Pendaftar', tone: 'neutral' },
  { key: 'diproses', label: 'Sedang Diproses', tone: 'info' },
  { key: 'diterima', label: 'Diterima', tone: 'info' },
  { key: 'menunggu_daftar_ulang', label: 'Menunggu Daftar Ulang', tone: 'warning' },
  { key: 'siap_promosi', label: 'Siap Dikonversi', tone: 'success' },
  { key: 'siswa_resmi', label: 'Peserta Didik Resmi', tone: 'success' },
]

function stageTone(stage: string): 'neutral' | 'info' | 'warning' | 'success' | 'danger' {
  if (stage === 'siswa_resmi' || stage === 'siap_promosi') return 'success'
  if (stage === 'menunggu_daftar_ulang' || stage === 'cadangan') return 'warning'
  if (stage === 'diproses') return 'info'
  if (stage === 'tidak_lulus') return 'danger'
  return 'neutral'
}

export default function PpdbAdmissionPanel() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [stage, setStage] = useState('all')
  const [search, setSearch] = useState('')
  const [waveId, setWaveId] = useState(0)
  const [targetTpId, setTargetTpId] = useState(0)
  const [targetSmtId, setTargetSmtId] = useState(0)

  const [selectTarget, setSelectTarget] = useState<ApplicantRow | null>(null)
  const [selectStatus, setSelectStatus] = useState('lulus')
  const [selectNote, setSelectNote] = useState('')

  const [duTarget, setDuTarget] = useState<ApplicantRow | null>(null)
  const [duNote, setDuNote] = useState('')

  const [promoteTarget, setPromoteTarget] = useState<ApplicantRow | null>(null)
  const [targetClassId, setTargetClassId] = useState(0)
  const [promoteNote, setPromoteNote] = useState('')
  const [confirmChecked, setConfirmChecked] = useState(false)
  const [promotedResult, setPromotedResult] = useState<PromotionResult | null>(null)

  const [selectedIds, setSelectedIds] = useState<number[]>([])
  const [batchOpen, setBatchOpen] = useState(false)
  const [batchMode, setBatchMode] = useState<'single' | 'balanced'>('balanced')
  const [batchClassIds, setBatchClassIds] = useState<number[]>([])
  const [batchNote, setBatchNote] = useState('')
  const [batchConfirm, setBatchConfirm] = useState(false)
  const [batchResult, setBatchResult] = useState<BatchPromotionResult | null>(null)

  const query = new URLSearchParams()
  if (stage !== 'all') query.set('stage', stage)
  if (search.trim()) query.set('q', search.trim())
  if (waveId > 0) query.set('gelombang_id', String(waveId))
  if (targetTpId > 0) query.set('target_tp_id', String(targetTpId))
  if (targetSmtId > 0) query.set('target_smt_id', String(targetSmtId))

  const listQuery = useQuery({
    queryKey: ['ppdb-gov-applicants', query.toString()],
    queryFn: async () => (await apiFetch<ApplicantsPayload>(`/ppdb/applicants?${query.toString()}`)).data,
  })

  const previewQuery = useQuery({
    queryKey: ['ppdb-gov-preview', promoteTarget?.id ?? 0],
    queryFn: async () => (await apiFetch<PromotionPreviewPayload>(`/ppdb/promotion/preview?peserta_id=${promoteTarget?.id}`)).data,
    enabled: Boolean(promoteTarget),
  })

  const invalidate = () => {
    qc.invalidateQueries({ queryKey: ['ppdb-gov-applicants'] })
    qc.invalidateQueries({ queryKey: ['ppdb-gov-preview'] })
    qc.invalidateQueries({ queryKey: ['ppdb-referrals'] })
    qc.invalidateQueries({ queryKey: ['master-list'] })
    qc.invalidateQueries({ queryKey: ['master-stats'] })
  }

  const verifyPaymentMut = useMutation({
    mutationFn: ({ pesertaId, aksi }: { pesertaId: number; aksi: 'setuju' | 'tolak' }) =>
      apiFetch('/ppdb/payment/verify', { method: 'POST', body: { peserta_id: pesertaId, aksi } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const selectionMut = useMutation({
    mutationFn: () =>
      apiFetch('/ppdb/selection/decide', {
        method: 'POST',
        body: { peserta_id: selectTarget?.id, status_kelulusan: selectStatus, catatan_seleksi: selectNote },
      }),
    onSuccess: (res) => { toast(res.message, 'success'); setSelectTarget(null); setSelectNote(''); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const daftarUlangMut = useMutation({
    mutationFn: () =>
      apiFetch('/ppdb/daftar-ulang/verify', {
        method: 'POST',
        body: { peserta_id: duTarget?.id, status_daftar_ulang: 'selesai', catatan: duNote },
      }),
    onSuccess: (res) => { toast(res.message, 'success'); setDuTarget(null); setDuNote(''); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const promoteMut = useMutation({
    mutationFn: () =>
      apiFetch<Omit<PromotionResult, 'nama_lengkap'>>('/ppdb/promotion/execute', {
        method: 'POST',
        body: {
          peserta_id: promoteTarget?.id,
          id_kelas: targetClassId,
          confirm_promotion: confirmChecked,
          catatan: promoteNote,
        },
      }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      if (res.data) {
        setPromotedResult({
          ...res.data,
          nama_lengkap: promoteTarget?.nama_lengkap ?? '',
        })
      }
      setPromoteTarget(null)
      setTargetClassId(0)
      setPromoteNote('')
      setConfirmChecked(false)
      invalidate()
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const batchPromoteMut = useMutation({
    mutationFn: () =>
      apiFetch<BatchPromotionResult>('/ppdb/promotion/batch', {
        method: 'POST',
        body: {
          peserta_ids: selectedIds,
          class_ids: batchMode === 'single' ? batchClassIds.slice(0, 1) : batchClassIds,
          mode: batchMode,
          confirm_promotion: batchConfirm,
          catatan: batchNote,
        },
      }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      if (res.data) setBatchResult(res.data)
      setBatchOpen(false)
      setSelectedIds([])
      setBatchConfirm(false)
      setBatchNote('')
      invalidate()
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const copyText = async (label: string, text: string) => {
    try {
      await navigator.clipboard.writeText(text)
      toast(`${label} disalin ke clipboard.`, 'success')
    } catch {
      toast(text, 'info')
    }
  }

  if (listQuery.isLoading) {
    return <Card className="p-5 text-sm text-[var(--muted)]">Memuat pipeline penerimaan &amp; promosi peserta didik…</Card>
  }
  if (listQuery.isError) {
    return <Card className="p-5 text-sm text-red-600">{(listQuery.error as Error).message}</Card>
  }

  const data = listQuery.data!
  const perms = new Set(data.permissions)
  const canPay = perms.has('ppdb.payment.verify')
  const canSelect = perms.has('ppdb.selection.approve')
  const canDu = perms.has('ppdb.document.verify') || perms.has('ppdb.matriculation.execute')
  const canPromote = perms.has('ppdb.matriculation.execute')

  const eligibleRows = data.items.filter((r) => !r.id_siswa_migrasi && r.stage === 'siap_promosi')
  const selectedSet = new Set(selectedIds)
  const allEligibleSelected = eligibleRows.length > 0 && eligibleRows.every((r) => selectedSet.has(r.id))
  const toggleSelectRow = (id: number) => {
    setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]))
  }
  const toggleSelectAllEligible = () => {
    if (allEligibleSelected) setSelectedIds([])
    else setSelectedIds(eligibleRows.map((r) => r.id))
  }
  const openBatchDialog = () => {
    setBatchClassIds(data.classes.length > 1 ? data.classes.slice(0, 2).map((c) => c.id_kelas) : data.classes.map((c) => c.id_kelas))
    setBatchMode(data.classes.length > 1 ? 'balanced' : 'single')
    setBatchConfirm(false)
    setBatchNote('')
    setBatchOpen(true)
  }
  const toggleBatchClass = (cid: number) => {
    setBatchClassIds((prev) => (prev.includes(cid) ? prev.filter((x) => x !== cid) : [...prev, cid]))
  }
  const effectiveTpId = targetTpId > 0 ? targetTpId : (data.periods?.selected_tp_id ?? 0)
  const effectiveSmtId = targetSmtId > 0 ? targetSmtId : (data.periods?.selected_smt_id ?? 0)
  const selectedBatchClasses = data.classes.filter((c) => batchClassIds.includes(c.id_kelas))
  const totalBatchRemaining = selectedBatchClasses.reduce((acc, c) => acc + c.remaining_capacity, 0)

  const countFor = (key: string) => {
    if (key === 'all') return data.summary.total
    return (data.summary as Record<string, number>)[key] ?? 0
  }

  return (
    <div className="space-y-4">
      <Card className="p-4">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div className="flex items-center gap-2 text-sm font-bold">
              <ShieldCheck size={16} className="text-teal-nos" />
              Tata Kelola Penerimaan &amp; Promosi Peserta Didik (PPDB/SPMB)
            </div>
            <p className="mt-1 text-xs text-[var(--muted)]">
              Calon pendaftar dan status Diterima dipisahkan dari Master Siswa. Promosi menjadi Peserta Didik Resmi hanya terjadi setelah Daftar Ulang diverifikasi, pemeriksaan duplikasi lolos, dan petugas melakukan konfirmasi final.
            </p>
          </div>
          <div className="flex flex-wrap gap-2">
            <select
              value={waveId}
              onChange={(e) => setWaveId(Number(e.target.value))}
              className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs"
            >
              <option value={0}>Semua Gelombang</option>
              {data.gelombang.map((g) => (
                <option key={g.id} value={g.id}>{g.nama}</option>
              ))}
            </select>
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Cari nama, NISN, no. peserta…"
              className="w-56 text-xs"
            />
          </div>
        </div>

        {/* 6-Stage Visual Pipeline Filter */}
        <div className="mt-4 grid gap-2 sm:grid-cols-3 lg:grid-cols-7">
          {stageMeta.map((s) => {
            const active = stage === s.key
            return (
              <button
                key={s.key}
                type="button"
                onClick={() => setStage(s.key)}
                className={`rounded-xl border p-2.5 text-left transition ${
                  active
                    ? 'border-teal-nos bg-teal-nos/10 ring-1 ring-teal-nos'
                    : 'border-[var(--border)] bg-[var(--surface)] hover:border-teal-nos/50'
                }`}
              >
                <div className="text-[11px] font-semibold text-[var(--muted)]">{s.label}</div>
                <div className="mt-1 text-lg font-extrabold">{countFor(s.key)}</div>
              </button>
            )
          })}
        </div>
      </Card>

      {!data.can_view_pii ? (
        <Card className="p-5 text-xs text-[var(--muted)]">
          Anda hanya memiliki akses ringkasan statistik PPDB (izin <code>ppdb.applicant.view_pii</code> diperlukan untuk melihat daftar data pribadi pendaftar).
        </Card>
      ) : (
        <>
          {canPromote && (eligibleRows.length > 0 || selectedIds.length > 0) && (
            <Card className="flex flex-wrap items-center justify-between gap-3 border-teal-nos/30 bg-teal-nos/5 p-3 text-xs">
              <div className="flex flex-wrap items-center gap-2">
                <Users size={15} className="text-teal-nos" />
                <span className="font-bold">Penempatan Kelas Massal:</span>
                <span className="text-[var(--muted)]">
                  {selectedIds.length > 0
                    ? `${selectedIds.length} pendaftar siap dikonversi dipilih.`
                    : `Centang pendaftar berstatus "Siap Dikonversi" (${eligibleRows.length} tersedia) untuk ditempatkan ke rombel sekaligus.`}
                </span>
              </div>
              <div className="flex flex-wrap items-center gap-2">
                {eligibleRows.length > 0 && (
                  <Button size="sm" variant="outline" onClick={toggleSelectAllEligible}>
                    {allEligibleSelected ? 'Batal Pilih Semua' : `Pilih Semua (${eligibleRows.length})`}
                  </Button>
                )}
                <Button size="sm" disabled={selectedIds.length === 0} onClick={openBatchDialog}>
                  <Layers size={13} /> Tempatkan &amp; Promosikan ({selectedIds.length})
                </Button>
              </div>
            </Card>
          )}

        <Card className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="border-b border-[var(--border)] bg-black/[0.02] text-[11px] uppercase tracking-wide text-[var(--muted)] dark:bg-white/[0.03]">
              <tr>
                {canPromote && (
                  <th className="w-8 p-3">
                    <input
                      type="checkbox"
                      checked={allEligibleSelected}
                      disabled={eligibleRows.length === 0}
                      onChange={toggleSelectAllEligible}
                      title="Pilih semua pendaftar siap dikonversi"
                    />
                  </th>
                )}
                <th className="p-3">Pendaftar</th>
                <th className="p-3">Gelombang / Jalur</th>
                <th className="p-3">Tahap Tata Kelola</th>
                <th className="p-3">Bayar &amp; Daftar Ulang</th>
                <th className="p-3 text-right">Aksi Terotorisasi</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--border)]">
              {data.items.length === 0 && (
                <tr>
                  <td colSpan={canPromote ? 6 : 5} className="p-6 text-center text-[var(--muted)]">
                    Tidak ada pendaftar pada tahap ini.
                  </td>
                </tr>
              )}
              {data.items.map((row) => {
                const isEligible = !row.id_siswa_migrasi && row.stage === 'siap_promosi'
                return (
                <tr key={row.id} className="hover:bg-black/[0.015] dark:hover:bg-white/[0.02]">
                  {canPromote && (
                    <td className="p-3">
                      {isEligible ? (
                        <input
                          type="checkbox"
                          checked={selectedSet.has(row.id)}
                          onChange={() => toggleSelectRow(row.id)}
                        />
                      ) : null}
                    </td>
                  )}
                  <td className="p-3">
                    <div className="font-bold">{row.nama_lengkap}</div>
                    <div className="text-[11px] text-[var(--muted)]">
                      {row.no_peserta} • NISN: {row.nisn || '-'} {row.nik ? `• NIK: ${row.nik}` : ''}
                    </div>
                    {(row.referrer_kode || row.referral_code) && (
                      <div className="mt-1 inline-flex items-center gap-1 rounded bg-teal-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-teal-700 dark:text-teal-300">
                        <Megaphone size={10} /> Ref: {row.referrer_kode || row.referral_code}{row.referrer_nama ? ` (${row.referrer_nama})` : ''}
                      </div>
                    )}
                  </td>
                  <td className="p-3">
                    <div>{row.nama_gelombang || '-'}</div>
                    <div className="text-[11px] text-[var(--muted)]">{row.nama_jalur || '-'}</div>
                  </td>
                  <td className="p-3">
                    <Badge tone={stageTone(row.stage)}>{row.stage_label}</Badge>
                    {row.id_siswa_migrasi && (
                      <div className="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                        ID Master Siswa: #{row.id_siswa_migrasi} {row.kelas_diterima ? `(${row.kelas_diterima})` : ''}
                      </div>
                    )}
                  </td>
                  <td className="p-3">
                    <div className="flex flex-wrap gap-1">
                      <Badge tone={row.status_bayar === 'lunas' || row.status_bayar === 'gratis' ? 'success' : 'warning'}>
                        Bayar: {row.status_bayar}
                      </Badge>
                      <Badge tone={row.status_daftar_ulang === 'selesai' ? 'success' : 'neutral'}>
                        Daftar Ulang: {row.status_daftar_ulang}
                      </Badge>
                    </div>
                  </td>
                  <td className="p-3">
                    <div className="flex flex-wrap justify-end gap-1.5">
                      {!row.id_siswa_migrasi && canPay && row.status_bayar !== 'lunas' && row.status_bayar !== 'gratis' && (
                        <Button size="sm" variant="outline" onClick={() => verifyPaymentMut.mutate({ pesertaId: row.id, aksi: 'setuju' })}>
                          <CheckCircle2 size={12} /> Sahkan Bayar
                        </Button>
                      )}
                      {!row.id_siswa_migrasi && canSelect && (
                        <Button size="sm" variant="outline" onClick={() => { setSelectTarget(row); setSelectStatus(row.status_kelulusan === 'proses' ? 'lulus' : row.status_kelulusan) }}>
                          <ClipboardCheck size={12} /> Seleksi
                        </Button>
                      )}
                      {!row.id_siswa_migrasi && canDu && row.status_kelulusan === 'lulus' && row.status_daftar_ulang !== 'selesai' && (
                        <Button size="sm" variant="outline" onClick={() => { setDuTarget(row); setDuNote('') }}>
                          <UserCheck size={12} /> Verifikasi Daftar Ulang
                        </Button>
                      )}
                      {!row.id_siswa_migrasi && canPromote && row.stage === 'siap_promosi' && (
                        <Button size="sm" onClick={() => { setPromoteTarget(row); setTargetClassId(data.classes[0]?.id_kelas ?? 0); setConfirmChecked(false); setPromoteNote('') }}>
                          <UserPlus size={12} /> Promosikan ke Master Siswa
                        </Button>
                      )}
                    </div>
                  </td>
                </tr>
                )
              })}
            </tbody>
          </table>
        </Card>
        </>
      )}

      {/* Selection Dialog */}
      <Dialog open={Boolean(selectTarget)} onClose={() => setSelectTarget(null)} title={`Keputusan Seleksi — ${selectTarget?.nama_lengkap ?? ''}`}>
        <div className="space-y-3 text-xs">
          <div className="rounded-lg border border-blue-500/30 bg-blue-500/5 p-2.5 text-blue-700 dark:text-blue-300">
            Status <strong>Diterima (LULUS)</strong> tidak otomatis membuat data di Master Siswa. Pendaftar wajib menyelesaikan tahap Daftar Ulang dan konfirmasi final terlebih dahulu.
          </div>
          <label className="block font-semibold">
            Keputusan Seleksi
            <select value={selectStatus} onChange={(e) => setSelectStatus(e.target.value)} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs">
              <option value="lulus">Diterima (Lulus)</option>
              <option value="cadangan">Cadangan</option>
              <option value="tidak_lulus">Tidak Lulus</option>
              <option value="proses">Kembali ke Proses</option>
            </select>
          </label>
          <label className="block font-semibold">
            Catatan Seleksi
            <Input className="mt-1" value={selectNote} onChange={(e) => setSelectNote(e.target.value)} placeholder="Opsional" />
          </label>
          <div className="flex justify-end gap-2 pt-2">
            <Button size="sm" variant="outline" onClick={() => setSelectTarget(null)}>Batal</Button>
            <Button size="sm" disabled={selectionMut.isPending} onClick={() => selectionMut.mutate()}>
              {selectionMut.isPending ? 'Menyimpan…' : 'Simpan Keputusan'}
            </Button>
          </div>
        </div>
      </Dialog>

      {/* Daftar Ulang Verification Dialog */}
      <Dialog open={Boolean(duTarget)} onClose={() => setDuTarget(null)} title={`Verifikasi Daftar Ulang — ${duTarget?.nama_lengkap ?? ''}`}>
        <div className="space-y-3 text-xs">
          <p className="text-[var(--muted)]">
            Pastikan seluruh berkas fisik/digital dan kewajiban daftar ulang Ananda <strong>{duTarget?.nama_lengkap}</strong> telah terpenuhi. Setelah diverifikasi, pendaftar akan masuk tahap <strong>Siap Dikonversi Menjadi Siswa</strong>.
          </p>
          <label className="block font-semibold">
            Catatan Verifikasi Daftar Ulang
            <Input className="mt-1" value={duNote} onChange={(e) => setDuNote(e.target.value)} placeholder="Mis. Berkas KK & Akta asli terverifikasi" />
          </label>
          <div className="flex justify-end gap-2 pt-2">
            <Button size="sm" variant="outline" onClick={() => setDuTarget(null)}>Batal</Button>
            <Button size="sm" disabled={daftarUlangMut.isPending} onClick={() => daftarUlangMut.mutate()}>
              {daftarUlangMut.isPending ? 'Memverifikasi…' : 'Sahkan Daftar Ulang'}
            </Button>
          </div>
        </div>
      </Dialog>

      {/* Explicit Final Promotion Confirmation Dialog */}
      <Dialog open={Boolean(promoteTarget)} onClose={() => setPromoteTarget(null)} wide title={`Konfirmasi Final Promosi ke Master Siswa — ${promoteTarget?.nama_lengkap ?? ''}`}>
        <div className="space-y-3 text-xs">
          {previewQuery.isLoading && <div className="text-[var(--muted)]">Memeriksa kelayakan dan duplikasi identitas di Master Siswa…</div>}
          {previewQuery.data && (
            <>
              <div className="rounded-lg border border-[var(--border)] p-3">
                <div className="font-bold">Data Terverifikasi yang Akan Ditransfer (Tanpa Input Ulang)</div>
                <div className="mt-2 grid gap-1.5 sm:grid-cols-2 text-[11px]">
                  <div><span className="text-[var(--muted)]">No. Peserta:</span> <strong>{previewQuery.data.peserta.no_peserta}</strong></div>
                  <div><span className="text-[var(--muted)]">Nama Lengkap:</span> <strong>{previewQuery.data.peserta.nama_lengkap}</strong></div>
                  <div><span className="text-[var(--muted)]">NISN:</span> <strong>{previewQuery.data.peserta.nisn || '-'}</strong></div>
                  <div><span className="text-[var(--muted)]">NIK:</span> <strong>{previewQuery.data.peserta.nik || '-'}</strong></div>
                  <div><span className="text-[var(--muted)]">Sekolah Asal:</span> <strong>{previewQuery.data.peserta.sekolah_asal || '-'}</strong></div>
                  <div><span className="text-[var(--muted)]">Orang Tua:</span> <strong>{previewQuery.data.peserta.nama_ayah || '-'} / {previewQuery.data.peserta.nama_ibu || '-'}</strong></div>
                </div>
              </div>

              <div className="rounded-lg border border-[var(--border)] p-3">
                <div className="font-bold">Checklist Tata Kelola &amp; Pemeriksaan Duplikasi</div>
                <ul className="mt-2 space-y-1">
                  {Object.entries(previewQuery.data.checks).map(([key, c]) => (
                    <li key={key} className={`flex items-center gap-2 ${c.passed ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600'}`}>
                      <span>{c.passed ? '✓' : '✕'}</span>
                      <span>{c.label}</span>
                    </li>
                  ))}
                </ul>
              </div>

              {previewQuery.data.duplicate_check.has_blocking_duplicate && (
                <div className="rounded-lg border border-red-500/40 bg-red-500/10 p-3 text-red-700 dark:text-red-300">
                  <div className="flex items-center gap-1.5 font-bold"><AlertTriangle size={14} /> Duplikasi Identitas Terdeteksi (Promosi Diblokir)</div>
                  <ul className="mt-1 list-disc pl-5">
                    {previewQuery.data.duplicate_check.blocking_matches.map((m, idx) => (
                      <li key={idx}>{m.reason}: <strong>{m.student.nama}</strong> (NIS: {m.student.nis}, NISN: {m.student.nisn})</li>
                    ))}
                  </ul>
                </div>
              )}

              {previewQuery.data.duplicate_check.has_potential_duplicate && (
                <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-amber-700 dark:text-amber-300">
                  <div className="flex items-center gap-1.5 font-bold"><AlertTriangle size={14} /> Peringatan Kemiripan Data</div>
                  <ul className="mt-1 list-disc pl-5">
                    {previewQuery.data.duplicate_check.potential_matches.map((m, idx) => (
                      <li key={idx}>{m.reason}: <strong>{m.student.nama}</strong> (NIS: {m.student.nis}, Tgl Lahir: {m.student.tanggal_lahir || '-'})</li>
                    ))}
                  </ul>
                </div>
              )}

              {data.periods && (
                <div className="grid gap-3 sm:grid-cols-2 rounded-lg border border-[var(--border)] bg-black/[0.015] p-3 dark:bg-white/[0.02]">
                  <label className="block font-semibold">
                    Tahun Pelajaran (TP) Tujuan
                    <select
                      value={effectiveTpId}
                      onChange={(e) => { setTargetTpId(Number(e.target.value)); setTargetClassId(0) }}
                      className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs"
                    >
                      {data.periods.tp.map((tp) => (
                        <option key={tp.id_tp} value={tp.id_tp}>
                          TP {tp.tahun}{tp.active ? ' (Aktif)' : ''}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="block font-semibold">
                    Semester Tujuan
                    <select
                      value={effectiveSmtId}
                      onChange={(e) => { setTargetSmtId(Number(e.target.value)); setTargetClassId(0) }}
                      className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs"
                    >
                      {data.periods.smt.map((s) => (
                        <option key={s.id_smt} value={s.id_smt}>
                          {s.nama_smt}{s.active ? ' (Aktif)' : ''}
                        </option>
                      ))}
                    </select>
                  </label>
                </div>
              )}

              <div className="grid gap-3 sm:grid-cols-2">
                <label className="block font-semibold">
                  Rombel / Kelas Tujuan
                  <select value={targetClassId} onChange={(e) => setTargetClassId(Number(e.target.value))} className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs">
                    <option value={0}>Pilih kelas tujuan…</option>
                    {data.classes.map((c) => (
                      <option key={c.id_kelas} value={c.id_kelas}>
                        {c.nama_kelas} — {c.total_siswa}/{c.max_capacity} siswa (sisa {c.remaining_capacity}){c.over_capacity ? ' ⚠ Penuh' : ''}
                      </option>
                    ))}
                  </select>
                  {data.classes.length === 0 && (
                    <span className="mt-1 block text-[11px] font-normal text-amber-600">
                      Belum ada rombel pada TP/Semester ini. Buat rombel terlebih dahulu di Data Master → Kelas / Rombel.
                    </span>
                  )}
                </label>
                <label className="block font-semibold">
                  Catatan Promosi (Audit Trail)
                  <Input className="mt-1" value={promoteNote} onChange={(e) => setPromoteNote(e.target.value)} placeholder="Opsional" />
                </label>
              </div>

              <label className="flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/5 p-2.5">
                <input type="checkbox" checked={confirmChecked} onChange={(e) => setConfirmChecked(e.target.checked)} className="mt-0.5" />
                <span>Saya menyatakan data pendaftar dan daftar ulang telah terverifikasi dan menyetujui promosi permanen ke Master Peserta Didik NOS.</span>
              </label>

              <div className="flex justify-end gap-2 pt-2">
                <Button size="sm" variant="outline" onClick={() => setPromoteTarget(null)}>Batal</Button>
                <Button
                  size="sm"
                  disabled={!previewQuery.data.eligible || !targetClassId || !confirmChecked || promoteMut.isPending}
                  onClick={() => promoteMut.mutate()}
                >
                  {promoteMut.isPending ? 'Mempromosikan…' : 'Konfirmasi & Promosikan Menjadi Siswa'}
                </Button>
              </div>
            </>
          )}
        </div>
      </Dialog>

      {/* Auto-Provisioned Credentials Summary Dialog */}
      <Dialog open={Boolean(promotedResult)} onClose={() => setPromotedResult(null)} title="Promosi Berhasil &amp; Akun Login Siap Digunakan">
        {promotedResult && (
          <div className="space-y-3 text-xs">
            <div className="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-emerald-800 dark:text-emerald-200">
              <div className="flex items-center gap-1.5 font-bold">
                <CheckCircle2 size={15} /> {promotedResult.nama_lengkap} resmi terdaftar di Master Siswa (NIS: {promotedResult.nis})
              </div>
              <p className="mt-1 text-[11px]">Simpan atau bagikan kredensial sementara di bawah ini kepada siswa dan orang tua. Password sementara hanya ditampilkan sekali ini.</p>
            </div>

            {promotedResult.accounts?.student?.ok ? (
              <div className="rounded-lg border border-[var(--border)] p-3">
                <div className="flex items-center justify-between gap-2">
                  <span className="flex items-center gap-1.5 font-bold"><KeyRound size={13} className="text-teal-nos" /> Akun Portal Siswa</span>
                  {promotedResult.accounts.student.temporary_password && (
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => copyText('Kredensial siswa', `Akun Siswa ${promotedResult.nama_lengkap}\nUsername: ${promotedResult.accounts?.student?.username}\nPassword: ${promotedResult.accounts?.student?.temporary_password}`)}
                    >
                      <Copy size={11} /> Salin
                    </Button>
                  )}
                </div>
                <div className="mt-2 grid gap-1.5 sm:grid-cols-2">
                  <div><span className="text-[var(--muted)]">Username:</span> <code className="font-mono font-bold">{promotedResult.accounts.student.username}</code></div>
                  <div><span className="text-[var(--muted)]">Password Sementara:</span> <code className="font-mono font-bold text-teal-700 dark:text-teal-300">{promotedResult.accounts.student.temporary_password || '-'}</code></div>
                </div>
              </div>
            ) : (
              <div className="rounded-lg border border-[var(--border)] p-3 text-[var(--muted)]">
                Akun siswa: {promotedResult.accounts?.student?.error || `Username ${promotedResult.username} (dapat dikelola dari Master Siswa).`}
              </div>
            )}

            {promotedResult.accounts?.parents && promotedResult.accounts.parents.length > 0 && (
              <div className="rounded-lg border border-[var(--border)] p-3 space-y-2">
                <div className="font-bold">Akun Portal Orang Tua / Wali</div>
                {promotedResult.accounts.parents.map((p, idx) => (
                  <div key={idx} className="flex flex-wrap items-center justify-between gap-2 rounded bg-black/[0.02] px-2.5 py-1.5 dark:bg-white/[0.03]">
                    <div>
                      <span className="font-semibold capitalize">{p.hubungan}</span> • Username: <code className="font-mono font-bold">{p.username}</code>
                      {p.existing ? (
                        <span className="ml-2 text-[11px] text-[var(--muted)]">(akun sudah ada, ditautkan ke siswa ini)</span>
                      ) : (
                        <span className="ml-2">• Password: <code className="font-mono font-bold text-teal-700 dark:text-teal-300">{p.temporary_password}</code></span>
                      )}
                    </div>
                    {!p.existing && p.temporary_password && (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => copyText(`Kredensial ${p.hubungan}`, `Akun Orang Tua (${p.hubungan}) - ${promotedResult.nama_lengkap}\nUsername: ${p.username}\nPassword: ${p.temporary_password}`)}
                      >
                        <Copy size={11} /> Salin
                      </Button>
                    )}
                  </div>
                ))}
              </div>
            )}

            <div className="flex justify-end pt-1">
              <Button size="sm" onClick={() => setPromotedResult(null)}>Selesai</Button>
            </div>
          </div>
        )}
      </Dialog>

      {/* Batch Class Placement & Promotion Dialog */}
      <Dialog open={batchOpen} onClose={() => setBatchOpen(false)} wide title={`Penempatan Kelas & Promosi Massal (${selectedIds.length} Pendaftar)`}>
        <div className="space-y-3 text-xs">
          <div className="rounded-lg border border-blue-500/30 bg-blue-500/5 p-2.5 text-blue-800 dark:text-blue-200">
            Setiap siswa yang diproses tetap melewati pemeriksaan duplikasi NISN/NIK, integritas TP/Semester rombel, pembaruan Buku Induk, dan pembuatan akun Siswa &amp; Orang Tua otomatis.
          </div>

          {data.periods && (
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="block font-semibold">
                Tahun Pelajaran (TP) Tujuan
                <select
                  value={effectiveTpId}
                  onChange={(e) => { setTargetTpId(Number(e.target.value)); setBatchClassIds([]) }}
                  className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs"
                >
                  {data.periods.tp.map((tp) => (
                    <option key={tp.id_tp} value={tp.id_tp}>TP {tp.tahun}{tp.active ? ' (Aktif)' : ''}</option>
                  ))}
                </select>
              </label>
              <label className="block font-semibold">
                Semester Tujuan
                <select
                  value={effectiveSmtId}
                  onChange={(e) => { setTargetSmtId(Number(e.target.value)); setBatchClassIds([]) }}
                  className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-xs"
                >
                  {data.periods.smt.map((s) => (
                    <option key={s.id_smt} value={s.id_smt}>{s.nama_smt}{s.active ? ' (Aktif)' : ''}</option>
                  ))}
                </select>
              </label>
            </div>
          )}

          <div className="grid gap-2 sm:grid-cols-2">
            <button
              type="button"
              onClick={() => setBatchMode('balanced')}
              className={`rounded-xl border p-3 text-left transition ${batchMode === 'balanced' ? 'border-teal-nos bg-teal-nos/10 ring-1 ring-teal-nos' : 'border-[var(--border)]'}`}
            >
              <div className="font-bold">Bagi Rata Otomatis (Rekomendasi)</div>
              <div className="mt-0.5 text-[11px] text-[var(--muted)]">Distribusikan ke beberapa rombel sekaligus, seimbang L/P &amp; mengutamakan rombel yang paling sedikit siswanya.</div>
            </button>
            <button
              type="button"
              onClick={() => { setBatchMode('single'); setBatchClassIds((prev) => prev.slice(0, 1)) }}
              className={`rounded-xl border p-3 text-left transition ${batchMode === 'single' ? 'border-teal-nos bg-teal-nos/10 ring-1 ring-teal-nos' : 'border-[var(--border)]'}`}
            >
              <div className="font-bold">Satu Kelas Tujuan</div>
              <div className="mt-0.5 text-[11px] text-[var(--muted)]">Tempatkan seluruh pendaftar terpilih ke satu rombel yang sama.</div>
            </button>
          </div>

          <div className="rounded-lg border border-[var(--border)] p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <span className="font-bold">
                {batchMode === 'balanced' ? 'Pilih Rombel Tujuan (bisa lebih dari 1)' : 'Pilih 1 Rombel Tujuan'}
              </span>
              {selectedBatchClasses.length > 0 && (
                <span className={`text-[11px] font-semibold ${totalBatchRemaining < selectedIds.length ? 'text-amber-600' : 'text-emerald-600'}`}>
                  Sisa kuota ideal: {totalBatchRemaining} kursi untuk {selectedIds.length} siswa
                </span>
              )}
            </div>
            {data.classes.length === 0 ? (
              <div className="mt-2 text-amber-600">Belum ada rombel pada TP/Semester ini. Buat rombel terlebih dahulu di Data Master → Kelas / Rombel.</div>
            ) : (
              <div className="mt-2 grid max-h-44 gap-2 overflow-y-auto sm:grid-cols-2">
                {data.classes.map((c) => {
                  const checked = batchClassIds.includes(c.id_kelas)
                  return (
                    <label
                      key={c.id_kelas}
                      className={`flex cursor-pointer items-center justify-between rounded-lg border px-2.5 py-2 ${checked ? 'border-teal-nos bg-teal-nos/10' : 'border-[var(--border)]'}`}
                    >
                      <span className="flex items-center gap-2">
                        <input
                          type={batchMode === 'single' ? 'radio' : 'checkbox'}
                          name="batch-class"
                          checked={checked}
                          onChange={() => batchMode === 'single' ? setBatchClassIds([c.id_kelas]) : toggleBatchClass(c.id_kelas)}
                        />
                        <span className="font-semibold">{c.nama_kelas}</span>
                      </span>
                      <span className={`text-[11px] ${c.over_capacity ? 'font-bold text-amber-600' : 'text-[var(--muted)]'}`}>
                        {c.total_siswa}/{c.max_capacity}
                      </span>
                    </label>
                  )
                })}
              </div>
            )}
          </div>

          <label className="block font-semibold">
            Catatan Penempatan Massal (Audit Trail)
            <Input className="mt-1" value={batchNote} onChange={(e) => setBatchNote(e.target.value)} placeholder="Opsional, mis. Penempatan kelas awal Gelombang 1" />
          </label>

          <label className="flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/5 p-2.5">
            <input type="checkbox" checked={batchConfirm} onChange={(e) => setBatchConfirm(e.target.checked)} className="mt-0.5" />
            <span>Saya menyatakan {selectedIds.length} pendaftar terpilih telah lolos verifikasi daftar ulang dan menyetujui penempatan kelas serta promosi permanen ke Master Siswa.</span>
          </label>

          <div className="flex justify-end gap-2 pt-1">
            <Button size="sm" variant="outline" onClick={() => setBatchOpen(false)}>Batal</Button>
            <Button
              size="sm"
              disabled={batchClassIds.length === 0 || !batchConfirm || batchPromoteMut.isPending}
              onClick={() => batchPromoteMut.mutate()}
            >
              {batchPromoteMut.isPending ? 'Memproses Penempatan…' : `Eksekusi Penempatan (${selectedIds.length} Siswa)`}
            </Button>
          </div>
        </div>
      </Dialog>

      {/* Batch Promotion Summary & Credentials Dialog */}
      <Dialog open={Boolean(batchResult)} onClose={() => setBatchResult(null)} wide title="Ringkasan Penempatan Kelas &amp; Akun Login Massal">
        {batchResult && (
          <div className="space-y-3 text-xs">
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-emerald-800 dark:text-emerald-200">
              <div className="font-bold">
                {batchResult.promoted_count} siswa berhasil ditempatkan ke rombel{batchResult.failed_count > 0 ? `, ${batchResult.failed_count} dilewati` : ''}.
              </div>
              {batchResult.promoted.length > 0 && (
                <Button
                  size="sm"
                  variant="outline"
                  onClick={() => {
                    const lines = batchResult.promoted.map((p) => {
                      const sPass = p.accounts?.student?.temporary_password || '-'
                      const pInfo = (p.accounts?.parents ?? []).map((par) => `${par.hubungan}:${par.username}/${par.existing ? '(eksisting)' : par.temporary_password}`).join(', ')
                      return `${p.nama_lengkap} | Kelas: ${p.nama_kelas} | NIS: ${p.nis} | Siswa: ${p.username}/${sPass}${pInfo ? ` | Ortu: ${pInfo}` : ''}`
                    })
                    copyText('Daftar kredensial massal', lines.join('\n'))
                  }}
                >
                  <Copy size={12} /> Salin Semua Kredensial
                </Button>
              )}
            </div>

            {batchResult.promoted.length > 0 && (
              <div className="max-h-64 overflow-y-auto rounded-lg border border-[var(--border)]">
                <table className="w-full text-left text-xs">
                  <thead className="border-b border-[var(--border)] bg-black/[0.02] text-[11px] uppercase text-[var(--muted)] dark:bg-white/[0.03]">
                    <tr>
                      <th className="p-2">Siswa</th>
                      <th className="p-2">Rombel</th>
                      <th className="p-2">NIS</th>
                      <th className="p-2">Akun Siswa</th>
                      <th className="p-2">Akun Ortu</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[var(--border)]">
                    {batchResult.promoted.map((p) => (
                      <tr key={p.peserta_id}>
                        <td className="p-2 font-semibold">{p.nama_lengkap} ({p.jenis_kelamin})</td>
                        <td className="p-2"><Badge tone="success">{p.nama_kelas}</Badge></td>
                        <td className="p-2 font-mono">{p.nis}</td>
                        <td className="p-2 font-mono text-[11px]">
                          {p.username} / <strong className="text-teal-700 dark:text-teal-300">{p.accounts?.student?.temporary_password || '-'}</strong>
                        </td>
                        <td className="p-2 font-mono text-[11px]">
                          {(p.accounts?.parents ?? []).length > 0
                            ? p.accounts!.parents!.map((par, i) => (
                                <div key={i}>{par.hubungan}: {par.username} {par.existing ? '(ada)' : `/ ${par.temporary_password}`}</div>
                              ))
                            : <span className="text-[var(--muted)]">-</span>}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}

            {batchResult.failed.length > 0 && (
              <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-amber-800 dark:text-amber-200">
                <div className="font-bold">Dilewati ({batchResult.failed.length}):</div>
                <ul className="mt-1 list-disc pl-5">
                  {batchResult.failed.map((f) => (
                    <li key={f.peserta_id}><strong>{f.nama_lengkap}</strong>: {f.message}</li>
                  ))}
                </ul>
              </div>
            )}

            <div className="flex justify-end pt-1">
              <Button size="sm" onClick={() => setBatchResult(null)}>Selesai</Button>
            </div>
          </div>
        )}
      </Dialog>
    </div>
  )
}
