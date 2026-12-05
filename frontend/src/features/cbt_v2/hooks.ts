/**
 * CBT V2 React Query Hooks
 * Provides data fetching, caching, and mutations with tenant isolation
 */

import { useMutation, useQuery, useQueryClient, type UseQueryOptions } from '@tanstack/react-query'
import { cbtV2Api } from './api-client'
import type {
  BankSoal,
  BankSoalFilters,
  CreateBankPayload,
  UpdateBankPayload,
  Question,
  QuestionFilters,
  CreateQuestionPayload,
  UpdateQuestionPayload,
  CapaianPembelajaran,
  CapaianPembelajaranFilters,
  Jadwal,
  JadwalFilters,
  CreateJadwalPayload,
  UpdateJadwalPayload,
  StudentProgress,
  SubmitAnswerPayload,
  ExamResults,
  StudentResultDetail,
  QuestionAnalytics,
  CPAchievementOverview,
} from './types'

// ============================================================================
// Query Keys
// ============================================================================

export const cbtV2Keys = {
  all: ['cbt_v2'] as const,
  banks: () => [...cbtV2Keys.all, 'banks'] as const,
  bankList: (filters: BankSoalFilters) => [...cbtV2Keys.banks(), 'list', filters] as const,
  bank: (id: number) => [...cbtV2Keys.banks(), 'detail', id] as const,
  questions: (bankId: number) => [...cbtV2Keys.all, 'questions', bankId] as const,
  questionList: (bankId: number, filters: QuestionFilters) =>
    [...cbtV2Keys.questions(bankId), 'list', filters] as const,
  question: (id: number) => [...cbtV2Keys.all, 'question', id] as const,
  cp: () => [...cbtV2Keys.all, 'cp'] as const,
  cpList: (filters: CapaianPembelajaranFilters) => [...cbtV2Keys.cp(), 'list', filters] as const,
  cpDetail: (id: number) => [...cbtV2Keys.cp(), 'detail', id] as const,
  jadwal: () => [...cbtV2Keys.all, 'jadwal'] as const,
  jadwalList: (filters: JadwalFilters) => [...cbtV2Keys.jadwal(), 'list', filters] as const,
  jadwalDetail: (id: number) => [...cbtV2Keys.jadwal(), 'detail', id] as const,
  studentProgress: (jadwalId: number, siswaId: number) =>
    [...cbtV2Keys.all, 'progress', jadwalId, siswaId] as const,
  examResults: (jadwalId: number) => [...cbtV2Keys.all, 'results', jadwalId] as const,
  studentResult: (jadwalId: number, siswaId: number) =>
    [...cbtV2Keys.all, 'result', jadwalId, siswaId] as const,
  questionAnalytics: (id: number) => [...cbtV2Keys.all, 'analytics', 'question', id] as const,
  cpAchievement: (kelasId: number, mapelId: number, periode: string) =>
    [...cbtV2Keys.all, 'analytics', 'cp', kelasId, mapelId, periode] as const,
}

// ============================================================================
// Question Banks Hooks
// ============================================================================

export function useBanks(filters: BankSoalFilters = {}) {
  return useQuery({
    queryKey: cbtV2Keys.bankList(filters),
    queryFn: () => cbtV2Api.listBanks(filters),
  })
}

export function useBank(id: number, options?: Omit<UseQueryOptions<BankSoal>, 'queryKey' | 'queryFn'>) {
  return useQuery({
    queryKey: cbtV2Keys.bank(id),
    queryFn: () => cbtV2Api.getBank(id),
    ...options,
  })
}

export function useCreateBank() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: CreateBankPayload) => cbtV2Api.createBank(payload),
    onSuccess: () => {
      // Invalidate all bank lists to refetch
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.banks() })
    },
  })
}

export function useUpdateBank() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: UpdateBankPayload }) =>
      cbtV2Api.updateBank(id, payload),
    onSuccess: (data) => {
      // Invalidate specific bank and all lists
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.bank(data.id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.banks() })
    },
  })
}

