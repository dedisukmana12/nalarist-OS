import { Printer, X } from 'lucide-react'
import { Button, Dialog } from '../../components/ui/ui'
import type { RaporBatchReport, RaporLeger, RaporReport } from './types'

function RaporDocument({ report, pageBreak }: { report: RaporReport; pageBreak?: boolean }) {
  const hideNumeric = Boolean(report.dual_track?.is_fase_a_narrative)
  const projekLabel = report.dual_track?.projek_label || 'Projek Penguatan Karakter / 8DPL'
  const isBoarding = Boolean(report.dual_track?.is_boarding)
  const isVocational = Boolean(report.dual_track?.is_vocational)
  return (
    <article className={pageBreak ? 'mb-10 border-b-2 border-dashed border-gray-300 pb-8 print:mb-0 print:border-0 print:pb-0 print:break-after-page' : ''}>
      <header className="mb-4 text-center">
        <div className="font-bold uppercase">{report.sekolah.nama}</div>
        <div className="text-xs">{report.sekolah.alamat} {report.sekolah.kecamatan} {report.sekolah.kota}</div>
        <h2 className="mt-2 text-lg font-bold uppercase underline">Laporan Hasil Belajar Peserta Didik</h2>
        <p className="text-sm">{report.period.tahun} • Semester {report.period.semester}{hideNumeric ? ' • Mode Narasi Fase A' : ''}</p>
      </header>
      <table className="mb-4 w-full text-sm"><tbody>
        <tr><td className="w-36">Nama Peserta Didik</td><td>: <b>{report.siswa.nama}</b></td></tr>
        <tr><td>NIS / NISN</td><td>: {report.siswa.nis} / {report.siswa.nisn}</td></tr>
        <tr><td>Kelas</td><td>: {report.siswa.nama_kelas}</td></tr>
        <tr><td>Tingkat / Fase</td><td>: {String(report.kelas.level_id ?? '-')}</td></tr>
      </tbody></table>
      <section className="mb-4">
        <h3 className="mb-2 font-bold">A. {hideNumeric ? 'Capaian Perkembangan & Kompetensi (Narasi)' : 'Nilai Intrakurikuler'}</h3>
        <table className="w-full border-collapse border border-black text-xs">
          <thead><tr>
            <th className="border border-black p-2">No</th>
            <th className="border border-black p-2">Mata Pelajaran</th>
            {!hideNumeric && <th className="border border-black p-2">Nilai Akhir</th>}
            <th className="border border-black p-2">Capaian Kompetensi</th>
          </tr></thead>
          <tbody>
            {report.intrakurikuler.map((row, index) => (
              <tr key={index}>
                <td className="border border-black p-2">{index + 1}</td>
                <td className="border border-black p-2">{row.nama_mapel}</td>
                {!hideNumeric && <td className="border border-black p-2 text-center">{row.nilai_akhir ?? '-'}</td>}
                <td className="border border-black p-2">{row.deskripsi_tertinggi}{row.deskripsi_bimbingan ? <><br />{row.deskripsi_bimbingan}</> : null}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>
      <section className="mb-4">
        <h3 className="mb-2 font-bold">B. {projekLabel}</h3>
        {report.projek.map((project) => (
          <div key={project.id} className="mb-3">
            <div className="font-bold">{project.judul_projek}</div>
            <div className="text-xs">{project.tema}</div>
            <table className="w-full border-collapse border border-black text-xs">
              <thead><tr><th className="border border-black p-2">Dimensi</th><th className="border border-black p-2">Capaian</th></tr></thead>
              <tbody>{project.dimensi.map((dimension, index) => <tr key={index}><td className="border border-black p-2">{dimension.dimensi}</td><td className="border border-black p-2">{dimension.capaian}</td></tr>)}</tbody>
            </table>
            {project.catatan && <p className="mt-1 text-xs">Catatan: {project.catatan}</p>}
          </div>
        ))}
        {report.projek.length === 0 && <p className="text-xs italic">Belum ada catatan projek pada semester ini.</p>}
      </section>
      <div className="grid gap-4 md:grid-cols-2">
        <section><h3 className="mb-2 font-bold">C. Sikap</h3>{report.sikap.map((row) => <div key={row.jenis} className="mb-2 text-xs"><b>{row.jenis === 1 ? 'Spiritual' : 'Sosial'} — {row.predikat}</b><p>{row.deskripsi}</p></div>)}</section>
        <section><h3 className="mb-2 font-bold">D. Kehadiran</h3><table className="w-full text-xs"><tbody><tr><td>Sakit</td><td>: {report.kehadiran?.sakit ?? 0} hari</td></tr><tr><td>Izin</td><td>: {report.kehadiran?.izin ?? 0} hari</td></tr><tr><td>Tanpa Keterangan</td><td>: {report.kehadiran?.alpa ?? 0} hari</td></tr></tbody></table></section>
      </div>
      <section className="mt-4"><h3 className="mb-2 font-bold">E. Catatan Wali Kelas</h3><p className="min-h-16 rounded border border-black p-2 text-sm">{report.catatan_wali || '-'}</p></section>
      <section className="mt-4"><h3 className="mb-2 font-bold">F. Prestasi & Ekstrakurikuler</h3><p className="text-xs">{report.prestasi?.deskripsi ? String(report.prestasi.deskripsi) : 'Tidak ada prestasi.'}</p>{Object.entries(report.ekstra).map(([id, row]) => <p key={id} className="text-xs">{report.daftar_ekstra[id]?.nama_ekstra}: {row.nilai} — {row.deskripsi}</p>)}</section>
      <section className="mt-4"><h3 className="mb-2 font-bold">G. Keputusan</h3><p className="text-sm">{report.naik?.naik ? 'Naik ke kelas berikutnya / Lulus' : 'Tetap di kelas / Tidak Lulus'}</p></section>
      {isVocational && (
        <section className="mt-4 rounded border border-black p-2 text-xs">
          <h3 className="mb-1 font-bold">Lampiran SMK — Praktik Kerja Lapangan (PKL) / Skill Passport</h3>
          <p>Mitra DUDI, durasi PKL, dan sertifikasi kompetensi keahlian dicatat sesuai dokumen PKL semester berjalan.</p>
        </section>
      )}
      {isBoarding && (
        <section className="mt-4 rounded border border-black p-2 text-xs">
          <h3 className="mb-1 font-bold">Lampiran Suplemen Boarding — Diniyah & Tahfidz (Terpisah dari RDM)</h3>
          {(report.boarding_suplemen?.length ?? 0) > 0 ? (
            <table className="mt-1 w-full border-collapse border border-black text-xs">
              <thead><tr><th className="border border-black p-1">Tanggal</th><th className="border border-black p-1">Surah / Materi</th><th className="border border-black p-1">Ayat</th><th className="border border-black p-1">Predikat</th></tr></thead>
              <tbody>{report.boarding_suplemen!.map((row, idx) => <tr key={idx}><td className="border border-black p-1">{row.tanggal}</td><td className="border border-black p-1">{row.surah}</td><td className="border border-black p-1">{row.ayat_awal}–{row.ayat_akhir}</td><td className="border border-black p-1">{row.predikat}</td></tr>)}</tbody>
            </table>
          ) : <p>Belum ada catatan setoran tahfidz pada periode ini.</p>}
        </section>
      )}
      {report.k13.length > 0 && <section className="mt-4"><h3 className="mb-2 font-bold">Arsip K-2013</h3><table className="w-full border-collapse border border-black text-xs"><thead><tr><th className="border border-black p-2">Mapel</th><th className="border border-black p-2">PTS</th><th className="border border-black p-2">PAS</th><th className="border border-black p-2">Akhir</th></tr></thead><tbody>{report.k13.map((row, index) => <tr key={index}><td className="border border-black p-2">{String(row.nama_mapel ?? '')}</td><td className="border border-black p-2">{String(row.nilai_pts ?? '-')}</td><td className="border border-black p-2">{String(row.nilai_pas ?? '-')}</td><td className="border border-black p-2">{String(row.nilai_akhir ?? '-')}</td></tr>)}</tbody></table></section>}
      <div className="mt-10 grid grid-cols-3 gap-6 text-center text-xs"><div>Wali Kelas<p className="mt-16">( .......................... )</p></div><div>Orang Tua / Wali<p className="mt-16">( .......................... )</p></div><div>Kepala Sekolah<p className="mt-16">( .......................... )</p></div></div>
    </article>
  )
}

export function RaporPrintView({ report, onClose }: { report: RaporReport; onClose: () => void }) {
  return (
    <Dialog open onClose={onClose} wide title={report.title}>
      <div className="rapor-print-area bg-white text-black">
        <div className="mb-4 flex justify-end gap-2 print:hidden"><Button size="sm" variant="outline" onClick={onClose}><X size={14} /> Tutup</Button><Button size="sm" onClick={() => window.print()}><Printer size={14} /> Cetak</Button></div>
        <RaporDocument report={report} />
      </div>
    </Dialog>
  )
}

export function RaporBulkPrintView({ batch, onClose }: { batch: RaporBatchReport; onClose: () => void }) {
  return (
    <Dialog open onClose={onClose} wide title={`${batch.title} (${batch.total_students} Siswa)`}>
      <div className="rapor-print-area bg-white text-black">
        <div className="mb-4 flex flex-wrap items-center justify-between gap-2 print:hidden">
          <div className="text-xs font-semibold text-gray-600">Siap cetak {batch.total_students} rapor siswa sekaligus (otomatis pindah halaman per siswa).</div>
          <div className="flex gap-2">
            <Button size="sm" variant="outline" onClick={onClose}><X size={14} /> Tutup</Button>
            <Button size="sm" onClick={() => window.print()}><Printer size={14} /> Cetak Semua ({batch.total_students})</Button>
          </div>
        </div>
        {batch.reports.map((report, index) => (
          <RaporDocument key={report.siswa.id_siswa} report={report} pageBreak={index < batch.reports.length - 1} />
        ))}
      </div>
    </Dialog>
  )
}

export function LegerPrintView({ leger, onClose }: { leger: RaporLeger; onClose: () => void }) {
  const subjectIds = Array.from(new Set([...Object.keys(leger.subjects).map(Number)]))
  return <Dialog open onClose={onClose} wide title={leger.title}><div className="rapor-print-area bg-white text-black"><div className="mb-4 flex justify-end gap-2 print:hidden"><Button size="sm" variant="outline" onClick={onClose}><X size={14} /> Tutup</Button><Button size="sm" onClick={() => window.print()}><Printer size={14} /> Cetak</Button></div><header className="mb-4 text-center"><h2 className="text-lg font-bold uppercase underline">{leger.title}</h2><p>{leger.kelas.nama_kelas} • {leger.period.tahun} / {leger.period.semester}</p></header><table className="w-full border-collapse border border-black text-xs"><thead><tr><th className="border border-black p-2">No</th><th className="border border-black p-2">Nama</th><th className="border border-black p-2">NIS</th>{subjectIds.map((id) => <th key={id} className="border border-black p-2">{leger.subjects[id]}</th>)}</tr></thead><tbody>{leger.items.map((row, index) => <tr key={row.id_siswa}><td className="border border-black p-2">{index + 1}</td><td className="border border-black p-2">{row.nama_siswa}</td><td className="border border-black p-2">{row.nis}</td>{subjectIds.map((id) => <td key={id} className="border border-black p-2 text-center">{row.km?.[id]?.nilai ?? row.k13?.[id]?.nilai ?? '-'}</td>)}</tr>)}</tbody></table></div></Dialog>
}
