# Multi-Tenant Security & Isolation - NOS Steering

Panduan keamanan untuk menjaga isolasi antar tenant dalam sistem multi-tenant NOS.

## 🔐 Tenant Isolation Principles

### Database Level

**Rule 1: Always Filter by Tenant**

Setiap query harus include `WHERE school_id = X`:

```php
// ✓ CORRECT
$students = $this->db->where('school_id', $this->session->userdata('school_id'))
                      ->get('students');

// ✗ WRONG
$students = $this->db->get('students');  // No school_id filter!
```

**Rule 2: Get Tenant ID from Session**

Never from URL parameters or user input:

```php
// ✓ CORRECT
$school_id = $this->session->userdata('school_id');

// ✗ WRONG
$school_id = $this->input->get('school_id');  // User could change this!
```

**Rule 3: Validate Tenant Access**

Before returning data, verify ownership:

```php
// ✓ CORRECT - Verify this record belongs to this tenant
$this->db->where('id', $record_id)
          ->where('school_id', $this->session->userdata('school_id'))
          ->get('records');

// ✗ WRONG - No verification
$this->db->where('id', $record_id)->get('records');
```

### Authentication Level

**Rule 4: Separate Auth for SaaS Owner**

SaaS owner uses different authentication than school users:

```php
// ✓ CORRECT - SaaS owner session
if ($this->session->userdata('saasowner_role')) {
    // SaaS owner context
}

// ✓ CORRECT - School user session
if ($this->session->userdata('school_id')) {
    // School user context
}

// ✗ WRONG - Mixing auth contexts
if ($this->session->userdata('user_id')) {  // Could be either!
}
```

**Rule 5: Don't Share Sessions**

SaaS owner and school users never share session data:

```php
// ✓ CORRECT - Separate session handling
if (isset($saasowner_session)) {
    // Handle SaaS owner API endpoints
    $this->load->controller('api_v1_saasowner/endpoint');
} else {
    // Handle school API endpoints
    $this->load->controller('api_v1/endpoint');
}
```

### API Level

**Rule 6: Validate Origin Domain**

Check which domain the request came from:

```php
// ✓ CORRECT
$host = strtolower($_SERVER['HTTP_HOST']);
if ($host === 'nalarist-os.duckdns.org' && isset($saasowner_session)) {
    // Allow SaaS owner operations
} elseif (isset($school_session)) {
    // Allow school operations
} else {
    http_response_code(403);
}
```

**Rule 7: CSRF Protection per Context**

Maintain separate CSRF tokens for different contexts:

```php
// ✓ CORRECT - Different tokens for different contexts
$saasowner_csrf = $this->session->userdata('saasowner_csrf_token');
$school_csrf = $this->session->userdata('school_csrf_token');
```

### Frontend Level

**Rule 8: Respect Tenant Context in React**

Never mix data from different tenants:

```tsx
// ✓ CORRECT - Query includes tenant context
const { data } = useQuery({
  queryKey: ['students', schoolId],
  queryFn: () => apiFetch(`/api/v1/students?school_id=${schoolId}`)
})

// ✗ WRONG - No tenant context
const { data } = useQuery({
  queryKey: ['students'],
  queryFn: () => apiFetch('/api/v1/students')
})
```

**Rule 9: Don't Store Sensitive Data in localStorage**

Only store session-safe data client-side:

```ts
// ✓ CORRECT - Safe to store
localStorage.setItem('school_name', 'SMP Maju Jaya');
localStorage.setItem('theme_preference', 'dark');

// ✗ WRONG - Never store sensitive data
localStorage.setItem('school_id', '123');  // Can be manipulated
localStorage.setItem('user_role', 'admin');  // Can be faked
```

**Rule 10: Validate on Every API Call**

Don't trust client-provided tenant IDs:

```ts
// ✓ CORRECT - API validates tenant ownership
const response = await apiFetch('/api/v1/students', {
  method: 'GET'
  // Server checks: session school_id == requested data school_id
})

// ✗ WRONG - Client decides tenant
const response = await apiFetch('/api/v1/students?school_id=999', {
  method: 'GET'
  // Server should ignore this parameter, use session instead
})
```

## 🚨 Common Security Vulnerabilities

### Vulnerability 1: Cross-Tenant Data Leak

