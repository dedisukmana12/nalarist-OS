# NOS Deployment Checklist Steering

Panduan untuk memastikan semua deployment steps completed dengan benar.

## Pre-Deployment Verification

### Code Quality
- [ ] `npm run typecheck` — TypeScript without errors
- [ ] `php -l application/config/routes.php` — PHP syntax OK
- [ ] `php -l application/controllers/Appspa.php` — PHP syntax OK
- [ ] Git log clear and meaningful commits

### Build & Assets
- [ ] `npm run build` — Production build successful
- [ ] `app/assets/` directory has 100+ JS chunks
- [ ] Main bundle size < 500KB (after gzip ~130KB)
- [ ] CSS bundle generated
- [ ] File permissions: `644` for files, `755` for directories

### Testing
- [ ] Domain routing test: `GET / on nalarist-os.duckdns.org` → 302 to landing
- [ ] SaaS Owner access: `GET /app/saasowner` on `owner.nalarist-os.duckdns.org` → 200 (login required for APIs)
- [ ] Public routes: `GET /app/public/landing` → 200
- [ ] School domain: `GET / on nos.mabojongjati.duckdns.org` → 200 (normal flow)
- [ ] Unknown Host returns 404; tenant registry/database outage fails closed with 503
- [ ] SaaS Owner API requests on non-owner domains return 404
- [ ] Assets load: JavaScript bundles respond with 200 OK

### Database
- [ ] All tenants up to date with schema
- [ ] Backups created before deployment
- [ ] Multi-tenant isolation verified
- [ ] No hardcoded school_id in queries
- [ ] Tenant template clone verified, including all foreign keys and reference data

### Infrastructure
- [ ] Nginx config valid: `nginx -t` passes
- [ ] SSL certificates valid (not expired)
- [ ] Wildcard DNS and TLS cover the configured tenant base domain
- [ ] Set `NOS_TENANT_WILDCARD_READY=true` only after DNS resolution, strict HTTPS certificate coverage, and automatic renewal have been verified
- [ ] PHP-FPM running and responsive
- [ ] Database connections working
- [ ] Provisioning database account has only the required tenant-create privileges
- [ ] File permissions correct on /app folder

### Security & Finance Launch Gate
- [ ] Move the framework encryption key to protected environment configuration and plan compatibility/rotation before changing it
- [ ] Enforce and test MFA for every SaaS Owner account
- [ ] Verify owner account recovery, inactive-account revocation, session expiry, and login throttling
- [ ] Reconcile invoice, receipt, journal, commission, and balance-sheet flows before using reports as company books
- [ ] Verify tax treatment with the company's accountant; do not use the current estimate as a filing calculation
- [ ] Perform and restore-test backups; a successful backup job alone is insufficient

## Deployment Steps

### 1. Code Deployment
```bash
git pull origin main
cd /var/www/nos
npm run build                    # Build frontend
php -l application/config/routes.php  # Verify PHP
```

### 2. Permission Fix
```bash
find /var/www/nos/app -type f -exec chmod 644 {} \;
find /var/www/nos/app -type d -exec chmod 755 {} \;
```

### 3. Services Restart
```bash
sudo systemctl restart php8.1-fpm
sudo systemctl restart nginx
```

### 4. Smoke Tests
```bash
# Landing page loads
curl -k -H "Host: nalarist-os.duckdns.org" https://localhost/app/public/landing

# SaaS owner shell loads; login and API must use owner host
curl -k -H "Host: owner.nalarist-os.duckdns.org" https://localhost/app/saasowner

# Assets load
curl -k -H "Host: nalarist-os.duckdns.org" https://localhost/app/assets/index-*.js
```

### Tenant Provisioning Gate
- [ ] Provision only a disposable test tenant in a non-production environment first
- [ ] Confirm primary domain resolves and serves the new tenant database
- [ ] Confirm cloned schema has the same foreign-key count as the template
- [ ] Sign in with the generated admin credentials, then change the password
- [ ] Confirm the tenant upload directory is writable by PHP-FPM
- [ ] Confirm audit log entry and backup/restore procedure before provisioning customers
- [ ] Do not retry a failed provision until its database and upload directory are checked
- [ ] Share initial admin credentials only through a separate secure channel

### 5. Monitoring
```bash
# Check error logs
tail -f /var/log/nginx/error.log
tail -f /var/log/php8.1-fpm.log

# Monitor performance
htop
watch -n 1 'netstat -an | grep ESTABLISHED | wc -l'
```

## Rollback Procedures

If deployment fails:

```bash
# Revert to previous commit
git revert HEAD
git push origin main

# Rebuild assets
npm run build

# Fix permissions
find /var/www/nos/app -type f -exec chmod 644 {} \;

# Restart services
sudo systemctl restart php8.1-fpm nginx
```

## Post-Deployment Verification

- [ ] No 500 errors in Nginx error log
- [ ] No PHP fatal errors
- [ ] Landing page loads quickly (< 2s)
- [ ] SaaS Cockpit login form renders
- [ ] School domains still functional
- [ ] Demo tenant accessible
- [ ] Public APIs responding
- [ ] Database connections stable

## Monitoring Metrics

Track these after deployment:

- **Response times**: < 500ms for landing, < 1s for cockpit
- **Error rate**: < 0.1% (aim for 0%)
- **Asset load time**: CSS < 100ms, JS < 500ms
- **Database connections**: < 10 active connections
- **PHP-FPM pool**: < 80% memory usage

## Incident Response

If something breaks:

1. **Check logs immediately**
   ```bash
   tail -100 /var/log/nginx/error.log
   tail -100 /var/log/nginx/access.log
   ```

2. **Identify root cause**
   - PHP error? Check PHP-FPM log
   - Routing issue? Check routes.php
   - Asset issue? Check permissions
   - Database issue? Check tenant connection

3. **Apply fix or rollback**
   - For quick fixes: Deploy hotfix
   - For complex issues: Rollback and investigate

4. **Verify recovery**
   - Run smoke tests again
   - Monitor logs for 15 minutes
   - Alert team if resolved

## Success Criteria

Deployment is successful when:

✓ All 3 domains accessible and functional
✓ No errors in logs (PHP, Nginx, MySQL)
✓ Assets load in < 1 second
✓ Auth isolation maintained (SaaS ≠ school)
✓ Branding correct (no cross-contamination)
✓ Database queries respect tenant isolation
✓ Public routes accessible without login
✓ Performance metrics within acceptable ranges

---

**Last Updated**: 2026-12-01
**Maintained by**: Nalarist OS DevOps Team
