PERBAIKAN LOGO HEADER LOGIN MYUPJ
================================

Perubahan:
- Mengganti kotak teks “UPJ” di bagian kiri atas halaman login dengan logo resmi
  yang sudah digunakan di dalam aplikasi: public/images/upj-logo.png.
- Ukuran dan posisi brand dipertahankan agar layout login tidak berubah.
- Tidak mengganti logo di halaman lain dan tidak mengubah database.

CARA PASANG
1. Backup file berikut:
   resources/views/auth/login.blade.php
   public/css/auth-logo-fix.css
2. Ekstrak isi ZIP langsung ke root project:
   C:\xampp\htdocs\myupj-yudisium-srs
3. Pilih Replace jika diminta.
4. Pastikan file ini sudah tersedia:
   public/images/upj-logo.png
   (file tersebut sudah ada pada project utama; jangan dihapus).
5. Jalankan dari terminal pada root project:
   php artisan view:clear
   php artisan optimize:clear
6. Refresh halaman login dengan Ctrl+F5.

Tidak perlu migration, seeder, atau perubahan database.
