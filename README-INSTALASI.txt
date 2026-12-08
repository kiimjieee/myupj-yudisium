MYUPJ YUDISIUM - DATABASE V2 PATCH

Sebelum memasang:
1. Backup penuh database melalui phpMyAdmin (Struktur + Data).
2. Backup folder project.
3. Stop Laravel dengan Ctrl+C.

Pasang:
1. Ekstrak isi ZIP LANGSUNG ke root C:\xampp\htdocs\myupj-yudisium-srs.
   Pastikan folder app dan database di ZIP bergabung dengan folder project,
   bukan masuk ke subfolder baru.
2. Buka terminal pada root project dan jalankan:
   php artisan migrate
   php artisan optimize:clear
   php artisan migrate:status
3. Refresh phpMyAdmin. Jumlah tabel target: 25 termasuk tabel migrations.

JANGAN jalankan migrate:fresh atau db:seed. Tidak perlu seeder.
Migration memindahkan data sebelum menghapus tabel lama.

File .env, vendor, file upload, dan data pengguna tidak disertakan dalam patch.
