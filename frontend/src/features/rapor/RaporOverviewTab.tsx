import { useEffect, useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Check, KeyRound, Layers, Lock, LockOpen, Save, Settings2, X } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import type { RaporOverview, RaporSettings } from './types'

export function OverviewTab({ boot, data, page, totalPages, search, onSearch, onPageChange }: { boot: BootstrapData; data: RaporOverview; page: number; totalPages: number; search: string; onSearch: (value: string) => void; onPageChange: (page: number) => void }) {
  const qc = useQueryClient(); const { toast } = useToast(); const canManage = boot.user.permissions.rapor.manage
  const [settingsOpen, setSettingsOpen] = useState(false); const [lockOpen, setLockOpen] = useState(false)
  const [unlockOpen, setUnlockOpen] = useState(false); const [unlockReason, setUnlockReason] = useState('')
  const [form, setForm] = useState<RaporSettings>({ ...data.settings })
  useEffect(() => { setForm({ ...data.settings }) }, [data.settings])
  const save = useMutation({
    mutationFn: () => apiFetch('/rapor/settings/save', { method: 'POST', body: form }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-overview'] }); qc.invalidateQueries({ queryKey: ['rapor-options'] }); setSettingsOpen(false); toast('Pengaturan rapor disimpan.', 'success') },
  })
  const lock = useMutation({
    mutationFn: () => apiFetch('/rapor/lock', { method: 'POST', body: { dikunci: !data.nilai_dikunci } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-overview'] }); qc.invalidateQueries({ queryKey: ['rapor-options'] }); setLockOpen(false); toast('Status kunci nilai diperbarui.', 'success') },
  })
  const requestUnlock = useMutation({
    mutationFn: () => apiFetch('/rapor/unlock-requests/create', { method: 'POST', body: { reason: unlockReason } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-overview'] }); setUnlockOpen(false); setUnlockReason(''); toast('Permohonan buka kunci dikirim ke Admin/Kepala Sekolah.', 'success') },
  })
  const reviewUnlock = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'approve' | 'reject' }) => apiFetch('/rapor/unlock-requests/review', { method: 'POST', body: { id, action, auto_unlock: action === 'approve' } }),
    onSuccess: (_, vars) => { qc.invalidateQueries({ queryKey: ['rapor-overview'] }); qc.invalidateQueries({ queryKey: ['rapor-options'] }); toast(vars.action === 'approve' ? 'Permohonan disetujui & kunci nilai dibuka.' : 'Permohonan ditolak.', 'success') },
  })
  const trackLabel = data.settings?.track_labels?.institution_label || (data.settings?.effective_track === 'madrasah_kemenag' ? 'Madrasah (Kemenag / RDM)' : 'Sekolah Umum (Kemendikdasmen)')
  const projekLabel = data.settings?.track_labels?.projek_label || 'Projek Penguatan Karakter / 8DPL'
  const unlockRequests = data.unlock_requests ?? []
  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[['Rata-Rata Nilai', Number(data.stats.rata_nilai).toFixed(1)], ['TP Tercapai', data.stats.tp_tercapai], ['TP Perlu Bimbingan', data.stats.tp_bimbingan], [data.settings?.effective_track === 'madrasah_kemenag' ? 'Projek P5RA' : 'Projek 8DPL', data.stats.total_projek]].map(([label, value]) => <Card key={label} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}
      </div>
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <span className="flex items-center gap-2"><Settings2 size={16} /> Pengaturan & Kontrol Input</span>
          <div className="flex flex-wrap items-center gap-2">
            <Badge tone="info">{trackLabel}</Badge>
            <Badge tone={data.nilai_dikunci ? 'warning' : 'success'}>{data.nilai_dikunci ? 'Nilai Dikunci' : 'Input Terbuka'}</Badge>
            {!canManage && Boolean(data.nilai_dikunci) && <Button size="sm" variant="outline" onClick={() => setUnlockOpen(true)}><KeyRound size={13} /> Ajukan Buka Kunci</Button>}
            {canManage && <><Button size="sm" variant="outline" onClick={() => setSettingsOpen(true)}><Settings2 size={13} /> Pengaturan</Button><Button size="sm" variant="outline" onClick={() => setLockOpen(true)}>{data.nilai_dikunci ? <LockOpen size={13} /> : <Lock size={13} />}{data.nilai_dikunci ? 'Buka' : 'Kunci'}</Button></>}
          </div>
        </CardHeader>
        <div className="grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
          <div><span className="text-xs text-[var(--muted)]">KKTP / Acuan</span><div className="font-bold">{data.settings?.kkm ?? '-'} ({data.settings?.kktp_mode === 'rubrik' ? 'Rubrik' : data.settings?.kktp_mode === 'interval_nilai' ? 'Interval' : 'Deskripsi'})</div></div>
          <div><span className="text-xs text-[var(--muted)]">Bobot KM Sumatif</span><div className="font-bold">{data.settings?.bobot_km_sumatif ?? 60}%</div></div>
          <div><span className="text-xs text-[var(--muted)]">Bobot KM SAS</span><div className="font-bold">{data.settings?.bobot_km_sas ?? 40}%</div></div>
          <div><span className="text-xs text-[var(--muted)]">Periode</span><div className="font-bold">{data.period.tahun} / {data.period.semester}</div></div>
        </div>
        {(Boolean(data.settings?.fase_a_narrative_only) || Boolean(data.settings?.is_vocational) || Boolean(data.settings?.is_boarding)) && (
          <div className="flex flex-wrap gap-2 border-t border-[var(--border)] px-4 py-2.5 text-xs">
            {Boolean(data.settings?.fase_a_narrative_only) && <Badge tone="success">Fase A (Kelas 1–2): Narasi Tanpa Angka</Badge>}
            {Boolean(data.settings?.is_vocational) && <Badge tone="info">Mode SMK: Lampiran PKL / Skill Passport</Badge>}
            {Boolean(data.settings?.is_boarding) && <Badge tone="info">Mode Boarding: Suplemen Diniyah & Tahfidz</Badge>}
          </div>
        )}
      </Card>
      {unlockRequests.length > 0 && (
        <Card>
          <CardHeader className="flex items-center gap-2"><KeyRound size={16} /> Permohonan Buka Kunci Nilai ({unlockRequests.length})</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {unlockRequests.slice(0, 8).map((req) => (
              <div key={req.id} className="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                <div>
                  <div className="font-semibold">{req.requester_name || 'Guru'} <span className="text-xs font-normal text-[var(--muted)]">• {req.created_at}</span></div>
                  <div className="text-xs text-[var(--muted)]">{req.reason}</div>
                </div>
                <div className="flex items-center gap-2">
                  <Badge tone={req.status === 'approved' ? 'success' : req.status === 'rejected' ? 'danger' : 'warning'}>{req.status === 'pending' ? 'Menunggu' : req.status === 'approved' ? 'Disetujui' : 'Ditolak'}</Badge>
                  {canManage && req.status === 'pending' && (
                    <>
                      <Button size="sm" onClick={() => reviewUnlock.mutate({ id: req.id, action: 'approve' })} disabled={reviewUnlock.isPending}><Check size={13} /> Setujui & Buka</Button>
                      <Button size="sm" variant="outline" onClick={() => reviewUnlock.mutate({ id: req.id, action: 'reject' })} disabled={reviewUnlock.isPending}><X size={13} /> Tolak</Button>
                    </>
                  )}
                </div>
              </div>
            ))}
          </div>
        </Card>
      )}
      <div className="relative mb-3"><input className="w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos" placeholder="Cari siswa, kelas, atau mata pelajaran…" value={search} onChange={(event) => onSearch(event.target.value)} /></div>
      <DataTable
        rows={data.nilai_list}
        getRowKey={(row) => row.id}
        loading={false}
        emptyTitle="Belum ada nilai akhir"
        pagination={{ page, totalPages, total: data.total, perPage: 20, onPageChange }}
        columns={[
          { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa || '-'}</div><div className="text-xs text-[var(--muted)]">{row.nama_kelas} • {row.nis}</div></div> },
          { key: 'mapel', header: 'Mata Pelajaran', render: (row) => row.nama_mapel || '-' },
          { key: 'sumatif', header: 'Sumatif / SAS', render: (row) => `${row.nilai_sumatif_lingkup ?? '-'} / ${row.nilai_sas ?? '-'}` },
          { key: 'akhir', header: 'Nilai Akhir', render: (row) => <Badge tone={Number(row.nilai_akhir) >= 75 ? 'success' : 'warning'}>{Number(row.nilai_akhir ?? 0).toFixed(1)}</Badge> },
        ]}
      />
      <Card><CardHeader className="flex items-center gap-2"><Layers size={16} /> {projekLabel}</CardHeader><div className="divide-y divide-[var(--border)]">{data.projek_list.map((project) => <div key={project.id} className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm"><div><div className="font-bold">{project.judul_projek}</div><div className="text-xs text-[var(--muted)]">{project.tema} • Fase {project.fase} • Tingkat {project.tingkat}</div></div><Badge tone={project.status === 'selesai' ? 'success' : 'info'}>{project.status}</Badge></div>)}{data.projek_list.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada projek.</div>}</div></Card>
      <Dialog open={settingsOpen} onClose={() => setSettingsOpen(false)} wide title="Pengaturan Rapor & Mode Dual-Track">
        <div className="grid gap-3 md:grid-cols-2">
          <label className="text-xs font-semibold">Jalur Regulasi Institusi
            <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={form.institution_track ?? 'auto'} onChange={(event) => setForm({ ...form, institution_track: event.target.value as RaporSettings['institution_track'] })}>
              <option value="auto">Otomatis dari Profil Sekolah</option>
              <option value="sekolah_dinas">Sekolah Umum (Kemendikdasmen / 8DPL)</option>
              <option value="madrasah_kemenag">Madrasah (Kemenag / RDM / P5RA)</option>
            </select>
          </label>
          <label className="text-xs font-semibold">Pendekatan KKTP (Humanis)
            <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={form.kktp_mode ?? 'deskripsi_kriteria'} onChange={(event) => setForm({ ...form, kktp_mode: event.target.value as RaporSettings['kktp_mode'] })}>
              <option value="deskripsi_kriteria">Deskripsi Kriteria (Disarankan PPA)</option>
              <option value="rubrik">Rubrik Capaian</option>
              <option value="interval_nilai">Interval Nilai</option>
            </select>
          </label>
          {([['kkm', 'Acuan KKTP / KKM'], ['bobot_ph', 'Bobot Pengetahuan'], ['bobot_pts', 'Bobot PTS'], ['bobot_pas', 'Bobot PAS'], ['bobot_absen', 'Bobot Kehadiran'], ['bobot_km_sumatif', 'Bobot KM Sumatif'], ['bobot_km_sas', 'Bobot KM SAS']] as const).map(([key, label]) => <label key={key} className="text-xs font-semibold">{label}<Input className="mt-1" type="number" min={0} max={100} value={Number(form[key] ?? 0)} onChange={(event) => setForm({ ...form, [key]: Number(event.target.value) })} /></label>)}
          <label className="text-xs font-semibold">Tanggal Rapor PTS<Input className="mt-1" value={form.tgl_rapor_pts ?? ''} onChange={(event) => setForm({ ...form, tgl_rapor_pts: event.target.value })} /></label>
          <label className="text-xs font-semibold">Tanggal Rapor Akhir<Input className="mt-1" value={form.tgl_rapor_akhir ?? ''} onChange={(event) => setForm({ ...form, tgl_rapor_akhir: event.target.value })} /></label>
        </div>
        <div className="mt-3 space-y-2 rounded-lg border border-[var(--border)] p-3 text-xs">
          <div className="font-semibold text-[var(--muted)]">Mode Humanis & Lampiran Khusus</div>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={Boolean(form.fase_a_narrative_only)} onChange={(e) => setForm({ ...form, fase_a_narrative_only: e.target.checked ? 1 : 0 })} /> Rapor Narasi Tanpa Angka untuk Fase A (Kelas 1–2 SD/MI)</label>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={Boolean(form.is_vocational)} onChange={(e) => setForm({ ...form, is_vocational: e.target.checked ? 1 : 0 })} /> Mode SMK/MAK (tampilkan lampiran PKL / Skill Passport di cetak rapor)</label>
          <label className="flex cursor-pointer items-center gap-2"><input type="checkbox" checked={Boolean(form.is_boarding)} onChange={(e) => setForm({ ...form, is_boarding: e.target.checked ? 1 : 0 })} /> Mode Boarding / Pesantren (lampiran suplemen Diniyah & Tahfidz terpisah dari RDM)</label>
        </div>
        {save.error && <div className="mt-3 text-sm font-semibold text-red-600">{(save.error as Error).message}</div>}
        <div className="mt-4 flex justify-end"><Button onClick={() => save.mutate()} disabled={save.isPending || form.bobot_km_sumatif + form.bobot_km_sas !== 100}><Save size={14} /> Simpan Pengaturan</Button></div>
      </Dialog>
      <Dialog open={unlockOpen} onClose={() => setUnlockOpen(false)} title="Ajukan Buka Kunci Input Nilai">
        <p className="mb-3 text-xs text-[var(--muted)]">Input nilai sedang dikunci. Sampaikan alasan perbaikan (misalnya revisi nilai siswa susulan/remedial) agar Admin atau Kepala Sekolah dapat membukanya.</p>
        <textarea className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" rows={3} placeholder="Contoh: Perlu input nilai susulan 2 siswa kelas VII-A yang baru sembuh." value={unlockReason} onChange={(e) => setUnlockReason(e.target.value)} />
        {requestUnlock.error && <div className="mt-2 text-xs font-semibold text-red-600">{(requestUnlock.error as Error).message}</div>}
        <div className="mt-4 flex justify-end gap-2">
          <Button variant="outline" onClick={() => setUnlockOpen(false)}>Batal</Button>
          <Button onClick={() => requestUnlock.mutate()} disabled={requestUnlock.isPending || unlockReason.trim().length < 5}><KeyRound size={14} /> Kirim Permohonan</Button>
        </div>
      </Dialog>
      <ConfirmDialog open={lockOpen} onClose={() => setLockOpen(false)} onConfirm={() => lock.mutate()} title={data.nilai_dikunci ? 'Buka input nilai?' : 'Kunci input nilai?'} description={data.nilai_dikunci ? 'Guru dapat kembali menginput nilai.' : 'Seluruh guru tidak dapat mengubah nilai sampai kunci dibuka atau permohonan buka kunci disetujui.'} loading={lock.isPending} confirmLabel={data.nilai_dikunci ? 'Buka' : 'Kunci'} variant={data.nilai_dikunci ? 'success' : 'danger'} />
    </div>
  )
}
