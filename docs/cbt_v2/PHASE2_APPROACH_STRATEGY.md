# CBT V2 Phase 2 — Pendekatan Pembelajaran

**Kurikulum:** Kurikulum Merdeka (satu-satunya kurikulum resmi Indonesia)  
**Variasi:** Pendekatan berbeda sesuai institusi

---

## Kurikulum Merdeka — Satu untuk Semua

**CBT V2 100% berbasis Kurikulum Merdeka:**
- Capaian Pembelajaran (CP) per fase
- Profil Pelajar Pancasila (6 dimensi)
- Asesmen: Formatif, Sumatif, Diagnostik
- Kriteria: BB, MB, BSH, SB

**❌ K13 TIDAK DIDUKUNG** — Legacy deprecated

---

## Pendekatan Berbeda per Institusi

### 1. Sekolah Umum (Kemendikbud)
**Pendekatan:** Standar Kurikulum Merdeka

**Fokus:**
- Capaian Pembelajaran per fase
- Profil Pelajar Pancasila
- Asesmen berbasis kompetensi

**Contoh Soal:**
> "Jelaskan bagaimana teorema Pythagoras dapat diterapkan dalam kehidupan sehari-hari"

---

### 2. Dinas Pendidikan — Pendekatan Deep Learning
**Pendekatan:** Pembelajaran Mendalam (Deep Learning Pedagogy)

**Karakteristik:**
- **Surface Learning** → **Deep Learning** → **Transfer**
- Fokus pada pemahaman konsep, bukan hafalan
- Koneksi antar mata pelajaran
- Aplikasi dalam konteks nyata

**Prinsip:**
1. **Surface:** Mengingat fakta dasar
2. **Deep:** Memahami relasi & konsep
3. **Transfer:** Menerapkan di konteks baru

**Contoh Soal:**
> "Analisis bagaimana konsep fotosintesis berkaitan dengan siklus karbon global. Bagaimana ini relevan dengan isu perubahan iklim?" (transfer learning)

**Tags khusus:**
```json
{
  "pendekatan": "deep_learning",
  "tingkat_kedalaman": "transfer",
  "koneksi_mapel": ["Biologi", "Geografi", "IPS"]
}
```

---

### 3. Madrasah (Kemenag) — Pendekatan Berbasis Cinta
**Pendekatan:** Pembelajaran Berbasis Kasih Sayang & Spiritualitas

**Karakteristik:**
- Integrasi nilai-nilai spiritual Islam
- Pembelajaran dengan pendekatan kasih sayang
- Akhlak mulia sebagai output utama
- Hubungan vertikal (dengan Allah) & horizontal (dengan sesama)

**Dimensi Cinta:**
1. **Cinta kepada Allah** (spiritual)
2. **Cinta kepada Rasul** (keteladanan)
3. **Cinta kepada sesama** (sosial)
4. **Cinta kepada ilmu** (akademik)
5. **Cinta kepada lingkungan** (ekologi)

**Contoh Soal:**
> "Dalam surat Ar-Rahman ayat 33, Allah menyebut ilmu sebagai kekuatan untuk 'menembus langit dan bumi'. Bagaimana kamu mengaplikasikan ilmu matematika sebagai bentuk syukur atas nikmat akal yang diberikan Allah?"

**Tags khusus:**
```json
{
  "pendekatan": "cinta",
  "dimensi_cinta": ["ilahi", "ilmu"],
  "akhlak": ["syukur", "amanah"],
  "integrasi_nilai": "tauhid_dalam_sains"
}
```

---

## Database Schema Update

### Tabel: cbt_bank_soal

```sql
ALTER TABLE cbt_bank_soal 
  ADD COLUMN pendekatan_pembelajaran ENUM(
    'standar',           -- Sekolah umum
    'deep_learning',     -- Dinas (pembelajaran mendalam)
    'cinta'              -- Madrasah (berbasis kasih sayang)
  ) DEFAULT 'standar',
  
  ADD COLUMN institusi_type ENUM(
    'sekolah_umum',      -- SD, SMP, SMA, SMK
    'dinas',             -- Sekolah dinas
    'madrasah'           -- MI, MTs, MA
  ) DEFAULT 'sekolah_umum';
```

### Tabel: cbt_soal

