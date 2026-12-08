import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckSquare, Plus, ShieldCheck, Sparkles, UserCheck, UserMinus } from 'lucide-react'
import { apiFetch, getCsrfToken } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface PpdbRole {
  id: number
  code: string
  name: string
  description: string | null
  is_system: number
  is_active: number
  permissions: string[]
}

interface PpdbAssignment {
  id: number
  user_id: number
  role_id: number
  role_code: string
  role_name: string
  username: string
  first_name: string
  last_name: string
  gelombang_id: number | null
  valid_from: string | null
  valid_until: string | null
  status: 'active' | 'revoked'
  revocation_reason: string | null
}

interface Gelombang {
  id: number
  nama?: string
  nama_gelombang?: string
}

interface PanitiaData {
  status: boolean
  catalog: Record<string, string>
  roles: PpdbRole[]
  assignments: PpdbAssignment[]
  gelombang: Gelombang[]
  id_tp: number
}

interface UserCandidate {
  id: number
  username: string
  first_name: string
  last_name: string
}

async function ppdbFetch<T>(path: string, form?: URLSearchParams): Promise<T> {
  const token = getCsrfToken()
  if (form && token && !form.has('csrf_token')) {
    form.set('csrf_token', token)
  }
  const res = await fetch('/ppdb/' + path, {
    method: form ? 'POST' : 'GET',
    credentials: 'include',
    headers: form
      ? { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': token }
      : { Accept: 'application/json' },
    body: form ? form.toString() : undefined,
  })
  const json = await res.json().catch(() => ({ status: false, message: 'Respon server tidak valid.' }))
  if (!res.ok || json.status === false) {
    const err = new Error(json.message || 'Permintaan gagal.') as Error & { code?: string }
    err.code = json.code
    throw err
  }
  return json as T
}

export default function PpdbCommitteePanel() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [subtab, setSubtab] = useState<'assign' | 'roles'>('assign')
  const [userQuery, setUserQuery] = useState('')
  const [selectedUser, setSelectedUser] = useState<UserCandidate | null>(null)
  const [assignRoleId, setAssignRoleId] = useState(0)
  const [assignGelombangId, setAssignGelombangId] = useState('')
  const [validFrom, setValidFrom] = useState('')
  const [validUntil, setValidUntil] = useState('')
  const [assignOverride, setAssignOverride] = useState('')

  const [editingRole, setEditingRole] = useState<{ id: number | null; code: string; name: string; description: string; permissions: string[]; override_reason: string } | null>(null)
  const [revokeTarget, setRevokeTarget] = useState<PpdbAssignment | null>(null)
  const [revokeReason, setRevokeReason] = useState('')

  const panitiaQuery = useQuery({
    queryKey: ['ppdb-panitia-data'],
    queryFn: () => ppdbFetch<PanitiaData>('panitia_data'),
    retry: false,
  })

  const userSearchQuery = useQuery({
    queryKey: ['ppdb-user-search', userQuery],
    queryFn: () => ppdbFetch<{ status: boolean; users: UserCandidate[] }>(`panitia_cari_user?q=${encodeURIComponent(userQuery)}`),
    enabled: userQuery.trim().length >= 2,
  })

  const assignMut = useMutation({
    mutationFn: () => {
      if (!selectedUser || !assignRoleId) throw new Error('Pilih pengguna dan peran.')
      const body = new URLSearchParams({
        user_id: String(selectedUser.id),
        role_id: String(assignRoleId),
        gelombang_id: assignGelombangId,
        valid_from: validFrom,
        valid_until: validUntil,
        override_reason: assignOverride,
      })
      return ppdbFetch('panitia_tugaskan', body)
    },
    onSuccess: () => {
      toast('Panitia PPDB berhasil ditugaskan.', 'success')
      setSelectedUser(null)
      setUserQuery('')
      setAssignOverride('')
      qc.invalidateQueries({ queryKey: ['ppdb-panitia-data'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const revokeMut = useMutation({
    mutationFn: () => {
      if (!revokeTarget) throw new Error('Target pencabutan tidak valid.')
      return ppdbFetch('panitia_cabut', new URLSearchParams({ assignment_id: String(revokeTarget.id), reason: revokeReason }))
    },
    onSuccess: () => {
      toast('Penugasan panitia dicabut.', 'success')
      setRevokeTarget(null)
      setRevokeReason('')
      qc.invalidateQueries({ queryKey: ['ppdb-panitia-data'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const saveRoleMut = useMutation({
    mutationFn: () => {
      if (!editingRole) throw new Error('Data peran kosong.')
      const body = new URLSearchParams({
        role_id: editingRole.id ? String(editingRole.id) : '',
        code: editingRole.code,
        name: editingRole.name,
        description: editingRole.description,
        override_reason: editingRole.override_reason,
      })
      for (const perm of editingRole.permissions) body.append('permissions[]', perm)
      return ppdbFetch('peran_simpan', body)
    },
    onSuccess: () => {
      toast('Checklist izin peran berhasil disimpan.', 'success')
      setEditingRole(null)
      qc.invalidateQueries({ queryKey: ['ppdb-panitia-data'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const bootstrapMut = useMutation({
    mutationFn: () => apiFetch('/ppdb/bootstrap-schema', { method: 'POST', body: { activate: 1 } }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      void qc.invalidateQueries({ queryKey: ['ppdb-panitia-data'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  if (panitiaQuery.isLoading) {
    return <Card className="p-5 text-sm text-[var(--muted)]">Memuat data panitia & checklist izin PPDB…</Card>
  }

  if (panitiaQuery.isError) {
    const err = panitiaQuery.error as Error & { code?: string }
    return (
      <Card className="space-y-3 border-amber-500/40 bg-amber-500/5 p-5 text-sm">
        <div className="font-bold text-amber-700 dark:text-amber-300">Pengaturan Panitia PPDB Dinamis Belum Aktif</div>
        <p className="text-[var(--muted)]">Skema panitia PPDB dinamis untuk sekolah ini belum diinisialisasi. Klik tombol di bawah untuk mengaktifkannya secara otomatis tanpa perlu terminal.</p>
        {err.code === 'RBAC_NOT_MIGRATED' ? (
          <div>
            <Button size="sm" onClick={() => bootstrapMut.mutate()} disabled={bootstrapMut.isPending}>
              <Sparkles size={13} /> {bootstrapMut.isPending ? 'Mengaktifkan…' : 'Aktifkan Pengaturan Panitia PPDB'}
            </Button>
          </div>
        ) : (
          <p className="text-xs text-rose-600">{err.message}</p>
        )}
      </Card>
    )
  }

  const data = panitiaQuery.data!
  const catalogEntries = Object.entries(data.catalog)

  const togglePerm = (key: string) => {
    if (!editingRole) return
    const exists = editingRole.permissions.includes(key)
    setEditingRole({
      ...editingRole,
      permissions: exists ? editingRole.permissions.filter((p) => p !== key) : [...editingRole.permissions, key],
    })
  }

  const submitAssign = (e: FormEvent) => {
    e.preventDefault()
    assignMut.mutate()
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex gap-2">
          <Button size="sm" variant={subtab === 'assign' ? 'primary' : 'outline'} onClick={() => setSubtab('assign')}>
            <UserCheck size={14} /> Penugasan Panitia ({data.assignments.filter((a) => a.status === 'active').length})
          </Button>
          <Button size="sm" variant={subtab === 'roles' ? 'primary' : 'outline'} onClick={() => setSubtab('roles')}>
            <CheckSquare size={14} /> Checklist Izin Peran ({data.roles.length})
          </Button>
        </div>
        {subtab === 'roles' && (
          <Button size="sm" onClick={() => setEditingRole({ id: null, code: '', name: '', description: '', permissions: ['ppdb.applicant.view_summary'], override_reason: '' })}>
            <Plus size={14} /> Buat Peran Kustom
          </Button>
        )}
      </div>

      {subtab === 'assign' && (
        <div className="grid gap-4 lg:grid-cols-3">
          <Card className="p-4">
            <CardHeader>Tugaskan Panitia Sementara</CardHeader>
            <form onSubmit={submitAssign} className="mt-3 space-y-3 text-xs">
              <div>
                <label className="font-semibold">Cari Pegawai / Guru *</label>
                <Input value={userQuery} onChange={(e) => setUserQuery(e.target.value)} placeholder="Ketik nama / username (min 2 huruf)…" />
                {selectedUser && <div className="mt-1 text-teal-700 dark:text-teal-300">Dipilih: <b>{selectedUser.first_name} {selectedUser.last_name}</b> (@{selectedUser.username})</div>}
                {userSearchQuery.data?.users && userSearchQuery.data.users.length > 0 && !selectedUser && (
                  <div className="mt-1 max-h-32 overflow-y-auto rounded-lg border border-[var(--border)] bg-[var(--surface)]">
                    {userSearchQuery.data.users.map((u) => (
                      <button key={u.id} type="button" onClick={() => { setSelectedUser(u); setUserQuery(`${u.first_name} ${u.last_name}`.trim() || u.username) }} className="block w-full px-3 py-1.5 text-left hover:bg-black/5 dark:hover:bg-white/5">
                        {u.first_name} {u.last_name} <span className="text-[var(--muted)]">(@{u.username})</span>
                      </button>
                    ))}
                  </div>
                )}
              </div>
              <div>
                <label className="font-semibold">Peran Panitia *</label>
                <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={assignRoleId} onChange={(e) => setAssignRoleId(Number(e.target.value))}>
                  <option value={0}>Pilih peran</option>
                  {data.roles.filter((r) => Number(r.is_active) === 1).map((r) => (
                    <option key={r.id} value={r.id}>{r.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="font-semibold">Lingkup Gelombang</label>
                <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={assignGelombangId} onChange={(e) => setAssignGelombangId(e.target.value)}>
                  <option value="">Semua Gelombang</option>
                  {data.gelombang.map((g) => <option key={g.id} value={g.id}>{g.nama || g.nama_gelombang || `Gelombang #${g.id}`}</option>)}
                </select>
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div><label className="font-semibold">Berlaku Dari</label><Input type="datetime-local" value={validFrom} onChange={(e) => setValidFrom(e.target.value)} /></div>
                <div><label className="font-semibold">Berlaku Sampai</label><Input type="datetime-local" value={validUntil} onChange={(e) => setValidUntil(e.target.value)} /></div>
              </div>
              <div>
                <label className="font-semibold">Alasan Override SoD (jika rangkap tugas)</label>
                <Input value={assignOverride} onChange={(e) => setAssignOverride(e.target.value)} placeholder="Opsional: isi jika memang kekurangan SDM" />
              </div>
              <Button type="submit" className="w-full" disabled={assignMut.isPending}>{assignMut.isPending ? 'Menyimpan…' : 'Tugaskan Panitia'}</Button>
            </form>
          </Card>

          <Card className="p-4 lg:col-span-2">
            <CardHeader>Daftar Penugasan Panitia Aktif & Riwayat</CardHeader>
            <div className="mt-3 space-y-2">
              {data.assignments.length === 0 && <p className="text-sm text-[var(--muted)]">Belum ada panitia ditugaskan untuk periode ini.</p>}
              {data.assignments.map((a) => (
                <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] p-3 text-sm">
                  <div>
                    <div className="font-bold">{a.first_name} {a.last_name} <span className="text-xs font-normal text-[var(--muted)]">(@{a.username})</span></div>
                    <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-[var(--muted)]">
                      <Badge tone={a.status === 'active' ? 'success' : 'neutral'}>{a.role_name}</Badge>
                      <span>• {a.gelombang_id ? `Gelombang #${a.gelombang_id}` : 'Semua Gelombang'}</span>
                      {(a.valid_from || a.valid_until) && <span>• {a.valid_from || '…'} s/d {a.valid_until || '…'}</span>}
                    </div>
                  </div>
                  {a.status === 'active' ? (
                    <Button size="sm" variant="outline" onClick={() => setRevokeTarget(a)}><UserMinus size={13} /> Cabut</Button>
                  ) : (
                    <Badge tone="danger">Dicabut: {a.revocation_reason}</Badge>
                  )}
                </div>
              ))}
            </div>
          </Card>
        </div>
      )}

      {subtab === 'roles' && (
        <div className="grid gap-3 md:grid-cols-2">
          {data.roles.map((r) => (
            <Card key={r.id} className="flex flex-col justify-between p-4">
              <div>
                <div className="flex items-center justify-between gap-2">
                  <div className="font-bold">{r.name}</div>
                  <Badge tone={Number(r.is_system) === 1 ? 'info' : 'neutral'}>{Number(r.is_system) === 1 ? 'Template' : 'Kustom'}</Badge>
                </div>
                <p className="mt-1 text-xs text-[var(--muted)]">{r.description || r.code}</p>
                <div className="mt-2 flex flex-wrap gap-1">
                  {r.permissions.map((p) => <Badge key={p} tone="neutral">{p.replace('ppdb.', '')}</Badge>)}
                </div>
              </div>
              <div className="mt-3 flex justify-end">
                <Button size="sm" variant="outline" onClick={() => setEditingRole({ id: r.id, code: r.code, name: r.name, description: r.description || '', permissions: [...r.permissions], override_reason: '' })}>
                  <ShieldCheck size={13} /> Atur Checklist Izin
                </Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      {editingRole && (
        <Dialog open onClose={() => setEditingRole(null)} title={editingRole.id ? `Checklist Izin: ${editingRole.name}` : 'Buat Peran Panitia Baru'}>
          <div className="max-h-[70vh] space-y-3 overflow-y-auto pr-1 text-sm">
            <div><label className="text-xs font-semibold">Nama Peran *</label><Input value={editingRole.name} onChange={(e) => setEditingRole({ ...editingRole, name: e.target.value })} /></div>
            <div><label className="text-xs font-semibold">Deskripsi</label><Input value={editingRole.description} onChange={(e) => setEditingRole({ ...editingRole, description: e.target.value })} /></div>
            <div className="space-y-1.5 rounded-xl border border-[var(--border)] p-3">
              <div className="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">Centang Fitur yang Diizinkan</div>
              {catalogEntries.map(([key, label]) => (
                <label key={key} className="flex cursor-pointer items-start gap-2 rounded-lg p-1.5 hover:bg-black/5 dark:hover:bg-white/5">
                  <input type="checkbox" className="mt-1" checked={editingRole.permissions.includes(key)} onChange={() => togglePerm(key)} />
                  <div>
                    <div className="text-xs font-semibold">{label}</div>
                    <div className="font-mono text-[11px] text-[var(--muted)]">{key}</div>
                  </div>
                </label>
              ))}
            </div>
            <div>
              <label className="text-xs font-semibold">Alasan Override SoD (jika menggabungkan izin berisiko)</label>
              <Input value={editingRole.override_reason} onChange={(e) => setEditingRole({ ...editingRole, override_reason: e.target.value })} placeholder="Opsional" />
            </div>
            <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
              <Button variant="outline" onClick={() => setEditingRole(null)}>Batal</Button>
              <Button onClick={() => saveRoleMut.mutate()} disabled={saveRoleMut.isPending}>{saveRoleMut.isPending ? 'Menyimpan…' : 'Simpan Checklist'}</Button>
            </div>
          </div>
        </Dialog>
      )}

      {revokeTarget && (
        <Dialog open onClose={() => setRevokeTarget(null)} title={`Cabut Penugasan: ${revokeTarget.first_name} ${revokeTarget.last_name}`}>
          <div className="space-y-3 text-sm">
            <div><label className="text-xs font-semibold">Alasan Pencabutan *</label><Input value={revokeReason} onChange={(e) => setRevokeReason(e.target.value)} placeholder="Contoh: Masa tugas PPDB selesai / rotasi panitia" /></div>
            <div className="flex justify-end gap-2">
              <Button variant="outline" onClick={() => setRevokeTarget(null)}>Batal</Button>
              <Button variant="danger" onClick={() => revokeMut.mutate()} disabled={revokeMut.isPending || !revokeReason.trim()}>Cabut Akses</Button>
            </div>
          </div>
        </Dialog>
      )}
    </div>
  )
}
