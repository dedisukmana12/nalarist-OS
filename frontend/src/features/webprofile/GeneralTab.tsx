import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Save } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { ConfigSchema, type ConfigForm, type WebConfig } from './types'

export default function GeneralTab({ config, onChanged }: { config: WebConfig; onChanged: () => void }) {
  const { toast } = useToast()
  const form = useForm<ConfigForm>({ resolver: zodResolver(ConfigSchema), defaultValues: {} })
  useEffect(() => { form.reset({ ...config, is_active: config.is_active }) }, [config, form])
  const save = useMutation({ mutationFn: (values: ConfigForm) => apiFetch('/webprofile/config', { method: 'POST', body: values }), onSuccess: () => { toast('Konfigurasi website disimpan.', 'success'); onChanged() }, onError: (e: Error) => toast(e.message, 'error') })
  return (
    <Card><CardHeader>Identitas, Hero, dan SEO</CardHeader><form className="space-y-4 p-4" onSubmit={form.handleSubmit((values) => save.mutate(values))}><div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Nama Website</label><Input {...form.register('site_title')} /></div><div><label className="mb-1 block text-xs font-semibold">Nama Kepala Sekolah</label><Input {...form.register('nama_kepala')} /></div><div><label className="mb-1 block text-xs font-semibold">Hero Badge</label><Input {...form.register('hero_badge')} /></div><div><label className="mb-1 block text-xs font-semibold">Hero CTA Text</label><Input {...form.register('hero_cta_text')} /></div><div><label className="mb-1 block text-xs font-semibold">Hero CTA URL</label><Input {...form.register('hero_cta_url')} /></div><div><label className="mb-1 block text-xs font-semibold">Custom Domain</label><Input {...form.register('custom_domain')} /></div><div><label className="mb-1 block text-xs font-semibold">Warna Primer</label><Input {...form.register('primary_color')} /></div><div><label className="mb-1 block text-xs font-semibold">Warna Sekunder</label><Input {...form.register('secondary_color')} /></div></div><div><label className="mb-1 block text-xs font-semibold">Tagline</label><Input {...form.register('tagline')} /></div><div><label className="mb-1 block text-xs font-semibold">Hero Headline</label><Input {...form.register('hero_headline')} /></div><div><label className="mb-1 block text-xs font-semibold">Hero Subheadline</label><Textarea {...form.register('hero_subheadline')} rows={2} /></div><div><label className="mb-1 block text-xs font-semibold">Tentang Sekolah</label><Textarea {...form.register('about_text')} rows={4} /></div><div><label className="mb-1 block text-xs font-semibold">Sambutan Kepala</label><Textarea {...form.register('sambutan_kepala')} rows={5} /></div><div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">SEO Keywords</label><Textarea {...form.register('seo_keywords')} rows={2} /></div><div><label className="mb-1 block text-xs font-semibold">SEO Description</label><Textarea {...form.register('seo_description')} rows={2} /></div></div><div className="flex justify-end"><Button type="submit" disabled={save.isPending}><Save size={14} /> Simpan</Button></div></form></Card>
  )
}
