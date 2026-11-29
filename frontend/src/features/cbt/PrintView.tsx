import { Printer, X } from 'lucide-react'
import { Button, Dialog } from '../../components/ui/ui'
import type { CbtPrintData } from './types'

export function PrintView({ data, schoolName, onClose }: { data: CbtPrintData; schoolName: string; onClose: () => void }) {
  const title = data.type === 'kartu' ? 'Kartu Peserta Ujian' : data.type === 'absen' ? 'Daftar Hadir Ujian' : data.type === 'berita' ? 'Berita Acara Ujian' : 'Daftar Pengawas Ujian'
  const kop = data.kop[data.type === 'pengawas' ? 'berita' : data.type] ?? {}
  return (
    <Dialog open onClose={onClose} wide title={title}>
      <div className="cbt-print-area bg-white text-black">
        <div className="mb-4 flex justify-end gap-2 print:hidden"><Button size="sm" variant="outline" onClick={onClose}><X size={14} /> Tutup</Button><Button size="sm" onClick={() => window.print()}><Printer size={14} /> Cetak</Button></div>
        <header className="mb-4 text-center">
          {(kop.header_1 || kop.header_2 || kop.header_3 || kop.header_4) ? <>{[kop.header_1, kop.header_2, kop.header_3, kop.header_4].filter(Boolean).map((line, index) => <div key={index} className={index === 0 ? 'font-bold uppercase' : ''}>{line}</div>)}</> : <><div className="font-bold uppercase">{schoolName}</div><div>Panitia Ujian CBT</div></>}
          <h2 className="mt-2 text-lg font-bold uppercase underline">{title}</h2>
          <p className="text-sm">{data.bank.bank_kode} — {data.bank.nama_mapel || data.bank.bank_nama}</p>
          <p className="text-sm">{data.jadwal.tgl_mulai} s/d {data.jadwal.tgl_selesai} • {data.jadwal.durasi_ujian} menit</p>
        </header>

        {data.type === 'kartu' && <div className="grid grid-cols-2 gap-3">{data.items.map((item) => <section key={item.id_siswa} className="break-inside-avoid rounded border border-black p-3"><div className="mb-2 border-b border-black pb-1 text-center text-xs font-bold">KARTU PESERTA CBT</div><table className="w-full text-xs"><tbody><tr><td className="w-24">Nama</td><td>: <b>{item.nama_siswa}</b></td></tr><tr><td>NIS</td><td>: {item.nis}</td></tr><tr><td>Kelas</td><td>: {item.nama_kelas}</td></tr><tr><td>No. Peserta</td><td>: <b>{item.nomor_peserta}</b></td></tr><tr><td>Ruang / Sesi</td><td>: {item.nama_ruang} / {item.nama_sesi}</td></tr></tbody></table></section>)}</div>}

        {data.type === 'absen' && <table className="w-full border-collapse text-xs"><thead><tr><th className="border border-black p-2">No</th><th className="border border-black p-2">Nomor Peserta</th><th className="border border-black p-2">Nama</th><th className="border border-black p-2">Kelas</th><th className="border border-black p-2">Ruang / Sesi</th><th className="border border-black p-2">Tanda Tangan</th></tr></thead><tbody>{data.items.map((item, index) => <tr key={item.id_siswa}><td className="border border-black p-2">{index + 1}</td><td className="border border-black p-2">{item.nomor_peserta}</td><td className="border border-black p-2">{item.nama_siswa}</td><td className="border border-black p-2">{item.nama_kelas}</td><td className="border border-black p-2">{item.nama_ruang} / {item.nama_sesi}</td><td className="h-8 border border-black p-2" /></tr>)}</tbody></table>}

        {data.type === 'berita' && <div className="space-y-3 text-sm leading-relaxed"><p>Pada hari dan tanggal pelaksanaan ujian tersebut di atas, Panitia CBT telah melaksanakan ujian untuk <b>{data.items.length}</b> peserta yang tercantum dalam daftar hadir.</p><p>Pelaksanaan berjalan sesuai dengan jadwal, tata tertib, serta ketentuan ujian yang telah ditetapkan. Keadaan ruang ujian dan perangkat pendukung selama pelaksanaan dinyatakan dalam kondisi baik, kecuali hal-hal yang dicatat dalam log pelaksanaan.</p><div className="grid grid-cols-2 gap-8 pt-8 text-center"><div>Proktor<p className="mt-16 font-bold">( .................................. )</p></div><div>Pengawas<p className="mt-16 font-bold">( .................................. )</p></div></div></div>}

        {data.type === 'pengawas' && <table className="w-full border-collapse text-sm"><thead><tr><th className="border border-black p-2">No</th><th className="border border-black p-2">Nama Pengawas</th><th className="border border-black p-2">Ruang</th><th className="border border-black p-2">Sesi</th><th className="border border-black p-2">Tanda Tangan</th></tr></thead><tbody>{data.items.map((item, index) => <tr key={String(item.id_pengawas)}><td className="border border-black p-2">{index + 1}</td><td className="border border-black p-2">{item.nama_guru}</td><td className="border border-black p-2">{item.nama_ruang}</td><td className="border border-black p-2">{item.nama_sesi}</td><td className="h-10 border border-black p-2" /></tr>)}</tbody></table>}
      </div>
    </Dialog>
  )
}
