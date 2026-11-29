import { useEffect, useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Layers, Lock, LockOpen, Save, Settings2 } from 'lucide-react'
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
  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[['Rata-Rata Nilai', Number(data.stats.rata_nilai).toFixed(1)], ['TP Tercapai', data.stats.tp_tercapai], ['TP Perlu Bimbingan', data.stats.tp_bimbingan], ['Projek 8DPL', data.stats.total_projek]].map(([label, value]) => <Card key={label} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}
      </div>
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><Settings2 size={16} /> Pengaturan & Kontrol Input</span><div className="flex gap-2"><Badge tone={data.nilai_dikunci ? 'warning' : 'success'}>{data.nilai_dikunci ? 'Nilai Dikunci' : 'Input Terbuka'}</Badge>{canManage && <><Button size="sm" variant="outline" onClick={() => setSettingsOpen(true)}><Settings2 size={13} /> Pengaturan</Button><Button size="sm" variant="outline" onClick={() => setLockOpen(true)}>{data.nilai_dikunci ? <LockOpen size={13} /> : <Lock size={13} />}{data.nilai_dikunci ? 'Buka' : 'Kunci'}</Button></>}</div></CardHeader>
        <div className="grid gap-3 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4"><div><span className="text-xs text-[var(--muted)]">KKM</span><div className="font-bold">{data.settings?.kkm ?? '-'}</div></div><div><span className="text-xs text-[var(--muted)]">Bobot KM Sumatif</span><div className="font-bold">{data.settings?.bobot_km_sumatif ?? 60}%</div></div><div><span className="text-xs text-[var(--muted)]">Bobot KM SAS</span><div className="font-bold">{data.settings?.bobot_km_sas ?? 40}%</div></div><div><span className="text-xs text-[var(--muted)]">Periode</span><div className="font-bold">{data.period.tahun} / {data.period.semester}</div></div></div>
      </Card>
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
      <Card><CardHeader className="flex items-center gap-2"><Layers size={16} /> Projek Penguatan Karakter / 8DPL</CardHeader><div className="divide-y divide-[var(--border)]">{data.projek_list.map((project) => <div key={project.id} className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm"><div><div className="font-bold">{project.judul_projek}</div><div className="text-xs text-[var(--muted)]">{project.tema} • Fase {project.fase} • Tingkat {project.tingkat}</div></div><Badge tone={project.status === 'selesai' ? 'success' : 'info'}>{project.status}</Badge></div>)}{data.projek_list.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada projek 8DPL.</div>}</div></Card>
      <Dialog open={settingsOpen} onClose={() => setSettingsOpen(false)} wide title="Pengaturan Rapor"><div className="grid gap-3 md:grid-cols-2">{([['kkm', 'KKM'], ['bobot_ph', 'Bobot Pengetahuan'], ['bobot_pts', 'Bobot PTS'], ['bobot_pas', 'Bobot PAS'], ['bobot_absen', 'Bobot Kehadiran'], ['bobot_km_sumatif', 'Bobot KM Sumatif'], ['bobot_km_sas', 'Bobot KM SAS']] as const).map(([key, label]) => <label key={key} className="text-xs font-semibold">{label}<Input className="mt-1" type="number" min={0} max={100} value={Number(form[key] ?? 0)} onChange={(event) => setForm({ ...form, [key]: Number(event.target.value) })} /></label>)}<label className="text-xs font-semibold">Tanggal Rapor PTS<Input className="mt-1" value={form.tgl_rapor_pts ?? ''} onChange={(event) => setForm({ ...form, tgl_rapor_pts: event.target.value })} /></label><label className="text-xs font-semibold">Tanggal Rapor Akhir<Input className="mt-1" value={form.tgl_rapor_akhir ?? ''} onChange={(event) => setForm({ ...form, tgl_rapor_akhir: event.target.value })} /></label></div>{save.error && <div className="mt-3 text-sm font-semibold text-red-600">{(save.error as Error).message}</div>}<div className="mt-4 flex justify-end"><Button onClick={() => save.mutate()} disabled={save.isPending || form.bobot_km_sumatif + form.bobot_km_sas !== 100}><Save size={14} /> Simpan Pengaturan</Button></div></Dialog>
      <ConfirmDialog open={lockOpen} onClose={() => setLockOpen(false)} onConfirm={() => lock.mutate()} title={data.nilai_dikunci ? 'Buka input nilai?' : 'Kunci input nilai?'} description={data.nilai_dikunci ? 'Guru dapat kembali menginput nilai.' : 'Seluruh guru tidak dapat mengubah nilai sampai dikunci dibuka.'} loading={lock.isPending} confirmLabel={data.nilai_dikunci ? 'Buka' : 'Kunci'} variant={data.nilai_dikunci ? 'success' : 'danger'} />
    </div>
  )
}
