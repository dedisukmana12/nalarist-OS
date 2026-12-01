import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, GraduationCap, KeyRound, Link2, Pencil, Plus, Power, RefreshCw, Search, ShieldCheck, Trash2, UserCheck, UserPlus, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Dialog, Input, PageHeader, Skeleton } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable, type DataTableColumn, type PaginationState } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import {
  AlumniDialog, GenerateResultDialog, ParentDialog, UserFormDialog,
  type AlumniRow, type ChildItem, type GenerateResult, type GroupItem, type UserRow,
} from './UsersDialogs'

type Tab = 'all' | 'guru' | 'siswa' | 'orangtua' | 'alumni'
interface UsersOverview {
  stats: { total_users: number; active_users: number; inactive_users: number; by_role: { admin: number; guru_staff: number; siswa: number; orangtua: number }; alumni: { total_alumni: number; total_verified: number; total_active: number; total_blocked: number; total_linked: number } }
  groups: GroupItem[]; items: UserRow[]
}
interface UnlinkedItem {
  profile_id: number; nama: string; username: string | null; email: string | null; no_hp: string | null
  status_aktif?: string | null; nis?: string | null; nisn?: string | null; id_kelas?: number | null; nama_kelas?: string | null
}
interface UnlinkedOverview { type: 'guru' | 'siswa'; items: UnlinkedItem[]; classes: Array<{ id_kelas: number; nama_kelas: string }> }
interface AlumniOverview {
  metrics: { total_alumni: number; total_verified: number; total_active: number; total_blocked: number; total_linked: number }
  angkatan: string[]; items: AlumniRow[]
}
type ConfirmAction =
  | { type: 'delete-user'; user: UserRow }
  | { type: 'toggle-user'; user: UserRow }
  | { type: 'reset-user'; user: UserRow; password: string; generate: boolean }
  | { type: 'generate-one'; profileType: 'guru' | 'siswa'; id: number; nama: string }
  | { type: 'generate-bulk'; profileType: 'guru' | 'siswa'; ids: number[] }
  | { type: 'delete-alumni'; item: AlumniRow }
  | { type: 'toggle-alumni'; item: AlumniRow; field: 'verification' | 'status' }
  | { type: 'reset-alumni'; item: AlumniRow }
  | { type: 'unlink-child'; user: UserRow; child: ChildItem }

const roleTone = (name: string): 'danger' | 'info' | 'success' | 'warning' | 'neutral' => name === 'admin' ? 'danger' : ['guru', 'kesiswaan', 'bk', 'bendahara'].includes(name) ? 'info' : name === 'siswa' ? 'success' : name === 'orangtua' ? 'warning' : 'neutral'
const tabLabels: Record<Tab, string> = { all: 'Semua / Staf & Admin', guru: 'Akun Guru', siswa: 'Akun Siswa', orangtua: 'Akun Orang Tua', alumni: 'Akun Alumni' }

