# 📊 Prompt Flowchart Sistem OBE — Dipisah Per Role

> Setiap role memiliki flowchart tersendiri berdasarkan analisis kode nyata dari controller Laravel.
> Pembatasan akses hanya lewat `session('siakad_user_role')` — hanya **role = 5 (Dosen)** yang benar-benar difilter.

---

## 🟦 FLOWCHART ROLE 1 — ADMIN

**Akses**: Penuh ke semua fitur, tidak ada filter role di controller manapun.

### Alur Kerja Admin:

```
START
  │
  ▼
Login via SIAKAD API
  │
  ▼
Dashboard (data dari /api/dashboard)
  │
  ├──► [MASTER DATA]
  │       ├── Tambah/Edit/Hapus Prodi
  │       ├── Tambah/Edit/Hapus Kurikulum
  │       ├── Tambah/Edit/Hapus Dosen
  │       ├── Sync Mahasiswa dari SIAKAD API
  │       ├── Sync Mata Kuliah dari SIAKAD API
  │       └── Kelola Mapping Dosen-Matkul
  │
  ├──► [STRUKTUR OBE]
  │       ├── Input PL (Profil Lulusan)
  │       ├── Input CPL (Capaian Pembelajaran Lulusan)
  │       ├── Mapping CPL → PL (CPL-PL)
  │       ├── Input CPMK (semua matkul, semua prodi)
  │       ├── Mapping CPMK → CPL (CPMK-CPL)
  │       ├── Mapping MK → CPMK (MK-CPMK)
  │       └── Input Sub-CPMK (semua)
  │
  ├──► [KONFIGURASI ASSESSMENT]
  │       ├── Input Assesment (UTS, UAS, Tugas, dll)
  │       └── Setting Bobot Assesment per Sub-CPMK
  │
  ├──► [SETTING SISTEM]
  │       ├── Setting Tahun Ajaran Aktif
  │       └── Setting Rumus Nilai Akhir (OBE / Manual)
  │
  ├──► [MONITORING & LAPORAN]
  │       ├── Lihat Statistik CPMK-CPL (semua prodi)
  │       ├── Lihat Hasil CPL semua Mahasiswa
  │       └── Push Nilai ke SIAKAD (/nilai/push)
  │
  └──► Logout
         │
        END
```

### Diagram Mermaid — Admin:

```mermaid
flowchart TD
    A1([🟦 START - ADMIN]) --> A2[Login via SIAKAD API]
    A2 --> A3[Dashboard]
    A3 --> A4

    subgraph A4[MASTER DATA]
        direction TB
        M1[Kelola Prodi & Kurikulum]
        M2[Kelola Dosen]
        M3[Sync Mahasiswa dari SIAKAD]
        M4[Sync Mata Kuliah dari SIAKAD]
        M5[Mapping Dosen-Matkul]
    end

    A4 --> A5

    subgraph A5[STRUKTUR OBE - Akses Penuh Semua Prodi]
        direction TB
        O1[Input PL\nProfil Lulusan]
        O1 --> O2[Input CPL\nCapaian Pembelajaran Lulusan]
        O2 --> O3[Mapping CPL → PL]
        O3 --> O4[Input CPMK\nSemua Matkul Semua Prodi]
        O4 --> O5[Mapping CPMK → CPL]
        O5 --> O6[Mapping MK → CPMK]
        O6 --> O7[Input Sub-CPMK\nSemua Sub-CPMK]
    end

    A5 --> A6

    subgraph A6[KONFIGURASI ASSESSMENT - Akses Penuh]
        direction TB
        AS1[Input Jenis Assesment\nUTS, UAS, Tugas, dll]
        AS1 --> AS2[Setting Bobot Assesment\nper Sub-CPMK]
    end

    A6 --> A7

    subgraph A7[SETTING & MONITORING]
        direction TB
        S1[Setting Tahun Ajaran Aktif]
        S2[Setting Rumus Nilai Akhir]
        S3[Lihat Statistik CPMK-CPL\nSemua Prodi]
        S4[Lihat Hasil CPL\nSemua Mahasiswa]
        S5[Push Nilai ke SIAKAD]
    end

    A7 --> A8([END])
```

---

## 🟩 FLOWCHART ROLE 2 — KAPRODI

