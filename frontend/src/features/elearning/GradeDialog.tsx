import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './ElearningShared'
import type { SubmissionRow } from './types'

const GradeSchema = z.object({
  nilai: z.number().min(0, 'Nilai minimal 0').max(100, 'Nilai maksimal 100'),
  kategori: z.enum(['p', 'k']),
  jam_ke: z.number().int().min(1).max(8),
  catatan: z.string().trim().max(65535),
})
type GradeForm = z.infer<typeof GradeSchema>

export function GradeDialog({ open, onClose, submission }: { open: boolean; onClose: () => void; submission: SubmissionRow | null }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<GradeForm>({ resolver: zodResolver(GradeSchema), defaultValues: { nilai: 0, kategori: 'p', jam_ke: 1, catatan: '' } })
  useEffect(() => {
    if (!open || !submission) return
    reset({ nilai: Number(submission.nilai || 0), kategori: 'p', jam_ke: 1, catatan: submission.catatan || '' })
  }, [open, submission, reset])
  const save = useMutation({
    mutationFn: (values: GradeForm) => apiFetch('/elearning/grades/save', { method: 'POST', body: { ...values, id_log: submission?.id_log } }),
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['elearning-submissions'] })
      qc.invalidateQueries({ queryKey: ['elearning-grades'] })
      qc.invalidateQueries({ queryKey: ['elearning-recap'] })
      toast(response.message, 'success')
      onClose()
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={`Nilai ${submission?.nama || 'Siswa'}`}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Nilai" error={errors.nilai?.message}><Input type="number" min={0} max={100} step="0.1" {...register('nilai', { valueAsNumber: true })} /></FormField>
        <FormField label="Kategori"><select {...register('kategori')} className={selectClass}><option value="p">Pengetahuan (P)</option><option value="k">Keterampilan (K)</option></select></FormField>
        <FormField label="Penilaian Ke" error={errors.jam_ke?.message}><Input type="number" min={1} max={8} {...register('jam_ke', { valueAsNumber: true })} /></FormField>
      </div>
      <FormField label="Umpan Balik Guru"><Textarea {...register('catatan')} rows={4} placeholder="Catatan perbaikan atau apresiasi untuk siswa" /></FormField>
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} submitLabel="Simpan Nilai" />
    </form>
  </Dialog>
}
