import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle2, Copy, ExternalLink, Megaphone, Pencil, Plus, Power, RotateCcw, Trash2, UserCheck, Wallet } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'

interface ReferrerRow {
  id: number
  id_user?: number | null
  linked_username?: string | null
  kode: string
  nama: string
  tipe: 'marketing' | 'guru' | 'alumni' | 'mitra' | 'orangtua'
  no_hp: string | null
  komisi_nominal: number
  aktif: number
  catatan: string | null
  total_daftar: number
  total_lulus: number
  total_resmi: number
  total_dibayar?: number
  estimasi_komisi: number
  komisi_dibayar?: number
  komisi_belum_dibayar?: number
}

interface ReferralProspectRow {
  id: number
  no_peserta: string
  nama_lengkap: string
  sekolah_asal: string | null
  created_at: string
  status_bayar: string
  status_kelulusan: string
  id_siswa_migrasi: number | null
  komisi_status: 'belum' | 'layak' | 'dibayar' | string
  is_resmi: boolean
  komisi_nominal: number
}

interface StaffUserOption {
  id: number
  username: string
  nama: string
  phone?: string | null
}

interface ReferralResponse {
  summary: {
    total_referrer: number
    total_daftar: number
    total_resmi: number
    total_estimasi_komisi: number
    total_komisi_dibayar?: number
  }
  items: ReferrerRow[]
  user_options?: StaffUserOption[]
}

const tipeLabels: Record<ReferrerRow['tipe'], string> = {
  marketing: 'Tim Marketing',
  guru: 'Guru / Tendik',
  alumni: 'Alumni',
  mitra: 'Mitra / Affiliate',
  orangtua: 'Orang Tua',
}

const rp = (n: number) => `Rp ${Math.round(n).toLocaleString('id-ID')}`

