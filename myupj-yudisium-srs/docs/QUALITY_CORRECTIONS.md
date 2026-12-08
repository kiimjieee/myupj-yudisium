# Catatan Koreksi Kualitas — Prototype MyUPJ Yudisium

Pembaruan ini ditujukan untuk ZIP project yang diperiksa pada 1 Desember 2026. Perubahan bersifat patch terhadap kode aplikasi; tidak menambah atau mengubah tabel database dan tidak menjalankan migration/seed.

## Koreksi yang diterapkan

1. **Pemisahan kewenangan.** Middleware memeriksa role aktif dan akun aktif. Tim ICT tidak lagi dapat memakai akses `admin` untuk memutuskan verifikasi Dosen PA/Kaprodi, Unit/Biro, pengecekan akhir, atau rekap. Monitoring lintas prodi tetap tersedia untuk admin dalam mode baca-saja.
2. **Aturan akademik Biro Pendidikan.** Pemeriksaan SKS, IPK, jumlah rumpun/KOTA, MKU, wajib pilihan, dan mata kuliah pilihan menggunakan `AcademicRule` program yang dikonfigurasi, bukan angka tetap yang berbeda dari menu aturan.
3. **Klarifikasi KRS historis.** Status KRS historis yang belum dinyatakan Sudah ditahan sebelum mahasiswa menyiapkan draft. Biro Pendidikan dapat mencatat hasil, referensi, catatan, petugas, dan waktu. Hanya keputusan `clear` yang membuka penahanan; keputusan `issue` tetap dipertahankan termasuk ketika CSV diimpor ulang. Ini adalah proses manual, bukan integrasi SIAKAD.
4. **Persyaratan multi-file.** Ringkasan kelayakan dokumen menghitung jumlah berkas yang disetujui dibanding jumlah wajib; aturan tiga sertifikat tidak dianggap terpenuhi hanya karena satu dokumen terbaru.
5. **Konsistensi proses.** Penguncian pengajuan induk pada keputusan Dosen PA/Kaprodi/Unit/Fakultas, pemeriksaan ulang aturan dan dokumen tepat sebelum persetujuan, transaksi pada operasi administrasi, dan penguncian kandidat saat impor/persiapan mengurangi risiko perubahan status yang saling menimpa. Impor, persiapan draft, audit, dan pembuatan rekap ikut dicatat dalam transaksi; file rekap dibersihkan bila penyimpanan database gagal.
6. **Pencatatan multi-role.** Notifikasi unit diarahkan berdasarkan penugasan `user_roles`, bukan hanya role default di tabel `users`.
7. **Pembatasan login.** POST login diberi rate limit 5 percobaan per menit per sumber permintaan. Reset password yang telah memiliki throttle tetap dipertahankan.
8. **Background dashboard.** Layout dashboard memanggil `public/css/campus-background.css` sehingga foto gedung yang sudah ada di `public/images/background-gedung-upj.jpg` diterapkan pada halaman yang menggunakan layout utama.
9. **Pengujian.** Ditambahkan unit test untuk role middleware, aturan akademik dinamis, dan penahanan KRS historis. Status persyaratan multi-file juga disamakan antara ringkasan kelayakan dan tabel pemenuhan agar tidak terjadi dua status berbeda untuk jumlah berkas yang sama.

## Yang belum termasuk

- Integrasi SSO/API/database MyUPJ atau SIAKAD.
- Integrasi billing/keuangan resmi. Petugas keuangan masih melakukan pemeriksaan manual pada sistem sumber dan mencatat referensi serta hasil pemeriksaan di aplikasi prototype.
- Sinkronisasi data akademik otomatis atau jaminan bahwa snapshot lokal selalu mutakhir. Operator harus memastikan sumber dan tanggal snapshot sebelum keputusan.
- Pengujian beban, penetration test, dan UAT dengan pemilik proses kampus.

## Catatan validasi

Pemeriksaan sintaks PHP dan kompilasi Blade dilakukan setelah patch. Unit test disertakan tetapi pada lingkungan penyusunan patch, PHPUnit tidak dapat dijalankan karena PHP CLI tidak memuat ekstensi `dom`, `mbstring`, dan `xmlwriter`. Jalankan pengujian di XAMPP/PHP yang telah mengaktifkan ekstensi tersebut. Database MySQL lokal dan browser XAMPP juga perlu diuji langsung oleh operator.
