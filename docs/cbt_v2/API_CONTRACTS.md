# CBT V2 API Contracts

**Version**: 1.0.0  
**Last Updated**: 2025-12-05  
**Status**: Phase 1 Foundation

## Overview

API contracts untuk CBT V2 dengan dukungan Kurikulum Merdeka penuh.

### Design Principles

1. **RESTful**: Resource-based URLs, standard HTTP methods
2. **Tenant-aware**: All endpoints auto-filtered by school_id from session
3. **Feature flag aware**: V2 endpoints only available when `NOS_CBT_V2_ENABLED=true`
4. **Versioned**: `/api/v1/cbt_v2/` namespace untuk backward compatibility
5. **Consistent responses**: Standard envelope `{status, data, errors, meta}`

### Base URL

```
https://{tenant}.nalarist-os.duckdns.org/api/v1/cbt_v2/
```

### Authentication

All endpoints require:
- Valid session with `school_id`
- CSRF token for POST/PUT/DELETE
- Role-based access control (admin, guru, siswa)

### Response Envelope

```json
{
  "status": "success|error",
  "data": {},
  "errors": [],
  "meta": {
    "timestamp": "2025-12-05T10:30:00Z",
    "version": "1.0.0"
  }
}
```

---

## 1. Question Banks (Bank Soal)

### 1.1 List Banks

**Endpoint**: `GET /banks`

**Query Parameters**:
```
?page=1
&limit=20
&kurikulum=MERDEKA|K13
&jenjang=SMP|SMA
&kelas=7-12
&mapel_id=123
&search=Trigonometri
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "banks": [
      {
        "id": 1,
        "nama": "Bank Soal Matematika Fase D",
        "kurikulum": "MERDEKA",
        "jenjang": "SMP",
        "kelas": "7,8,9",
        "fase": "D",
        "mapel_id": 5,
        "mapel_nama": "Matematika",
        "total_soal": 150,
        "created_by": "Pak Budi",
        "created_at": "2025-11-01T08:00:00Z",
        "updated_at": "2025-12-01T10:30:00Z"
      }
    ],
    "pagination": {
      "total": 45,
      "page": 1,
      "limit": 20,
      "pages": 3
    }
  }
}
```

**Errors**:
- `401`: Not authenticated
- `403`: Insufficient permissions

---

### 1.2 Get Bank Details

**Endpoint**: `GET /banks/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 1,
    "nama": "Bank Soal Matematika Fase D",
    "kurikulum": "MERDEKA",
    "jenjang": "SMP",
    "kelas": "7,8,9",
    "fase": "D",
    "mapel_id": 5,
    "mapel_nama": "Matematika",
    "deskripsi": "Kumpulan soal matematika untuk fase D (kelas 7-9)",
    "total_soal": 150,
    "breakdown": {
      "pilihan_ganda": 100,
      "essay": 30,
      "menjodohkan": 20
    },
    "capaian_pembelajaran": [
      {
        "id": 10,
        "kode": "MAT.D.1",
        "deskripsi": "Memahami konsep bilangan bulat",
        "jumlah_soal": 25
      }
    ],
    "created_by": "Pak Budi",
    "created_at": "2025-11-01T08:00:00Z",
    "updated_at": "2025-12-01T10:30:00Z"
  }
}
```

**Errors**:
- `404`: Bank not found
- `403`: Access denied (different tenant)

---

### 1.3 Create Bank

**Endpoint**: `POST /banks`

**Request Body**:
```json
{
  "nama": "Bank Soal IPA Fase C",
  "kurikulum": "MERDEKA",
  "jenjang": "SD",
  "kelas": "5,6",
  "fase": "C",
  "mapel_id": 8,
  "deskripsi": "Kumpulan soal IPA untuk fase C"
}
```

