import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FilePlus2, RefreshCw, Save, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import type { RaporOptions, RaporWaliGrid } from './types'

type SikapDraft = { predikat: string; deskripsi: string }
type WaliDraft = Record<string, { catatan: string; sakit: string; izin: string; alpa: string; prestasi: { ranking: string; deskripsi: string; p1: string; p1_desk: string; p2: string; p2_desk: string; p3: string; p3_desk: string }; sikap: Record<string, SikapDraft>; naik: boolean; ekstra: Record<string, { nilai: string; deskripsi: string }> }>

function WaliEditor({ grid, options }: { grid: RaporWaliGrid; options: RaporOptions }) {
  const [matOpen, setMatOpen] = useState(false)
  const [matStudentId, setMatStudentId] = useState('')
  const [matAsal, setMatAsal] = useState('')
  const [matScores, setMatScores] = useState<Record<number, string>>({})
  const [draft, setDraft] = useState<WaliDraft>(() => {
    const next: WaliDraft = {}
    for (const student of grid.siswa) {
      const sid = student.id_siswa; const prestasi = grid.prestasi[sid] ?? {}; const sikap: Record<string, SikapDraft> = {}
      for (const jenis of ['1', '2']) sikap[jenis] = { predikat: grid.sikap[sid]?.[jenis]?.predikat ?? 'B', deskripsi: grid.sikap[sid]?.[jenis]?.deskripsi ?? '' }
      const ekstra: Record<string, { nilai: string; deskripsi: string }> = {}
      for (const id of Object.keys(grid.daftar_ekstra)) ekstra[id] = { nilai: grid.ekstra[sid]?.[id]?.nilai?.toString() ?? '', deskripsi: grid.ekstra[sid]?.[id]?.deskripsi ?? '' }
      next[sid] = { catatan: grid.catatan[sid]?.deskripsi ?? '', sakit: grid.kehadiran[sid]?.sakit?.toString() ?? '0', izin: grid.kehadiran[sid]?.izin?.toString() ?? '0', alpa: grid.kehadiran[sid]?.alpa?.toString() ?? '0', prestasi: { ranking: prestasi.ranking?.toString() ?? '1', deskripsi: prestasi.deskripsi?.toString() ?? '', p1: prestasi.p1?.toString() ?? '', p1_desk: prestasi.p1_desk?.toString() ?? '', p2: prestasi.p2?.toString() ?? '', p2_desk: prestasi.p2_desk?.toString() ?? '', p3: prestasi.p3?.toString() ?? '', p3_desk: prestasi.p3_desk?.toString() ?? '' }, sikap, naik: Boolean(grid.naik[sid]?.naik), ekstra }
    }
    return next
  })
  const qc = useQueryClient(); const { toast } = useToast()
  const save = useMutation({
    mutationFn: () => apiFetch('/rapor/wali/save', {
      method: 'POST',
      body: {
        id_kelas: grid.kelas.id_kelas,
        items: grid.siswa.map((student) => ({
          id_siswa: student.id_siswa,
          catatan: draft[student.id_siswa].catatan,
          sakit: draft[student.id_siswa].sakit,
          izin: draft[student.id_siswa].izin,
          alpa: draft[student.id_siswa].alpa,
          prestasi: draft[student.id_siswa].prestasi,
          sikap: Object.entries(draft[student.id_siswa].sikap).map(([jenis, value]) => ({ jenis: Number(jenis), ...value })),
          naik: draft[student.id_siswa].naik,
          ekstra: Object.entries(draft[student.id_siswa].ekstra).map(([id, value]) => ({ id_ekstra: Number(id), ...value })),
        })),
      },
    }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-wali-grid'] }); toast('Data rapor wali kelas disimpan.', 'success') },
  })
  const sync = useMutation({ mutationFn: () => apiFetch('/rapor/wali/kehadiran/sync', { method: 'POST', body: { id_kelas: grid.kelas.id_kelas } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-wali-grid'] }); toast('Kehadiran disinkronkan dari presensi.', 'success') } })
  const saveMat = useMutation({
    mutationFn: () => apiFetch('/rapor/matrikulasi/save', {
      method: 'POST',
      body: {
        id_siswa: Number(matStudentId),
        id_kelas: grid.kelas.id_kelas,
        asal_sekolah: matAsal || 'Sekolah Asal',
        items: Object.entries(matScores).filter(([, v]) => v.trim() !== '').map(([id_mapel, nilai_akhir]) => ({ id_mapel: Number(id_mapel), nilai_akhir: Number(nilai_akhir) })),
      },
    }),
    onSuccess: (r) => { setMatOpen(false); setMatScores({}); toast(r.message, 'success') },
    onError: (e: Error) => toast(e.message, 'error'),
  })
  const patch = (sid: number, values: Partial<WaliDraft[string]>) => setDraft({ ...draft, [sid]: { ...draft[sid], ...values } })
  return <div className="space-y-4"><div className="flex flex-wrap items-center justify-between gap-2"><div className="text-sm font-semibold">{grid.kelas.nama_kelas} • {grid.siswa.length} siswa</div><div className="flex flex-wrap gap-2"><Button size="sm" variant="outline" onClick={() => setMatOpen(true)}><FilePlus2 size={14} /> Nilai Matrikulasi Pindahan</Button><Button size="sm" variant="outline" onClick={() => sync.mutate()} disabled={sync.isPending}><RefreshCw size={14} /> Sinkronkan Kehadiran</Button><Button size="sm" onClick={() => save.mutate()} disabled={save.isPending}><Save size={14} /> Simpan Semua</Button></div></div>
    <Dialog open={matOpen} onClose={() => setMatOpen(false)} wide title="Input Nilai Matrikulasi Siswa Pindahan">
      <div className="space-y-3 p-1 text-xs">
        <p className="text-[var(--muted)]">Masukkan langsung nilai transfer dari rapor sekolah asal agar siswa pindahan tetap mendapatkan nilai rapor tanpa mengulang seluruh tugas formatif yang terlewat.</p>
        <div className="grid gap-2 sm:grid-cols-2">
          <label className="font-semibold">Siswa Pindahan<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={matStudentId} onChange={(e) => setMatStudentId(e.target.value)}><option value="">Pilih siswa</option>{grid.siswa.map((s) => <option key={s.id_siswa} value={s.id_siswa}>{s.nama} ({s.nis})</option>)}</select></label>
          <label className="font-semibold">Nama Sekolah Asal<Input className="mt-1" value={matAsal} onChange={(e) => setMatAsal(e.target.value)} placeholder="Mis. SMPN 1 Kota Asal" /></label>
        </div>
        <div className="max-h-64 space-y-2 overflow-y-auto rounded-lg border border-[var(--border)] p-3">
          {options.mapel.map((m) => (
            <div key={m.id_mapel} className="grid grid-cols-[1fr_110px] items-center gap-2">
              <span className="font-medium">{m.nama_mapel}</span>
              <Input type="number" min={0} max={100} placeholder="Nilai (0-100)" value={matScores[m.id_mapel] ?? ''} onChange={(e) => setMatScores((prev) => ({ ...prev, [m.id_mapel]: e.target.value }))} />
            </div>
          ))}
        </div>
        <div className="flex justify-end gap-2">
          <Button size="sm" variant="outline" onClick={() => setMatOpen(false)}>Batal</Button>
          <Button size="sm" disabled={!matStudentId || Object.values(matScores).every((v) => !v.trim()) || saveMat.isPending} onClick={() => saveMat.mutate()}>{saveMat.isPending ? 'Menyimpan…' : 'Simpan Nilai Matrikulasi'}</Button>
        </div>
      </div>
    </Dialog>{(save.error || sync.error) && <div className="rounded-lg bg-red-500/10 p-2 text-sm font-semibold text-red-600">{((save.error || sync.error) as Error).message}</div>}{grid.siswa.map((student) => { const row = draft[student.id_siswa]; return <Card key={student.id_siswa}><CardHeader>{student.nama} <span className="font-normal text-[var(--muted)]">• {student.nis}</span></CardHeader><div className="grid gap-4 p-4 lg:grid-cols-2"><div className="space-y-3"><label className="block text-xs font-semibold">Catatan Wali Kelas<Textarea className="mt-1" value={row.catatan} onChange={(event) => patch(student.id_siswa, { catatan: event.target.value })} /></label><div className="grid grid-cols-3 gap-2">{(['sakit', 'izin', 'alpa'] as const).map((field) => <label key={field} className="text-xs font-semibold capitalize">{field}<Input className="mt-1" type="number" min={0} max={366} value={row[field]} onChange={(event) => patch(student.id_siswa, { [field]: event.target.value })} /></label>)}</div><div className="grid grid-cols-2 gap-2"><label className="text-xs font-semibold">Ranking Prestasi<Input className="mt-1" type="number" min={1} value={row.prestasi.ranking} onChange={(event) => patch(student.id_siswa, { prestasi: { ...row.prestasi, ranking: event.target.value } })} /></label><label className="text-xs font-semibold">Deskripsi Prestasi<Input className="mt-1" value={row.prestasi.deskripsi} onChange={(event) => patch(student.id_siswa, { prestasi: { ...row.prestasi, deskripsi: event.target.value } })} /></label></div>{[1, 2, 3].map((number) => <div key={number} className="grid grid-cols-2 gap-2"><Input placeholder={`Prestasi ${number}`} value={row.prestasi[`p${number}` as keyof typeof row.prestasi]} onChange={(event) => patch(student.id_siswa, { prestasi: { ...row.prestasi, [`p${number}`]: event.target.value } })} /><Input placeholder={`Keterangan ${number}`} value={row.prestasi[`p${number}_desk` as keyof typeof row.prestasi]} onChange={(event) => patch(student.id_siswa, { prestasi: { ...row.prestasi, [`p${number}_desk`]: event.target.value } })} /></div>)}</div><div className="space-y-3">{['1', '2'].map((jenis) => <div key={jenis} className="rounded-lg border border-[var(--border)] p-3"><div className="mb-2 text-xs font-bold">Sikap {jenis === '1' ? 'Spiritual' : 'Sosial'}</div><select className="mb-2 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={row.sikap[jenis].predikat} onChange={(event) => patch(student.id_siswa, { sikap: { ...row.sikap, [jenis]: { ...row.sikap[jenis], predikat: event.target.value } } })}>{['A', 'B', 'C', 'D'].map((value) => <option key={value} value={value}>{value}</option>)}</select><Textarea placeholder="Deskripsi sikap" value={row.sikap[jenis].deskripsi} onChange={(event) => patch(student.id_siswa, { sikap: { ...row.sikap, [jenis]: { ...row.sikap[jenis], deskripsi: event.target.value } } })} /></div>)}{Object.entries(grid.daftar_ekstra).map(([id, extra]) => <div key={id} className="rounded-lg border border-[var(--border)] p-3"><div className="mb-2 text-xs font-bold">{extra.nama_ekstra}</div><div className="grid grid-cols-[100px_1fr] gap-2"><Input type="number" min={0} max={100} placeholder="Nilai" value={row.ekstra[id]?.nilai ?? ''} onChange={(event) => patch(student.id_siswa, { ekstra: { ...row.ekstra, [id]: { ...row.ekstra[id], nilai: event.target.value } } })} /><Input placeholder="Deskripsi" value={row.ekstra[id]?.deskripsi ?? ''} onChange={(event) => patch(student.id_siswa, { ekstra: { ...row.ekstra, [id]: { ...row.ekstra[id], deskripsi: event.target.value } } })} /></div></div>)}<label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" checked={row.naik} onChange={(event) => patch(student.id_siswa, { naik: event.target.checked })} /> Naik kelas / lulus</label></div></div></Card> })}</div>
}

export function WaliKelasTab({ boot, options }: { boot: BootstrapData; options: RaporOptions }) {
  const [classId, setClassId] = useState(''); const query = useQuery({ queryKey: ['rapor-wali-grid', classId], queryFn: async () => apiFetch<RaporWaliGrid>(`/rapor/wali/grid?id_kelas=${classId}`), enabled: Boolean(classId) })
  return <div className="space-y-4"><Card><CardHeader className="flex items-center gap-2"><Users size={16} /> Rapor Siswa Perwalian</CardHeader><div className="p-3"><select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={classId} onChange={(event) => setClassId(event.target.value)}><option value="">Pilih kelas perwalian</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></div></Card>{query.isLoading ? <Skeleton className="h-64" /> : query.error ? <div className="rounded-xl bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(query.error as Error).message}</div> : query.data ? <WaliEditor key={`${classId}-${query.dataUpdatedAt}`} grid={query.data.data} options={options} /> : null}</div>
}
