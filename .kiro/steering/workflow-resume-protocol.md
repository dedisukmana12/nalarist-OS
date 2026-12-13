---
inclusion: always
---

# Workflow Resume Protocol — HARD RULE

> **Berlaku untuk semua agent (wf-coder, wf-code-reviewer, orchestrator) di semua IDE.**
> **Prioritas: MUTLAK — tidak boleh dilanggar dalam kondisi apapun.**

## ATURAN UTAMA

**Jika sebuah workflow terputus di tengah jalan, WAJIB periksa sisa pekerjaan terakhir sebelum melakukan apapun.**

**DILARANG KERAS** memulai dari awal tanpa memeriksa state yang sudah ada.

---

## Protokol Wajib Sebelum Start/Restart Workflow

Sebelum menjalankan workflow baru untuk task yang pernah dijalankan sebelumnya, lakukan **semua** langkah berikut:

### 1. Periksa folder task agent
```bash
ls /var/www/nos/.agents/tasks/
```
Jika folder task sudah ada (mis. `wf09-android-build-mgmt-ui/`), berarti ada pekerjaan sebelumnya.

### 2. Periksa isi folder tersebut
```bash
ls -la /var/www/nos/.agents/tasks/<nama-task>/
```
Lihat file apa yang sudah dibuat (kode, review.json, laporan, dll).

### 3. Periksa git log dan git status
```bash
git -C /var/www/nos log --oneline -5
git -C /var/www/nos status --short
```
Cek commit terakhir dan file yang sudah berubah.

### 4. Periksa worktree aktif
```bash
git -C /var/www/nos worktree list
```
Jika worktree sudah ada untuk task ini, gunakan — jangan buat baru.

### 5. Baru putuskan tindakan

| Kondisi yang ditemukan | Tindakan |
|---|---|
| Folder task kosong, tidak ada kode ditulis | Boleh start ulang dari step implementasi |
| Kode sudah ditulis sebagian, belum di-commit | Lanjutkan dari titik terputus, jangan timpa |
| Kode sudah di-commit, tinggal review | Skip ke step review langsung |
| Review sudah ada, tinggal finalisasi | Skip ke step done/checkpoint |

---

## Aturan untuk Orchestrator

- **DILARANG** langsung `abort` run lama lalu `start` run baru tanpa inspeksi dulu.
- Sebelum abort: jalankan `inspect_workflow` untuk tahu sejauh mana progress run tersebut.
- Jika run lama sudah menulis kode: pertimbangkan `replace_remaining` (lanjutkan sisa step) alih-alih abort + restart.
- Jika terpaksa restart: brief harus menyebutkan eksplisit "lanjutkan dari X, jangan timpa Y yang sudah ada".

## Aturan untuk Workflow Agent (wf-coder)

- Di awal setiap step, baca `docs/EXECUTION_STATE.md` **dan** cek folder `.agents/tasks/<nama-task>/`.
- Jika file target sudah ada: baca isinya dulu, pahami kondisi aktual, baru edit/lanjutkan.
- **DILARANG** overwrite file yang sudah ada tanpa membacanya terlebih dahulu.
- Jika menemukan pekerjaan setengah jalan: lanjutkan dari titik tersebut, catat di laporan bahwa ini resume bukan fresh start.

---

## Contoh Skenario Benar

```
Orchestrator: "WF-09 terputus, mau restart"
→ BENAR: inspect_workflow → cek .agents/tasks/wf09-* → cek git log
→ Temukan: folder ada tapi kosong, HEAD masih di WF-08
→ Kesimpulan: belum ada kode ditulis, boleh start step implementasi langsung
→ Brief ke agent: "Folder .agents/tasks/wf09-android-build-mgmt-ui/ sudah ada (kosong), mulai dari implementasi"
```

```
Orchestrator: "WF-09 terputus, mau restart"
→ SALAH: langsung abort run lama → launch workflow baru dari nol
→ Akibat: pekerjaan yang sudah ada tertimpa, waktu terbuang, risiko konflik
```
