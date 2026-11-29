import { useState } from 'react'
import { Layers, FolderOpen } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import { Button } from '../../components/ui/ui'
import type { AiStudioOverview } from './types'
import ProyekTab from './ProyekTab'
import MediaTab from './MediaTab'

export default function StudioTab({ data, boot, onChanged }: { data: AiStudioOverview; boot: BootstrapData; onChanged: () => void }) {
  const [tab, setTab] = useState<'proyek' | 'media'>('proyek')
  const s = data.stats
  return (
    <div className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {[
          ['Proyek Ajar', s.total_proyek, `${s.proyek_lengkap} paket lengkap`],
          ['Slide PPTX', s.total_slide, 'OpenXML 16:9'],
          ['Visual & LKPD', s.total_gambar + s.total_modul, `${s.total_gambar} visual • ${s.total_modul} dokumen`],
          ['Terbit ke E-Learning', s.total_terbit, `Dari ${s.total_media} media`],
        ].map(([label, value, hint]) => (
          <div key={String(label)} className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4">
            <div className="text-xs font-semibold text-[var(--muted)]">{label}</div>
            <div className="mt-1 text-2xl font-extrabold">{value}</div>
            <div className="mt-0.5 text-xs text-[var(--muted)]">{hint}</div>
          </div>
        ))}
      </div>
      <div className="flex flex-wrap gap-2">
        <Button size="sm" variant={tab === 'proyek' ? 'primary' : 'outline'} onClick={() => setTab('proyek')}><Layers size={14} /> Proyek Estafet</Button>
        <Button size="sm" variant={tab === 'media' ? 'primary' : 'outline'} onClick={() => setTab('media')}><FolderOpen size={14} /> Media & Generator</Button>
      </div>
      {tab === 'proyek' ? <ProyekTab data={data} boot={boot} onChanged={onChanged} /> : <MediaTab data={data} boot={boot} onChanged={onChanged} />}
    </div>
  )
}
