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
  const loading = new Promise<void>((resolve, reject) => {
    const script = document.createElement('script')
    script.src = '/assets/plugins/qrbarcode/qrcode.js'
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Pustaka QR gagal dimuat.'))
    document.body.appendChild(script)
  })
  qrLoader = loading
  return loading.catch((error: unknown) => {
    if (qrLoader === loading) qrLoader = null
    throw error
  })
}

function createSafeQrSvg(markup: string): SVGSVGElement {
  const parsed = new DOMParser().parseFromString(markup, 'image/svg+xml')
  const source = parsed.documentElement
  if (source.localName !== 'svg' || source.namespaceURI !== 'http://www.w3.org/2000/svg') {
    throw new Error('Markup QR tidak valid.')
  }

  const safeAttributes = new Set(['version', 'xmlns', 'width', 'height', 'viewBox', 'preserveAspectRatio', 'd', 'fill', 'stroke', 'cx', 'cy'])
  const safeTags = new Set(['svg', 'rect', 'path'])
  const copyElement = (element: Element): SVGElement | null => {
    if (!safeTags.has(element.localName)) return null
    const copy = document.createElementNS('http://www.w3.org/2000/svg', element.localName)
    for (const attribute of Array.from(element.attributes)) {
      if (safeAttributes.has(attribute.name)) copy.setAttribute(attribute.name, attribute.value)
    }
    for (const child of Array.from(element.children)) {
      const safeChild = copyElement(child)
      if (safeChild) copy.appendChild(safeChild)
    }
    return copy
  }

  return copyElement(source) as SVGSVGElement
}

export function QrCodeView({ text, size = 96, ariaLabel = 'Kode QR' }: { text: string; size?: number; ariaLabel?: string }) {
  const ref = useRef<HTMLDivElement>(null)
  useEffect(() => {
    let active = true
    loadQrLibrary().then(() => {
      if (!active || !ref.current || !window.qrcode) return
      const qr = window.qrcode(0, 'M')
      qr.addData(text)
      qr.make()
      ref.current.replaceChildren(createSafeQrSvg(qr.createSvgTag({ cellSize: Math.max(2, Math.floor(size / 32)), margin: 0, scalable: true })))
    }).catch(() => { if (ref.current) ref.current.textContent = 'QR tidak dapat ditampilkan. Muat ulang halaman.' })
    return () => { active = false }
  }, [text, size])
  return <div ref={ref} role="img" aria-label={ariaLabel} style={{ width: size, height: size }} className="inline-flex items-center justify-center overflow-hidden bg-white p-1" />
}
