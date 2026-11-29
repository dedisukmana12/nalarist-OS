import { useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, Handshake, Plus, RefreshCw, Search, Trash2, Users, Wrench } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

interface InventarisItem {
  id: number
  kode_barang: string
  nama_barang: string
  kategori: string
  lokasi_ruang: string
  jumlah: number
  satuan: string
  tahun_perolehan: number
  sumber_dana: string
  nilai_perolehan: number
  kondisi: 'baik' | 'rusak_ringan' | 'rusak_berat'
  keterangan: string
}

interface PemeliharaanItem {
  id: number
  jenis: 'perbaikan' | 'perawatan_berkala' | 'inspeksi_7k'
  tanggal_lapor: string
  pelapor: string
  uraian: string
  biaya: number
  status: 'dilaporkan' | 'diproses' | 'selesai'
  kode_barang: string | null
  nama_barang: string | null
  lokasi_ruang: string | null
}

interface KemitraanItem {
  id: number
  nama_mitra: string
  kategori: string
  nomor_mou: string
  ruang_lingkup: string
  tanggal_mulai: string
  tanggal_berakhir: string | null
  pic_mitra: string
  status: 'aktif' | 'segera_berakhir' | 'selesai'
}

interface TamuPpidItem {
  id: number
  jenis: 'buku_tamu' | 'ppid'
  tanggal: string
  nama_tamu_pemohon: string
  instansi: string
  keperluan_informasi: string
  penerima_petugas: string
  status: 'tercatat' | 'diproses' | 'selesai'
}

interface SarprasHumasOverview {
  sarpras_stats: {
    inv_total: number
    inv_baik: number
    inv_ringan: number
    inv_berat: number
    inv_nilai: number
    maint_total: number
    maint_selesai: number
    pinjam_aktif: number
  }
  humas_stats: {
    mou_aktif: number
    mou_total: number
    pub_terbit: number
    tamu_total: number
    ppid_total: number
  }
  inventaris_list: InventarisItem[]
  pemeliharaan_list: PemeliharaanItem[]
  kemitraan_list: KemitraanItem[]
  tamu_ppid_list: TamuPpidItem[]
  can_manage: boolean
}

const kondisiTone: Record<InventarisItem['kondisi'], 'success' | 'warning' | 'danger'> = {
  baik: 'success',
  rusak_ringan: 'warning',
  rusak_berat: 'danger',
}

const labelKategori = (v: string) => v.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())