**Akses**: Sama seperti Admin — **tidak ada filter role** di kode untuk Kaprodi.
> ⚠️ Catatan: Secara teknis di kode saat ini, Kaprodi memiliki akses penuh yang sama dengan Admin. Belum ada middleware/guard yang membatasi Kaprodi hanya ke prodinya sendiri.

### Alur Kerja Kaprodi:

```
START
  │
  ▼
Login via SIAKAD API
  │
  ▼
Dashboard
  │
  ├──► [SETUP STRUKTUR OBE — bisa semua prodi]
  │       ├── Input/Edit PL
  │       ├── Input/Edit CPL
  │       ├── Mapping CPL-PL
  │       ├── Input/Edit CPMK (semua matkul semua prodi)
  │       ├── Input/Edit Sub-CPMK (semua)
  │       ├── Input Assesment
  │       └── Setting Bobot Assesment
  │
  ├──► [MONITORING]
  │       ├── Lihat Statistik CPMK-CPL
  │       └── Lihat Hasil CPL Mahasiswa
  │
  └──► Logout
         │
        END
```

### Diagram Mermaid — Kaprodi:

```mermaid
flowchart TD
    K1([🟩 START - KAPRODI]) --> K2[Login via SIAKAD API]
    K2 --> K3[Dashboard]
    K3 --> K4

    subgraph K4[SETUP STRUKTUR OBE\n⚠️ Akses sama seperti Admin - Tidak Ada Filter Prodi]
        direction TB
        KO1[Input / Edit PL]
        KO1 --> KO2[Input / Edit CPL]
        KO2 --> KO3[Mapping CPL → PL]
        KO3 --> KO4[Input / Edit CPMK\nSemua matkul semua prodi]
        KO4 --> KO5[Input / Edit Sub-CPMK\nSemua Sub-CPMK]
        KO5 --> KO6[Input Assesment]
        KO6 --> KO7[Setting Bobot Assesment]
    end

    K4 --> K5

    subgraph K5[MONITORING & EVALUASI]
        direction TB
        KM1[Lihat Statistik CPMK-CPL\nSemua Prodi]
        KM1 --> KM2[Lihat Hasil CPL\nPer Mahasiswa]
        KM2 --> KM3[Evaluasi Ketercapaian CPL]
    end

    K5 --> K6([END])
```

---

## 🟧 FLOWCHART ROLE 3 — DOSEN (role = 5)

**Akses**: **Difilter ketat** — hanya bisa akses Sub-CPMK dan Nilai Assessment untuk **matkul yang diampu**.

### Controller yang memfilter Dosen (role=5):
| Controller | Method | Apa yang difilter |
|---|---|---|
| `SubCPMKController` | index, create, edit | Hanya Sub-CPMK dari matkul yang diampu |
| `CPMKController` | `getMatkulByProdi()` | Dropdown matkul hanya yang diampu |
| `NilaiAssesmentController` | index, create | Hanya mahasiswa & matkul yang diampu |

### Alur Kerja Dosen:

```
START
  │
  ▼
Login via SIAKAD API
  │
  ▼
Dashboard
  │
  ├──► [CPMK]
  │       ├── Lihat halaman CPMK (akses bebas)
  │       └── Pilih Matkul → DIFILTER hanya matkul yang diampu
  │                           └── Input CPMK untuk matkul tsb
  │
  ├──► [SUB-CPMK] ← DIFILTER KETAT
  │       ├── Index: hanya tampil Sub-CPMK dari matkul yang diampu
  │       ├── Create: hanya bisa pilih prodi dari matkul yang diampu
  │       │            └── Input Sub-CPMK baru
  │       └── Edit: sama, hanya matkul yang diampu
  │
  ├──► [ASSESMENT & BOBOT ASSESMENT]
  │       └── ⚠️ Tidak ada filter — bisa akses semua (kondisi saat ini)
  │
  ├──► [NILAI ASSESSMENT] ← FITUR UTAMA - DIFILTER KETAT
  │       ├── Pilih Prodi (hanya prodi matkul yang diampu)
  │       ├── Pilih Mata Kuliah (hanya yang diampu)
  │       ├── Pilih Tahun Ajaran
  │       ├── Pilih Kelas (dari SIAKAD API)
  │       ├── Tampil daftar mahasiswa
  │       ├── Input nilai per mahasiswa per Assessment
  │       └── Simpan → TRIGGER Kalkulasi OBE Otomatis
  │
  └──► [LIHAT HASIL]
          ├── Lihat Statistik (akses bebas)
          └── Lihat Hasil CPL (akses bebas)
```

