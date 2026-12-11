import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import SaasOwnerPage from '../features/saasowner/SaasOwnerPage'

function jsonResponse(data: unknown, status = 200): Response {
  return new Response(JSON.stringify(status === 200
    ? { success: true, data, message: 'Pemulihan dimulai.', meta: {} }
    : { success: false, code: 'UNAUTHENTICATED', message: 'Belum login.' }), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

describe('SaasOwnerPage password recovery', () => {
  it('shows the pairing QR and advances to OTP only after the Bridge is connected', async () => {
    let resolveStatus: ((response: Response) => void) | undefined
    const statusResponse = new Promise<Response>((resolve) => { resolveStatus = resolve })
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = String(input)
      if (url.endsWith('/saasowner/bootstrap')) return jsonResponse({}, 401)
      if (url.endsWith('/saasowner/forgot-password/request')) {
        return jsonResponse({ state: 'pairing', qr: 'pairing-payload', challenge_token: 'session-challenge' })
      }
      if (url.endsWith('/saasowner/forgot-password/status')) return statusResponse
      throw new Error('Unexpected API request')
    })
    const previousQrCode = window.qrcode
    window.qrcode = () => ({
      addData: vi.fn(),
      make: vi.fn(),
      createSvgTag: () => '<svg xmlns="http://www.w3.org/2000/svg"><path d="M0,0" fill="black"/></svg>',
    })
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })

    try {
      render(<QueryClientProvider client={queryClient}><SaasOwnerPage /></QueryClientProvider>)
      fireEvent.change(screen.getByPlaceholderText('Username internal'), { target: { value: 'owner' } })
      fireEvent.click(await screen.findByRole('button', { name: 'Lupa Password?' }))
      fireEvent.change(screen.getByPlaceholderText('Nomor WhatsApp terdaftar (62851... / 0851...)'), { target: { value: '6281234567890' } })
      fireEvent.click(screen.getByRole('button', { name: 'Lanjutkan pemulihan' }))

      expect(await screen.findByRole('img', { name: 'QR penautan WhatsApp khusus NOS' })).toBeInTheDocument()
      expect(screen.queryByText('pairing-payload')).not.toBeInTheDocument()
      await waitFor(() => expect(resolveStatus).toBeDefined())
      resolveStatus?.(jsonResponse({ state: 'otp_sent' }))
      expect(await screen.findByText('Masukkan kode OTP')).toBeInTheDocument()
      expect(screen.getByText('Kode OTP terkirim ke WhatsApp Owner terdaftar.')).toBeInTheDocument()
    } finally {
      window.qrcode = previousQrCode
      queryClient.clear()
      vi.restoreAllMocks()
    }
  })
})
