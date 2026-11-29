import { useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardCheck, Flag, HeartPulse, Plus, RefreshCw, Search, Trash2, Trophy } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

interface PrestasiItem {
  id: number
  id_siswa: number
  ajang: 'OMI_KSM' | 'OMI_MYRES' | 'OSN' | 'AKSIOMA' | 'POSPEDA' | 'LAINNYA'
  nama_lomba: string
  bidang: string
  tingkat: 'madrasah' | 'kabupaten' | 'provinsi' | 'nasional' | 'internasional'
  peringkat: string
  tanggal: string
  pembina_nama: string
  status: 'pembinaan' | 'berangkat' | 'juara' | 'partisipasi'
  nama_siswa: string | null
  nis: string | null
}

interface OsimItem {
  id: number
  jenis: 'pengurus' | 'kegiatan'
  id_siswa: number | null
  jabatan_sekbid: string
  nama_kegiatan: string
  tanggal: string
  status: 'aktif' | 'terjadwal' | 'berjalan' | 'selesai'
  nama_siswa: string | null
  nis: string | null
}

interface LayananItem {
  id: number
  jenis_layanan: 'pip' | 'beasiswa' | 'uks' | 'mutasi_masuk' | 'mutasi_keluar'
  id_siswa: number
  tanggal: string
  judul_keterangan: string
  nominal_atau_tujuan: string
  nomor_surat: string
  tahap_atau_status: string
  nama_siswa: string | null
  nis: string | null
}

interface ProkerItem {
  id: number
  siklus: string
  bidang: string
  nama_program: string
  indikator_mutu: string
  target_waktu: string
  pic_nama: string
  status: 'belum' | 'berjalan' | 'selesai' | 'tertunda'
  realisasi_persen: number
}

interface SiswaOption {
  id_siswa: number
  nama: string
  nis: string
}

interface KesiswaanOverview {
  stats: {
    siswa_aktif: number
    ekstra_total: number
    osim_pengurus: number
    osim_kegiatan: number
    jurnal_ekskul: number
    prestasi_total: number
    prestasi_juara: number
    pip_total: number
    uks_total: number
    mutasi_total: number
  }
  proker_stats: {
    total: number
    selesai: number
    avg_persen: number
  }
  prestasi_list: PrestasiItem[]
  osim_list: OsimItem[]
  layanan_list: LayananItem[]
  proker_list: ProkerItem[]
  siswa_options: SiswaOption[]
  can_manage: boolean
}

const labelText = (v: string) => v.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())

