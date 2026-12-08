# Perbaikan V2 — 26 November 2026

## Perbaikan tampilan
- CSS detail pengajuan dipindahkan ke `application-detail-fix.css`, hanya dimuat oleh `layouts.app`.
- CSS autentikasi dipisah di `auth-logo-fix.css`.
- Logo UPJ dibatasi di dalam mark 48×48 px dengan `object-fit: contain`, mencegah gambar meluber ke panel.
- Template login dan ubah password dipulihkan dari source final dasar.
- `public/css/app.css` dipulihkan ke versi dasar sehingga aturan khusus detail pengajuan tidak bercampur dengan CSS autentikasi.

## Pembagian hak akses
- Mahasiswa pemilik pengajuan: dapat mengunggah dokumen dan mengirim pengajuan.
- Kaprodi: dapat memantau dan memverifikasi pengajuan/dokumen pada prodinya.
- Sekprodi: dapat memantau serta mengelola peserta eligible; tidak dapat mengunggah atau memverifikasi dokumen.