export default function SarprasHumasPage() {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'inventaris' | 'pemeliharaan' | 'kemitraan' | 'tamu'>('inventaris')
  const [q, setQ] = useState('')
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const [invOpen, setInvOpen] = useState(false)
  const [invId, setInvId] = useState(0)
  const [kodeBarang, setKodeBarang] = useState('')
  const [namaBarang, setNamaBarang] = useState('')
  const [kategoriInv, setKategoriInv] = useState('elektronik_it')
  const [lokasiRuang, setLokasiRuang] = useState('Ruang Guru')
  const [jumlahInv, setJumlahInv] = useState('1')
  const [satuanInv, setSatuanInv] = useState('Unit')
  const [nilaiInv, setNilaiInv] = useState('0')
  const [kondisiInv, setKondisiInv] = useState<'baik' | 'rusak_ringan' | 'rusak_berat'>('baik')

  const [maintOpen, setMaintOpen] = useState(false)
  const [jenisMaint, setJenisMaint] = useState<'perbaikan' | 'perawatan_berkala' | 'inspeksi_7k'>('perbaikan')
  const [pelaporMaint, setPelaporMaint] = useState('')
  const [uraianMaint, setUraianMaint] = useState('')
  const [biayaMaint, setBiayaMaint] = useState('0')

  const [mitraOpen, setMitraOpen] = useState(false)
  const [mitraId, setMitraId] = useState(0)
  const [namaMitra, setNamaMitra] = useState('')
  const [kategoriMitra, setKategoriMitra] = useState('kemenag_pemerintah')
  const [nomorMou, setNomorMou] = useState('')
  const [ruangLingkup, setRuangLingkup] = useState('')
  const [picMitra, setPicMitra] = useState('')

  const [tamuOpen, setTamuOpen] = useState(false)
  const [jenisTamu, setJenisTamu] = useState<'buku_tamu' | 'ppid'>('buku_tamu')
  const [namaTamu, setNamaTamu] = useState('')
  const [instansiTamu, setInstansiTamu] = useState('')
  const [keperluanTamu, setKeperluanTamu] = useState('')

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['sarpras-humas-overview'],
    queryFn: async () => (await apiFetch<SarprasHumasOverview>('/sarpras/overview')).data,
  })

  const refresh = (text: string) => {
    setMsg({ type: 'ok', text })
    qc.invalidateQueries({ queryKey: ['sarpras-humas-overview'] })
  }

  const saveInvMut = useMutation({
    mutationFn: () =>
      apiFetch('/sarpras/inventaris/save', {
        method: 'POST',
        body: {
          id: invId,
          kode_barang: kodeBarang || undefined,
          nama_barang: namaBarang,
          kategori: kategoriInv,
          lokasi_ruang: lokasiRuang,
          jumlah: Number(jumlahInv) || 1,
          satuan: satuanInv || 'Unit',
          nilai_perolehan: Number(nilaiInv) || 0,
          kondisi: kondisiInv,
        },
      }),
    onSuccess: (res) => { setInvOpen(false); refresh(res.message || 'Inventaris disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const delInvMut = useMutation({
    mutationFn: (id: number) => apiFetch('/sarpras/inventaris/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => refresh(res.message || 'Inventaris dihapus.'),
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveMaintMut = useMutation({
    mutationFn: () =>
      apiFetch('/sarpras/pemeliharaan/save', {
        method: 'POST',
        body: {
          jenis: jenisMaint,
          pelapor: pelaporMaint,
          uraian: uraianMaint,
          biaya: Number(biayaMaint) || 0,
          status: 'dilaporkan',
        },
      }),
    onSuccess: (res) => { setMaintOpen(false); setUraianMaint(''); refresh(res.message || 'Tiket pemeliharaan dicatat.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveMitraMut = useMutation({
    mutationFn: () =>
      apiFetch('/humas/kemitraan/save', {
        method: 'POST',
        body: {
          id: mitraId,
          nama_mitra: namaMitra,
          kategori: kategoriMitra,
          nomor_mou: nomorMou,
          ruang_lingkup: ruangLingkup,
          pic_mitra: picMitra,
          status: 'aktif',
        },
      }),
    onSuccess: (res) => { setMitraOpen(false); refresh(res.message || 'Data kemitraan disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const delMitraMut = useMutation({
    mutationFn: (id: number) => apiFetch('/humas/kemitraan/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => refresh(res.message || 'Data kemitraan dihapus.'),
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const saveTamuMut = useMutation({
    mutationFn: () =>
      apiFetch('/humas/tamu/save', {
        method: 'POST',
        body: {
          jenis: jenisTamu,
          nama_tamu_pemohon: namaTamu,
          instansi: instansiTamu,
          keperluan_informasi: keperluanTamu,
        },
      }),
    onSuccess: (res) => { setTamuOpen(false); setNamaTamu(''); setKeperluanTamu(''); refresh(res.message || 'Buku tamu / PPID disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const qLower = q.trim().toLowerCase()
  const filteredInv = useMemo(
    () => (data?.inventaris_list ?? []).filter((r) => !qLower || `${r.kode_barang} ${r.nama_barang} ${r.lokasi_ruang} ${r.kategori}`.toLowerCase().includes(qLower)),
    [data?.inventaris_list, qLower],
  )
  const filteredMaint = useMemo(
    () => (data?.pemeliharaan_list ?? []).filter((r) => !qLower || `${r.uraian} ${r.pelapor} ${r.nama_barang ?? ''}`.toLowerCase().includes(qLower)),
    [data?.pemeliharaan_list, qLower],
  )
  const filteredMitra = useMemo(
    () => (data?.kemitraan_list ?? []).filter((r) => !qLower || `${r.nama_mitra} ${r.nomor_mou} ${r.ruang_lingkup}`.toLowerCase().includes(qLower)),
    [data?.kemitraan_list, qLower],
  )
  const filteredTamu = useMemo(
    () => (data?.tamu_ppid_list ?? []).filter((r) => !qLower || `${r.nama_tamu_pemohon} ${r.instansi} ${r.keperluan_informasi}`.toLowerCase().includes(qLower)),
    [data?.tamu_ppid_list, qLower],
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
        <div className="mb-1 font-bold text-rose-600">Gagal memuat data Sarpras &amp; Humas</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const statCards = [
    {
      label: 'Total Aset Inventaris',
      value: data.sarpras_stats.inv_total.toLocaleString('id-ID'),
      hint: `${data.sarpras_stats.inv_baik} kondisi baik • ${formatRupiah(data.sarpras_stats.inv_nilai)}`,
      icon: Building2,
      tone: 'text-slate-900 dark:text-white',
    },
    {
      label: 'Pemeliharaan & 7K',
      value: data.sarpras_stats.maint_total.toLocaleString('id-ID'),
      hint: `${data.sarpras_stats.maint_selesai} tiket selesai ditangani`,
      icon: Wrench,
      tone: 'text-teal-nos',
    },
    {
      label: 'Kemitraan & MoU Aktif',
      value: data.humas_stats.mou_aktif.toLocaleString('id-ID'),
      hint: `Dari ${data.humas_stats.mou_total} instansi mitra terdaftar`,
      icon: Handshake,
      tone: 'text-sky-600 dark:text-sky-400',
    },
    {
      label: 'Buku Tamu & PPID',
      value: (data.humas_stats.tamu_total + data.humas_stats.ppid_total).toLocaleString('id-ID'),
      hint: `${data.humas_stats.tamu_total} tamu • ${data.humas_stats.ppid_total} permohonan PPID`,
      icon: Users,
      tone: 'text-amber-600 dark:text-amber-400',
    },
  ]

  const openNewInv = () => {
    setInvId(0)
    setKodeBarang('')
    setNamaBarang('')
    setKategoriInv('elektronik_it')
    setLokasiRuang('Ruang Guru')
    setJumlahInv('1')
    setSatuanInv('Unit')
    setNilaiInv('0')
    setKondisiInv('baik')
    setInvOpen(true)
  }

  const openEditInv = (item: InventarisItem) => {
    setInvId(item.id)
    setKodeBarang(item.kode_barang)
    setNamaBarang(item.nama_barang)
    setKategoriInv(item.kategori)
    setLokasiRuang(item.lokasi_ruang)
    setJumlahInv(String(item.jumlah))
    setSatuanInv(item.satuan)
    setNilaiInv(String(item.nilai_perolehan))
    setKondisiInv(item.kondisi)
    setInvOpen(true)
  }

  const openNewMitra = () => {
    setMitraId(0)
    setNamaMitra('')
    setKategoriMitra('kemenag_pemerintah')
    setNomorMou('')
    setRuangLingkup('')
    setPicMitra('')
    setMitraOpen(true)
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Building2 className="text-teal-nos" size={22} /> Sarpras &amp; Humas Kemitraan
          </h1>
          <p className="text-sm text-[var(--muted)]">Inventaris aset KIR/BMN, pemeliharaan 7K, kemitraan MoU, serta layanan tamu &amp; PPID.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {data.can_manage && (
            <>
              <Button size="sm" variant="outline" onClick={() => setMaintOpen(true)}>
                <Wrench size={14} /> Tiket Pemeliharaan
              </Button>
              <Button size="sm" variant="outline" onClick={openNewMitra}>
                <Handshake size={14} /> Tambah MoU Mitra
              </Button>
              <Button size="sm" variant="outline" onClick={() => setTamuOpen(true)}>
                <Users size={14} /> Catat Tamu / PPID
              </Button>
              <Button size="sm" onClick={openNewInv}>
                <Plus size={14} /> Tambah Inventaris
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
        <Button size="sm" variant={tab === 'inventaris' ? 'primary' : 'outline'} onClick={() => setTab('inventaris')}>
          <Building2 size={14} /> Inventaris KIR ({data.inventaris_list.length})
        </Button>
        <Button size="sm" variant={tab === 'pemeliharaan' ? 'primary' : 'outline'} onClick={() => setTab('pemeliharaan')}>
          <Wrench size={14} /> Pemeliharaan &amp; 7K ({data.pemeliharaan_list.length})
        </Button>
        <Button size="sm" variant={tab === 'kemitraan' ? 'primary' : 'outline'} onClick={() => setTab('kemitraan')}>
          <Handshake size={14} /> Kemitraan &amp; MoU ({data.kemitraan_list.length})
        </Button>
        <Button size="sm" variant={tab === 'tamu' ? 'primary' : 'outline'} onClick={() => setTab('tamu')}>
          <Users size={14} /> Buku Tamu &amp; PPID ({data.tamu_ppid_list.length})
        </Button>
        <div className="relative ml-auto w-full sm:w-64">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
          <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari di tab aktif..." className="pl-8" />
        </div>
      </div>

      {tab === 'inventaris' && (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <div>Buku Induk Barang Inventaris &amp; Ruang (KIR)</div>
              <div className="text-xs font-normal text-[var(--muted)]">Penatausahaan aset fasilitas madrasah sesuai Permendikbudristek 22/2023</div>
            </div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Kode</th>
                  <th className="px-5 py-3">Nama Barang &amp; Kategori</th>
                  <th className="px-5 py-3">Lokasi Ruang</th>
                  <th className="px-5 py-3">Jumlah</th>
                  <th className="px-5 py-3">Nilai Perolehan</th>
                  <th className="px-5 py-3">Kondisi</th>
                  {data.can_manage && <th className="px-5 py-3 text-right">Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {filteredInv.length === 0 ? (
                  <tr>
                    <td colSpan={7} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada data inventaris aset yang sesuai.</td>
                  </tr>
                ) : (
                  filteredInv.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5 font-mono text-xs font-semibold text-teal-700 dark:text-teal-300">{row.kode_barang}</td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_barang}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{labelKategori(row.kategori)} • {row.sumber_dana} ({row.tahun_perolehan})</div>
                      </td>
                      <td className="px-5 py-3.5 font-medium">{row.lokasi_ruang}</td>
                      <td className="px-5 py-3.5 font-bold tabular-nums">{row.jumlah} {row.satuan}</td>
                      <td className="px-5 py-3.5 tabular-nums">{formatRupiah(Number(row.nilai_perolehan || 0))}</td>
                      <td className="px-5 py-3.5">
                        <Badge tone={kondisiTone[row.kondisi] || 'neutral'}>{labelKategori(row.kondisi).toUpperCase()}</Badge>
                      </td>
                      {data.can_manage && (
                        <td className="px-5 py-3.5 text-right whitespace-nowrap">
                          <div className="inline-flex items-center gap-1.5">
                            <Button size="sm" variant="outline" onClick={() => openEditInv(row)}>Edit</Button>
                            <Button
                              size="sm"
                              variant="danger"
                              onClick={() => { if (window.confirm(`Hapus inventaris "${row.nama_barang}"?`)) delInvMut.mutate(row.id) }}
                            >
                              <Trash2 size={13} />
                            </Button>
                          </div>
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

      {tab === 'pemeliharaan' && (
        <Card>
          <CardHeader>
            <div>Tiket Pemeliharaan, Perbaikan &amp; Inspeksi 7K</div>
            <div className="text-xs font-normal text-[var(--muted)]">Pemantauan perawatan fasilitas berkala dan laporan kerusakan ruangan</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Tanggal &amp; Jenis</th>
                  <th className="px-5 py-3">Uraian Pemeliharaan</th>
                  <th className="px-5 py-3">Pelapor</th>
                  <th className="px-5 py-3">Biaya</th>
                  <th className="px-5 py-3">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredMaint.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada tiket pemeliharaan tercatat.</td>
                  </tr>
                ) : (
                  filteredMaint.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5 text-xs">
                        <div className="font-semibold">{row.tanggal_lapor}</div>
                        <div className="mt-0.5 text-[var(--muted)]">{labelKategori(row.jenis)}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.uraian}</div>
                        {row.nama_barang && <div className="mt-0.5 text-xs text-[var(--muted)]">Aset: {row.nama_barang} ({row.lokasi_ruang})</div>}
                      </td>
                      <td className="px-5 py-3.5 text-xs font-medium">{row.pelapor || 'Tim Sarpras'}</td>
                      <td className="px-5 py-3.5 tabular-nums">{formatRupiah(Number(row.biaya || 0))}</td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'diproses' ? 'info' : 'warning'}>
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

      {tab === 'kemitraan' && (
        <Card>
          <CardHeader>
            <div>Register Kemitraan, MoU &amp; Stakeholder Humas</div>
            <div className="text-xs font-normal text-[var(--muted)]">Kerja sama instansi pemerintah, Puskesmas, Perguruan Tinggi, Pesantren, dan DUDI</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Instansi Mitra</th>
                  <th className="px-5 py-3">Nomor MoU &amp; Ruang Lingkup</th>
                  <th className="px-5 py-3">Masa Berlaku</th>
                  <th className="px-5 py-3">Status</th>
                  {data.can_manage && <th className="px-5 py-3 text-right">Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {filteredMitra.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada data kemitraan/MoU yang tercatat.</td>
                  </tr>
                ) : (
                  filteredMitra.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_mitra}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{labelKategori(row.kategori)} {row.pic_mitra ? `• PIC: ${row.pic_mitra}` : ''}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-mono text-xs font-semibold text-teal-700 dark:text-teal-300">{row.nomor_mou || '-'}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{row.ruang_lingkup || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div>Mulai: {row.tanggal_mulai}</div>
                        <div className="mt-0.5 text-[var(--muted)]">Berakhir: {row.tanggal_berakhir || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'aktif' ? 'success' : row.status === 'segera_berakhir' ? 'warning' : 'neutral'}>
                          {labelKategori(row.status).toUpperCase()}
                        </Badge>
                      </td>
                      {data.can_manage && (
                        <td className="px-5 py-3.5 text-right">
                          <Button
                            size="sm"
                            variant="danger"
                            onClick={() => { if (window.confirm(`Hapus mitra "${row.nama_mitra}"?`)) delMitraMut.mutate(row.id) }}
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

      {tab === 'tamu' && (
        <Card>
          <CardHeader>
            <div>Buku Tamu Digital &amp; Layanan Informasi Publik (PPID)</div>
            <div className="text-xs font-normal text-[var(--muted)]">Keterbukaan informasi publik sesuai UU 14/2008 &amp; pelayanan tamu madrasah</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Tanggal &amp; Jenis</th>
                  <th className="px-5 py-3">Nama Tamu / Pemohon</th>
                  <th className="px-5 py-3">Keperluan / Permohonan Informasi</th>
                  <th className="px-5 py-3">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredTamu.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada catatan kunjungan tamu atau permohonan PPID.</td>
                  </tr>
                ) : (
                  filteredTamu.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5 text-xs">
                        <div className="font-semibold">{row.tanggal}</div>
                        <Badge tone={row.jenis === 'ppid' ? 'info' : 'neutral'} className="mt-1">
                          {row.jenis === 'ppid' ? 'PPID' : 'BUKU TAMU'}
                        </Badge>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_tamu_pemohon}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{row.instansi || 'Umum'}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-medium">{row.keperluan_informasi}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">Penerima: {row.penerima_petugas}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status.toUpperCase()}</Badge>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      <Dialog open={invOpen} onClose={() => setInvOpen(false)} title={invId > 0 ? 'Edit Aset Inventaris' : 'Tambah Aset Inventaris'}>
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveInvMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Nama Barang *</label>
              <Input required value={namaBarang} onChange={(e) => setNamaBarang(e.target.value)} placeholder="Contoh: Proyektor Epson EB-X500" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Kode Barang (Opsional)</label>
              <Input value={kodeBarang} onChange={(e) => setKodeBarang(e.target.value)} placeholder="Otomatis jika kosong" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Kategori</label>
              <select
                value={kategoriInv}
                onChange={(e) => setKategoriInv(e.target.value)}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="elektronik_it">Elektronik &amp; IT</option>
                <option value="mebel">Mebel &amp; Perabot</option>
                <option value="ruang_bangunan">Ruang &amp; Bangunan</option>
                <option value="lab_peraga">Alat Lab &amp; Peraga</option>
                <option value="habis_pakai">Barang Habis Pakai</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Lokasi Ruang</label>
              <Input value={lokasiRuang} onChange={(e) => setLokasiRuang(e.target.value)} placeholder="Lab Komputer 1" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
              <label className="mb-1 block text-xs font-medium">Jumlah</label>
              <Input type="number" min={1} value={jumlahInv} onChange={(e) => setJumlahInv(e.target.value)} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Nilai Perolehan (Rp)</label>
              <Input type="number" min={0} value={nilaiInv} onChange={(e) => setNilaiInv(e.target.value)} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Kondisi</label>
              <select
                value={kondisiInv}
                onChange={(e) => setKondisiInv(e.target.value as InventarisItem['kondisi'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="baik">Baik</option>
                <option value="rusak_ringan">Rusak Ringan</option>
                <option value="rusak_berat">Rusak Berat</option>
              </select>
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setInvOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveInvMut.isPending}>
              {saveInvMut.isPending ? 'Menyimpan...' : 'Simpan Inventaris'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={maintOpen} onClose={() => setMaintOpen(false)} title="Catat Tiket Pemeliharaan & 7K">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveMaintMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Jenis Pemeliharaan</label>
              <select
                value={jenisMaint}
                onChange={(e) => setJenisMaint(e.target.value as PemeliharaanItem['jenis'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="perbaikan">Perbaikan Kerusakan</option>
                <option value="perawatan_berkala">Perawatan Berkala</option>
                <option value="inspeksi_7k">Inspeksi Kebersihan 7K</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Pelapor</label>
              <Input value={pelaporMaint} onChange={(e) => setPelaporMaint(e.target.value)} placeholder="Nama guru / petugas" />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Uraian Kerusakan / Tindakan *</label>
            <Input required value={uraianMaint} onChange={(e) => setUraianMaint(e.target.value)} placeholder="Contoh: Servis AC Ruang Lab Komputer" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Estimasi Biaya (Rp)</label>
            <Input type="number" min={0} value={biayaMaint} onChange={(e) => setBiayaMaint(e.target.value)} />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setMaintOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveMaintMut.isPending}>
              {saveMaintMut.isPending ? 'Menyimpan...' : 'Simpan Tiket'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={mitraOpen} onClose={() => setMitraOpen(false)} title="Tambah Kemitraan / MoU Humas">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveMitraMut.mutate() }} className="space-y-3">
          <div>
            <label className="mb-1 block text-xs font-medium">Nama Instansi Mitra *</label>
            <Input required value={namaMitra} onChange={(e) => setNamaMitra(e.target.value)} placeholder="Contoh: Puskesmas Kecamatan / PT Telkom" />
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Kategori Mitra</label>
              <select
                value={kategoriMitra}
                onChange={(e) => setKategoriMitra(e.target.value)}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="kemenag_pemerintah">Kemenag &amp; Pemerintah</option>
                <option value="kesehatan">Kesehatan / Puskesmas</option>
                <option value="perguruan_tinggi">Perguruan Tinggi</option>
                <option value="pesantren">Pondok Pesantren</option>
                <option value="dudi">Dunia Usaha &amp; Industri (DUDI)</option>
                <option value="lembaga_sosial">Lembaga Sosial / BAZNAS</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Nomor MoU</label>
              <Input value={nomorMou} onChange={(e) => setNomorMou(e.target.value)} placeholder="MOU/2026/001" />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Ruang Lingkup Kerja Sama</label>
            <Input value={ruangLingkup} onChange={(e) => setRuangLingkup(e.target.value)} placeholder="Contoh: Pembinaan UKS & Pemeriksaan Kesehatan Berkala" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">PIC / Kontak Mitra</label>
            <Input value={picMitra} onChange={(e) => setPicMitra(e.target.value)} placeholder="Nama penanggung jawab" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setMitraOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveMitraMut.isPending}>
              {saveMitraMut.isPending ? 'Menyimpan...' : 'Simpan MoU Mitra'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={tamuOpen} onClose={() => setTamuOpen(false)} title="Catat Kunjungan Tamu / Permohonan PPID">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveTamuMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Jenis Layanan</label>
              <select
                value={jenisTamu}
                onChange={(e) => setJenisTamu(e.target.value as 'buku_tamu' | 'ppid')}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="buku_tamu">Buku Tamu Kunjungan</option>
                <option value="ppid">Permohonan Informasi PPID</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Asal Instansi / Lembaga</label>
              <Input value={instansiTamu} onChange={(e) => setInstansiTamu(e.target.value)} placeholder="Wali Murid / Kemenag / Umum" />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Nama Tamu / Pemohon *</label>
            <Input required value={namaTamu} onChange={(e) => setNamaTamu(e.target.value)} placeholder="Nama lengkap" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Keperluan / Rincian Informasi *</label>
            <Input required value={keperluanTamu} onChange={(e) => setKeperluanTamu(e.target.value)} placeholder="Keperluan kunjungan atau informasi yang diminta" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setTamuOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveTamuMut.isPending}>
              {saveTamuMut.isPending ? 'Menyimpan...' : 'Simpan Catatan'}
            </Button>
          </div>
        </form>
      </Dialog>
    </div>
  )
}