export default function KesiswaanPage() {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'prestasi' | 'osim' | 'layanan' | 'proker'>('prestasi')
  const [q, setQ] = useState('')
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const [prestasiOpen, setPrestasiOpen] = useState(false)
  const [idSiswaPrestasi, setIdSiswaPrestasi] = useState('')
  const [ajangPrestasi, setAjangPrestasi] = useState<PrestasiItem['ajang']>('OMI_KSM')
  const [namaLomba, setNamaLomba] = useState('')
  const [tingkatLomba, setTingkatLomba] = useState<PrestasiItem['tingkat']>('kabupaten')
  const [peringkatLomba, setPeringkatLomba] = useState('Juara 1')
  const [statusPrestasi, setStatusPrestasi] = useState<PrestasiItem['status']>('juara')

  const [osimOpen, setOsimOpen] = useState(false)
  const [jenisOsim, setJenisOsim] = useState<'pengurus' | 'kegiatan'>('kegiatan')
  const [jabatanSekbid, setJabatanSekbid] = useState('')
  const [namaKegiatanOsim, setNamaKegiatanOsim] = useState('')

  const [layananOpen, setLayananOpen] = useState(false)
  const [jenisLayanan, setJenisLayanan] = useState<LayananItem['jenis_layanan']>('pip')
  const [idSiswaLayanan, setIdSiswaLayanan] = useState('')
  const [judulLayanan, setJudulLayanan] = useState('')
  const [nominalTujuan, setNominalTujuan] = useState('')

  const [prokerOpen, setProkerOpen] = useState(false)
  const [namaProgram, setNamaProgram] = useState('')
  const [siklusProker, setSiklusProker] = useState('semester')
  const [indikatorMutu, setIndikatorMutu] = useState('')

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['kesiswaan-overview'],
    queryFn: async () => (await apiFetch<KesiswaanOverview>('/kesiswaan/overview')).data,
  })

  const refresh = (text: string) => {
    setMsg({ type: 'ok', text })
    qc.invalidateQueries({ queryKey: ['kesiswaan-overview'] })
  }

  const savePrestasiMut = useMutation({
    mutationFn: () =>
      apiFetch('/kesiswaan/prestasi/save', {
        method: 'POST',
        body: {
          id_siswa: Number(idSiswaPrestasi),
          ajang: ajangPrestasi,
          nama_lomba: namaLomba,
          tingkat: tingkatLomba,
          peringkat: peringkatLomba,
          status: statusPrestasi,
        },
      }),
    onSuccess: (res) => { setPrestasiOpen(false); setNamaLomba(''); refresh(res.message || 'Prestasi siswa disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const delPrestasiMut = useMutation({
    mutationFn: (id: number) => apiFetch('/kesiswaan/prestasi/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => refresh(res.message || 'Prestasi dihapus.'),
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveOsimMut = useMutation({
    mutationFn: () =>
      apiFetch('/kesiswaan/osim/save', {
        method: 'POST',
        body: {
          jenis: jenisOsim,
          jabatan_sekbid: jabatanSekbid,
          nama_kegiatan: namaKegiatanOsim,
          status: 'aktif',
        },
      }),
    onSuccess: (res) => { setOsimOpen(false); setNamaKegiatanOsim(''); setJabatanSekbid(''); refresh(res.message || 'Data OSIM disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveLayananMut = useMutation({
    mutationFn: () =>
      apiFetch('/kesiswaan/layanan/save', {
        method: 'POST',
        body: {
          jenis_layanan: jenisLayanan,
          id_siswa: Number(idSiswaLayanan),
          judul_keterangan: judulLayanan,
          nominal_atau_tujuan: nominalTujuan,
          tahap_atau_status: 'Tercatat',
        },
      }),
    onSuccess: (res) => { setLayananOpen(false); setJudulLayanan(''); setNominalTujuan(''); refresh(res.message || 'Layanan siswa disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveProkerMut = useMutation({
    mutationFn: () =>
      apiFetch('/kesiswaan/proker/save', {
        method: 'POST',
        body: {
          nama_program: namaProgram,
          siklus: siklusProker,
          indikator_mutu: indikatorMutu,
          status: 'berjalan',
          realisasi_persen: 30,
        },
      }),
    onSuccess: (res) => { setProkerOpen(false); setNamaProgram(''); setIndikatorMutu(''); refresh(res.message || 'Program kerja kesiswaan disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const qLower = q.trim().toLowerCase()
  const filteredPrestasi = useMemo(
    () => (data?.prestasi_list ?? []).filter((r) => !qLower || `${r.nama_siswa ?? ''} ${r.nama_lomba} ${r.ajang} ${r.peringkat}`.toLowerCase().includes(qLower)),
    [data?.prestasi_list, qLower],
  )
  const filteredOsim = useMemo(
    () => (data?.osim_list ?? []).filter((r) => !qLower || `${r.nama_kegiatan} ${r.jabatan_sekbid} ${r.nama_siswa ?? ''}`.toLowerCase().includes(qLower)),
    [data?.osim_list, qLower],
  )
  const filteredLayanan = useMemo(
    () => (data?.layanan_list ?? []).filter((r) => !qLower || `${r.nama_siswa ?? ''} ${r.judul_keterangan} ${r.jenis_layanan}`.toLowerCase().includes(qLower)),
    [data?.layanan_list, qLower],
  )
  const filteredProker = useMemo(
    () => (data?.proker_list ?? []).filter((r) => !qLower || `${r.nama_program} ${r.indikator_mutu}`.toLowerCase().includes(qLower)),
    [data?.proker_list, qLower],
  )

  if (isLoading) {
    return (
      <div className="space-y-4">
        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
          {[1, 2, 3, 4].map((i) => <Skeleton key={i} className="h-24" />)}
        </div>
        <Skeleton className="h-80" />
      </div>
    )
  }

  if (isError || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-rose-600">Gagal memuat data Kesiswaan</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const statCards = [
    {
      label: 'Talenta & Prestasi (OMI)',
      value: data.stats.prestasi_total.toLocaleString('id-ID'),
      hint: `${data.stats.prestasi_juara} raihan juara • KSM & MYRES`,
      icon: Trophy,
      tone: 'text-slate-900 dark:text-white',
    },
    {
      label: 'OSIM & Ekstrakurikuler',
      value: (data.stats.osim_pengurus + data.stats.osim_kegiatan).toLocaleString('id-ID'),
      hint: `${data.stats.ekstra_total} ekskul • ${data.stats.jurnal_ekskul} jurnal latihan`,
      icon: Flag,
      tone: 'text-teal-nos',
    },
    {
      label: 'PIP, Beasiswa & UKS',
      value: (data.stats.pip_total + data.stats.uks_total + data.stats.mutasi_total).toLocaleString('id-ID'),
      hint: `${data.stats.pip_total} PIP/Beasiswa • ${data.stats.uks_total} layanan UKS`,
      icon: HeartPulse,
      tone: 'text-sky-600 dark:text-sky-400',
    },
    {
      label: 'Program Kerja Kesiswaan',
      value: `${data.proker_stats.avg_persen}%`,
      hint: `${data.proker_stats.selesai} dari ${data.proker_stats.total} proker tuntas`,
      icon: ClipboardCheck,
      tone: 'text-amber-600 dark:text-amber-400',
    },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Trophy className="text-teal-nos" size={22} /> Kesiswaan, Talenta &amp; OSIM
          </h1>
          <p className="text-sm text-[var(--muted)]">Unit Kerja Wakil Kepala Bidang Kesiswaan — Talenta OMI (KSM/MYRES), OSIM &amp; Ekskul, Layanan PIP/UKS, serta Program Kerja.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {data.can_manage && (
            <>
              <Button size="sm" variant="outline" onClick={() => setOsimOpen(true)}>
                <Flag size={14} /> Catat OSIM
              </Button>
              <Button size="sm" variant="outline" onClick={() => setLayananOpen(true)}>
                <HeartPulse size={14} /> Layanan PIP / UKS
              </Button>
              <Button size="sm" variant="outline" onClick={() => setProkerOpen(true)}>
                <ClipboardCheck size={14} /> Tambah Proker
              </Button>
              <Button size="sm" onClick={() => setPrestasiOpen(true)}>
                <Plus size={14} /> Catat Prestasi
              </Button>
            </>
          )}
        </div>
      </div>

      {msg && (
        <div
          className={`flex items-center justify-between rounded-xl border px-4 py-2.5 text-sm ${
            msg.type === 'ok'
              ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
              : 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-300'
          }`}
        >
          <span>{msg.text}</span>
          <button onClick={() => setMsg(null)} className="text-xs underline">Tutup</button>
        </div>
      )}

      <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
        {statCards.map(({ label, value, hint, icon: Icon, tone }) => (
          <Card key={label} className="p-4">
            <div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]">
              <span>{label}</span>
              <span className="rounded-lg bg-teal-500/10 p-1.5 text-teal-nos">
                <Icon size={15} />
              </span>
            </div>
            <div className={`mt-2 text-2xl font-extrabold tabular-nums ${tone}`}>{value}</div>
            <div className="mt-1 text-xs text-[var(--muted)]">{hint}</div>
          </Card>
        ))}
      </div>

      <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'prestasi' ? 'primary' : 'outline'} onClick={() => setTab('prestasi')}>
          <Trophy size={14} /> Talenta &amp; Prestasi ({data.prestasi_list.length})
        </Button>
        <Button size="sm" variant={tab === 'osim' ? 'primary' : 'outline'} onClick={() => setTab('osim')}>
          <Flag size={14} /> OSIM &amp; Kegiatan ({data.osim_list.length})
        </Button>
        <Button size="sm" variant={tab === 'layanan' ? 'primary' : 'outline'} onClick={() => setTab('layanan')}>
          <HeartPulse size={14} /> Layanan PIP, UKS &amp; Mutasi ({data.layanan_list.length})
        </Button>
        <Button size="sm" variant={tab === 'proker' ? 'primary' : 'outline'} onClick={() => setTab('proker')}>
          <ClipboardCheck size={14} /> Program Kerja ({data.proker_list.length})
        </Button>
        <div className="relative ml-auto w-full sm:w-64">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
          <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari data kesiswaan..." className="pl-8" />
        </div>
      </div>

      {tab === 'prestasi' && (
        <Card>
          <CardHeader>
            <div>Register Talenta &amp; Prestasi Siswa (OMI: KSM, MYRES, OSN, AKSIOMA)</div>
            <div className="text-xs font-normal text-[var(--muted)]">Pencatatan kompetisi akademik/non-akademik sesuai Kepdirjen Pendis 4657/2025</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Siswa Peserta</th>
                  <th className="px-5 py-3">Ajang &amp; Nama Kompetisi</th>
                  <th className="px-5 py-3">Tingkat &amp; Tanggal</th>
                  <th className="px-5 py-3">Capaian / Status</th>
                  {data.can_manage && <th className="px-5 py-3 text-right">Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {filteredPrestasi.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada data prestasi/lomba siswa yang tercatat.</td>
                  </tr>
                ) : (
                  filteredPrestasi.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_siswa || `Siswa #${row.id_siswa}`}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">NIS: {row.nis || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_lomba}</div>
                        <div className="mt-0.5 text-xs text-teal-700 dark:text-teal-300 font-semibold">{row.ajang.replace('_', ' ')} {row.bidang ? `• ${row.bidang}` : ''}</div>
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div className="font-semibold uppercase">{row.tingkat}</div>
                        <div className="mt-0.5 text-[var(--muted)]">{row.tanggal}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'juara' ? 'success' : row.status === 'berangkat' ? 'info' : 'warning'}>
                          {row.peringkat || row.status.toUpperCase()}
                        </Badge>
                      </td>
                      {data.can_manage && (
                        <td className="px-5 py-3.5 text-right">
                          <Button
                            size="sm"
                            variant="danger"
                            onClick={() => { if (window.confirm(`Hapus prestasi "${row.nama_lomba}"?`)) delPrestasiMut.mutate(row.id) }}
                          >
                            <Trash2 size={13} />
                          </Button>
                        </td>
                      )}
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'osim' && (
        <Card>
          <CardHeader>
            <div>Organisasi Siswa Intra Madrasah (OSIM), LDKS &amp; Kegiatan Kesiswaan</div>
            <div className="text-xs font-normal text-[var(--muted)]">Struktur pengurus sekbid OSIM/MPK dan agenda kepemimpinan siswa</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Kategori</th>
                  <th className="px-5 py-3">Jabatan Sekbid / Nama Kegiatan</th>
                  <th className="px-5 py-3">Tanggal</th>
                  <th className="px-5 py-3">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredOsim.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada data pengurus atau kegiatan OSIM tercatat.</td>
                  </tr>
                ) : (
                  filteredOsim.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.jenis === 'pengurus' ? 'info' : 'warning'}>{row.jenis.toUpperCase()}</Badge>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_kegiatan || row.jabatan_sekbid}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">
                          {row.jabatan_sekbid && row.nama_kegiatan ? `${row.jabatan_sekbid} • ` : ''}
                          {row.nama_siswa ? `Siswa: ${row.nama_siswa}` : 'OSIM Madrasah'}
                        </div>
                      </td>
                      <td className="px-5 py-3.5 text-xs font-medium">{row.tanggal}</td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'selesai' || row.status === 'aktif' ? 'success' : 'info'}>{row.status.toUpperCase()}</Badge>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'layanan' && (
        <Card>
          <CardHeader>
            <div>Layanan PIP (Kepdirjen Pendis 60/2025), Beasiswa, UKS &amp; Buku Mutasi</div>
            <div className="text-xs font-normal text-[var(--muted)]">Pendampingan kesejahteraan siswa, kesehatan UKS, dan mutasi masuk/keluar</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Jenis Layanan</th>
                  <th className="px-5 py-3">Nama Siswa</th>
                  <th className="px-5 py-3">Keterangan / Tujuan / Nominal</th>
                  <th className="px-5 py-3">Tanggal &amp; Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredLayanan.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada catatan layanan PIP, Beasiswa, UKS, atau Mutasi.</td>
                  </tr>
                ) : (
                  filteredLayanan.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.jenis_layanan === 'pip' || row.jenis_layanan === 'beasiswa' ? 'success' : row.jenis_layanan === 'uks' ? 'warning' : 'info'}>
                          {labelText(row.jenis_layanan).toUpperCase()}
                        </Badge>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_siswa || `Siswa #${row.id_siswa}`}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">NIS: {row.nis || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-semibold">{row.judul_keterangan}</div>
                        {row.nominal_atau_tujuan && <div className="mt-0.5 text-xs text-[var(--muted)]">{row.nominal_atau_tujuan}</div>}
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div>{row.tanggal}</div>
                        <div className="mt-0.5 font-semibold text-teal-700 dark:text-teal-300">{row.tahap_atau_status || 'Tercatat'}</div>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'proker' && (
        <Card>
          <CardHeader>
            <div>Program Kerja Wakil Kepala Bidang Kesiswaan</div>
            <div className="text-xs font-normal text-[var(--muted)]">Target pembinaan karakter, moderasi beragama, dan disiplin positif</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Siklus</th>
                  <th className="px-5 py-3">Nama Program &amp; Indikator Mutu</th>
                  <th className="px-5 py-3">Realisasi</th>
                  <th className="px-5 py-3">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredProker.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada program kerja kesiswaan terdaftar.</td>
                  </tr>
                ) : (
                  filteredProker.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5"><Badge tone="info">{row.siklus.toUpperCase()}</Badge></td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_program}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{row.indikator_mutu || row.bidang}</div>
                      </td>
                      <td className="px-5 py-3.5 font-bold tabular-nums">{row.realisasi_persen}%</td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'berjalan' ? 'info' : 'warning'}>
                          {row.status.toUpperCase()}
                        </Badge>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      <Dialog open={prestasiOpen} onClose={() => setPrestasiOpen(false)} title="Catat Talenta & Prestasi Siswa (OMI)">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); savePrestasiMut.mutate() }} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Siswa Peserta *</label>
            <select
              required
              value={idSiswaPrestasi}
              onChange={(e) => setIdSiswaPrestasi(e.target.value)}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
            >
              <option value="">-- Pilih Siswa --</option>
              {data.siswa_options.map((sw) => (
                <option key={sw.id_siswa} value={sw.id_siswa}>{sw.nama} ({sw.nis})</option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Ajang Kompetisi</label>
              <select
                value={ajangPrestasi}
                onChange={(e) => setAjangPrestasi(e.target.value as PrestasiItem['ajang'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="OMI_KSM">OMI — Kompetisi Sains Madrasah (KSM)</option>
                <option value="OMI_MYRES">OMI — MYRES Riset</option>
                <option value="OSN">Olimpiade Sains Nasional (OSN)</option>
                <option value="AKSIOMA">AKSIOMA Seni &amp; Olahraga</option>
                <option value="POSPEDA">POSPEDA Pesantren</option>
                <option value="LAINNYA">Kompetisi Lainnya</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Tingkat</label>
              <select
                value={tingkatLomba}
                onChange={(e) => setTingkatLomba(e.target.value as PrestasiItem['tingkat'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="kabupaten">Kabupaten / Kota</option>
                <option value="provinsi">Provinsi</option>
                <option value="nasional">Nasional</option>
                <option value="internasional">Internasional</option>
                <option value="madrasah">Internal Madrasah</option>
              </select>
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Nama Lomba / Bidang *</label>
            <Input required value={namaLomba} onChange={(e) => setNamaLomba(e.target.value)} placeholder="Contoh: KSM Matematika Terintegrasi" />
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Peringkat / Capaian</label>
              <Input value={peringkatLomba} onChange={(e) => setPeringkatLomba(e.target.value)} placeholder="Juara 1 / Medali Emas" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Status</label>
              <select
                value={statusPrestasi}
                onChange={(e) => setStatusPrestasi(e.target.value as PrestasiItem['status'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="juara">Juara</option>
                <option value="pembinaan">Pembinaan Intensif</option>
                <option value="berangkat">Delegasi Berangkat</option>
                <option value="partisipasi">Partisipasi Finalis</option>
              </select>
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setPrestasiOpen(false)}>Batal</Button>
            <Button type="submit" disabled={savePrestasiMut.isPending}>
              {savePrestasiMut.isPending ? 'Menyimpan...' : 'Simpan Prestasi'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={osimOpen} onClose={() => setOsimOpen(false)} title="Catat Data OSIM / Kegiatan Kesiswaan">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveOsimMut.mutate() }} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Kategori</label>
            <select
              value={jenisOsim}
              onChange={(e) => setJenisOsim(e.target.value as 'pengurus' | 'kegiatan')}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
            >
              <option value="kegiatan">Kegiatan / Event OSIM &amp; LDKS</option>
              <option value="pengurus">Struktur Pengurus Sekbid OSIM</option>
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Nama Kegiatan / Program *</label>
            <Input required value={namaKegiatanOsim} onChange={(e) => setNamaKegiatanOsim(e.target.value)} placeholder="Contoh: Latihan Dasar Kepemimpinan Siswa (LDKS)" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Seksi Bidang / Jabatan</label>
            <Input value={jabatanSekbid} onChange={(e) => setJabatanSekbid(e.target.value)} placeholder="Sekbid 1 — Keagamaan & Akhlak Mulia" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setOsimOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveOsimMut.isPending}>
              {saveOsimMut.isPending ? 'Menyimpan...' : 'Simpan Data OSIM'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={layananOpen} onClose={() => setLayananOpen(false)} title="Catat Layanan PIP, Beasiswa, UKS & Mutasi">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveLayananMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Jenis Layanan</label>
              <select
                value={jenisLayanan}
                onChange={(e) => setJenisLayanan(e.target.value as LayananItem['jenis_layanan'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="pip">Program Indonesia Pintar (PIP)</option>
                <option value="beasiswa">Beasiswa Prestasi / Yayasan</option>
                <option value="uks">Layanan Kesehatan UKS</option>
                <option value="mutasi_masuk">Mutasi Siswa Masuk</option>
                <option value="mutasi_keluar">Mutasi Siswa Keluar</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Siswa *</label>
              <select
                required
                value={idSiswaLayanan}
                onChange={(e) => setIdSiswaLayanan(e.target.value)}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="">-- Pilih Siswa --</option>
                {data.siswa_options.map((sw) => (
                  <option key={sw.id_siswa} value={sw.id_siswa}>{sw.nama} ({sw.nis})</option>
                ))}
              </select>
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Judul / Keterangan Layanan *</label>
            <Input required value={judulLayanan} onChange={(e) => setJudulLayanan(e.target.value)} placeholder="Contoh: Pencairan PIP Tahap 1 Tahun 2026" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Nominal Bantuan / Tujuan / Tindak Lanjut</label>
            <Input value={nominalTujuan} onChange={(e) => setNominalTujuan(e.target.value)} placeholder="Rp 1.000.000 / Istirahat UKS" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setLayananOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveLayananMut.isPending}>
              {saveLayananMut.isPending ? 'Menyimpan...' : 'Simpan Layanan'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={prokerOpen} onClose={() => setProkerOpen(false)} title="Tambah Program Kerja Kesiswaan">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveProkerMut.mutate() }} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Nama Program Kerja *</label>
            <Input required value={namaProgram} onChange={(e) => setNamaProgram(e.target.value)} placeholder="Contoh: Pembinaan Kontingen OMI (KSM & MYRES)" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Siklus Pelaksanaan</label>
            <select
              value={siklusProker}
              onChange={(e) => setSiklusProker(e.target.value)}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
            >
              <option value="tahunan">Tahunan</option>
              <option value="semester">Semester</option>
              <option value="bulanan">Bulanan</option>
              <option value="mingguan">Mingguan</option>
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Indikator Mutu</label>
            <Input value={indikatorMutu} onChange={(e) => setIndikatorMutu(e.target.value)} placeholder="Minimal 5 delegasi lolos tingkat Provinsi" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setProkerOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveProkerMut.isPending}>
              {saveProkerMut.isPending ? 'Menyimpan...' : 'Simpan Proker'}
            </Button>
          </div>
        </form>
      </Dialog>
    </div>
  )
}