export function useDeleteBank() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, force }: { id: number; force?: boolean }) => cbtV2Api.deleteBank(id, force),
    onSuccess: (_, variables) => {
      // Remove from cache and invalidate lists
      queryClient.removeQueries({ queryKey: cbtV2Keys.bank(variables.id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.banks() })
    },
  })
}

// ============================================================================
// Questions Hooks
// ============================================================================

export function useQuestions(bankId: number, filters: QuestionFilters = {}) {
  return useQuery({
    queryKey: cbtV2Keys.questionList(bankId, filters),
    queryFn: () => cbtV2Api.listQuestions(bankId, filters),
    enabled: bankId > 0,
  })
}

export function useQuestion(id: number, options?: Omit<UseQueryOptions<Question>, 'queryKey' | 'queryFn'>) {
  return useQuery({
    queryKey: cbtV2Keys.question(id),
    queryFn: () => cbtV2Api.getQuestion(id),
    enabled: id > 0,
    ...options,
  })
}

export function useCreateQuestion() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ bankId, payload }: { bankId: number; payload: CreateQuestionPayload }) =>
      cbtV2Api.createQuestion(bankId, payload),
    onSuccess: (_, variables) => {
      // Invalidate questions list for this bank
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.questions(variables.bankId) })
      // Also invalidate bank details (total_soal changed)
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.bank(variables.bankId) })
    },
  })
}

export function useUpdateQuestion() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: UpdateQuestionPayload }) =>
      cbtV2Api.updateQuestion(id, payload),
    onSuccess: (data) => {
      // Invalidate specific question and its bank's list
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.question(data.id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.questions(data.bank_soal_id) })
    },
  })
}

export function useDeleteQuestion() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, bankId }: { id: number; bankId: number }) => cbtV2Api.deleteQuestion(id),
    onSuccess: (_, variables) => {
      // Remove from cache
      queryClient.removeQueries({ queryKey: cbtV2Keys.question(variables.id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.questions(variables.bankId) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.bank(variables.bankId) })
    },
  })
}

export function useUploadQuestionMedia() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({
      questionId,
      file,
      type,
      caption,
    }: {
      questionId: number
      file: File
      type: 'image' | 'audio' | 'video'
      caption?: string
    }) => cbtV2Api.uploadQuestionMedia(questionId, file, type, caption),
    onSuccess: (_, variables) => {
      // Invalidate question to refetch with new media
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.question(variables.questionId) })
    },
  })
}

export function useDeleteQuestionMedia() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ questionId, mediaId }: { questionId: number; mediaId: number }) =>
      cbtV2Api.deleteQuestionMedia(questionId, mediaId),
    onSuccess: (_, variables) => {
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.question(variables.questionId) })
    },
  })
}

// ============================================================================
// Capaian Pembelajaran Hooks
// ============================================================================

export function useCapaianPembelajaran(filters: CapaianPembelajaranFilters = {}) {
  return useQuery({
    queryKey: cbtV2Keys.cpList(filters),
    queryFn: () => cbtV2Api.listCapaianPembelajaran(filters),
  })
}

export function useCapaianPembelajaranDetail(
  id: number,
  options?: Omit<UseQueryOptions<CapaianPembelajaran>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.cpDetail(id),
    queryFn: () => cbtV2Api.getCapaianPembelajaran(id),
    enabled: id > 0,
    ...options,
  })
}

// ============================================================================
// Exam Schedules Hooks
// ============================================================================

export function useJadwal(filters: JadwalFilters = {}) {
  return useQuery({
    queryKey: cbtV2Keys.jadwalList(filters),
    queryFn: () => cbtV2Api.listJadwal(filters),
  })
}

export function useJadwalDetail(id: number, options?: Omit<UseQueryOptions<Jadwal>, 'queryKey' | 'queryFn'>) {
  return useQuery({
    queryKey: cbtV2Keys.jadwalDetail(id),
    queryFn: () => cbtV2Api.getJadwal(id),
    enabled: id > 0,
    ...options,
  })
}

