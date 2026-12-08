MYUPJ YUDISIUM - BACKGROUND GEDUNG UNTUK SEMUA ROLE

Paket ini memasang stylesheet pada dua layout setelah login:
- resources/views/layouts/app.blade.php (dashboard dan halaman kerja semua role)
- resources/views/gate/layout.blade.php (portal pemilihan modul, role, dan profil)

Login dan ganti password tidak disentuh.

CARA PASANG:
1. Ekstrak seluruh isi ZIP ke C:\xampp\htdocs\myupj-yudisium-srs. Pilih Merge/Replace.
2. Buka terminal pada root project (folder yang berisi artisan).
3. Jalankan:
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\pasang-background.ps1
4. Jalankan:
   php artisan optimize:clear
5. Refresh browser dengan Ctrl+F5. Tes dengan akun Mahasiswa, Dosen PA, Kaprodi,
   Sekprodi, Unit/BP, dan Tim ICT.

Tidak ada perubahan database, migration, seeder, atau source autentikasi.
