# Sistem Monitoring dan Verifikasi Kelayakan Yudisium — Implementasi SRS

Aplikasi web Laravel 12 untuk memantau kelayakan, pendaftaran calon peserta Yudisium, pemenuhan persyaratan, verifikasi Prodi, validasi Unit Terkait, pemantauan, pengecekan akhir, dan rekap peserta. Aplikasi ini merupakan **pelengkap MyUPJ**, bukan pengganti MyUPJ dan bukan sistem pengelolaan KRS/nilai.

Paket ini diselaraskan dengan `SRS Sistem Pengajuan Yudisium.docx` versi 1.2 dan class diagram yang diberikan. Pemetaan kebutuhan ke controller, route, model, dan tabel dijelaskan dalam `docs/SRS_IMPLEMENTATION_MAPPING.md`.

## Teknologi

- Laravel 12, PHP 8.2 atau lebih baru
- MySQL/MariaDB melalui XAMPP
- Blade dan CSS responsif glassmorphism yang lebih lembut
- Penyimpanan berkas lokal Laravel

## Instalasi bersih

Paket ini ditujukan untuk instalasi baru. Database default sengaja dipisahkan menjadi `myupj_yudisium_srs_baru` agar tidak menimpa database project sebelumnya. Jangan arahkan file `.env` ke database lama.

## Instalasi Windows + XAMPP

1. Ekstrak ZIP sehingga `composer.json` dan `artisan` berada langsung di `C:\xampp\htdocs\myupj-yudisium-srs`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat database `myupj_yudisium_srs_baru` melalui phpMyAdmin atau import `CREATE_DATABASE.sql`.
4. Pastikan PHP XAMPP minimal 8.2 dan Composer tersedia di PATH Windows.
5. Buka PowerShell:

   ```powershell
   cd C:\xampp\htdocs\myupj-yudisium-srs
   .\setup_windows.bat
   ```

6. Setelah selesai, jalankan:

   ```powershell
   .\run_windows.bat
   ```

7. Buka `http://127.0.0.1:8000`.

Setup membuat `.env` dari `.env.example` jika belum ada, membuat folder session/cache/log Laravel, menjalankan `composer install`, membuat `APP_KEY`, lalu `php artisan migrate --seed`. Jangan membuat `composer.json` baru.

