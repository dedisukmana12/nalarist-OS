/**
 * CBT V2 API Client
 * Wraps fetch with tenant-aware authentication and React Query
 */

import { apiFetch } from '../../lib/api-client'
import type { ApiSuccess } from '../../types/api'
import type {
  BankSoal,
  BankSoalListResponse,
  BankSoalFilters,
  CreateBankPayload,
  UpdateBankPayload,
  Question,
  QuestionListResponse,
  QuestionFilters,
  CreateQuestionPayload,
  UpdateQuestionPayload,
  CapaianPembelajaran,
  CapaianPembelajaranListResponse,
  CapaianPembelajaranFilters,
  CreateCapaianPembelajaranPayload,
  Jadwal,
  JadwalListResponse,
  JadwalFilters,
  CreateJadwalPayload,
  UpdateJadwalPayload,
  StudentProgress,
  SubmitAnswerPayload,
  FinishExamPayload,
  FinishExamResponse,
  ExamResults,
  StudentResultDetail,
  QuestionAnalytics,
  CPAchievementOverview,
  ExportFormat,
} from './types'

const BASE_PATH = '/cbt_v2'

/** Build query string from filters object */
function qs(params: Record<string, string | number | boolean | undefined>): string {
  const q = new URLSearchParams()
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') q.append(k, String(v))
  })
  const s = q.toString()
  return s ? `?${s}` : ''
}

