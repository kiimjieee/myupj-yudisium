# Panduan UI Sistem Monitoring dan Verifikasi Kelayakan Yudisium

## Prinsip tampilan

- Header gradasi biru mengikuti konteks portal akademik UPJ.
- Kartu menggunakan permukaan glassmorphism yang cukup solid, border halus, dan blur ringan agar tetap mudah dibaca.
- Label status menggunakan istilah SRS: **Terpenuhi**, **Belum Terpenuhi**, **Perlu Validasi**, serta hasil pemeriksa **Valid** atau **Belum Valid**.
- Menu disesuaikan dengan enam kategori aktor pada SRS. Data mahasiswa dibatasi pada pemiliknya; Kaprodi/Sekprodi dibatasi ke program; Prodi dibatasi ke program yang ditugaskan; Unit Terkait dibatasi ke unitnya.
- Pada layar kecil, panel dan tabel berubah menjadi layout satu kolom/scroll horizontal.

## Halaman per aktor SRS

| Aktor SRS | Role teknis | Menu/halaman | Tindakan utama |
|---|---|---|---|
| Mahasiswa | `mahasiswa` | Dashboard, Persyaratan, Pengajuan, Notifikasi | Melihat syarat dan status milik sendiri; daftar mandiri saat periode dibuka dan eligible; melengkapi data; unggah dokumen; melihat hasil validasi/catatan; memantau pengajuan sendiri pada UC-07. |
| Kaprodi/Sekprodi | `kaprodi`, `sekprodi` | Peserta Eligible, Lihat Persyaratan, Pemantauan | Melihat daftar eligible pada program sendiri; memilih peserta dan mendaftarkan secara bulk; memantau kelengkapan. Tidak melakukan approval akademik setelah Prodi. |
| Prodi | `prodi` | Verifikasi Prodi | Memeriksa SKS, nilai, mata kuliah wajib/pilihan, ketentuan program/peminatan, dan dokumen yang menjadi kewenangan Prodi; menyimpan hasil Valid/Belum Valid dan catatan. |
| Unit Terkait | `admin_unit` | Validasi Unit | Melihat tugas unit sendiri; memeriksa dokumen/persyaratan sesuai kewenangan; menetapkan Valid/Belum Valid; penolakan wajib disertai catatan. |
| Fakultas/Dekan | `fakultas` | Pemantauan, Pengecekan Akhir, Rekap | Memantau lintas program; melakukan pengecekan akhir calon peserta yang sudah Terdaftar; menetapkan Layak/Belum Layak; membuat rekap yang lolos. |
| BP/Admin | `admin` (label UI: Tim ICT / BP/Admin) | Pengguna, Peserta, Master Data, Aturan, Periode, Pemantauan, Pengecekan Akhir, Rekap | Mengatur periode dan aturan; mengelola master data/akun; memantau proses dan membantu pengecekan sesuai kewenangan administratif. |

## Modul sesuai UC SRS

| Use case | Halaman | Keterangan |
|---|---|---|
| UC-01 Login System | `/login` | Validasi akun dan arahkan ke dashboard berdasarkan role. |
| UC-02 Pendaftaran Peserta Yudisium | `/pengajuan`, `/pengajuan/buat`, `/peserta-eligible` | Mahasiswa mendaftar mandiri; Kaprodi/Sekprodi memilih beberapa mahasiswa eligible untuk bulk registration saat periode dibuka. |
| UC-03 Lihat Persyaratan | `/persyaratan` | Aturan aktif sesuai program studi dan peminatan. |
| UC-04 Lengkapi Persyaratan | `/pengajuan/{id}` | Form kelengkapan dan unggahan PDF/JPG/JPEG, batas maksimum mengikuti aturan (default 5 MB). |
| UC-05 Lihat Validasi dan Status | `/pengajuan/{id}`, `/notifikasi` | Status tiap persyaratan, hasil pemeriksa, waktu, dan catatan. |
| UC-06 Verifikasi dan Validasi Persyaratan | `/verifikasi-prodi`, `/validasi-unit` | Prodi memeriksa aspek akademik; Unit Terkait memeriksa aspek yang menjadi kewenangannya. |
| UC-07 Pemantauan Status Mahasiswa | `/pemantauan` | Mahasiswa melihat pengajuan miliknya sendiri; Kaprodi/Sekprodi melihat programnya; Fakultas/Dekan dan BP/Admin melihat cakupan keseluruhan sesuai hak akses. |
| UC-08 Pengecekan Akhir dan Rekap | `/pengecekan-akhir`, `/rekap` | Fakultas/Dekan memeriksa peserta yang telah Terdaftar; rekap dibuat hanya dari hasil akhir Layak. |
| UC-09 Perubahan Persyaratan | `/admin/periode`, `/admin/aturan-persyaratan` | BP/Admin mengatur tanggal periode serta aturan persyaratan per program/peminatan. |

## Aturan status yang terlihat di UI

- **Status kelayakan persyaratan:** `Terpenuhi`, `Belum Terpenuhi`, atau `Perlu Validasi`.
- **Status validasi:** `Valid` atau `Belum Valid`. Jika Belum Valid, catatan pemeriksa wajib ditampilkan.
- **Status pendaftaran internal:** `Draft`, `Verifikasi Prodi`, `Validasi Unit`, `Terdaftar`, `Perlu Perbaikan`, atau `Pengecekan Akhir`.
- Status **Terdaftar** diberikan setelah verifikasi Prodi, seluruh Unit Terkait, dan seluruh persyaratan wajib dinyatakan valid/terpenuhi.
- Fakultas/Dekan melakukan pengecekan akhir untuk menetapkan Layak/Belum Layak. Hanya hasil Layak yang masuk ke rekap peserta untuk pleno.

## Catatan prototype

- Akun admin pusat ditampilkan sebagai **Tim ICT / BP/Admin**; ini tetap implementasi teknis untuk kategori BP/Admin pada SRS.
- Akun admin unit adalah implementasi terpisah dari aktor generik **Unit Terkait** untuk membatasi antrean masing-masing unit.
- Nama Dosen PA pada workbook hanya metadata sumber, bukan aktor atau tahap approval pada SRS v1.2.
- Tidak ada tahap persetujuan Kaprodi setelah Prodi; Kaprodi/Sekprodi berfungsi untuk bulk registration dan monitoring.
- Tidak ada menu penerbitan SK Yudisium, SKL, ijazah, atau transkrip kelulusan di cakupan SRS v1.2.
