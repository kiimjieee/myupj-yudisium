# MyUPJ Yudisium — Penyederhanaan Database V2

## Ringkasan perubahan

Audit dilakukan terhadap source project yang dikirim dan dump struktur database `myupj_yudisium_srs_baru`.

Perubahan V2 mengurangi **2 tabel**, dari **27 menjadi 25 tabel total** (termasuk tabel bawaan Laravel `migrations`). Tabel aplikasi berkurang dari 26 menjadi 24.

| Sebelum | Sesudah | Keterangan |
|---|---|---|
| `application_logs` | Digabung ke `audit_logs` | Riwayat aktivitas pengajuan memakai satu tabel log, dengan kolom terstruktur untuk `application_id`, `action`, status asal/tujuan, dan deskripsi. |
| `audit_logs` | Tetap ada sebagai tabel log terpadu | Tetap menampung audit umum; aktivitas aplikasi juga dapat dicari berdasarkan `application_id`. |
| `final_checks` | Digabung ke `application_reviews` dengan `stage = final` | Dosen PA, Kaprodi, dan pemeriksaan akhir berada dalam satu tabel tahapan review. |
| `application_reviews` | Tetap sebagai tabel tahapan review | Stage `dosen_pa`, `kaprodi`, dan `final`; data pemeriksaan akhir memiliki kolom khusus. |
| `unit_approvals` | Tetap terpisah | Setiap unit memiliki satu keputusan per pengajuan; kardinalitasnya berbeda dari tahapan review per aplikasi. |

## Mengapa tabel lain dipertahankan

- `academic_data` tetap dipisah dari `students` karena menyimpan snapshot akademik berdasarkan periode (`period_id`), sedangkan `students` menyimpan profil dan ringkasan terkini. Menggabungkannya berisiko menghilangkan riwayat per periode.
- `requirement_rules` dan `requirement_fulfillments` tetap dipisah karena aturan persyaratan adalah master konfigurasi, sedangkan fulfillment menyimpan status tiap aturan pada suatu pengajuan.
- `application_documents` tetap terpisah karena satu persyaratan dapat memiliki beberapa file, dan setiap file memiliki status/review masing-masing.
- `verification_results` tetap terpisah karena menyimpan riwayat hasil verifikasi per dokumen/pemenuhan, bukan hanya status tahapan pengajuan.
- `user_roles` tetap dipisah untuk mendukung satu akun dengan beberapa role.
- `yudisium_candidate_batches` dan `yudisium_candidates` tetap dipisah karena satu batch impor memiliki banyak baris peserta.
- `password_reset_tokens` adalah penyimpanan token reset Laravel; `migrations` adalah tabel internal Laravel.

## Dampak pada aplikasi

Nama API Eloquent yang dipakai controller/view tetap dipertahankan:

- `YudisiumApplication::logs()` tetap mengembalikan model `ApplicationLog`, tetapi model ini sekarang membaca `audit_logs`.
- `YudisiumApplication::reviews()` tetap mengembalikan tahapan Dosen PA/Kaprodi; stage `final` disembunyikan dari relasi ini.
- `YudisiumApplication::finalCheck()` tetap tersedia melalui model `FinalCheck`, yang membaca baris `application_reviews` dengan `stage = final`.
- `YudisiumApplication::unitApprovals()` tidak berubah.

Dengan kompatibilitas tersebut, controller, route, dan Blade yang ada tidak perlu diganti untuk perubahan skema ini.

## Cara memasang pada project yang sedang berjalan

1. Ekspor **backup penuh** database melalui phpMyAdmin (Struktur dan Data). Simpan file backup di luar folder project.
2. Hentikan server Laravel dengan `Ctrl + C`.
3. Ekstrak patch ke root `C:\xampp\htdocs\myupj-yudisium-srs`, pilih Merge/Replace.
4. Jalankan dari terminal pada root project:

   ```powershell
   php artisan migrate
   php artisan optimize:clear
   php artisan migrate:status
   ```

5. Refresh phpMyAdmin. Jumlah tabel diharapkan menjadi 25 termasuk `migrations`.
6. Jalankan pengujian dasar: login, buka dashboard, buka detail pengajuan, periksa riwayat aktivitas, periksa antrean Dosen PA/Kaprodi, lalu buka pengecekan akhir.

**Jangan** menjalankan `migrate:fresh`, `db:seed`, atau mengimpor ulang dump SQL setelah patch terpasang. Migration ini memindahkan data yang sudah ada; tidak perlu seeder.

## Rollback

Migration memiliki `down()` untuk memulihkan dua tabel lama dan memindahkan kembali data terstruktur. Rollback hanya dilakukan bila diperlukan setelah backup. Untuk rollback aplikasi secara penuh, pulihkan juga source code versi sebelum patch agar model kembali sesuai skema lama.

## Batas pemeriksaan

PHP lint dan pemeriksaan struktur/source dapat dilakukan pada paket ini. Koneksi MariaDB dan pengujian klik/runtime harus dilakukan pada XAMPP laptop pengguna karena konfigurasi database dan data lokal berada di mesin pengguna.
