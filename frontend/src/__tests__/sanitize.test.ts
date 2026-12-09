import { sanitizeHtml } from '../lib/sanitize'

describe('sanitizeHtml', () => {
  it('strips <script> tags from input', () => {
    const result = sanitizeHtml('<script>alert(1)</script>hello')
    expect(result).not.toContain('<script>')
    expect(result).toContain('hello')
  })

  it('returns empty string for empty input', () => {
    expect(sanitizeHtml('')).toBe('')
  })

  it('allows safe block tags (p, b)', () => {
    const result = sanitizeHtml('<p>Hello <b>world</b></p>')
    expect(result).toContain('<p>')
    expect(result).toContain('<b>')
  })

  it('strips <iframe> tags', () => {
    const result = sanitizeHtml('<iframe src="evil.com"></iframe>safe')
    expect(result).not.toContain('<iframe>')
    expect(result).toContain('safe')
  })

  it('strips event handler attributes', () => {
    const result = sanitizeHtml('<img src="x" onerror="alert(1)">')
    expect(result).not.toContain('onerror')
  })
})
