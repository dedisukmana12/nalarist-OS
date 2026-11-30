import { useEffect } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { ArrowLeft, CalendarDays, Eye, UserRound } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatDate, SafeHtml } from './PublicUi'
import type { PortalPostResponse } from './types'

export default function PortalPostPage() {
  const { slug = '' } = useParams()
  const { data, isLoading, error } = useQuery({ queryKey: ['public-portal-post', slug], queryFn: async () => (await publicApiFetch<PortalPostResponse>(`/public/portal/post/${encodeURIComponent(slug)}`)).data })
  useEffect(() => {
    if (!data) return
    document.title = `${data.post.seo_title || data.post.title} — ${data.school.name}`
    let meta = document.querySelector('meta[name="description"]')
    if (!meta) { meta = document.createElement('meta'); meta.setAttribute('name', 'description'); document.head.appendChild(meta) }
    meta.setAttribute('content', data.post.seo_description || data.post.summary)
  }, [data])
  if (isLoading) return <div className="space-y-4"><Skeleton className="h-10 w-2/3" /><Skeleton className="h-96 w-full" /></div>
  if (error || !data) return <EmptyState title="Artikel tidak ditemukan" description={error instanceof Error ? error.message : 'Artikel mungkin telah dipindahkan atau belum diterbitkan.'} action={<Link className="text-sm font-bold text-teal-nos" to="/public/portal">Kembali ke portal</Link>} />
  const { post, school, recents } = data
  return (
    <article className="mx-auto max-w-4xl">
      <Link to="/public/portal" className="mb-5 inline-flex items-center gap-1.5 text-sm font-bold text-[var(--muted)] hover:text-teal-nos"><ArrowLeft size={15} /> Kembali ke portal</Link>
      <Badge tone="info">{post.category}</Badge>
      <h1 className="mt-3 text-3xl font-black leading-tight tracking-tight sm:text-4xl">{post.title}</h1>
      <div className="mt-4 flex flex-wrap items-center gap-4 border-b border-[var(--border)] pb-5 text-xs text-[var(--muted)]">
        <span className="inline-flex items-center gap-1.5"><UserRound size={14} /> {post.author_name || school.name}</span>
        <span className="inline-flex items-center gap-1.5"><CalendarDays size={14} /> {formatDate(post.published_at)}</span>
        <span className="inline-flex items-center gap-1.5"><Eye size={14} /> {post.views} dibaca</span>
      </div>
      {post.cover_url && <img src={post.cover_url} alt={post.title} className="mt-6 max-h-[460px] w-full rounded-2xl object-cover shadow-sm" />}
      <Card className="mt-6 p-5 sm:p-8">
        <SafeHtml html={post.content_html} className="break-words text-[15px] leading-7 text-[var(--text)] [&_a]:text-teal-nos [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-teal-nos [&_blockquote]:pl-4 [&_h2]:mb-3 [&_h2]:mt-8 [&_h2]:text-2xl [&_h2]:font-black [&_h3]:mb-2 [&_h3]:mt-6 [&_h3]:text-xl [&_h3]:font-bold [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-xl [&_li]:mb-1 [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:mb-5 [&_table]:mb-5 [&_table]:overflow-x-auto [&_td]:border [&_td]:border-[var(--border)] [&_td]:p-2 [&_th]:border [&_th]:border-[var(--border)] [&_th]:p-2 [&_ul]:list-disc [&_ul]:pl-6" />
      </Card>
      {recents.length > 0 && <section className="mt-10"><h2 className="mb-4 text-xl font-black">Berita Lainnya</h2><div className="grid gap-3 sm:grid-cols-2">{recents.map((item) => <Link key={item.id} to={`/public/portal/read/${item.slug}`} className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4 transition hover:border-teal-nos"><p className="text-xs font-bold uppercase tracking-wide text-teal-nos">{item.category}</p><p className="mt-1 font-bold">{item.title}</p><p className="mt-2 line-clamp-2 text-xs leading-5 text-[var(--muted)]">{item.summary}</p></Link>)}</div></section>}
    </article>
  )
}
