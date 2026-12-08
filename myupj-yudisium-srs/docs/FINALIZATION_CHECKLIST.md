# Checklist Finalisasi MyUPJ Yudisium

## Pemeriksaan sebelum demonstrasi

- [ ] `composer install` selesai tanpa error.
- [ ] `.env` lokal berisi `APP_KEY` dan konfigurasi database lokal yang benar.
- [ ] `php artisan migrate:status` menunjukkan seluruh migration berstatus `Ran`.
- [ ] Database prototype terisi sesuai cohort yang disiapkan; jangan menjalankan seeder ulang pada database yang berisi data penting tanpa backup.
- [ ] Login dan menu role diuji untuk Mahasiswa, Kaprodi/Sekprodi, Prodi, Unit Terkait, Fakultas/Dekan, dan BP/Admin.
- [ ] Hak akses per role diuji; mahasiswa hanya dapat membuka pengajuan miliknya.
- [ ] Upload PDF/JPG/JPEG dan batas ukuran file diuji.
- [ ] Penolakan verifikasi diuji dengan catatan wajib.
- [ ] Status pemenuhan, hasil verifikasi, notifikasi, dan audit log diperiksa.
- [ ] Pengecekan akhir dan unduh rekap diuji.
- [ ] Logout, tombol Back, dan akses URL privat setelah logout diuji sesuai `SECURITY_LOGOUT.md`.

## Perintah pemeriksaan

```powershell
php artisan --version
php artisan route:list --except-vendor
php artisan migrate:status
```

Setelah memasang patch tampilan atau mengubah Blade:

```powershell
php artisan view:clear
php artisan optimize:clear
```

## Peringatan data

`DatabaseSeeder` disediakan untuk menyiapkan data prototype/dummy. Seeder sampel dapat menyinkronkan cohort mahasiswa dan menghapus sampel lama yang tidak termasuk daftar prototype. Backup database melalui phpMyAdmin sebelum menjalankan `php artisan db:seed` pada database yang sudah berisi data yang ingin dipertahankan. Jangan gunakan `migrate:fresh` pada database yang datanya ingin disimpan.
