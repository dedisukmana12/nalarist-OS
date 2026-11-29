import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Button, Dialog, Input, Select } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { CreateProyekSchema, type AiProyekItem, type CpOption, type CreateProyekForm, type MapelOption } from './types'

export default function CreateProyekDialog({ open, onClose, mapelList, onSuccess }: {
  open: boolean; onClose: () => void; mapelList: MapelOption[]; onSuccess: (project: AiProyekItem) => void
}) {
  const { toast } = useToast()
  const { register, handleSubmit, reset, watch, setValue, formState: { errors, isSubmitting } } = useForm<CreateProyekForm>({
    resolver: zodResolver(CreateProyekSchema),
    defaultValues: { judul_proyek: '', id_mapel: 0, fase: 'E', tingkat: 'X', id_cp: '' },
  })
  const mapelId = Number(watch('id_mapel'))
  const fase = watch('fase')
  const cpQuery = useQuery({
    queryKey: ['ai-cp', mapelId, fase],
    queryFn: async () => (await apiFetch<CpOption[]>(`/ai/studio/cp?id_mapel=${mapelId}&fase=${fase}`)).data,
    enabled: open && mapelId > 0,
  })
  useEffect(() => { if (open) { reset(); setValue('id_cp', '') } }, [open, reset, setValue])

  const submit = handleSubmit(async (values) => {
    try {
      const result = await apiFetch<AiProyekItem>('/ai/studio/proyek', {
        method: 'POST',
        body: { ...values, id_cp: values.id_cp ? Number(values.id_cp) : null },
      })
      toast('Proyek ajar berhasil dibuat.', 'success')
      onSuccess(result.data)
      onClose()
    } catch (error) { toast((error as Error).message, 'error') }
  })

  return (
    <Dialog open={open} onClose={onClose} title="Proyek Estafet Baru">
      <form className="space-y-4" onSubmit={submit}>
        <div>
          <label className="mb-1 block text-xs font-semibold">Judul Proyek</label>
          <Input {...register('judul_proyek')} placeholder="Contoh: Ekosistem Berkelanjutan" />
          {errors.judul_proyek && <p className="mt-1 text-xs text-red-600">{errors.judul_proyek.message}</p>}
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <div>
            <label className="mb-1 block text-xs font-semibold">Mata Pelajaran</label>
            <Select {...register('id_mapel')}><option value={0}>Pilih mapel</option>{mapelList.map((mapel) => <option key={mapel.id_mapel} value={mapel.id_mapel}>{mapel.nama_mapel}</option>)}</Select>
            {errors.id_mapel && <p className="mt-1 text-xs text-red-600">{errors.id_mapel.message}</p>}
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold">Fase</label>
            <Select {...register('fase')}>{['A', 'B', 'C', 'D', 'E', 'F'].map((item) => <option key={item} value={item}>Fase {item}</option>)}</Select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold">Tingkat/Kelas</label>
            <Input {...register('tingkat')} placeholder="X, 1, 2, 11..." />
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold">Capaian Pembelajaran</label>
            <Select {...register('id_cp')} disabled={cpQuery.isLoading || !cpQuery.data?.length}><option value="">Otomatis dari mapel/fase</option>{(cpQuery.data ?? []).map((cp) => <option key={cp.id} value={cp.id}>{cp.elemen}</option>)}</Select>
          </div>
        </div>
        <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={isSubmitting || mapelList.length === 0}>{isSubmitting ? 'Menyimpan…' : 'Buat Proyek'}</Button></div>
      </form>
    </Dialog>
  )
}
