import { useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardCheck, Handshake, MessageSquareHeart, Plus, RefreshCw, Search, Trash2, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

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

interface KomiteItem {
  id: number
  jenis: 'pengurus' | 'rapat' | 'aspirasi'
  nama_atau_agenda: string
  jabatan_atau_pengirim: string
  tanggal: string
  uraian: string
  tindak_lanjut: string
  status: 'aktif' | 'diproses' | 'selesai'
}

interface HumasOverview {
  stats: {
    komite_pengurus: number
    komite_rapat: number
    komite_aspirasi: number
    mou_aktif: number
    mou_total: number
    pub_terbit: number
    pub_total: number
    tamu_total: number
    ppid_total: number
  }
  proker_stats: {
    total: number
    selesai: number
    avg_persen: number
  }
  kemitraan_list: KemitraanItem[]
  komite_list: KomiteItem[]
  tamu_ppid_list: TamuPpidItem[]
  can_manage: boolean
}

const labelText = (v: string) => v.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())

export default function HumasPage() {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'kemitraan' | 'tamu' | 'komite'>('kemitraan')
  const [q, setQ] = useState('')
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const [mitraOpen, setMitraOpen] = useState(false)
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

  const [komiteOpen, setKomiteOpen] = useState(false)
  const [jenisKomite, setJenisKomite] = useState<'pengurus' | 'rapat' | 'aspirasi'>('aspirasi')
  const [namaAgenda, setNamaAgenda] = useState('')
  const [jabatanPengirim, setJabatanPengirim] = useState('')
  const [uraianKomite, setUraianKomite] = useState('')

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['humas-overview'],
    queryFn: async () => (await apiFetch<HumasOverview>('/humas/overview')).data,
  })

  const refresh = (text: string) => {
    setMsg({ type: 'ok', text })
    qc.invalidateQueries({ queryKey: ['humas-overview'] })
  }

  const saveMitraMut = useMutation({
    mutationFn: () =>
      apiFetch('/humas/kemitraan/save', {
        method: 'POST',
        body: {
          nama_mitra: namaMitra,
          kategori: kategoriMitra,
          nomor_mou: nomorMou,
          ruang_lingkup: ruangLingkup,
          pic_mitra: picMitra,
          status: 'aktif',
        },
      }),
    onSuccess: (res) => { setMitraOpen(false); setNamaMitra(''); setNomorMou(''); setRuangLingkup(''); refresh(res.message || 'Data kemitraan disimpan.') },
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

  const saveKomiteMut = useMutation({
    mutationFn: () =>
      apiFetch('/humas/komite/save', {
        method: 'POST',
        body: {
          jenis: jenisKomite,
          nama_atau_agenda: namaAgenda,
          jabatan_atau_pengirim: jabatanPengirim,
          uraian: uraianKomite,
          status: 'aktif',
        },
      }),
    onSuccess: (res) => { setKomiteOpen(false); setNamaAgenda(''); setUraianKomite(''); refresh(res.message || 'Data komite/aspirasi disimpan.') },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const qLower = q.trim().toLowerCase()
  const filteredMitra = useMemo(
    () => (data?.kemitraan_list ?? []).filter((r) => !qLower || `${r.nama_mitra} ${r.nomor_mou} ${r.ruang_lingkup}`.toLowerCase().includes(qLower)),
    [data?.kemitraan_list, qLower],
  )
  const filteredTamu = useMemo(
    () => (data?.tamu_ppid_list ?? []).filter((r) => !qLower || `${r.nama_tamu_pemohon} ${r.instansi} ${r.keperluan_informasi}`.toLowerCase().includes(qLower)),
    [data?.tamu_ppid_list, qLower],
  )
  const filteredKomite = useMemo(
    () => (data?.komite_list ?? []).filter((r) => !qLower || `${r.nama_atau_agenda} ${r.jabatan_atau_pengirim} ${r.uraian}`.toLowerCase().includes(qLower)),
    [data?.komite_list, qLower],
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
        <div className="mb-1 font-bold text-rose-600">Gagal memuat data Humas &amp; Kemitraan</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const statCards = [
    {
      label: 'Kemitraan & MoU Aktif',
      value: data.stats.mou_aktif.toLocaleString('id-ID'),
      hint: `Dari ${data.stats.mou_total} instansi mitra terdaftar`,
      icon: Handshake,
      tone: 'text-slate-900 dark:text-white',
    },
    {
      label: 'Buku Tamu & PPID',
      value: (data.stats.tamu_total + data.stats.ppid_total).toLocaleString('id-ID'),
      hint: `${data.stats.tamu_total} kunjungan tamu • ${data.stats.ppid_total} PPID`,
      icon: Users,
      tone: 'text-teal-nos',
    },
    {
      label: 'Komite & Aspirasi Wali',
      value: (data.stats.komite_pengurus + data.stats.komite_rapat + data.stats.komite_aspirasi).toLocaleString('id-ID'),
      hint: `${data.stats.komite_aspirasi} aspirasi • ${data.stats.komite_rapat} rapat komite`,
      icon: MessageSquareHeart,
      tone: 'text-sky-600 dark:text-sky-400',
    },
    {
      label: 'Program Kerja Humas',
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
            <Handshake className="text-teal-nos" size={22} /> Humas &amp; Kemitraan
          </h1>
          <p className="text-sm text-[var(--muted)]">Unit Kerja Wakil Kepala Bidang Humas — Kemitraan MoU, Buku Tamu &amp; PPID (UU 14/2008), serta Komite Madrasah (PMA 16/2020).</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          {data.can_manage && (
            <>
              <Button size="sm" variant="outline" onClick={() => setTamuOpen(true)}>
                <Users size={14} /> Catat Tamu / PPID
              </Button>
              <Button size="sm" variant="outline" onClick={() => setKomiteOpen(true)}>
                <MessageSquareHeart size={14} /> Catat Komite / Aspirasi
              </Button>
              <Button size="sm" onClick={() => setMitraOpen(true)}>
                <Plus size={14} /> Tambah MoU Mitra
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
        <Button size="sm" variant={tab === 'kemitraan' ? 'primary' : 'outline'} onClick={() => setTab('kemitraan')}>
          <Handshake size={14} /> Kemitraan &amp; MoU ({data.kemitraan_list.length})
        </Button>
        <Button size="sm" variant={tab === 'tamu' ? 'primary' : 'outline'} onClick={() => setTab('tamu')}>
          <Users size={14} /> Buku Tamu &amp; PPID ({data.tamu_ppid_list.length})
        </Button>
        <Button size="sm" variant={tab === 'komite' ? 'primary' : 'outline'} onClick={() => setTab('komite')}>
          <MessageSquareHeart size={14} /> Komite &amp; Aspirasi ({data.komite_list.length})
        </Button>
        <div className="relative ml-auto w-full sm:w-64">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
          <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari data humas..." className="pl-8" />
        </div>
      </div>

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
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{labelText(row.kategori)} {row.pic_mitra ? `• PIC: ${row.pic_mitra}` : ''}</div>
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
                          {labelText(row.status).toUpperCase()}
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

      {tab === 'komite' && (
        <Card>
          <CardHeader>
            <div>Komite Madrasah &amp; Kanal Aspirasi Wali Murid (PMA 16/2020)</div>
            <div className="text-xs font-normal text-[var(--muted)]">Struktur pengurus komite, notula rapat pleno, dan tindak lanjut aspirasi masyarakat</div>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr>
                  <th className="px-5 py-3">Kategori &amp; Tanggal</th>
                  <th className="px-5 py-3">Nama / Agenda / Topik Aspirasi</th>
                  <th className="px-5 py-3">Uraian &amp; Tindak Lanjut</th>
                  <th className="px-5 py-3">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredKomite.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-5 py-10 text-center text-[var(--muted)]">Belum ada data komite atau aspirasi tercatat.</td>
                  </tr>
                ) : (
                  filteredKomite.map((row) => (
                    <tr key={row.id}>
                      <td className="px-5 py-3.5 text-xs">
                        <Badge tone={row.jenis === 'aspirasi' ? 'warning' : row.jenis === 'rapat' ? 'info' : 'neutral'}>
                          {row.jenis.toUpperCase()}
                        </Badge>
                        <div className="mt-1 text-[var(--muted)]">{row.tanggal}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="font-bold">{row.nama_atau_agenda}</div>
                        <div className="mt-0.5 text-xs text-[var(--muted)]">{row.jabatan_atau_pengirim || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div>{row.uraian || '-'}</div>
                        {row.tindak_lanjut && <div className="mt-1 font-medium text-teal-700 dark:text-teal-300">TL: {row.tindak_lanjut}</div>}
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge tone={row.status === 'selesai' || row.status === 'aktif' ? 'success' : 'warning'}>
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

      <Dialog open={komiteOpen} onClose={() => setKomiteOpen(false)} title="Catat Data Komite / Aspirasi Wali Murid">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); saveKomiteMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Kategori</label>
              <select
                value={jenisKomite}
                onChange={(e) => setJenisKomite(e.target.value as KomiteItem['jenis'])}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="aspirasi">Aspirasi Wali Murid</option>
                <option value="rapat">Rapat Pleno Komite</option>
                <option value="pengurus">Pengurus Komite</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Pengirim / Jabatan</label>
              <Input value={jabatanPengirim} onChange={(e) => setJabatanPengirim(e.target.value)} placeholder="Wali Siswa Kelas X / Ketua Komite" />
            </div>
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Agenda / Topik Aspirasi / Nama *</label>
            <Input required value={namaAgenda} onChange={(e) => setNamaAgenda(e.target.value)} placeholder="Contoh: Usulan Penambahan Ekstrakurikuler Robotik" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium">Uraian Lengkap</label>
            <Input value={uraianKomite} onChange={(e) => setUraianKomite(e.target.value)} placeholder="Rincian aspirasi atau hasil musyawarah komite" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setKomiteOpen(false)}>Batal</Button>
            <Button type="submit" disabled={saveKomiteMut.isPending}>
              {saveKomiteMut.isPending ? 'Menyimpan...' : 'Simpan Data'}
            </Button>
          </div>
        </form>
      </Dialog>
    </div>
  )
}
