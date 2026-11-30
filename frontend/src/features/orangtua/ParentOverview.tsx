import { Award, BookOpenCheck, CalendarDays, ClipboardCheck, CreditCard, Megaphone, QrCode, Wallet } from 'lucide-react'
import { Badge, Card, CardHeader, EmptyState } from '../../components/ui/ui'
import { formatDate, formatRupiah, StatCard, textValue } from '../portal/PortalUi'
import type { ParentOverview } from './types'

export function ParentOverviewPage({ data, onNavigate }: { data: ParentOverview; onNavigate: (section: string) => void }) {
  const today = data.kehadiran_hari_ini
  const month = data.kehadiran_bulan_ini
  return (
    <div className="space-y-5">
      <Card className="bg-gradient-to-br from-teal-nos via-emerald-nos to-teal-800 p-5 text-white"><div className="flex flex-wrap items-center justify-between gap-3"><div><div className="text-xs text-white/70">Ringkasan Anak</div><div className="text-2xl font-extrabold">{data.active_child.nama}</div><div className="text-xs text-white/80">{data.active_child.nama_kelas ?? 'Kelas belum ditentukan'} • {data.active_child.nis || data.active_child.nisn}</div></div><Badge tone="neutral" className="bg-white/15 text-white">{data.active_child.hubungan}</Badge></div></Card>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Kehadiran hari ini" value={textValue(today?.headline ?? 'Belum tercatat')} hint={textValue(today?.subtext ?? '')} icon={<QrCode size={18} />} />
        <StatCard label="Hadir bulan ini" value={month.tepat_waktu ?? 0} hint={`${month.terlambat ?? 0} terlambat • ${month.izin_sakit ?? 0} izin`} icon={<CalendarDays size={18} />} />
        <StatCard label="Tugas selesai" value={data.stats.tugas_selesai} hint={`${data.stats.catatan_count} catatan guru/wali`} icon={<ClipboardCheck size={18} />} />
        <StatCard label="Sisa tagihan" value={formatRupiah(data.tagihan.total_tunggakan)} hint={`${data.tagihan.open_count} tagihan terbuka`} icon={<Wallet size={18} />} />
      </div>
      <div className="grid gap-4 lg:grid-cols-[1.15fr_.85fr]">
        <Card><CardHeader className="flex items-center justify-between"><span>Jadwal Hari Ini</span><button className="text-xs font-bold text-teal-nos" onClick={() => onNavigate('akademik')}>Lihat akademik</button></CardHeader><div className="divide-y divide-[var(--border)]">{data.jadwal_hari_ini.map((row, index) => <div key={index} className="flex items-center gap-3 p-3.5"><div className="w-12 rounded-lg bg-teal-nos/10 py-1.5 text-center text-xs font-extrabold text-teal-nos">Jam {textValue(row.jam_ke)}</div><div className="text-sm font-bold">{textValue(row.nama_mapel)}</div></div>)}{data.jadwal_hari_ini.length === 0 && <EmptyState title="Tidak ada pelajaran hari ini" />}</div></Card>
        <Card><CardHeader className="flex items-center gap-2"><CreditCard size={16} /> Ringkasan Keuangan</CardHeader><div className="space-y-3 p-4"><div><div className="text-xs text-[var(--muted)]">Total tunggakan</div><div className="text-2xl font-extrabold text-amber-600">{formatRupiah(data.tagihan.total_tunggakan)}</div></div><div className="grid grid-cols-2 gap-2 text-center text-xs"><div className="rounded-lg bg-black/[.03] p-2 dark:bg-white/[.04]"><b>{data.tagihan.open_count}</b><div className="text-[var(--muted)]">Terbuka</div></div><div className="rounded-lg bg-black/[.03] p-2 dark:bg-white/[.04]"><b>{data.tagihan.lunas_count}</b><div className="text-[var(--muted)]">Lunas</div></div></div><button className="w-full text-xs font-bold text-teal-nos" onClick={() => onNavigate('keuangan')}>Buka keuangan & pembayaran</button></div></Card>
      </div>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card><CardHeader className="flex items-center justify-between"><span>Hasil CBT Terbaru</span><button className="text-xs font-bold text-teal-nos" onClick={() => onNavigate('ujian')}>Semua ujian</button></CardHeader><div className="divide-y divide-[var(--border)]">{data.cbt_terbaru.map((row) => <div key={row.id_jadwal} className="flex items-center gap-3 p-3.5"><Award size={17} className="text-teal-nos" /><div className="min-w-0 flex-1"><div className="truncate text-sm font-bold">{row.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{formatDate(row.tgl_mulai)}</div></div>{row.hasil_tampil ? <b>{row.total_nilai ?? '-'}</b> : <Badge tone="neutral">Disembunyikan</Badge>}</div>)}{data.cbt_terbaru.length === 0 && <EmptyState title="Belum ada hasil CBT" />}</div></Card>
        <Card><CardHeader className="flex items-center gap-2"><Megaphone size={16} /> Pengumuman</CardHeader><div className="divide-y divide-[var(--border)]">{data.pengumuman.map((row) => <div key={row.id_post} className="p-3.5"><div className="text-xs text-[var(--muted)]">{formatDate(row.tanggal)}</div><p className="mt-1 line-clamp-2 text-sm">{row.text}</p></div>)}{data.pengumuman.length === 0 && <EmptyState title="Belum ada pengumuman" />}</div></Card>
      </div>
      <Card className="bg-teal-nos/5 p-4"><div className="flex items-center gap-2 text-sm font-bold"><BookOpenCheck size={17} className="text-teal-nos" /> NOS Care siap membantu</div><p className="mt-1 text-xs text-[var(--muted)]">Tanyakan prosedur sekolah, status tagihan, atau sambungkan percakapan ke petugas sekolah.</p><button className="mt-3 text-xs font-bold text-teal-nos" onClick={() => onNavigate('layanan')}>Buka NOS Care →</button></Card>
    </div>
  )
}
