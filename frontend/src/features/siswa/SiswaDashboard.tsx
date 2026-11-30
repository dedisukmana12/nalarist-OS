import { BookOpenCheck, CalendarDays, ClipboardList, Clock3, FileCheck2, Megaphone, MonitorCheck, QrCode, UserRound } from 'lucide-react'
import { Badge, Card, CardHeader, EmptyState } from '../../components/ui/ui'
import { formatDate, formatDateTime, SectionTitle, StatCard, textValue } from '../portal/PortalUi'
import type { StudentDashboard as StudentDashboardData } from './types'

export function SiswaDashboard({ data, onNavigate }: { data: StudentDashboardData; onNavigate: (section: string) => void }) {
  const attendance = data.kehadiran.ringkasan_bulan_ini
  const today = data.kehadiran.hari_ini
  return (
    <div className="space-y-5">
      <Card className="overflow-hidden bg-gradient-to-br from-teal-nos via-emerald-nos to-teal-800 p-5 text-white">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-2xl font-extrabold">{data.profile.nama.slice(0, 1)}</div>
            <div><div className="text-xs font-semibold text-white/75">Assalamu’alaikum</div><div className="text-xl font-extrabold">{data.profile.nama}</div><div className="text-xs text-white/80">{data.profile.nama_kelas ?? 'Kelas belum ditentukan'} • {data.profile.nis || data.profile.nisn}</div></div>
          </div>
          <Badge tone="neutral" className="bg-white/15 text-white">{data.profile.id_kelas ? 'Portal Siswa' : 'Profil belum lengkap'}</Badge>
        </div>
      </Card>

      {data.pengumuman.length > 0 && <Card className="flex items-center gap-3 border-amber-300/60 bg-amber-50 p-3 text-amber-950 dark:bg-amber-950/30 dark:text-amber-100"><Megaphone size={18} className="shrink-0" /><div className="min-w-0 flex-1 truncate text-xs font-semibold">{data.pengumuman[0].text}</div><button className="shrink-0 text-xs font-bold underline" onClick={() => onNavigate('pengumuman')}>Lihat</button></Card>}

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Hadir bulan ini" value={attendance.tepat_waktu} hint={`${attendance.terlambat} terlambat • ${attendance.izin} izin`} icon={<QrCode size={18} />} />
        <StatCard label="Tugas aktif" value={data.tugas_aktif.length} hint="Menunggu dikumpulkan" icon={<ClipboardList size={18} />} />
        <StatCard label="Ujian tersedia" value={data.ujian.filter((item) => item.status !== 'selesai').length} hint="Jadwal CBT aktif" icon={<MonitorCheck size={18} />} />
        <StatCard label="Jadwal hari ini" value={data.jadwal_hari_ini.length} hint="Jam pelajaran" icon={<CalendarDays size={18} />} />
      </div>

      <div className="grid gap-4 lg:grid-cols-[1.2fr_.8fr]">
        <Card><CardHeader className="flex items-center justify-between"><span>Jadwal Hari Ini</span><button className="text-xs font-bold text-teal-nos" onClick={() => onNavigate('jadwal')}>Semua jadwal</button></CardHeader><div className="divide-y divide-[var(--border)]">{data.jadwal_hari_ini.map((item) => <div key={item.id_jadwal} className="flex items-center gap-3 p-3.5"><div className="w-12 rounded-lg bg-teal-nos/10 py-1.5 text-center text-xs font-extrabold text-teal-nos">Jam {item.jam_ke}</div><div className="min-w-0"><div className="truncate text-sm font-bold">{item.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{item.kode ?? '-'}</div></div></div>)}{data.jadwal_hari_ini.length === 0 && <EmptyState title="Tidak ada pelajaran hari ini" description="Nikmati waktu istirahat atau pelajari materi berikutnya." />}</div></Card>
        <Card><CardHeader>Kehadiran Hari Ini</CardHeader><div className="space-y-3 p-4"><div className="flex items-center gap-3"><div className="rounded-xl bg-emerald-500/10 p-2 text-emerald-600"><UserRound size={20} /></div><div><div className="text-sm font-bold">{textValue(today?.status ?? 'Belum tercatat')}</div><div className="text-xs text-[var(--muted)]">Waktu: {textValue(today?.waktu ?? '-')}</div></div></div><div className="grid grid-cols-2 gap-2 text-center text-xs"><div className="rounded-lg bg-black/[.03] p-2 dark:bg-white/[.04]"><b>{attendance.tepat_waktu}</b><div className="text-[var(--muted)]">Tepat waktu</div></div><div className="rounded-lg bg-black/[.03] p-2 dark:bg-white/[.04]"><b>{attendance.terlambat}</b><div className="text-[var(--muted)]">Terlambat</div></div></div><button className="w-full text-xs font-bold text-teal-nos" onClick={() => onNavigate('profil')}>Lihat riwayat presensi</button></div></Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card><CardHeader className="flex items-center justify-between"><span>Tugas Aktif</span><button className="text-xs font-bold text-teal-nos" onClick={() => onNavigate('tugas')}>Semua tugas</button></CardHeader><div className="divide-y divide-[var(--border)]">{data.tugas_aktif.slice(0, 5).map((task) => <button key={task.id_kjm} onClick={() => onNavigate('tugas')} className="flex w-full items-center gap-3 p-3.5 text-left hover:bg-black/[.02] dark:hover:bg-white/[.03]"><FileCheck2 size={18} className="text-amber-500" /><div className="min-w-0 flex-1"><div className="truncate text-sm font-bold">{task.judul_materi}</div><div className="text-xs text-[var(--muted)]">{task.nama_mapel} • {formatDateTime(task.jadwal_materi)}</div></div></button>)}{data.tugas_aktif.length === 0 && <EmptyState title="Semua tugas beres" description="Tidak ada tugas aktif saat ini." />}</div></Card>
        <Card><CardHeader className="flex items-center justify-between"><span>Ujian CBT</span><button className="text-xs font-bold text-teal-nos" onClick={() => onNavigate('ujian')}>Buka ruang ujian</button></CardHeader><div className="divide-y divide-[var(--border)]">{data.ujian.slice(0, 5).map((exam) => <button key={exam.id_jadwal} onClick={() => onNavigate('ujian')} className="flex w-full items-center gap-3 p-3.5 text-left hover:bg-black/[.02] dark:hover:bg-white/[.03]"><MonitorCheck size={18} className="text-teal-nos" /><div className="min-w-0 flex-1"><div className="truncate text-sm font-bold">{exam.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{exam.nama_jenis} • {exam.durasi_menit} menit</div></div><Badge tone={exam.status === 'selesai' ? 'success' : exam.status === 'mengerjakan' ? 'warning' : 'info'}>{exam.status === 'selesai' ? 'Selesai' : exam.status === 'mengerjakan' ? 'Berjalan' : 'Tersedia'}</Badge></button>)}{data.ujian.length === 0 && <EmptyState title="Belum ada jadwal ujian" description="Jadwal CBT untuk kelas Anda akan muncul di sini." />}</div></Card>
      </div>

      <Card><CardHeader className="flex items-center gap-2"><BookOpenCheck size={16} /> Pengumuman Sekolah</CardHeader><div className="divide-y divide-[var(--border)]">{data.pengumuman.slice(0, 5).map((post) => <div key={post.id_post} className="p-3.5"><div className="mb-1 flex items-center gap-2 text-xs text-[var(--muted)]"><Clock3 size={12} /> {formatDate(post.tanggal)}</div><p className="whitespace-pre-line text-sm">{post.text}</p></div>)}{data.pengumuman.length === 0 && <EmptyState title="Belum ada pengumuman" />}</div></Card>
    </div>
  )
}
