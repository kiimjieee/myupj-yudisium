FITUR LUPA PASSWORD - MyUPJ YUDISIUM
====================================

Fitur:
- Link "Lupa password?" di halaman login.
- Pengguna dapat memasukkan NIM, username, atau email.
- Link reset dikirim ke email yang tersimpan pada akun (bukan ditampilkan di layar).
- Token sekali pakai dengan masa berlaku 60 menit dan pembatasan permintaan.
- Password baru minimal 8 karakter dan wajib dikonfirmasi.
- Password berhasil diganti, pengguna kembali ke halaman login.

CARA PASANG PADA PROJECT YANG SUDAH ADA
1. Backup folder project dan database.
2. Ekstrak isi ZIP ke root project:
   C:\xampp\htdocs\myupj-yudisium-srs
3. Buka PowerShell dari root project, jalankan:
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\aktifkan-reset-password.ps1
4. Jalankan migration dan bersihkan cache:
   php artisan migrate
   php artisan optimize:clear
5. Jika server memakai port 8001, pastikan APP_URL pada .env adalah:
   APP_URL=http://127.0.0.1:8001
   Jika memakai port 8000, gunakan http://127.0.0.1:8000
   Setelah mengubah .env jalankan php artisan config:clear
6. Jalankan website seperti biasa dan buka halaman login.

CARA TEST DI LAPTOP / XAMPP TANPA SMTP
- Default konfigurasi project memakai MAIL_MAILER=log.
- Masukkan NIM/username mahasiswa pada halaman Lupa password.
- Buka storage/logs/laravel.log di VS Code.
- Cari teks "reset-password" dan salin URL lengkap dari notifikasi email yang tercatat.
- Buka URL tersebut pada browser. Isi email akun, password baru, dan konfirmasi.
- Setelah berhasil, login dengan password baru.

PENTING UNTUK AKUN DEMO
Akun demo menggunakan alamat email contoh seperti @student.demo.myupj.test.
Alamat tersebut bukan mailbox sungguhan. Di laptop lokal, link reset akan masuk ke
storage/logs/laravel.log. Agar email benar-benar terkirim, ganti email akun dengan
alamat aktif yang dapat diakses pemilik akun dan konfigurasi SMTP resmi di .env.
Jangan mengirim link reset ke orang lain. Token reset bersifat rahasia.

KEAMANAN
- Respon permintaan reset dibuat sama untuk username yang ditemukan/tidak ditemukan.
- Hanya akun aktif yang memiliki email tersimpan yang dapat menerima link.
- Token reset berlaku 60 menit (config/auth.php) dan dibatasi throttle.
- Tidak ada reset password hanya berdasarkan NIM tanpa verifikasi email.
- Tidak mengubah desain logo, background, role, data mahasiswa, atau dokumen.

CONTOH SMTP (ISI DENGAN DETAIL PENYEDIA EMAIL RESMI)
MAIL_MAILER=smtp
MAIL_HOST=host-smtp-penyedia
MAIL_PORT=587
MAIL_USERNAME=alamat-email-pengirim
MAIL_PASSWORD=password-aplikasi-email
MAIL_FROM_ADDRESS=alamat-email-pengirim
MAIL_FROM_NAME="MyUPJ Yudisium"

Setelah mengubah .env: php artisan config:clear
Jangan menaruh password SMTP di source code atau mengunggah file .env.
