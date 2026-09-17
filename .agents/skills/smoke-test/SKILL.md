---
name: smoke-test
description: >-
  Smoke test verification for data flows, controllers, models, and role permissions.
  Use this skill whenever modifying or creating data flows, routes, controllers, or database logic
  to ensure no fatal errors, regressions, or broken endpoints occur.
---

# Smoke Test Skill (Data Flow & System Integrity Verification)

Prosedur uji cepat (*smoke testing*) otomatis setiap kali terjadi penambahan atau modifikasi alur data pada aplikasi Laravel OBE USH.

---

## 1. Kapan Smoke Test Wajib Dijalankan?
AGY **wajib** menjalankan smoke test ketika:
1. **Mengubah atau membuat Controller** baru atau method baru.
2. **Mengubah alur data / query database** (misal: filtering per prodi/fakultas, relasi model, sinkronisasi API).
3. **Mengubah rute (`routes/web.php`) atau middleware peran (`RoleMiddleware.php`)**.
4. **Memperbaiki bug atau merefactor logika bisnis**.

---

## 2. Cara Menjalankan Smoke Test
Jalankan runner script menggunakan tool `run_command`:
```powershell
php .agents/skills/smoke-test/scripts/run_smoke_test.php
```

### Apa yang Diuji Otomatis:
1. **Koneksi Database & Integritas Model**:
   - Memastikan koneksi database MySQL aktif.
   - Memvalidasi pemetaan prodi per fakultas (FTHB & FITH).
   - Memvalidasi persistensi data multi-semester (misal: SIF304).
2. **Pengujian Controller di 5 Peran Berbeda**:
   - **Role 1 (Admin/Akademik)**
   - **Role 4 (Kaprodi)**
   - **Role 5 (Dosen)**
   - **Role 17 (Dekan FTHB)**
   - **Role 17 (Dekan FITH)**
   Menguji 17 controller utama (Dashboard, PL, CPL, CPL-PL, MK-CPL, CPMK, MK-CPMK, CPMK-CPL, Sub-CPMK, Kurikulum Matkul, Matkul, Nilai Asesmen, Nilai Akhir, Statistik, Evaluasi CPL, Kurikulum, Prodi).
3. **Pengujian Keamanan Hak Akses (Role Guard)**:
   - Memastikan rute/controller sensitif seperti `SettingController` dapat diakses oleh Admin dan **wajib diblokir (403 Forbidden)** untuk Dekan, Kaprodi, dan Dosen.

---

## 3. Evaluasi Hasil Uji
- **Jika Semua Lulus (Exit Code 0)**:
  Lanjutkan ke tahap penulisan riwayat ke `memory.md` dan laporkan hasil ke pengguna.
- **Jika Ada yang Gagal (Exit Code 1)**:
  AGY **dilarang melaporkan pekerjaan selesai**. AGY wajib membaca pesan error, file, dan baris yang gagal, memperbaikinya, dan menjalankan ulang smoke test sampai 100% lulus.
