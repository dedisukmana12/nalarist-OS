import { useQuery } from '@tanstack/react-query'
import { Download } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Dialog } from '../../components/ui/ui'
import { PrintButton, QueryState, download, formatDate } from '../keuangan/KeuanganShared'
import type { BkuPrint } from './types'

export function BkuPrintDialog({ open, onClose, year }: { open: boolean; onClose: () => void; year: number }) {
  const query = useQuery({ queryKey: ['keuangan-institusi-bku-print', year], queryFn: async () => (await apiFetch<BkuPrint>('/keuangan/institusi/bku/print?tahun=' + year)).data, enabled: open })
  return <Dialog open={open} onClose={onClose} title="Cetak Buku Kas Umum" wide><div className="mb-3 flex justify-end gap-2 print-hidden"><ButtonLike onClick={() => download('/keuangan/institusi/bku/export?tahun=' + year)}><Download size={13} /> CSV</ButtonLike><PrintButton targetId="keuangan-institusi-print" label="Cetak BKU" /></div><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />{query.data && <div id="keuangan-institusi-print" className="space-y-4 text-sm"><div><div className="text-lg font-extrabold">BUKU KAS UMUM</div><div className="text-xs text-[var(--muted)]">Tahun Anggaran {query.data.tahun} • Transaksi disetujui</div></div><div className="overflow-x-auto"><table><thead><tr><th>Tanggal</th><th>No. Bukti</th><th>Uraian</th><th>Sumber</th><th>Masuk</th><th>Keluar</th></tr></thead><tbody>{query.data.rows.map((row) => <tr key={row.id}><td>{formatDate(row.tanggal)}</td><td>{row.nomor_bukti}</td><td>{row.uraian}<div className="text-xs text-[var(--muted)]">{row.rkas_uraian}</div></td><td>{row.sumber_dana}</td><td>{row.jenis === 'masuk' ? row.nominal.toLocaleString('id-ID') : '-'}</td><td>{row.jenis === 'keluar' ? row.nominal.toLocaleString('id-ID') : '-'}</td></tr>)}</tbody></table></div></div>}</Dialog>
}
function ButtonLike({ children, onClick }: { children: React.ReactNode; onClick: () => void }) { return <button type="button" onClick={onClick} className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-3 py-1.5 text-xs font-semibold">{children}</button> }
