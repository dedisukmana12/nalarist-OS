import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Settings2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { QueryError, TabEmpty } from './PresensiShared'
import type { PresensiConfigDay } from './types'

const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
const timeFields = ['jam_mulai_masuk', 'batas_tepat_waktu', 'batas_cutoff_pagi', 'jam_mulai_pulang', 'jam_batas_pulang'] as const

export default function ConfigTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [days, setDays] = useState<PresensiConfigDay[]>([])
  const query = useQuery({ queryKey: ['presensi-config'], queryFn: async () => (await apiFetch<{ days: PresensiConfigDay[]; policy: PresensiConfigDay }>('/presensi/config')).data })
  useEffect(() => { if (query.data) setDays(query.data.days) }, [query.data])
  const save = useMutation({
    mutationFn: () => {
      const hari = Object.fromEntries(days.map((day) => [day.hari_ke, day]))
      const policy = days[0] ?? {}
      return apiFetch('/presensi/config/save', { method: 'POST', body: { hari, policy } })
    },
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['presensi-config'] }); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  function updateDay(index: number, field: keyof PresensiConfigDay, value: string | number) {
    setDays((current) => current.map((day, i) => i === index ? { ...day, [field]: value } : day))
  }
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data) return <><QueryError error={query.error} /><TabEmpty title="Pengaturan presensi belum tersedia" /></>
  return <div className="space-y-4"><QueryError error={query.error} /><Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><Settings2 size={16} /> Jam & Aturan Presensi</span><Button size="sm" disabled={save.isPending} onClick={() => save.mutate()}>Simpan Pengaturan</Button></CardHeader>
    <div className="space-y-3 p-3">{days.map((day, index) => <div key={day.hari_ke} className="rounded-xl border border-[var(--border)] p-3"><div className="mb-2 flex items-center justify-between"><strong>{day.nama_hari}</strong><div className="flex gap-3 text-xs"><label><input type="checkbox" checked={Boolean(day.is_aktif)} onChange={(event) => updateDay(index, 'is_aktif', event.target.checked ? 1 : 0)} /> Hari aktif</label><label><input type="checkbox" checked={Boolean(day.wajib_scan_pulang)} onChange={(event) => updateDay(index, 'wajib_scan_pulang', event.target.checked ? 1 : 0)} /> Wajib pulang</label></div></div><div className="grid gap-2 sm:grid-cols-5">{timeFields.map((field) => <label key={field} className="text-[11px] font-bold">{field.replace(/_/g, ' ')}<Input type="time" step={1} value={day[field]} onChange={(event) => updateDay(index, field, event.target.value)} className="mt-1" /></label>)}</div></div>)}</div>
  </Card>
  <Card><CardHeader>Kebijakan Otomatisasi & Notifikasi</CardHeader><div className="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">{([
    ['cooldown_menit', 'Cooldown scan (menit)', 'number'], ['ambang_kelas_kosong_menit', 'Ambang kelas kosong (menit)', 'number'],
    ['double_lock_pengurus', 'Double lock pengurus', 'check'], ['auto_poin_terlambat', 'Poin otomatis terlambat', 'check'], ['auto_poin_bolos', 'Poin otomatis bolos', 'check'],
    ['notif_ortu_masuk', 'WA ortu: masuk', 'check'], ['notif_ortu_pulang', 'WA ortu: pulang', 'check'], ['notif_ortu_izin_pulang', 'WA ortu: izin pulang', 'check'], ['notif_ortu_bolos', 'WA ortu: bolos', 'check'], ['notif_guru_kelas_kosong', 'WA guru: kelas kosong', 'check'],
  ] as Array<[keyof PresensiConfigDay, string, 'number' | 'check']>).map(([field, label, type]) => <label key={field} className="text-xs font-bold">{label}{type === 'number' ? <Input type="number" min={0} value={Number(days[0]?.[field] ?? 0)} onChange={(event) => days.forEach((_, index) => updateDay(index, field, Number(event.target.value)))} className="mt-1" /> : <input type="checkbox" className="ml-2" checked={Boolean(days[0]?.[field])} onChange={(event) => days.forEach((_, index) => updateDay(index, field, event.target.checked ? 1 : 0))} />}</label>)}<label className="text-xs font-bold">Tujuan WA Orang Tua<select value={days[0]?.mode_tujuan_ortu ?? 'prioritas_satu'} onChange={(event) => days.forEach((_, index) => updateDay(index, 'mode_tujuan_ortu', event.target.value))} className={`${selectClass} mt-1`}><option value="prioritas_satu">Prioritas satu</option><option value="semua_aktif">Semua aktif</option></select></label></div></Card>
  </div>
}
