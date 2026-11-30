import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { KeyRound, MessageCircleMore, UserCheck } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Button, Card, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { Honeypot } from './PublicUi'
import { AlumniOtpRequestSchema, AlumniOtpVerifySchema, type AlumniOtpRequestForm, type AlumniOtpVerifyForm, type AlumniProfile } from './types'

export default function AlumniAuth({ onSuccess }: { onSuccess: (profile: AlumniProfile) => void }) {
  const { toast } = useToast()
  const [step, setStep] = useState<'request' | 'verify'>('request')
  const [identity, setIdentity] = useState({ no_hp: '', nama: '', tahun_lulus: '' })
  const requestForm = useForm<AlumniOtpRequestForm>({ resolver: zodResolver(AlumniOtpRequestSchema), defaultValues: { website: '', no_hp: '', nama: '', tahun_lulus: '' } })
  const verifyForm = useForm<AlumniOtpVerifyForm>({ resolver: zodResolver(AlumniOtpVerifySchema), defaultValues: { website: '', no_hp: '', otp_code: '', nama: '', tahun_lulus: '' } })
  const requestOtp = useMutation({ mutationFn: (values: AlumniOtpRequestForm) => publicApiFetch<{ phone_masked: string; delivery: string }>('/public/alumni/request-otp', { method: 'POST', body: values }), onSuccess: (res) => { setIdentity({ no_hp: requestForm.getValues('no_hp'), nama: requestForm.getValues('nama') ?? '', tahun_lulus: requestForm.getValues('tahun_lulus') ?? '' }); verifyForm.reset({ website: '', no_hp: requestForm.getValues('no_hp'), otp_code: '', nama: requestForm.getValues('nama') ?? '', tahun_lulus: requestForm.getValues('tahun_lulus') ?? '' }); setStep('verify'); toast(`Kode OTP dikirim ke ${res.data.phone_masked}.`, 'success') }, onError: (e: Error) => toast(e.message, 'error') })
  const verifyOtp = useMutation({ mutationFn: (values: AlumniOtpVerifyForm) => publicApiFetch<{ profile: AlumniProfile }>('/public/alumni/verify-otp', { method: 'POST', body: values }), onSuccess: (res) => { toast('Verifikasi alumni berhasil.', 'success'); onSuccess(res.data.profile) }, onError: (e: Error) => toast(e.message, 'error') })
  return (
    <Card className="p-5 sm:p-6">
      <div className="mb-4 flex items-center gap-2"><span className="grid h-10 w-10 place-items-center rounded-xl bg-teal-nos/10 text-teal-nos"><UserCheck size={20} /></span><div><h2 className="font-black">Masuk / Daftar Alumni</h2><p className="text-xs text-[var(--muted)]">Verifikasi nomor WhatsApp dengan OTP.</p></div></div>
      {step === 'request' ? <form className="space-y-3" onSubmit={requestForm.handleSubmit((values) => requestOtp.mutate(values))}><Honeypot register={requestForm.register} /><label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Nomor WhatsApp</span><Input type="tel" {...requestForm.register('no_hp')} placeholder="08xxxxxxxxxx" /></label><div className="grid gap-3 sm:grid-cols-2"><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Nama lengkap</span><Input {...requestForm.register('nama')} /></label><label><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Tahun lulus</span><Input inputMode="numeric" maxLength={4} {...requestForm.register('tahun_lulus')} /></label></div><Button type="submit" className="w-full" disabled={requestOtp.isPending}><MessageCircleMore size={15} /> {requestOtp.isPending ? 'Mengirim OTP…' : 'Kirim Kode OTP'}</Button></form> : <form className="space-y-3" onSubmit={verifyForm.handleSubmit((values) => verifyOtp.mutate({ ...values, ...identity }))}><Honeypot register={verifyForm.register} /><p className="rounded-lg bg-teal-nos/10 p-3 text-xs text-teal-nos">Masukkan 6 digit kode yang dikirim ke WhatsApp {identity.no_hp}.</p><label className="block"><span className="mb-1 block text-xs font-bold text-[var(--muted)]">Kode OTP</span><Input inputMode="numeric" maxLength={6} className="text-center font-mono text-lg tracking-[0.4em]" {...verifyForm.register('otp_code')} /></label><Button type="submit" className="w-full" disabled={verifyOtp.isPending}><KeyRound size={15} /> {verifyOtp.isPending ? 'Memeriksa…' : 'Verifikasi & Masuk'}</Button><Button type="button" variant="ghost" className="w-full" onClick={() => setStep('request')}>Ganti nomor / kirim ulang</Button></form>}
    </Card>
  )
}
