import { useState } from 'react'
import { Calculator, LockKeyhole, Receipt } from 'lucide-react'
import { formatRupiah } from '../../lib/utils'
import { Badge } from '../../components/ui/ui'

export type JenisBelanjaPmk58 = 'barang' | 'jasa' | 'honor'

export interface Pmk58Input {
  nominal: number
  isSiplah: boolean
  jenisBelanja: JenisBelanjaPmk58
  punyaNpwp: boolean
}

export interface Pmk58Result {
  ppn: number
  pph21: number
  pph22: number
  pph23: number
  totalPajak: number
  beaMeterai: number
  nominalBersih: number
  wapuLocked: boolean
  keterangan: string
}

/**
 * Pure regulatory tax calculator:
 * - PMK No. 58/PMK.03/2022 (SIPLah Wapu vs Non-SIPLah thresholds)
 * - UU No. 10 Tahun 2020 (Bea Meterai Rp 10.000 for nominal > Rp 5.000.000)
 */
export function calculatePmk58Tax({ nominal, isSiplah, jenisBelanja, punyaNpwp }: Pmk58Input): Pmk58Result {
  const safeNominal = Math.max(0, Math.round(Number(nominal) || 0))
  const beaMeterai = safeNominal > 5_000_000 ? 10_000 : 0

  if (isSiplah) {
    return {
      ppn: 0,
      pph21: 0,
      pph22: 0,
      pph23: 0,
      totalPajak: 0,
      beaMeterai,
      nominalBersih: safeNominal,
      wapuLocked: true,
      keterangan: 'Pajak (PPN & PPh 22) dipungut langsung oleh penyedia/mitra SIPLah (Wapu). Pemotongan manual dikunci.',
    }
  }

  let ppn = 0
  let pph21 = 0
  let pph22 = 0
  let pph23 = 0
  let keterangan = 'Belanja Non-SIPLah di bawah ambang pungut PPN/PPh 22 (≤ Rp 2.000.000).'

  if (jenisBelanja === 'barang') {
    if (safeNominal > 2_000_000) {
      const dpp = Math.round(safeNominal / 1.11)
      ppn = Math.round(dpp * 0.11)
      pph22 = Math.round(dpp * (punyaNpwp ? 0.015 : 0.03))
      keterangan = `Belanja barang > Rp 2.000.000: PPN 11% + PPh 22 (${punyaNpwp ? '1,5% ber-NPWP' : '3% tanpa NPWP'}).`
    }
  } else if (jenisBelanja === 'jasa') {
    pph23 = Math.round(safeNominal * (punyaNpwp ? 0.02 : 0.04))
    keterangan = `Belanja jasa/sewa/perbaikan (tanpa batas minimal): PPh 23 (${punyaNpwp ? '2% ber-NPWP' : '4% tanpa NPWP'}).`
  } else if (jenisBelanja === 'honor') {
    pph21 = Math.round(safeNominal * (punyaNpwp ? 0.05 : 0.06))
    keterangan = `Honorarium Non-ASN/Narasumber: estimasi PPh 21 (${punyaNpwp ? '5% ber-NPWP' : '6% tanpa NPWP'} / acuan TER).`
  }

  const totalPajak = ppn + pph21 + pph22 + pph23
  return {
    ppn,
    pph21,
    pph22,
    pph23,
    totalPajak,
    beaMeterai,
    nominalBersih: Math.max(0, safeNominal - totalPajak),
    wapuLocked: false,
    keterangan,
  }
}

export default function Pmk58Calculator() {
  const [nominal, setNominal] = useState<number>(2_500_000)
  const [isSiplah, setIsSiplah] = useState<boolean>(false)
  const [jenisBelanja, setJenisBelanja] = useState<JenisBelanjaPmk58>('barang')
  const [punyaNpwp, setPunyaNpwp] = useState<boolean>(true)

  const res = calculatePmk58Tax({ nominal, isSiplah, jenisBelanja, punyaNpwp })

  return (
    <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2.5 dark:bg-white/[0.025]">
      <div className="flex items-center justify-between gap-2">
        <span className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
          <Calculator size={14} className="text-teal-600 dark:text-teal-300" />
          <span>Simulasi Pajak PMK 58</span>
        </span>
        {res.wapuLocked ? <Badge tone="info"><LockKeyhole size={10} className="mr-1" /> Wapu</Badge> : <Badge tone="warning">Non-SIPLah</Badge>}
      </div>

      <label className="block space-y-1">
        <span className="text-[10px] font-semibold text-[var(--muted)]">Nominal Belanja (Rp)</span>
        <input
          type="number"
          min={0}
          step={50000}
          value={nominal}
          onChange={(e) => setNominal(Number(e.target.value))}
          className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)] outline-none focus:border-teal-500"
        />
      </label>

      <div className="flex items-center justify-between gap-2 text-[11px]">
        <label className="flex cursor-pointer items-center gap-1.5 font-semibold text-[var(--text)]">
          <input type="checkbox" checked={isSiplah} onChange={(e) => setIsSiplah(e.target.checked)} />
          <span>Via SIPLah (Wapu)</span>
        </label>
        {!isSiplah && (
          <label className="flex cursor-pointer items-center gap-1.5 font-medium text-[var(--muted)]">
            <input type="checkbox" checked={punyaNpwp} onChange={(e) => setPunyaNpwp(e.target.checked)} />
            <span>Ber-NPWP</span>
          </label>
        )}
      </div>

      {!isSiplah && (
        <select
          value={jenisBelanja}
          onChange={(e) => setJenisBelanja(e.target.value as JenisBelanjaPmk58)}
          className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs text-[var(--text)] outline-none focus:border-teal-500"
        >
          <option value="barang">Belanja Barang (PPN + PPh 22 &gt; Rp 2 Jt)</option>
          <option value="jasa">Belanja Jasa / Sewa (PPh 23 tanpa batas)</option>
          <option value="honor">Honorarium Non-ASN (PPh 21)</option>
        </select>
      )}

      <div className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2.5 space-y-1 text-[11px]">
        <div className="flex justify-between">
          <span className="text-[var(--muted)]">PPN / PPh 21 / 22 / 23</span>
          <span className="font-bold text-[var(--text)]">{formatRupiah(res.totalPajak)}</span>
        </div>
        <div className="flex justify-between">
          <span className="flex items-center gap-1 text-[var(--muted)]"><Receipt size={11} /> Bea Meterai (UU 10/2020)</span>
          <span className={res.beaMeterai > 0 ? 'font-bold text-amber-600 dark:text-amber-400' : 'text-[var(--muted)]'}>
            {res.beaMeterai > 0 ? `${formatRupiah(res.beaMeterai)} (Wajib)` : 'Bebas (≤ Rp 5 Jt)'}
          </span>
        </div>
        <div className="flex justify-between border-t border-[var(--border)] pt-1">
          <span className="font-semibold text-[var(--text)]">Bersih Dibayarkan</span>
          <span className="font-extrabold text-teal-700 dark:text-teal-300">{formatRupiah(res.nominalBersih)}</span>
        </div>
      </div>

      <p className="text-[10px] leading-snug text-[var(--muted)]">{res.keterangan}</p>
    </div>
  )
}