export default function PpdbReferralPanel() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [dialog, setDialog] = useState<{ open: boolean; row: ReferrerRow | null }>({ open: false, row: null })
  const [commissionTarget, setCommissionTarget] = useState<ReferrerRow | null>(null)
  const [deleting, setDeleting] = useState<ReferrerRow | null>(null)

  const q = useQuery({
    queryKey: ['ppdb-referrals'],
    queryFn: async () => (await apiFetch<ReferralResponse>('/ppdb/referrals')).data,
  })

  const invalidate = () => void qc.invalidateQueries({ queryKey: ['ppdb-referrals'] })

  const toggleMut = useMutation({
    mutationFn: (row: ReferrerRow) => apiFetch('/ppdb/referrals/toggle', { method: 'POST', body: { id: row.id, aktif: row.aktif ? 0 : 1 } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const deleteMut = useMutation({
    mutationFn: (id: number) => apiFetch('/ppdb/referrals/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); setDeleting(null); invalidate() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const copyLink = async (kode: string) => {
    const url = `${window.location.origin}/ppdb?mode=daftar&ref=${encodeURIComponent(kode)}`
    try {
      await navigator.clipboard.writeText(url)
      toast(`Link referral ${kode} disalin ke clipboard.`, 'success')
    } catch {
      toast(url, 'info')
    }
  }

  if (q.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (q.error || !q.data) {
    return (
      <Card className="p-6 text-center">
        <div className="font-bold text-rose-600">Gagal memuat data referral marketing</div>
        <p className="mt-1 text-xs text-[var(--muted)]">{q.error instanceof Error ? q.error.message : 'Terjadi kesalahan.'}</p>
        <Button size="sm" className="mt-3" onClick={() => q.refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const { summary, items, user_options = [] } = q.data

  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-4">
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Total Marketing / Affiliate</div><div className="mt-1 text-2xl font-black">{summary.total_referrer}</div></Card>
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Pendaftar via Referral</div><div className="mt-1 text-2xl font-black text-teal-600">{summary.total_daftar}</div></Card>
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Siswa Resmi Diterima</div><div className="mt-1 text-2xl font-black text-emerald-600">{summary.total_resmi}</div></Card>
        <Card className="p-4">
          <div className="text-xs text-[var(--muted)]">Komisi (Siswa Resmi)</div>
          <div className="mt-1 text-xl font-black text-amber-600">{rp(summary.total_estimasi_komisi)}</div>
          {(summary.total_komisi_dibayar ?? 0) > 0 && (
            <div className="mt-0.5 text-[11px] text-emerald-600">Sudah dibayar: {rp(summary.total_komisi_dibayar ?? 0)}</div>
          )}
        </Card>
      </div>

      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span className="flex items-center gap-2 font-bold"><Megaphone size={16} /> Marketing &amp; Affiliate PPDB</span>
            <p className="text-xs font-normal text-[var(--muted)]">Bagikan link referral unik ke tim marketing, guru, alumni, atau mitra. Komisi dihitung dari siswa yang resmi dipromosikan menjadi siswa aktif.</p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" onClick={() => window.open('/ppdb/referral', '_blank', 'noopener,noreferrer')}><ExternalLink size={13} /> Portal Affiliate</Button>
            <Button size="sm" onClick={() => setDialog({ open: true, row: null })}><Plus size={13} /> Tambah Referrer</Button>
          </div>
        </CardHeader>

        <div className="divide-y divide-[var(--border)]">
          {items.length === 0 ? (
            <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada kode referral marketing. Klik <strong>Tambah Referrer</strong> untuk mulai melacak sumber pendaftar.</div>
          ) : items.map((row) => (
            <div key={row.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
              <div className="space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                  <code className="rounded bg-teal-500/15 px-2 py-0.5 font-mono text-xs font-bold text-teal-700 dark:text-teal-300">{row.kode}</code>
                  <span className="font-bold">{row.nama}</span>
                  <Badge tone="info">{tipeLabels[row.tipe] ?? row.tipe}</Badge>
                  <Badge tone={row.aktif ? 'success' : 'neutral'}>{row.aktif ? 'AKTIF' : 'NONAKTIF'}</Badge>
                  {row.linked_username && <span className="inline-flex items-center gap-1 font-mono text-xs text-teal-700 dark:text-teal-300"><UserCheck size={11} /> @{row.linked_username}</span>}
                </div>
                <div className="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                  <span>Daftar: <strong>{row.total_daftar}</strong></span>
                  <span>Lulus: <strong>{row.total_lulus}</strong></span>
                  <span>Resmi: <strong className="text-emerald-600">{row.total_resmi}</strong></span>
                  <span>Komisi/Siswa: <strong>{row.komisi_nominal > 0 ? rp(row.komisi_nominal) : 'Non-komisi'}</strong></span>
                  {row.estimasi_komisi > 0 && (
                    <span>
                      Layak Cair: <strong className="text-amber-600">{rp(row.komisi_belum_dibayar ?? row.estimasi_komisi)}</strong>
                      {(row.komisi_dibayar ?? 0) > 0 && <> • Dibayar: <strong className="text-emerald-600">{rp(row.komisi_dibayar ?? 0)}</strong></>}
                    </span>
                  )}
                </div>
                {(row.no_hp || row.catatan) && (
                  <div className="text-xs text-[var(--muted)]">{[row.no_hp, row.catatan].filter(Boolean).join(' • ')}</div>
                )}
              </div>
              <div className="flex flex-wrap gap-1.5">
                <Button size="sm" variant="outline" onClick={() => setCommissionTarget(row)}><Wallet size={12} /> Komisi</Button>
                <Button size="sm" variant="outline" onClick={() => copyLink(row.kode)}><Copy size={12} /> Salin Link</Button>
                <Button size="sm" variant="outline" onClick={() => toggleMut.mutate(row)} disabled={toggleMut.isPending}><Power size={12} /> {row.aktif ? 'Nonaktif' : 'Aktif'}</Button>
                <Button size="sm" variant="outline" onClick={() => setDialog({ open: true, row })}><Pencil size={12} /></Button>
                <Button size="sm" variant="danger" disabled={row.total_daftar > 0} onClick={() => setDeleting(row)}><Trash2 size={12} /></Button>
              </div>
            </div>
          ))}
        </div>
      </Card>

      <ReferralFormDialog open={dialog.open} row={dialog.row} users={user_options} onClose={() => setDialog({ open: false, row: null })} onSaved={invalidate} />
      <ReferralCommissionDialog row={commissionTarget} onClose={() => setCommissionTarget(null)} onChanged={invalidate} />
      <ConfirmDialog
        open={Boolean(deleting)}
        onClose={() => setDeleting(null)}
        onConfirm={() => deleting && deleteMut.mutate(deleting.id)}
        title="Hapus Referrer?"
        description={`Kode referral "${deleting?.kode ?? ''}" (${deleting?.nama ?? ''}) akan dihapus permanen.`}
        confirmLabel="Hapus"
        loading={deleteMut.isPending}
      />
    </div>
  )
}

function ReferralFormDialog({ open, row, users, onClose, onSaved }: { open: boolean; row: ReferrerRow | null; users: StaffUserOption[]; onClose: () => void; onSaved: () => void }) {
  const { toast } = useToast()
  const [kode, setKode] = useState('')
  const [nama, setNama] = useState('')
  const [tipe, setTipe] = useState<ReferrerRow['tipe']>('marketing')
  const [idUser, setIdUser] = useState(0)
  const [noHp, setNoHp] = useState('')
  const [komisi, setKomisi] = useState(0)
  const [catatan, setCatatan] = useState('')
  const [aktif, setAktif] = useState(true)

  useEffect(() => {
    if (!open) return
    setKode(row?.kode ?? '')
    setNama(row?.nama ?? '')
    setTipe(row?.tipe ?? 'marketing')
    setIdUser(row?.id_user ?? 0)
    setNoHp(row?.no_hp ?? '')
    setKomisi(row?.komisi_nominal ?? 0)
    setCatatan(row?.catatan ?? '')
    setAktif(row ? row.aktif === 1 : true)
  }, [open, row])

  const save = useMutation({
    mutationFn: () => apiFetch('/ppdb/referrals/save', {
      method: 'POST',
      body: { id: row?.id ?? 0, id_user: idUser > 0 ? idUser : null, kode, nama, tipe, no_hp: noHp, komisi_nominal: komisi, catatan, aktif: aktif ? 1 : 0 },
    }),
    onSuccess: (res) => { toast(res.message, 'success'); onSaved(); onClose() },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  return (
    <Dialog open={open} onClose={onClose} title={row ? 'Edit Referrer Marketing' : 'Tambah Referrer Marketing'}>
      <div className="space-y-3 text-xs">
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="block space-y-1 font-semibold"><span>Kode Referral</span><Input value={kode} onChange={(e) => setKode(e.target.value.toUpperCase())} placeholder="Mis. MKT-BUDI" /></label>
          <label className="block space-y-1 font-semibold"><span>Nama Marketing / Affiliate</span><Input value={nama} onChange={(e) => setNama(e.target.value)} placeholder="Nama lengkap / tim" /></label>
          <label className="block space-y-1 font-semibold">
            <span>Kategori</span>
            <select value={tipe} onChange={(e) => setTipe(e.target.value as ReferrerRow['tipe'])} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm">
              {Object.entries(tipeLabels).map(([k, label]) => <option key={k} value={k}>{label}</option>)}
            </select>
          </label>
          <label className="block space-y-1 font-semibold"><span>No. HP / WhatsApp (wajib untuk Portal Affiliate)</span><Input value={noHp} onChange={(e) => setNoHp(e.target.value)} placeholder="08..." /></label>
          <label className="block space-y-1 font-semibold sm:col-span-2">
            <span>Tautkan Akun Internal Staf/Guru (opsional — agar tampil di Dashboard Referral Saya)</span>
            <select value={idUser} onChange={(e) => setIdUser(Number(e.target.value))} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm">
              <option value={0}>— Tidak ditautkan (Affiliate Eksternal via No. HP) —</option>
              {users.map((u) => <option key={u.id} value={u.id}>{u.nama} (@{u.username})</option>)}
            </select>
          </label>
          <label className="block space-y-1 font-semibold"><span>Komisi per Siswa Resmi (Rp)</span><Input type="number" min={0} value={komisi} onChange={(e) => setKomisi(Number(e.target.value))} /></label>
          <label className="flex items-center gap-2 pt-5 font-semibold"><input type="checkbox" checked={aktif} onChange={(e) => setAktif(e.target.checked)} /> Referral aktif</label>
        </div>
        <label className="block space-y-1 font-semibold"><span>Catatan (opsional)</span><Input value={catatan} onChange={(e) => setCatatan(e.target.value)} placeholder="Mis. Area pemasaran / rekening" /></label>
        <div className="flex justify-end gap-2 pt-2"><Button variant="outline" onClick={onClose}>Batal</Button><Button onClick={() => save.mutate()} disabled={save.isPending}>{save.isPending ? 'Menyimpan…' : 'Simpan'}</Button></div>
      </div>
    </Dialog>
  )
}

function ReferralCommissionDialog({ row, onClose, onChanged }: { row: ReferrerRow | null; onClose: () => void; onChanged: () => void }) {
  const qc = useQueryClient()
  const { toast } = useToast()

  const q = useQuery({
    queryKey: ['ppdb-referral-prospects', row?.id ?? 0],
    queryFn: async () => (await apiFetch<{ referrer: ReferrerRow; items: ReferralProspectRow[] }>(`/ppdb/referrals/prospects?referrer_id=${row?.id}`)).data,
    enabled: Boolean(row),
  })

  const markMut = useMutation({
    mutationFn: ({ pesertaId, status }: { pesertaId: number; status: 'dibayar' | 'layak' }) =>
      apiFetch('/ppdb/referrals/mark-paid', { method: 'POST', body: { peserta_id: pesertaId, komisi_status: status } }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      qc.invalidateQueries({ queryKey: ['ppdb-referral-prospects', row?.id ?? 0] })
      onChanged()
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  return (
    <Dialog open={Boolean(row)} onClose={onClose} wide title={`Kelola Prospek & Pencairan Komisi — ${row?.nama ?? ''} (${row?.kode ?? ''})`}>
      <div className="space-y-3 text-xs">
        <div className="rounded-lg border border-[var(--border)] bg-black/[0.02] p-2.5 text-[var(--muted)] dark:bg-white/[0.03]">
          Komisi per siswa resmi: <strong className="text-[var(--fg)]">{row && row.komisi_nominal > 0 ? rp(row.komisi_nominal) : 'Non-komisi'}</strong>. Tombol pencairan hanya aktif untuk pendaftar yang telah resmi dipromosikan ke Master Siswa.
        </div>

        {q.isLoading ? (
          <Skeleton className="h-32" />
        ) : q.error ? (
          <div className="text-rose-600">{q.error instanceof Error ? q.error.message : 'Gagal memuat prospek.'}</div>
        ) : !q.data || q.data.items.length === 0 ? (
          <div className="py-6 text-center text-[var(--muted)]">Belum ada pendaftar melalui kode referral ini.</div>
        ) : (
          <div className="max-h-[55vh] overflow-y-auto rounded-lg border border-[var(--border)]">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-[var(--border)] bg-black/[0.02] text-[11px] uppercase text-[var(--muted)] dark:bg-white/[0.03]">
                <tr>
                  <th className="p-2.5">Pendaftar</th>
                  <th className="p-2.5">Status PPDB</th>
                  <th className="p-2.5">Komisi</th>
                  <th className="p-2.5 text-right">Aksi Pencairan</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--border)]">
                {q.data.items.map((p) => (
                  <tr key={p.id}>
                    <td className="p-2.5">
                      <div className="font-bold">{p.nama_lengkap}</div>
                      <div className="text-[11px] text-[var(--muted)]">{p.no_peserta}{p.sekolah_asal ? ` • ${p.sekolah_asal}` : ''}</div>
                    </td>
                    <td className="p-2.5">
                      {p.is_resmi ? (
                        <Badge tone="success">Siswa Resmi</Badge>
                      ) : (
                        <Badge tone={p.status_kelulusan === 'lulus' ? 'info' : 'neutral'}>
                          {p.status_kelulusan === 'lulus' ? 'Lulus (Belum Promosi)' : p.status_kelulusan}
                        </Badge>
                      )}
                    </td>
                    <td className="p-2.5">
                      {p.is_resmi ? (
                        <div className="flex items-center gap-1.5">
                          <span className="font-bold">{rp(p.komisi_nominal)}</span>
                          <Badge tone={p.komisi_status === 'dibayar' ? 'success' : 'warning'}>
                            {p.komisi_status === 'dibayar' ? 'Dibayar' : 'Layak Cair'}
                          </Badge>
                        </div>
                      ) : (
                        <span className="text-[var(--muted)]">Belum layak</span>
                      )}
                    </td>
                    <td className="p-2.5 text-right">
                      {p.is_resmi && (
                        p.komisi_status === 'dibayar' ? (
                          <Button size="sm" variant="outline" disabled={markMut.isPending} onClick={() => markMut.mutate({ pesertaId: p.id, status: 'layak' })}>
                            <RotateCcw size={11} /> Batalkan
                          </Button>
                        ) : (
                          <Button size="sm" disabled={markMut.isPending} onClick={() => markMut.mutate({ pesertaId: p.id, status: 'dibayar' })}>
                            <CheckCircle2 size={11} /> Tandai Dibayar
                          </Button>
                        )
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <div className="flex justify-end pt-1">
          <Button size="sm" variant="outline" onClick={onClose}>Tutup</Button>
        </div>
      </div>
    </Dialog>
  )
}
