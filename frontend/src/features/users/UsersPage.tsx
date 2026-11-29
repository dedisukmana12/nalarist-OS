import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { KeyRound, Plus, Power, RefreshCw, Search, ShieldCheck, Trash2, UserCheck, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'

interface GroupItem {
  id: number
  name: string
  description: string
}

interface UserRow {
  id: number
  username: string
  email: string
  nama: string
  first_name: string
  last_name: string
  phone: string
  company: string
  active: number
  created_on: string | null
  last_login: string | null
  roles: GroupItem[]
}

interface UsersOverview {
  stats: {
    total_users: number
    active_users: number
    inactive_users: number
    by_role: {
      admin: number
      guru_staff: number
      siswa: number
      orangtua: number
    }
  }
  groups: GroupItem[]
  items: UserRow[]
}

const roleTone = (name: string): 'danger' | 'info' | 'success' | 'warning' | 'neutral' => {
  if (name === 'admin') return 'danger'
  if (name === 'guru' || name === 'kesiswaan' || name === 'bk' || name === 'bendahara') return 'info'
  if (name === 'siswa') return 'success'
  if (name === 'orangtua') return 'warning'
  return 'neutral'
}

export default function UsersPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [roleFilter, setRoleFilter] = useState<string>('')
  const [statusFilter, setStatusFilter] = useState<string>('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null)

  const [createOpen, setCreateOpen] = useState(false)
  const [username, setUsername] = useState('')
  const [firstName, setFirstName] = useState('')
  const [email, setEmail] = useState('')
  const [phone, setPhone] = useState('')
  const [groupId, setGroupId] = useState('2')
  const [password, setPassword] = useState('')

  const [pwdUser, setPwdUser] = useState<UserRow | null>(null)
  const [newPassword, setNewPassword] = useState('')

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['users-overview', page, roleFilter, statusFilter, search],
    queryFn: async () => {
      const qs = new URLSearchParams({
        page: String(page),
        per_page: '20',
        role: roleFilter,
        status: statusFilter,
        search,
      })
      return apiFetch<UsersOverview>(`/users/overview?${qs.toString()}`)
    },
  })

  const payload = data?.data
  const meta = data?.meta

  const refresh = (text: string) => {
    setMsg({ type: 'ok', text })
    qc.invalidateQueries({ queryKey: ['users-overview'] })
  }

  const createMut = useMutation({
    mutationFn: () =>
      apiFetch('/users/create', {
        method: 'POST',
        body: {
          username,
          first_name: firstName,
          email: email || undefined,
          phone,
          group_id: Number(groupId),
          password,
        },
      }),
    onSuccess: (res) => {
      setCreateOpen(false)
      setUsername('')
      setFirstName('')
      setEmail('')
      setPhone('')
      setPassword('')
      refresh(res.message || 'Akun pengguna berhasil dibuat.')
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const toggleActiveMut = useMutation({
    mutationFn: (v: { id: number; active: number }) =>
      apiFetch('/users/toggle-active', { method: 'POST', body: v }),
    onSuccess: (res) => refresh(res.message || 'Status akun diperbarui.'),
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const resetPwdMut = useMutation({
    mutationFn: () =>
      apiFetch('/users/reset-password', {
        method: 'POST',
        body: { id: pwdUser?.id, new_password: newPassword },
      }),
    onSuccess: (res) => {
      setPwdUser(null)
      setNewPassword('')
      refresh(res.message || 'Password pengguna berhasil direset.')
    },
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

  const deleteMut = useMutation({
    mutationFn: (id: number) => apiFetch('/users/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => refresh(res.message || 'Akun pengguna dihapus.'),
    onError: (err: Error) => setMsg({ type: 'err', text: err.message }),
  })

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

  if (isError || !payload) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-rose-600">Gagal memuat Manajemen Akun User</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error)?.message || 'Terjadi kesalahan pada server.'}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const statCards = [
    {
      label: 'Total Akun Terdaftar',
      value: payload.stats.total_users.toLocaleString('id-ID'),
      hint: `${payload.stats.active_users} aktif • ${payload.stats.inactive_users} nonaktif`,
      icon: Users,
      tone: 'text-slate-900 dark:text-white',
    },
    {
      label: 'Admin & Pendidik/Staf',
      value: (payload.stats.by_role.admin + payload.stats.by_role.guru_staff).toLocaleString('id-ID'),
      hint: `${payload.stats.by_role.admin} admin • ${payload.stats.by_role.guru_staff} guru/staf`,
      icon: ShieldCheck,
      tone: 'text-teal-nos',
    },
    {
      label: 'Akun Peserta Didik',
      value: payload.stats.by_role.siswa.toLocaleString('id-ID'),
      hint: 'Akses ujian CBT & Portal Siswa',
      icon: UserCheck,
      tone: 'text-sky-600 dark:text-sky-400',
    },
    {
      label: 'Akun Orang Tua / Wali',
      value: payload.stats.by_role.orangtua.toLocaleString('id-ID'),
      hint: 'Akses Portal Wali Murid & Izin',
      icon: KeyRound,
      tone: 'text-amber-600 dark:text-amber-400',
    },
  ]

  const roleTabs = [
    { key: '', label: 'Semua Role' },
    { key: 'admin', label: 'Administrator' },
    { key: 'guru_staff', label: 'Guru & Staf' },
    { key: 'siswa', label: 'Siswa' },
    { key: 'orangtua', label: 'Orang Tua' },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Users className="text-teal-nos" size={22} /> Manajemen Akun User &amp; Hak Akses
          </h1>
          <p className="text-sm text-[var(--muted)]">Kelola akun Administrator, Guru, Kesiswaan, BK, Bendahara, Siswa, dan Orang Tua beserta aktivasi &amp; reset kredensial.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus size={14} /> Buat Akun Baru
          </Button>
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
        {roleTabs.map((t) => (
          <Button
            key={t.key}
            size="sm"
            variant={roleFilter === t.key ? 'primary' : 'outline'}
            onClick={() => { setRoleFilter(t.key); setPage(1) }}
          >
            {t.label}
          </Button>
        ))}
      </div>

      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div>Daftar Akun Pengguna Sistem</div>
            <div className="text-xs font-normal text-[var(--muted)]">Menampilkan {payload.items.length} dari {meta?.total ?? payload.items.length} akun</div>
          </div>
          <div className="flex flex-wrap items-center gap-2 font-normal">
            <div className="relative">
              <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
              <Input
                value={search}
                onChange={(e) => { setSearch(e.target.value); setPage(1) }}
                placeholder="Cari username, nama, email..."
                className="pl-8 w-60"
              />
            </div>
            <select
              value={statusFilter}
              onChange={(e) => { setStatusFilter(e.target.value); setPage(1) }}
              className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
            >
              <option value="">Semua Status</option>
              <option value="active">Aktif</option>
              <option value="inactive">Nonaktif</option>
            </select>
          </div>
        </CardHeader>

        <div className="overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead>
              <tr>
                <th className="px-5 py-3">Nama &amp; Username</th>
                <th className="px-5 py-3">Email &amp; Kontak</th>
                <th className="px-5 py-3">Role / Hak Akses</th>
                <th className="px-5 py-3">Login Terakhir</th>
                <th className="px-5 py-3">Status</th>
                <th className="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {payload.items.length === 0 ? (
                <tr>
                  <td colSpan={6} className="px-5 py-10 text-center text-[var(--muted)]">Tidak ada akun pengguna yang sesuai filter.</td>
                </tr>
              ) : (
                payload.items.map((u) => {
                  const isSelf = u.id === boot.user.id
                  return (
                    <tr key={u.id}>
                      <td className="px-5 py-3.5">
                        <div className="font-bold flex items-center gap-1.5">
                          <span>{u.nama}</span>
                          {isSelf && <Badge tone="info">ANDA</Badge>}
                        </div>
                        <div className="mt-0.5 font-mono text-xs text-teal-700 dark:text-teal-300">@{u.username}</div>
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div className="font-medium">{u.email || '-'}</div>
                        <div className="mt-0.5 text-[var(--muted)]">{u.phone || u.company || '-'}</div>
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="flex flex-wrap gap-1">
                          {u.roles.length === 0 ? (
                            <Badge tone="neutral">USER</Badge>
                          ) : (
                            u.roles.map((r) => (
                              <Badge key={r.id} tone={roleTone(r.name)}>
                                {r.name.toUpperCase()}
                              </Badge>
                            ))
                          )}
                        </div>
                      </td>
                      <td className="px-5 py-3.5 text-xs">
                        <div>{u.last_login || 'Belum pernah login'}</div>
                        {u.created_on && <div className="mt-0.5 text-[var(--muted)]">Dibuat: {u.created_on}</div>}
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge tone={u.active === 1 ? 'success' : 'danger'}>
                          {u.active === 1 ? 'AKTIF' : 'NONAKTIF'}
                        </Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right whitespace-nowrap">
                        <div className="inline-flex items-center gap-1.5">
                          <Button
                            size="sm"
                            variant="outline"
                            onClick={() => { setPwdUser(u); setNewPassword('') }}
                            title="Reset Password"
                          >
                            <KeyRound size={13} /> Password
                          </Button>
                          {!isSelf && (
                            <>
                              <Button
                                size="sm"
                                variant="outline"
                                onClick={() => toggleActiveMut.mutate({ id: u.id, active: u.active === 1 ? 0 : 1 })}
                                title={u.active === 1 ? 'Nonaktifkan Akun' : 'Aktifkan Akun'}
                              >
                                <Power size={13} /> {u.active === 1 ? 'Nonaktifkan' : 'Aktifkan'}
                              </Button>
                              <Button
                                size="sm"
                                variant="danger"
                                onClick={() => {
                                  if (window.confirm(`Hapus akun "@${u.username}" (${u.nama})?`)) {
                                    deleteMut.mutate(u.id)
                                  }
                                }}
                                title="Hapus Akun"
                              >
                                <Trash2 size={13} />
                              </Button>
                            </>
                          )}
                        </div>
                      </td>
                    </tr>
                  )
                })
              )}
            </tbody>
          </table>
        </div>

        {meta && (meta.total_pages ?? 1) > 1 && (
          <div className="flex items-center justify-between border-t border-[var(--border)] px-5 py-3.5 text-xs text-[var(--muted)]">
            <span>Halaman {meta.page} dari {meta.total_pages ?? 1} ({meta.total} akun)</span>
            <div className="flex gap-2">
              <Button variant="outline" size="sm" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>Sebelumnya</Button>
              <Button variant="outline" size="sm" disabled={page >= (meta.total_pages ?? 1)} onClick={() => setPage((p) => p + 1)}>Berikutnya</Button>
            </div>
          </div>
        )}
      </Card>

      <Dialog open={createOpen} onClose={() => setCreateOpen(false)} title="Buat Akun Pengguna Baru">
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); createMut.mutate() }} className="space-y-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Username Login *</label>
              <Input required value={username} onChange={(e) => setUsername(e.target.value)} placeholder="Contoh: guru_matematika" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Nama Lengkap *</label>
              <Input required value={firstName} onChange={(e) => setFirstName(e.target.value)} placeholder="Nama pengguna" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Role / Group Hak Akses *</label>
              <select
                value={groupId}
                onChange={(e) => setGroupId(e.target.value)}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                {payload.groups.map((g) => (
                  <option key={g.id} value={g.id}>
                    {g.name.toUpperCase()} — {g.description}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Password Awal * (Min. 6 Karakter)</label>
              <Input required type="password" minLength={6} value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Minimal 6 karakter" />
            </div>
          </div>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium">Email (Opsional)</label>
              <Input type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="Otomatis jika dikosongkan" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium">Nomor HP / WhatsApp</label>
              <Input value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="0812..." />
            </div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>Batal</Button>
            <Button type="submit" disabled={createMut.isPending}>
              {createMut.isPending ? 'Menyimpan...' : 'Buat Akun'}
            </Button>
          </div>
        </form>
      </Dialog>

      <Dialog open={!!pwdUser} onClose={() => setPwdUser(null)} title={`Reset Password: @${pwdUser?.username ?? ''}`}>
        <form onSubmit={(e: FormEvent) => { e.preventDefault(); resetPwdMut.mutate() }} className="space-y-3">
          <p className="text-xs text-[var(--muted)]">
            Masukkan password baru untuk akun <strong>{pwdUser?.nama}</strong> (<code>@{pwdUser?.username}</code>).
          </p>
          <div>
            <label className="mb-1 block text-xs font-medium">Password Baru * (Min. 6 Karakter)</label>
            <Input
              required
              type="password"
              minLength={6}
              value={newPassword}
              onChange={(e) => setNewPassword(e.target.value)}
              placeholder="Minimal 6 karakter"
            />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setPwdUser(null)}>Batal</Button>
            <Button type="submit" disabled={resetPwdMut.isPending}>
              {resetPwdMut.isPending ? 'Memperbarui...' : 'Simpan Password Baru'}
            </Button>
          </div>
        </form>
      </Dialog>
    </div>
  )
}
