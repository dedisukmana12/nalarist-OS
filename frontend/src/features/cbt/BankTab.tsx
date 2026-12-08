import { useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, FileSpreadsheet, FolderKanban, Pencil, Plus, Save, Search, Trash2, Upload } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { CBT_QUESTION_TYPES, type CbtBank, type CbtOptions, type CbtQuestion, type CbtTpOption } from './types'
import { QuestionEditor } from './QuestionEditor'
import { SafeHtmlMath } from './SafeHtmlMath'

const bankTypes = ['pg', 'kompleks', 'jodohkan', 'isian', 'esai'] as const
type BankForm = {
  id?: number; bank_kode: string; bank_nama: string; bank_level: string; bank_mapel_id: string; bank_guru_id: string
  id_rm_tp: string
  bank_kelas: number[]; opsi: number; kkm: number; status: boolean; deskripsi: string
  tampil_pg: number; tampil_kompleks: number; tampil_jodohkan: number; tampil_isian: number; tampil_esai: number
  bobot_pg: number; bobot_kompleks: number; bobot_jodohkan: number; bobot_isian: number; bobot_esai: number
}
const emptyBank: BankForm = {
  bank_kode: '', bank_nama: '', bank_level: '', bank_mapel_id: '', bank_guru_id: '', id_rm_tp: '', bank_kelas: [], opsi: 5, kkm: 70, status: true, deskripsi: '',
  tampil_pg: 1, tampil_kompleks: 0, tampil_jodohkan: 0, tampil_isian: 0, tampil_esai: 0,
  bobot_pg: 10, bobot_kompleks: 10, bobot_jodohkan: 10, bobot_isian: 10, bobot_esai: 20,
}

