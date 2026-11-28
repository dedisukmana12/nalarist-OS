import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import {
  Database, Users, UserCheck, School, BookMarked, RefreshCw, Search,
  ChevronLeft, ChevronRight, Plus, Trash2, ExternalLink,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

type MasterTab = 'siswa' | 'guru' | 'kelas' | 'mapel'

interface MasterStats {
  total_siswa: number
  total_guru: number
  total_kelas: number
  total_mapel: number
  kelas_options: Array<{ id_kelas: number; nama_kelas: string; kode_kelas: string; level_id: number }>
}

interface SiswaRow {
  id_siswa: number; nis: string; nisn: string; nama: string; jenis_kelamin: string
  username: string; hp: string | null; nama_kelas: string | null
}
interface GuruRow {
  id_guru: number; nip: string | null; nuptk: string | null; nama_guru: string
  kode_guru: string | null; email: string | null; status_pegawai: string | null; status_aktif: string | null
}
interface KelasRow {
  id_kelas: number; nama_kelas: string; kode_kelas: string; level_id: number
  nama_wali: string | null; total_siswa: number
}
interface MapelRow {
  id_mapel: number; nama_mapel: string; kode: string; kelompok: string
  status: number; deletable: number
}

const MapelFormSchema = z.object({
  nama_mapel: z.string().min(2, 'Nama mapel minimal 2 karakter'),
  kode: z.string().min(2, 'Kode minimal 2 karakter').max(20, 'Maksimal 20 karakter'),
  kelompok: z.string().min(1, 'Kelompok wajib diisi'),
})
type MapelForm = z.infer<typeof MapelFormSchema>

export default function DataMasterPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<MasterTab>('siswa')
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [searchInput, setSearchInput] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [kelasFilter, setKelasFilter] = useState<number>(0)
  const [mapelModal, setMapelModal] = useState(false)
  const [notice, setNotice] = useState<string | null>(null)

  useEffect(() => {
    const t = window.setTimeout(() => {
      setDebouncedSearch(searchInput)
      setPage(1)
    }, 300)
    return () => window.clearTimeout(t)
  }, [searchInput])

  const switchTab = (next: MasterTab) => {
    setTab(next)
    setPage(1)
    setSearchInput('')
    setDebouncedSearch('')
    setKelasFilter(0)
  }

  const statsQ = useQuery({
    queryKey: ['master-stats'],
    queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data,
  })

  const listQ = useQuery({
    queryKey: ['master-list', tab, page, perPage, debouncedSearch, kelasFilter],
    queryFn: async () => {
      const qs = new URLSearchParams({
        page: String(page),
        per_page: String(perPage),
        search: debouncedSearch,
      })
      if (tab === 'siswa' && kelasFilter > 0) qs.set('id_kelas', String(kelasFilter))
      return apiFetch<{ items: Array<Record<string, unknown>> }>(`/master/${tab}?${qs.toString()}`)
    },
  })

  const deleteMapelMut = useMutation({
    mutationFn: (id_mapel: number) => apiFetch('/master/mapel/delete', { method: 'POST', body: { id_mapel } }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['master-list'] })
      qc.invalidateQueries({ queryKey: ['master-stats'] })
      setNotice(res.message)
    },
  })

  const isAdmin = boot.user.role === 'admin'
  const items = listQ.data?.data.items ?? []
  const meta = listQ.data?.meta
  const total = meta?.total ?? 0
  const totalPages = meta?.total_pages ?? 1
  const stats = statsQ.data

  const tabs: Array<{ id: MasterTab; label: string; icon: React.ReactNode; count?: number }> = [
    { id: 'siswa', label: 'Siswa', icon: <Users size={14} />, count: stats?.total_siswa },
    { id: 'guru', label: 'Guru', icon: <UserCheck size={14} />, count: stats?.total_guru },
    { id: 'kelas', label: 'Kelas / Rombel', icon: <School size={14} />, count: stats?.total_kelas },
    { id: 'mapel', label: 'Mata Pelajaran', icon: <BookMarked size={14} />, count: stats?.total_mapel },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Database size={20} className="text-teal-nos" /> Data Master Sekolah
          </h1>
          <p className="text-sm text-[var(--muted)]">
            Tabel Server-Side Pagination & Filter Cepat • {boot.school.nama}
          </p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/datasiswa" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Import / Kelola Klasik <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => { statsQ.refetch(); listQ.refetch() }} disabled={listQ.isFetching}>
            <RefreshCw size={13} className={listQ.isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {isAdmin && (
            <Button size="sm" onClick={() => setMapelModal(true)}>
              <Plus size={14} /> Tambah Mapel
            </Button>
          )}
        </div>
      </div>

      {notice && (
        <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm text-emerald-700 dark:text-emerald-300">
          {notice}
        </div>
      )}

      {/* KPI Row */}
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Peserta Didik</div>
          <div className="mt-1 text-2xl font-extrabold">{(stats?.total_siswa ?? 0).toLocaleString('id-ID')}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Pendidik (Guru)</div>
          <div className="mt-1 text-2xl font-extrabold">{(stats?.total_guru ?? 0).toLocaleString('id-ID')}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Kelas / Rombel Aktif</div>
          <div className="mt-1 text-2xl font-extrabold">{(stats?.total_kelas ?? 0).toLocaleString('id-ID')}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Mata Pelajaran</div>
          <div className="mt-1 text-2xl font-extrabold">{(stats?.total_mapel ?? 0).toLocaleString('id-ID')}</div>
        </Card>
      </div>

      {/* Tabs */}
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        {tabs.map((t) => (
          <Button key={t.id} size="sm" variant={tab === t.id ? 'primary' : 'outline'} onClick={() => switchTab(t.id)}>
            {t.icon} {t.label} {t.count !== undefined ? `(${t.count})` : ''}
          </Button>
        ))}
      </div>

      {/* Server-Side Table Card */}
      <Card>
        <CardHeader className="flex flex-wrap items-center gap-3">
          <span className="capitalize">Daftar {tab}</span>
          <div className="ml-auto flex flex-wrap items-center gap-2">
            {tab === 'siswa' && (stats?.kelas_options?.length ?? 0) > 0 && (
              <select
                value={kelasFilter}
                onChange={(e) => { setKelasFilter(Number(e.target.value)); setPage(1) }}
                className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs font-semibold"
              >
                <option value={0}>Semua Kelas</option>
                {stats?.kelas_options.map((k) => <option key={k.id_kelas} value={k.id_kelas}>{k.nama_kelas}</option>)}
              </select>
            )}
            <select
              value={perPage}
              onChange={(e) => { setPerPage(Number(e.target.value)); setPage(1) }}
              className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2 py-1.5 text-xs font-semibold"
              aria-label="Baris per halaman"
            >
              {[10, 20, 50, 100].map((n) => <option key={n} value={n}>{n} / hal</option>)}
            </select>
          </div>
        </CardHeader>

        <div className="relative p-3">
          <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
          <Input
            className="pl-8"
            placeholder={`Cari ${tab} secara server-side…`}
            value={searchInput}
            onChange={(e) => setSearchInput(e.target.value)}
          />
        </div>

        {listQ.isLoading ? (
          <div className="p-4 space-y-2"><Skeleton className="h-10" /><Skeleton className="h-10" /><Skeleton className="h-10" /></div>
        ) : listQ.error ? (
          <div className="p-6 text-center text-sm text-red-600">{(listQ.error as Error).message}</div>
        ) : (
          <div className="overflow-x-auto">
            {tab === 'siswa' && (
              <table className="w-full text-sm">
                <thead className="text-left text-xs text-[var(--muted)]">
                  <tr className="border-b border-[var(--border)]">
                    <th className="px-4 py-2">Nama & Username</th>
                    <th className="px-4 py-2">NIS / NISN</th>
                    <th className="px-4 py-2">Kelas</th>
                    <th className="px-4 py-2">L/P</th>
                  </tr>
                </thead>
                <tbody>
                  {items.length === 0 ? (
                    <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Tidak ada data siswa.</td></tr>
                  ) : (items as unknown as SiswaRow[]).map((s) => (
                    <tr key={s.id_siswa} className="border-t border-[var(--border)]">
                      <td className="px-4 py-2.5"><div className="font-bold">{s.nama}</div><div className="text-xs text-[var(--muted)]">{s.username}</div></td>
                      <td className="px-4 py-2.5 text-xs">{s.nis} / {s.nisn}</td>
                      <td className="px-4 py-2.5"><Badge tone="info">{s.nama_kelas || '-'}</Badge></td>
                      <td className="px-4 py-2.5 text-xs">{s.jenis_kelamin || '-'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === 'guru' && (
              <table className="w-full text-sm">
                <thead className="text-left text-xs text-[var(--muted)]">
                  <tr className="border-b border-[var(--border)]">
                    <th className="px-4 py-2">Nama Guru & Kode</th>
                    <th className="px-4 py-2">NIP / NUPTK</th>
                    <th className="px-4 py-2">Email</th>
                    <th className="px-4 py-2">Status</th>
                  </tr>
                </thead>
                <tbody>
                  {items.length === 0 ? (
                    <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Tidak ada data guru.</td></tr>
                  ) : (items as unknown as GuruRow[]).map((g) => (
                    <tr key={g.id_guru} className="border-t border-[var(--border)]">
                      <td className="px-4 py-2.5"><div className="font-bold">{g.nama_guru}</div><div className="text-xs text-[var(--muted)]">{g.kode_guru || '-'}</div></td>
                      <td className="px-4 py-2.5 text-xs">{g.nip || '-'} / {g.nuptk || '-'}</td>
                      <td className="px-4 py-2.5 text-xs">{g.email || '-'}</td>
                      <td className="px-4 py-2.5"><Badge tone="success">{g.status_pegawai || 'Aktif'}</Badge></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === 'kelas' && (
              <table className="w-full text-sm">
                <thead className="text-left text-xs text-[var(--muted)]">
                  <tr className="border-b border-[var(--border)]">
                    <th className="px-4 py-2">Kelas & Kode</th>
                    <th className="px-4 py-2">Tingkat</th>
                    <th className="px-4 py-2">Wali Kelas</th>
                    <th className="px-4 py-2 text-right">Siswa</th>
                  </tr>
                </thead>
                <tbody>
                  {items.length === 0 ? (
                    <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Tidak ada data kelas aktif.</td></tr>
                  ) : (items as unknown as KelasRow[]).map((k) => (
                    <tr key={k.id_kelas} className="border-t border-[var(--border)]">
                      <td className="px-4 py-2.5"><div className="font-bold">{k.nama_kelas}</div><div className="text-xs text-[var(--muted)]">{k.kode_kelas}</div></td>
                      <td className="px-4 py-2.5 text-xs">Tingkat {k.level_id}</td>
                      <td className="px-4 py-2.5 text-xs">{k.nama_wali || '-'}</td>
                      <td className="px-4 py-2.5 text-right"><Badge tone="info">{k.total_siswa} siswa</Badge></td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}

            {tab === 'mapel' && (
              <table className="w-full text-sm">
                <thead className="text-left text-xs text-[var(--muted)]">
                  <tr className="border-b border-[var(--border)]">
                    <th className="px-4 py-2">Mata Pelajaran</th>
                    <th className="px-4 py-2">Kode</th>
                    <th className="px-4 py-2">Kelompok</th>
                    <th className="px-4 py-2 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {items.length === 0 ? (
                    <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Tidak ada mata pelajaran.</td></tr>
                  ) : (items as unknown as MapelRow[]).map((m) => (
                    <tr key={m.id_mapel} className="border-t border-[var(--border)]">
                      <td className="px-4 py-2.5 font-bold">{m.nama_mapel}</td>
                      <td className="px-4 py-2.5"><Badge tone="neutral">{m.kode}</Badge></td>
                      <td className="px-4 py-2.5 text-xs">Kelompok {m.kelompok}</td>
                      <td className="px-4 py-2.5 text-right">
                        {isAdmin && Number(m.deletable) === 1 ? (
                          <Button
                            size="sm"
                            variant="outline"
                            disabled={deleteMapelMut.isPending}
                            onClick={() => deleteMapelMut.mutate(m.id_mapel)}
                            aria-label={`Hapus mapel ${m.nama_mapel}`}
                          >
                            <Trash2 size={12} className="text-red-500" />
                          </Button>
                        ) : (
                          <span className="text-xs text-[var(--muted)]">Sistem</span>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        )}

        {/* Server-Side Pagination Footer */}
        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--border)] px-4 py-3 text-xs text-[var(--muted)]">
          <div>
            Total <strong>{total.toLocaleString('id-ID')}</strong> data • Halaman <strong>{page}</strong> dari <strong>{totalPages}</strong>
          </div>
          <div className="flex items-center gap-1.5">
            <Button size="sm" variant="outline" disabled={page <= 1 || listQ.isFetching} onClick={() => setPage((p) => Math.max(1, p - 1))}>
              <ChevronLeft size={14} /> Sebelumnya
            </Button>
            <Button size="sm" variant="outline" disabled={page >= totalPages || listQ.isFetching} onClick={() => setPage((p) => Math.min(totalPages, p + 1))}>
              Berikutnya <ChevronRight size={14} />
            </Button>
          </div>
        </div>
      </Card>

      <AddMapelDialog
        open={mapelModal}
        onClose={() => setMapelModal(false)}
        onSaved={(msg) => {
          qc.invalidateQueries({ queryKey: ['master-list'] })
          qc.invalidateQueries({ queryKey: ['master-stats'] })
          setMapelModal(false)
          setTab('mapel')
          setNotice(msg)
        }}
      />
    </div>
  )
}

function AddMapelDialog({ open, onClose, onSaved }: { open: boolean; onClose: () => void; onSaved: (msg: string) => void }) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<MapelForm>({
    resolver: zodResolver(MapelFormSchema),
    defaultValues: { nama_mapel: '', kode: '', kelompok: 'A' },
  })
  const mut = useMutation({
    mutationFn: (v: MapelForm) => apiFetch('/master/mapel/save', { method: 'POST', body: v }),
    onSuccess: (res) => { reset(); onSaved(res.message) },
  })

  return (
    <Dialog open={open} onClose={onClose} title="Tambah Mata Pelajaran Baru">
      <form onSubmit={handleSubmit((v) => mut.mutate(v))} className="space-y-3">
        {mut.isError && <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700">{(mut.error as Error).message}</div>}
        <div>
          <label className="text-xs font-bold">Nama Mata Pelajaran</label>
          <Input {...register('nama_mapel')} placeholder="Contoh: Koding & Kecerdasan Artifisial" />
          {errors.nama_mapel && <p className="text-xs text-red-600">{errors.nama_mapel.message}</p>}
        </div>
        <div className="grid grid-cols-2 gap-2">
          <div>
            <label className="text-xs font-bold">Kode Singkat</label>
            <Input {...register('kode')} placeholder="KKA" />
            {errors.kode && <p className="text-xs text-red-600">{errors.kode.message}</p>}
          </div>
          <div>
            <label className="text-xs font-bold">Kelompok</label>
            <select {...register('kelompok')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
              <option value="A">Kelompok A (Umum)</option>
              <option value="B">Kelompok B (Pilihan)</option>
              <option value="C">Kelompok C (Peminatan)</option>
              <option value="MULOK">Muatan Lokal</option>
            </select>
          </div>
        </div>
        <div className="flex justify-end gap-2 pt-1">
          <Button type="button" variant="outline" onClick={onClose}>Batal</Button>
          <Button type="submit" disabled={mut.isPending}>{mut.isPending ? 'Menyimpan…' : 'Simpan Mapel'}</Button>
        </div>
      </form>
    </Dialog>
  )
}
