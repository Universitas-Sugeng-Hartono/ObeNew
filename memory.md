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

---

## 5. Next Steps / Catatan Pengembangan Selanjutnya
- Pastikan setiap modifikasi kode baru dicatat ke tabel **Log Aktivitas & Riwayat Perubahan** di file ini.
- Pertahankan validasi hak akses Dekan agar tidak bocor lintas fakultas.
