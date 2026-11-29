import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Save, Sigma, Upload } from 'lucide-react'
import { apiUpload } from '../../lib/api-client'
import { Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { CBT_QUESTION_TYPES, type CbtBank, type CbtQuestion } from './types'
import { SafeHtmlMath } from './SafeHtmlMath'

const letters = ['a', 'b', 'c', 'd', 'e'] as const

function initialForm(question: CbtQuestion | null, nextNumber: number) {
  let complex: string[] = []
  if (question?.jenis === 2) {
    try { const parsed = JSON.parse(question.jawaban); complex = Array.isArray(parsed) ? parsed.map(String) : [] } catch { complex = [] }
  }
  return {
    jenis: question?.jenis ?? 1,
    nomor_soal: question?.nomor_soal ?? nextNumber,
    soal: question?.soal ?? '',
    opsi_a: question?.opsi_a ?? '', opsi_b: question?.opsi_b ?? '', opsi_c: question?.opsi_c ?? '', opsi_d: question?.opsi_d ?? '', opsi_e: question?.opsi_e ?? '',
    jawaban: question?.jawaban ?? '', complex,
    deskripsi: question?.deskripsi ?? '', kesulitan: question?.kesulitan ?? 1, tampilkan: question ? question.tampilkan === 1 : true,
  }
}

export function QuestionEditor({ bank, question, nextNumber, onClose, onSaved }: { bank: CbtBank; question: CbtQuestion | null; nextNumber: number; onClose: () => void; onSaved: () => void }) {
  const [form, setForm] = useState(() => initialForm(question, nextNumber))
  const [media, setMedia] = useState<File | null>(null)
  const [clientError, setClientError] = useState('')
  const save = useMutation({
    mutationFn: () => {
      let answer = form.jawaban
      if (form.jenis === 2) answer = JSON.stringify(form.complex)
      const data = new FormData()
      Object.entries({ bank_id: bank.id_bank, id: question?.id_soal ?? '', jenis: form.jenis, nomor_soal: form.nomor_soal, soal: form.soal, jawaban: answer, deskripsi: form.deskripsi, kesulitan: form.kesulitan, tampilkan: form.tampilkan ? 1 : 0 }).forEach(([key, value]) => data.append(key, String(value)))
      letters.forEach((letter) => data.append(`opsi_${letter}`, form[`opsi_${letter}`]))
      if (media) data.append('media', media)
      return apiUpload<{ id: number }>('/cbt/questions/save', data)
    },
    onSuccess: () => { onSaved(); onClose() },
  })
  const chooseMedia = (file?: File) => {
    setClientError('')
    if (!file) return
    const extension = file.name.split('.').pop()?.toLowerCase() ?? ''
    if (!['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'mp3', 'mp4'].includes(extension)) { setClientError('Ekstensi media tidak diizinkan.'); return }
    if (file.size > 5 * 1024 * 1024) { setClientError('Ukuran media maksimal 5 MB.'); return }
    setMedia(file)
  }
  const submit = () => {
    setClientError('')
    if (!form.soal.trim()) { setClientError('Teks soal wajib diisi.'); return }
    if ([1, 2].includes(form.jenis) && (!form.opsi_a.trim() || !form.opsi_b.trim())) { setClientError('Opsi A dan B wajib diisi.'); return }
    if (form.jenis === 1 && !/^[A-E]$/i.test(form.jawaban)) { setClientError('Jawaban PG harus A-E.'); return }
    if (form.jenis === 2 && form.complex.length === 0) { setClientError('Pilih minimal satu jawaban kompleks.'); return }
    if (form.jenis === 3) {
      try { if (!Array.isArray(JSON.parse(form.jawaban)) || !form.jawaban.trim()) throw new Error() } catch { setClientError('Jawaban menjodohkan harus JSON array pasangan.'); return }
    }
    if (form.jenis === 4 && !form.jawaban.trim()) { setClientError('Jawaban isian wajib diisi.'); return }
    save.mutate()
  }

  return (
    <Dialog open onClose={onClose} wide title={`${question ? 'Edit' : 'Tambah'} Soal — ${bank.bank_kode}`}>
      <div className="grid gap-4 lg:grid-cols-2">
        <div className="space-y-3">
          <div className="grid grid-cols-2 gap-2">
            <label className="text-xs font-semibold">Jenis Soal<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={form.jenis} onChange={(event) => setForm({ ...form, jenis: Number(event.target.value) })}>{CBT_QUESTION_TYPES.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}</select></label>
            <label className="text-xs font-semibold">Nomor Soal<Input className="mt-1" type="number" min={1} value={form.nomor_soal} onChange={(event) => setForm({ ...form, nomor_soal: Number(event.target.value) })} /></label>
          </div>
          <label className="block text-xs font-semibold">Teks Soal (HTML + KaTeX)
            <Textarea className="mt-1 min-h-32" value={form.soal} onChange={(event) => setForm({ ...form, soal: event.target.value })} placeholder="Contoh: Hitung nilai $x^2 + 2x + 1$" />
          </label>
          <div className="flex flex-wrap gap-2"><Button type="button" size="sm" variant="outline" onClick={() => setForm({ ...form, soal: `${form.soal} $x^2 + y^2 = z^2$` })}><Sigma size={13} /> Rumus Inline</Button><Button type="button" size="sm" variant="outline" onClick={() => setForm({ ...form, soal: `${form.soal} $$\\frac{a}{b}$$` })}>Rumus Blok</Button></div>
          {[1, 2].includes(form.jenis) && <div className="space-y-2">{letters.map((letter) => <label key={letter} className="block text-xs font-semibold">Opsi {letter.toUpperCase()}<Textarea className="mt-1 min-h-16" value={form[`opsi_${letter}`]} onChange={(event) => setForm({ ...form, [`opsi_${letter}`]: event.target.value })} /></label>)}</div>}
          <label className="block text-xs font-semibold">Media Soal (opsional)<Input className="mt-1" type="file" accept=".png,.jpg,.jpeg,.webp,.gif,.pdf,.mp3,.mp4" onChange={(event) => chooseMedia(event.target.files?.[0])} /></label>
          {media && <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><Upload size={13} /> {media.name}</div>}
          {question?.file && !media && <a className="text-xs font-semibold text-teal-nos underline" href={`/api/v1/cbt/media?id=${question.id_soal}`} target="_blank" rel="noreferrer">Lihat media lama</a>}
        </div>
        <div className="space-y-3">
          <div className="rounded-xl border border-[var(--border)] p-3">
            <div className="mb-2 text-xs font-bold text-[var(--muted)]">Preview Aman</div>
            <SafeHtmlMath html={form.soal} className="space-y-2 text-sm" />
            {[1, 2].includes(form.jenis) && letters.map((letter) => form[`opsi_${letter}`] ? <div key={letter} className="mt-1 flex gap-2 text-sm"><b>{letter.toUpperCase()}.</b><SafeHtmlMath html={form[`opsi_${letter}`]} /></div> : null)}
          </div>
          <div className="rounded-xl border border-[var(--border)] p-3 text-sm">
            <div className="mb-1 text-xs font-bold text-[var(--muted)]">Kunci Jawaban</div>
            {form.jenis === 1 && <select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2" value={form.jawaban} onChange={(event) => setForm({ ...form, jawaban: event.target.value })}><option value="">Pilih jawaban</option>{letters.map((letter) => <option key={letter} value={letter.toUpperCase()}>{letter.toUpperCase()}</option>)}</select>}
            {form.jenis === 2 && <div className="flex flex-wrap gap-3">{letters.map((letter) => <label key={letter} className="flex items-center gap-1"><input type="checkbox" checked={form.complex.includes(letter.toUpperCase())} onChange={(event) => setForm({ ...form, complex: event.target.checked ? [...form.complex, letter.toUpperCase()] : form.complex.filter((item) => item !== letter.toUpperCase()) })} /> {letter.toUpperCase()}</label>)}</div>}
            {form.jenis === 3 && <><Textarea className="min-h-24 font-mono text-xs" value={form.jawaban} onChange={(event) => setForm({ ...form, jawaban: event.target.value })} placeholder='[["A","1"],["B","2"]]' /><p className="mt-1 text-xs text-[var(--muted)]">Gunakan pasangan JSON, misalnya [[&quot;A&quot;,&quot;1&quot;],[&quot;B&quot;,&quot;2&quot;]].</p></>}
            {form.jenis === 4 && <Input value={form.jawaban} onChange={(event) => setForm({ ...form, jawaban: event.target.value })} placeholder="Jawaban benar; alternatif dipisah |" />}
            {form.jenis === 5 && <Textarea className="min-h-24" value={form.jawaban} onChange={(event) => setForm({ ...form, jawaban: event.target.value })} placeholder="Rubrik / jawaban referensi (opsional)" />}
          </div>
          <div className="grid grid-cols-2 gap-2"><label className="text-xs font-semibold">Kesulitan (1-10)<Input className="mt-1" type="number" min={1} max={10} value={form.kesulitan} onChange={(event) => setForm({ ...form, kesulitan: Number(event.target.value) })} /></label><label className="flex items-end gap-2 pb-2 text-sm"><input type="checkbox" checked={form.tampilkan} onChange={(event) => setForm({ ...form, tampilkan: event.target.checked })} /> Tampilkan</label></div>
          <label className="block text-xs font-semibold">Deskripsi / Rubrik<Textarea className="mt-1" value={form.deskripsi} onChange={(event) => setForm({ ...form, deskripsi: event.target.value })} /></label>
        </div>
      </div>
      {(clientError || save.error) && <div className="mt-3 rounded-lg bg-red-500/10 p-2 text-sm font-semibold text-red-600">{clientError || (save.error as Error).message}</div>}
      <div className="mt-4 flex justify-end gap-2"><Button variant="outline" onClick={onClose}>Batal</Button><Button onClick={submit} disabled={save.isPending}><Save size={14} /> {save.isPending ? 'Menyimpan…' : 'Simpan Soal'}</Button></div>
    </Dialog>
  )
}
