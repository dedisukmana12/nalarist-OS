/// <reference types="vitest/globals" />
/// <reference types="@testing-library/jest-dom" />
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, waitFor, fireEvent } from '@testing-library/react'
import { MessengerPage } from './MessengerPage'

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

const ROOM_1 = {
  id: 1,
  room_type: 'direct',
  context_type: 'wali_kelas',
  context_id: null,
  tahun_ajaran: '2026/2027',
  nama_room: 'Pak Hasan ↔ Bu Sari',
  created_at: '2026-07-01 08:00:00',
  unread_count: 2,
  last_message: {
    body_preview: 'Anak saya belum pulang',
    sent_at: '2026-07-10 15:30:00',
    sender_type: 'orangtua',
    sender_id: 5,
    is_emergency: 0,
  },
}

const ROOM_2 = {
  id: 2,
  room_type: 'direct',
  context_type: 'wali_kelas',
  context_id: null,
  tahun_ajaran: '2026/2027',
  nama_room: 'Bu Yani ↔ Pak Darto',
  created_at: '2026-07-01 08:00:00',
  unread_count: 0,
  last_message: null,
}

const MSG_NORMAL = {
  id: 10,
  room_id: 1,
  sender_type: 'guru',
  sender_id: 3,
  body: 'Halo, ada yang bisa dibantu?',
  is_emergency: 0,
  sent_at: '2026-07-10 14:00:00',
  read_at: '2026-07-10 14:05:00',
}

const MSG_EMERGENCY = {
  id: 11,
  room_id: 1,
  sender_type: 'orangtua',
  sender_id: 5,
  body: 'Anak saya belum pulang!',
  is_emergency: 1,
  sent_at: '2026-07-10 15:30:00',
  read_at: null,
}

describe('MessengerPage', () => {
  afterEach(() => vi.restoreAllMocks())

  it('1. renders without crashing and shows sidebar heading', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(apiResponse({ rooms: [] }))
    wrap(<MessengerPage />)
    expect(await screen.findByText('💬 Pesan')).toBeInTheDocument()
  })

  it('2. displays room list when data is available', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ rooms: [ROOM_1, ROOM_2] }),
    )
    wrap(<MessengerPage />)
    expect(await screen.findByText('Pak Hasan ↔ Bu Sari')).toBeInTheDocument()
    expect(await screen.findByText('Bu Yani ↔ Pak Darto')).toBeInTheDocument()
  })

  it('3. shows message thread when a room is selected', async () => {
    let callCount = 0
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (url) => {
      const u = String(url)
      callCount++
      if (u.includes('/messages')) {
        return apiResponse({ messages: [MSG_NORMAL] })
      }
      if (u.includes('/read')) {
        return apiResponse({ ok: true })
      }
      return apiResponse({ rooms: [ROOM_1] })
    })

    wrap(<MessengerPage />)
    const roomBtn = await screen.findByText('Pak Hasan ↔ Bu Sari')
    fireEvent.click(roomBtn)
    expect(await screen.findByText('Halo, ada yang bisa dibantu?')).toBeInTheDocument()
  })

  it('4. send message calls POST to rooms/{id}/messages/send', async () => {
    const fetchSpy = vi.spyOn(globalThis, 'fetch').mockImplementation(async (url) => {
      const u = String(url)
      if (u.includes('/messages') && !u.includes('send') && !u.includes('read')) {
        return apiResponse({ messages: [] })
      }
      if (u.includes('/read')) {
        return apiResponse({ ok: true })
      }
      if (u.includes('/send')) {
        return apiResponse({ message: { id: 99, body: 'Test kirim', is_emergency: 0 } })
      }
      return apiResponse({ rooms: [ROOM_1] })
    })

    wrap(<MessengerPage />)
    const roomBtn = await screen.findByText('Pak Hasan ↔ Bu Sari')
    fireEvent.click(roomBtn)

    // Wait for input area to appear
    const textarea = await screen.findByRole('textbox', { name: /isi pesan/i })
    fireEvent.change(textarea, { target: { value: 'Test kirim' } })

    const sendBtn = screen.getByRole('button', { name: /kirim pesan/i })
    fireEvent.click(sendBtn)

    await waitFor(() => {
      const urls = fetchSpy.mock.calls.map(([url]) => String(url))
      expect(urls.some((u) => u.includes('/send'))).toBe(true)
    })
  })

  it('5. badge shows unread count when unread_count > 0', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      apiResponse({ rooms: [ROOM_1] }), // ROOM_1 has unread_count: 2
    )
    wrap(<MessengerPage />)
    // Look for the badge — aria-label contains "2 pesan belum dibaca"
    const badge = await screen.findByLabelText(/2 pesan belum dibaca/i)
    expect(badge).toBeInTheDocument()
    expect(badge).toHaveTextContent('2')
  })

  it('6. emergency message is rendered with red-100 styling', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (url) => {
      const u = String(url)
      if (u.includes('/messages') && !u.includes('send') && !u.includes('read')) {
        return apiResponse({ messages: [MSG_EMERGENCY] })
      }
      if (u.includes('/read')) return apiResponse({ ok: true })
      return apiResponse({ rooms: [ROOM_1] })
    })

    wrap(<MessengerPage />)
    const roomBtn = await screen.findByText('Pak Hasan ↔ Bu Sari')
    fireEvent.click(roomBtn)

    // Emergency message body is rendered
    const emergencyBody = await screen.findByText('Anak saya belum pulang!')
    // The bubble container has bg-red-100 class
    const bubble = emergencyBody.closest('[class*="bg-red"]')
    expect(bubble).not.toBeNull()
  })
})
