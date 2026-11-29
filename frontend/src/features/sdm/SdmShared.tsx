import { AlertCircle } from 'lucide-react'
import { EmptyState } from '../../components/ui/ui'

export const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
export const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export function SdmError({ error }: { error: unknown }) {
  if (!error) return null
  return <div className="m-3 flex gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30"><AlertCircle size={16} />{(error as Error).message}</div>
}
export function SdmEmpty({ title, description }: { title: string; description?: string }) { return <EmptyState title={title} description={description} /> }