**Problem**: Query doesn't filter by school_id

```php
// VULNERABLE!
$grades = $this->db->where('student_id', $student_id)->get('grades');
// A student from school A could access grades from school B!
```

**Fix**: Always include school_id filter

```php
// SECURE
$grades = $this->db->where('student_id', $student_id)
                    ->where('school_id', $this->session->userdata('school_id'))
                    ->get('grades');
```

### Vulnerability 2: Tenant ID in URL

**Problem**: User can change URL parameter

```
GET /api/v1/students?school_id=123&school_id=456
// Which school_id takes precedence?
```

**Fix**: Always use session-stored school_id

```php
// SECURE
$school_id = $this->session->userdata('school_id');
// Ignore any URL parameters
```

### Vulnerability 3: Missing CSRF Token

**Problem**: Form submission without CSRF verification

```html
<!-- VULNERABLE! -->
<form method="POST" action="/api/v1/grades/save">
  <!-- No CSRF token! -->
  <input name="grade" value="A" />
</form>
```

**Fix**: Include CSRF token

```html
<!-- SECURE -->
<form method="POST" action="/api/v1/grades/save">
  <input name="<?php echo $this->security->get_csrf_token_name(); ?>"
         value="<?php echo $this->security->get_csrf_hash(); ?>" />
  <input name="grade" value="A" />
</form>
```

### Vulnerability 4: Over-Sharing API Data

**Problem**: API returns more data than needed

```json
{
  "student": {
    "id": 1,
    "name": "John",
    "school_id": 123,
    "salary": 50000000,  // Should not be exposed!
    "admin_notes": "..."  // Sensitive!
  }
}
```

**Fix**: Only return necessary fields

```json
{
  "student": {
    "id": 1,
    "name": "John",
    "grade": "10A"
  }
}
```

### Vulnerability 5: Client-Side Role Validation

**Problem**: Frontend checks permissions only

```tsx
// VULNERABLE!
if (localStorage.getItem('user_role') === 'admin') {
  return <AdminPanel />
}
// User can change localStorage!
```

**Fix**: Always validate on backend

```tsx
// SECURE - Frontend shows/hides UI
if (userData.role === 'admin') {
  return <AdminPanel />
}
// But backend ALWAYS validates:
// - Is this user actually an admin?
// - Does this admin belong to this school?
// - Is the requested action allowed for this role?
```

## ✅ Security Checklist for Every Change

Before committing code that touches multi-tenant logic:

- [ ] All queries have `WHERE school_id = X`
- [ ] Tenant ID comes from session, never from user input
- [ ] API endpoints validate tenant ownership
- [ ] CSRF tokens are included for state-changing operations
- [ ] No sensitive data stored in localStorage
- [ ] Frontend validates for UX, backend validates for security
- [ ] Error messages don't leak tenant information
- [ ] Rate limiting enforced per tenant
- [ ] Audit logging tracks cross-tenant access attempts
- [ ] Database backups include encryption

## 🔍 Security Testing

### Test 1: Tenant Isolation
```bash
# Try to access another tenant's data
curl -b "school_id=123" https://localhost/api/v1/students?school_id=456
# Should return error, not school 456's students
```

### Test 2: Session Validation
```bash
# Try to access SaaS owner endpoint without SaaS owner session
curl https://localhost/api/v1/saasowner/leads
# Should require authentication
```

### Test 3: CSRF Protection
```bash
# Try to POST without CSRF token
curl -X POST https://localhost/api/v1/grades/save -d "grade=A"
# Should return 403 Forbidden
```

### Test 4: Data Leakage
```bash
# Check API response for sensitive fields
curl https://localhost/api/v1/students/1 | grep -i "salary\|password\|token"
# Should not expose sensitive fields
```

## 📚 References

- **PHP CodeIgniter Session**: https://codeigniter.com/user_guide/libraries/sessions.html
- **CSRF Protection**: https://codeigniter.com/user_guide/libraries/security.html
- **SQL Injection Prevention**: https://codeigniter.com/user_guide/database/queries.html
- **Multi-Tenant Architecture**: Industry best practices

---

**Last Updated**: 2026-12-01
**Maintained by**: NOS Security Team

For security issues, report to security@nalarist-os.com
