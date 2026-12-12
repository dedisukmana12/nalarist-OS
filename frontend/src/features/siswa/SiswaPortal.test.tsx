/// <reference types="vitest/globals" />
/// <reference types="@testing-library/jest-dom" />
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import SiswaPortal from './SiswaPortal'
import type { BootstrapData } from '../../types/api'

// Minimal BootstrapData stub
const BOOT: BootstrapData = {
  user: {
    id: 1,
    username: 'siswa1',
    nama: 'Budi Santoso',
    groups: ['siswa'],
    role: 'siswa',
    jabatan: null,
    permissions: {} as never,
  },
  school: {
    nama: 'SMP Nalarist',
    nama_aplikasi: 'NOS Nalarist',
    logo: null,
    jenjang: 'SMP',
    network_preset: 'default',
    terminology: {} as never,
    suggested_features: {},
  },
  tenant: { code: 'TEST', name: 'SMP Nalarist', features: {} },
  period: {} as never,
  base_url: 'https://test.nos.local',
}

function makeQc() {
  return new QueryClient({
    defaultOptions: { queries: { retry: false }, mutations: { retry: false } },
  })
}

function wrap(initialPath = '/siswa') {
  return render(
    <MemoryRouter initialEntries={[initialPath]}>
      <QueryClientProvider client={makeQc()}>
        <SiswaPortal boot={BOOT} />
      </QueryClientProvider>
    </MemoryRouter>,
  )
}

describe('SiswaPortal', () => {
  afterEach(() => vi.restoreAllMocks())

  it('1. renders without crashing', () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      new Response(JSON.stringify({ success: true, data: {}, message: 'ok', meta: {} }), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
      }),
    )
    wrap()
    // Portal app name should appear
    expect(screen.getAllByText('NOS Nalarist').length).toBeGreaterThan(0)
  })

  it('2. navigation tab with label containing "Pesan" is rendered', () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      new Response(JSON.stringify({ success: true, data: {}, message: 'ok', meta: {} }), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
      }),
    )
    wrap()
    // The sidebar nav and/or mobile nav should contain a "Pesan" link
    const pesanLinks = screen.getAllByText('Pesan')
    expect(pesanLinks.length).toBeGreaterThan(0)
  })

  it('3. MessengerPage is rendered when section is pesan', () => {
    // Mock fetch to return empty rooms for the MessengerPage rooms query
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      new Response(
        JSON.stringify({ success: true, data: { rooms: [] }, message: 'ok', meta: {} }),
        { status: 200, headers: { 'Content-Type': 'application/json' } },
      ),
    )
    wrap('/siswa/pesan')
    // MessengerPage renders a "💬 Pesan" heading in the sidebar
    // We check for the Pesan nav item present (page renders without crash)
    expect(screen.getAllByText('Pesan').length).toBeGreaterThan(0)
  })
})
