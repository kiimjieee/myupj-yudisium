# Matriks Role Prototype MyUPJ Yudisium (Pembaruan Multi-Role)

| Role | Cakupan | Akses utama |
|---|---|---|
| `mahasiswa` | Data dan pengajuan sendiri | Melihat kelayakan, mengunggah POB/sertifikat, mengirim pengajuan, memantau hasil. |
| `dosen_pa` | Mahasiswa yang `advisor_user_id`-nya menunjuk ke akun dosen | Melihat dan memeriksa pengajuan mahasiswa bimbingannya. Tidak dapat mengunggah berkas atas nama mahasiswa. |
| `kaprodi` | Program studi pada penugasan role | Mengelola peserta eligible, memantau peserta prodi, dan memverifikasi antrean akademik prodi. |
| `sekprodi` | Program studi pada penugasan role | Mengelola peserta eligible/bulk dan memantau status; tidak mengunggah atau memverifikasi dokumen. |
| `admin_unit` | Satu unit melalui penugasan role | Memvalidasi antrean unit yang ditugaskan. Prototype aktif hanya Biro Keuangan, Biro Pendidikan, dan Biro Umum. |
| `fakultas` | Lintas program | Memantau calon peserta, pengecekan akhir, dan rekap. |
| `admin` | Administrasi sistem | Tim ICT: mengelola akun, master data, periode, dan aturan; dapat melihat monitoring lintas prodi secara read-only. Tidak boleh memutuskan verifikasi Dosen PA, Kaprodi, Unit/Biro, pengecekan akhir, atau rekap final. |

## Akun multi-role

Penugasan role disimpan di `user_roles`, bukan menggandakan akun. Satu pengguna dapat memiliki lebih dari satu role dan memilih konteks aktif setelah login. `users.role` tetap dipertahankan sebagai role utama untuk kompatibilitas, sedangkan role terpilih disimpan pada session. Middleware memeriksa role aktif dan status akun pada setiap rute; role `admin` tidak lagi menjadi jalan pintas untuk membuka rute pemeriksa. Pengguna multi-role hanya memperoleh kewenangan sesuai role yang sedang dipilih dan penugasan prodi/unitnya.

Pak Cahyono menggunakan username `dosen_cahyono_budy_santoso` dan hanya memiliki role `kaprodi` dengan cakupan program Sistem Informasi. Beliau merupakan dosen secara jabatan, tetapi bukan Dosen PA di aplikasi ini; karena itu akun beliau tidak memiliki akses antrean verifikasi Dosen PA.

## Penugasan dosen pada mahasiswa

Tim ICT dapat menautkan akun Dosen PA ke mahasiswa pada menu Data Mahasiswa. Kolom nama pembimbing dari dataset demo sintetis dipertahankan sebagai metadata; relasi akun Dosen PA disimpan terpisah pada `advisor_user_id`.

## Asal data dan batasan

- Akun Dosen PA demo dibentuk dari nama pembimbing sintetis pada kolom `advisor_name` untuk cohort contoh (63 akun mahasiswa). Dataset tersebut tidak memuat identitas atau nilai akademik resmi.
- Relasi dosen–mahasiswa sampel dibentuk dengan mencocokkan nama `advisor_name` yang sama.
- Pak Cahyono dan nama Kaprodi Teknik Sipil mengikuti instruksi pemilik prototype.
- Akun dosen bersifat akun demo lokal. Email demo dan password awal `password` bukan kredensial kampus.
- Akun Kaprodi Sistem Informasi tidak otomatis menjadi Dosen PA; daftar bimbingan hanya muncul setelah penugasan yang sah.

## Batas kewenangan Tim ICT

Tim ICT berwenang pada konfigurasi sistem dan dapat memantau status lintas program secara baca-saja. Aksi keputusan verifikasi tetap dijalankan oleh role pemeriksa yang ditetapkan: Dosen PA, Kaprodi, petugas unit terkait, dan Fakultas/Dekan. Menu final-check dan rekap hanya tersedia untuk role `fakultas`. Perubahan ini mencegah akun admin sistem menyetujui proses yang seharusnya menjadi tanggung jawab unit pemeriksa.
