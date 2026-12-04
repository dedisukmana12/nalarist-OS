import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useQuery } from '@tanstack/react-query'
import { Printer } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { FormActions, FormField, QueryState, StatusBadge, formatDate, selectClass } from '../keuangan/KeuanganShared'
import type { CoaProfile, PayrollItem, RkasItem } from './types'

const RkasSchema = z.object({ standar_snp: z.string().trim().min(2), kode_rekening: z.string().max(40), uraian_kegiatan: z.string().trim().min(3), sumber_dana: z.enum(['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya']), pagu_anggaran: z.number().positive('Pagu harus lebih dari 0'), status: z.enum(['draft', 'disahkan']) })
type RkasForm = z.infer<typeof RkasSchema>
const rkasDefaults: RkasForm = { standar_snp: '8 SNP', kode_rekening: '', uraian_kegiatan: '', sumber_dana: 'BOS', pagu_anggaran: 0, status: 'disahkan' }
export function RkasDialog({ open, onClose, record, year, coa, onSubmit, pending }: { open: boolean; onClose: () => void; record: RkasItem | null; year: number; coa?: CoaProfile; onSubmit: (body: Record<string, unknown>) => void; pending: boolean }) {
  const { register, handleSubmit, reset, setValue, getValues, formState: { errors } } = useForm<RkasForm>({ resolver: zodResolver(RkasSchema), defaultValues: rkasDefaults })
  useEffect(() => { if (open) reset(record ? { standar_snp: record.standar_snp, kode_rekening: record.kode_rekening ?? '', uraian_kegiatan: record.uraian_kegiatan, sumber_dana: record.sumber_dana as RkasForm['sumber_dana'], pagu_anggaran: record.pagu_anggaran, status: record.status as RkasForm['status'] } : rkasDefaults) }, [open, record, reset])
  const catalog = coa?.catalog ?? []
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit RKAS' : 'Tambah RKAS'}><form className="space-y-3" onSubmit={handleSubmit((values) => onSubmit({ ...values, id: record?.id, tahun_anggaran: year }))}>{catalog.length > 0 && <FormField label={`Pilih Kode Rekening Standar (${coa?.mode.toUpperCase()})`}><select className={selectClass} defaultValue="" onChange={(e) => { const entry = catalog.find((c) => c.kode === e.target.value); if (!entry) return; setValue('kode_rekening', entry.kode); setValue('standar_snp', entry.standar); if (!getValues('uraian_kegiatan').trim()) setValue('uraian_kegiatan', entry.nama) }}><option value="">— Isi manual atau pilih template COA —</option>{catalog.map((c) => <option key={c.kode} value={c.kode}>{c.kode} — {c.nama}</option>)}</select></FormField>}<FormField label="Standar SNP" error={errors.standar_snp?.message}><Input {...register('standar_snp')} /></FormField><FormField label="Kode rekening"><Input {...register('kode_rekening')} /></FormField><FormField label="Uraian kegiatan" error={errors.uraian_kegiatan?.message}><Textarea rows={2} {...register('uraian_kegiatan')} /></FormField><div className="grid gap-3 sm:grid-cols-2"><FormField label="Sumber dana"><select className={selectClass} {...register('sumber_dana')}>{['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'].map((value) => <option key={value}>{value}</option>)}</select></FormField><FormField label="Pagu anggaran" error={errors.pagu_anggaran?.message}><Input type="number" min="1" step="1" {...register('pagu_anggaran', { valueAsNumber: true })} /></FormField></div><FormField label="Status"><select className={selectClass} {...register('status')}><option value="disahkan">Disahkan</option><option value="draft">Draft</option></select></FormField><FormActions pending={pending} onClose={onClose} /></form></Dialog>
}