**Validation Rules**:
- `nama`: required, max 200 chars
- `kurikulum`: required, enum [MERDEKA, K13]
- `jenjang`: required, enum [SD, SMP, SMA, SMK]
- `kelas`: required, comma-separated numbers
- `fase`: required if kurikulum=MERDEKA, enum [A-F]
- `mapel_id`: required, exists in mata_pelajaran

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 46,
    "nama": "Bank Soal IPA Fase C",
    "kurikulum": "MERDEKA",
    "created_at": "2025-12-05T10:30:00Z"
  }
}
```

**Errors**:
- `400`: Validation failed
- `409`: Duplicate bank name in this tenant
- `403`: User not allowed to create banks

---

### 1.4 Update Bank

**Endpoint**: `PUT /banks/{id}`

**Request Body**: Same as Create (partial updates allowed)

**Response**: Same as Get Bank Details

**Errors**:
- `404`: Bank not found
- `400`: Validation failed
- `403`: Access denied

---

### 1.5 Delete Bank

**Endpoint**: `DELETE /banks/{id}`

**Query Parameters**:
```
?force=false  // If true, hard delete. Otherwise soft delete.
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "message": "Bank soal berhasil dihapus (soft delete)",
    "affected_questions": 150
  }
}
```

**Errors**:
- `404`: Bank not found
- `409`: Bank is used in active jadwal (exams in progress)
- `403`: Access denied

---

## 2. Questions (Soal)

### 2.1 List Questions in Bank

**Endpoint**: `GET /banks/{bank_id}/questions`

**Query Parameters**:
```
?page=1
&limit=50
&tipe=pilihan_ganda|essay|menjodohkan
&tingkat=mudah|sedang|sulit
&cp_id=10
&has_media=true|false
&search=pythagoras
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "questions": [
      {
        "id": 501,
        "pertanyaan": "Hitunglah nilai x dari persamaan 2x + 5 = 15",
        "tipe": "pilihan_ganda",
        "tingkat_kesulitan": "sedang",
        "poin": 10,
        "has_media": false,
        "capaian_pembelajaran": {
          "id": 10,
          "kode": "MAT.D.1",
          "deskripsi": "Memahami aljabar dasar"
        },
        "profil_pelajar": {
          "dimensi": ["bernalar_kritis"],
          "sub_elemen": ["memperoleh_dan_memproses_informasi"]
        },
        "created_at": "2025-11-15T09:00:00Z"
      }
    ],
    "pagination": {
      "total": 150,
      "page": 1,
      "limit": 50,
      "pages": 3
    }
  }
}
```

---

### 2.2 Get Question Details

**Endpoint**: `GET /questions/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 501,
    "bank_soal_id": 1,
    "pertanyaan": "Hitunglah nilai x dari persamaan 2x + 5 = 15",
    "tipe": "pilihan_ganda",
    "tingkat_kesulitan": "sedang",
    "poin": 10,
    "opsi": [
      {
        "label": "A",
        "text": "x = 5",
        "is_correct": true
      },
      {
        "label": "B",
        "text": "x = 10",
        "is_correct": false
      },
      {
        "label": "C",
        "text": "x = 20",
        "is_correct": false
      },
      {
        "label": "D",
        "text": "x = -5",
        "is_correct": false
      }
    ],
    "pembahasan": "2x + 5 = 15\n2x = 10\nx = 5",
    "media": [
      {
        "id": 10,
        "type": "image",
        "url": "/uploads/cbt/{tenant}/soal/501_diagram.png",
        "filename": "diagram.png",
        "size": 45678
      }
    ],
    "capaian_pembelajaran": {
      "id": 10,
      "kode": "MAT.D.1",
      "deskripsi": "Memahami aljabar dasar"
    },
    "profil_pelajar": {
      "dimensi": ["bernalar_kritis"],
      "sub_elemen": ["memperoleh_dan_memproses_informasi"]
    },
    "asesmen_type": "formatif",
    "created_by": "Bu Ani",
    "created_at": "2025-11-15T09:00:00Z",
    "updated_at": "2025-11-20T14:30:00Z"
  }
}
```

---

### 2.3 Create Question

**Endpoint**: `POST /banks/{bank_id}/questions`

**Request Body**:
```json
{
  "pertanyaan": "Sebutkan 3 jenis sudut berdasarkan besar sudutnya",
  "tipe": "essay",
  "tingkat_kesulitan": "mudah",
  "poin": 15,
  "capaian_pembelajaran_id": 12,
  "profil_pelajar": {
    "dimensi": ["bernalar_kritis"],
    "sub_elemen": ["memperoleh_dan_memproses_informasi"]
  },
  "asesmen_type": "formatif",
  "pembahasan": "Sudut lancip (<90°), sudut siku-siku (90°), sudut tumpul (>90°)"
}
```

**Validation Rules**:
- `pertanyaan`: required, max 5000 chars
- `tipe`: required, enum [pilihan_ganda, essay, menjodohkan, benar_salah]
- `tingkat_kesulitan`: required, enum [mudah, sedang, sulit]
- `poin`: required, integer, min 1, max 100
- `capaian_pembelajaran_id`: required, exists in cbt_capaian_pembelajaran
- `profil_pelajar`: optional, valid JSON structure
- `asesmen_type`: optional, enum [formatif, sumatif, diagnostik]
- `opsi`: required if tipe=pilihan_ganda, array of {label, text, is_correct}

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 502,
    "pertanyaan": "Sebutkan 3 jenis sudut...",
    "created_at": "2025-12-05T10:45:00Z"
  }
}
```

