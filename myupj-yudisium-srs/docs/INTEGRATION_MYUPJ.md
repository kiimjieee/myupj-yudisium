# Catatan Integrasi MyUPJ

## Batas integrasi menurut SRS v1.2

Aplikasi ini adalah **Sistem Monitoring dan Verifikasi Kelayakan Yudisium**, yaitu aplikasi pendamping MyUPJ. Aplikasi ini tidak menggantikan MyUPJ dan tidak mengelola perkuliahan, KRS, atau nilai. Data akademik ditampilkan sebagai ringkasan/snapshot yang bersumber dari MyUPJ/SIAKAD, sedangkan perubahan kurikulum, KRS, dan nilai tetap dilakukan pada sistem akademik sumber.

SRS versi 1.2 belum menetapkan antarmuka eksternal, API, SSO, format pertukaran, maupun frekuensi sinkronisasi. Karena itu, paket prototype menggunakan akun lokal dan impor/snapshot data; hal ini bukan integrasi langsung ke server MyUPJ.

## Pemetaan data yang dibutuhkan

| Data | Sumber yang direncanakan | Penanganan pada prototype |
|---|---|---|
| Identitas akun dan peran | Direktori akun/otoritas UPJ | Akun lokal demo; produksi memerlukan SSO atau mekanisme autentikasi yang disetujui. |
| NIM, nama, program studi, peminatan | Master mahasiswa MyUPJ | Data demo sintetis, impor CSV, dan form admin. |
| Total SKS, IPK, ringkasan nilai/mata kuliah | Transkrip/SIAKAD/MyUPJ | Disimpan sebagai `academic_data` snapshot; tidak mengubah nilai di sistem sumber. |
| Status KRS | SIAKAD/MyUPJ | Ditampilkan sebagai status/snapshot untuk pemeriksaan; perubahan KRS tetap di MyUPJ. |
| Aturan program/peminatan | BP/Admin berdasarkan POB dan konfirmasi Prodi | Dikelola melalui `requirement_rules` dan `academic_rules`. Aturan final harus dikonfirmasi. |
| Dokumen persyaratan | Mahasiswa dan unit pemilik persyaratan | Disimpan di storage aplikasi dengan metadata, status, pemeriksa, dan catatan. |
| Status tagihan | Sistem keuangan yang berwenang | Prototype hanya menyediakan referensi dan hasil pemeriksaan petugas; tidak mengambil data billing live. |

## Titik integrasi yang perlu disepakati sebelum produksi

1. **Autentikasi dan hak akses:** tentukan apakah menggunakan SSO MyUPJ atau akun institusi. Pemetaan aktor harus mengikuti enam kategori SRS: Mahasiswa, Kaprodi/Sekprodi, Prodi, Unit Terkait, Fakultas/Dekan, dan BP/Admin.
2. **Sinkronisasi identitas:** tentukan sumber resmi NIM, nama, status aktif, program studi, peminatan, dan informasi pembimbing.
3. **Snapshot akademik:** tentukan format ekspor/API untuk total SKS, IPK, ringkasan nilai/mata kuliah, KRS, status tugas akhir, dan data relevan lainnya. Sistem ini hanya membaca/menyimpan snapshot.
4. **Katalog dan aturan akademik:** Prodi/BP/Admin perlu mengonfirmasi kurikulum, peminatan, mata kuliah wajib/pilihan, pemetaan KOTA, dan aturan tiap program. Jangan menganggap data yang tidak tersedia sebagai terpenuhi.
5. **Dokumen:** konfirmasi jenis dokumen, format, ukuran, penamaan, retensi, dan lokasi penyimpanan. SRS saat ini menyebut PDF/JPG maksimum 5 MB sebagai kebutuhan awal.
6. **Billing:** integrasi harus read-only ke sistem keuangan resmi atau memakai bukti pemeriksaan yang disetujui. Prototype bukan sumber kebenaran pembayaran.
7. **Privasi dan audit:** batasi akses berdasarkan peran/cakupan, catat siapa dan kapan melakukan verifikasi/perubahan, dan tetapkan kebijakan retensi oleh UPJ.

## Batas yang tidak boleh diasumsikan

- Jangan menyebut prototype sudah terintegrasi live dengan MyUPJ, SIAKAD, SSO, atau billing.
- Jangan mengubah nilai/KRS dari aplikasi ini.
- Keputusan akhir Yudisium tetap dilakukan dalam forum pleno. Aplikasi berakhir pada pengecekan akhir dan rekap peserta sebagai bahan pleno.
- SRS v1.2 belum mencakup penerbitan SK Yudisium, SKL, ijazah, atau transkrip kelulusan.
- POB Yudisium dan aturan final tiap Program Studi masih menunggu konfirmasi menurut SRS; aturan di prototype harus diperlakukan sebagai konfigurasi demo sampai disahkan.
