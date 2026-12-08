MYUPJ YUDISIUM - PERBAIKAN BACKGROUND GEDUNG SEMUA ROLE

PENYEBAB
Layout dashboard (resources/views/layouts/app.blade.php) belum memanggil
stylesheet myupj-appearance-tune.css. Akibatnya halaman kerja seluruh role
masih menggunakan gradasi latar dari app.css, walaupun foto gedung dan CSS
background sudah ada di folder public.

FILE YANG DIUBAH
- resources/views/layouts/app.blade.php

CARA MEMASANG
1. Ekstrak isi ZIP ke root project Laravel yang sedang dipakai, misalnya:
   C:\xampp\htdocs\myupj-yudisium-srs
   Pilih Merge/Replace. Patch ini hanya mengganti layout dashboard bersama.
2. Buka terminal pada root project (folder yang berisi file artisan).
3. Jalankan:
   php artisan optimize:clear
4. Buka ulang dashboard lalu tekan Ctrl+F5.
5. Cek dashboard menggunakan beberapa role. Semua halaman yang memakai
   layouts/app.blade.php akan memakai foto gedung yang sama.

CATATAN
- Login, lupa password, reset password, dan halaman ganti password tidak diubah.
- Layout portal pemilihan role/profil tidak diubah karena sudah memanggil
  stylesheet background.
- Tidak ada perubahan database, migration, seeder, autentikasi, maupun data.
- Tidak perlu menjalankan migrate, migrate:fresh, atau db:seed.
- File .env, vendor, node_modules, dan file upload tidak disertakan/diubah.
