---
applyTo: "frontend/src/**/*.{ts,tsx}"
---

# NOS Frontend SPA (React 18 + TypeScript + Vite 5 + Tailwind v4) Standards

1. **Source vs Build Output:** Edit hanya di `/var/www/nos/frontend/src/`. Jangan pernah mengedit file di `/var/www/nos/app/` secara manual—selalu generate ulang dengan `npm --prefix /var/www/nos/frontend run build`.
2. **API & Security:**
   - Gunakan `apiFetch` / `apiUpload` / `apiDownload` / `publicApiFetch` dari `frontend/src/lib/api-client.ts` (CSRF & redirect 401 otomatis).
   - **Wajib Sanitasi HTML:** Setiap penggunaan `dangerouslySetInnerHTML` wajib melalui helper `DOMPurify` di `frontend/src/lib/sanitize.ts`.
   - Jangan pernah meng-hardcode domain sementara/dev atau nominal harga paket/promo—ambil dinamis dari API (`/public/saas/landing`, `/saasowner/packages`, env `VITE_*`).
3. **Inclusive UX & WCAG 2.2:**
   - Validasi form React Hook Form + Zod wajib menampilkan pesan error inline yang jelas, menandai field wajib (`*`), dan mengarahkan fokus/scroll ke error pertama.
   - Aksi destruktif atau final (contoh: akhiri CBT, hapus data, kunci rapor) wajib dibungkus `ConfirmDialog` dengan ringkasan dampak.
   - Target sentuh mobile minimal `44×44px`, bottom nav `<= 5` tab utama, label bahasa Indonesia yang manusiawi (bukan raw enum/slug), dan tombol/drawer memiliki `aria-label` yang jelas.
4. **Verifikasi Wajib:** Jalankan `bash /var/www/nos/scripts/verify_nos.sh` (memastikan `tsc --noEmit && vite build` lulus 0 error dan bundle `app/` sinkron).
