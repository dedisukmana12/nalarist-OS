# Target Architecture & Architecture Decision Records (ADRs)

**Project:** NOS Modern SaaS Architecture  
**Pattern:** Modular Monolith API (CI3) + Decoupled SPA Frontend (React + TypeScript + Vite)  
**Transition Strategy:** Strangler Fig (Dual-Mode Same-Origin)

---

## 1. Target System Architecture

```text
+-----------------------------------------------------------------------+
|  Browser (Admin / Guru / Siswa / Ortu / Eksekutif)                    |
|  - Route /app/*  --> React 19 + TS + Vite + Tailwind v4 + shadcn/ui   |
|  - Route /*      --> Legacy CI3 Server-Rendered Views (Transisi)      |
+-----------------------------------+-----------------------------------+
                                    | HTTPS (Same-Origin: *.nos.mabojongjati.duckdns.org)
                                    v
+-----------------------------------------------------------------------+
|  Nginx Reverse Proxy & Static Server                                  |
|  - /app/assets/*  --> Static Vite Bundle (Immutable Cache)            |
|  - /app/*         --> SPA fallback /app/index.html                    |
|  - /api/v1/*      --> PHP-FPM -> CodeIgniter 3 (JSON API Layer)       |
|  - /*             --> PHP-FPM -> CodeIgniter 3 (Legacy Web Views)     |
+-----------------------------------+-----------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  CodeIgniter 3 Modular Monolith (/var/www/nos)                        |
|  - Saas_bootstrap.php: Resolusi Tenant (nos_t_*) & Session Isolation  |
|  - Api_v1 Controllers: REST JSON Contract + Auth + CSRF + RBAC        |
|  - Existing Models & Libraries (AiKnowledge, Kurikulum, CBT, etc.)    |
+-----------------------------------+-----------------------------------+
                                    |
                                    v
+-----------------------------------------------------------------------+
|  Data Layer (MariaDB 10.11.14)                                        |
|  - nos_saas_master (Tenants, Domains, Packages)                       |
|  - nos_staging / nos_t_<tenant> (Isolated 194+ tables per school)     |
+-----------------------------------------------------------------------+
```

---

## 2. Target Frontend Stack (`/var/www/nos/frontend/`)

- **Build & Core:** React + TypeScript + Vite (kompilasi statis ke `/var/www/nos/app/` atau `/var/www/nos/public_app/`).
- **UI & Styling:** Tailwind CSS v4 + `shadcn/ui` (Radix UI primitives) + `lucide-react` icons, mengadopsi palet **NOS Executive Emerald** (`#0F5132` / `#00897B`) + Light/Dark mode.
- **Data & Routing:** React Router + TanStack Query (server state, caching, deduplication) + TanStack Table (server-side pagination/filter/sort).
- **Forms & Validation:** React Hook Form + Zod schema validation.
- **State Lokal:** Zustand hanya untuk UI state lintas-halaman (mis. status sidebar, konteks filter aktif).

---

## 3. Architecture Decision Records (ADRs)

### ADR-001: Same-Origin Session Cookie + CSRF (Bukan JWT) untuk Web SPA
- **Konteks:** Web NOS sudah memakai Ion Auth berbasis session file per tenant (`nos_sess_<tenant>`) dan CSRF (`nos_csrf_cookie`).
- **Keputusan:** React SPA di-serve pada origin yang sama (`/app/`) sehingga request ke `/api/v1/*` otomatis membawa cookie session `HttpOnly` + `Secure` + `SameSite=Lax` dan header `X-CSRF-TOKEN` (diambil dari `nos_csrf_cookie` atau endpoint `/api/v1/auth/session`).
- **Keuntungan:** Zero perubahan pada mekanisme login Ion Auth yang sudah ter-obfuscate di `Auth.php`, sekaligus langsung mendukung multi-tenant (`Saas_bootstrap.php`) tanpa CORS kompleks. Token Bearer (`Api.php`) tetap dikhususkan untuk aplikasi Android native.

### ADR-002: Strangler Fig Pattern untuk 53 Controller Legacy Obfuscated
- **Konteks:** 53 controller inti lama (CBT, Rapor, Data Master, Kelas) ter-obfuscate (`goto` + hex).
- **Keputusan:** Tidak membongkar paksa file ter-obfuscate. Untuk modul yang dimigrasi ke React, buat controller API baru yang bersih di `application/controllers/api_v1/` dengan memanggil **Model** atau menulis query builder baru yang setara, sambil membiarkan route HTML lama tetap aktif sampai modul React lulus uji ekuivalensi 100%.

### ADR-003: Standar Kontrak REST API (`/api/v1/*`)
Semua endpoint baru wajib mengikuti format respons seragam:
```json
{
  "success": true,
  "message": "Data berhasil dimuat",
  "data": {},
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 150,
    "tenant": "demo"
  }
}
```
Untuk error:
```json
{
  "success": false,
  "message": "Validasi gagal",
  "code": "VALIDATION_ERROR",
  "errors": { "judul": ["Judul wajib diisi"] }
}
```

### ADR-004: Isolasi Lingkungan Terproteksi (`/var/www/garuda-cbt`)
- Build Vite dikompilasi menjadi aset statis; **tidak** menjalankan Vite dev server publik di production.
- Seluruh perubahan Nginx hanya menyentuh blok `location` di `/etc/nginx/sites-available/nos` setelah persetujuan founder dan validasi `nginx -t`.