Konfigurasi database contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=myupj_yudisium_srs_baru
DB_USERNAME=root
DB_PASSWORD=
```

## Aktor sesuai SRS

| Kategori aktor SRS | Role teknis | Lingkup fungsi |
|---|---|---|
| Mahasiswa | `mahasiswa` | Melihat persyaratan dan status sendiri, daftar mandiri, melengkapi persyaratan, mengunggah dokumen, melihat hasil validasi, dan memantau status pengajuan miliknya. |
| Kaprodi | `kaprodi` | Mengelola daftar peserta eligible/bulk, memantau pengajuan pada prodinya, serta memverifikasi persyaratan akademik dan dokumen POB/sertifikat. Tidak dapat mengunggah dokumen mahasiswa. |
| Sekprodi | `sekprodi` | Mengelola daftar peserta eligible/bulk dan memantau status pengajuan pada prodinya. Tidak dapat mengunggah atau memverifikasi dokumen mahasiswa. |
| Prodi | `prodi` | Memverifikasi persyaratan akademik dan dokumen yang menjadi kewenangan Prodi pada programnya. |
| Unit Terkait | `admin_unit` | Memvalidasi persyaratan sesuai unit yang ditugaskan melalui `unit_id`. |
| Fakultas/Dekan | `fakultas` | Memantau calon peserta, melakukan pengecekan akhir, dan menghasilkan rekap. |
| BP/Admin | `admin` | Mengelola periode, aturan persyaratan, data/pengguna, serta memantau seluruh proses. Nama akun demo ditampilkan sebagai **Tim ICT**. |

Kaprodi dan Sekprodi adalah role teknis terpisah pada prototype. Sesuai pembaruan kebutuhan pengguna, Kaprodi memperoleh akses pemantauan dan verifikasi Prodi pada programnya, sedangkan Sekprodi hanya memantau dan menyiapkan peserta eligible. Keduanya tidak dapat mengunggah POB, sertifikat, atau dokumen persyaratan atas nama mahasiswa. Dosen PA yang tercantum pada workbook hanya dipertahankan sebagai metadata historis pembimbing mahasiswa, **bukan aktor approval terpisah**. Admin unit memiliki akun terpisah agar pembatasan kerja dapat diterapkan per unit; secara SRS mereka termasuk aktor Unit Terkait.

## Use case yang diimplementasikan

| ID | Use case | Route utama | Implementasi |
|---|---|---|---|
| UC-01 | Login System | `/login` | Validasi kredensial, session, dashboard berdasar role. |
| UC-02 | Pendaftaran Peserta Yudisium | `/pengajuan`, `/pengajuan/buat`, `/peserta-eligible` | Pendaftaran mandiri mahasiswa dan pendaftaran bulk Kaprodi/Sekprodi. Pendaftaran hanya pada periode dibuka dan kandidat eligible. |
| UC-03 | Lihat Persyaratan | `/persyaratan` | Aturan aktif berdasarkan program studi dan peminatan. |
| UC-04 | Lengkapi Persyaratan | `/pengajuan/{id}` dan unggah dokumen | PDF/JPG/JPEG dengan batas ukuran dari aturan (default SRS 5 MB); status menjadi Perlu Validasi/Menunggu Verifikasi. |
| UC-05 | Lihat Validasi dan Status | `/pengajuan/{id}` dan `/notifikasi` | Status per aturan, hasil Valid/Belum Valid, catatan, pemeriksa, dan waktu. |
| UC-06 | Verifikasi dan Validasi Persyaratan | `/verifikasi-prodi`, `/validasi-unit` | Prodi/Kaprodi memeriksa persyaratan akademik dan dokumen Prodi pada programnya; Unit Terkait memeriksa persyaratan unit. Penolakan wajib disertai catatan. |
| UC-07 | Pemantauan Status Mahasiswa | `/pemantauan` | Mahasiswa hanya melihat pengajuan miliknya; Kaprodi/Sekprodi dibatasi prodi; Fakultas/Dekan dan BP/Admin dapat melihat lintas program. UC-05 tetap menampilkan hasil validasi dan catatan per persyaratan. |
| UC-08 | Pengecekan Akhir dan Rekap | `/pengecekan-akhir`, `/rekap` | Fakultas/Dekan mengecek kandidat yang sudah Terdaftar dan menghasilkan rekap untuk pleno. |
| UC-09 | Perubahan Persyaratan | `/admin/periode`, `/admin/aturan-persyaratan`, `/admin/master-data` | BP/Admin mengatur periode dan aturan per program/peminatan, serta data pendukung. |

Alur status implementasi: `draft` → `prodi_review` → `unit_review` → `terdaftar` → `final_checked`. Jika perlu perbaikan, status `needs_revision` dan catatan diberikan. Istilah kelayakan per syarat: **Terpenuhi**, **Belum Terpenuhi**, **Perlu Validasi**. Hasil Unit Terkait: **Valid** atau **Belum Valid**.

Pada prototype ini, Kaprodi juga diberi kewenangan verifikasi Prodi sesuai pembaruan kebutuhan pengguna; Sekprodi tetap berfokus pada bulk registration dan monitoring. Tidak ada akses unggah dokumen persyaratan bagi kedua role tersebut. Keputusan akhir Yudisium tetap pada forum pleno. Penerbitan SK Yudisium, SKL, ijazah, dan transkrip berada di luar cakupan SRS versi 1.2 dan tidak dibuat sebagai alur aplikasi pada versi ini.

## Struktur domain dan database

Class diagram dipetakan ke model/tabel Laravel berikut:

| Kelas pada diagram | Model | Tabel |
|---|---|---|
| Pengguna | `User` | `users` |
| Mahasiswa | `Student` | `students` |
| ProgramStudi | `Program` | `programs` |
| AturanPersyaratan | `RequirementRule` | `requirement_rules` |
| PeriodeYudisium | `YudisiumPeriod` | `yudisium_periods` |
| DataAkademik | `AcademicData` | `academic_data` |
| PendaftaranYudisium | `YudisiumApplication` | `yudisium_applications` |
| PemenuhanPersyaratan | `RequirementFulfillment` | `requirement_fulfillments` |
| HasilVerifikasi | `VerificationResult` | `verification_results` |
| DokumenPersyaratan | `ApplicationDocument` | `application_documents` |
| PengecekanAkhir | `FinalCheck` | `final_checks` |
| RekapYudisium | `YudisiumRecap` | `yudisium_recaps` |
| AuditLog | `AuditLog` | `audit_logs` |
| Notifikasi | `YudisiumNotification` | `yudisium_notifications` |

Tabel pendukung implementasi: `academic_rules`, `courses`, `kota_groups`, `student_courses`, `application_reviews`, `unit_approvals`, `application_logs`, `yudisium_candidates`, dan `yudisium_candidate_batches`. Tabel pendukung tidak mengganti kelas inti pada diagram; tabel tersebut membantu aturan akademik, relasi mata kuliah, alur verifikasi, dan pendaftaran bulk.

## Data prototype

Seed mengambil maksimal 10 mahasiswa sumber per program. Workbook memiliki 6 program Sarjana dan 3 peserta Profesi Arsitek, sehingga sampel berisi 63 mahasiswa: 10 per prodi Sarjana dan 3 PPAR. Lima mahasiswa Sarjana dipilih sebagai contoh Eligible untuk demo; detail KOTA/MKU/wajib-pilihan/pilihan pada lima profil merupakan fixture simulasi karena workbook tidak memuat transkrip per mata kuliah. Data lain ditampilkan dengan status perlu verifikasi sesuai kelengkapan sumber. Lihat `docs/PROTOTYPE_DATA_NOTES.md`.

Semua akun demo memakai password awal `password`.

- BP/Admin / Tim ICT: `tim_ict`
- Mahasiswa: username adalah NIM
- Prodi: `prodi_ars`, `prodi_dkv`, `prodi_dp`, `prodi_inf`, `prodi_sif`, `prodi_tsp`, `prodi_ppar`
- Kaprodi: `kaprodi_<kode>`
- Sekprodi: `sekprodi_<kode>`
- Unit Terkait: `admin_keuangan`, `admin_biro_pendidikan`, `admin_umum`
- Fakultas/Dekan: `fakultas_dekan`

Daftar akun lengkap ada di `AKUN-LOGIN-MYUPJ-PROTOTYPE.csv`.

**Unit aktif pada prototype:** Biro Keuangan, Biro Pendidikan, dan Biro Umum. Akun Admin FTD, JCAL, KTI KP, KTI TA, Layanan Pas Foto, SKBP, dan TLC tidak dibuat. Checklist unit tersebut yang tercatat di workbook tetap tersimpan sebagai snapshot historis, tetapi tidak lagi menjadi antrean persetujuan aktif.

## Batasan dan asumsi yang belum dikonfirmasi

- SRS menyatakan integrasi MyUPJ belum dipastikan. Aplikasi menggunakan snapshot/impor data akademik; tidak ada klaim API/SSO atau sinkronisasi langsung.
- Aturan final tiap program dan peminatan harus mengikuti POB Yudisium. Aturan Sarjana pada seed merupakan data demo; aturan Profesi tidak otomatis dinyatakan terpenuhi sebelum dikonfigurasi.
- SRS versi 1.2 masih menyebut Bab 3 (antarmuka eksternal) dan Bab 5 (non-functional requirements) akan dilengkapi. Detail retensi dokumen, kanal notifikasi, autentikasi SSO, dan format integrasi belum ditetapkan.
- Maksimum PDF/JPG 5 MB mengikuti FR4 pada SRS. Jenis dokumen demo awal dapat diubah melalui AturanPersyaratan setelah daftar dokumen resmi tersedia.
- Sistem hanya mendukung data untuk pemantauan dan verifikasi. Sumber data akademik tetap MyUPJ dan validasi final tetap kewenangan petugas/fakultas serta forum pleno.

## Dokumen pengembang

- `docs/SRS_IMPLEMENTATION_MAPPING.md` — matriks SRS, use case, controller, route, class diagram, model, dan tabel.
- `docs/SEQUENCE_FLOW_MAPPING.md` — ringkasan urutan UC-01 sampai UC-09 dan alur alternatif.
- `docs/ERD.md` — ERD relasional terkini dan foreign key.
- `docs/ROLE_MATRIX.md` — hak akses enam kategori aktor SRS.
- `docs/WORKFLOW.md` — status dan workflow aplikasi.
- `docs/TEST_SCENARIOS.md` — skenario pengujian sesuai SRS.
- `docs/INTEGRATION_MYUPJ.md` — batas integrasi MyUPJ.


## Dokumen referensi dan pemetaan

- `docs/references/SRS-Sistem-Monitoring-Verifikasi-Kelayakan-Yudisium-v1.2.docx` adalah SRS yang menjadi dasar implementasi.
- `docs/references/class-diagram-reference.jpeg` adalah class diagram yang diberikan.
- `docs/SRS_IMPLEMENTATION_MAPPING.md` memetakan FR/UC ke route, controller, service, dan view.
- `docs/CLASS_DIAGRAM_MAPPING.md` memetakan 14 kelas diagram ke model, tabel, atribut, dan relasi foreign key.
- `docs/SEQUENCE_FLOW_MAPPING.md` merangkum sequence UC-01 sampai UC-09.

## Batas cakupan yang dipertahankan

Sistem ini hanya pelengkap MyUPJ untuk monitoring, pendaftaran, unggah dokumen, verifikasi Prodi, validasi Unit Terkait, pemantauan, pengecekan akhir, dan rekap. Sistem tidak mengelola perkuliahan/KRS/nilai di MyUPJ dan tidak menerbitkan SK, SKL, ijazah, atau menetapkan keputusan pleno. Bab kebutuhan antarmuka eksternal dan non-fungsional pada SRS masih belum dilengkapi; integrasi API/SSO dan POB final belum diasumsikan tersedia.


## Keamanan sesi dan logout

Halaman dinamis menggunakan header `no-store` agar data privat tidak disimpan sebagai cache browser. Logout mengakhiri guard, menginvalidasi session, dan membuat ulang token CSRF. Saat browser memulihkan halaman dari navigasi Back/Forward, skrip navigasi privat memaksa request ulang sehingga middleware `auth` memeriksa session aktif. Panduan uji ada di `docs/SECURITY_LOGOUT.md`.

## Finalisasi dan pengujian

Gunakan `docs/FINALIZATION_CHECKLIST.md` sebelum demonstrasi. Paket source tidak menyertakan `.env` lokal maupun folder `vendor`; buat `.env` dari `.env.example`, lalu jalankan `composer install`. Backup database sebelum menjalankan seeder pada database yang sudah berisi data penting.
