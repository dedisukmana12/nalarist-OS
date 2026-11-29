import { useEffect, useRef } from 'react'
import { AlertCircle } from 'lucide-react'
import { EmptyState } from '../../components/ui/ui'

export function QueryError({ error }: { error: unknown }) {
  if (!error) return null
  return <div className="m-3 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30"><AlertCircle size={16} className="mt-0.5 shrink-0" />{(error as Error).message}</div>
}

export function TabEmpty({ title, description }: { title: string; description?: string }) {
  return <EmptyState title={title} description={description} />
}

interface QrGenerator { addData(value: string): void; make(): void; createSvgTag(options: { cellSize: number; margin: number; scalable: boolean }): string }
declare global {
  interface Window { qrcode?: (typeNumber: number, level: string) => QrGenerator }
}

let qrLoader: Promise<void> | null = null
function loadQrLibrary(): Promise<void> {
  if (window.qrcode) return Promise.resolve()
  if (qrLoader) return qrLoader
  qrLoader = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    script.src = '/assets/plugins/qrbarcode/qrcode.js'
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Pustaka QR gagal dimuat.'))
    document.body.appendChild(script)
  })
  return qrLoader
}

export function QrCodeView({ text, size = 96 }: { text: string; size?: number }) {
  const ref = useRef<HTMLDivElement>(null)
  useEffect(() => {
    let active = true
    loadQrLibrary().then(() => {
      if (!active || !ref.current || !window.qrcode) return
      const qr = window.qrcode(0, 'M')
      qr.addData(text)
      qr.make()
      ref.current.innerHTML = qr.createSvgTag({ cellSize: Math.max(2, Math.floor(size / 32)), margin: 0, scalable: true })
    }).catch(() => { if (ref.current) ref.current.textContent = text })
    return () => { active = false }
  }, [text, size])
  return <div ref={ref} style={{ width: size, height: size }} className="inline-flex items-center justify-center overflow-hidden bg-white p-1" aria-label={`QR ${text}`} />
}
