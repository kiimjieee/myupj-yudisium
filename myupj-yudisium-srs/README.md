# MyUPJ Yudisium — Paket Minimal Siap Jalan

Aplikasi prototype Laravel 12 untuk monitoring kelayakan, pendaftaran peserta, pemenuhan dokumen, verifikasi Dosen PA/Kaprodi, validasi unit, pengecekan akhir Fakultas, dan rekap yudisium.

Paket ini merupakan aplikasi pendamping/prototype. **Belum terintegrasi langsung** dengan MyUPJ, SIAKAD, SSO, atau sistem keuangan resmi. Data akademik dan keuangan yang digunakan berasal dari snapshot/impor atau pemeriksaan manual.

## Isi paket

- Source code aplikasi dan seluruh aset tampilan yang digunakan.
- Foto gedung UPJ, logo, CSS, JavaScript, serta template impor CSV.
- Dependensi Laravel di folder `vendor`, sehingga Composer tidak diperlukan untuk menjalankan paket ini.
- Migration, seeder, dan fixture demo sintetis.
- Unit test dan dokumentasi inti alur/role.

File `.env` lokal sengaja tidak disertakan. `setup_windows.bat` membuat `.env` dari `.env.example` tanpa menimpa `.env` yang sudah ada.

## Kebutuhan

- Windows + XAMPP.
- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, dan `fileinfo` aktif.
- MySQL/MariaDB dari XAMPP.
- Composer hanya dibutuhkan bila folder `vendor` tidak tersedia atau perlu dipasang ulang.

Pastikan perintah `php -v` dapat dijalankan di CMD/PowerShell. Jika belum, tambahkan `C:\xampp\php` ke Windows PATH.

## Instalasi baru (database prototype kosong)

1. Ekstrak ZIP sehingga file `artisan` dan `composer.json` langsung berada di folder project, misalnya `C:\xampp\htdocs\myupj-yudisium-srs`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin dan jalankan/import file `CREATE_DATABASE.sql`. Database default: `myupj_yudisium_srs_baru`.
4. Bila username/password MySQL berbeda dari XAMPP standar, ubah nilai `DB_*` pada `.env` setelah file itu dibuat.
5. Buka CMD/PowerShell di folder project dan jalankan:

   ```bat
   setup_windows.bat
   ```

6. Saat ditanya, jawab `Y` hanya jika database tersebut memang database prototype baru/kosong dan boleh diisi data demo. Script menjalankan migration dan seeder.
7. Setelah instalasi selesai, jalankan:

   ```bat
   run_windows.bat
   ```

8. Buka `http://127.0.0.1:8000`.

Jika `vendor` sudah tersedia, setup melewati Composer. Jika `vendor` tidak ada, setup akan meminta Composer dan menjalankan `composer install`.

## Project/database yang sudah pernah dipakai

Jangan jalankan `setup_windows.bat` dengan pilihan seed pada database yang sudah berisi data penting. Jangan jalankan `migrate:fresh`, `db:seed`, atau `migrate --seed` untuk sekadar memperbarui source.

Untuk memperbarui source pada instalasi yang sudah ada:

1. Backup folder project dan export database melalui phpMyAdmin.
2. Pertahankan `.env` lokal dan folder `storage/app/private` yang berisi dokumen unggahan.
3. Salin source baru tanpa menimpa `.env` atau menghapus dokumen unggahan.
4. Jalankan `php artisan optimize:clear`.
5. Jalankan `run_windows.bat`.

Pastikan struktur database cocok dengan migration pada paket ini sebelum menggunakan source versi baru. Jika database berasal dari versi lama, backup dan periksa status migration terlebih dahulu.

## Akun dan data demo

- Ringkasan username demo: `AKUN-DEMO-RINGKAS.txt`.
- Password awal seluruh akun demo: `password`.
- Seeder membuat 63 identitas dan status akademik sintetis. Data ini hanya untuk simulasi, bukan identitas, transkrip, atau status resmi mahasiswa.
- `DEMO-SIF-001` merupakan seeder opsional terpisah; tidak otomatis ditambahkan oleh instalasi standar kecuali dipanggil secara khusus.

Ganti password demo sebelum aplikasi dipasang di lingkungan yang dapat diakses orang lain.

## Pemeriksaan dan perintah berguna

```bat
php artisan optimize:clear
php artisan route:list
php artisan test
```

Unit test membutuhkan ekstensi PHP yang didukung PHPUnit (termasuk DOM, mbstring, dan XML). Jika tes gagal karena ekstensi belum aktif, aktifkan ekstensi tersebut pada `php.ini` XAMPP lalu buka terminal baru.

## Catatan keamanan

- Jangan membagikan file `.env`; file tersebut dapat berisi kredensial database dan mail.
- Dokumen mahasiswa disimpan pada `storage/app/private`; jangan menghapus folder ini saat aplikasi sudah digunakan.
- Untuk penggunaan selain lokal, aktifkan HTTPS, set `APP_DEBUG=false`, ganti semua password demo, atur backup, dan batasi akses server.
- Reset password memakai mailer `log` secara default pada lingkungan lokal; tautan reset dicatat di log Laravel, bukan dikirim ke email nyata.

## Dokumentasi inti

Lihat `docs/ROLE_MATRIX.md`, `docs/WORKFLOW.md`, `docs/TEST_SCENARIOS.md`, `docs/QUALITY_CORRECTIONS.md`, `docs/ERD.md`, dan `docs/INTEGRATION_MYUPJ.md`.
