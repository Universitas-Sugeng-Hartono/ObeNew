---
name: memory
description: >-
  Persistent memory management workflow for Antigravity (AGY).
  Automatically reads memory.md at the start of work to understand project context and history.
  Automatically creates memory.md if it does not exist yet.
  Automatically writes to memory.md after making code changes to preserve progress and decisions across sessions.
---

# Antigravity Persistent Memory Skill

SOP dan panduan otomatisasi memori persisten (`memory.md`) untuk Antigravity (AGY).

---

## 1. Ketika Memulai Pekerjaan (Auto-Read & Auto-Create)
Sebelum menjawab atau menjalankan instruksi pengguna, AGY **wajib**:
1. Memeriksa keberadaan file `memory.md` di root workspace (`./memory.md`).
2. **Jika `memory.md` belum ada**, AGY **wajib otomatis membuatnya** (`write_to_file`) dengan struktur standar:
   - Judul & deskripsi memori proyek.
   - Ikhtisar proyek, teknologi (tech stack), dan integrasi utama.
   - Struktur peran & pembagian hak akses (role permissions).
   - Konvensi arsitektur dan aturan database/fitur.
   - Tabel log riwayat perubahan (*Log Aktivitas & Riwayat Perubahan*).
   - Catatan langkah selanjutnya (*Next Steps*).
3. **Jika `memory.md` sudah ada**, baca isinya menggunakan tool `view_file`.
4. Gunakan informasi dalam `memory.md` untuk memahami konteks sebelum memodifikasi kode.

---

## 2. Setelah Selesai Ngoding / Modifikasi Kode (Auto-Write)
Setiap kali AGY selesai mengubah, membuat, atau memperbaiki file kode:
1. **Wajib langsung memperbarui `memory.md`** di root workspace tanpa menunggu diminta oleh user.
2. Format pembaruan mencakup:
   - **Waktu & Tanggal**: Catat timestamp pembaruan (misal `YYYY-MM-DD HH:mm`).
   - **Aktivitas & Perubahan**: Ringkasan fitur yang ditambah atau bug yang diperbaiki.
   - **File yang Diubah**: Daftar file yang dimodifikasi / dibuat.
   - **Status Fitur / Next Steps**: Status kelengkapan fitur dan rencana selanjutnya.
3. Jaga agar `memory.md` tetap terstruktur, rapi, dan mudah dibaca kembali pada sesi berikutnya.
