# Kiro Workspace Configuration - NOS Nalarist OS

Workspace-specific Kiro configuration untuk NOS multi-tenant SaaS platform.

## 📁 Struktur

```
.kiro/
├── skills/              # Custom skills untuk NOS
│   ├── php-lint.md
│   ├── frontend-build.md
│   ├── routing-test.md
│   └── database-migrate.md
├── steering/            # Context dan guidelines
│   ├── nos-context.md
│   └── deployment-checklist.md
├── hooks/               # Git dan build hooks
│   ├── pre-commit.sh
│   └── post-build.sh
└── README.md            # File ini
```

## 🎯 Purposes

### Skills
Reusable knowledge bases untuk common tasks di NOS project:

1. **php-lint** — Verifikasi PHP syntax sebelum commit
   ```
   /php-lint application/controllers/
   ```

2. **frontend-build** — Build dan test React frontend
   ```
   /frontend-build verify
   /frontend-build build
   ```

3. **routing-test** — Test domain-aware routing
   ```
   /routing-test all
   /routing-test saas-landing
   ```

4. **database-migrate** — Manage database migrations
   ```
   /database-migrate status
   /database-migrate latest
   ```

### Steering

Context dan guidelines yang diterapkan ke semua interactions:

1. **nos-context.md**
   - Project overview dan architecture
   - Multi-tenant routing principles
   - Development guidelines
   - Common issues & solutions

2. **deployment-checklist.md**
   - Pre-deployment verification steps
   - Deployment procedures
   - Rollback instructions
   - Monitoring metrics

## 🚀 Usage

### Menggunakan Skills

Skills tersedia sebagai slash commands di Kiro IDE:

```
/php-lint [path]
/frontend-build [action]
/routing-test [test-type]
/database-migrate [command]
```

### Context Steering

Steering rules otomatis diterapkan ke conversation saat bekerja di workspace ini:

- **nos-context** — Memandu keputusan teknis dengan understanding project
- **deployment-checklist** — Mengingatkan langkah-langkah deployment

Steering ini membuat Kiro lebih aware tentang:
- Multi-tenant architecture
- Domain separation requirements
- Auth isolation principles
- Deployment procedures

## 🔧 Hooks

Hooks otomatis dijalankan pada events tertentu:

### pre-commit.sh
Dijalankan sebelum git commit:
- ✓ Verifikasi PHP syntax
- ✓ Run TypeScript typecheck
- ✓ Scan untuk debug statements
- ✓ Prevent committing sensitive files

**Jalankan manually:**
```bash
bash .kiro/hooks/pre-commit.sh
```

### post-build.sh
Dijalankan setelah `npm run build`:
- ✓ Verify build artifacts exist
- ✓ Check asset count (100+)
- ✓ Validate index.html
- ✓ Fix file permissions
- ✓ Verify web server readability

**Jalankan manual:**
```bash
bash .kiro/hooks/post-build.sh
```

## 📋 Quick Reference

### Common Workflows

#### Deploy Feature
```bash
1. Create feature branch
   git checkout -b feature/xyz

2. Make changes
   # Edit files, test locally

3. Pre-commit checks
   bash .kiro/hooks/pre-commit.sh

4. Commit changes
   git add . && git commit -m "..."

5. Build frontend
   npm run build

6. Post-build verification
   bash .kiro/hooks/post-build.sh

7. Test routing
   /routing-test all

8. Push to production
   git push origin feature/xyz
```

#### Add New API Endpoint
```bash
1. Create controller
   touch application/controllers/api_v1_[context]/NewEndpoint.php

2. Use php-lint to verify
   /php-lint application/controllers/api_v1_[context]/

3. Test routing
   /routing-test public-routes

4. Build if frontend changed
   npm run build && bash .kiro/hooks/post-build.sh
```

#### Troubleshoot Routing
```bash
1. Check routing test
   /routing-test all

2. Review nos-context guidelines
   # Read steering/nos-context.md

3. Run specific test
   /routing-test saas-landing

4. Fix and re-test
   git commit && /routing-test all
```

## 🧠 Best Practices

### When Using Kiro in This Workspace

1. **Ask about routing** — Steering will remind you about multi-tenant principles
2. **Ask about deployment** — Steering will reference deployment checklist
3. **Use skills for verification** — `/php-lint`, `/frontend-build`, `/routing-test`
4. **Follow hooks** — Pre-commit and post-build hooks prevent common issues
5. **Check nos-context** — Reference for architecture and guidelines

### Development Process

```
Make changes
    ↓
Run pre-commit hook (or /php-lint)
    ↓
Commit to git
    ↓
Build frontend (npm run build)
    ↓
Run post-build hook
    ↓
Run routing tests (/routing-test)
    ↓
Deploy to production
```

## 📚 Resources

### In This Workspace
- `.kiro/skills/` — Custom knowledge bases
- `.kiro/steering/` — Context & guidelines
- `.kiro/hooks/` — Automation scripts

### In Main Project
- `application/config/routes.php` — Routing config
- `application/controllers/Appspa.php` — React SPA shell
- `frontend/src/app/App.tsx` — Frontend router
- `README.md` — Project documentation

## 🔍 Troubleshooting

### "Steering not being applied"
- Check if `.kiro/steering/` files exist
- Reload Kiro session
- Steering applies automatically in this workspace

### "Skills not available"
- Skills are referenced in conversation, not auto-executed
- Use skill content to understand what to do manually
- Or ask Kiro to use the skill concept

### "Hooks not running"
- Hooks are guides, not auto-executable
- Run manually: `bash .kiro/hooks/[hook-name].sh`
- Or ask Kiro to execute what the hook does

## 👥 Maintenance

This configuration is maintained by the NOS team.

### To Update
1. Edit `.kiro/skills/*.md` for skill definitions
2. Edit `.kiro/steering/*.md` for context & guidelines
3. Edit `.kiro/hooks/*.sh` for automation scripts
4. Test changes in workspace
5. Commit to git for team

### To Extend
Add new skills:
```bash
touch .kiro/skills/new-skill.md
```

Add new steering:
```bash
touch .kiro/steering/new-guidance.md
```

Add new hooks:
```bash
touch .kiro/hooks/new-hook.sh
chmod +x .kiro/hooks/new-hook.sh
```

## 📝 Notes

- Configuration is workspace-local (not shared globally)
- Each team member can have workspace-specific customizations
- Steering is applied to AI interactions (improves guidance)
- Skills are reference material (help when solving problems)
- Hooks are guides (can be run manually or in CI/CD)

---

**Last Updated**: 2026-12-01
**Workspace**: /var/www/nos
**Maintained by**: Nalarist OS Team

For questions or updates, contact the development team.