function previewSpjTax(nominal: number, isSiplah: boolean, jenis: string, punyaNpwp: boolean) {
  const n = Number.isFinite(nominal) && nominal > 0 ? Math.round(nominal) : 0
  let ppn = 0; let pph21 = 0; let pph22 = 0; let pph23 = 0; let dpp = n
  const meterai = n > 5000000 ? 10000 : 0
  if (!isSiplah && n > 0) {
    if ((jenis === 'barang' || jenis === 'jasa') && n > 2000000) { dpp = Math.round(n / 1.11); ppn = n - dpp }
    if (jenis === 'barang' && n > 2000000) pph22 = Math.round(dpp * (punyaNpwp ? 0.015 : 0.03))
    else if (jenis === 'jasa' || jenis === 'makan_minum') pph23 = Math.round(dpp * (punyaNpwp ? 0.02 : 0.04))
    else if (jenis === 'honor') pph21 = Math.round(n * (punyaNpwp ? 0.05 : 0.06))
  }
  const totalPajak = ppn + pph21 + pph22 + pph23
  return { ppn, pph21, pph22, pph23, meterai, totalPajak, bersih: Math.max(0, n - totalPajak) }
}

const BkuSchema = z.object({ tanggal: z.string().regex(/^\d{4}-\d{2}-\d{2}$/), jenis: z.enum(['masuk', 'keluar']), id_rkas: z.number().int().nonnegative(), sumber_dana: z.enum(['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya']), kategori_beban: z.string().max(100), nomor_bukti: z.string().max(60), uraian: z.string().trim().min(3), nominal: z.number().positive('Nominal harus lebih dari 0') })
type BkuForm = z.infer<typeof BkuSchema>
export function BkuDialog({ open, onClose, year, rkas, onSubmit, pending }: { open: boolean; onClose: () => void; year: number; rkas: RkasItem[]; onSubmit: (body: FormData) => void; pending: boolean }) {
  const [file, setFile] = useState<File | null>(null)
  const [hitungPajak, setHitungPajak] = useState(false)
  const [isSiplah, setIsSiplah] = useState(false)
  const [jenisBelanja, setJenisBelanja] = useState('barang')
  const [punyaNpwp, setPunyaNpwp] = useState(true)
  const defaults: BkuForm = { tanggal: new Date().toISOString().slice(0, 10), jenis: 'keluar', id_rkas: 0, sumber_dana: 'BOS', kategori_beban: 'Operasional', nomor_bukti: '', uraian: '', nominal: 0 }
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<BkuForm>({ resolver: zodResolver(BkuSchema), defaultValues: defaults })
  const jenis = watch('jenis')
  const nominal = watch('nominal')
  useEffect(() => { if (open) { reset(defaults); setFile(null); setHitungPajak(false); setIsSiplah(false); setJenisBelanja('barang'); setPunyaNpwp(true) } }, [open, reset])
  const tax = previewSpjTax(nominal, isSiplah, jenisBelanja, punyaNpwp)
  return (
    <Dialog open={open} onClose={onClose} title="Catat Transaksi BKU">
      <form className="space-y-3" onSubmit={handleSubmit((values) => {
        const body = new FormData()
        Object.entries(values).forEach(([key, value]) => body.append(key, String(value)))
        body.append('tahun_anggaran', String(year))
        if (values.jenis === 'keluar' && hitungPajak) {
          body.append('hitung_pajak', '1')
          body.append('is_siplah', isSiplah ? '1' : '0')
          body.append('jenis_belanja', jenisBelanja)
          body.append('punya_npwp', punyaNpwp ? '1' : '0')
        }
        if (file) body.append('bukti_file', file)
        onSubmit(body)
      })}>
        <div className="grid gap-3 sm:grid-cols-2">
          <FormField label="Tanggal"><Input type="date" {...register('tanggal')} /></FormField>
          <FormField label="Jenis"><select className={selectClass} {...register('jenis')}><option value="keluar">Keluar</option><option value="masuk">Masuk</option></select></FormField>
          <FormField label="Sumber dana"><select className={selectClass} {...register('sumber_dana')}>{['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'].map((value) => <option key={value}>{value}</option>)}</select></FormField>
          <FormField label="Nominal" error={errors.nominal?.message}><Input type="number" min="1" step="1" {...register('nominal', { valueAsNumber: true })} /></FormField>
        </div>
        {jenis === 'keluar' && <FormField label="Referensi RKAS (opsional)"><select className={selectClass} {...register('id_rkas', { valueAsNumber: true })}><option value={0}>Tanpa RKAS</option>{rkas.map((row) => <option key={row.id} value={row.id}>{row.uraian_kegiatan} • Sisa {formatRupiah(row.pagu_anggaran - row.realisasi)}</option>)}</select></FormField>}
        {jenis === 'keluar' && (
          <div className="space-y-2 rounded-lg border border-[var(--border)] p-3 text-xs">
            <label className="flex cursor-pointer items-center gap-2 font-semibold"><input type="checkbox" checked={hitungPajak} onChange={(e) => setHitungPajak(e.target.checked)} /> Aktifkan Kalkulator Pajak SPJ Otomatis (PPN, PPh 21/22/23, Meterai)</label>
            {hitungPajak && (
              <div className="space-y-2 pt-1">
                <div className="flex flex-wrap gap-4">
                  <label className="flex cursor-pointer items-center gap-1.5"><input type="checkbox" checked={isSiplah} onChange={(e) => setIsSiplah(e.target.checked)} /> Belanja via SIPLah (PMK 58/2022)</label>
                  {!isSiplah && <label className="flex cursor-pointer items-center gap-1.5"><input type="checkbox" checked={punyaNpwp} onChange={(e) => setPunyaNpwp(e.target.checked)} /> Rekanan ber-NPWP</label>}
                </div>
                {!isSiplah && (
                  <select className={selectClass} value={jenisBelanja} onChange={(e) => setJenisBelanja(e.target.value)}>
                    <option value="barang">Belanja Barang (PPN 11% + PPh 22 &gt; Rp 2 jt)</option>
                    <option value="jasa">Belanja Jasa / Pemeliharaan (PPN &gt; Rp 2 jt + PPh 23)</option>
                    <option value="makan_minum">Makan Minum / Katering (PPh 23)</option>
                    <option value="honor">Honorarium Kegiatan (PPh 21)</option>
                    <option value="utilitas">Listrik / Air / Internet (Bebas PPN/PPh bendahara)</option>
                  </select>
                )}
                <div className="grid grid-cols-2 gap-1 rounded bg-black/[0.03] p-2 dark:bg-white/[0.04]">
                  <div>PPN 11%: <strong>{formatRupiah(tax.ppn)}</strong></div>
                  <div>PPh ({jenisBelanja === 'honor' ? '21' : jenisBelanja === 'barang' ? '22' : '23'}): <strong>{formatRupiah(tax.pph21 + tax.pph22 + tax.pph23)}</strong></div>
                  <div>Bea Meterai: <strong>{formatRupiah(tax.meterai)}</strong></div>
                  <div>Dibayar Bersih: <strong className="text-teal-700 dark:text-teal-400">{formatRupiah(tax.bersih)}</strong></div>
                </div>
                {isSiplah && <div className="text-[11px] text-teal-700 dark:text-teal-400">Pajak dipungut &amp; disetor otomatis oleh penyedia marketplace SIPLah (PMK 58/2022).</div>}
              </div>
            )}
          </div>
        )}
        <FormField label="Kategori beban"><Input {...register('kategori_beban')} /></FormField>
        <FormField label="No. bukti"><Input {...register('nomor_bukti')} placeholder="Otomatis jika kosong" /></FormField>
        <FormField label="Uraian" error={errors.uraian?.message}><Textarea rows={2} {...register('uraian')} /></FormField>
        <FormField label="Bukti (opsional, maks. 2 MB)"><Input type="file" accept="image/png,image/jpeg,image/webp,application/pdf" onChange={(e) => setFile(e.target.files?.[0] ?? null)} /></FormField>
        <FormActions pending={pending} onClose={onClose} submitLabel="Simpan BKU" />
      </form>
    </Dialog>
  )
}

