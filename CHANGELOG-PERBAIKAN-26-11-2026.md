# Perbaikan 26 November 2026 — Dokumen dan Hak Akses Kaprodi

- Halaman detail pendaftaran memakai satu kolom penuh agar panel Dokumen Persyaratan tidak menyempit di sisi kiri.
- Kontrol unggah disesuaikan agar kolom jenis dokumen, pemilihan file, dan tombol tetap muat serta sejajar.
- Unggah dokumen dan pengiriman pengajuan dibatasi ke role `mahasiswa` melalui route dan controller.
- Kaprodi mendapat akses antrean verifikasi dan dapat memverifikasi persyaratan akademik serta dokumen Prodi pada programnya.
- Sekprodi hanya dapat memantau dan membantu pengelolaan daftar peserta eligible/bulk.
- Tidak ada perubahan skema database, migration, seeder, `.env`, maupun data database.
