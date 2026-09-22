# MEMORY PROYEK — OBE (Outcome-Based Education) USH

Dokumen memori persisten untuk Antigravity (AGY). File ini otomatis dibaca di awal setiap sesi/pekerjaan dan diperbarui setelah selesai melakukan perubahan kode.

---

## 1. Ikhtisar Proyek & Arsitektur
- **Nama Aplikasi**: Sistem OBE (Outcome-Based Education) Universitas Sugeng Hartono (USH).
- **Tech Stack**: Laravel (PHP), MySQL, Blade, Bootstrap, jQuery, Select2, XLSX export/import.
- **Integrasi SIAKAD**: Terkoneksi ke SIAKAD (API port 8081). Menggunakan token session `siakad_token`.
- **Database & Koneksi**: Database lokal MySQL `obe` dan tabel referensi autentikasi `acc_tess_new.users`.

---

## 2. Struktur Hak Akses & Peran Pengguna (Role Map)
Sesuai [`RoleMiddleware.php`](app/Http/Middleware/RoleMiddleware.php):
- **Role 1, 2, 3, 12 (Admin / Akademik)**:
  - Akses penuh ke seluruh menu administrasi dan OBE.
  - **Khusus Menu Setting OBE** (`/settings`): Eksklusif hanya untuk role ini.
- **Role 4, 7 (Kaprodi)**:
  - Terbatas pada Program Studi masing-masing (`session('siakad_user_prodi_id')`).
- **Role 5 (Dosen)**:
  - Terbatas pada mata kuliah yang diampu (`siakad_user_nidn` / sinkronisasi jadwal).
- **Role 17 (Dekan)**:
  - Terbatas pada fakultas yang dipimpin. Pemetaan prodi dihandle oleh [`Prodi.php`](app/Models/Prodi.php):
    - **FTHB (Fakultas Teknologi, Hukum dan Bisnis)**:
      - Akun: `admin_tfhb@sugenghartono.ac.id` / `Admin Fakultas THB`
      - Prodi (4): [24] Bisnis Digital, [26] Informatika, [31] Manajemen Bisnis Internasional, [32] Hukum Bisnis.
    - **FITH (Fakultas Ilmu Terapan dan Humaniora)**:
      - Akun: `fpik@sugenghartono.ac.id` / `ADMIN_FAKULTAS P.I.Kes`
      - Prodi (5): [25] Gizi, [33] Teknologi Pangan, [34] Bahasa dan Kebudayaan Inggris, [35] Pariwisata, [36] Akuntansi Bisnis Digital.
    - **Catatan**: Prodi ID 1 (*Tidak Memilih*) selalu dikecualikan dari data aktif.

---

## 3. Konvensi Kunci & Arsitektur Fitur

### A. Pengelompokan Kurikulum Matkul (`kurikulum_matkul`)
- Pasangan unik: `(id_kurikulum, kode_mk, semester)`.
- Mata kuliah dengan kode yang sama dapat hadir di beberapa semester berbeda (contoh: `SIF304 - Basis Data Lanjut` ada di Semester 1, 3, dan 9).
- Penentuan semester **wajib** memprioritaskan kolom `semester` asli dari tabel `matkuls` (bukan regex nomor digit kode).
- Pop-up modal *Tambah dari SIAKAD*:
  - Memiliki filter pencarian kode/nama dan filter dropdown semester (`#filterSemSiakad`).
  - Baris tabel modal membawa atribut `data-sem` untuk penyaringan instan via JavaScript.
  - Redirect setelah simpan otomatis mengembalikan `filter_periode=all` agar semester genap/ganjil yang baru ditambahkan langsung terlihat.

