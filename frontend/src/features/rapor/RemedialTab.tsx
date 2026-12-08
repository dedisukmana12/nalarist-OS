import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle2, ClipboardEdit, LockKeyhole, RotateCcw, Save } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, QueryError, Select, Skeleton, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import type { RaporOptions, RaporRemedialItem, RaporRemedialStatus } from './types'

const STATUS_LABELS: Record<RaporRemedialStatus, string> = {
  menunggu: 'Menunggu Remedial',
  selesai: 'Selesai',
  batal: 'Dibatalkan',
}

const STATUS_TONES: Record<RaporRemedialStatus, 'warning' | 'success' | 'neutral'> = {
  menunggu: 'warning',
  selesai: 'success',
  batal: 'neutral',
}

export function RemedialTab({ boot, options }: { boot: BootstrapData; options: RaporOptions }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const canTeach = boot.user.permissions.rapor.teach
  const locked = Boolean(options.settings?.nilai_dikunci)

  const [kelasId, setKelasId] = useState('')
  const [mapelId, setMapelId] = useState('')
  const [statusFilter, setStatusFilter] = useState<'menunggu' | 'selesai' | 'batal' | 'semua'>('menunggu')
  const [editing, setEditing] = useState<RaporRemedialItem | null>(null)
  const [nilaiSesudah, setNilaiSesudah] = useState('')
  const [metode, setMetode] = useState('')
  const [catatanGuru, setCatatanGuru] = useState('')
  const [editStatus, setEditStatus] = useState<RaporRemedialStatus>('selesai')

  const remedialQuery = useQuery({
    queryKey: ['rapor-remedial', kelasId, mapelId, statusFilter],
    queryFn: async () => {
      const params = new URLSearchParams()
      if (kelasId) params.set('id_kelas', kelasId)
      if (mapelId) params.set('id_mapel', mapelId)
      params.set('status', statusFilter)
      return apiFetch<{ items: RaporRemedialItem[]; total: number }>(`/rapor/remedial?${params.toString()}`)
    },
  })

  const saveRemedial = useMutation({
    mutationFn: () => {
      if (!editing) throw new Error('Data remedial tidak dipilih.')
      return apiFetch<{ id: number; status: RaporRemedialStatus }>('/rapor/remedial/save', {
        method: 'POST',
        body: {
          id: editing.id,
          nilai_sesudah: nilaiSesudah.trim() === '' ? null : Number(nilaiSesudah),
          metode,
          catatan_guru: catatanGuru,
          status: editStatus,
        },
      })
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['rapor-remedial'] })
      qc.invalidateQueries({ queryKey: ['rapor-grid'] })
      qc.invalidateQueries({ queryKey: ['rapor-overview'] })
      setEditing(null)
      toast('Data remedial siswa berhasil disimpan dan nilai rapor diperbarui.', 'success')
    },
  })

  const openEditor = (item: RaporRemedialItem) => {
    setEditing(item)
    setNilaiSesudah(item.nilai_sesudah !== null && item.nilai_sesudah !== undefined ? String(item.nilai_sesudah) : '')
    setMetode(item.metode ?? 'Pembelajaran Ulang & Tugas Terstruktur')
    setCatatanGuru(item.catatan_guru ?? '')
    setEditStatus(item.status === 'menunggu' ? 'selesai' : item.status)
  }

  const items = remedialQuery.data?.data.items ?? []
  const waitingCount = items.filter((item) => item.status === 'menunggu').length
  const doneCount = items.filter((item) => item.status === 'selesai').length

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <span className="flex items-center gap-2">
            <RotateCcw size={16} />
            Remedial &amp; Tindak Lanjut KKTP
          </span>
          <div className="flex items-center gap-2">
            <Badge tone={locked ? 'warning' : 'success'}>
              {locked ? 'Input Nilai Dikunci' : 'Siap Input Remedial'}
            </Badge>
            <Badge tone="info">{items.length} Catatan</Badge>
          </div>
        </CardHeader>
        <div className="grid gap-2 p-3 md:grid-cols-3">
          <Select value={kelasId} onChange={(e) => setKelasId(e.target.value)} aria-label="Filter Kelas">
            <option value="">Semua Kelas</option>
            {options.kelas.map((item) => (
              <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>
            ))}
          </Select>
          <Select value={mapelId} onChange={(e) => setMapelId(e.target.value)} aria-label="Filter Mata Pelajaran">
            <option value="">Semua Mata Pelajaran</option>
            {options.mapel.map((item) => (
              <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>
            ))}
          </Select>
          <Select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value as 'menunggu' | 'selesai' | 'batal' | 'semua')}
            aria-label="Filter Status Remedial"
          >
            <option value="menunggu">Menunggu Remedial</option>
            <option value="selesai">Selesai</option>
            <option value="batal">Dibatalkan</option>
            <option value="semua">Semua Status</option>
          </Select>
        </div>
      </Card>

      {locked && (
        <div className="flex items-center gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-2.5 text-xs font-semibold text-amber-800 dark:text-amber-200">
          <LockKeyhole size={14} className="shrink-0" />
          <span>Input nilai sedang dikunci. Ajukan Graceful Unlock terlebih dahulu sebelum memperbarui nilai remedial.</span>
        </div>
      )}

      {statusFilter === 'semua' && items.length > 0 && (
        <div className="grid gap-3 sm:grid-cols-3">
          <Card className="p-3">
            <div className="text-[11px] font-semibold text-[var(--muted)]">Total Tercatat</div>
            <div className="mt-1 text-xl font-extrabold">{items.length}</div>
          </Card>
          <Card className="p-3">
            <div className="text-[11px] font-semibold text-[var(--muted)]">Menunggu Tindak Lanjut</div>
            <div className="mt-1 text-xl font-extrabold text-amber-600 dark:text-amber-400">{waitingCount}</div>
          </Card>
          <Card className="p-3">
            <div className="text-[11px] font-semibold text-[var(--muted)]">Selesai Remedial</div>
            <div className="mt-1 text-xl font-extrabold text-emerald-600 dark:text-emerald-400">{doneCount}</div>
          </Card>
        </div>
      )}

      {remedialQuery.isLoading && <Skeleton className="h-64" />}
      {remedialQuery.error && (
        <QueryError
          message={(remedialQuery.error as Error).message}
          onRetry={() => remedialQuery.refetch()}
        />
      )}

      {!remedialQuery.isLoading && !remedialQuery.error && (
        <Card>
          {items.length === 0 ? (
            <EmptyState
              title="Tidak ada data remedial pada filter ini"
              description="Siswa yang memperoleh nilai di bawah KKTP dari input nilai rapor atau hasil rekap CBT yang terhubung ke TP akan otomatis masuk ke daftar ini."
            />
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-[var(--border)] text-left text-xs text-[var(--muted)]">
                    <th className="p-3">Siswa</th>
                    <th className="p-3">Kelas &amp; Mapel</th>
                    <th className="p-3">TP &amp; KKTP</th>
                    <th className="p-3">Nilai Awal</th>
                    <th className="p-3">Nilai Remedial</th>
                    <th className="p-3">Metode &amp; Catatan</th>
                    <th className="p-3">Status</th>
                    {canTeach && <th className="p-3 text-right">Aksi</th>}
                  </tr>
                </thead>
                <tbody>
                  {items.map((item) => (
                    <tr key={item.id} className="border-t border-[var(--border)] align-top">
                      <td className="p-3">
                        <div className="font-bold">{item.nama_siswa || `Siswa #${item.id_siswa}`}</div>
                        <div className="text-xs text-[var(--muted)]">{item.nis || '-'}</div>
                      </td>
                      <td className="p-3">
                        <div className="font-semibold">{item.nama_kelas || `Kelas #${item.id_kelas}`}</div>
                        <div className="text-xs text-[var(--muted)]">{item.nama_mapel || `Mapel #${item.id_mapel}`}</div>
                      </td>
                      <td className="max-w-xs p-3">
                        <div className="font-bold text-teal-nos">
                          {item.kode_tp || `TP #${item.id_rm_tp}`} · KKTP {item.kktp_nilai ?? 75}
                        </div>
                        {item.deskripsi_tp && (
                          <div className="line-clamp-2 text-xs text-[var(--muted)]">{item.deskripsi_tp}</div>
                        )}
                      </td>
                      <td className="p-3 font-bold text-red-600 dark:text-red-400">
                        {item.nilai_sebelum}
                      </td>
                      <td className="p-3 font-bold text-emerald-700 dark:text-emerald-300">
                        {item.nilai_sesudah ?? '-'}
                      </td>
                      <td className="max-w-xs p-3 text-xs">
                        <div>{item.metode || <span className="text-[var(--muted)]">-</span>}</div>
                        {item.tanggal_remedial && (
                          <div className="text-[11px] text-[var(--muted)]">{item.tanggal_remedial}</div>
                        )}
                        {item.catatan_guru && (
                          <div className="mt-1 line-clamp-2 text-[11px] text-[var(--muted)]">{item.catatan_guru}</div>
                        )}
                      </td>
                      <td className="p-3">
                        <Badge tone={STATUS_TONES[item.status] ?? 'neutral'}>
                          {STATUS_LABELS[item.status] ?? item.status}
                        </Badge>
                      </td>
                      {canTeach && (
                        <td className="p-3 text-right">
                          <Button
                            size="sm"
                            variant={item.status === 'menunggu' ? 'primary' : 'outline'}
                            disabled={locked}
                            onClick={() => openEditor(item)}
                          >
                            {item.status === 'menunggu' ? <CheckCircle2 size={13} /> : <ClipboardEdit size={13} />}
                            {item.status === 'menunggu' ? 'Input Remedial' : 'Edit'}
                          </Button>
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>
      )}

      <Dialog
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={`Tindak Lanjut Remedial — ${editing?.nama_siswa ?? ''}`}
      >
        {editing && (
          <div className="space-y-3">
            <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 text-xs dark:bg-white/[0.03]">
              <div className="font-bold text-teal-nos">
                {editing.kode_tp || `TP #${editing.id_rm_tp}`} · KKTP {editing.kktp_nilai ?? 75}
              </div>
              {editing.deskripsi_tp && <div className="mt-1 text-[var(--muted)]">{editing.deskripsi_tp}</div>}
              <div className="mt-2 flex flex-wrap gap-3 font-semibold">
                <span>Kelas: {editing.nama_kelas || editing.id_kelas}</span>
                <span>Mapel: {editing.nama_mapel || editing.id_mapel}</span>
                <span className="text-red-600 dark:text-red-400">Nilai Awal: {editing.nilai_sebelum}</span>
              </div>
            </div>

            <div className="grid gap-3 sm:grid-cols-2">
              <label className="block text-xs font-semibold">
                Nilai Setelah Remedial (0–100)
                <Input
                  className="mt-1"
                  type="number"
                  min={0}
                  max={100}
                  step="0.01"
                  value={nilaiSesudah}
                  onChange={(e) => setNilaiSesudah(e.target.value)}
                  placeholder={`Target KKTP ${editing.kktp_nilai ?? 75}`}
                />
              </label>
              <label className="block text-xs font-semibold">
                Status Remedial
                <Select
                  className="mt-1"
                  value={editStatus}
                  onChange={(e) => setEditStatus(e.target.value as RaporRemedialStatus)}
                >
                  <option value="menunggu">Menunggu</option>
                  <option value="selesai">Selesai (Sinkronkan ke Nilai Rapor)</option>
                  <option value="batal">Dibatalkan</option>
                </Select>
              </label>
            </div>

            <label className="block text-xs font-semibold">
              Metode Pendampingan / Remedial
              <Input
                className="mt-1"
                list="remedial-metode-presets"
                value={metode}
                onChange={(e) => setMetode(e.target.value)}
                placeholder="Contoh: Bimbingan individual, penugasan terstruktur, asesmen ulang"
              />
              <datalist id="remedial-metode-presets">
                <option value="Pembelajaran Ulang & Tugas Terstruktur" />
                <option value="Bimbingan Individual" />
                <option value="Tutor Sebaya & Latihan Soal TP" />
                <option value="Asesmen Ulang Terarah" />
              </datalist>
            </label>

            <label className="block text-xs font-semibold">
              Catatan Guru
              <Textarea
                className="mt-1"
                rows={3}
                value={catatanGuru}
                onChange={(e) => setCatatanGuru(e.target.value)}
                placeholder="Catat perkembangan penguasaan indikator TP siswa setelah pendampingan..."
              />
            </label>

            {saveRemedial.error && (
              <div className="rounded-lg border border-red-500/40 bg-red-500/10 p-2 text-xs font-semibold text-red-600">
                {(saveRemedial.error as Error).message}
              </div>
            )}

            <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
              <Button type="button" variant="outline" onClick={() => setEditing(null)}>Batal</Button>
              <Button
                type="button"
                disabled={saveRemedial.isPending || locked}
                onClick={() => saveRemedial.mutate()}
              >
                <Save size={14} /> {saveRemedial.isPending ? 'Menyimpan...' : 'Simpan Remedial'}
              </Button>
            </div>
          </div>
        )}
      </Dialog>
    </div>
  )
}
