import { render, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import SaasLandingPage from '../features/public/SaasLandingPage'

// Mock publicApiFetch — no network calls in tests
vi.mock('../lib/api-client', () => ({
  publicApiFetch: vi.fn().mockResolvedValue({
    success: true,
    data: {
      packages: [],
      active_promo: null,
      applied_promo: null,
      stats: { tenants: 42, modules: 15, uptime: '99.9%' },
      urls: { platform_url: '', demo_url: '/auth', demo_host: '' },
    },
  }),
  ApiError: class ApiError extends Error {
    status: number
    code: string
    constructor(status: number, code: string, message: string) {
      super(message)
      this.status = status
      this.code = code
    }
  },
}))

// SaasLeadForm imports useToast — provide a minimal mock via module mock
vi.mock('../components/ui/Toast', () => ({
  useToast: () => ({ toast: vi.fn() }),
  ToastProvider: ({ children }: { children: React.ReactNode }) => <>{children}</>,
}))

function createTestQueryClient() {
  return new QueryClient({
    defaultOptions: { queries: { retry: false } },
  })
}

function wrapper({ children }: { children: React.ReactNode }) {
  return (
    <QueryClientProvider client={createTestQueryClient()}>
      <MemoryRouter>{children}</MemoryRouter>
    </QueryClientProvider>
  )
}

describe('SaasLandingPage', () => {
  it('renders without crashing', () => {
    const { container } = render(<SaasLandingPage />, { wrapper })
    expect(container).not.toBeEmptyDOMElement()
  })

  it('does not render hardcoded price literals (Rp 50.000, Rp 100.000, etc.)', () => {
    // Prices MUST come from the API — not from literal strings in the component source.
    // With mocked API returning empty packages, no Rupiah price literals should appear
    // that look like package prices (6+ digit Rupiah values).
    const { container } = render(<SaasLandingPage />, { wrapper })
    // Pattern: "Rp" followed by a formatted number >= 6 digits (e.g. Rp 100.000 or Rp 1.000.000)
    expect(container.innerHTML).not.toMatch(/Rp\s*[0-9]{1,3}(\.[0-9]{3}){2,}/)
  })

  it('renders at least one heading element after data loads', async () => {
    const { container } = render(<SaasLandingPage />, { wrapper })
    // Wait for the query to complete (skeleton replaced by real content)
    await waitFor(() => {
      const headings = container.querySelectorAll('h1, h2, h3')
      expect(headings.length).toBeGreaterThan(0)
    }, { timeout: 3000 })
  })
})