const PayrollSchema = z.object({ gaji_pokok: z.number().nonnegative(), tunjangan_jabatan: z.number().nonnegative(), honor_mengajar: z.number().nonnegative(), potongan: z.number().nonnegative(), catatan: z.string().max(255) })
type PayrollForm = z.infer<typeof PayrollSchema>
const payrollDefaults: PayrollForm = { gaji_pokok: 0, tunjangan_jabatan: 0, honor_mengajar: 0, potongan: 0, catatan: '' }
export function PayrollDialog({ open, onClose, record, onSubmit, pending }: { open: boolean; onClose: () => void; record: PayrollItem | null; onSubmit: (body: Record<string, unknown>) => void; pending: boolean }) {
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<PayrollForm>({ resolver: zodResolver(PayrollSchema), defaultValues: payrollDefaults })
  useEffect(() => { if (open) reset(record ? { gaji_pokok: record.gaji_pokok, tunjangan_jabatan: record.tunjangan_jabatan, honor_mengajar: record.honor_mengajar, potongan: record.potongan, catatan: record.catatan ?? '' } : payrollDefaults) }, [open, record, reset])
  const values = watch(); const gross = values.gaji_pokok + values.tunjangan_jabatan + values.honor_mengajar
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Slip Gaji' : 'Slip Gaji'}><form className="space-y-3" onSubmit={handleSubmit((form) => onSubmit({ ...form, id: record?.id }))}><div className="rounded-lg bg-black/[0.03] p-3 text-sm dark:bg-white/[0.03]"><strong>{record?.nama_pegawai}</strong><div className="text-xs text-[var(--muted)]">{record?.jabatan} • {record?.bulan}</div></div><div className="grid gap-3 sm:grid-cols-2"><FormField label="Gaji pokok" error={errors.gaji_pokok?.message}><Input type="number" min="0" step="1" {...register('gaji_pokok', { valueAsNumber: true })} /></FormField><FormField label="Tunjangan jabatan" error={errors.tunjangan_jabatan?.message}><Input type="number" min="0" step="1" {...register('tunjangan_jabatan', { valueAsNumber: true })} /></FormField><FormField label="Honor mengajar" error={errors.honor_mengajar?.message}><Input type="number" min="0" step="1" {...register('honor_mengajar', { valueAsNumber: true })} /></FormField><FormField label="Potongan" error={errors.potongan?.message}><Input type="number" min="0" step="1" {...register('potongan', { valueAsNumber: true })} /></FormField></div><div className="flex justify-between rounded-lg border border-teal-200 p-3 font-bold dark:border-teal-900"><span>Total bersih</span><span>{formatRupiah(Math.max(0, gross - values.potongan))}</span></div><FormField label="Catatan"><Textarea rows={2} {...register('catatan')} /></FormField><FormActions pending={pending} onClose={onClose} /></form></Dialog>
}

