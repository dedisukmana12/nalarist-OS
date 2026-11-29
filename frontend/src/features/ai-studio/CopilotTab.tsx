import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { WandSparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { CopilotSchema, type AiCopilotResult, type CopilotForm } from './types'

export default function CopilotTab() {
  const { toast } = useToast()
  const [result, setResult] = useState<AiCopilotResult | null>(null)
  const form = useForm<CopilotForm>({ resolver: zodResolver(CopilotSchema), defaultValues: { type: 'artikel_berita', prompt: '' } })
  const mutation = useMutation({
    mutationFn: (values: CopilotForm) => apiFetch<AiCopilotResult>('/ai/copilot', { method: 'POST', body: values }),
    onSuccess: (response) => { setResult(response.data); toast('Konten co-pilot berhasil dibuat.', 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return (
    <div className="grid gap-4 lg:grid-cols-[380px_1fr]">
      <Card><CardHeader>Co-Pilot Humas & Website</CardHeader><form className="space-y-3 p-4" onSubmit={form.handleSubmit((values) => mutation.mutate(values))}><div><label className="mb-1 block text-xs font-semibold">Jenis Konten</label><Select {...form.register('type')}><option value="sambutan_kepsek">Sambutan Kepala Sekolah</option><option value="hero_headline">Hero Headline PPDB</option><option value="program_unggulan">Program Unggulan</option><option value="seo_meta">SEO Meta</option><option value="artikel_berita">Artikel/Berita</option></Select></div><div><label className="mb-1 block text-xs font-semibold">Topik/Catatan</label><Textarea {...form.register('prompt')} rows={6} placeholder="Contoh: kegiatan class meeting dan kreativitas siswa" /></div><Button type="submit" className="w-full" disabled={mutation.isPending}><WandSparkles size={14} /> {mutation.isPending ? 'Menyusun…' : 'Buat Konten'}</Button></form></Card>
      <Card><CardHeader>Hasil</CardHeader><div className="p-5">{result ? <div className="whitespace-pre-wrap text-sm leading-7">{result.result}</div> : <div className="py-20 text-center text-sm text-[var(--muted)]">Hasil konten akan tampil di sini. Co-pilot hanya memakai fakta publik satuan pendidikan.</div>}</div></Card>
    </div>
  )
}
