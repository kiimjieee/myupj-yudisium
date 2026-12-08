# Perubahan Alur Verifikasi Yudisium

## Alur yang berlaku

1. Mahasiswa mengirim pengajuan.
2. Dosen PA memeriksa mahasiswa bimbingan. Jika mahasiswa tidak memiliki Dosen PA aktif yang tertaut, tahap ini dilewati dan pengajuan langsung masuk ke Kaprodi.
3. Kaprodi memeriksa pengajuan mahasiswa pada program studinya.
4. Setelah Kaprodi menyetujui, status berubah menjadi `unit_review` dan pengajuan langsung masuk ke antrean Unit/Biro: Keuangan, Umum, dan Biro Pendidikan.
5. Setelah semua unit menyatakan Valid dan persyaratan wajib terpenuhi, pengajuan menjadi `terdaftar`.
6. Fakultas/Dekan melakukan pengecekan akhir.

Tidak ada tahap verifikasi Prodi yang berdiri sendiri. Persetujuan akademik pada tingkat program studi dilakukan oleh Kaprodi.

## File utama yang berubah

- `app/Http/Controllers/ApplicationController.php`: menentukan antrean awal Dosen PA atau Kaprodi saat mahasiswa mengirim ulang pengajuan.
- `app/Http/Controllers/ReviewController.php`: antrean dan keputusan Dosen PA, Kaprodi, serta transisi langsung ke Unit/Biro setelah persetujuan Kaprodi.
- `app/Http/Controllers/UnitApprovalController.php`: memastikan seluruh unit, Dosen PA (jika diperlukan), dan Kaprodi sudah menyelesaikan tahapnya sebelum status `terdaftar`.
- `routes/web.php`: memisahkan route antrean Dosen PA dan Kaprodi. URL lama `/verifikasi-prodi` hanya mengarahkan ke antrean Kaprodi.
- `resources/views/applications/show.blade.php`: panel tindakan dan timeline tahap Dosen PA, Kaprodi, Unit/Biro.
- `resources/views/reviews/index.blade.php`: nama antrean dan penjelasan tahap.
- `resources/views/help/index.blade.php`: panduan alur dan role.

## Instalasi patch

1. Backup folder project dan database.
2. Ekstrak isi ZIP langsung ke root `C:\xampp\htdocs\myupj-yudisium-srs`.
3. Jalankan dari PowerShell di root project:

   ```powershell
   php artisan migrate
   php artisan view:clear
   php artisan optimize:clear
   ```

4. Jalankan kembali Laravel pada port yang biasa digunakan.

Migration mengubah status antrean lama `prodi_review` menjadi antrean Dosen PA/Kaprodi yang eksplisit dan memindahkan tahap review generik `prodi` ke tahap yang sesuai berdasarkan akun pemeriksa. Migration tidak menghapus mahasiswa, dokumen, riwayat unit, atau data akademik.

Jangan jalankan `migrate:fresh` atau seeder umum untuk memasang patch ini.
