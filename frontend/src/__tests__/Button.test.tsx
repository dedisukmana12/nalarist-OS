import { render, screen } from '@testing-library/react'
import { Button } from '../components/ui/ui'

describe('Button', () => {
  it('renders children', () => {
    render(<Button>Klik Saya</Button>)
    expect(screen.getByRole('button', { name: 'Klik Saya' })).toBeInTheDocument()
  })

  it('applies outline variant class (border)', () => {
    const { container } = render(<Button variant="outline">Test</Button>)
    expect(container.firstChild).toHaveClass('border')
  })

  it('renders in disabled state', () => {
    render(<Button disabled>Nonaktif</Button>)
    expect(screen.getByRole('button')).toBeDisabled()
  })

  it('applies danger variant class', () => {
    const { container } = render(<Button variant="danger">Hapus</Button>)
    expect(container.firstChild).toHaveClass('bg-red-600')
  })
})
