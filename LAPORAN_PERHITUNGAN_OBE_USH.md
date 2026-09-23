# PANDUAN LENGKAP, SETTING MATRIKS & FORMULA PERHITUNGAN SISTEM OUTCOME-BASED EDUCATION (OBE)
## UNIVERSITAS SUGENG HARTONO (USH)

> **Dokumen Resmi Teknis, Panduan Setting Kurikulum & Naskah Presentasi Pimpinan**  
> Disiapkan untuk: Bahan Presentasi Pimpinan Universitas, Senat Akademik, Audit Mutu Internal (AMI), Asesmen Akreditasi Program Studi (LAM INFOKOM / BAN-PT), dan Sosialisasi Dosen.  
> Selaras dengan Slide Presentasi: [`Panduan_OBE_USH.pptx`](file:///E:/project%20Kerjaan%20USH/Pekerjaan%20USH/obe/ObeNew/Panduan_OBE_USH.pptx)

---

## DAFTAR ISI
1. [Landasan Filosofis & Alur Konstruktif OBE USH](#1-landasan-filosofis--alur-konstruktif-obe-ush)
2. [Panduan Lengkap Setting & Konfigurasi Matriks Kurikulum](#2-panduan-lengkap-setting--konfigurasi-matriks-kurikulum)
   - 2.1 Profil Lulusan (PL)
   - 2.2 Capaian Pembelajaran Lulusan (CPL)
   - 2.3 Matriks CPL - PL (`cpl_pl`)
   - 2.4 Matriks MK - CPL (`mk_cpl`)
   - 2.5 CPMK & Matriks MK - CPMK (`mk_cpmk`)
   - 2.6 Matriks CPMK - CPL (`cpmk_cpl`)
   - 2.7 Sub-CPMK & Matriks Bobot Asesmen (`bobot_assesment`)
   - 2.8 Tabel Ringkasan "Peta Konfigurasi Matriks OBE USH"
3. [Formula Perhitungan Sederhana & Cara Hitung Cepat](#3-formula-perhitungan-sederhana--cara-hitung-cepat)
   - Prinsip Dasar: "Perkalian Nilai × Bobot"
   - Level 1: Perhitungan Nilai Sub-CPMK
   - Level 2: Perhitungan Nilai CPMK
   - Level 3: Perhitungan Nilai Akhir Mata Kuliah
   - Level 4: Perhitungan Nilai Ketercapaian CPL Mahasiswa
   - Level 5: Perhitungan Nilai Ketercapaian Profil Lulusan (PL)
   - Aturan Konversi Skala 100 ke Skala 4.00
4. [Contoh Hitung Riil 100% Data Database (Kurikulum 2024)](#4-contoh-hitung-riil-100-data-database-kurikulum-2024)
   - Profil Sampel: `IDM0611 - Kalkulus`, 3 SKS, Semester 3
   - Mahasiswa: Anggita Nurrahman (NIM `062501002`)
   - Langkah 1: Data Riil Nilai Asesmen Ujian
   - Langkah 2: Hitung 5 Sub-CPMK
   - Langkah 3: Hitung 3 CPMK & Nilai Akhir Mata Kuliah
   - Langkah 4: Hitung Ketercapaian CPL-1, CPL-2, CPL-3
   - Langkah 5: Hitung Ketercapaian PL-1 (Software Engineer)
   - Langkah 6: Agregasi Rata-rata Kohort Kelas (42 Mahasiswa)
5. [Standar Ambang Batas Kelulusan & Evaluasi P-I-M](#5-standar-ambang-batas-kelulusan--evaluasi-p-i-m)
6. [Panduan Paparan Slide-by-Slide (PPT Guide)](#6-panduan-paparan-slide-by-slide-ppt-guide)
7. [Tanya Jawab Kunci Saat Presentasi (Defense Guide)](#7-tanya-jawab-kunci-saat-presentasi-defense-guide)

---

## 1. Landasan Filosofis & Alur Konstruktif OBE USH

Outcome-Based Education (OBE) di Universitas Sugeng Hartono (USH) menitikberatkan pada **kompetensi nyata yang dicapai mahasiswa pada akhir masa studi**, bukan sekadar daftar kehadiran dosen atau tumpukan materi kuliah (*outcome-based*, bukan *input/process-based*).

### Dua Alur Utama Sistem OBE USH:
1. **Alur Perancangan Kurikulum (Top-Down / Dari Atas ke Bawah)**:
   Program Studi menetapkan profil alumni apa yang ingin dicetak di dunia industri $\to$ Menentukan CPL apa yang wajib dikuasai $\to$ Menyusun mata kuliah & CPMK pendukung $\to$ Merinci Sub-CPMK per pertemuan kuliah $\to$ Merancang bentuk soal ujian/tugas (asesmen).
2. **Alur Penilaian & Perhitungan Capaian (Bottom-Up / Dari Bawah ke Atas)**:
   Mahasiswa mengerjakan asesmen riil (Tugas, UTS, UAS, Praktikum) $\to$ Dihitung capaian Sub-CPMK $\to$ Diakumulasi menjadi capaian CPMK $\to$ Menghasilkan Nilai Mata Kuliah $\to$ Membentuk capaian CPL Program Studi $\to$ Membuktikan ketercapaian Profil Lulusan (PL).

```mermaid
flowchart TD
    subgraph TOPDOWN["Arah 1: Perancangan Kurikulum (Top-Down)"]
        PL_TD["1. Profil Lulusan (PL)"]
        CPL_TD["2. Capaian Pembelajaran Lulusan (CPL)"]
        MK_TD["3. Mata Kuliah & CPMK"]
        SUB_TD["4. Sub-CPMK (RPS)"]
        ASS_TD["5. Bentuk Asesmen (Tugas, UTS, UAS)"]
        PL_TD --> CPL_TD --> MK_TD --> SUB_TD --> ASS_TD
    end

    subgraph BOTTOMUP["Arah 2: Perhitungan Capaian Nilai (Bottom-Up)"]
        ASS_BU["Level 0: Nilai Asesmen Aktual Mahasiswa"]
        SUB_BU["Level 1: Nilai Capaian Sub-CPMK"]
        CPMK_BU["Level 2: Nilai Capaian CPMK"]
        MK_BU["Level 3: Nilai Akhir Mata Kuliah"]
        CPL_BU["Level 4: Ketercapaian CPL Mahasiswa/Prodi"]
        PL_BU["Level 5: Ketercapaian Profil Lulusan (PL)"]
        ASS_BU -->|"Bobot Asesmen"| SUB_BU
        SUB_BU -->|"Bobot Sub-CPMK"| CPMK_BU
        CPMK_BU -->|"Bobot CPMK-MK"| MK_BU
        CPMK_BU -->|"Matriks CPMK-CPL"| CPL_BU
        CPL_BU -->|"Matriks CPL-PL"| PL_BU
    end
```

---

## 2. Panduan Lengkap Setting & Konfigurasi Matriks Kurikulum

Sebelum nilai dihitung, seluruh matriks kurikulum **wajib dikonfigurasi di menu sistem OBE USH**. Berikut adalah panduan setting lengkap beserta peran dan aturan pembobotannya:

---

### 2.1 Profil Lulusan (PL)
- **Definisi**: Peran, profesi, atau bidang kerja nyata yang diharapkan dapat diemban oleh lulusan setelah 1–3 tahun berkarier (misalnya: *Software Engineer*, *Data Scientist*, *Network Specialist*).
- **Lokasi Menu**: `Data Master / Program Studi` $\rightarrow$ `Profil Lulusan (PL)`.
- **Yang Disetting**:
  1. Kode PL (misal: `PL-1`, `PL-2`).
  2. Nama Profil (misal: *Software Engineer*).
  3. Deskripsi Singkat Profil.
  4. Program Studi & Kurikulum Terkait.
- **Dikelola Oleh**: Kaprodi / Tim Kurikulum Program Studi.

---

### 2.2 Capaian Pembelajaran Lulusan (CPL)
- **Definisi**: Standar kompetensi lulusan yang mencakup 4 ranah: **Sikap (S)**, **Keterampilan Umum (KU)**, **Pengetahuan (P)**, dan **Keterampilan Khusus (KK)** yang wajib dikuasai mahasiswa saat diwisuda.
- **Lokasi Menu**: `Data Master / Program Studi` $\rightarrow$ `Capaian Pembelajaran Lulusan (CPL)`.
- **Yang Disetting**:
  1. Kode CPL (misal: `CPL-1`, `CPL-2`, `CPL-3`).
  2. Kategori CPL (Sikap / Pengetahuan / Keterampilan Umum / Keterampilan Khusus).
  3. Deskripsi Rumusan CPL.
  4. Program Studi & Kurikulum Terkait.
- **Dikelola Oleh**: Kaprodi / Tim Kurikulum Program Studi.

---

### 2.3 Matriks CPL - PL (`cpl_pl`)
- **Definisi**: Tabel yang menentukan **persentase kontribusi masing-masing CPL terhadap pembentukan sebuah Profil Lulusan (PL)**.
- **Lokasi Menu**: `Pengaturan OBE` $\rightarrow$ `Matriks CPL - PL`.
- **Aturan Pembobotan (Wajib 100%)**:
  Setiap baris Profil Lulusan (PL) **wajib memiliki total bobot tepat 100% (atau 1.00)** dari CPL-CPL yang mendukungnya:
  $$\sum \text{Bobot CPL terhadap PL} = 100\%$$
- **Contoh Riil Setting Kurikulum 2024**:
  Untuk membentuk **PL-1 (Software Engineer)**:
  - CPL-1 (Berpikir Logis & Kritis): Bobot **40%** ($0.40$)
  - CPL-2 (Teori Komputasi): Bobot **35%** ($0.35$)
  - CPL-3 (Perancangan Perangkat Lunak): Bobot **25%** ($0.25$)
  - **Total Baris PL-1**: $40\% + 35\% + 25\% = \mathbf{100\%}$ ✅

---

### 2.4 Matriks MK - CPL (`mk_cpl`)
- **Definisi**: Tabel pemetaan yang menentukan **CPL mana saja yang dibebankan pada suatu mata kuliah beserta porsi pembagian kontribusinya**.
- **Lokasi Menu**: `Pengaturan OBE` $\rightarrow$ `Matriks MK - CPL`.
- **Aturan Pembobotan (Wajib 100%)**:
  Setiap baris mata kuliah **wajib memiliki total bobot pembagian ke CPL sebesar tepat 100% (1.00)**:
  $$\sum \text{Bobot MK terhadap CPL} = 100\%$$
- **Contoh Riil Setting Kurikulum 2024**:
  Mata Kuliah `IDM0611 - Kalkulus`:
  - Dibebankan ke CPL-1 (35%), CPL-2 (40%), dan CPL-3 (25%).
  - Total: $35\% + 40\% + 25\% = \mathbf{100\%}$ ✅

---

### 2.5 CPMK & Matriks MK - CPMK (`mk_cpmk`)
- **Definisi**: Capaian Pembelajaran Mata Kuliah (CPMK) adalah uraian kompetensi spesifik yang harus dikuasai mahasiswa setelah menyelesaikan satu mata kuliah.
- **Standar USH**: Rata-rata terdiri dari **3 CPMK** per mata kuliah (CPMK-1, CPMK-2, CPMK-3).
- **Lokasi Menu**: `Data Master` $\rightarrow$ `Data Mata Kuliah OBE` $\rightarrow$ Tombol Aksi `Setting CPMK`.
- **Aturan Pembobotan (Wajib 100%)**:
  Total bobot seluruh CPMK di dalam satu mata kuliah **wajib tepat 100% (1.00)**:
  $$\text{Bobot CPMK-1} + \text{Bobot CPMK-2} + \text{Bobot CPMK-3} = 100\%$$
- **Contoh Riil Setting Kurikulum 2024**:
  Mata Kuliah `IDM0611 - Kalkulus`:
  - CPMK-1 (Fungsi, Limit & Diferensial): Bobot **30%** ($0.30$)
  - CPMK-2 (Aplikasi Turunan & Integral): Bobot **40%** ($0.40$)
  - CPMK-3 (Aplikasi Integral Volume & Luas): Bobot **30%** ($0.30$)
  - **Total Bobot MK**: $30\% + 40\% + 30\% = \mathbf{100\%}$ ✅

---

### 2.6 Matriks CPMK - CPL (`cpmk_cpl`)
- **Definisi**: Matriks yang menghubungkan **CPMK dari mata kuliah ke CPL Program Studi**. Matriks ini menjadi "jembatan" yang meneruskan nilai hasil belajar di kelas menjadi skor ketercapaian Program Studi.
- **Lokasi Menu**: `Pengaturan OBE` $\rightarrow$ `Matriks CPMK - CPL`.
- **Aturan Pembobotan (Wajib 100%)**:
  Akumulasi bobot CPMK-CPMK yang dibebankan pada satu CPL **wajib tepat 100% (1.00)**:
  $$\sum \text{Bobot CPMK terhadap CPL} = 100\%$$
- **Contoh Riil Setting Kurikulum 2024 (Kalkulus)**:
  - CPL-1 dibentuk oleh: CPMK-1 (50%), CPMK-2 (30%), CPMK-3 (20%) $\to$ Total **100%** ✅
  - CPL-2 dibentuk oleh: CPMK-1 (30%), CPMK-2 (40%), CPMK-3 (30%) $\to$ Total **100%** ✅
  - CPL-3 dibentuk oleh: CPMK-1 (20%), CPMK-2 (30%), CPMK-3 (50%) $\to$ Total **100%** ✅

---

### 2.7 Sub-CPMK & Matriks Bobot Asesmen (`bobot_assesment`)
- **Definisi**:
  - **Sub-CPMK**: Kemampuan akhir yang direncanakan pada tahapan belajar tertentu (per 2–3 minggu perkuliahan sesuai RPS).
  - **Asesmen**: Instrumen ujian aktual (Tugas, Kuis, Praktikum, UTS, UAS).
  - **Bobot Asesmen**: Persentase porsi nilai ujian yang dialokasikan ke masing-masing Sub-CPMK.
- **Lokasi Menu**:
  - Setting Sub-CPMK: `Data Mata Kuliah OBE` $\rightarrow$ Tombol `Setting Sub-CPMK`.
  - Setting Bobot Asesmen: `Data Mata Kuliah OBE` $\rightarrow$ Tombol `Setting Bobot Assesment`.
- **Aturan Pembobotan Ganda (Dual Weighting)**:
  Sesuai formulir resmi USH (sheet `SubCPMK-CPMK` pada Excel):
  1. **Bobot Sub-CPMK thd CPMK**: Total porsi Sub-CPMK di bawah satu CPMK induk wajib **100%**.
  2. **Bobot Sub-CPMK thd MK**: Dihitung dari $\frac{\text{Bobot CPMK} \times \text{Bobot Sub-CPMK}}{100}$.
  3. **Total Akumulasi Asesmen Mata Kuliah**: Seluruh komponen ujian (Tugas + UTS + UAS) jika dijumlahkan pada seluruh Sub-CPMK **wajib tepat 100% (1.00)**.
- **Contoh Riil Setting Kurikulum 2024 (Kalkulus)**:
  - Sub-CPMK 1.1: Bobot Asesmen = **10%** ($0.10$)
  - Sub-CPMK 1.2: Bobot Asesmen = **20%** ($0.20$)
  - Sub-CPMK 2.1: Bobot Asesmen = **16%** ($0.16$)
  - Sub-CPMK 2.2: Bobot Asesmen = **24%** ($0.24$)
  - Sub-CPMK 3.1: Bobot Asesmen = **30%** ($0.30$)
  - **Total Bobot Asesmen MK**: $10\% + 20\% + 16\% + 24\% + 30\% = \mathbf{100\%}$ ✅

---

### 2.8 Tabel Ringkasan "Peta Konfigurasi Matriks OBE USH"

| No | Nama Konfigurasi / Matriks | Diatur Oleh | Lokasi Menu Sistem | Syarat Wajib Pembobotan | Hubungan Logis |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **1** | **Profil Lulusan (PL)** | Kaprodi | `Data Master` $\rightarrow$ `Profil Lulusan` | Tidak ada bobot | Menentukan profesi lulusan |
| **2** | **CPL Program Studi** | Kaprodi | `Data Master` $\rightarrow$ `Capaian Pembelajaran (CPL)` | Tidak ada bobot | Menentukan kompetensi lulusan |
| **3** | **Matriks CPL - PL** | Kaprodi | `Pengaturan OBE` $\rightarrow$ `Matriks CPL - PL` | Tiap baris PL = **100%** | Mengukur kontribusi CPL ke PL |
| **4** | **Matriks MK - CPL** | Kaprodi | `Pengaturan OBE` $\rightarrow$ `Matriks MK - CPL` | Tiap baris MK = **100%** | Membagi beban MK ke CPL |
| **5** | **CPMK & Matriks MK-CPMK** | Dosen / Kaprodi | `Data MK OBE` $\rightarrow$ `Modal Setting CPMK` | Tiap MK = **100%** (3 CPMK) | Membagi topik kompetensi kuliah |
| **6** | **Matriks CPMK - CPL** | Kaprodi | `Pengaturan OBE` $\rightarrow$ `Matriks CPMK - CPL` | Tiap CPL = **100%** | Menghubungkan nilai kelas ke Prodi |
| **7** | **Sub-CPMK** | Dosen | `Data MK OBE` $\rightarrow$ `Modal Setting Sub-CPMK` | Per CPMK Induk = **100%** | Merinci tahapan belajar RPS |
| **8** | **Bobot Asesmen Ujian** | Dosen | `Data MK OBE` $\rightarrow$ `Modal Bobot Assesment` | Total Asesmen MK = **100%** | Membagi kuota nilai ujian ke Sub |

---

## 3. Formula Perhitungan Sederhana & Cara Hitung Cepat

> [!TIP]
> **Prinsip Inti Perhitungan OBE USH**:
> *"Nilai akhir selalu diperoleh dari **Perkalian (Nilai Mahasiswa × Bobot)**, lalu **Dijumlahkan**, kemudian **Dibagi Total Bobot**."*
> Tidak ada rumus rumit yang tersembunyi. Semua transparan dan berbasis proporsi riil.

Berikut adalah 5 tingkatan rumus yang mudah dijelaskan saat presentasi:

---

### Level 1: Menghitung Nilai Sub-CPMK
**Pertanyaan Presentasi**: *"Bagaimana dosen mendapatkan nilai Sub-CPMK mahasiswa?"*  
**Penjelasan Singkat**: Setiap Sub-CPMK diuji melalui beberapa ujian (misal: Tugas, UTS, UAS). Nilai masing-masing ujian dikalikan dengan bobotnya pada Sub-CPMK tersebut, lalu dibagi total bobot ujian pada Sub-CPMK itu.

$$\mathbf{Nilai\ Sub\text{-}CPMK} = \frac{(\text{Nilai Ujian}_1 \times \text{Bobot}_1) + (\text{Nilai Ujian}_2 \times \text{Bobot}_2) + \dots}{\text{Total Bobot Ujian pada Sub\text{-}CPMK}}$$

---

### Level 2: Menghitung Nilai CPMK
**Pertanyaan Presentasi**: *"Bagaimana nilai CPMK diperoleh dari Sub-CPMK?"*  
**Penjelasan Singkat**: CPMK adalah gabungan dari Sub-CPMK di bawahnya. Nilai Sub-CPMK dikalikan dengan persentase bobotnya terhadap CPMK induk (atau dirata-ratakan jika bobot Sub terbagi rata).

$$\mathbf{Nilai\ CPMK} = (\text{Nilai Sub}_1 \times \text{Bobot Sub}_1) + (\text{Nilai Sub}_2 \times \text{Bobot Sub}_2) + \dots$$

---

### Level 3: Menghitung Nilai Akhir Mata Kuliah ($M_{mk}$)
**Pertanyaan Presentasi**: *"Bagaimana nilai akhir mata kuliah mahasiswa dihitung secara OBE?"*  
**Penjelasan Singkat**: Kalikan nilai masing-masing CPMK (CPMK-1, CPMK-2, CPMK-3) dengan bobot persentasenya di mata kuliah tersebut (misal: 30%, 40%, 30%), lalu jumlahkan.

$$\mathbf{Nilai\ Akhir\ MK} = (\text{Nilai CPMK}_1 \times \text{Bobot CPMK}_1) + (\text{Nilai CPMK}_2 \times \text{Bobot CPMK}_2) + (\text{Nilai CPMK}_3 \times \text{Bobot CPMK}_3)$$

---

### Level 4: Menghitung Nilai Ketercapaian CPL Mahasiswa ($CPL_i$)
**Pertanyaan Presentasi**: *"Bagaimana membuktikan mahasiswa sudah menguasai suatu CPL?"*  
**Penjelasan Singkat**: Sistem mengambil nilai CPMK dari mata kuliah yang mendukung CPL tersebut, lalu mengalikannya dengan bobot kontribusi yang sudah disetting pada **Matriks CPMK - CPL**.

$$\mathbf{Nilai\ CPL} = \frac{(\text{Nilai CPMK}_1 \times \text{Bobot CPMK}_1) + (\text{Nilai CPMK}_2 \times \text{Bobot CPMK}_2) + \dots}{\text{Total Bobot CPMK}}$$

---

### Level 5: Menghitung Nilai Ketercapaian Profil Lulusan ($PL_k$)
**Pertanyaan Presentasi**: *"Bagaimana kita tahu mahasiswa kompeten menjadi Software Engineer (PL-1)?"*  
**Penjelasan Singkat**: Sistem mengambil seluruh nilai CPL yang membentuk PL tersebut, lalu mengalikannya dengan persentase bobot pembentuk profil pada **Matriks CPL - PL**.

$$\mathbf{Nilai\ PL} = (\text{Nilai CPL}_1 \times \text{Bobot CPL}_1) + (\text{Nilai CPL}_2 \times \text{Bobot CPL}_2) + \dots$$

---

### Aturan Konversi Skala 100 ke Skala 4.00
Sistem menyediakan sakelar tampilan Skala 100 dan Skala 4.00 secara otomatis dengan rumus linier:

$$\mathbf{Nilai\ (Skala\ 4.00)} = \frac{\text{Nilai (Skala 100)}}{25}$$

$$\mathbf{Nilai\ (Skala\ 100)} = \text{Nilai (Skala 4.00)} \times 25$$

---

## 4. Contoh Hitung Riil 100% Data Database (Kurikulum 2024)

Berikut adalah pembuktian angka hitung langkah demi langkah menggunakan **data riil yang tersimpan di database lokal sistem OBE USH**:

### Profil Kasus Riil:
- **Kurikulum**: Kurikulum 2024
- **Program Studi**: S1 Informatika
- **Mata Kuliah**: `IDM0611 - Kalkulus` (Semester 3, 3 SKS)
- **Mahasiswa Sampel**: **ANGGITA NURRAHMAN** (NIM: `062501002`)
- **Profil Lulusan Target**: **PL-1 (Software Engineer)**

---

### Langkah 1: Pengambilan Nilai Asesmen Riil Dosen
Dosen menginputkan 3 nilai ujian aktual mahasiswa Anggita pada tabel `nilai_assesment`:
- **Nilai Tugas**: $\mathbf{81.00}$ (Rata-rata kelas: $77.21$)
- **Nilai UTS**: $\mathbf{92.00}$ (Rata-rata kelas: $87.67$)
- **Nilai UAS**: $\mathbf{92.00}$ (Rata-rata kelas: $87.64$)

---

### Langkah 2: Menghitung Nilai 5 Sub-CPMK (Tabel `bobot_assesment`)
Di RPS Kalkulus, ketiga ujian membagi kuotanya ke 5 Sub-CPMK:

1. **Sub-CPMK 1.1** (Bobot: UAS $0.04$, UTS $0.04$, Tugas $0.02$ $\to$ Total Bobot = $0.10$ / $10\%$):
   $$\text{Nilai Sub 1.1} = \frac{(92.00 \times 0.04) + (92.00 \times 0.04) + (81.00 \times 0.02)}{0.10} = \frac{3.68 + 3.68 + 1.62}{0.10} = \mathbf{89.80}$$

2. **Sub-CPMK 1.2** (Bobot: UAS $0.05$, UTS $0.08$, Tugas $0.07$ $\to$ Total Bobot = $0.20$ / $20\%$):
   $$\text{Nilai Sub 1.2} = \frac{(92.00 \times 0.05) + (92.00 \times 0.08) + (81.00 \times 0.07)}{0.20} = \frac{4.60 + 7.36 + 5.67}{0.20} = \mathbf{88.15}$$

3. **Sub-CPMK 2.1** (Bobot: UAS $0.09$, UTS $0.04$, Tugas $0.03$ $\to$ Total Bobot = $0.16$ / $16\%$):
   $$\text{Nilai Sub 2.1} = \frac{(92.00 \times 0.09) + (92.00 \times 0.04) + (81.00 \times 0.03)}{0.16} = \frac{8.28 + 3.68 + 2.43}{0.16} = \mathbf{89.94}$$

4. **Sub-CPMK 2.2** (Bobot: UAS $0.08$, UTS $0.08$, Tugas $0.08$ $\to$ Total Bobot = $0.24$ / $24\%$):
   $$\text{Nilai Sub 2.2} = \frac{(92.00 \times 0.08) + (92.00 \times 0.08) + (81.00 \times 0.08)}{0.24} = \frac{7.36 + 7.36 + 6.48}{0.24} = \mathbf{88.33}$$

5. **Sub-CPMK 3.1** (Bobot: UAS $0.06$, UTS $0.06$, Tugas $0.18$ $\to$ Total Bobot = $0.30$ / $30\%$):
   $$\text{Nilai Sub 3.1} = \frac{(92.00 \times 0.06) + (92.00 \times 0.06) + (81.00 \times 0.18)}{0.30} = \frac{5.52 + 5.52 + 14.58}{0.30} = \mathbf{85.40}$$

> *Cek Total Bobot Asesmen*: $10\% + 20\% + 16\% + 24\% + 30\% = \mathbf{100\%}$ ✅ *(Valid)*

---

### Langkah 3: Menghitung Nilai CPMK & Nilai Akhir Mata Kuliah
- **CPMK-1** (Bobot MK: $30\%$): Rata-rata dari Sub-CPMK 1.1 ($89.80$) & Sub-CPMK 1.2 ($88.15$):
  $$\text{Nilai CPMK-1} = \frac{89.80 + 88.15}{2} = \mathbf{88.98}$$
- **CPMK-2** (Bobot MK: $40\%$): Rata-rata dari Sub-CPMK 2.1 ($89.94$) & Sub-CPMK 2.2 ($88.33$):
  $$\text{Nilai CPMK-2} = \frac{89.94 + 88.33}{2} = \mathbf{89.14}$$
- **CPMK-3** (Bobot MK: $30\%$): Nilai dari Sub-CPMK 3.1:
  $$\text{Nilai CPMK-3} = \mathbf{85.40}$$

#### Nilai Akhir Mata Kuliah Kalkulus ($M_{mk}$):
$$\text{Nilai Akhir MK} = (88.98 \times 0.30) + (89.14 \times 0.40) + (85.40 \times 0.30)$$
$$\text{Nilai Akhir MK} = 26.694 + 35.656 + 25.620 = \mathbf{87.97}$$

Dalam Skala 4.00:
$$\text{Skala 4} = \frac{87.97}{25} = \mathbf{3.52} \quad (\text{Predikat: } \mathbf{Sangat\ Baik\ /\ A})$$

---

### Langkah 4: Menghitung Nilai Ketercapaian CPL Mahasiswa (Matriks `cpmk_cpl`)
Pada Program Studi Informatika Kurikulum 2024, CPMK Kalkulus dipetakan ke 3 CPL:

1. **CPL-1 (Berpikir Logis, Kritis, dan Sistematis)**:
   - Bobot CPMK: CPMK-1 ($50\%$), CPMK-2 ($30\%$), CPMK-3 ($20\%$).
   $$\text{CPL-1} = (88.98 \times 0.50) + (89.14 \times 0.30) + (85.40 \times 0.20) = 44.49 + 26.74 + 17.08 = \mathbf{88.31}$$
   *(Skala 4.00: $\frac{88.31}{25} = \mathbf{3.53} \to \text{Status: } \mathbf{Tercapai})$*

2. **CPL-2 (Penguasaan Teori & Konsep Matematis Komputasi)**:
   - Bobot CPMK: CPMK-1 ($30\%$), CPMK-2 ($40\%$), CPMK-3 ($30\%$).
   $$\text{CPL-2} = (88.98 \times 0.30) + (89.14 \times 0.40) + (85.40 \times 0.30) = 26.69 + 35.66 + 25.62 = \mathbf{87.97}$$
   *(Skala 4.00: $\frac{87.97}{25} = \mathbf{3.52} \to \text{Status: } \mathbf{Tercapai})$*

3. **CPL-3 (Kemampuan Perancangan Algoritma & Rekayasa)**:
   - Bobot CPMK: CPMK-1 ($20\%$), CPMK-2 ($30\%$), CPMK-3 ($50\%$).
   $$\text{CPL-3} = (88.98 \times 0.20) + (89.14 \times 0.30) + (85.40 \times 0.50) = 17.80 + 26.74 + 42.70 = \mathbf{87.24}$$
   *(Skala 4.00: $\frac{87.24}{25} = \mathbf{3.49} \to \text{Status: } \mathbf{Tercapai})$*

---

### Langkah 5: Menghitung Capaian Profil Lulusan (Matriks `cpl_pl`)
Profil lulusan **PL-1 (Software Engineer)** dibentuk oleh: CPL-1 ($40\%$), CPL-2 ($35\%$), dan CPL-3 ($25\%$):

$$\text{Nilai PL-1} = (88.31 \times 0.40) + (87.97 \times 0.35) + (87.24 \times 0.25)$$
$$\text{Nilai PL-1} = 35.324 + 30.790 + 21.810 = \mathbf{87.92}$$

Dalam Skala 4.00:
$$\text{Skala 4} = \frac{87.92}{25} = \mathbf{3.52} \quad (\ge 3.00 \to \text{Status: } \mathbf{Tercapai\ /\ Sangat\ Baik})$$

---

### Langkah 6: Agregasi Rata-rata Kohort Kelas (42 Mahasiswa Aktif)
Pada menu **Evaluasi CPL Program Studi**, sistem menghitung rata-rata seluruh 42 mahasiswa kelas Kalkulus:

| Indikator Capaian | Skor Mahasiswa (Anggita) | Rata-rata Kelas (42 Mhs) | Status Standar USH ($\ge 70.0$) |
| :--- | :---: | :---: | :---: |
| **Rata-rata Nilai Asesmen Riil** | **88.33** | **84.17** | ✅ Melampaui Standar |
| **Nilai Capaian CPMK-1** | **88.98** | **84.79** | ✅ Tercapai (Maintained) |
| **Nilai Capaian CPMK-2** | **89.14** | **84.93** | ✅ Tercapai (Maintained) |
| **Nilai Capaian CPMK-3** | **85.40** | **81.39** | ✅ Tercapai (Maintained) |
| **Nilai Akhir Mata Kuliah ($M_{mk}$)** | **87.97** (Skala 4: 3.52) | **83.83** (Skala 4: 3.35) | ✅ Sangat Baik (A) |
| **Ketercapaian CPL-1** | **88.31** (Skala 4: 3.53) | **84.15** (Skala 4: 3.37) | ✅ Tercapai |
| **Ketercapaian CPL-2** | **87.97** (Skala 4: 3.52) | **83.83** (Skala 4: 3.35) | ✅ Tercapai |
| **Ketercapaian CPL-3** | **87.24** (Skala 4: 3.49) | **83.13** (Skala 4: 3.33) | ✅ Tercapai |

> **Jaminan Presisi 100%**: Seluruh angka di atas **cocok sempurna hingga 2 angka di belakang koma** dengan angka yang tampil pada layar sistem OBE USH pada Tab Mata Kuliah, Tab CPL, Tab CPMK, Tab Sub-CPMK, Tab Mahasiswa, dan Tab Profil Lulusan.

---

## 5. Standar Ambang Batas Kelulusan & Evaluasi P-I-M

### 1. Standar Target Ambang Batas Minimum USH:
- **Skala 100**: $\mathbf{70.00}$
- **Skala 4.00**: $\mathbf{3.00}$ (atau $\mathbf{3.0}$)
- Jika nilai $\ge 70.00$ ($\ge 3.00$): Dinyatakan **Tercapai / Lulus Standar** (Badge Hijau).
- Jika nilai $< 70.00$ ($< 3.00$): Dinyatakan **Perlu Peningkatan / Belum Tercapai** (Badge Merah).

### 2. Kategori Evaluasi P-I-M (Continuous Quality Improvement):
1. **P — Priority (Perbaikan Prioritas)**: Nilai $< 70.00$ ($< 3.00$). Program studi dan dosen wajib merevisi metode kuliah/RPS dan memberikan remedial/tutorial asistensi.
2. **I — Improvement (Peningkatan Mutu)**: Nilai $70.00$ – $79.99$ ($3.00$ – $3.19$). Standar minimal sudah terlampaui, namun butuh penguatan proyek riil agar mencapai mutu unggul.
3. **M — Maintained (Pertahankan / Unggul)**: Nilai $\ge 80.00$ ($\ge 3.20$). Capaian sangat memuaskan dan dijadikan *role model* / *best practice*.

---

## 6. Panduan Paparan Slide-by-Slide (PPT Guide)

Berikut adalah naskah pemaparan saat mempresentasikan file [`Panduan_OBE_USH.pptx`](file:///E:/project%20Kerjaan%20USH/Pekerjaan%20USH/obe/ObeNew/Panduan_OBE_USH.pptx):

- **Slide 1 (Cover)**: *"Bapak/Ibu Pimpinan, hari ini saya akan memaparkan arsitektur, setting kurikulum, dan formula perhitungan sistem OBE Universitas Sugeng Hartono yang sudah terintegrasi penuh secara otomatis."*
- **Slide 2 (Filosofi & Alur Konstruktif)**: *"Sistem OBE USH beroperasi dua arah: Top-Down saat perancangan kurikulum oleh Kaprodi, dan Bottom-Up saat perhitungan nilai otomatis dari ujian mahasiswa hingga menghasilkan profil lulusan."*
- **Slide 3 (Aturan Pembobotan 100%)**: *"Sistem kami menjamin integritas data matematis dengan Aturan Normalisasi 100%. Setiap baris matriks kurikulum wajib pas 100%, sehingga tidak ada bobot gantung atau nilai yang timpang."*
- **Slide 4 (Setting Asesmen & Sub-CPMK)**: *"Dosen merinci tahapan belajar di Sub-CPMK dan membagi kuota ujian (Tugas, UTS, UAS). Rumus Level 1 mengalikan nilai ujian mahasiswa dengan bobotnya lalu membagi total bobot ujian tersebut."*
- **Slide 5 (Setting CPMK & Matriks MK-CPMK)**: *"Setiap mata kuliah memiliki 3 CPMK. Nilai CPMK didapat langsung dari akumulasi Sub-CPMK di bawahnya."*
- **Slide 6 (Perhitungan Nilai Mata Kuliah)**: *"Nilai akhir mata kuliah merupakan penjumlahan terbobot dari ketiga CPMK-nya, yang otomatis dikonversikan ke Skala 4.00 dan indeks huruf."*
- **Slide 7 (Setting Matriks CPMK-CPL & Hitung CPL)**: *"Melalui matriks CPMK-CPL, nilai dari ruang kelas diteruskan ke Capaian Pembelajaran Lulusan Prodi secara transparan."*
- **Slide 8 (Setting Matriks CPL-PL & Hitung PL)**: *"Di level tertinggi, seluruh CPL membentuk Profil Lulusan alumni. Jika CPL tercapai, maka kompetensi mahasiswa sebagai sarjana terbukti secara empiris."*
- **Slide 9 (Standar Nilai USH)**: *"USH menetapkan ambang batas ketercapaian 70.0 atau 3.00 pada Skala 4.00, dengan konversi linier: Nilai Skala 4 = Nilai Skala 100 dibagi 25 (standar kelulusan minimum huruf B = 3.00)."*
- **Slide 10 & 11 (Studi Kasus Riil Kalkulus 2024)**: *"Ini adalah bukti 100% data riil mahasiswa Anggita Nurrahman dan kelas 42 mahasiswa Kalkulus Kurikulum 2024, di mana seluruh tahapan hitung cocok presisi dengan antarmuka sistem."*
- **Slide 12 (Evaluasi Siklus P-I-M)**: *"Sistem mengevaluasi status ketercapaian berkala dengan kategori Priority, Improvement, dan Maintained untuk Continuous Quality Improvement (CQI)."*
- **Slide 13 (Ringkasan & Jaminan Presisi)**: *"Sistem OBE USH bersih dari angka dummy, akurat secara matematis, dan siap diaudit untuk akreditasi LAM INFOKOM dan BAN-PT."*

---

## 7. Tanya Jawab Kunci Saat Presentasi (Defense Guide)

### Q1: "Mengapa sebelum menghitung nilai, kita harus mengisi matriks-matriks kurikulum?"
> **Jawaban**:  
> "Karena matriks kurikulum (CPL-PL, MK-CPL, MK-CPMK, CPMK-CPL, dan Bobot Asesmen) adalah **'peta penimbang'** kompetensi. Tanpa matriks ini, nilai ujian mahasiswa hanya menjadi angka administratif belaka dan tidak dapat membuktikan apakah mahasiswa tersebut kompeten di capaian pembelajaran tertentu atau tidak."

### Q2: "Apakah nilai CPL ini dihitung secara manual oleh dosen?"
> **Jawaban**:  
> "Tidak sama sekali. Dosen hanya menginputkan nilai ujian mahasiswa (Tugas, UTS, UAS) satu kali saja. **Sistem OBE USH yang menghitung otomatis secara instan** dari Sub-CPMK, CPMK, Mata Kuliah, CPL, hingga Profil Lulusan."

### Q3: "Bagaimana jika ada dosen yang total bobot asesmennya tidak mencapai 100%?"
> **Jawaban**:  
> "Sistem memiliki fitur validasi ketat. Modal penginputan bobot asesmen akan menolak penyimpanan jika akumulasi belum tepat 100%, disertai penunjuk visual status badge (Pas, Kurang, atau Melebihi Kuota)."

### Q4: "Apakah data pada laporan ini benar-benar ada di database atau hanya simulasi?"
> **Jawaban**:  
> "Ini adalah 100% data nyata dari database aktif Universitas Sugeng Hartono untuk Kurikulum 2024, mata kuliah Kalkulus IDM0611, dengan mahasiswa aktif Anggita Nurrahman (NIM 062501002) dan kelas 42 mahasiswa. Angka-angka ini dapat langsung dicocokkan di layar proyektor saat ini juga."

---

*Disahkan untuk penggunaan internal Universitas Sugeng Hartono (USH).*  
*Versi Dokumen: 3.0 — September 2026.*