**Errors**:
- `400`: Validation failed
- `404`: Bank not found
- `403`: Access denied

---

### 2.4 Update Question

**Endpoint**: `PUT /questions/{id}`

**Request Body**: Same as Create (partial updates allowed)

**Response**: Same as Get Question Details

**Errors**:
- `404`: Question not found
- `400`: Validation failed
- `409`: Question is locked (used in active exam)

---

### 2.5 Delete Question

**Endpoint**: `DELETE /questions/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "message": "Soal berhasil dihapus"
  }
}
```

**Errors**:
- `404`: Question not found
- `409`: Question is used in active jadwal
- `403`: Access denied

---

### 2.6 Upload Question Media

**Endpoint**: `POST /questions/{id}/media`

**Request**: `multipart/form-data`
```
file: (binary)
type: image|audio|video
caption: "Diagram segitiga siku-siku"
```

**Validation**:
- `file`: required, max 10MB
- `type`: required, enum [image, audio, video]
- Allowed extensions: jpg, png, gif, mp3, mp4
- Tenant isolation: File stored in `/uploads/cbt/{tenant}/soal/{question_id}/`

**Response**:
```json
{
  "status": "success",
  "data": {
    "media_id": 11,
    "url": "/uploads/cbt/t_demo/soal/502/diagram_1733394300.png",
    "filename": "diagram.png",
    "size": 123456,
    "type": "image"
  }
}
```

**Errors**:
- `400`: Invalid file type or size
- `413`: File too large
- `500`: Upload failed (disk full, permissions)

---

### 2.7 Delete Question Media

**Endpoint**: `DELETE /questions/{id}/media/{media_id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "message": "Media berhasil dihapus"
  }
}
```

---

## 3. Capaian Pembelajaran (CP)

### 3.1 List CP by Mapel & Fase

**Endpoint**: `GET /capaian-pembelajaran`

**Query Parameters**:
```
?mapel_id=5
&fase=D
&search=aljabar
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "capaian_pembelajaran": [
      {
        "id": 10,
        "kode": "MAT.D.1",
        "deskripsi": "Memahami konsep aljabar dasar dan operasinya",
        "fase": "D",
        "mapel_id": 5,
        "mapel_nama": "Matematika",
        "elemen": "Aljabar",
        "sub_elemen": "Persamaan Linear",
        "jumlah_soal": 25
      }
    ]
  }
}
```

