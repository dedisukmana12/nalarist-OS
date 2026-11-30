import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { LogIn } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Card, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { Honeypot } from './PublicUi'
import { PpdbLoginSchema, type PpdbLoginForm } from './types'

export default function PpdbLoginForm({ onSuccess }: { onSuccess: (data: { no_peserta: string }) => void }) {
  const { toast } = useToast()
  const form = useForm<PpdbLoginForm>({ resolver: zodResolver(PpdbLoginSchema), defaultValues: { website: '', no_peserta: '', auth_pin: '' } })
  const login = useMutation({ mutationFn: (values: PpdbLoginForm) => publicApiFetch<{ no_peserta: string }>('/public/ppdb/login', { method: 'POST', body: values }), onSuccess: (res) => { toast('Login berhasil.', 'success'); onSuccess(res.data) }, onError: (e: Error) => toast(e.message, 'error') })
  return (
    <Card className="mx-auto max-w-md p-6">
      <form className="space-y-4" onSubmit={form.handleSubmit((values) => login.mutate(values))}>
        <Honeypot register={form.register} />
        <label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Nomor peserta</span><Input {...form.register('no_peserta')} placeholder="PPDB-2611-123456" /></label>
        <label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">PIN 6 digit</span><Input type="password" inputMode="numeric" maxLength={6} {...form.register('auth_pin')} placeholder="••••••" /></label>
        <Button type="submit" className="w-full" disabled={login.isPending}><LogIn size={15} /> {login.isPending ? 'Memeriksa…' : 'Masuk Portal Calon Siswa'}</Button>
      </form>
    </Card>
  )
}
