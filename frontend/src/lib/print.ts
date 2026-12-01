export interface PrintSection {
  title?: string
  headers: string[]
  rows: Array<Array<string | number | null | undefined>>
}

function escapeHtml(value: string): string {
  return value.replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  })[char] ?? char)
}

export function printTables(title: string, sections: PrintSection[], subtitle = ''): boolean {
  const popup = window.open('', '_blank')
  if (!popup) return false

  const content = sections.map((section) => `
    ${section.title ? `<h2>${escapeHtml(section.title)}</h2>` : ''}
    <table>
      <thead><tr>${section.headers.map((header) => `<th>${escapeHtml(header)}</th>`).join('')}</tr></thead>
      <tbody>${section.rows.map((row) => `<tr>${row.map((cell) => `<td>${escapeHtml(String(cell ?? '-'))}</td>`).join('')}</tr>`).join('')}</tbody>
    </table>
  `).join('')

  popup.document.open()
  popup.document.write(`<!doctype html>
    <html lang="id">
      <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>${escapeHtml(title)}</title>
        <style>
          body{font:12px Arial,sans-serif;color:#111;padding:24px}
          h1{font-size:20px;margin:0 0 4px}h2{font-size:15px;margin:20px 0 8px}
          p{margin:0 0 20px;color:#444}table{width:100%;border-collapse:collapse;margin-bottom:16px}
          th,td{border:1px solid #777;padding:6px;text-align:left;vertical-align:top}
          th{background:#eee}.print-button{margin-bottom:16px}
          @media print{body{padding:0}.print-button{display:none}}
        </style>
      </head>
      <body><button class="print-button" onclick="window.print()">Cetak</button>
        <h1>${escapeHtml(title)}</h1>${subtitle ? `<p>${escapeHtml(subtitle)}</p>` : ''}
        ${content}
      </body>
    </html>`)
  popup.document.close()
  popup.focus()
  window.setTimeout(() => popup.print(), 250)
  return true
}