export function BankTab({ boot, options, onNotice }: { boot: BootstrapData; options: CbtOptions; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const canManage = boot.user.permissions.cbt.manage
  const [search, setSearch] = useState('')
  const [selectedBankId, setSelectedBankId] = useState<number | null>(null)
  const [bankDialog, setBankDialog] = useState(false)
  const [bankForm, setBankForm] = useState<BankForm>(emptyBank)
  const [questionEditor, setQuestionEditor] = useState<{ question: CbtQuestion | null } | null>(null)
  const [deleteBank, setDeleteBank] = useState<CbtBank | null>(null)
  const [deleteQuestion, setDeleteQuestion] = useState<CbtQuestion | null>(null)
  const importInput = useRef<HTMLInputElement>(null)

  const banksQuery = useQuery({ queryKey: ['cbt-banks', search], queryFn: async () => apiFetch<CbtBank[]>(`/cbt/banks?q=${encodeURIComponent(search)}`) })
  const banks = banksQuery.data?.data ?? []
  const selectedBank = banks.find((bank) => bank.id_bank === selectedBankId) ?? banks[0] ?? null
  const questionsQuery = useQuery({
    queryKey: ['cbt-questions', selectedBank?.id_bank],
    queryFn: async () => apiFetch<CbtQuestion[]>(`/cbt/questions?bank_id=${selectedBank?.id_bank}`),
    enabled: Boolean(selectedBank),
  })
  const questions = questionsQuery.data?.data ?? []
  const tpOptionsQuery = useQuery({
    queryKey: ['cbt-tp-options', bankForm.bank_mapel_id],
    queryFn: async () => apiFetch<CbtTpOption[]>(`/cbt/tp-options?id_mapel=${bankForm.bank_mapel_id}`),
    enabled: bankDialog && Boolean(bankForm.bank_mapel_id),
  })
  const tpOptions = tpOptionsQuery.data?.data ?? []
  const invalidateBanks = () => { qc.invalidateQueries({ queryKey: ['cbt-banks'] }); qc.invalidateQueries({ queryKey: ['cbt-overview'] }); qc.invalidateQueries({ queryKey: ['cbt-schedules'] }) }
  const saveBank = useMutation({
    mutationFn: () => apiFetch<{ id: number }>('/cbt/banks/save', { method: 'POST', body: {
      ...bankForm,
      id: bankForm.id,
      bank_mapel_id: Number(bankForm.bank_mapel_id),
      bank_guru_id: Number(bankForm.bank_guru_id),
      id_rm_tp: bankForm.id_rm_tp ? Number(bankForm.id_rm_tp) : null,
      status: bankForm.status ? 1 : 0,
    } }),
    onSuccess: (response) => { invalidateBanks(); setSelectedBankId(response.data.id); setBankDialog(false); onNotice('Bank soal berhasil disimpan.') },
  })
  const removeBank = useMutation({
    mutationFn: () => apiFetch('/cbt/banks/delete', { method: 'POST', body: { id: deleteBank?.id_bank } }),
    onSuccess: () => { invalidateBanks(); setDeleteBank(null); if (selectedBank?.id_bank === deleteBank?.id_bank) setSelectedBankId(null); onNotice('Bank soal dinonaktifkan.') },
  })
  const removeQuestion = useMutation({
    mutationFn: () => apiFetch('/cbt/questions/delete', { method: 'POST', body: { id: deleteQuestion?.id_soal } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['cbt-questions'] }); invalidateBanks(); setDeleteQuestion(null); onNotice('Butir soal dihapus.') },
  })
  const importQuestions = useMutation({
    mutationFn: (file: File) => {
      if (!selectedBank) throw new Error('Pilih bank soal terlebih dahulu.')
      const data = new FormData(); data.append('bank_id', String(selectedBank.id_bank)); data.append('file', file)
      return apiUpload<{ imported: number; errors: Array<{ row: number; message: string }> }>('/cbt/questions/import', data)
    },
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['cbt-questions'] }); invalidateBanks(); onNotice(`${response.data.imported} soal diimpor${response.data.errors.length ? `, ${response.data.errors.length} baris ditolak` : ''}.`) },
  })
  const openBank = (bank?: CbtBank) => {
    setBankForm(bank ? {
      id: bank.id_bank, bank_kode: bank.bank_kode, bank_nama: bank.bank_nama, bank_level: bank.bank_level, bank_mapel_id: String(bank.bank_mapel_id), bank_guru_id: String(bank.bank_guru_id ?? ''),
      id_rm_tp: bank.id_rm_tp ? String(bank.id_rm_tp) : '',
      bank_kelas: bank.class_ids, opsi: bank.opsi, kkm: bank.kkm, status: bank.status === 1, deskripsi: bank.deskripsi ?? '',
      tampil_pg: bank.tampil_pg, tampil_kompleks: bank.tampil_kompleks, tampil_jodohkan: bank.tampil_jodohkan, tampil_isian: bank.tampil_isian, tampil_esai: bank.tampil_esai,
      bobot_pg: bank.bobot_pg, bobot_kompleks: bank.bobot_kompleks, bobot_jodohkan: bank.bobot_jodohkan, bobot_isian: bank.bobot_isian, bobot_esai: bank.bobot_esai,
    } : { ...emptyBank, bank_kelas: [] })
    setBankDialog(true)
  }
  const error = saveBank.error || removeBank.error || removeQuestion.error || importQuestions.error || banksQuery.error || questionsQuery.error

  return (
    <div className="grid gap-4 xl:grid-cols-[340px_1fr]">
      <Card className="self-start">
        <CardHeader className="space-y-3"><div className="flex items-center justify-between gap-2"><span className="flex items-center gap-2"><FolderKanban size={16} /> Bank Soal</span><Button size="sm" onClick={() => openBank()}><Plus size={13} /> Baru</Button></div><div className="relative"><Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" /><Input className="pl-8" placeholder="Cari bank / mapel" value={search} onChange={(event) => setSearch(event.target.value)} /></div></CardHeader>
        <div className="max-h-[65vh] divide-y divide-[var(--border)] overflow-y-auto">
          {banksQuery.isLoading && <Skeleton className="m-3 h-20" />}
          {banks.map((bank) => <button key={bank.id_bank} type="button" onClick={() => setSelectedBankId(bank.id_bank)} className={`w-full p-3 text-left text-sm transition hover:bg-black/5 dark:hover:bg-white/5 ${selectedBank?.id_bank === bank.id_bank ? 'bg-teal-nos/10 ring-1 ring-inset ring-teal-nos/30' : ''}`}><div className="flex items-center justify-between gap-2"><span className="font-bold">{bank.bank_kode}</span><Badge tone={bank.status ? 'success' : 'neutral'}>{bank.status ? 'Aktif' : 'Draft'}</Badge></div><div className="mt-1 text-xs text-[var(--muted)]">{bank.nama_mapel} • {bank.class_names.join(', ') || 'Tanpa kelas'}</div><div className="mt-1 text-xs">{bank.jml_soal} PG • {bank.jml_esai} esai • {bank.status_soal ? 'Soal lengkap' : 'Soal belum lengkap'}{bank.kode_tp ? ` • TP ${bank.kode_tp}` : ''}</div></button>)}
          {!banksQuery.isLoading && banks.length === 0 && <EmptyState title="Belum ada bank soal" />}
        </div>
      </Card>

      <Card>
        {selectedBank ? <>
          <CardHeader className="flex flex-wrap items-center justify-between gap-3"><div><div className="font-bold">{selectedBank.bank_kode} — {selectedBank.bank_nama}</div><div className="text-xs font-normal text-[var(--muted)]">{selectedBank.nama_mapel} • Pemilik: {selectedBank.nama_guru || '-'} • KKM {selectedBank.kkm}{selectedBank.kode_tp ? ` • TP Rapor: ${selectedBank.kode_tp}` : ''}</div></div><div className="flex flex-wrap gap-2"><Button size="sm" variant="outline" onClick={() => openBank(selectedBank)}><Pencil size={13} /> Edit Bank</Button><Button size="sm" variant="outline" onClick={() => setDeleteBank(selectedBank)}><Trash2 size={13} /> Nonaktifkan</Button></div></CardHeader>
          <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] p-3"><Button size="sm" onClick={() => setQuestionEditor({ question: null })}><Plus size={14} /> Tambah Soal</Button><Button size="sm" variant="outline" onClick={() => importInput.current?.click()} disabled={importQuestions.isPending}><Upload size={14} /> Import CSV/XLSX</Button><input ref={importInput} type="file" accept=".csv,.xlsx" className="hidden" onChange={(event) => { const file = event.target.files?.[0]; if (file) importQuestions.mutate(file); event.target.value = '' }} /><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold" href={`/api/v1/cbt/questions/export?bank_id=${selectedBank.id_bank}&format=csv`}><Download size={13} /> CSV</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold" href={`/api/v1/cbt/questions/export?bank_id=${selectedBank.id_bank}&format=xlsx`}><FileSpreadsheet size={13} /> XLSX</a></div>
          {questionsQuery.isLoading ? <Skeleton className="m-4 h-64" /> : <div className="divide-y divide-[var(--border)]">{questions.map((question) => <div key={question.id_soal} className="flex gap-3 p-4"><div className="min-w-10 text-sm font-extrabold text-teal-nos">{question.jenis}.{question.nomor_soal}</div><div className="min-w-0 flex-1"><SafeHtmlMath html={question.soal} className="line-clamp-3 text-sm" /><div className="mt-1 text-xs text-[var(--muted)]">{CBT_QUESTION_TYPES.find((type) => type.value === question.jenis)?.label} • Kesulitan {question.kesulitan} {question.file ? '• Media' : ''}</div></div><div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => setQuestionEditor({ question })}><Pencil size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleteQuestion(question)}><Trash2 size={13} /></Button></div></div>)}{questions.length === 0 && <EmptyState title="Belum ada butir soal" description="Tambahkan soal secara manual atau impor CSV/XLSX." />}</div>}
        </> : <EmptyState title="Pilih bank soal" description="Bank soal yang dapat Anda kelola akan tampil di daftar sebelah kiri." />}
      </Card>

      <Dialog open={bankDialog} onClose={() => setBankDialog(false)} wide title={`${bankForm.id ? 'Edit' : 'Tambah'} Bank Soal`}>
        <div className="grid gap-3 md:grid-cols-2">
          <label className="text-xs font-semibold">Kode Bank<Input className="mt-1" value={bankForm.bank_kode} onChange={(event) => setBankForm({ ...bankForm, bank_kode: event.target.value })} /></label>
          <label className="text-xs font-semibold">Nama Bank<Input className="mt-1" value={bankForm.bank_nama} onChange={(event) => setBankForm({ ...bankForm, bank_nama: event.target.value })} /></label>
          <label className="text-xs font-semibold">Mata Pelajaran<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bankForm.bank_mapel_id} onChange={(event) => setBankForm({ ...bankForm, bank_mapel_id: event.target.value, id_rm_tp: '' })}><option value="">Pilih mapel</option>{options.mapel.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></label>
          {canManage && <label className="text-xs font-semibold">Guru Pemilik<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bankForm.bank_guru_id} onChange={(event) => setBankForm({ ...bankForm, bank_guru_id: event.target.value })}><option value="">Tanpa pemilik</option>{options.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></label>}
          <label className="text-xs font-semibold md:col-span-2">
            Tujuan Pembelajaran (TP Rapor Merdeka · Auto-Transfer Rekap → Rapor)
            <select
              className="mt-1 w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2 text-sm"
              value={bankForm.id_rm_tp}
              disabled={!bankForm.bank_mapel_id || tpOptionsQuery.isLoading}
              onChange={(event) => setBankForm({ ...bankForm, id_rm_tp: event.target.value })}
            >
              <option value="">
                {!bankForm.bank_mapel_id
                  ? 'Pilih mata pelajaran terlebih dahulu'
                  : tpOptionsQuery.isLoading
                    ? 'Memuat daftar TP...'
                    : '-- Tidak ditautkan ke TP (transfer rapor manual) --'}
              </option>
              {tpOptions.map((tp) => (
                <option key={tp.id} value={tp.id}>
                  {tp.kode_tp} (Tk. {tp.tingkat} · KKTP {tp.kktp_nilai}){tp.judul_atp ? ` [${tp.judul_atp}]` : ''} — {tp.deskripsi_tp.slice(0, 80)}
                </option>
              ))}
            </select>
          </label>
          <label className="text-xs font-semibold">Tingkat / Jurusan<Input className="mt-1" value={bankForm.bank_level} onChange={(event) => setBankForm({ ...bankForm, bank_level: event.target.value })} /></label>
          <label className="text-xs font-semibold">Jumlah Opsi<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bankForm.opsi} onChange={(event) => setBankForm({ ...bankForm, opsi: Number(event.target.value) })}><option value={3}>3</option><option value={4}>4</option><option value={5}>5</option></select></label>
          <div className="md:col-span-2"><div className="text-xs font-semibold">Kelas</div><div className="mt-1 flex flex-wrap gap-3 rounded-lg border border-[var(--border)] p-3">{options.kelas.map((item) => <label key={item.id_kelas} className="flex items-center gap-1 text-sm"><input type="checkbox" checked={bankForm.bank_kelas.includes(item.id_kelas)} onChange={(event) => setBankForm({ ...bankForm, bank_kelas: event.target.checked ? [...bankForm.bank_kelas, item.id_kelas] : bankForm.bank_kelas.filter((id) => id !== item.id_kelas) })} /> {item.nama_kelas}</label>)}</div></div>
          <div className="md:col-span-2 overflow-x-auto"><table className="w-full text-sm"><thead><tr className="text-left text-xs text-[var(--muted)]"><th className="p-2">Jenis Soal</th><th className="p-2">Jumlah Ditampilkan</th><th className="p-2">Bobot / Soal</th></tr></thead><tbody>{bankTypes.map((type, index) => <tr key={type} className="border-t border-[var(--border)]"><td className="p-2 font-semibold">{CBT_QUESTION_TYPES[index].label}</td><td className="p-2"><Input type="number" min={0} max={500} value={bankForm[`tampil_${type}`]} onChange={(event) => setBankForm({ ...bankForm, [`tampil_${type}`]: Number(event.target.value) })} /></td><td className="p-2"><Input type="number" min={0} max={99999} value={bankForm[`bobot_${type}`]} onChange={(event) => setBankForm({ ...bankForm, [`bobot_${type}`]: Number(event.target.value) })} /></td></tr>)}</tbody></table></div>
          <label className="text-xs font-semibold">KKM<Input className="mt-1" type="number" min={0} value={bankForm.kkm} onChange={(event) => setBankForm({ ...bankForm, kkm: Number(event.target.value) })} /></label>
          <label className="flex items-end gap-2 pb-2 text-sm"><input type="checkbox" checked={bankForm.status} onChange={(event) => setBankForm({ ...bankForm, status: event.target.checked })} /> Bank aktif</label>
          <label className="text-xs font-semibold md:col-span-2">Deskripsi<Textarea className="mt-1" value={bankForm.deskripsi} onChange={(event) => setBankForm({ ...bankForm, deskripsi: event.target.value })} /></label>
        </div>
        {saveBank.error && <div className="mt-3 text-sm font-semibold text-red-600">{(saveBank.error as Error).message}</div>}
        <div className="mt-4 flex justify-end gap-2"><Button variant="outline" onClick={() => setBankDialog(false)}>Batal</Button><Button onClick={() => saveBank.mutate()} disabled={saveBank.isPending || !bankForm.bank_kode || !bankForm.bank_nama || !bankForm.bank_mapel_id || bankForm.bank_kelas.length === 0}><Save size={14} /> Simpan Bank</Button></div>
      </Dialog>
      {selectedBank && questionEditor && <QuestionEditor bank={selectedBank} question={questionEditor.question} nextNumber={Math.max(0, ...questions.map((item) => item.nomor_soal)) + 1} onClose={() => setQuestionEditor(null)} onSaved={() => { qc.invalidateQueries({ queryKey: ['cbt-questions'] }); invalidateBanks() }} />}
      {error && <div className="fixed bottom-4 right-4 z-40 max-w-md rounded-xl border border-red-500/40 bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(error as Error).message}</div>}
      <ConfirmDialog open={Boolean(deleteBank)} onClose={() => setDeleteBank(null)} onConfirm={() => removeBank.mutate()} title="Nonaktifkan bank soal?" description="Bank tidak akan tersedia untuk jadwal baru. Riwayat paket dan nilai tetap dipertahankan." loading={removeBank.isPending} confirmLabel="Nonaktifkan" />
      <ConfirmDialog open={Boolean(deleteQuestion)} onClose={() => setDeleteQuestion(null)} onConfirm={() => removeQuestion.mutate()} title="Hapus butir soal?" description="Soal yang sudah digunakan peserta tidak dapat dihapus." loading={removeQuestion.isPending} confirmLabel="Hapus" />
    </div>
  )
}
