import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckSquare, Plus, ShieldCheck, UserCheck, UserMinus } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, QueryError } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface NosRole {
  id: number
  code: string
  name: string
  description: string | null
  is_system: number
  is_active: number
  permissions: string[]
}

interface NosAssignment {
  id: number
  user_id: number
  role_id: number
  role_name: string
  username: string
  first_name: string
  last_name: string
  scope_type: string
  valid_from: string | null
  valid_until: string | null
  status: 'active' | 'revoked'
  revocation_reason: string | null
}

interface RbacPayload {
  ready: boolean
  catalog: Record<string, string>
  platform_locked: string[]
  roles: NosRole[]
  assignments: NosAssignment[]
  users: Array<{ id: number; username: string; first_name: string; last_name: string }>
}

export default function RbacChecklistPanel() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [subtab, setSubtab] = useState<'assign' | 'roles'>('assign')
  const [userId, setUserId] = useState(0)
  const [roleId, setRoleId] = useState(0)
  const [validFrom, setValidFrom] = useState('')
  const [validUntil, setValidUntil] = useState('')
  const [editingRole, setEditingRole] = useState<{ id: number | null; code: string; name: string; description: string; permissions: string[] } | null>(null)
  const [revokeTarget, setRevokeTarget] = useState<NosAssignment | null>(null)
  const [revokeReason, setRevokeReason] = useState('')

  const q = useQuery({
    queryKey: ['users-rbac'],
    queryFn: async () => (await apiFetch<RbacPayload>('/users/rbac')).data,
  })

  const saveRoleMut = useMutation({
    mutationFn: () => apiFetch('/users/rbac/role', { method: 'POST', body: editingRole }),
    onSuccess: () => {
      toast('Checklist izin peran tersimpan.', 'success')
      setEditingRole(null)
      qc.invalidateQueries({ queryKey: ['users-rbac'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const assignMut = useMutation({
    mutationFn: () => apiFetch('/users/rbac/assign', { method: 'POST', body: { user_id: userId, role_id: roleId, valid_from: validFrom || null, valid_until: validUntil || null } }),
    onSuccess: () => {
      toast('Penugasan peran berhasil disimpan.', 'success')
      setUserId(0)
      setRoleId(0)
      setValidFrom('')
      setValidUntil('')
      qc.invalidateQueries({ queryKey: ['users-rbac'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const revokeMut = useMutation({
    mutationFn: () => apiFetch('/users/rbac/revoke', { method: 'POST', body: { assignment_id: revokeTarget?.id, reason: revokeReason } }),
    onSuccess: () => {
      toast('Penugasan peran dicabut.', 'success')
      setRevokeTarget(null)
      setRevokeReason('')
      qc.invalidateQueries({ queryKey: ['users-rbac'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  if (q.isLoading) return <Card className="p-5 text-sm text-[var(--muted)]">Memuat konfigurasi hak akses dinamis…</Card>
  if (q.isError || !q.data) return <QueryError message={(q.error as Error | null)?.message} onRetry={() => q.refetch()} />

  if (!q.data.ready) {
    return (
      <Card className="space-y-2 border-amber-500/40 bg-amber-500/5 p-5 text-sm">
        <div className="font-bold text-amber-700 dark:text-amber-300">RBAC Checklist Dinamis Belum Dimigrasi</div>
        <p className="text-[var(--muted)]">Jalankan migrasi tenant untuk mengaktifkan pengaturan centang fitur per peran:</p>
        <code className="block rounded-lg bg-black/10 px-3 py-2 text-xs">php scripts/migrate_nos_rbac.php --db=nos_t_demo --apply</code>
      </Card>
    )
  }

  const { catalog, roles, assignments, users } = q.data
  const catalogEntries = Object.entries(catalog)
  const togglePerm = (key: string) => {
    if (!editingRole) return
    const has = editingRole.permissions.includes(key)
    setEditingRole({ ...editingRole, permissions: has ? editingRole.permissions.filter((p) => p !== key) : [...editingRole.permissions, key] })
  }

  const submitAssign = (e: FormEvent) => {
    e.preventDefault()
    if (!userId || !roleId) { toast('Pilih pengguna dan peran terlebih dahulu.', 'error'); return }
    assignMut.mutate()
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex gap-2">
          <Button size="sm" variant={subtab === 'assign' ? 'primary' : 'outline'} onClick={() => setSubtab('assign')}>
            <UserCheck size={14} /> Penugasan Peran ({assignments.filter((a) => a.status === 'active').length})
          </Button>
          <Button size="sm" variant={subtab === 'roles' ? 'primary' : 'outline'} onClick={() => setSubtab('roles')}>
            <CheckSquare size={14} /> Checklist Peran ({roles.length})
          </Button>
        </div>
        {subtab === 'roles' && (
          <Button size="sm" onClick={() => setEditingRole({ id: null, code: '', name: '', description: '', permissions: [] })}>
            <Plus size={14} /> Buat Peran Baru
          </Button>
        )}
      </div>

      {subtab === 'assign' && (
        <div className="grid gap-4 lg:grid-cols-3">
          <Card className="p-4">
            <CardHeader>Tugaskan Peran (Permanen / Sementara)</CardHeader>
            <form onSubmit={submitAssign} className="mt-3 space-y-3 text-xs">
              <div>
                <label className="font-semibold">Pengguna *</label>
                <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={userId} onChange={(e) => setUserId(Number(e.target.value))}>
                  <option value={0}>Pilih pengguna</option>
                  {users.map((u) => <option key={u.id} value={u.id}>{`${u.first_name} ${u.last_name}`.trim() || u.username} (@{u.username})</option>)}
                </select>
              </div>
              <div>
                <label className="font-semibold">Peran / Tim *</label>
                <select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={roleId} onChange={(e) => setRoleId(Number(e.target.value))}>
                  <option value={0}>Pilih peran</option>
                  {roles.filter((r) => Number(r.is_active) === 1).map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                </select>
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div><label className="font-semibold">Mulai (Opsional)</label><Input type="datetime-local" value={validFrom} onChange={(e) => setValidFrom(e.target.value)} /></div>
                <div><label className="font-semibold">Berakhir (Opsional)</label><Input type="datetime-local" value={validUntil} onChange={(e) => setValidUntil(e.target.value)} /></div>
              </div>
              <Button type="submit" className="w-full" disabled={assignMut.isPending}>{assignMut.isPending ? 'Menyimpan…' : 'Simpan Penugasan'}</Button>
            </form>
          </Card>

          <Card className="p-4 lg:col-span-2">
            <CardHeader>Daftar Penugasan Aktif & Riwayat</CardHeader>
            <div className="mt-3 space-y-2">
              {assignments.length === 0 && <p className="text-sm text-[var(--muted)]">Belum ada penugasan peran dinamis.</p>}
              {assignments.map((a) => (
                <div key={a.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] p-3 text-sm">
                  <div>
                    <div className="font-bold">{`${a.first_name} ${a.last_name}`.trim() || a.username} <span className="text-xs font-normal text-[var(--muted)]">(@{a.username})</span></div>
                    <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-[var(--muted)]">
                      <Badge tone={a.status === 'active' ? 'success' : 'neutral'}>{a.role_name}</Badge>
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
          {roles.map((r) => (
            <Card key={r.id} className="flex flex-col justify-between p-4">
              <div>
                <div className="flex items-center justify-between gap-2">
                  <div className="font-bold">{r.name}</div>
                  <Badge tone={Number(r.is_system) === 1 ? 'info' : 'neutral'}>{Number(r.is_system) === 1 ? 'Template' : 'Kustom'}</Badge>
                </div>
                <p className="mt-1 text-xs text-[var(--muted)]">{r.description || r.code}</p>
                <div className="mt-2 flex flex-wrap gap-1">
                  {r.permissions.map((p) => <Badge key={p} tone="neutral">{p}</Badge>)}
                </div>
              </div>
              <div className="mt-3 flex justify-end">
                <Button size="sm" variant="outline" onClick={() => setEditingRole({ id: r.id, code: r.code, name: r.name, description: r.description || '', permissions: [...r.permissions] })}>
                  <ShieldCheck size={13} /> Atur Checklist Fitur
                </Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      {editingRole && (
        <Dialog open onClose={() => setEditingRole(null)} title={editingRole.id ? `Checklist Fitur: ${editingRole.name}` : 'Buat Peran Baru'}>
          <div className="max-h-[70vh] space-y-3 overflow-y-auto pr-1 text-sm">
            <div><label className="text-xs font-semibold">Nama Peran *</label><Input value={editingRole.name} onChange={(e) => setEditingRole({ ...editingRole, name: e.target.value })} /></div>
            <div><label className="text-xs font-semibold">Deskripsi</label><Input value={editingRole.description} onChange={(e) => setEditingRole({ ...editingRole, description: e.target.value })} /></div>
            <div className="space-y-1.5 rounded-xl border border-[var(--border)] p-3">
              <div className="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">Centang Fitur yang Dibuka untuk Peran Ini</div>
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
            <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
              <Button variant="outline" onClick={() => setEditingRole(null)}>Batal</Button>
              <Button onClick={() => saveRoleMut.mutate()} disabled={saveRoleMut.isPending}>{saveRoleMut.isPending ? 'Menyimpan…' : 'Simpan Checklist'}</Button>
            </div>
          </div>
        </Dialog>
      )}

      {revokeTarget && (
        <Dialog open onClose={() => setRevokeTarget(null)} title={`Cabut Penugasan: ${revokeTarget.first_name || revokeTarget.username}`}>
          <div className="space-y-3 text-sm">
            <div><label className="text-xs font-semibold">Alasan Pencabutan *</label><Input value={revokeReason} onChange={(e) => setRevokeReason(e.target.value)} placeholder="Contoh: Masa tugas selesai" /></div>
            <div className="flex justify-end gap-2">
              <Button variant="outline" onClick={() => setRevokeTarget(null)}>Batal</Button>
              <Button variant="danger" onClick={() => revokeMut.mutate()} disabled={revokeMut.isPending || !revokeReason.trim()}>Cabut</Button>
            </div>
          </div>
        </Dialog>
      )}
    </div>
  )
}
