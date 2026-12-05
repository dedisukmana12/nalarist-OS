/**
 * CBT V2 Main Page
 * Feature-flag aware entry point for CBT V2 with Kurikulum Merdeka
 */

import { useState } from 'react'
import { AlertTriangle } from 'lucide-react'
import BankSoalManager from './BankSoalManager'
import type { BootstrapData } from '../../types/api'

interface CbtV2PageProps {
  boot: BootstrapData
}

export default function CbtV2Page({ boot }: CbtV2PageProps) {
  const [activeTab, setActiveTab] = useState<'banks' | 'schedules' | 'results' | 'analytics'>('banks')

  // Feature flag check (placeholder - akan diganti dengan actual backend check)
  const cbtV2Enabled = false // TODO: Get from backend feature flags

  if (!cbtV2Enabled) {
    return (
      <div className="mx-auto mt-16 max-w-2xl">
        <div className="rounded-lg border border-orange-200 bg-orange-50 p-6">
          <div className="mb-2 flex items-center gap-2 font-semibold text-orange-800">
            <AlertTriangle size={20} />
            CBT V2 Belum Aktif
          </div>
          <p className="mb-4 text-sm text-orange-700">
            Fitur CBT V2 dengan dukungan Kurikulum Merdeka masih dalam pengembangan dan belum diaktifkan untuk
            tenant ini.
          </p>
          <p className="text-sm text-orange-700">
            Untuk menggunakan CBT saat ini, silakan akses menu{' '}
            <a href="/app/cbt" className="font-semibold underline">
              CBT (Versi Lama)
            </a>
            .
          </p>
          <div className="mt-4 rounded-lg bg-white p-4 text-sm">
            <div className="mb-2 font-semibold text-gray-800">Fitur CBT V2 yang akan datang:</div>
            <ul className="list-inside list-disc space-y-1 text-gray-700">
              <li>Bank soal dengan Capaian Pembelajaran (CP)</li>
              <li>Profil Pelajar Pancasila tagging</li>
              <li>Kriteria penilaian Kurikulum Merdeka (BB, MB, BSH, SB)</li>
              <li>Upload media dengan tenant isolation</li>
              <li>Analytics per CP dan Profil Pelajar</li>
              <li>Auto-grading dengan AI</li>
            </ul>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6 p-6">
      {/* Header */}
      <div>
        <h1 className="text-3xl font-bold text-[var(--text)]">CBT V2 — Kurikulum Merdeka</h1>
        <p className="text-[var(--muted)]">
          Sistem ujian berbasis komputer dengan dukungan Capaian Pembelajaran dan Profil Pelajar Pancasila
        </p>
      </div>

      {/* Beta Badge */}
      <div className="rounded-lg border border-blue-200 bg-blue-50 p-4">
        <div className="flex items-center gap-2">
          <span className="rounded bg-blue-600 px-2 py-1 text-xs font-bold uppercase text-white">Beta</span>
          <span className="text-sm font-medium text-blue-800">
            CBT V2 masih dalam tahap pengembangan. Gunakan dengan hati-hati dan laporkan bug yang ditemukan.
          </span>
        </div>
      </div>

      {/* Tabs */}
      <div className="border-b border-[var(--border)]">
        <div className="flex gap-1">
          <button
            onClick={() => setActiveTab('banks')}
            className={`rounded-t-lg px-6 py-3 font-semibold transition-colors ${
              activeTab === 'banks'
                ? 'border-b-2 border-teal-nos bg-[var(--surface)] text-teal-nos'
                : 'text-[var(--muted)] hover:text-[var(--text)]'
            }`}
          >
            Bank Soal
          </button>
          <button
            onClick={() => setActiveTab('schedules')}
            disabled
            className={`rounded-t-lg px-6 py-3 font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 ${
              activeTab === 'schedules'
                ? 'border-b-2 border-teal-nos bg-[var(--surface)] text-teal-nos'
                : 'text-[var(--muted)] hover:text-[var(--text)]'
            }`}
          >
            Jadwal Ujian
            <span className="ml-2 rounded bg-gray-200 px-2 py-0.5 text-xs">Phase 3</span>
          </button>
          <button
            onClick={() => setActiveTab('results')}
            disabled
            className={`rounded-t-lg px-6 py-3 font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 ${
              activeTab === 'results'
                ? 'border-b-2 border-teal-nos bg-[var(--surface)] text-teal-nos'
                : 'text-[var(--muted)] hover:text-[var(--text)]'
            }`}
          >
            Hasil & Laporan
            <span className="ml-2 rounded bg-gray-200 px-2 py-0.5 text-xs">Phase 4</span>
          </button>
          <button
            onClick={() => setActiveTab('analytics')}
            disabled
            className={`rounded-t-lg px-6 py-3 font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 ${
              activeTab === 'analytics'
                ? 'border-b-2 border-teal-nos bg-[var(--surface)] text-teal-nos'
                : 'text-[var(--muted)] hover:text-[var(--text)]'
            }`}
          >
            Analytics
            <span className="ml-2 rounded bg-gray-200 px-2 py-0.5 text-xs">Phase 5</span>
          </button>
        </div>
      </div>

      {/* Tab Content */}
      <div>
        {activeTab === 'banks' && <BankSoalManager />}
        {activeTab === 'schedules' && (
          <div className="rounded-lg border border-dashed border-[var(--border)] p-8 text-center">
            <div className="text-[var(--muted)]">Jadwal Ujian akan tersedia di Phase 3</div>
          </div>
        )}
        {activeTab === 'results' && (
          <div className="rounded-lg border border-dashed border-[var(--border)] p-8 text-center">
            <div className="text-[var(--muted)]">Hasil & Laporan akan tersedia di Phase 4</div>
          </div>
        )}
        {activeTab === 'analytics' && (
          <div className="rounded-lg border border-dashed border-[var(--border)] p-8 text-center">
            <div className="text-[var(--muted)]">Analytics akan tersedia di Phase 5</div>
          </div>
        )}
      </div>
    </div>
  )
}
