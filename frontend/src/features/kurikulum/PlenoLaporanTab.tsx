import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Award, BarChart3, FilePenLine, Plus, Printer, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { PlenoDialog } from './PlenoDialog'
import { QueryError, formatDate } from './KurikulumShared'
import type { LaporanData, PlenoItem } from './types'

interface SklRow {
  id: number; id_siswa: number; nama_siswa: string; nis: string; nisn: string; nama_kelas: string | null
  nomor_skl: string; nomor_ijazah: string | null; nilai_rata_ijazah: number; status_lulus: string
  tanggal_lulus: string; verify_token: string; transcript_hash: string; locked_at: string
}
interface SklResponse {
  sekolah: { nama: string; kepsek: string; nip: string; kota: string }
  items: SklRow[]
  students: Array<{ id_siswa: number; nama: string; nis: string; nisn: string; nama_kelas: string | null }>
}

export default function PlenoLaporanTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [section, setSection] = useState<'pleno' | 'skl' | 'laporan'>('pleno')
  const [open, setOpen] = useState(false); const [editing, setEditing] = useState<PlenoItem | null>(null); const [deleting, setDeleting] = useState<PlenoItem | null>(null)
  const [sklForm, setSklForm] = useState({ id_siswa: 0, nomor_skl: '', nomor_ijazah: '', nilai_rata_ijazah: '', status_lulus: 'LULUS', tanggal_lulus: new Date().toISOString().slice(0, 10) })
  const pleno = useQuery({ queryKey: ['kurikulum-pleno'], queryFn: async () => (await apiFetch<{ items: PlenoItem[]; stats: Record<string, number> }>('/kurikulum/pleno')).data })
  const sklQuery = useQuery({ queryKey: ['kurikulum-skl'], queryFn: async () => (await apiFetch<SklResponse>('/kurikulum/skl')).data, enabled: section === 'skl' })
  const laporan = useQuery({ queryKey: ['kurikulum-laporan'], queryFn: async () => (await apiFetch<LaporanData>('/kurikulum/laporan')).data, enabled: section === 'laporan' })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/pleno/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-pleno'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const issueSkl = useMutation({
    mutationFn: () => apiFetch('/kurikulum/skl/issue', { method: 'POST', body: sklForm }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-skl'] }); setSklForm({ id_siswa: 0, nomor_skl: '', nomor_ijazah: '', nilai_rata_ijazah: '', status_lulus: 'LULUS', tanggal_lulus: new Date().toISOString().slice(0, 10) }); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const delSkl = useMutation({
    mutationFn: (id: number) => apiFetch('/kurikulum/skl/delete', { method: 'POST', body: { id } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-skl'] }); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  async function printPleno(id: number) {
    try {
      const { data: result } = await apiFetch<{ item: PlenoItem }>(`/kurikulum/pleno/print?id=${id}`)
      const row = result.item
      if (!printTables('Berita Acara Asesmen / TKA / Pleno', [{
        headers: ['Data', 'Keterangan'],
        rows: [['Nomor BA', row.nomor_ba], ['Jenis', row.jenis.replace(/_/g, ' ')], ['Tanggal', formatDate(row.tanggal)], ['Judul', row.judul], ['Pimpinan rapat', row.pimpinan_rapat], ['Jumlah hadir', row.jumlah_hadir], ['Peserta siswa', row.total_peserta_siswa], ['Ringkasan keputusan', row.ringkasan_keputusan], ['Tindak lanjut', row.tindak_lanjut], ['Status', row.status]],
      }])) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }
  function printSkl(row: SklRow) {
    const verifyUrl = `${window.location.origin}/api/v1/public/verify-skl/${row.verify_token}`
    const school = sklQuery.data?.sekolah
    if (!printTables(`Surat Keterangan Lulus (SKL) — ${school?.nama || 'Satuan Pendidikan'}`, [{
      headers: ['Identitas & Verifikasi SKL', 'Keterangan'],
      rows: [
        ['Nomor SKL', row.nomor_skl],
        ['Nama Peserta Didik', row.nama_siswa],
        ['NIS / NISN', `${row.nis} / ${row.nisn}`],
        ['Kelas', row.nama_kelas || '-'],
        ['Keputusan Kelulusan', row.status_lulus],
        ['Rata-Rata Nilai Ijazah', Number(row.nilai_rata_ijazah).toFixed(2)],
        ['Nomor Seri Blanko Ijazah', row.nomor_ijazah || '(Menunggu blanko fisik)'],
        ['Tanggal Penetapan', formatDate(row.tanggal_lulus)],
        ['Kode Verifikasi QR Publik', `${row.verify_token} — ${verifyUrl}`],
        ['Sidik Jari Kriptografis (SHA-256)', row.transcript_hash],
        ['Kepala Sekolah / Madrasah', `${school?.kepsek || '-'} (NIP: ${school?.nip || '-'})`],
      ],
    }])) toast('Izinkan pop-up untuk mencetak SKL.', 'error')
  }
  return <div className="space-y-4"><div className="flex flex-wrap gap-2"><Button size="sm" variant={section === 'pleno' ? 'primary' : 'outline'} onClick={() => setSection('pleno')}>Asesmen &amp; Pleno</Button><Button size="sm" variant={section === 'skl' ? 'primary' : 'outline'} onClick={() => setSection('skl')}><Award size={13} /> SKL &amp; Kelulusan</Button><Button size="sm" variant={section === 'laporan' ? 'primary' : 'outline'} onClick={() => setSection('laporan')}><BarChart3 size={13} /> Laporan Kurikulum</Button></div><QueryError error={pleno.error} /><QueryError error={sklQuery.error} /><QueryError error={laporan.error} />
    {section === 'pleno' ? <Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span>Berita Acara Asesmen / TKA / Pleno</span><Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}><Plus size={13} /> Berita Acara</Button></CardHeader><div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-4">{[['Pleno', pleno.data?.stats.pleno_total], ['Disahkan', pleno.data?.stats.pleno_disahkan], ['Peserta TKA', pleno.data?.stats.tka_peserta], ['Bank Soal', pleno.data?.stats.bank_soal]].map(([label, value]) => <div key={label} className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">{label}</div><strong className="text-xl">{value ?? 0}</strong></div>)}</div><DataTable<PlenoItem> rows={pleno.data?.items ?? []} getRowKey={(row) => row.id} loading={pleno.isLoading} emptyTitle="Belum ada berita acara" columns={[
      { key: 'judul', header: 'Judul', render: (row) => <div><strong>{row.judul}</strong><div className="text-xs text-[var(--muted)]">{row.nomor_ba || '-'}</div></div> }, { key: 'jenis', header: 'Jenis', render: (row) => row.jenis.replace(/_/g, ' ') }, { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tanggal) }, { key: 'peserta', header: 'Peserta', render: (row) => `${row.jumlah_hadir} hadir • ${row.total_peserta_siswa} siswa` }, { key: 'keputusan', header: 'Keputusan', render: (row) => <span className="text-xs">{row.ringkasan_keputusan || '-'}</span> }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'disahkan' ? 'success' : 'neutral'}>{row.status}</Badge> }, { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" aria-label="Cetak berita acara" onClick={() => printPleno(row.id)}><Printer size={13} /></Button><Button size="sm" variant="ghost" onClick={() => { setEditing(row); setOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleting(row)}><Trash2 size={13} className="text-red-600" /></Button></div> },
    ]} /></Card> : section === 'skl' ? (
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Penerbitan SKL Ber-QR Code &amp; Kunci Transkrip Ijazah</span><Badge tone="info">Verifikasi Publik SHA-256</Badge></CardHeader>
        <div className="grid gap-2 border-b border-[var(--border)] p-3 sm:grid-cols-6">
          <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-xs sm:col-span-2" value={sklForm.id_siswa} onChange={(e) => setSklForm({ ...sklForm, id_siswa: Number(e.target.value) })}>
            <option value={0}>Pilih siswa kelas akhir…</option>
            {(sklQuery.data?.students ?? []).map((s) => <option key={s.id_siswa} value={s.id_siswa}>{s.nama_kelas ? `[${s.nama_kelas}] ` : ''}{s.nama} ({s.nisn || s.nis})</option>)}
          </select>
          <Input placeholder="No. SKL (otomatis jika kosong)" value={sklForm.nomor_skl} onChange={(e) => setSklForm({ ...sklForm, nomor_skl: e.target.value })} />
          <Input placeholder="No. Blanko Ijazah (opsional)" value={sklForm.nomor_ijazah} onChange={(e) => setSklForm({ ...sklForm, nomor_ijazah: e.target.value })} />
          <Input type="number" step="0.01" placeholder="Rata-rata (otomatis)" value={sklForm.nilai_rata_ijazah} onChange={(e) => setSklForm({ ...sklForm, nilai_rata_ijazah: e.target.value })} />
          <Button size="sm" disabled={!sklForm.id_siswa || issueSkl.isPending} onClick={() => issueSkl.mutate()}><Award size={13} /> Terbitkan SKL</Button>
        </div>
        <DataTable<SklRow> rows={sklQuery.data?.items ?? []} getRowKey={(row) => row.id} loading={sklQuery.isLoading} emptyTitle="Belum ada SKL diterbitkan" columns={[
          { key: 'siswa', header: 'Peserta Didik', render: (row) => <div><strong>{row.nama_siswa}</strong><div className="text-xs text-[var(--muted)]">{row.nama_kelas || '-'} • NISN {row.nisn}</div></div> },
          { key: 'skl', header: 'Nomor SKL / Ijazah', render: (row) => <div className="text-xs"><div className="font-mono font-semibold">{row.nomor_skl}</div><div className="text-[var(--muted)]">Ijazah: {row.nomor_ijazah || '-'}</div></div> },
          { key: 'nilai', header: 'Rata Transkrip', render: (row) => <Badge tone="info">{Number(row.nilai_rata_ijazah).toFixed(2)}</Badge> },
          { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status_lulus === 'LULUS' ? 'success' : 'danger'}>{row.status_lulus}</Badge> },
          { key: 'token', header: 'Token QR Publik', render: (row) => <a href={`/api/v1/public/verify-skl/${row.verify_token}`} target="_blank" rel="noreferrer" className="font-mono text-xs text-teal-700 underline dark:text-teal-300">{row.verify_token}</a> },
          { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => printSkl(row)}><Printer size={12} /> Cetak SKL</Button><Button size="sm" variant="ghost" onClick={() => delSkl.mutate(row.id)}><Trash2 size={12} className="text-red-600" /></Button></div> },
        ]} />
      </Card>
    ) : <div className="space-y-4" id="kurikulum-print"><div className="flex justify-end print-hidden"><Button size="sm" variant="outline" onClick={() => window.print()}><Printer size={13} /> Cetak Laporan</Button></div>{laporan.data && <><div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{Object.entries(laporan.data.evidence).map(([key, value]) => <Card key={key} className="p-4"><div className="text-xs font-semibold uppercase text-[var(--muted)]">{key.replace(/_/g, ' ')}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}</div><Card><CardHeader>Ringkasan Kesiapan Kurikulum</CardHeader><div className="grid gap-3 p-4 text-sm sm:grid-cols-2"><p>Progres bab: <strong>{laporan.data.progress.bab_pct ?? 0}%</strong></p><p>Progres discovery: <strong>{laporan.data.progress.discovery_pct ?? 0}%</strong></p><p>Perangkat disahkan: <strong>{laporan.data.perangkat_stats.disahkan ?? 0}</strong> / {laporan.data.perangkat_stats.total ?? 0}</p><p>Supervisi selesai: <strong>{laporan.data.supervisi_stats.selesai ?? 0}</strong> / {laporan.data.supervisi_stats.total ?? 0}</p></div></Card></>}</div>}
    <PlenoDialog open={open} onClose={() => { setOpen(false); setEditing(null) }} record={editing} /><ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Berita Acara?" loading={remove.isPending} />
  </div>
}
