import { render, screen, waitFor } from '@testing-library/react'
import { QrCodeView } from '../features/presensi/PresensiShared'

describe('QrCodeView', () => {
  it('renders QR markup safely without exposing its payload in accessible text', async () => {
    const previousQrCode = window.qrcode
    window.qrcode = () => ({
      addData: vi.fn(),
      make: vi.fn(),
      createSvgTag: () => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>private-pairing-payload</script><path d="M0,0" fill="black"/></svg>',
    })
    try {
      const { container } = render(<QrCodeView text="private-pairing-payload" ariaLabel="QR penautan WhatsApp khusus NOS" />)
      await waitFor(() => expect(container.querySelector('svg path')).toBeInTheDocument())
      expect(screen.getByRole('img', { name: 'QR penautan WhatsApp khusus NOS' })).toBeInTheDocument()
      expect(container.querySelector('script')).toBeNull()
      expect(container.querySelector('svg')?.hasAttribute('onload')).toBe(false)
      expect(container.textContent).not.toContain('private-pairing-payload')
    } finally {
      window.qrcode = previousQrCode
    }
  })
})