### B. Modul OBE (PL s/d Evaluasi CPL)
Seluruh controller berikut telah diselaraskan agar Dekan (role 17) hanya mengakses prodi di bawah fakultasnya:
1. `DashboardController.php` (Metrik & daftar prodi Dekan)
2. `PLController.php` (Filter prodi fakultas, hindari query closure yang memicu undefined variable)
3. `CPLController.php` (Filter CPL & kurikulum sesuai fakultas)
4. `CPLPLController.php` (Matriks CPL - PL prodi fakultas)
5. `MKCPLController.php` (Matriks MK - CPL prodi fakultas)
6. `CPMKController.php` (Master CPMK prodi fakultas)
7. `MKCPMKController.php` (Matriks MK - CPMK prodi fakultas)
8. `CPMKCPLController.php` (Matriks CPMK - CPL prodi fakultas)
9. `SubCPMKController.php` (Sub-CPMK prodi fakultas)
10. `KurikulumMatkulController.php` (Pengelompokan kurikulum prodi fakultas)
11. `MataKuliahController.php` (Master MK prodi fakultas)
12. `NilaiAssesmentController.php` (Nilai asesmen mahasiswa prodi fakultas)
13. `NilaiController.php` (Nilai akhir mahasiswa prodi fakultas)
14. `StatistikController.php` (Analisis statistik prodi fakultas)
15. `EvaluasiCPLController.php` (Evaluasi CPL prodi fakultas)
16. `KurikulumController.php` & `ProdiController.php` (Data master fakultas)

### C. Menu Setting OBE
- Rute: `routes/web.php` dibungkus dalam `Route::middleware('role:admin')`.
- Controller: `SettingController.php` memiliki middleware constructor untuk role `[1, 2, 3, 12]`.
- Tampilan: `layout/sidebar.blade.php` hanya menampilkan menu jika role `[1, 2, 3, 12]`.

### D. Smoke Test Otomatis (`smoke-test`)
- Script Runner: `php .agents/skills/smoke-test/scripts/run_smoke_test.php`.
- Menguji otomatis:
  1. Koneksi database MySQL & integritas relasi kurikulum.
  2. Pemetaan fakultas Dekan (FTHB & FITH).
  3. Validasi multi-semester MK (SIF304 pada semester 1, 3, 9).
  4. Eksekusi 17 controller pada 5 peran (Admin, Kaprodi, Dosen, Dekan FTHB, Dekan FITH).
  5. Keamanan role guard (Setting OBE).
- Wajib dijalankan setiap kali AGY mengubah atau membuat alur data baru.

---

## 4. Log Aktivitas & Riwayat Perubahan

