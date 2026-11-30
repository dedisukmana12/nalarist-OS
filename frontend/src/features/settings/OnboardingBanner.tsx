import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, CheckCircle2, CircleDot, Rocket } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import type { OnboardingStatus } from './types'

export default function OnboardingBanner({ boot }: { boot: BootstrapData }) {
  const enabled = Boolean(boot.user.permissions.settings?.view)
  const { data } = useQuery({
    queryKey: ['settings-onboarding'],
    queryFn: async () => (await apiFetch<OnboardingStatus>('/settings/onboarding-status')).data,
    enabled,
    staleTime: 60_000,
    retry: false,
  })

  if (!enabled || !data || data.is_complete) return null
  const nextStep = data.steps.find((step) => !step.completed)

  return (
    <section aria-label="Setup sekolah belum selesai" className="overflow-hidden rounded-2xl border border-teal-500/30 bg-gradient-to-r from-teal-500/10 via-emerald-500/5 to-sky-500/10 p-4 shadow-sm">
      <div className="flex flex-wrap items-center gap-3">
        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-nos text-white shadow-sm"><Rocket size={21} /></div>
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="text-sm font-extrabold">Selesaikan setup sekolah Anda</h2>
            <span className="rounded-full bg-[var(--surface)] px-2 py-0.5 text-[10px] font-bold text-teal-700 dark:text-teal-300">{data.completed}/{data.total} langkah • {data.percent}%</span>
          </div>
          <p className="mt-0.5 text-xs text-[var(--muted)]">{nextStep ? `${nextStep.title}: ${nextStep.description}` : 'Semua langkah penyiapan telah selesai.'}</p>
          <div className="mt-2 h-1.5 max-w-md overflow-hidden rounded-full bg-black/10 dark:bg-white/10"><div className="h-full rounded-full bg-teal-nos transition-all" style={{ width: `${data.percent}%` }} /></div>
        </div>
        <Link to="/pengaturan?tab=setup" className="inline-flex items-center gap-1.5 rounded-lg bg-teal-nos px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-nos">Lanjutkan Setup <ArrowRight size={14} /></Link>
      </div>
      <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 border-t border-teal-500/20 pt-2 text-[10px] text-[var(--muted)]">
        {data.steps.map((step) => <span key={step.key} className="inline-flex items-center gap-1">{step.completed ? <CheckCircle2 size={12} className="text-emerald-500" /> : <CircleDot size={12} />}{step.title}</span>)}
      </div>
    </section>
  )
}