export function PayslipDialog({ open, onClose, id }: { open: boolean; onClose: () => void; id: number | null }) {
  const query = useQuery({ queryKey: ['keuangan-institusi-slip', id], queryFn: async () => (await apiFetch<PayrollItem>('/keuangan/institusi/payroll/slip?id=' + id)).data, enabled: open && id !== null })
  return <Dialog open={open} onClose={onClose} title="Slip Gaji GTK" wide><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />{query.data && <div id="keuangan-institusi-print" className="space-y-5 text-sm"><div className="flex justify-between border-b border-[var(--border)] pb-4"><div><div className="text-lg font-extrabold">SLIP GAJI GTK</div><div className="text-xs text-[var(--muted)]">Periode {query.data.bulan}</div></div><StatusBadge status={query.data.status_bayar} /></div><div><div className="text-lg font-bold">{query.data.nama_pegawai}</div><div className="text-[var(--muted)]">{query.data.jabatan}</div></div><table><tbody><tr><td>Gaji pokok</td><td className="text-right">{formatRupiah(query.data.gaji_pokok)}</td></tr><tr><td>Tunjangan jabatan</td><td className="text-right">{formatRupiah(query.data.tunjangan_jabatan)}</td></tr><tr><td>Honor mengajar</td><td className="text-right">{formatRupiah(query.data.honor_mengajar)}</td></tr><tr><td>Potongan</td><td className="text-right text-red-600">-{formatRupiah(query.data.potongan)}</td></tr><tr><td className="font-bold">Total bersih</td><td className="text-right text-lg font-extrabold">{formatRupiah(query.data.total_bersih)}</td></tr></tbody></table><div className="text-xs text-[var(--muted)]">Tanggal bayar: {formatDate(query.data.tanggal_bayar)} • {query.data.catatan}</div><div className="mt-12 grid grid-cols-2 gap-8 text-center"><div>Penerima<div className="mt-10 font-semibold">{query.data.nama_pegawai}</div></div><div>Bendahara<div className="mt-10 font-semibold">&nbsp;</div></div></div><div className="flex justify-end print-hidden"><Button onClick={() => window.print()}><Printer size={14} /> Cetak Slip</Button></div></div>}</Dialog>
}
