import { useEffect } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { ArrowRight, CalendarDays, MapPin, Phone, Mail, Newspaper, Sparkles } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatDate, SafeHtml } from './PublicUi'
import type { PortalOverview } from './types'

export default function PortalPage() {
  const { data, isLoading, error } = useQuery({ queryKey: ['public-portal'], queryFn: async () => (await publicApiFetch<PortalOverview>('/public/portal')).data })
  useEffect(() => { if (data) document.title = `${data.config.site_title} — ${data.school.name}` }, [data])
  if (isLoading) return <div className="space-y-4"><Skeleton className="h-72 w-full" /><Skeleton className="h-48 w-full" /><Skeleton className="h-64 w-full" /></div>
  if (error || !data) return <EmptyState title="Portal belum dapat dimuat" description={error instanceof Error ? error.message : 'Silakan coba lagi.'} />
  const { school, config, sections, posts, gallery } = data
  return (
    <div className="space-y-12">
      <section className="overflow-hidden rounded-3xl bg-slate-950 text-white shadow-xl" style={{ backgroundImage: `linear-gradient(120deg, ${config.primary_color}, ${config.secondary_color})` }}>
        <div className="grid gap-8 px-6 py-12 sm:px-10 sm:py-16 lg:grid-cols-[1.2fr_.8fr] lg:items-center">
          <div>
            <Badge tone="success" className="mb-4 bg-white/15 text-white"><Sparkles size={12} className="mr-1" /> {config.hero_badge || school.name}</Badge>
            <h1 className="max-w-3xl text-3xl font-black leading-tight tracking-tight sm:text-5xl">{config.hero_headline || school.name}</h1>
            <p className="mt-4 max-w-2xl text-sm leading-7 text-white/85 sm:text-base">{config.hero_subheadline || config.tagline}</p>
            <div className="mt-7 flex flex-wrap gap-3">
              <a href={config.hero_cta_url || '/app/public/ppdb'} className="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-extrabold text-slate-900 shadow-lg transition hover:-translate-y-0.5">{config.hero_cta_text || 'Informasi PPDB'} <ArrowRight size={15} /></a>
              <Link to="/public/portal#berita" className="inline-flex items-center gap-2 rounded-xl border border-white/40 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/10">Baca Berita</Link>
            </div>
          </div>
          <div className="rounded-2xl border border-white/20 bg-white/10 p-5 backdrop-blur-sm">
            <div className="flex items-center gap-3">
              {school.logo && <img src={school.logo} alt={school.name} className="h-14 w-14 rounded-xl bg-white object-contain p-1" />}
              <div><p className="text-xs font-bold uppercase tracking-[0.18em] text-white/70">Website Resmi</p><p className="text-lg font-extrabold">{school.name}</p></div>
            </div>
            <div className="mt-5 space-y-3 text-sm text-white/85">
              {school.address && <p className="flex gap-2"><MapPin size={16} className="mt-0.5 shrink-0" /> {school.address}</p>}
              {school.phone && <p className="flex gap-2"><Phone size={16} className="mt-0.5 shrink-0" /> {school.phone}</p>}
              {school.email && <p className="flex gap-2"><Mail size={16} className="mt-0.5 shrink-0" /> {school.email}</p>}
            </div>
          </div>
        </div>
      </section>

      <section className="grid gap-6 lg:grid-cols-3">
        <Card className="p-6 lg:col-span-2">
          <h2 className="text-2xl font-black">Tentang Sekolah</h2>
          <p className="mt-3 whitespace-pre-line text-sm leading-7 text-[var(--muted)]">{config.about_text}</p>
          {config.video_profil_url && <a href={config.video_profil_url} target="_blank" rel="noreferrer" className="mt-5 inline-flex items-center gap-2 text-sm font-bold text-teal-nos">Tonton Profil Video <ArrowRight size={14} /></a>}
        </Card>
        <Card className="p-6">
          <h2 className="text-lg font-black">Sambutan Kepala Sekolah</h2>
          {config.foto_kepala && <img src={config.foto_kepala} alt={config.nama_kepala || school.headmaster} className="mt-4 h-28 w-28 rounded-2xl object-cover" loading="lazy" />}
          <p className="mt-3 text-sm font-bold">{config.nama_kepala || school.headmaster}</p>
          <p className="mt-2 whitespace-pre-line text-sm leading-6 text-[var(--muted)]">{config.sambutan_kepala || 'Selamat datang di portal resmi sekolah kami.'}</p>
        </Card>
      </section>

      {gallery.length > 0 && <section><div className="mb-4 flex items-end justify-between"><div><p className="text-xs font-bold uppercase tracking-[0.18em] text-teal-nos">Galeri</p><h2 className="text-2xl font-black">Momen Sekolah</h2></div></div><div className="grid grid-cols-2 gap-3 md:grid-cols-4">{gallery.map((url, index) => <a key={`${url}-${index}`} href={url} target="_blank" rel="noreferrer" className="group overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)]"><img src={url} alt={`Galeri sekolah ${index + 1}`} className="h-40 w-full object-cover transition group-hover:scale-105" loading="lazy" /></a>)}</div></section>}

      {sections.length > 0 && (
        <section className="space-y-5">
          <div><p className="text-xs font-bold uppercase tracking-[0.18em] text-teal-nos">Program Unggulan</p><h2 className="text-2xl font-black">Belajar, Berkarya, Berkarakter</h2></div>
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {sections.map((section) => (
              <Card key={section.id} className="p-5">
                <div className="mb-3 flex items-center justify-between gap-2">
                  {section.badge && <Badge tone="info">{section.badge}</Badge>}
                  <Badge tone="neutral">{section.section_type.replace(/_/g, ' ')}</Badge>
                </div>
                <h3 className="text-lg font-black">{section.title}</h3>
                {section.subtitle && <p className="mt-1 text-sm text-[var(--muted)]">{section.subtitle}</p>}
                <div className="mt-4 space-y-4">
                  {section.items.map((item) => (
                    <div key={item.id} className="border-t border-[var(--border)] pt-3">
                      <div className="flex items-start gap-3">
                        {item.media_url && <img src={item.media_url} alt="" className="h-12 w-12 rounded-lg object-cover" loading="lazy" />}
                        <div><p className="text-sm font-bold">{item.title}</p>{item.subtitle && <p className="text-xs text-[var(--muted)]">{item.subtitle}</p>}</div>
                      </div>
                      {item.content_html && <SafeHtml html={item.content_html} className="prose mt-2 max-w-none text-xs leading-6 text-[var(--muted)]" />}
                      {item.cta_url && <a href={item.cta_url} target="_blank" rel="noreferrer" className="mt-2 inline-flex items-center gap-1 text-xs font-bold text-teal-nos">{item.cta_text || 'Selengkapnya'} <ArrowRight size={12} /></a>}
                    </div>
                  ))}
                </div>
              </Card>
            ))}
          </div>
        </section>
      )}

      <section id="berita" className="scroll-mt-24"><div className="mb-4 flex items-end justify-between"><div><p className="text-xs font-bold uppercase tracking-[0.18em] text-teal-nos">Warta & Berita</p><h2 className="text-2xl font-black">Kabar Terbaru</h2></div><Newspaper className="text-teal-nos" size={24} /></div>{posts.length === 0 ? <Card><EmptyState title="Belum ada artikel" description="Berita dan pengumuman sekolah akan tampil di sini." /></Card> : <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">{posts.map((post) => <Card key={post.id} className="group overflow-hidden transition hover:-translate-y-1 hover:shadow-lg"><Link to={`/public/portal/read/${post.slug}`}>{post.cover_url && <img src={post.cover_url} alt={post.title} className="h-44 w-full object-cover" loading="lazy" />}<div className="p-5"><Badge tone="info">{post.category}</Badge><h3 className="mt-3 text-lg font-black leading-snug group-hover:text-teal-nos">{post.title}</h3><p className="mt-2 line-clamp-3 text-sm leading-6 text-[var(--muted)]">{post.summary}</p><p className="mt-4 flex items-center gap-1.5 text-xs text-[var(--muted)]"><CalendarDays size={13} /> {formatDate(post.published_at)}</p></div></Link></Card>)}</div>}</section>

      <Card className="bg-slate-950 p-6 text-white sm:p-8"><div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"><div><h2 className="text-xl font-black">Siap bergabung dengan {school.name}?</h2><p className="mt-1 text-sm text-white/70">Informasi PPDB, program unggulan, dan komunitas alumni tersedia dalam satu portal.</p></div><div className="flex gap-2"><Link to="/public/ppdb"><Button>PPDB Online</Button></Link><Link to="/public/alumni"><Button variant="outline" className="border-white/30 text-white hover:bg-white/10">Portal Alumni</Button></Link></div></div></Card>
    </div>
  )
}