### Diagram Mermaid — Dosen:

```mermaid
flowchart TD
    D1([🟧 START - DOSEN]) --> D2[Login via SIAKAD API]
    D2 --> D3[Dashboard]
    D3 --> D4[Akses Sistem]

    D4 --> D5
    subgraph D5[CPMK - Filter Parsial]
        direction TB
        DC1[Buka Halaman CPMK] --> DC2{Pilih Matkul}
        DC2 -->|🔒 Difilter| DC3[Hanya tampil matkul\nyang diampu]
        DC3 --> DC4[Input CPMK untuk\nmatkul yang diampu]
    end

    D4 --> D6
    subgraph D6[SUB-CPMK - Filter Ketat]
        direction TB
        DS1[🔒 Index: Hanya Sub-CPMK\ndari matkul yang diampu]
        DS1 --> DS2[🔒 Create: Prodi difilter\nberdasarkan matkul diampu]
        DS2 --> DS3[Input Sub-CPMK Baru]
        DS3 --> DS4[🔒 Edit: Sama,\nhanya matkul diampu]
    end

    D4 --> D7
    subgraph D7["ASSESMENT & BOBOT ⚠️ Tidak Ada Filter"]
        direction TB
        DA1[Bisa akses semua\nAssesment & Bobot Assesment]
    end

    D4 --> D8
    subgraph D8[NILAI ASSESSMENT - Filter Ketat ← FITUR UTAMA]
        direction TB
        DN1[🔒 Pilih Prodi\nHanya prodi matkul diampu]
        DN1 --> DN2[🔒 Pilih Mata Kuliah\nHanya yang diampu]
        DN2 --> DN3[Pilih Tahun Ajaran\ndari SIAKAD API]
        DN3 --> DN4[Pilih Kelas\ndari SIAKAD API]
        DN4 --> DN5[🔒 Tampil Daftar Mahasiswa\nHanya peserta matkul tsb]
        DN5 --> DN6[Input Nilai per Mahasiswa\nper Assessment]
        DN6 --> DN7{Nilai Valid?}
        DN7 -- Tidak --> DN6
        DN7 -- Ya --> DN8[Simpan Nilai]
    end

    DN8 -->|🔁 Trigger Otomatis| D9([⚙️ Sistem Hitung OBE])
    D8 --> D10([END])
```

---

## ⚙️ FLOWCHART ROLE 4 — SISTEM OTOMATIS

**Trigger**: Otomatis berjalan setiap kali Dosen **menyimpan atau menghapus** nilai assessment.

### Alur Kalkulasi OBE Otomatis:

```
TRIGGER: Dosen simpan / hapus nilai assessment
  │
  ▼
[PER MAHASISWA yang nilainya diubah]
  │
  ├──► Hitung Nilai Sub-CPMK
  │       ├── Ambil semua BobotAssesment → Sub-CPMK
  │       ├── Ambil nilai mahasiswa untuk tiap assessment
  │       └── SubCPMK_Score = Σ(nilai × bobot) / Σ(bobot)
  │
  ├──► Hitung Nilai CPMK
  │       ├── Ambil semua Sub-CPMK terkait CPMK
  │       └── CPMK_Score = rata-rata semua SubCPMK_Score
  │
  ├──► Hitung Nilai CPL
  │       ├── Ambil pemetaan CPMK-CPL + bobotnya
  │       ├── CPL_Score = Σ(CPMK_Score × bobot) / Σ(bobot)
  │       └── Simpan ke tabel `hasil` (hasil_cpl_mahasiswa)
  │
  └──► [Jika setting rumus_nilai_akhir = 'obe']
          ├── Hitung Nilai Akhir MK
          │       Nilai_Akhir = Σ(nilai_assessment × bobot/100)
          └── Update tabel `nilai`

[GLOBAL untuk seluruh Prodi]
  │
  └──► Hitung Statistik Global
          ├── Rata-rata CPMK per prodi dari semua mahasiswa
          ├── Rata-rata CPL per prodi
          └── Update tabel `statistik`

[MANUAL oleh Admin/Kaprodi — setelah semua nilai masuk]
  │
  └──► Push Nilai ke SIAKAD via /nilai/push
```

