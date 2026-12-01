function e(n){return n.replace(/[&<>"']/g,o=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[o]??o)}function l(n,o,p=""){const t=window.open("","_blank");if(!t)return!1;const r=o.map(i=>`
    ${i.title?`<h2>${e(i.title)}</h2>`:""}
    <table>
      <thead><tr>${i.headers.map(a=>`<th>${e(a)}</th>`).join("")}</tr></thead>
      <tbody>${i.rows.map(a=>`<tr>${a.map(d=>`<td>${e(String(d??"-"))}</td>`).join("")}</tr>`).join("")}</tbody>
    </table>
  `).join("");return t.document.open(),t.document.write(`<!doctype html>
    <html lang="id">
      <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>${e(n)}</title>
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
        <h1>${e(n)}</h1>${p?`<p>${e(p)}</p>`:""}
        ${r}
      </body>
    </html>`),t.document.close(),t.focus(),window.setTimeout(()=>t.print(),250),!0}export{l as p};