---

### 3.2 Get CP Details

**Endpoint**: `GET /capaian-pembelajaran/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 10,
    "kode": "MAT.D.1",
    "deskripsi": "Memahami konsep aljabar dasar dan operasinya",
    "fase": "D",
    "kelas_applicable": "7,8,9",
    "mapel_id": 5,
    "mapel_nama": "Matematika",
    "elemen": "Aljabar",
    "sub_elemen": "Persamaan Linear",
    "contoh_aktivitas": "Menyelesaikan persamaan linear satu variabel",
    "jumlah_soal": 25,
    "created_at": "2025-10-01T00:00:00Z"
  }
}
```

---

### 3.3 Create CP (Admin only)

**Endpoint**: `POST /capaian-pembelajaran`

**Request Body**:
```json
{
  "kode": "MAT.D.2",
  "deskripsi": "Memahami konsep geometri bidang datar",
  "fase": "D",
  "mapel_id": 5,
  "elemen": "Geometri",
  "sub_elemen": "Bidang Datar",
  "contoh_aktivitas": "Menghitung luas dan keliling bangun datar"
}
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 51,
    "kode": "MAT.D.2",
    "created_at": "2025-12-05T11:00:00Z"
  }
}
```

**Errors**:
- `400`: Validation failed
- `409`: Kode CP already exists
- `403`: Only admin can create CP

---

## 4. Exam Schedules (Jadwal)

### 4.1 List Schedules

**Endpoint**: `GET /jadwal`

**Query Parameters**:
```
?status=scheduled|active|completed
&kelas_id=10
&mapel_id=5
&tanggal_mulai=2025-12-01
&tanggal_selesai=2025-12-31
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "jadwal": [
      {
        "id": 20,
        "nama": "Ulangan Harian Matematika Bab 2",
        "bank_soal_id": 1,
        "bank_nama": "Bank Soal Matematika Fase D",
        "kelas_id": 10,
        "kelas_nama": "7A",
        "mapel_id": 5,
        "mapel_nama": "Matematika",
        "tanggal_mulai": "2025-12-10T08:00:00Z",
        "tanggal_selesai": "2025-12-10T09:30:00Z",
        "durasi": 90,
        "jumlah_soal": 30,
        "total_siswa": 32,
        "siswa_selesai": 0,
        "status": "scheduled",
        "created_at": "2025-12-01T10:00:00Z"
      }
    ],
    "pagination": {
      "total": 15,
      "page": 1,
      "limit": 20,
      "pages": 1
    }
  }
}
```

---

### 4.2 Get Schedule Details

**Endpoint**: `GET /jadwal/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 20,
    "nama": "Ulangan Harian Matematika Bab 2",
    "bank_soal_id": 1,
    "bank_nama": "Bank Soal Matematika Fase D",
    "kelas_id": 10,
    "kelas_nama": "7A",
    "mapel_id": 5,
    "mapel_nama": "Matematika",
    "tanggal_mulai": "2025-12-10T08:00:00Z",
    "tanggal_selesai": "2025-12-10T09:30:00Z",
    "durasi": 90,
    "jumlah_soal": 30,
    "acak_soal": true,
    "acak_opsi": true,
    "tampilkan_hasil": false,
    "kriteria_penilaian": "MERDEKA",
    "breakdown_kriteria": {
      "BB": "<50",
      "MB": "50-69",
      "BSH": "70-84",
      "SB": ">=85"
    },
    "peserta": {
      "total": 32,
      "selesai": 0,
      "sedang_mengerjakan": 0,
      "belum_mulai": 32
    },
    "status": "scheduled",
    "created_by": "Bu Ani",
    "created_at": "2025-12-01T10:00:00Z"
  }
}
```

---

### 4.3 Create Schedule

