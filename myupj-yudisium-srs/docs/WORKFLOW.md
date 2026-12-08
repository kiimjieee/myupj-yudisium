# Alur Sistem — Monitoring dan Verifikasi Kelayakan Yudisium

## Alur pendaftaran dan verifikasi

```mermaid
flowchart TD
    A[Tim ICT/BP mengatur periode dan persyaratan] --> B{Periode dibuka?}
    B -->|Tidak| C[Pendaftaran belum tersedia]
    B -->|Ya| D{Cara pendaftaran}
    D -->|Mandiri| E[Mahasiswa memeriksa status Eligible]
    D -->|Bulk| F[Kaprodi/Sekprodi menyiapkan draft mahasiswa Eligible]
    E --> G[Sistem memeriksa periode dan kelayakan]
    F --> G
    G -->|Tidak memenuhi| H[Tampilkan alasan dan persyaratan kurang]
    G -->|Memenuhi| I[Draft pengajuan dibuat]
    I --> J[Mahasiswa melengkapi dokumen wajib]
    J --> K[Mahasiswa menekan Kirim Pengajuan]
    K --> L{Dosen PA aktif tertaut?}
    L -->|Ya| M[Antrean Verifikasi Dosen PA]
    L -->|Tidak| N[Antrean Persetujuan Kaprodi]
    M -->|Dikembalikan| J
    M -->|Disetujui| N
    N -->|Dikembalikan| J
    N -->|Disetujui| O[Validasi Unit/Biro]
    O -->|Perlu perbaikan| J
    O -->|Semua unit valid| P[Status Terdaftar]
    P --> Q[Pengecekan akhir Fakultas/Dekan]
    Q -->|Belum layak| J
    Q -->|Layak| R[Rekap peserta untuk pleno Yudisium]
```

## Status aplikasi dan dokumen

- Status aplikasi: `draft`, `needs_revision`, `dosen_pa_review`, `kaprodi_review`, `unit_review`, `terdaftar`, dan `final_checked`.
- Setelah mahasiswa menekan **Kirim Pengajuan**, sistem memilih `dosen_pa_review` jika ada akun Dosen PA aktif yang tertaut; jika tidak, Dosen PA dicatat `skipped` dan status langsung `kaprodi_review`.
- Persetujuan Dosen PA mengubah status menjadi `kaprodi_review`.
- Persetujuan Kaprodi mengubah status menjadi `unit_review`. Tidak ada tahap verifikasi Prodi terpisah setelah Kaprodi.
- Status dokumen: `pending`, `approved`, `rejected`, atau `replaced`.
- Status pemenuhan: `terpenuhi`, `belum_terpenuhi`, atau `perlu_validasi`.

Upload berkas **tidak otomatis mengirim pengajuan**. Mahasiswa harus menekan tombol Kirim Pengajuan setelah seluruh jumlah dokumen wajib terpenuhi. Menolak satu dokumen hanya memperbarui status persyaratan dokumen terkait; tidak mengubah SKS, IPK, KOTA, MKU, atau hasil akademik lainnya.

## Persyaratan dokumen dinamis

Tim ICT dapat menambah aturan persyaratan bertipe Dokumen dari menu Periode dan Aturan Persyaratan. Setiap aturan mempunyai kode dokumen, program/peminatan, format, batas ukuran per file, dan jumlah file wajib (1–20).

Contoh untuk tiga sertifikat Coursera:

- Jenis: Dokumen
- Kunci unik: `SIF-coursera`
- Nama: `3 Sertifikat Coursera`
- Kode dokumen: `coursera_certificate`
- Jumlah berkas wajib: `3`
- Format: `PDF/JPG`

Mahasiswa dapat mengunggah tiga file sekaligus atau satu per satu. Sistem menghitung progres (misalnya 2/3), menolak pengiriman jika jumlah belum cukup, dan memungkinkan penggantian file yang ditolak tanpa menghapus file lain yang valid. Aturan baru juga disinkronkan ke draft pengajuan yang sudah ada saat halaman detail dibuka.

## Penggunaan data eksternal dan batas cakupan

- Ringkasan akademik diambil dari snapshot demo/historis atau impor data sampai integrasi resmi tersedia.
- Sistem lokal ini belum terhubung ke SSO, API, database akademik, atau billing produksi MyUPJ.
- Data Eligible dan nilai akademik demo harus diberi label SIMULASI; bukan transkrip resmi.
- Keputusan pleno berada di luar sistem; rekap mendukung forum pleno.

## Klarifikasi KRS historis sebelum pengajuan

Jika data snapshot demo/historis menunjukkan status KRS yang belum dinyatakan `Sudah`, kandidat ditahan sebelum dapat menyiapkan draft pengajuan. Petugas Biro Pendidikan dapat membuka panel **Status KRS historis perlu diperiksa** pada halaman Validasi Unit. Petugas harus memilih hasil pemeriksaan, mengisi referensi sumber resmi, dan menulis catatan. Hasil `issue` mempertahankan penahanan; hanya hasil `clear` yang menghilangkan penahanan. Sistem menyimpan petugas, waktu, referensi, catatan, dan periode pada snapshot kandidat serta audit log.

Klarifikasi ini merupakan pencatatan manual berbasis pemeriksaan petugas. Sistem belum mengambil data langsung dari SIAKAD. Impor CSV berikutnya tidak boleh menghapus hasil `issue` atau menghapus penahanan; hasil `clear` tetap terikat pada referensi pemeriksaannya. Setelah hasil `clear`, status akademik dihitung ulang menurut aturan program yang tersimpan. Mahasiswa tetap perlu melengkapi dokumen dan mengirim pengajuan sendiri.