### Diagram Mermaid — Sistem Otomatis:

```mermaid
flowchart TD
    S1([⚙️ TRIGGER:\nDosen Simpan / Hapus Nilai]) --> S2

    subgraph S2[KALKULASI PER MAHASISWA]
        direction TB
        SC1[Ambil semua CPL\nuntuk Prodi]
        SC1 --> SC2[Loop setiap CPL]
        SC2 --> SC3[Ambil pemetaan CPMK → CPL\nbeserta bobot]
        SC3 --> SC4[Hitung Nilai Sub-CPMK\nΣ nilai × bobot / Σ bobot]
        SC4 --> SC5[Hitung Nilai CPMK\nRata-rata Sub-CPMK]
        SC5 --> SC6[Hitung Nilai CPL\nΣ CPMK × bobot / Σ bobot]
        SC6 --> SC7[Simpan ke Tabel 'hasil'\nhasil_cpl_mahasiswa]
    end

    S2 --> S3{Setting\nRumus Nilai = OBE?}
    S3 -- Ya --> S4[Hitung Nilai Akhir MK\nΣ nilai × bobot_assesment / 100]
    S4 --> S5[Update Tabel 'nilai']
    S3 -- Tidak --> S6
    S5 --> S6

    subgraph S6[KALKULASI STATISTIK GLOBAL PRODI]
        direction TB
        SG1[Loop semua CPMK-CPL\nuntuk Prodi]
        SG1 --> SG2[Hitung rata-rata CPMK\ndari semua mahasiswa prodi]
        SG2 --> SG3[Update Tabel 'statistik']
    end

    S6 --> S7([✅ Kalkulasi Selesai])
    S7 -.->|Data siap| S8[Admin/Kaprodi\nLihat Statistik & Hasil]
    S8 --> S9{Push ke SIAKAD?}
    S9 -- Ya --> S10[POST /nilai/push\nke SIAKAD API]
    S9 -- Tidak --> S11([END])
    S10 --> S11
```

---

## 📌 RINGKASAN PEMBAGIAN AKSES PER ROLE

| Fitur | ADMIN | KAPRODI | DOSEN (role=5) | SISTEM |
|---|:---:|:---:|:---:|:---:|
| PL | ✅ Penuh | ✅ Penuh | ✅ (tdk difilter) | ❌ |
| CPL | ✅ Penuh | ✅ Penuh | ✅ (tdk difilter) | ❌ |
| CPL-PL | ✅ Penuh | ✅ Penuh | ✅ (tdk difilter) | ❌ |
| CPMK | ✅ Penuh | ✅ Penuh | 🔒 Dropdown matkul difilter | ❌ |
| Sub-CPMK | ✅ Penuh | ✅ Penuh | 🔒 Hanya matkul diampu | ❌ |
| Assesment | ✅ Penuh | ✅ Penuh | ✅ (tdk difilter) | ❌ |
| Bobot Assesment | ✅ Penuh | ✅ Penuh | ✅ (tdk difilter) | ❌ |
| Nilai Assessment | ✅ Semua prodi | ✅ Semua prodi | 🔒 Hanya matkul diampu | ❌ |
| Hitung OBE | ❌ | ❌ | ❌ | ✅ Auto |
| Statistik | ✅ Lihat | ✅ Lihat | ✅ Lihat | ✅ Update |
| Push SIAKAD | ✅ | ✅ | ✅ | ❌ |

**Keterangan:**
- ✅ = Akses penuh / tidak difilter
- 🔒 = Difilter berdasarkan `session('siakad_user_role') == 5`
- ❌ = Tidak relevan / tidak bisa akses

---

## 🎨 SPESIFIKASI DESAIN FLOWCHART

| Role | Warna Lane | Hex |
|---|---|---|
| Admin | Biru Tua | `#1E3A8A` |
| Kaprodi | Hijau Tua | `#14532D` |
| Dosen | Oranye Tua | `#9A3412` |
| Sistem | Abu-abu | `#374151` |

**Tool Rekomendasi:**
- **draw.io / diagrams.net** → Swimlane 4 kolom, tiap role 1 kolom
- **Mermaid.js** → Copy diagram di atas langsung ke editor
- **Lucidchart** → Untuk presentasi ke stakeholder