**Endpoint**: `POST /jadwal`

**Request Body**:
```json
{
  "nama": "Ulangan Tengah Semester IPA",
  "bank_soal_id": 5,
  "kelas_id": 12,
  "mapel_id": 8,
  "tanggal_mulai": "2025-12-15T08:00:00Z",
  "tanggal_selesai": "2025-12-15T10:00:00Z",
  "durasi": 120,
  "jumlah_soal": 40,
  "acak_soal": true,
  "acak_opsi": true,
  "tampilkan_hasil": false,
  "kriteria_penilaian": "MERDEKA"
}
```

**Validation Rules**:
- `nama`: required, max 200 chars
- `bank_soal_id`: required, exists, same tenant
- `kelas_id`: required, exists, same tenant
- `mapel_id`: required, exists
- `tanggal_mulai`: required, ISO8601, future date
- `tanggal_selesai`: required, after tanggal_mulai
- `durasi`: required, integer, 1-480 minutes
- `jumlah_soal`: required, <= bank total soal
- `kriteria_penilaian`: optional, enum [MERDEKA, K13]

**Response**:
```json
{
  "status": "success",
  "data": {
    "id": 21,
    "nama": "Ulangan Tengah Semester IPA",
    "created_at": "2025-12-05T11:15:00Z",
    "peserta_assigned": 28
  }
}
```

**Errors**:
- `400`: Validation failed
- `409`: Schedule conflicts with existing jadwal
- `403`: Access denied

---

### 4.4 Update Schedule

**Endpoint**: `PUT /jadwal/{id}`

**Request Body**: Same as Create (partial updates allowed)

**Response**: Same as Get Schedule Details

**Errors**:
- `404`: Schedule not found
- `409`: Cannot update active/completed schedule
- `400`: Validation failed

---

### 4.5 Delete Schedule

**Endpoint**: `DELETE /jadwal/{id}`

**Response**:
```json
{
  "status": "success",
  "data": {
    "message": "Jadwal berhasil dihapus",
    "affected_students": 32
  }
}
```

**Errors**:
- `404`: Schedule not found
- `409`: Cannot delete active schedule
- `403`: Access denied

---

## 5. Student Answers (Jawaban Siswa)

### 5.1 Get Student Progress

**Endpoint**: `GET /jadwal/{jadwal_id}/siswa/{siswa_id}/progress`

**Response**:
```json
{
  "status": "success",
  "data": {
    "jadwal_id": 20,
    "siswa_id": 150,
    "siswa_nama": "Ahmad Zaki",
    "status": "in_progress",
    "waktu_mulai": "2025-12-10T08:05:00Z",
    "waktu_selesai": null,
    "durasi_terpakai": 25,
    "durasi_total": 90,
    "soal_dijawab": 15,
    "soal_total": 30,
    "progress_pct": 50
  }
}
```

---

### 5.2 Submit Answer

**Endpoint**: `POST /jadwal/{jadwal_id}/jawaban`

**Request Body**:
```json
{
  "soal_id": 501,
  "jawaban": "A",
  "waktu_jawab": 45,
  "ragu_ragu": false
}
```

**Validation**:
- `soal_id`: required, exists in this jadwal
- `jawaban`: required (can be null for skip)
- `waktu_jawab`: required, seconds
- `ragu_ragu`: optional, boolean

**Response**:
```json
{
  "status": "success",
  "data": {
    "soal_id": 501,
    "saved": true,
    "timestamp": "2025-12-10T08:30:15Z"
  }
}
```

---

### 5.3 Finish Exam

**Endpoint**: `POST /jadwal/{jadwal_id}/selesai`

**Request Body**:
```json
{
  "confirm": true
}
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "jadwal_id": 20,
    "siswa_id": 150,
    "waktu_selesai": "2025-12-10T09:20:00Z",
    "total_waktu": 75,
    "soal_dijawab": 30,
    "nilai": 85.5,
    "kriteria": "SB"
  }
}
```