```sql
ALTER TABLE cbt_soal
  ADD COLUMN pendekatan_tags JSON DEFAULT NULL COMMENT 'Tags khusus per pendekatan';

-- Contoh JSON untuk deep learning:
-- {"tingkat_kedalaman": "transfer", "koneksi_mapel": ["IPA", "Matematika"]}

-- Contoh JSON untuk cinta:
-- {"dimensi_cinta": ["ilahi", "ilmu"], "akhlak": ["syukur"], "nilai_islam": "tauhid"}
```

---

## Filter & Pencarian

### Frontend Filters

**Semua institusi:**
- Kurikulum Merdeka (default, tidak bisa diubah)
- Fase (A-F)
- Capaian Pembelajaran

**Tambahan untuk Dinas:**
- Tingkat kedalaman: Surface / Deep / Transfer
- Koneksi mapel: Multi-disiplin

**Tambahan untuk Madrasah:**
- Dimensi cinta: Ilahi / Sesama / Ilmu / Lingkungan
- Akhlak: Jujur / Amanah / Istiqomah / Ihsan
- Integrasi nilai Islam

---

## API Endpoints

### GET /banks?pendekatan=deep_learning

**Response:**
```json
{
  "banks": [
    {
      "id": 1,
      "nama": "Bank Soal IPA Terpadu - Deep Learning",
      "kurikulum": "MERDEKA",
      "pendekatan_pembelajaran": "deep_learning",
      "institusi_type": "dinas",
      "fase": "D",
      "deskripsi": "Soal berbasis pemahaman mendalam & transfer learning"
    }
  ]
}
```

### GET /banks?pendekatan=cinta

**Response:**
```json
{
  "banks": [
    {
      "id": 2,
      "nama": "Bank Soal Matematika Islami",
      "kurikulum": "MERDEKA",
      "pendekatan_pembelajaran": "cinta",
      "institusi_type": "madrasah",
      "fase": "D",
      "deskripsi": "Soal dengan integrasi nilai-nilai spiritual Islam"
    }
  ]
}
```

---

## Frontend Components Update

### BankSoalManager — Filter Update

```typescript
// Tambahan filter
<select name="pendekatan">
  <option value="">Semua Pendekatan</option>
  <option value="standar">Standar</option>
  <option value="deep_learning">Deep Learning (Dinas)</option>
  <option value="cinta">Berbasis Cinta (Madrasah)</option>
</select>

<select name="institusi_type">
  <option value="">Semua Institusi</option>
  <option value="sekolah_umum">Sekolah Umum</option>
  <option value="dinas">Dinas Pendidikan</option>
  <option value="madrasah">Madrasah</option>
</select>
```

### QuestionEditor — Conditional Fields

```typescript
// Jika pendekatan = deep_learning
{pendekatanBank === 'deep_learning' && (
  <>
    <label>Tingkat Kedalaman</label>
    <select>
      <option value="surface">Surface (mengingat)</option>
      <option value="deep">Deep (memahami)</option>
      <option value="transfer">Transfer (aplikasi baru)</option>
    </select>
    
    <label>Koneksi Mata Pelajaran</label>
    <MultiSelect options={allMapel} />
  </>
)}

// Jika pendekatan = cinta
{pendekatanBank === 'cinta' && (
  <>
    <label>Dimensi Cinta</label>
    <CheckboxGroup>
      <Checkbox value="ilahi">Cinta kepada Allah</Checkbox>
      <Checkbox value="rasul">Cinta kepada Rasul</Checkbox>
      <Checkbox value="sesama">Cinta kepada Sesama</Checkbox>
      <Checkbox value="ilmu">Cinta kepada Ilmu</Checkbox>
      <Checkbox value="lingkungan">Cinta kepada Lingkungan</Checkbox>
    </CheckboxGroup>
    
    <label>Akhlak yang Dikembangkan</label>
    <CheckboxGroup>
      <Checkbox value="jujur">Jujur</Checkbox>
      <Checkbox value="amanah">Amanah</Checkbox>
      <Checkbox value="istiqomah">Istiqomah</Checkbox>
      <Checkbox value="ihsan">Ihsan</Checkbox>
    </CheckboxGroup>
    
    <label>Ayat/Hadits Relevan (opsional)</label>
    <textarea placeholder="Contoh: QS Ar-Rahman 33" />
  </>
)}
```

---

## Contoh Implementasi