export const cbtV2Api = {
  // Banks
  async listBanks(f: BankSoalFilters = {}) {
    const r = await apiFetch<BankSoalListResponse>(`${BASE_PATH}/banks${qs(f as any)}`)
    return r.data
  },
  async getBank(id: number) {
    const r = await apiFetch<BankSoal>(`${BASE_PATH}/banks/${id}`)
    return r.data
  },
  async createBank(p: CreateBankPayload) {
    const r = await apiFetch<BankSoal>(`${BASE_PATH}/banks`, { method: 'POST', body: p })
    return r.data
  },
  async updateBank(id: number, p: UpdateBankPayload) {
    const r = await apiFetch<BankSoal>(`${BASE_PATH}/banks/${id}`, { method: 'PUT', body: p })
    return r.data
  },
  async deleteBank(id: number, force = false) {
    const r = await apiFetch<{ message: string; affected_questions: number }>(
      `${BASE_PATH}/banks/${id}${force ? '?force=true' : ''}`,
      { method: 'DELETE' }
    )
    return r.data
  },

  // Questions
  async listQuestions(bankId: number, f: QuestionFilters = {}) {
    const r = await apiFetch<QuestionListResponse>(`${BASE_PATH}/banks/${bankId}/questions${qs(f as any)}`)
    return r.data
  },
  async getQuestion(id: number) {
    const r = await apiFetch<Question>(`${BASE_PATH}/questions/${id}`)
    return r.data
  },
  async createQuestion(bankId: number, p: CreateQuestionPayload) {
    const r = await apiFetch<Question>(`${BASE_PATH}/banks/${bankId}/questions`, { method: 'POST', body: p })
    return r.data
  },
  async updateQuestion(id: number, p: UpdateQuestionPayload) {
    const r = await apiFetch<Question>(`${BASE_PATH}/questions/${id}`, { method: 'PUT', body: p })
    return r.data
  },
  async deleteQuestion(id: number) {
    const r = await apiFetch<{ message: string }>(`${BASE_PATH}/questions/${id}`, { method: 'DELETE' })
    return r.data
  },
  async uploadQuestionMedia(qid: number, file: File, type: 'image' | 'audio' | 'video', caption?: string) {
    const fd = new FormData()
    fd.append('file', file)
    fd.append('type', type)
    if (caption) fd.append('caption', caption)
    const r = await apiFetch<{ media_id: number; url: string; filename: string; size: number; type: string }>(
      `${BASE_PATH}/questions/${qid}/media`,
      { method: 'POST', body: fd as any }
    )
    return r.data
  },
  async deleteQuestionMedia(qid: number, mid: number) {
    const r = await apiFetch<{ message: string }>(`${BASE_PATH}/questions/${qid}/media/${mid}`, {
      method: 'DELETE',
    })
    return r.data
  },

  // CP
  async listCapaianPembelajaran(f: CapaianPembelajaranFilters = {}) {
    const r = await apiFetch<CapaianPembelajaranListResponse>(`${BASE_PATH}/capaian-pembelajaran${qs(f as any)}`)
    return r.data.capaian_pembelajaran
  },
  async getCapaianPembelajaran(id: number) {
    const r = await apiFetch<CapaianPembelajaran>(`${BASE_PATH}/capaian-pembelajaran/${id}`)
    return r.data
  },
  async createCapaianPembelajaran(p: CreateCapaianPembelajaranPayload) {
    const r = await apiFetch<CapaianPembelajaran>(`${BASE_PATH}/capaian-pembelajaran`, {
      method: 'POST',
      body: p,
    })
    return r.data
  },

  // Jadwal
  async listJadwal(f: JadwalFilters = {}) {
    const r = await apiFetch<JadwalListResponse>(`${BASE_PATH}/jadwal${qs(f as any)}`)
    return r.data
  },
  async getJadwal(id: number) {
    const r = await apiFetch<Jadwal>(`${BASE_PATH}/jadwal/${id}`)
    return r.data
  },
  async createJadwal(p: CreateJadwalPayload) {
    const r = await apiFetch<Jadwal>(`${BASE_PATH}/jadwal`, { method: 'POST', body: p })
    return r.data
  },
  async updateJadwal(id: number, p: UpdateJadwalPayload) {
    const r = await apiFetch<Jadwal>(`${BASE_PATH}/jadwal/${id}`, { method: 'PUT', body: p })
    return r.data
  },
  async deleteJadwal(id: number) {
    const r = await apiFetch<{ message: string; affected_students: number }>(`${BASE_PATH}/jadwal/${id}`, {
      method: 'DELETE',
    })
    return r.data
  },

  // Student progress
  async getStudentProgress(jadwalId: number, siswaId: number) {
    const r = await apiFetch<StudentProgress>(`${BASE_PATH}/jadwal/${jadwalId}/siswa/${siswaId}/progress`)
    return r.data
  },
  async submitAnswer(jadwalId: number, p: SubmitAnswerPayload) {
    const r = await apiFetch<{ soal_id: number; saved: boolean; timestamp: string }>(
      `${BASE_PATH}/jadwal/${jadwalId}/jawaban`,
      { method: 'POST', body: p }
    )
    return r.data
  },
  async finishExam(jadwalId: number) {
    const r = await apiFetch<FinishExamResponse>(`${BASE_PATH}/jadwal/${jadwalId}/selesai`, {
      method: 'POST',
      body: { confirm: true },
    })
    return r.data
  },

  // Results
  async getExamResults(jadwalId: number, orderBy?: 'nilai' | 'nama', order?: 'asc' | 'desc') {
    const r = await apiFetch<ExamResults>(`${BASE_PATH}/jadwal/${jadwalId}/hasil${qs({ order_by: orderBy, order } as any)}`)
    return r.data
  },
  async getStudentResult(jadwalId: number, siswaId: number) {
    const r = await apiFetch<StudentResultDetail>(`${BASE_PATH}/jadwal/${jadwalId}/siswa/${siswaId}/hasil`)
    return r.data
  },
  async exportResults(jadwalId: number, format: 'xlsx' | 'csv' = 'xlsx'): Promise<Blob> {
    const res = await fetch(`/api/v1${BASE_PATH}/jadwal/${jadwalId}/export${qs({ format } as any)}`, {
      credentials: 'include',
    })
    if (!res.ok) throw new Error('Export failed')
    return res.blob()
  },

  // Analytics
  async getQuestionAnalytics(qid: number) {
    const r = await apiFetch<QuestionAnalytics>(`${BASE_PATH}/questions/${qid}/analytics`)
    return r.data
  },
  async getCPAchievementOverview(kelasId: number, mapelId: number, periode: string) {
    const r = await apiFetch<CPAchievementOverview>(
      `${BASE_PATH}/analytics/cp-achievement${qs({ kelas_id: kelasId, mapel_id: mapelId, periode } as any)}`
    )
    return r.data
  },

  // Feature flags (placeholder)
  async getFeatureFlags() {
    return { enabled: false }
  },
}

export default cbtV2Api
