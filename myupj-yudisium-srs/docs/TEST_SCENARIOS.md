# Skenario Uji MyUPJ Yudisium

## Pengiriman dan antrean verifikasi

1. Login sebagai mahasiswa yang memiliki Dosen PA aktif.
2. Buat draft, lengkapi seluruh dokumen wajib, lalu tekan **Kirim Pengajuan**.
3. Pastikan status aplikasi berubah menjadi `dosen_pa_review` dan tampil di antrean Dosen PA yang ditautkan.
4. Setujui sebagai Dosen PA. Pastikan status berubah menjadi `kaprodi_review` dan tampil di antrean Kaprodi program studi terkait.
5. Setujui sebagai Kaprodi. Pastikan status berubah menjadi `unit_review` dan tampil pada antrean Unit/Biro.
6. Ulangi dengan mahasiswa tanpa Dosen PA aktif; tahap Dosen PA harus tercatat `skipped` dan pengajuan langsung menuju Kaprodi.
7. Pastikan upload dokumen saja tidak mengubah status draft menjadi antrean; pengiriman memerlukan tombol Kirim Pengajuan.

## Persyaratan dokumen dengan jumlah beberapa file

1. Sebagai Tim ICT, buat aturan `3 Sertifikat Coursera` dengan kode `coursera_certificate` dan jumlah wajib 3.
2. Buka draft mahasiswa yang sesuai program/peminatannya. Pastikan aturan baru muncul meskipun draft dibuat sebelum aturan ditambahkan.
3. Unggah dua file. Progres harus menunjukkan 2/3 dan pengajuan harus ditolak jika dikirim.
4. Unggah file ketiga. Progres menjadi 3/3 dan pengajuan dapat dikirim.
5. Sebagai Kaprodi, setujui dua dokumen dan tolak satu dengan catatan. Dua dokumen valid harus tetap valid.
6. Mahasiswa mengganti hanya file yang ditolak. Pastikan jumlah tetap 3/3 dan dokumen lain tidak terhapus.
7. Setujui file pengganti; Kaprodi baru dapat menyetujui pengajuan setelah tiga file wajib valid.

## Isolasi status akademik

1. Tolak satu dokumen dan isi catatan.
2. Pastikan status dokumen terkait berubah menjadi Belum Valid.
3. Pastikan SKS, IPK, KOTA, MKU, wajib pilihan, dan pilihan tidak ikut berubah.