### Contoh 1: Soal Standar (Sekolah Umum)

**Bank:** Matematika Fase D  
**Pendekatan:** Standar  
**Soal:**
> "Hitunglah luas segitiga dengan alas 10 cm dan tinggi 8 cm"

**CP:** MAT.D.3 (Geometri bidang datar)  
**Kriteria:** BSH (jika benar semua langkah)

---

### Contoh 2: Soal Deep Learning (Dinas)

**Bank:** IPA Terpadu Fase D  
**Pendekatan:** Deep Learning  
**Soal:**
> "Seorang petani mengeluhkan tanaman padinya menguning meski sudah diberi pupuk urea (nitrogen). Setelah dianalisis, pH tanah 4.5 (asam). 
> 
> Analisis:
> 1. Mengapa nitrogen tidak diserap optimal di pH asam?
> 2. Bagaimana ini berkaitan dengan konsep reaksi kimia dan biologi sel?
> 3. Solusi apa yang bisa diterapkan, dan jelaskan mekanismenya"

**Tags:**
```json
{
  "tingkat_kedalaman": "transfer",
  "koneksi_mapel": ["Biologi", "Kimia", "Pertanian"],
  "real_world_context": true
}
```

**CP:** IPA.D.2 (Ekosistem & interaksi) + KIM.D.1 (Reaksi kimia)  
**Kriteria:** SB (jika bisa transfer & koneksi multi-disiplin)

---

### Contoh 3: Soal Berbasis Cinta (Madrasah)

**Bank:** Matematika Islami Fase D  
**Pendekatan:** Cinta  
**Soal:**
> "Dalam hadits riwayat Bukhari, Rasulullah SAW bersabda: 'Pemberian terbaik adalah yang dilakukan dengan tangan kanan, dimulai dari yang terdekat.'
>
> Seorang dermawan memiliki Rp 10.000.000 untuk disedekahkan. Ia ingin membagi ke:
> - Keluarga terdekat (40%)
> - Tetangga (30%)
> - Yatim piatu (20%)
> - Masjid (10%)
>
> Pertanyaan:
> 1. Hitunglah masing-masing jumlah sedekah (kompetensi matematika)
> 2. Mengapa Rasulullah mengajarkan dimulai dari yang terdekat? (refleksi akhlak)
> 3. Bagaimana kamu bisa menerapkan prinsip ini dalam kehidupan sehari-hari? (transfer nilai)"

**Tags:**
```json
{
  "dimensi_cinta": ["ilahi", "sesama", "ilmu"],
  "akhlak": ["amanah", "ihsan"],
  "referensi": "Hadits Bukhari 1426",
  "integrasi_nilai": "sedekah_dalam_matematika"
}
```

**CP:** MAT.D.4 (Persentase) + Akhlak (Kedermawanan)  
**Kriteria:** SB (jika bisa hitung benar + refleksi nilai mendalam)

---

## Migration Path

### Existing Data

**Semua bank soal existing:**
```sql
UPDATE cbt_bank_soal 
SET 
  kurikulum = 'MERDEKA',  -- Semua pakai Kurikulum Merdeka
  pendekatan_pembelajaran = 'standar',
  institusi_type = CASE 
    WHEN school_id IN (SELECT id FROM schools WHERE jenis = 'madrasah') THEN 'madrasah'
    WHEN school_id IN (SELECT id FROM schools WHERE jenis = 'dinas') THEN 'dinas'
    ELSE 'sekolah_umum'
  END
WHERE kurikulum = 'K13' OR kurikulum IS NULL;
```

---

## Summary

**Prinsip:**
1. **Satu kurikulum:** Kurikulum Merdeka (tidak ada K13)
2. **Tiga pendekatan:** Standar / Deep Learning / Cinta
3. **Fleksibel:** Sekolah bisa pilih pendekatan sesuai visi

**Benefit:**
- Tetap comply dengan kebijakan Kemendikbud (Kurikulum Merdeka)
- Akomodasi kebutuhan Dinas (deep learning pedagogy)
- Akomodasi kebutuhan Madrasah (nilai-nilai Islam)
- Database tetap sederhana (satu kurikulum)

---

**Kesimpulan:** K13 deprecated, semua pakai Kurikulum Merdeka dengan pendekatan berbeda! 🚀

**Next:** Implementasi Phase 2 dengan 3 pendekatan ini?