export function useCreateJadwal() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: CreateJadwalPayload) => cbtV2Api.createJadwal(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.jadwal() })
    },
  })
}

export function useUpdateJadwal() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: UpdateJadwalPayload }) =>
      cbtV2Api.updateJadwal(id, payload),
    onSuccess: (data) => {
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.jadwalDetail(data.id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.jadwal() })
    },
  })
}

export function useDeleteJadwal() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => cbtV2Api.deleteJadwal(id),
    onSuccess: (_, id) => {
      queryClient.removeQueries({ queryKey: cbtV2Keys.jadwalDetail(id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.jadwal() })
    },
  })
}

// ============================================================================
// Student Progress & Answers Hooks
// ============================================================================

export function useStudentProgress(
  jadwalId: number,
  siswaId: number,
  options?: Omit<UseQueryOptions<StudentProgress>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.studentProgress(jadwalId, siswaId),
    queryFn: () => cbtV2Api.getStudentProgress(jadwalId, siswaId),
    enabled: jadwalId > 0 && siswaId > 0,
    // Refetch every 10 seconds during active exam
    refetchInterval: 10000,
    ...options,
  })
}

export function useSubmitAnswer() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ jadwalId, payload }: { jadwalId: number; payload: SubmitAnswerPayload }) =>
      cbtV2Api.submitAnswer(jadwalId, payload),
    onSuccess: (_, variables) => {
      // Invalidate progress to show updated count
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.studentProgress(variables.jadwalId, 0) })
    },
  })
}

export function useFinishExam() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (jadwalId: number) => cbtV2Api.finishExam(jadwalId),
    onSuccess: (data) => {
      // Invalidate progress and results
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.studentProgress(data.jadwal_id, data.siswa_id) })
      queryClient.invalidateQueries({ queryKey: cbtV2Keys.examResults(data.jadwal_id) })
    },
  })
}

// ============================================================================
// Results & Reports Hooks
// ============================================================================

export function useExamResults(
  jadwalId: number,
  orderBy?: 'nilai' | 'nama',
  order?: 'asc' | 'desc',
  options?: Omit<UseQueryOptions<ExamResults>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.examResults(jadwalId),
    queryFn: () => cbtV2Api.getExamResults(jadwalId, orderBy, order),
    enabled: jadwalId > 0,
    ...options,
  })
}

export function useStudentResult(
  jadwalId: number,
  siswaId: number,
  options?: Omit<UseQueryOptions<StudentResultDetail>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.studentResult(jadwalId, siswaId),
    queryFn: () => cbtV2Api.getStudentResult(jadwalId, siswaId),
    enabled: jadwalId > 0 && siswaId > 0,
    ...options,
  })
}

export function useExportResults() {
  return useMutation({
    mutationFn: ({ jadwalId, format }: { jadwalId: number; format: 'xlsx' | 'csv' }) =>
      cbtV2Api.exportResults(jadwalId, format),
    onSuccess: (blob, variables) => {
      // Trigger download
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `hasil_ujian_${variables.jadwalId}.${variables.format}`
      document.body.appendChild(a)
      a.click()
      window.URL.revokeObjectURL(url)
      document.body.removeChild(a)
    },
  })
}

// ============================================================================
// Analytics Hooks
// ============================================================================

export function useQuestionAnalytics(
  questionId: number,
  options?: Omit<UseQueryOptions<QuestionAnalytics>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.questionAnalytics(questionId),
    queryFn: () => cbtV2Api.getQuestionAnalytics(questionId),
    enabled: questionId > 0,
    ...options,
  })
}

export function useCPAchievementOverview(
  kelasId: number,
  mapelId: number,
  periode: string,
  options?: Omit<UseQueryOptions<CPAchievementOverview>, 'queryKey' | 'queryFn'>
) {
  return useQuery({
    queryKey: cbtV2Keys.cpAchievement(kelasId, mapelId, periode),
    queryFn: () => cbtV2Api.getCPAchievementOverview(kelasId, mapelId, periode),
    enabled: kelasId > 0 && mapelId > 0 && !!periode,
    ...options,
  })
}
