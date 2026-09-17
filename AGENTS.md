# Antigravity Persistent Memory & Working Protocol

Setiap kali Antigravity (AGY) bekerja di workspace ini, AGY **WAJIB** mengikuti aturan kerja otomatis berikut:

## 1. Auto-Read & Auto-Create pada Awal Pekerjaan (Start Session / Request)
- **Sebelum mengeksekusi pekerjaan atau memberikan jawaban**, AGY wajib memeriksa keberadaan file [`memory.md`](./memory.md) di root workspace.
- **Jika file `memory.md` BELUM ADA**, AGY wajib **OTOMATIS MEMBUATNYA** menggunakan tool `write_to_file`. Inisialisasi dokumen dengan format standar: ikhtisar proyek, tech stack, aturan peran/hak akses, konvensi kode, serta tabel riwayat log perubahan.
- **Jika file `memory.md` SUDAH ADA**, AGY wajib membacanya menggunakan tool `view_file`.
- Pahami konteks proyek, batasan peran pengguna, daftar bug yang sudah diselesaikan, serta riwayat perubahan terakhir agar solusi konsisten dan tidak merusak kode yang sudah diperbaiki sebelumnya.

## 2. Wajib Smoke Test Setiap Merubah atau Membuat Alur Data
- **Setiap kali selesai merubah atau membuat alur data** (Controller, Model, Database Query, Route `web.php`, Middleware, atau Logika Bisnis), AGY **WAJIB** menjalankan smoke test otomatis menggunakan tool `run_command`:
  ```powershell
  php .agents/skills/smoke-test/scripts/run_smoke_test.php
  ```
- **Kriteria Verifikasi Smoke Test**:
  1. Koneksi database dan relasi model berjalan normal.
  2. Pemetaan fakultas Dekan (FTHB & FITH) valid.
  3. Seluruh 17 controller utama dapat diakses pada 5 peran (Admin, Kaprodi, Dosen, Dekan FTHB, Dekan FITH) tanpa melempar fatal error, missing variable, atau exception 500.
  4. Proteksi hak akses Setting OBE (403 Forbidden untuk selain Admin).
- **Jika smoke test gagal**, AGY **dilarang** menganggap pekerjaan selesai. AGY wajib membaca log error, memperbaiki bug tersebut, dan mengulang smoke test hingga seluruh test lulus (exit code 0).

## 3. Auto-Write Setelah Selesai Ngoding & Verifikasi (Post-Coding Phase)
- **Segera setelah selesai melakukan pengeditan/pembuatan file dan smoke test dinyatakan lulus**, AGY wajib memperbarui file [`memory.md`](./memory.md).
- Catat:
  1. Timestamp perubahan.
  2. Ringkasan apa yang baru dikerjakan/diperbaiki.
  3. Daftar file yang baru dimodifikasi/dibuat.
  4. Hasil smoke test dan status modul untuk sesi selanjutnya.
- Pembaruan dilakukan secara otomatis tanpa perlu menunggu instruksi manual dari pengguna.
