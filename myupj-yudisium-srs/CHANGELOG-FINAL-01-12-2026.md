# Changelog Paket Final — 1 Desember 2026

## Koreksi kualitas

- Pemisahan kewenangan berdasarkan role yang sedang aktif.
- Pemeriksaan akademik Biro Pendidikan menggunakan konfigurasi aturan program.
- Penahanan dan klarifikasi KRS historis dengan referensi dan jejak pemeriksaan.
- Ringkasan persyaratan menghitung jumlah dokumen yang wajib dan disetujui.
- Penguncian dan transaksi pada proses keputusan, impor, persiapan draft, dan rekap.
- Notifikasi unit menggunakan penugasan multi-role.
- Pembatasan percobaan login.
- Pemulihan background foto gedung di layout dashboard bersama.
- Penambahan unit test untuk aturan akademik, KRS historis, dan middleware role.

## Pembersihan paket distribusi

- Tidak menyertakan `.env`, `vendor`, cache, session, log, file upload privat, atau backup patch.
- Tidak menyertakan CSV akun dan data mahasiswa.
- Menghapus installer patch satu-kali yang perubahannya sudah menjadi bagian dari source final.
- Menyimpan dokumentasi SRS, ERD, alur, matriks role, skenario pengujian, dan checklist finalisasi.

## Batasan yang diketahui

- Tidak ada integrasi eksternal MyUPJ/SIAKAD/SSO atau sistem keuangan resmi.
- Pengujian unit perlu dijalankan pada environment PHP lokal dengan ekstensi yang dibutuhkan.
- UAT browser dan database MySQL/MariaDB tetap perlu dilakukan di XAMPP.
