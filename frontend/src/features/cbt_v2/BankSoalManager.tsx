/**
 * Bank Soal Manager Component
 * Manages question banks with Kurikulum Merdeka support
 */

import { useState } from 'react'
import { Plus, Search, Filter, Trash2, Edit, Eye } from 'lucide-react'
import { useBanks, useDeleteBank } from './hooks'
import type { BankSoalFilters, Kurikulum, Jenjang } from './types'

export default function BankSoalManager() {
  const [filters, setFilters] = useState<BankSoalFilters>({
    page: 1,
    limit: 20,
  })
  const [showFilters, setShowFilters] = useState(false)
  const [searchQuery, setSearchQuery] = useState('')

  const { data, isLoading, error } = useBanks(filters)
  const deleteBank = useDeleteBank()

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault()
    setFilters((prev) => ({ ...prev, search: searchQuery, page: 1 }))
  }

  const handleDelete = async (id: number, nama: string) => {
    if (
      !window.confirm(
        `Yakin ingin menghapus bank soal "${nama}"?\n\nSemua soal di dalamnya akan ikut terhapus (soft delete).`
      )
    ) {
      return
    }
    try {
      await deleteBank.mutateAsync({ id })
      alert('Bank soal berhasil dihapus')
    } catch (err) {
      alert(`Gagal menghapus: ${(err as Error).message}`)
    }
  }

  if (error) {
    return (
      <div className="rounded-lg border border-red-200 bg-red-50 p-4">
        <div className="font-semibold text-red-800">Gagal memuat bank soal</div>
        <div className="text-sm text-red-600">{(error as Error).message}</div>
      </div>
    )
  }

  return (
    <div className="space-y-4">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-2xl font-bold text-[var(--text)]">Bank Soal CBT V2</h2>
          <p className="text-sm text-[var(--muted)]">Kelola bank soal dengan Kurikulum Merdeka</p>
        </div>
        <button className="flex items-center gap-2 rounded-lg bg-teal-nos px-4 py-2 font-semibold text-white hover:bg-teal-700">
          <Plus size={18} />
          Buat Bank Soal
        </button>
      </div>

      {/* Search & Filters */}
      <div className="flex gap-2">
        <form onSubmit={handleSearch} className="flex flex-1 gap-2">
          <div className="relative flex-1">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" size={18} />
            <input
              type="text"
              placeholder="Cari bank soal..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] py-2 pl-10 pr-4 text-sm focus:border-teal-nos focus:outline-none"
            />
          </div>
          <button
            type="submit"
            className="rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2 font-medium hover:bg-[var(--hover)]"
          >
            Cari
          </button>
        </form>
        <button
          onClick={() => setShowFilters(!showFilters)}
          className="flex items-center gap-2 rounded-lg border border-[var(--border)] bg-[var(--surface)] px-4 py-2 font-medium hover:bg-[var(--hover)]"
        >
          <Filter size={18} />
          Filter
        </button>
      </div>

      {/* Filter Panel */}
      {showFilters && (
        <div className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-4">
          <div className="grid grid-cols-4 gap-4">
            <div>
              <label className="mb-1 block text-sm font-medium">Kurikulum</label>
              <select
                value={filters.kurikulum || ''}
                onChange={(e) =>
                  setFilters((prev) => ({ ...prev, kurikulum: e.target.value as Kurikulum, page: 1 }))
                }
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="">Semua</option>
                <option value="MERDEKA">Kurikulum Merdeka</option>
                <option value="K13">Kurikulum 2013</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-sm font-medium">Jenjang</label>
              <select
                value={filters.jenjang || ''}
                onChange={(e) => setFilters((prev) => ({ ...prev, jenjang: e.target.value as Jenjang, page: 1 }))}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              >
                <option value="">Semua</option>
                <option value="SD">SD</option>
                <option value="SMP">SMP</option>
                <option value="SMA">SMA</option>
                <option value="SMK">SMK</option>
              </select>
            </div>
            <div>
              <label className="mb-1 block text-sm font-medium">Kelas</label>
              <input
                type="text"
                placeholder="e.g., 7,8,9"
                value={filters.kelas || ''}
                onChange={(e) => setFilters((prev) => ({ ...prev, kelas: e.target.value, page: 1 }))}
                className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm"
              />
            </div>
            <div className="flex items-end">
              <button
                onClick={() =>
                  setFilters({
                    page: 1,
                    limit: 20,
                  })
                }
                className="w-full rounded-lg border border-[var(--border)] px-3 py-2 text-sm font-medium hover:bg-[var(--hover)]"
              >
                Reset Filter
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Loading State */}
      {isLoading && (
        <div className="space-y-3">
          {[1, 2, 3].map((i) => (
            <div key={i} className="h-24 animate-pulse rounded-lg bg-[var(--surface)]" />
          ))}
        </div>
      )}

      {/* Bank List */}
      {data && (
        <>
          <div className="space-y-3">
            {data.banks.length === 0 ? (
              <div className="rounded-lg border border-dashed border-[var(--border)] p-8 text-center">
                <div className="text-[var(--muted)]">
                  {filters.search || filters.kurikulum || filters.jenjang
                    ? 'Tidak ada bank soal yang sesuai filter'
                    : 'Belum ada bank soal. Klik "Buat Bank Soal" untuk memulai.'}
                </div>
              </div>
            ) : (
              data.banks.map((bank) => (
                <div
                  key={bank.id}
                  className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-4 hover:border-teal-nos"
                >
                  <div className="flex items-start justify-between">
                    <div className="flex-1">
                      <div className="mb-1 flex items-center gap-2">
                        <h3 className="font-semibold text-[var(--text)]">{bank.nama}</h3>
                        <span className="rounded bg-teal-100 px-2 py-0.5 text-xs font-medium text-teal-800">
                          {bank.kurikulum}
                        </span>
                        {bank.fase && (
                          <span className="rounded bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800">
                            Fase {bank.fase}
                          </span>
                        )}
                      </div>
                      <div className="mb-2 text-sm text-[var(--muted)]">
                        {bank.mapel_nama} • {bank.jenjang} Kelas {bank.kelas}
                      </div>
                      {bank.deskripsi && <p className="mb-2 text-sm text-[var(--text)]">{bank.deskripsi}</p>}
                      <div className="flex gap-4 text-sm">
                        <span>
                          <span className="font-semibold">{bank.total_soal}</span> soal
                        </span>
                        {bank.breakdown && (
                          <>
                            <span className="text-[var(--muted)]">
                              PG: {bank.breakdown.pilihan_ganda}
                            </span>
                            <span className="text-[var(--muted)]">Essay: {bank.breakdown.essay}</span>
                            <span className="text-[var(--muted)]">
                              Jodohkan: {bank.breakdown.menjodohkan}
                            </span>
                          </>
                        )}
                      </div>
                    </div>
                    <div className="flex gap-2">
                      <button
                        title="Lihat Detail"
                        className="rounded-lg border border-[var(--border)] p-2 hover:bg-[var(--hover)]"
                      >
                        <Eye size={18} />
                      </button>
                      <button
                        title="Edit"
                        className="rounded-lg border border-[var(--border)] p-2 hover:bg-[var(--hover)]"
                      >
                        <Edit size={18} />
                      </button>
                      <button
                        title="Hapus"
                        onClick={() => handleDelete(bank.id, bank.nama)}
                        disabled={deleteBank.isPending}
                        className="rounded-lg border border-red-200 p-2 text-red-600 hover:bg-red-50 disabled:opacity-50"
                      >
                        <Trash2 size={18} />
                      </button>
                    </div>
                  </div>
                </div>
              ))
            )}
          </div>

          {/* Pagination */}
          {data.pagination.pages > 1 && (
            <div className="flex items-center justify-between">
              <div className="text-sm text-[var(--muted)]">
                Menampilkan {(data.pagination.page - 1) * data.pagination.limit + 1} -{' '}
                {Math.min(data.pagination.page * data.pagination.limit, data.pagination.total)} dari{' '}
                {data.pagination.total} bank soal
              </div>
              <div className="flex gap-2">
                <button
                  onClick={() => setFilters((prev) => ({ ...prev, page: prev.page! - 1 }))}
                  disabled={data.pagination.page === 1}
                  className="rounded-lg border border-[var(--border)] px-4 py-2 text-sm font-medium disabled:opacity-50"
                >
                  Sebelumnya
                </button>
                <div className="flex items-center gap-1">
                  {Array.from({ length: Math.min(5, data.pagination.pages) }, (_, i) => {
                    const page = i + 1
                    return (
                      <button
                        key={page}
                        onClick={() => setFilters((prev) => ({ ...prev, page }))}
                        className={`rounded-lg px-3 py-2 text-sm font-medium ${
                          page === data.pagination.page
                            ? 'bg-teal-nos text-white'
                            : 'border border-[var(--border)] hover:bg-[var(--hover)]'
                        }`}
                      >
                        {page}
                      </button>
                    )
                  })}
                </div>
                <button
                  onClick={() => setFilters((prev) => ({ ...prev, page: prev.page! + 1 }))}
                  disabled={data.pagination.page === data.pagination.pages}
                  className="rounded-lg border border-[var(--border)] px-4 py-2 text-sm font-medium disabled:opacity-50"
                >
                  Berikutnya
                </button>
              </div>
            </div>
          )}
        </>
      )}
    </div>
  )
}
