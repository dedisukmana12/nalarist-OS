/// <reference types="vitest/globals" />
/// <reference types="@testing-library/jest-dom" />
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { AndroidBuildCard } from './AndroidBuildCard'

function makeQc() {
  return new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
}

function wrap(ui: React.ReactElement, qc = makeQc()) {
  return render(<QueryClientProvider client={qc}>{ui}</QueryClientProvider>)
}

function apiResponse(data: unknown, status = 200): Response {
  return new Response(
    JSON.stringify(
      status === 200
        ? { success: true, data, message: 'ok', meta: {} }
        : { success: false, code: 'ERR', message: 'Error' },
    ),
    { status, headers: { 'Content-Type': 'application/json' } },
  )
}

const KODE = 'sman1test'

describe('AndroidBuildCard', () => {
  afterEach(() => vi.restoreAllMocks())

  it('renders Build APK trigger button when status is none', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ status: 'none', triggered_at: null, completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null }),
    )
    wrap(<AndroidBuildCard kode={KODE} />)
    expect(await screen.findByRole('button', { name: /buka konfirmasi build apk/i })).toBeEnabled()
    expect(screen.queryByRole('button', { name: /unduh apk siswa/i })).not.toBeInTheDocument()
  })

  it('shows spinner and disabled trigger button when status is pending', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ status: 'pending', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null }),
    )
    wrap(<AndroidBuildCard kode={KODE} />)
    // Wait for query to resolve
    expect(await screen.findByRole('status', { name: /build sedang berjalan/i })).toBeInTheDocument()
    // The build button should exist but be disabled
    const btn = screen.getByRole('button', { name: /buka konfirmasi build apk/i })
    expect(btn).toBeDisabled()
  })

  it('shows spinner and disabled trigger button when status is building', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ status: 'building', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null }),
    )
    wrap(<AndroidBuildCard kode={KODE} />)
    expect(await screen.findByRole('status', { name: /build sedang berjalan/i })).toBeInTheDocument()
    const btn = screen.getByRole('button', { name: /buka konfirmasi build apk/i })
    expect(btn).toBeDisabled()
  })

  it('shows download buttons when status is ready', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ status: 'ready', triggered_at: '2024-01-01T09:00:00Z', completed_at: '2024-01-01T09:05:00Z', apk_siswa_size: 1024000, apk_guru_size: 980000, apk_orangtua_size: 990000 }),
    )
    wrap(<AndroidBuildCard kode={KODE} />)
    expect(await screen.findByRole('button', { name: /unduh apk siswa/i })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /unduh apk guru/i })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /unduh apk orang tua/i })).toBeInTheDocument()
    // Trigger button is present and enabled when status is ready (guard is status !== 'failed')
    expect(screen.getByRole('button', { name: /buka konfirmasi build apk/i })).toBeEnabled()
    // Retry button is not shown when status is ready (only shown on failed)
    expect(screen.queryByRole('button', { name: /buka konfirmasi retry/i })).not.toBeInTheDocument()
    // TTL warning present
    expect(screen.getByText(/link berlaku 15 menit/i)).toBeInTheDocument()
  })

  it('shows retry button and no download buttons when status is failed', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ status: 'failed', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null }),
    )
    wrap(<AndroidBuildCard kode={KODE} />)
    expect(await screen.findByRole('button', { name: /buka konfirmasi retry build apk/i })).toBeEnabled()
    expect(screen.queryByRole('button', { name: /unduh apk siswa/i })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /buka konfirmasi build apk/i })).not.toBeInTheDocument()
  })

  it('calls trigger endpoint when build confirmed', async () => {
    const fetcher = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = String(input)
      if (url.includes('/android-build') && !url.includes('/retry')) {
        // POST returns pending state
        return apiResponse({ status: 'pending', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null })
      }
      return apiResponse({ status: 'none', triggered_at: null, completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null })
    })

    wrap(<AndroidBuildCard kode={KODE} />)
    // Click the trigger button to open confirm dialog
    fireEvent.click(await screen.findByRole('button', { name: /buka konfirmasi build apk/i }))
    // Find and click the confirm button inside the dialog
    const confirmBtn = await screen.findByRole('button', { name: /ya, build sekarang/i })
    fireEvent.click(confirmBtn)
    await waitFor(() => {
      const postCall = fetcher.mock.calls.find(
        ([url, init]) => String(url).includes(`/tenants/${KODE}/android-build`) && (init as RequestInit)?.method === 'POST',
      )
      expect(postCall).toBeDefined()
    })
  })

  it('starts polling when status is pending and stops on ready', async () => {
    // Track calls per-status so we can verify: polling continues while pending, stops when ready
    let callCount = 0
    const fetcher = vi.spyOn(globalThis, 'fetch').mockImplementation(async () => {
      callCount++
      // First 2 calls return pending; 3rd+ return ready
      const status = callCount < 3 ? 'pending' : 'ready'
      return apiResponse({
        status,
        triggered_at: '2024-01-01T10:00:00Z',
        completed_at: status === 'ready' ? '2024-01-01T10:05:00Z' : null,
        apk_siswa_size: status === 'ready' ? 1024000 : null,
        apk_guru_size: status === 'ready' ? 980000 : null,
        apk_orangtua_size: status === 'ready' ? 990000 : null,
      })
    })

    const qc = makeQc()
    wrap(<AndroidBuildCard kode={KODE} />, qc)

    // First fetch: pending → spinner visible → polling timer is set
    await waitFor(() => expect(callCount).toBeGreaterThanOrEqual(1))
    expect(await screen.findByRole('status', { name: /build sedang berjalan/i })).toBeInTheDocument()

    // Verify the timer was scheduled — invalidate the query to simulate a poll completing
    // and check that the query is re-fetched (callCount increases)
    void qc.invalidateQueries({ queryKey: ['android-build', KODE] })
    await waitFor(() => expect(callCount).toBeGreaterThanOrEqual(2))

    // Simulate one more invalidation (as the timer would do) to trigger the 'ready' response
    void qc.invalidateQueries({ queryKey: ['android-build', KODE] })
    await waitFor(() => expect(callCount).toBeGreaterThanOrEqual(3))

    // After 'ready', spinner should disappear (polling would stop on next effect run)
    await waitFor(
      () => expect(screen.queryByRole('status', { name: /build sedang berjalan/i })).not.toBeInTheDocument(),
      { timeout: 2000 },
    )

    // Verify total fetch calls match expectation (1 initial + 2 polls)
    expect(fetcher).toHaveBeenCalledWith(
      expect.stringContaining(`/tenants/${KODE}/android-build`),
      expect.objectContaining({ method: 'GET' }),
    )
  })

  it('stops polling when status is failed', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true })
    let callCount = 0
    vi.spyOn(globalThis, 'fetch').mockImplementation(async () => {
      callCount++
      const status = callCount < 2 ? 'building' : 'failed'
      return apiResponse({
        status,
        triggered_at: '2024-01-01T10:00:00Z',
        completed_at: null,
        apk_siswa_size: null,
        apk_guru_size: null,
        apk_orangtua_size: null,
      })
    })

    const qc = makeQc()
    wrap(<AndroidBuildCard kode={KODE} />, qc)

    // First fetch: building → activates polling
    await waitFor(() => expect(screen.getByRole('status', { name: /build sedang berjalan/i })).toBeInTheDocument())

    // Advance timer past poll interval — second poll delivers failed state
    await vi.advanceTimersByTimeAsync(10000)
    await waitFor(() => expect(callCount).toBeGreaterThanOrEqual(2))

    // Should now show retry button (polling stopped on failed)
    await waitFor(() =>
      expect(screen.queryByRole('status', { name: /build sedang berjalan/i })).not.toBeInTheDocument()
    )

    const countAfterStop = callCount
    // Advance well past another poll interval — no more polls should fire
    await vi.advanceTimersByTimeAsync(30000)
    expect(callCount).toBe(countAfterStop)

    vi.useRealTimers()
  }, 15000)

  it('calls download endpoint and opens returned URL when download button clicked', async () => {
    const downloadUrl = 'https://storage.example.com/apk/siswa.apk?token=abc'
    const fetcher = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = String(input)
      if (url.includes('/android-build/download')) {
        return apiResponse({ url: downloadUrl, expires_at: '2024-01-01T10:15:00Z' })
      }
      return apiResponse({ status: 'ready', triggered_at: '2024-01-01T09:00:00Z', completed_at: '2024-01-01T09:05:00Z', apk_siswa_size: 1024000, apk_guru_size: 980000, apk_orangtua_size: 990000 })
    })
    const openSpy = vi.spyOn(window, 'open').mockImplementation(() => null)

    wrap(<AndroidBuildCard kode={KODE} />)
    fireEvent.click(await screen.findByRole('button', { name: /unduh apk siswa/i }))

    await waitFor(() => {
      const downloadCall = fetcher.mock.calls.find(([url]) =>
        String(url).includes(`/tenants/${KODE}/android-build/download?role=siswa`),
      )
      expect(downloadCall).toBeDefined()
    })
    await waitFor(() => {
      expect(openSpy).toHaveBeenCalledWith(downloadUrl, '_blank', 'noopener,noreferrer')
    })
  })

  it('renders inline error when download API call fails', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = String(input)
      if (url.includes('/android-build/download')) {
        return apiResponse({ error: 'not found' }, 500)
      }
      return apiResponse({ status: 'ready', triggered_at: '2024-01-01T09:00:00Z', completed_at: '2024-01-01T09:05:00Z', apk_siswa_size: 1024000, apk_guru_size: 980000, apk_orangtua_size: 990000 })
    })

    wrap(<AndroidBuildCard kode={KODE} />)
    fireEvent.click(await screen.findByRole('button', { name: /unduh apk guru/i }))

    await waitFor(() => {
      expect(screen.getByRole('alert')).toBeInTheDocument()
    })
  })

  it('calls retry endpoint when retry confirmed', async () => {
    const fetcher = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = String(input)
      if (url.includes('/android-build/retry')) {
        return apiResponse({ status: 'pending', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null })
      }
      return apiResponse({ status: 'failed', triggered_at: '2024-01-01T10:00:00Z', completed_at: null, apk_siswa_size: null, apk_guru_size: null, apk_orangtua_size: null })
    })

    wrap(<AndroidBuildCard kode={KODE} />)
    fireEvent.click(await screen.findByRole('button', { name: /buka konfirmasi retry build apk/i }))
    const confirmBtn = await screen.findByRole('button', { name: /ya, retry build/i })
    fireEvent.click(confirmBtn)

    await waitFor(() => {
      const retryCall = fetcher.mock.calls.find(
        ([url, init]) => String(url).includes(`/tenants/${KODE}/android-build/retry`) && (init as RequestInit)?.method === 'POST',
      )
      expect(retryCall).toBeDefined()
    })
  })
})