---

## 6. Results & Reports (Nilai & Laporan)

### 6.1 Get Exam Results

**Endpoint**: `GET /jadwal/{jadwal_id}/hasil`

**Query Parameters**:
```
?order_by=nilai|nama
&order=asc|desc
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "jadwal": {
      "id": 20,
      "nama": "Ulangan Harian Matematika Bab 2",
      "tanggal": "2025-12-10",
      "kelas": "7A"
    },
    "statistik": {
      "total_siswa": 32,
      "sudah_selesai": 30,
      "belum_selesai": 2,
      "nilai_tertinggi": 95,
      "nilai_terendah": 45,
      "nilai_rata_rata": 75.5,
      "breakdown_kriteria": {
        "SB": 8,
        "BSH": 12,
        "MB": 7,
        "BB": 3
      }
    },
    "hasil": [
      {
        "siswa_id": 150,
        "siswa_nama": "Ahmad Zaki",
        "nis": "2024001",
        "nilai": 85.5,
        "kriteria": "SB",
        "benar": 27,
        "salah": 3,
        "kosong": 0,
        "waktu_pengerjaan": 75,
        "status": "selesai"
      }
    ]
  }
}
```

---

### 6.2 Get Individual Result Detail

**Endpoint**: `GET /jadwal/{jadwal_id}/siswa/{siswa_id}/hasil`

**Response**:
```json
{
  "status": "success",
  "data": {
    "siswa": {
      "id": 150,
      "nama": "Ahmad Zaki",
      "nis": "2024001",
      "kelas": "7A"
    },
    "jadwal": {
      "id": 20,
      "nama": "Ulangan Harian Matematika Bab 2"
    },
    "nilai": {
      "total": 85.5,
      "kriteria": "SB",
      "benar": 27,
      "salah": 3,
      "kosong": 0
    },
    "waktu": {
      "mulai": "2025-12-10T08:05:00Z",
      "selesai": "2025-12-10T09:20:00Z",
      "durasi": 75
    },
    "breakdown_cp": [
      {
        "cp_kode": "MAT.D.1",
        "cp_deskripsi": "Aljabar dasar",
        "jumlah_soal": 10,
        "benar": 8,
        "persen": 80
      }
    ],
    "jawaban": [
      {
        "soal_id": 501,
        "pertanyaan": "Hitunglah nilai x...",
        "jawaban_siswa": "A",
        "jawaban_benar": "A",
        "is_correct": true,
        "poin": 10,
        "waktu_jawab": 45
      }
    ]
  }
}
```

---

### 6.3 Export Results (Excel)

**Endpoint**: `GET /jadwal/{jadwal_id}/export`

**Query Parameters**:
```
?format=xlsx|csv
```

**Response**: Binary file download
- Filename: `Hasil_UH_Matematika_7A_2025-12-10.xlsx`
- Content-Type: `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`

---

## 7. Analytics & Insights

### 7.1 Question Performance

**Endpoint**: `GET /questions/{id}/analytics`

**Response**:
```json
{
  "status": "success",
  "data": {
    "soal_id": 501,
    "pertanyaan": "Hitunglah nilai x...",
    "statistik": {
      "total_dijawab": 150,
      "benar": 120,
      "salah": 30,
      "tingkat_kesulitan_aktual": 0.8,
      "tingkat_kesulitan_teoritis": "sedang",
      "discrimination_index": 0.65,
      "rekomendasi": "Soal bagus, pertahankan"
    },
    "breakdown_opsi": [
      {
        "opsi": "A",
        "dipilih": 120,
        "persen": 80,
        "is_correct": true
      },
      {
        "opsi": "B",
        "dipilih": 15,
        "persen": 10,
        "is_correct": false
      }
    ]
  }
}
```

---

### 7.2 CP Achievement Overview

