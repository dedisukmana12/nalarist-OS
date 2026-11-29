import { createElement, useMemo, type CSSProperties, type ReactNode } from 'react'
import katex from 'katex'
import 'katex/dist/katex.min.css'

const allowedTags = new Set([
  'a', 'p', 'div', 'span', 'br', 'hr', 'b', 'strong', 'i', 'em', 'u', 's', 'sup', 'sub',
  'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
  'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
])
const blockedTags = new Set(['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'img', 'video', 'audio', 'source', 'link', 'meta'])
const mathPattern = /(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\$[^$\n]+\$|\\\([\s\S]+?\\\))/g

function safeStyle(raw: string | null): CSSProperties | undefined {
  if (!raw) return undefined
  const value = raw.toLowerCase()
  if (/url\s*\(|expression|javascript:|behavior\s*:|-moz-binding/.test(value)) return undefined
  return raw as unknown as CSSProperties
}

function safeHref(raw: string | null): string | undefined {
  const value = (raw ?? '').trim()
  if (value === '' || value.startsWith('/') || value.startsWith('#')) return value
  return /^(https?:\/\/|mailto:)/i.test(value) ? value : undefined
}

function renderMath(source: string, display: boolean, key: string): ReactNode {
  const expression = display
    ? source.replace(/^(?:\$\$|\\\[|\$)/, '').replace(/(?:\$\$|\\\]|\$)$/, '').trim()
    : source.replace(/^(?:\\\(|\$)/, '').replace(/(?:\\\)|\$)$/, '').trim()
  const html = katex.renderToString(expression || ' ', {
    displayMode: display,
    throwOnError: false,
    strict: false,
    trust: false,
    output: 'html',
  })
  return <span key={key} className={display ? 'my-2 block overflow-x-auto' : 'inline-block'} dangerouslySetInnerHTML={{ __html: html }} />
}

function renderText(text: string, keyPrefix: string): ReactNode[] {
  return text.split(mathPattern).filter((part) => part !== '').map((part, index) => {
    const display = part.startsWith('$$') || part.startsWith('\\[')
    const isMath = display || part.startsWith('$') || part.startsWith('\\(')
    return isMath ? renderMath(part, display, `${keyPrefix}-m${index}`) : <span key={`${keyPrefix}-t${index}`}>{part}</span>
  })
}

function renderNode(node: Node, key: string): ReactNode {
  if (node.nodeType === Node.TEXT_NODE) return <>{renderText(node.textContent ?? '', key)}</>
  if (node.nodeType !== Node.ELEMENT_NODE) return null
  const element = node as Element
  const tag = element.tagName.toLowerCase()
  if (blockedTags.has(tag)) return null
  if (!allowedTags.has(tag)) {
    return <>{Array.from(element.childNodes).map((child, index) => renderNode(child, `${key}-${index}`))}</>
  }
  const props: Record<string, unknown> = { key }
  const className = element.getAttribute('class')
  if (className) props.className = className
  const style = safeStyle(element.getAttribute('style'))
  if (style) props.style = style
  if (tag === 'a') {
    const href = safeHref(element.getAttribute('href'))
    if (href) { props.href = href; props.target = '_blank'; props.rel = 'noopener noreferrer' }
  }
  if (tag === 'td' || tag === 'th') {
    const colSpan = Number(element.getAttribute('colspan'))
    const rowSpan = Number(element.getAttribute('rowspan'))
    if (colSpan > 1 && colSpan <= 100) props.colSpan = colSpan
    if (rowSpan > 1 && rowSpan <= 100) props.rowSpan = rowSpan
  }
  const children = Array.from(element.childNodes).map((child, index) => renderNode(child, `${key}-${index}`))
  return createElement(tag, props, ...children)
}

export function MathText({ source, display = false }: { source: string; display?: boolean }) {
  return <>{renderMath(source, display, 'math')}</>
}

/** Render legacy rich text without raw HTML injection and render math with KaTeX trust disabled. */
export function SafeHtmlMath({ html, className }: { html: string; className?: string }) {
  const content = useMemo(() => {
    const document = new DOMParser().parseFromString(`<div id="root">${html || ''}</div>`, 'text/html')
    const root = document.getElementById('root')
    if (!root) return null
    return Array.from(root.childNodes).map((child, index) => renderNode(child, `n${index}`))
  }, [html])
  return <div className={className}>{content}</div>
}
