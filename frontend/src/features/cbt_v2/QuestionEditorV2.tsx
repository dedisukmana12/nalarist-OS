/**
 * Question Editor V2 Component
 * Kurikulum Merdeka-compliant question editor with CP linking
 */

import { useState } from 'react'
import { Save, X, Upload, Trash2, Plus } from 'lucide-react'
import { useCreateQuestion, useUpdateQuestion, useCapaianPembelajaran } from './hooks'
import type {
  CreateQuestionPayload,
  UpdateQuestionPayload,
  QuestionType,
  TingkatKesulitan,
  AsesmenType,
  ProfilPelajar,
  Question,
} from './types'

interface QuestionEditorV2Props {
  bankId: number
  mapelId: number
  question?: Question // If editing existing question
  onClose: () => void
  onSuccess?: () => void
}

export default function QuestionEditorV2({ bankId, mapelId, question, onClose, onSuccess }: QuestionEditorV2Props) {
  const isEdit = !!question

  // Form state
  const [formData, setFormData] = useState<Partial<CreateQuestionPayload>>({
    pertanyaan: question?.pertanyaan || '',
    tipe: question?.tipe || 'pilihan_ganda',
    tingkat_kesulitan: question?.tingkat_kesulitan || 'sedang',
    poin: question?.poin || 10,
    capaian_pembelajaran_id: question?.capaian_pembelajaran?.id || 0,
    profil_pelajar: question?.profil_pelajar || { dimensi: [], sub_elemen: [] },
    asesmen_type: question?.asesmen_type || 'formatif',
    pembahasan: question?.pembahasan || '',
    opsi:
      question?.opsi ||
      [
        { label: 'A', text: '', is_correct: false },
        { label: 'B', text: '', is_correct: false },
        { label: 'C', text: '', is_correct: false },
        { label: 'D', text: '', is_correct: false },
      ],
  })

  // Fetch CP options
  const { data: cpData } = useCapaianPembelajaran({ mapel_id: mapelId })

  // Mutations
  const createQuestion = useCreateQuestion()
  const updateQuestion = useUpdateQuestion()

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()

    // Validation
    if (!formData.pertanyaan?.trim()) {
      alert('Pertanyaan tidak boleh kosong')
      return
    }
    if (!formData.capaian_pembelajaran_id || formData.capaian_pembelajaran_id === 0) {
      alert('Pilih Capaian Pembelajaran')
      return
    }
    if (formData.tipe === 'pilihan_ganda') {
      const hasCorrect = formData.opsi?.some((o) => o.is_correct)
      if (!hasCorrect) {
        alert('Pilih minimal satu jawaban yang benar')
        return
      }
    }

    try {
      if (isEdit && question) {
        await updateQuestion.mutateAsync({
          id: question.id,
          payload: formData as UpdateQuestionPayload,
        })
      } else {
        await createQuestion.mutateAsync({
          bankId,
          payload: formData as CreateQuestionPayload,
        })
      }
      onSuccess?.()
      onClose()
    } catch (err) {
      alert(`Gagal menyimpan: ${(err as Error).message}`)
    }
  }

  const updateOption = (index: number, field: 'text' | 'is_correct', value: string | boolean) => {
    setFormData((prev) => ({
      ...prev,
      opsi: prev.opsi?.map((opt, i) => (i === index ? { ...opt, [field]: value } : opt)),
    }))
  }

  const addOption = () => {
    if ((formData.opsi?.length || 0) >= 5) return
    const labels = ['A', 'B', 'C', 'D', 'E']
    setFormData((prev) => ({
      ...prev,
      opsi: [
        ...(prev.opsi || []),
        {
          label: labels[prev.opsi?.length || 0],
          text: '',
          is_correct: false,
        },
      ],
    }))
  }

  const removeOption = (index: number) => {
    if ((formData.opsi?.length || 0) <= 2) return
    setFormData((prev) => ({
      ...prev,
      opsi: prev.opsi?.filter((_, i) => i !== index),
    }))
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div className="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-lg bg-[var(--surface)] shadow-xl">
        {/* Header */}
        <div className="flex items-center justify-between border-b border-[var(--border)] p-4">
          <h2 className="text-xl font-bold">{isEdit ? 'Edit Soal' : 'Tambah Soal Baru'}</h2>
          <button onClick={onClose} className="rounded-lg p-2 hover:bg-[var(--hover)]">
            <X size={20} />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="space-y-6 p-6">
          {/* Question Text */}
          <div>
            <label className="mb-2 block text-sm font-semibold">
              Pertanyaan <span className="text-red-500">*</span>
            </label>
            <textarea
              value={formData.pertanyaan}
              onChange={(e) => setFormData((prev) => ({ ...prev, pertanyaan: e.target.value }))}
              rows={5}
              placeholder="Tuliskan pertanyaan di sini..."
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-3 focus:border-teal-nos focus:outline-none"
              required
            />
          </div>

          {/* Type, Difficulty, Points */}
          <div className="grid grid-cols-3 gap-4">
            <div>
              <label className="mb-2 block text-sm font-semibold">Tipe Soal</label>
              <select
                value={formData.tipe}
                onChange={(e) => setFormData((prev) => ({ ...prev, tipe: e.target.value as QuestionType }))}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2"
              >
                <option value="pilihan_ganda">Pilihan Ganda</option>
                <option value="essay">Essay</option>
                <option value="menjodohkan">Menjodohkan</option>
                <option value="benar_salah">Benar/Salah</option>
              </select>
            </div>
            <div>
              <label className="mb-2 block text-sm font-semibold">Tingkat Kesulitan</label>
              <select
                value={formData.tingkat_kesulitan}
                onChange={(e) =>
                  setFormData((prev) => ({ ...prev, tingkat_kesulitan: e.target.value as TingkatKesulitan }))
                }
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2"
              >
                <option value="mudah">Mudah</option>
                <option value="sedang">Sedang</option>
                <option value="sulit">Sulit</option>
              </select>
            </div>
            <div>
              <label className="mb-2 block text-sm font-semibold">Poin</label>
              <input
                type="number"
                min={1}
                max={100}
                value={formData.poin}
                onChange={(e) => setFormData((prev) => ({ ...prev, poin: parseInt(e.target.value) }))}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2"
              />
            </div>
          </div>

          {/* Capaian Pembelajaran */}
          <div>
            <label className="mb-2 block text-sm font-semibold">
              Capaian Pembelajaran <span className="text-red-500">*</span>
            </label>
            <select
              value={formData.capaian_pembelajaran_id}
              onChange={(e) =>
                setFormData((prev) => ({ ...prev, capaian_pembelajaran_id: parseInt(e.target.value) }))
              }
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2"
              required
            >
              <option value={0}>Pilih Capaian Pembelajaran...</option>
              {cpData?.map((cp) => (
                <option key={cp.id} value={cp.id}>
                  {cp.kode} — {cp.deskripsi}
                </option>
              ))}
            </select>
          </div>

          {/* Asesmen Type */}
          <div>
            <label className="mb-2 block text-sm font-semibold">Jenis Asesmen</label>
            <select
              value={formData.asesmen_type}
              onChange={(e) => setFormData((prev) => ({ ...prev, asesmen_type: e.target.value as AsesmenType }))}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2"
            >
              <option value="formatif">Formatif</option>
              <option value="sumatif">Sumatif</option>
              <option value="diagnostik">Diagnostik</option>
            </select>
          </div>

          {/* Options (if pilihan_ganda) */}
          {formData.tipe === 'pilihan_ganda' && (
            <div>
              <div className="mb-2 flex items-center justify-between">
                <label className="text-sm font-semibold">
                  Pilihan Jawaban <span className="text-red-500">*</span>
                </label>
                {(formData.opsi?.length || 0) < 5 && (
                  <button
                    type="button"
                    onClick={addOption}
                    className="flex items-center gap-1 text-sm text-teal-nos hover:underline"
                  >
                    <Plus size={16} />
                    Tambah Opsi
                  </button>
                )}
              </div>
              <div className="space-y-2">
                {formData.opsi?.map((opt, idx) => (
                  <div key={idx} className="flex items-center gap-2">
                    <input
                      type="radio"
                      name="correct_answer"
                      checked={opt.is_correct}
                      onChange={() => {
                        // Set only this one as correct
                        setFormData((prev) => ({
                          ...prev,
                          opsi: prev.opsi?.map((o, i) => ({ ...o, is_correct: i === idx })),
                        }))
                      }}
                      className="cursor-pointer"
                    />
                    <span className="font-semibold">{opt.label}.</span>
                    <input
                      type="text"
                      value={opt.text}
                      onChange={(e) => updateOption(idx, 'text', e.target.value)}
                      placeholder={`Opsi ${opt.label}`}
                      className="flex-1 rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
                      required
                    />
                    {(formData.opsi?.length || 0) > 2 && (
                      <button
                        type="button"
                        onClick={() => removeOption(idx)}
                        className="rounded-lg p-2 text-red-600 hover:bg-red-50"
                      >
                        <Trash2 size={16} />
                      </button>
                    )}
                  </div>
                ))}
              </div>
              <p className="mt-1 text-xs text-[var(--muted)]">Pilih radio button untuk menandai jawaban benar</p>
            </div>
          )}

          {/* Pembahasan */}
          <div>
            <label className="mb-2 block text-sm font-semibold">Pembahasan (Opsional)</label>
            <textarea
              value={formData.pembahasan}
              onChange={(e) => setFormData((prev) => ({ ...prev, pembahasan: e.target.value }))}
              rows={3}
              placeholder="Tuliskan pembahasan jawaban..."
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-3 focus:border-teal-nos focus:outline-none"
            />
          </div>

          {/* Profil Pelajar (Stub) */}
          <div>
            <label className="mb-2 block text-sm font-semibold">Profil Pelajar Pancasila (Opsional)</label>
            <div className="rounded-lg border border-dashed border-[var(--border)] bg-[var(--hover)] p-4 text-center text-sm text-[var(--muted)]">
              Fitur tagging Profil Pelajar akan tersedia di Phase 2
            </div>
          </div>

          {/* Media Upload (Stub) */}
          <div>
            <label className="mb-2 block text-sm font-semibold">Media (Gambar/Audio/Video)</label>
            <div className="rounded-lg border border-dashed border-[var(--border)] p-6 text-center">
              <Upload className="mx-auto mb-2 text-[var(--muted)]" size={32} />
              <p className="text-sm text-[var(--muted)]">Upload media dengan tenant isolation</p>
              <p className="text-xs text-[var(--muted)]">Tersedia di Phase 2</p>
            </div>
          </div>

          {/* Footer Actions */}
          <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-4">
            <button
              type="button"
              onClick={onClose}
              className="rounded-lg border border-[var(--border)] px-6 py-2 font-medium hover:bg-[var(--hover)]"
            >
              Batal
            </button>
            <button
              type="submit"
              disabled={createQuestion.isPending || updateQuestion.isPending}
              className="flex items-center gap-2 rounded-lg bg-teal-nos px-6 py-2 font-semibold text-white hover:bg-teal-700 disabled:opacity-50"
            >
              <Save size={18} />
              {isEdit ? 'Simpan Perubahan' : 'Tambah Soal'}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}