export default function UsersPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const [tab, setTab] = useState<Tab>('all')
  const [roleFilter, setRoleFilter] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [unlinkedSearch, setUnlinkedSearch] = useState('')
  const [unlinkedPage, setUnlinkedPage] = useState(1)
  const [classFilter, setClassFilter] = useState(0)
  const [selectedIds, setSelectedIds] = useState<number[]>([])
  const [alumniSearch, setAlumniSearch] = useState('')
  const [alumniYear, setAlumniYear] = useState('')
  const [alumniVerification, setAlumniVerification] = useState('')
  const [alumniStatus, setAlumniStatus] = useState('')
  const [alumniPage, setAlumniPage] = useState(1)
  const [userFormOpen, setUserFormOpen] = useState(false)
  const [userForm, setUserForm] = useState<UserRow | null>(null)
  const [parentDialog, setParentDialog] = useState<{ user: UserRow | null } | null>(null)
  const [alumniDialog, setAlumniDialog] = useState<{ item: AlumniRow | null } | null>(null)
  const [resetDialog, setResetDialog] = useState<UserRow | null>(null)
  const [newPassword, setNewPassword] = useState('')
  const [generateReset, setGenerateReset] = useState(false)
  const [credential, setCredential] = useState<{ username: string; password: string } | null>(null)
  const [generateResult, setGenerateResult] = useState<GenerateResult | null>(null)
  const [confirm, setConfirm] = useState<ConfirmAction | null>(null)

  const effectiveRole = tab === 'guru' ? 'guru' : tab === 'siswa' ? 'siswa' : tab === 'orangtua' ? 'orangtua' : roleFilter
  const usersQ = useQuery({
    queryKey: ['users-overview', tab, effectiveRole, statusFilter, search, page], enabled: tab !== 'alumni',
    queryFn: async () => {
      const qs = new URLSearchParams({ page: String(page), per_page: '20', role: effectiveRole, status: statusFilter, search })
      return apiFetch<UsersOverview>(`/users/overview?${qs}`)
    },
  })
  const unlinkedQ = useQuery({
    queryKey: ['users-unlinked', tab, unlinkedSearch, unlinkedPage, classFilter], enabled: tab === 'guru' || tab === 'siswa',
    queryFn: async () => {
      const qs = new URLSearchParams({ type: tab, page: String(unlinkedPage), per_page: '10', search: unlinkedSearch })
      if (tab === 'siswa' && classFilter > 0) qs.set('id_kelas', String(classFilter))
      return apiFetch<UnlinkedOverview>(`/users/unlinked?${qs}`)
    },
  })
  const alumniQ = useQuery({
    queryKey: ['users-alumni', alumniSearch, alumniYear, alumniVerification, alumniStatus, alumniPage], enabled: tab === 'alumni',
    queryFn: async () => {
      const qs = new URLSearchParams({ page: String(alumniPage), per_page: '20', search: alumniSearch, tahun_lulus: alumniYear, verification: alumniVerification, status: alumniStatus })
      return apiFetch<AlumniOverview>(`/users/alumni/overview?${qs}`)
    },
  })
  const usersPayload = usersQ.data?.data
  const alumniPayload = alumniQ.data?.data
  const invalidateUsers = () => qc.invalidateQueries({ queryKey: ['users-overview'] })
  const invalidateAlumni = () => qc.invalidateQueries({ queryKey: ['users-alumni'] })
  const invalidateUnlinked = () => qc.invalidateQueries({ queryKey: ['users-unlinked'] })

  const toggleUserMut = useMutation({
    mutationFn: ({ id, active }: { id: number; active: number }) => apiFetch('/users/toggle-active', { method: 'POST', body: { id, active } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateUsers(); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const deleteUserMut = useMutation({
    mutationFn: (id: number) => apiFetch('/users/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateUsers(); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const resetUserMut = useMutation({
    mutationFn: ({ id, password, generate }: { id: number; password: string; generate: boolean }) => apiFetch<{ temporary_password?: string }>('/users/reset-password', { method: 'POST', body: { id, new_password: password, generate } }),
    onSuccess: (res, variables) => {
      toast(res.message, 'success'); setConfirm(null); setResetDialog(null); setNewPassword(''); setGenerateReset(false)
      const username = usersPayload?.items.find((item) => item.id === variables.id)?.username ?? ''
      if (res.data.temporary_password) setCredential({ username, password: res.data.temporary_password })
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const generateOneMut = useMutation({
    mutationFn: ({ profileType, id }: { profileType: 'guru' | 'siswa'; id: number }) => apiFetch<{ type: 'guru' | 'siswa'; user_id: number; username: string; nama: string; temporary_password: string }>('/users/generate-account', { method: 'POST', body: { type: profileType, id } }),
    onSuccess: (res) => {
      const account = res.data
      setGenerateResult({ type: account.type, summary: { requested: 1, created: 1, skipped: 0, failed: 0 }, accounts: [account], skipped: [], failed: [] })
      toast(res.message, 'success'); invalidateUsers(); invalidateUnlinked(); setConfirm(null)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const generateBulkMut = useMutation({
    mutationFn: ({ profileType, ids }: { profileType: 'guru' | 'siswa'; ids: number[] }) => apiFetch<GenerateResult>('/users/generate-accounts', { method: 'POST', body: { type: profileType, ids } }),
    onSuccess: (res) => { setGenerateResult(res.data); toast(res.message, 'success'); invalidateUsers(); invalidateUnlinked(); setSelectedIds([]); setConfirm(null) },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const alumniToggleMut = useMutation({
    mutationFn: ({ item, field }: { item: AlumniRow; field: 'verification' | 'status' }) => apiFetch(field === 'verification' ? '/users/alumni/toggle-verification' : '/users/alumni/toggle-status', { method: 'POST', body: { id: item.id } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateAlumni(); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const alumniResetMut = useMutation({
    mutationFn: (id: number) => apiFetch('/users/alumni/reset-access', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const alumniDeleteMut = useMutation({
    mutationFn: (id: number) => apiFetch('/users/alumni/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateAlumni(); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const unlinkChildMut = useMutation({
    mutationFn: ({ userId, idSiswa }: { userId: number; idSiswa: number }) => apiFetch('/users/parent/unlink', { method: 'POST', body: { user_id: userId, id_siswa: idSiswa } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidateUsers(); setConfirm(null) }, onError: (err: Error) => toast(err.message, 'error'),
  })

  function switchTab(next: Tab) {
    setTab(next); setPage(1); setUnlinkedPage(1); setAlumniPage(1); setSearch(''); setUnlinkedSearch(''); setAlumniSearch('')
    setStatusFilter(''); setClassFilter(0); setSelectedIds([]); setAlumniYear(''); setAlumniVerification(''); setAlumniStatus('')
  }
  function openUserForm(user: UserRow | null) { setUserForm(user); setUserFormOpen(true) }
  function requestReset(user: UserRow) { setResetDialog(user); setNewPassword(''); setGenerateReset(false) }
  function runConfirm() {
    if (!confirm) return
    switch (confirm.type) {
      case 'delete-user': deleteUserMut.mutate(confirm.user.id); break
      case 'toggle-user': toggleUserMut.mutate({ id: confirm.user.id, active: confirm.user.active === 1 ? 0 : 1 }); break
      case 'reset-user': resetUserMut.mutate({ id: confirm.user.id, password: confirm.password, generate: confirm.generate }); break
      case 'generate-one': generateOneMut.mutate({ profileType: confirm.profileType, id: confirm.id }); break
      case 'generate-bulk': generateBulkMut.mutate({ profileType: confirm.profileType, ids: confirm.ids }); break
      case 'delete-alumni': alumniDeleteMut.mutate(confirm.item.id); break
      case 'toggle-alumni': alumniToggleMut.mutate({ item: confirm.item, field: confirm.field }); break
      case 'reset-alumni': alumniResetMut.mutate(confirm.item.id); break
      case 'unlink-child': unlinkChildMut.mutate({ userId: confirm.user.id, idSiswa: confirm.child.id_siswa }); break
    }
  }
  const confirmCopy = (() => {
    if (!confirm) return { title: '', description: '', label: 'Lanjutkan', variant: 'danger' as const }
    switch (confirm.type) {
      case 'delete-user': return { title: 'Hapus Akun?', description: `Akun @${confirm.user.username} akan dihapus. Relasi orang tua dan tautan guru terkait akan dibersihkan.`, label: 'Hapus Akun', variant: 'danger' as const }
      case 'toggle-user': return { title: confirm.user.active ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?', description: `Status akun @${confirm.user.username} akan diubah.`, label: confirm.user.active ? 'Nonaktifkan' : 'Aktifkan', variant: confirm.user.active ? 'danger' as const : 'success' as const }
      case 'reset-user': return { title: 'Reset Password?', description: `Password akun @${confirm.user.username} akan diganti.`, label: 'Reset Password', variant: 'primary' as const }
      case 'generate-one': return { title: 'Generate Akun?', description: `Akun untuk ${confirm.nama} akan dibuat dengan password sementara.`, label: 'Generate Akun', variant: 'primary' as const }
      case 'generate-bulk': return { title: 'Generate Akun Massal?', description: `${confirm.ids.length} akun ${confirm.profileType} akan diproses. Password sementara ditampilkan sekali setelah selesai.`, label: 'Generate', variant: 'primary' as const }
      case 'delete-alumni': return { title: 'Hapus Profil Alumni?', description: `Profil ${confirm.item.nama_lengkap} akan dihapus.`, label: 'Hapus Alumni', variant: 'danger' as const }
      case 'toggle-alumni': return { title: confirm.field === 'verification' ? 'Ubah Verifikasi Alumni?' : 'Ubah Status Akses Alumni?', description: `Status ${confirm.item.nama_lengkap} akan diperbarui.`, label: 'Perbarui', variant: 'primary' as const }
      case 'reset-alumni': return { title: 'Reset Akses OTP Alumni?', description: `Kode OTP lama untuk ${confirm.item.nama_lengkap} akan dihapus agar alumni dapat meminta kode baru.`, label: 'Reset Akses', variant: 'primary' as const }
      case 'unlink-child': return { title: 'Lepas Relasi Anak?', description: `Relasi ${confirm.user.nama} dengan ${confirm.child.nama} akan dilepas.`, label: 'Lepas Relasi', variant: 'danger' as const }
    }
  })()
  const confirmLoading = toggleUserMut.isPending || deleteUserMut.isPending || resetUserMut.isPending || generateOneMut.isPending || generateBulkMut.isPending || alumniToggleMut.isPending || alumniResetMut.isPending || alumniDeleteMut.isPending || unlinkChildMut.isPending

  const loading = tab === 'alumni' ? alumniQ.isLoading : usersQ.isLoading
  const error = tab === 'alumni' ? alumniQ.error : usersQ.error
  if (loading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-80" /></div>
  if (error) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-rose-600">Gagal memuat manajemen akun</div><p className="mb-4 text-sm text-[var(--muted)]">{(error as Error).message}</p><Button onClick={() => tab === 'alumni' ? alumniQ.refetch() : usersQ.refetch()}>Coba Lagi</Button></Card>

  const stats = tab === 'alumni' && alumniPayload ? [
    { label: 'Total Alumni', value: alumniPayload.metrics.total_alumni, hint: `${alumniPayload.metrics.total_linked} tertaut ke siswa`, icon: GraduationCap },
    { label: 'Verified Alumni', value: alumniPayload.metrics.total_verified, hint: 'Badge verifikasi aktif', icon: ShieldCheck },
    { label: 'Akses Aktif', value: alumniPayload.metrics.total_active, hint: `${alumniPayload.metrics.total_blocked} ditangguhkan`, icon: UserCheck },
    { label: 'Total Akun Sistem', value: usersPayload?.stats.total_users ?? 0, hint: `${usersPayload?.stats.active_users ?? 0} aktif`, icon: Users },
  ] : usersPayload ? [
    { label: 'Total Akun', value: usersPayload.stats.total_users, hint: `${usersPayload.stats.active_users} aktif • ${usersPayload.stats.inactive_users} nonaktif`, icon: Users },
    { label: 'Admin & Staf', value: usersPayload.stats.by_role.admin + usersPayload.stats.by_role.guru_staff, hint: `${usersPayload.stats.by_role.admin} admin • ${usersPayload.stats.by_role.guru_staff} staf`, icon: ShieldCheck },
    { label: 'Akun Siswa', value: usersPayload.stats.by_role.siswa, hint: 'Portal siswa dan CBT', icon: UserCheck },
    { label: 'Akun Orang Tua', value: usersPayload.stats.by_role.orangtua, hint: 'Portal wali murid', icon: KeyRound },
  ] : []

  const userColumns: Array<DataTableColumn<UserRow>> = [
    { key: 'nama', header: 'Nama & Username', render: (user) => <div><div className="flex items-center gap-1.5 font-bold">{user.nama}{user.id === boot.user.id && <Badge tone="info">ANDA</Badge>}</div><div className="font-mono text-xs text-teal-700 dark:text-teal-300">@{user.username}</div></div> },
    { key: 'kontak', header: 'Email & Kontak', render: (user) => <div className="text-xs"><div>{user.email || '-'}</div><div className="text-[var(--muted)]">{user.phone || user.company || '-'}</div></div> },
    { key: 'roles', header: 'Role / Group', render: (user) => <div className="flex flex-wrap gap-1">{user.roles.length ? user.roles.map((role) => <Badge key={role.id} tone={roleTone(role.name)}>{role.name.toUpperCase()}</Badge>) : <Badge>USER</Badge>}</div> },
    { key: 'profil', header: 'Profil Terkait', render: (user) => <div className="text-xs">{user.profiles.guru && <div>Guru: {user.profiles.guru.nama_guru}</div>}{user.profiles.siswa && <div>Siswa: {user.profiles.siswa.nis} {user.profiles.siswa.nama_kelas ? `• ${user.profiles.siswa.nama_kelas}` : ''}</div>}{user.profiles.parent && <div>{user.profiles.parent.children_count} anak terhubung</div>}{user.profiles.alumni && <div>Alumni {user.profiles.alumni.tahun_lulus}</div>}{!user.profiles.guru && !user.profiles.siswa && !user.profiles.parent && !user.profiles.alumni && <span className="text-[var(--muted)]">-</span>}</div> },
    { key: 'status', header: 'Status', render: (user) => <Badge tone={user.active ? 'success' : 'danger'}>{user.active ? 'AKTIF' : 'NONAKTIF'}</Badge> },
    { key: 'aksi', header: 'Aksi', render: (user) => <div className="flex flex-wrap justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => tab === 'orangtua' ? setParentDialog({ user }) : openUserForm(user)}>{tab === 'orangtua' ? <Link2 size={12} /> : <Pencil size={12} />}{tab === 'orangtua' ? 'Anak' : 'Edit'}</Button><Button size="sm" variant="outline" onClick={() => requestReset(user)}><KeyRound size={12} /> Password</Button>{user.id !== boot.user.id && <><Button size="sm" variant="outline" onClick={() => setConfirm({ type: 'toggle-user', user })}><Power size={12} />{user.active ? 'Nonaktif' : 'Aktif'}</Button><Button size="sm" variant="danger" onClick={() => setConfirm({ type: 'delete-user', user })}><Trash2 size={12} /> Hapus</Button></>}</div> },
  ]
  const unlinkedColumns: Array<DataTableColumn<UnlinkedItem>> = [
    { key: 'select', header: <input type="checkbox" aria-label="Pilih semua" checked={unlinkedQ.data?.data.items.length ? unlinkedQ.data.data.items.every((item) => selectedIds.includes(item.profile_id)) : false} onChange={(event) => setSelectedIds(event.target.checked ? (unlinkedQ.data?.data.items.map((item) => item.profile_id) ?? []) : [])} />, render: (item) => <input type="checkbox" aria-label={`Pilih ${item.nama}`} checked={selectedIds.includes(item.profile_id)} onChange={(event) => setSelectedIds((current) => event.target.checked ? [...current, item.profile_id] : current.filter((id) => id !== item.profile_id))} /> },
    { key: 'nama', header: 'Nama', render: (item) => <div><div className="font-bold">{item.nama}</div><div className="font-mono text-xs text-[var(--muted)]">{item.username || '-'}</div></div> },
    { key: 'identitas', header: 'NIP / NIS', render: (item) => item.nis ? `${item.nis} / ${item.nisn ?? '-'}` : '-' },
    { key: 'kontak', header: 'Kontak', render: (item) => <div className="text-xs"><div>{item.email || '-'}</div><div className="text-[var(--muted)]">{item.no_hp || '-'}</div></div> },
    { key: 'kelas', header: 'Kelas', render: (item) => item.nama_kelas || '-' },
    { key: 'aksi', header: 'Aksi', render: (item) => <Button size="sm" onClick={() => setConfirm({ type: 'generate-one', profileType: tab as 'guru' | 'siswa', id: item.profile_id, nama: item.nama })}><UserPlus size={13} /> Generate</Button> },
  ]
  const alumniColumns: Array<DataTableColumn<AlumniRow>> = [
    { key: 'nama', header: 'Nama Alumni', render: (item) => <div><div className="font-bold">{item.nama_lengkap}</div><div className="text-xs text-[var(--muted)]">{item.no_hp} {item.nama_siswa ? `• ${item.nama_siswa}` : ''}</div></div> },
    { key: 'angkatan', header: 'Angkatan / Kegiatan', render: (item) => <div className="text-xs"><div className="font-semibold">{item.tahun_lulus}</div><div className="text-[var(--muted)]">{item.status_kegiatan.replace('_', ' ')} {item.instansi_kampus ? `• ${item.instansi_kampus}` : ''}</div></div> },
    { key: 'verified', header: 'Verifikasi', render: (item) => <Badge tone={item.is_verified ? 'success' : 'warning'}>{item.is_verified ? 'VERIFIED' : 'BELUM'}</Badge> },
    { key: 'status', header: 'Status Akses', render: (item) => <Badge tone={item.is_active ? 'success' : 'danger'}>{item.is_active ? 'AKTIF' : 'DITANGGUHKAN'}</Badge> },
    { key: 'account', header: 'Akun', render: (item) => item.account ? <span className="text-xs">@{item.account.username}</span> : <span className="text-xs text-[var(--muted)]">OTP WhatsApp</span> },
    { key: 'aksi', header: 'Aksi', render: (item) => <div className="flex flex-wrap justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => setAlumniDialog({ item })}><Pencil size={12} /> Edit</Button><Button size="sm" variant="outline" onClick={() => setConfirm({ type: 'toggle-alumni', item, field: 'verification' })}><ShieldCheck size={12} /> Verifikasi</Button><Button size="sm" variant="outline" onClick={() => setConfirm({ type: 'toggle-alumni', item, field: 'status' })}><Power size={12} /> Status</Button><Button size="sm" variant="outline" onClick={() => setConfirm({ type: 'reset-alumni', item })}><KeyRound size={12} /> Reset OTP</Button><Button size="sm" variant="danger" onClick={() => setConfirm({ type: 'delete-alumni', item })}><Trash2 size={12} /> Hapus</Button></div> },
  ]
  const userPagination: PaginationState = { page, totalPages: usersQ.data?.meta.total_pages ?? 1, total: usersQ.data?.meta.total, perPage: usersQ.data?.meta.per_page, onPageChange: setPage, disabled: usersQ.isFetching }
  const unlinkedPagination: PaginationState = { page: unlinkedPage, totalPages: unlinkedQ.data?.meta.total_pages ?? 1, total: unlinkedQ.data?.meta.total, perPage: unlinkedQ.data?.meta.per_page, onPageChange: setUnlinkedPage, disabled: unlinkedQ.isFetching }
  const alumniPagination: PaginationState = { page: alumniPage, totalPages: alumniQ.data?.meta.total_pages ?? 1, total: alumniQ.data?.meta.total, perPage: alumniQ.data?.meta.per_page, onPageChange: setAlumniPage, disabled: alumniQ.isFetching }

  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><Users size={22} className="text-teal-nos" /> Manajemen Akun & Hak Akses</span>} description="Kelola Admin, Guru, Siswa, Orang Tua, dan Alumni tanpa membuka menu user legacy." actions={<>
      <Button size="sm" variant="outline" onClick={() => tab === 'alumni' ? alumniQ.refetch() : usersQ.refetch()} disabled={tab === 'alumni' ? alumniQ.isFetching : usersQ.isFetching}><RefreshCw size={13} /> Muat Ulang</Button>
      {tab === 'orangtua' ? <Button size="sm" onClick={() => setParentDialog({ user: null })}><Plus size={14} /> Tambah Orang Tua</Button> : tab === 'alumni' ? <Button size="sm" onClick={() => setAlumniDialog({ item: null })}><Plus size={14} /> Tambah Alumni</Button> : <Button size="sm" onClick={() => openUserForm(null)}><Plus size={14} /> Buat Akun</Button>}
    </>} />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{stats.map(({ label, value, hint, icon: Icon }) => <Card key={label} className="p-4"><div className="flex items-center justify-between text-xs font-semibold text-[var(--muted)]"><span>{label}</span><Icon size={15} className="text-teal-nos" /></div><div className="mt-1 text-2xl font-extrabold">{value.toLocaleString('id-ID')}</div><div className="text-xs text-[var(--muted)]">{hint}</div></Card>)}</div>
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">{(Object.keys(tabLabels) as Tab[]).map((key) => <Button key={key} size="sm" variant={tab === key ? 'primary' : 'outline'} onClick={() => switchTab(key)}>{tabLabels[key]}</Button>)}</div>

    {tab !== 'alumni' && usersPayload && <>
      <div className="flex flex-wrap items-center gap-2"><div className="relative min-w-60 flex-1"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input className="pl-8" value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }} placeholder="Cari username, nama, email..." /></div>{tab === 'all' && <select value={roleFilter} onChange={(event) => { setRoleFilter(event.target.value); setPage(1) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Semua Role</option><option value="guru_staff">Guru & Staf</option>{usersPayload.groups.map((group) => <option key={group.id} value={group.name}>{group.name.toUpperCase()}</option>)}</select>}<select value={statusFilter} onChange={(event) => { setStatusFilter(event.target.value); setPage(1) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Semua Status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
      {(tab === 'guru' || tab === 'siswa') && unlinkedQ.data && <Card className="p-4"><div className="flex flex-wrap items-center justify-between gap-2"><div><div className="font-bold">{tab === 'guru' ? 'Guru' : 'Siswa'} Belum Punya Akun</div><div className="text-xs text-[var(--muted)]">Pilih profil lalu generate akun Ion Auth dengan password sementara.</div></div><Button size="sm" disabled={!selectedIds.length} onClick={() => setConfirm({ type: 'generate-bulk', profileType: tab, ids: selectedIds })}><UserPlus size={13} /> Generate {selectedIds.length ? `(${selectedIds.length})` : 'Massal'}</Button></div><div className="mt-3 flex flex-wrap gap-2"><Input className="max-w-sm" value={unlinkedSearch} onChange={(event) => { setUnlinkedSearch(event.target.value); setUnlinkedPage(1); setSelectedIds([]) }} placeholder={`Cari ${tab}...`} />{tab === 'siswa' && <select value={classFilter} onChange={(event) => { setClassFilter(Number(event.target.value)); setUnlinkedPage(1); setSelectedIds([]) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value={0}>Semua Kelas</option>{unlinkedQ.data.data.classes.map((kelas) => <option key={kelas.id_kelas} value={kelas.id_kelas}>{kelas.nama_kelas}</option>)}</select>}</div><div className="mt-3"><DataTable<UnlinkedItem> rows={unlinkedQ.data.data.items} getRowKey={(item) => item.profile_id} loading={unlinkedQ.isFetching} emptyTitle={`Semua ${tab} sudah memiliki akun`} columns={unlinkedColumns} pagination={unlinkedPagination} /></div></Card>}
      <DataTable<UserRow> rows={usersPayload.items} getRowKey={(user) => user.id} loading={usersQ.isFetching} emptyTitle="Tidak ada akun yang sesuai" columns={userColumns} pagination={userPagination} />
    </>}

    {tab === 'alumni' && alumniPayload && <>
      <div className="flex flex-wrap items-center gap-2"><Input className="min-w-60 flex-1" value={alumniSearch} onChange={(event) => { setAlumniSearch(event.target.value); setAlumniPage(1) }} placeholder="Cari nama, HP, instansi, kota..." /><select value={alumniYear} onChange={(event) => { setAlumniYear(event.target.value); setAlumniPage(1) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Semua Angkatan</option>{alumniPayload.angkatan.map((year) => <option key={year} value={year}>{year}</option>)}</select><select value={alumniVerification} onChange={(event) => { setAlumniVerification(event.target.value); setAlumniPage(1) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Semua Verifikasi</option><option value="1">Verified</option><option value="0">Belum Verified</option></select><select value={alumniStatus} onChange={(event) => { setAlumniStatus(event.target.value); setAlumniPage(1) }} className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"><option value="">Semua Status</option><option value="active">Aktif</option><option value="inactive">Ditangguhkan</option></select><Button size="sm" variant="outline" onClick={() => { const params = new URLSearchParams({ search: alumniSearch, tahun_lulus: alumniYear, verification: alumniVerification, status: alumniStatus }); window.location.assign(`/api/v1/users/alumni/export?${params}`) }}><Download size={13} /> Ekspor CSV</Button></div>
      <DataTable<AlumniRow> rows={alumniPayload.items} getRowKey={(item) => item.id} loading={alumniQ.isFetching} emptyTitle="Belum ada profil alumni" columns={alumniColumns} pagination={alumniPagination} />
    </>}

    <UserFormDialog open={userFormOpen} onClose={() => setUserFormOpen(false)} onSaved={invalidateUsers} user={userForm} groups={usersPayload?.groups ?? []} />
    <ParentDialog open={Boolean(parentDialog)} onClose={() => setParentDialog(null)} onChanged={invalidateUsers} user={parentDialog ? (usersPayload?.items.find((item) => item.id === parentDialog.user?.id) ?? parentDialog.user) : null} onRequestUnlink={(user, child) => setConfirm({ type: 'unlink-child', user, child })} />
    <AlumniDialog open={Boolean(alumniDialog)} onClose={() => setAlumniDialog(null)} onSaved={invalidateAlumni} item={alumniDialog?.item ?? null} />
    <Dialog open={Boolean(resetDialog)} onClose={() => setResetDialog(null)} title={`Reset Password — @${resetDialog?.username ?? ''}`}><div className="space-y-3"><p className="text-xs text-[var(--muted)]">Tentukan password baru atau generate password sementara.</p><label className="block space-y-1 text-xs font-semibold"><span>Password Baru</span><Input type="password" minLength={6} disabled={generateReset} value={newPassword} onChange={(event) => setNewPassword(event.target.value)} /></label><label className="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" checked={generateReset} onChange={(event) => setGenerateReset(event.target.checked)} /> Generate password sementara</label><div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setResetDialog(null)}>Batal</Button><Button disabled={!generateReset && newPassword.length < 6} onClick={() => resetDialog && setConfirm({ type: 'reset-user', user: resetDialog, password: newPassword, generate: generateReset })}><KeyRound size={13} /> Lanjutkan</Button></div></div></Dialog>
    <GenerateResultDialog result={generateResult} onClose={() => setGenerateResult(null)} />
    <Dialog open={Boolean(credential)} onClose={() => setCredential(null)} title="Password Sementara Baru"><div className="space-y-3"><p className="text-xs text-[var(--muted)]">Password hanya ditampilkan sekali. Simpan dengan aman dan minta pengguna menggantinya.</p><div className="rounded-lg border border-[var(--border)] p-3 text-sm"><div className="font-bold">@{credential?.username}</div><div className="mt-1 font-mono">{credential?.password}</div></div><div className="flex justify-end"><Button onClick={() => setCredential(null)}>Selesai</Button></div></div></Dialog>
    <ConfirmDialog open={Boolean(confirm)} onClose={() => setConfirm(null)} onConfirm={runConfirm} title={confirmCopy.title} description={confirmCopy.description} confirmLabel={confirmCopy.label} variant={confirmCopy.variant} loading={confirmLoading} />
  </div>
}
