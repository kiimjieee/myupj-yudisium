MYUPJ YUDISIUM - BACKGROUND FOTO GEDUNG KAMPUS

ISI PAKET
- public/images/background-gedung-upj.jpg
- public/css/campus-background.css
- scripts/pasang-background.ps1

CARA PASANG (Windows / XAMPP)
1. Ekstrak seluruh ZIP ke folder project Laravel:
   C:\xampp\htdocs\myupj-yudisium-srs
   Pilih Merge/Replace jika diminta. Paket ini hanya menambahkan file baru.

2. Buka VS Code Terminal / PowerShell pada ROOT project (folder yang berisi artisan).

3. Jalankan script:
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\pasang-background.ps1

4. Jika sebelumnya script berhenti dengan pesan "Cannot overwrite the item with itself", gunakan script yang sudah diperbaiki pada paket ini.
   Script sekarang melewati penyalinan apabila file sumber sudah berada di lokasi tujuan.

5. Bersihkan cache:
   php artisan optimize:clear

6. Refresh halaman dalam aplikasi dengan Ctrl+F5.

CATATAN
- Foto dipakai sebagai background halaman aplikasi setelah login (app-body).
- Halaman login dan ganti password tidak disentuh.
- Foto dipasang di belakang lapisan warna lembut agar tulisan/kartu tetap terbaca.
- Tidak ada migration, seeder, atau perubahan database.
- Untuk melepasnya, hapus link campus-background.css dari
  resources/views/layouts/app.blade.php, lalu hapus file CSS dan foto dari public.
