# NOS Nalarist Operating System - Project Context

## Project Overview

**Nalarist OS (NOS)** adalah platform SaaS multi-tenant untuk manajemen sekolah dan madrasah dengan AI terintegrasi.

### Key Characteristics

- **Multi-tenant**: Setiap sekolah memiliki database terisolasi
- **Multi-jenjang**: Mendukung MI, SMP, SMA, SMK, Pesantren
- **AI-powered**: Managed AI Guru untuk pembelajaran adaptif
- **Cloud-native**: Scalable architecture dengan microservices

### Architecture

```
Frontend (React)
  ├─ /app/siswa          → Student Portal
  ├─ /app/orangtua       → Parent Portal
  ├─ /app/admin          → School Admin Dashboard
  ├─ /app/public         → Public Pages (Landing, PPDB, Alumni)
  └─ /app/saasowner      → SaaS Owner Cockpit (3-role)

Backend (PHP CodeIgniter)
  ├─ /api/v1/            → School API (authenticated)
  ├─ /api/v1/saasowner/  → SaaS Owner API (separate auth)
  └─ /api/v1/public/     → Public API (no auth)

Multi-tenant Database
  ├─ nos_core            → Shared core (users, tenants)
  └─ nos_{kode_sekolah}  → School-specific (students, classes, grades)
```

## Application Domains

1. **nalarist-os.duckdns.org** (SaaS Platform)
   - Landing page (public)
   - Landing links to the owner cockpit on `owner.nalarist-os.duckdns.org`
   - No school-specific branding

2. **owner.nalarist-os.duckdns.org** (SaaS Owner)
   - SaaS Owner Cockpit (3-role internal)
   - Resolves to `nos_saas_master` via `NOS_OWNER_DOMAIN`

3. **demo.nos.mabojongjati.duckdns.org** (Demo School)
   - Fully functional demo tenant (`nos_t_demo`)
   - For prospects and training
   - Isolated from production

4. **nos.mabojongjati.duckdns.org** (Pilot School)
   - MA Bojongjati (actual school tenant)
   - Production school instance
   - Full feature set

5. **New tenant subdomains**
   - Target base domain: `nalarist-os.duckdns.org`
   - New tenant provisioning stays disabled until wildcard DNS and wildcard TLS are verified (`NOS_TENANT_WILDCARD_READY=true`)
   - Reserve `owner` and `www` labels for platform services

## Routing Philosophy

- **Domain-aware**: Host detection determines default controller
- **Path-based**: URL structure determines content and auth
- **Auth isolation**: SaaS owner ≠ school user authentication
- **Public-first**: Public routes accessible without login

## Key Files

### Backend
- `application/config/routes.php` — Domain-aware routing
- `application/controllers/Appspa.php` — React SPA shell
- `application/controllers/api_v1/*.php` — School APIs
- `application/controllers/api_v1_saasowner/*.php` — SaaS APIs

### Frontend
- `frontend/src/app/App.tsx` — Main router
- `frontend/src/features/saasowner/SaasOwnerPage.tsx` — 3-role cockpit
- `frontend/src/features/public/SaasLandingPage.tsx` — SaaS landing
- `frontend/src/features/{siswa,orangtua}/*.tsx` — Portal components

## Development Guidelines

### When modifying routing:
- Always test on all 3 domains
- Maintain auth separation (school ≠ SaaS owner)
- Keep public routes accessible
- Don't mix school branding with SaaS branding

### When modifying API:
- School APIs: Require school session + CSRF
- SaaS APIs: Use separate authentication (api_v1_saasowner)
- Public APIs: No auth required
- Always validate tenant isolation

### When modifying frontend:
- SaaS Landing: Standalone (no school layout)
- School Portals: Respect tenant context
- SaaS Cockpit: 3-role dashboard
- Use @tanstack/react-query for data fetching

### Testing checklist:
1. ✓ Domain routing works (`/` on each domain)
2. ✓ Auth isolation maintained (SaaS ≠ school)
3. ✓ Branding correct (no cross-contamination)
4. ✓ Assets load (JS/CSS bundles)
5. ✓ DB queries respect tenant (WHERE school_id = X)
6. ✓ Public routes accessible (no unexpected redirects)

## Common Tasks

### Deploy new feature
```bash
1. git checkout -b feature/xyz
2. Make changes with tenant isolation in mind
3. npm run typecheck && npm run build
4. Test on /nos (school) and /app/saasowner (SaaS)
5. git commit with clear message
6. Create pull request
```

### Add new API endpoint
```bash
1. Create in application/controllers/api_v1_[context]/
2. Use session-based tenant detection: $this->session->userdata('school_id')
3. Query with WHERE school_id = X always
4. Return JSON with status/data/errors
5. Test with curl: curl -b "session_id=X" https://...
```

### Create new React page
```bash
1. Create in frontend/src/features/[module]/
2. Add route in App.tsx or module router
3. Use useQuery for data fetching
4. Handle loading/error states
5. Build and test: npm run build
```

## Common Issues & Solutions

### "Cannot access /app/saasowner from school domain"
**Problem**: SaaS Owner routes blocked by school auth
**Solution**: Check `Appspa.php` - should allow `app/saasowner` paths without auth

### "School branding appears on landing page"
**Problem**: SaasLandingPage wrapped in PublicLayout
**Solution**: Check `PublicApp.tsx` - Landing page must be outside layout wrapper

### "API returns wrong tenant data"
**Problem**: Query missing tenant filter
**Solution**: Add `WHERE school_id = $this->session->userdata('school_id')` to all queries

### "Assets return 403 Forbidden"
**Problem**: File permissions too restrictive
**Solution**: `chmod -R 644 app/* && chmod -R 755 app/`

## Resources

- **PHP Framework**: CodeIgniter 3
- **Frontend Framework**: React 18 + TypeScript
- **CSS Framework**: Tailwind CSS
- **Data Fetching**: @tanstack/react-query
- **Router**: React Router v6
- **Icons**: Lucide React
- **UI Components**: Custom (nos-ui/)

## Contact & Support

- Deployment issues: Check Nginx config in `/etc/nginx/sites-enabled/nos`
- Database issues: Check tenant isolation in queries
- Frontend issues: Check browser console for JS errors
- Performance: Use Chrome DevTools and check bundle size

---

**Last Updated**: 2026-12-01
**Maintained by**: Nalarist OS Team