| Tanggal & Waktu | Aktivitas / Perubahan | File yang Terkait | Status |
| :--- | :--- | :--- | :--- |
| **2026-09-17 10:45** | Perbaikan multi-semester SIF304 dan penambahan filter semester modal & tabel kurikulum matkul | `KurikulumMatkulController.php`, `kurikulum_matkul/index.blade.php` | ✅ Selesai |
| **2026-09-17 10:46** | Restriksi dashboard Dekan & modul PL s/d Evaluasi hanya menampilkan prodi fakultas Dekan | `Prodi.php`, `DashboardController.php`, seluruh controller prodi & dosen | ✅ Selesai |
| **2026-09-17 10:47** | Restriksi menu Setting OBE khusus untuk Akademik/Admin (Role 1, 2, 3, 12) | `sidebar.blade.php`, `web.php`, `SettingController.php` | ✅ Selesai |
| **2026-09-17 11:20** | Perbaikan bug `ErrorException: Undefined variable $dekanProdiIds` pada baris 92 `PLController` | `app/Http/Controllers/Prodi/PLController.php` | ✅ Selesai |
| **2026-09-17 11:32** | Setup Skill & Rule memori persisten (`memory.md`, `GEMINI.md`, `AGENTS.md`, `.agents/skills/memory/SKILL.md`) | `.agents/skills/memory/SKILL.md`, `GEMINI.md`, `AGENTS.md`, `memory.md` | ✅ Selesai |
| **2026-09-17 11:37** | Penambahan instruksi otomatisasi pembuatan `memory.md` (Auto-Create jika belum ada) | `GEMINI.md`, `AGENTS.md`, `SKILL.md` (workspace & global) | ✅ Selesai |
| **2026-09-17 11:42** | Penambahan Skill & Rule Smoke Test otomatis (`smoke-test`, runner script 90 test cases) | `.agents/skills/smoke-test/`, `GEMINI.md`, `AGENTS.md`, `memory.md` | ✅ Selesai (90/90 Lulus) |
| **2026-09-17 12:05** | Revisi batas semester menjadi semester 10 di seluruh dropdown, modal, evaluasi CPL, dan filter | `admin/matkul/index.blade.php`, `admin/matkul/index_obe.blade.php`, `dosen/assesment/index.blade.php`, `dosen/bobot_assesment/index.blade.php`, `prodi/subcpmk/index.blade.php`, `prodi/kurikulum_matkul/index.blade.php`, `EvaluasiCPLController.php`, `prodi/evaluasi_cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-17 14:12** | Dekopling input CPL dari ketergantungan 1 PL (bikin `id_pl` opsional) & Redesign UI Matriks CPL-PL persis format Excel (Baris=PL, Kolom=CPL, Total 100% per baris, dan tabel referensi CPL di bawah) | `CPL.php`, `CPLController.php`, `cpl/create.blade.php`, `cpl/edit.blade.php`, `cpl/index.blade.php`, `cplpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-17 15:03** | Penghapusan field Pemetaan PL pada form Tambah/Edit CPL & perbaikan warna font Kode CPL menjadi warna hitam pekat (`#000000 !important`) | `cpl/create.blade.php`, `cpl/edit.blade.php`, `cpl/index.blade.php`, `cplpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 09:37** | Penambahan arsitektur multi-konsentrasi pada Kurikulum Matkul: migration kolom `konsentrasi`, filter simulasi jalur paket 144 SKS, widget rekapitulasi beban SKS per konsentrasi, dan input/edit konsentrasi pada modal | `kurikulum_matkul` migration, `KurikulumMatkul.php`, `KurikulumMatkulController.php`, `web.php`, `kurikulum_matkul/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 09:50** | Seeding & import data Kurikulum 2024 (78 MK) & Kurikulum 2026 (61 MK) dari Excel ke database, penyesuaian kode ganda konsentrasi (`_MED`, `_IND`, `_SEC`, `_VIS`), sinkronisasi tabel master `matakuliah`, serta verifikasi beban 144 SKS per konsentrasi | `kurikulum`, `kurikulum_matkul`, `matakuliah` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 10:02** | Redesign UI pop-up modal "Tambah Mata Kuliah dari SIAKAD": hapus kolom Grup Kode, tambahkan kolom Program Studi beserta filter prodi, penataan toolbar 2 tingkat (Pencarian & Atribut Masuk Kurikulum), serta counter badge interaktif | `KurikulumMatkulController.php`, `kurikulum_matkul/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 10:10** | Penghapusan dropdown redundant "PRODI ASAL MK" pada modal Tambah SIAKAD karena data sudah tersaring otomatis per prodi aktif, serta optimalisasi lebar input pencarian (col-md-8) & filter semester (col-md-4) | `kurikulum_matkul/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 10:52** | Overhaul modul Evaluasi CPL: pembersihan total data hardcoded (dummy 75 & 3.20), integrasi filter konsentrasi & scoping `kurikulum_matkul`, perbaikan formula breakdown semester spesifik per CPL, penambahan 4 Executive KPI Cards, peremajaan header tabel & badge P-I-M, serta transkrip resmi SKPI Universitas Sugeng Hartono | `EvaluasiCPLController.php`, `evaluasi_cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 14:04** | Perbaikan bug notifikasi cross-curriculum CPLPL (warning salah sasaran karena memvalidasi PL kurikulum lain saat simpan matriks), perbaikan hilangnya teks Kode PL (badge-dark CSS), dan modernisasi total UI matriks CPLPL dengan 4 KPI Cards, sticky dark header, dan live calculation | `CPLPLController.php`, `cplpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 14:54** | Input & seeding bobot proporsional OBE pada Matriks MK-CPL (773 records) dan MK-CPMK (684 records) untuk 228 mata kuliah di Kurikulum 2022, 2024, dan 2026; normalisasi 100% per baris MK, integrasi pemetaan ID dengan Evaluasi CPL | `mk_cpl`, `mk_cpmk`, `EvaluasiCPLController.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 15:15** | Penyembunyian menu sidebar MK–CPMK untuk peran Dosen (Role 5) dan penginputan/seeding data matriks CPMK ke CPL (`cpmk_cpl`, 30 records) untuk Kurikulum 2022, 2024, dan 2026 sehingga nilai CPL pada `/cpmkcpl` tampil 100% | `resources/views/layout/sidebar.blade.php`, `cpmk_cpl`, `statistik_cpl_cpmk` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 16:08** | Penyelarasan UI & backend seluruh pop-up modal Pengaturan OBE (CPMK, Sub CPMK, Assesment, Bobot Assesment, Bobot CPL) pada menu Master MK & MK Diampu Dosen (`index_obe.blade.php`) agar terisolasi spesifik per kurikulum aktif mata kuliah: penambahan badge kurikulum pada info card modal, passing parameter `id_kurikulum` pada AJAX, serta scoping ketat query CPMK, CPL, dan Sub-CPMK tanpa percampuran lintas kurikulum | `MataKuliahController.php`, `CPMKController.php`, `CPMKCPLController.php`, `AssesmentController.php`, `BobotAssesmentController.php`, `routes/web.php`, `index_obe.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-18 16:50** | Perbaikan bug penambahan/pengubahan Sub-CPMK oleh Dosen (`Property [kode_mk] does not exist on this collection instance`): normalisasi pengecekan relasi belongsToMany CPMK-Matkul menggunakan `pluck('kode_mk')` & penanganan ID kurikulum_matkul / matakuliah, perbaikan method `store()`, `edit()`, `update()`, dan `destroy()` pada `SubCPMKController`, preservasi `id_kurikulum` dan `program_id` pada form modal AJAX `index_obe.blade.php`, serta scoping endpoint `/get-subcpmk-by-matkul` | `SubCPMKController.php`, `routes/web.php`, `resources/views/admin/matkul/index_obe.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 09:30** | Perapian tata letak toolbar filter dropdown pada modul PL dan CPL: memperbaiki bug wrapping vertikal input yang melebar ke bawah, membungkus dropdown dalam input-group dengan label ikon jelas (Prodi & Kurikulum), mengembalikan panah dropdown chevron standar dengan custom-select, menetapkan lebar proporsional yang sejajar horizontal, serta auto-reset filter kurikulum ketika berganti Program Studi agar tidak terjadi ketidaksesuaian kurikulum antar prodi | `PLController.php`, `CPLController.php`, `prodi/pl/index.blade.php`, `prodi/cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 09:37** | Penyederhanaan total toolbar filter PL & CPL: hapus badge kiri (Total PL/CPL & TA info), ganti input-group kompleks dengan `<select class="form-control form-control-sm">` dan `<input>` biasa dalam satu baris `d-flex` tanpa `flex-wrap`, aktifkan tombol Cari (search submit), tambah tombol Reset saat search aktif — menyelesaikan keluhan dropdown tidak rapi/tidak standar tampilan | `prodi/pl/index.blade.php`, `prodi/cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 09:44** | Pelebaran tabel PL & CPL: ganti `container-fluid` ke `px-3 px-md-4` agar kartu tabel stretches full-width halaman, perkecil kolom fixed (No, Kode, Jenis, Prodi&Kurikulum), ganti kolom Deskripsi & Capaian ke `min-width` (bukan `width`) agar bisa auto-expand mengisi sisa ruang horizontal | `prodi/pl/index.blade.php`, `prodi/cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 09:49** | Perbaikan toolbar filter halaman CPL-CPMK Matrix: hapus `<label>` blok vertikal ("Program Studi:" dan "Kurikulum:"), ganti ke inline `d-flex` satu baris, gunakan `form-control form-control-sm` standar dengan border+border-radius, hapus `bg-light border-0` yang menyebabkan dropdown tampak kotak abu-abu tanpa arrow | `prodi/cpmkcpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 10:21** | Perbaikan seragam toolbar filter dropdown di 4 halaman OBE: hapus `input-group` bersarang, `bg-light border-0`, dan `<label>` blok vertikal; ganti ke `d-flex align-items-center` satu baris dengan `form-control form-control-sm` standar + `height: 34px; border-radius: 6px` — seragam di seluruh modul OBE | `prodi/cplpl/index.blade.php`, `prodi/cpmk/index.blade.php`, `prodi/mkcpmk/index.blade.php`, `prodi/evaluasi_cpl/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 11:38** | Perbaikan validasi batas kuota CPMK pada modal Pengaturan Bobot Assesment: mengubah logika validasi dari per kolom Sub-CPMK menjadi akumulasi gabungan seluruh Sub-CPMK di bawah CPMK induk (contoh: seluruh Sub-CPMK di bawah CPMK-1 dijumlahkan dan tidak boleh melebihi kuota CPMK-1 30%), menambahkan baris footer 'Akumulasi per CPMK' & 'Total Asesmen MK (100%)', live status badge (Pas / Melebihi / Sisa), sanitasi desimal tanda koma (',') menjadi titik ('.') di backend, serta validasi batas kuota di controller | `resources/views/admin/matkul/index_obe.blade.php`, `app/Http/Controllers/Dosen/BobotAssesmentController.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 12:00** | Simplifikasi Filter Halaman MK OBE: Menambahkan dropdown Tahun Akademik, menghapus dropdown Tipe Semester (Ganjil/Genap) dan menggantinya dengan logika otomatis berdasarkan angka Semester (1-10) yang dipilih, memperbarui seluruh 6 AJAX modals call untuk melempar param `tahun_akademik` & `semester` secara dinamis, serta pembaruan pada MataKuliahController, CPMKController, AssesmentController, BobotAssesmentController, dan SubCPMKController agar memprioritaskan input dari parameter Request HTTP dibandingkan Setting Global | `index_obe.blade.php`, `MataKuliahController.php`, `CPMKController.php`, `AssesmentController.php`, `BobotAssesmentController.php`, `SubCPMKController.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 13:22** | Perbaikan isolasi kurikulum pada Portofolio Capaian OBE Mahasiswa (`/hasil/{nim}`): memvalidasi akurasi perhitungan matematis (Sub-CPMK -> CPMK -> CPL -> PL) 100% tepat, memperbaiki bug di mana CPL dan PL dari seluruh kurikulum ikut tampil (nilai 0.00), menambahkan resolusi otomatis kurikulum mahasiswa berbasis nilai asesmen & kurikulum_matkul, menambahkan dropdown pemilihan kurikulum pada toolbar, serta menyajikan badge Kurikulum pada profil mahasiswa | `HasilController.php`, `dosen/hasil/show.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 13:48** | Perbaikan modal Form Nilai Berlaku pada input nilai asesmen (`dosen/nilai_assesment/create.blade.php` & `index.blade.php`): mengubah query yang sebelumnya membatasi `first()` sehingga hanya memunculkan 1 Sub-CPMK pertama, kini menampilkan seluruh Sub-CPMK yang dinilai oleh asesmen tersebut lengkap beserta label CPMK induknya dalam bentuk badge rapi | `dosen/nilai_assesment/create.blade.php`, `dosen/nilai_assesment/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 13:53** | Pembaruan pewarnaan badge Sub-CPMK pada modal Form Nilai Berlaku: mengganti styling yang sebelumnya tampak putih/pudar menjadi palet warna solid berkontras tinggi berdasarkan CPMK induk (CPMK-1: Royal Blue `#1d4ed8`, CPMK-2: Emerald `#047857`, CPMK-3: Dark Amber `#b45309`) dengan teks putih dan shadow halus | `dosen/nilai_assesment/create.blade.php`, `dosen/nilai_assesment/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 14:37** | Pengisian & sinkronisasi data MK-CPMK Kurikulum 2024 lintas tahun ajaran (2024/2025, 2025/2026, 2026/2027) untuk seluruh 78 MK (1.404 records) dengan pemetaan ID matkul & kurikulum_matkul, penambahan fallback query pada `MKCPMKController` & `CPMKController` (`getCPMKByMatkul`) agar tabel dan pop-up modal CPMK tidak kosong saat tahun ajaran berganti, serta deduplikasi CPMK pada pop-up modal MK OBE | `app/Http/Controllers/Prodi/CPMKController.php`, `app/Http/Controllers/Prodi/MKCPMKController.php`, `mk_cpmk` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-21 15:18** | Penambahan pewarisan cerdas (smart fallback) Sub-CPMK dan Bobot Assesment lintas tahun akademik pada `routes/web.php` (`/get-subcpmk-by-matkul`), `BobotAssesmentController` (`getByMatkul`), dan `SubCPMKController` (`index`) agar rancangan RPS matkul Kurikulum 2024 otomatis diwarisi tanpa kosong saat tahun ajaran berganti; serta sinkronisasi data Sub-CPMK, Assesment, dan Bobot untuk matkul Semester 3 (`IDM0611 Kalkulus` & `IDM0613 Project Management`) ke TA 2025/2026 | `routes/web.php`, `BobotAssesmentController.php`, `SubCPMKController.php`, `sub_cpmk`, `assesment`, `bobot_assesment` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 09:00** | Perbaikan UI ukuran pop-up modal Pengaturan OBE (Preview CPMK, Sub-CPMK, dan Assesment) yang terlalu lebar/mendominasi layar akibat duplikasi class CSS `modal-xl` dan `style="max-width: 95%;"`. Mengembalikan ukuran ketiga modal ini menjadi standar `modal-lg` sesuai proporsi tabelnya, dengan tetap mempertahankan ukuran ekstra besar untuk modal matriks Bobot Assesment dan Bobot CPL. | `resources/views/admin/matkul/index_obe.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 09:06** | Perbaikan bug Dosen (Role 5) mendapat error "Anda tidak memiliki hak akses" saat menyimpan Sub-CPMK pada Tahun Akademik/Semester yang berbeda dari global setting. Mengubah `Matkul::getTaughtMatkulCodes()` agar menerima parameter dinamis `tahun_akademik` & `semester` dari Request dan memformat angka semester (4 -> Genap) untuk API SIAKAD, serta mengimplementasikannya di controller `SubCPMKController`, `AssesmentController`, dan `BobotAssesmentController`. | `app/Models/Matkul.php`, `SubCPMKController.php`, `AssesmentController.php`, `BobotAssesmentController.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 09:11** | Menstandarisasi lebar modal matriks (Preview Bobot CPL & Bobot Assesment) dengan menghapus atribut `style="max-width: 95%;"`. Mempertahankan class `modal-xl` sehingga modal matriks mendapat batas lebar optimal (1140px) tanpa meluber mendominasi seluruh layar monitor besar, dengan scroll horizontal jika terdapat banyak kolom CPL. | `resources/views/admin/matkul/index_obe.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 09:28** | Penambahan filter dinamis Tahun Akademik & Semester pada menu Nilai & Portofolio Mahasiswa dan Nilai Akhir Kuliah, serta memperlebar container tabel (`px-3 px-md-4`) agar serupa dengan halaman Data Mata Kuliah OBE. Memperbarui `NilaiController` & `NilaiAssesmentController` agar Dosen (Role 5) dapat melihat daftar mata kuliah yang diampu sesuai semester/tahun ajaran yang dipilih pada dropdown filter (termasuk pada AJAX calls). | `NilaiController.php`, `NilaiAssesmentController.php`, `dosen/nilai/index.blade.php`, `dosen/nilai_assesment/index.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 09:32** | Menyesuaikan urutan _dropdown filter_ pada menu Nilai & Portofolio Mahasiswa dan Nilai Akhir Kuliah agar lebih logis secara hierarki filter: "Tahun Ajaran -> Semester -> Program Studi -> Mata Kuliah -> Kelas". | `dosen/nilai/index.blade.php`, `dosen/nilai_assesment/index.blade.php` | ✅ Selesai |
| **2026-09-22 09:39** | Perbaikan khusus pada halaman Input Nilai Assessment (ketika melakukan entri nilai aktual). Memperlebar container menjadi `px-3 px-md-4 mt-3`, serta menyelaraskan _dropdown_ filter Tahun Ajaran & Semester beserta urutannya, termasuk _update_ pada parameter AJAX pengambilan Mata Kuliah dan Kelas. | `NilaiAssesmentController.php` (method create), `dosen/nilai_assesment/create.blade.php` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 11:05** | Pemisahan tab Analisis CPMK dan Analisis Sub-CPMK pada modul Evaluasi CPL (kini 10 tab interaktif: Tahunan, Siklus, Analisis MK, Analisis CP Prodi, Analisis CPMK, Analisis Sub-CPMK, Analisis Mahasiswa, Analisis Dosen, Dokumen CP SKPI, Evaluasi PL); penyempurnaan grafik sebaran capaian Tab 3 menjadi 4 batang kategori (`Sangat Baik ≥80`, `Baik 70-79`, `Cukup 60-69`, `Kurang <60`) selaras dengan tabel; penyajian tabel hirarki CPL -> CPMK -> Sub-CPMK pada Tab 4; pelebaran kontainer tabel menjadi `px-3 px-md-4 mt-3`; serta verifikasi ketiadaan hardcoding mahasiswa. | `EvaluasiCPLController.php`, `resources/views/prodi/evaluasi_cpl/index.blade.php`, `memory.md` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 11:45** | Perbaikan warna badge modul Evaluasi CPL (mengatasi teks putih di atas background transparan akibat bug CSS Bootstrap 5 / Adminmart dengan styling solid berkontras tinggi untuk CPMK, Sub-CPMK, CPL, dan status ketercapaian); sinkronisasi 1.071 data mahasiswa riil dari SIAKAD lengkap dengan angkatan asli (2021–2026); penyelarasan dropdown mahasiswa pada Tab 7 & Tab 9 secara dinamis tersaring per Kurikulum aktif & Tahun Akademik/Angkatan (bukan hardcoded dan tidak campur aduk kurikulum) dengan label `NIM - Nama (Angkatan YYYY)`. | `EvaluasiCPLController.php`, `evaluasi_cpl/index.blade.php`, `sugengha_obe_new.mahasiswa` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 13:50** | Perbaikan logika Evaluasi CPL Tahunan dan Siklus Multi-Tahun: mengisolasi kolom angkatan hanya pada masa aktif kurikulum yang dipilih (misal Kurikulum 2024 menampilkan Angkatan 2024 s.d. 2027; menyembunyikan angkatan lama 2021-2023); memperbaiki siklus multi-tahun menjadi Siklus 1 (2024-2025) dan Siklus 2 (2026-2027) tanpa kebocoran label 2021-2023; membatasi akumulasi nilai asesmen/hasil CPL agar tidak menyertakan angkatan/tahun akademik masa depan yang belum aktif saat filter tahun ajaran dipilih. | `EvaluasiCPLController.php`, `memory.md` | ✅ Selesai (90/90 Smoke Test Lulus) |
| **2026-09-22 14:12** | Pembatasan kolom angkatan Evaluasi CPL Tahunan hanya pada angkatan mahasiswa riil yang sudah terdaftar di database (menghilangkan kolom proyeksi masa depan 2027, 2028, 2029 yang belum ada mahasiswanya): Kurikulum 2026 kini hanya menampilkan Angkatan 2026, Kurikulum 2024 menampilkan Angkatan 2024–2025, dan Kurikulum 2022 menampilkan Angkatan 2022–2023. | `EvaluasiCPLController.php`, `memory.md` | ✅ Selesai (90/90 Smoke Test Lulus) |


---

## 5. Next Steps / Catatan Pengembangan Selanjutnya
- Pastikan setiap modifikasi kode baru dicatat ke tabel **Log Aktivitas & Riwayat Perubahan** di file ini.
- Pertahankan validasi hak akses Dekan agar tidak bocor lintas fakultas.
- Manfaatkan filter simulasi paket konsentrasi saat menganalisis ketercapaian CPL per jalur peminatan.
- Sub-CPMK, Assesment, dan Bobot Assesment kini memiliki pewarisan cerdas (RPS Kurikulum) sehingga tidak akan kosong saat pengguna berganti tahun ajaran.