**Endpoint**: `GET /analytics/cp-achievement`

**Query Parameters**:
```
?kelas_id=10
&mapel_id=5
&periode=2025-12
```

**Response**:
```json
{
  "status": "success",
  "data": {
    "periode": "December 2025",
    "kelas": "7A",
    "mapel": "Matematika",
    "overview": {
      "total_cp": 15,
      "cp_tercapai": 10,
      "persen_ketercapaian": 67
    },
    "detail_cp": [
      {
        "cp_kode": "MAT.D.1",
        "cp_deskripsi": "Aljabar dasar",
        "rata_rata_kelas": 78,
        "kriteria_dominan": "BSH",
        "siswa_tercapai": 25,
        "siswa_total": 32,
        "persen": 78
      }
    ]
  }
}
```

---

## Error Codes Reference

### 400 Bad Request
- `VALIDATION_FAILED`: Input validation error
- `INVALID_JSON`: Malformed JSON body
- `MISSING_FIELD`: Required field missing

### 401 Unauthorized
- `NOT_AUTHENTICATED`: No valid session
- `SESSION_EXPIRED`: Session timed out
- `INVALID_CREDENTIALS`: Wrong username/password

### 403 Forbidden
- `INSUFFICIENT_PERMISSIONS`: User role not allowed
- `TENANT_MISMATCH`: Resource belongs to different tenant
- `CSRF_TOKEN_INVALID`: CSRF validation failed

### 404 Not Found
- `RESOURCE_NOT_FOUND`: Requested resource doesn't exist
- `ENDPOINT_NOT_FOUND`: Invalid API endpoint

### 409 Conflict
- `DUPLICATE_ENTRY`: Unique constraint violation
- `RESOURCE_LOCKED`: Resource in use, can't modify
- `SCHEDULE_CONFLICT`: Time conflict with existing schedule

### 500 Internal Server Error
- `DATABASE_ERROR`: Database query failed
- `FILE_UPLOAD_ERROR`: File operation failed
- `UNKNOWN_ERROR`: Unexpected server error

---

## Rate Limiting

All endpoints rate-limited per tenant:
- **Read operations**: 1000 req/minute
- **Write operations**: 100 req/minute
- **File uploads**: 20 req/minute

Rate limit headers:
```
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 847
X-RateLimit-Reset: 1733394600
```

---

## Versioning & Deprecation

- Current version: **v1.0.0**
- Breaking changes will bump major version
- Deprecated endpoints supported for 6 months
- Deprecation notice in response headers:
  ```
  X-API-Deprecated: true
  X-API-Sunset: 2026-06-01
  X-API-Replacement: /api/v2/banks
  ```

---

## Feature Flags

Endpoints respect feature flags:
- `NOS_CBT_V2_ENABLED`: Master switch
- `NOS_CBT_V2_PHASE_1`: Foundation (banks, questions, CP)
- `NOS_CBT_V2_PHASE_2`: Exam engine (jadwal, siswa answers)
- `NOS_CBT_V2_PHASE_3`: Analytics (reports, insights)
- `NOS_CBT_V2_PHASE_4`: AI features (auto-grading, recommendations)

If flag disabled, endpoints return:
```json
{
  "status": "error",
  "errors": [
    {
      "code": "FEATURE_DISABLED",
      "message": "CBT V2 feature not enabled for this tenant"
    }
  ]
}
```

---

## Testing Endpoints

Use test mode header for safe testing:
```
X-Test-Mode: true
```

Test mode behavior:
- No real data modification
- Returns mock data
- No side effects (emails, notifications)
- Faster response (no actual processing)

---

**Next Steps**:
1. Implement controllers for each endpoint group
2. Create request validation rules
3. Build response formatters
4. Write integration tests
5. Document authentication flow

**Maintainer**: Nalarist OS Backend Team  
**Version**: 1.0.0  
**Last Updated**: 2025-12-05
