# Pemetaan Implementasi terhadap SRS v1.2 dan Class Diagram

Dokumen ini menyatakan lokasi implementasi kebutuhan dalam source code Laravel.

## 1. Functional Requirements dan Use Case

| SRS | Kebutuhan / use case | Route | Controller / service | Tampilan utama |
|---|---|---|---|---|
| FR1 / UC-01 | Login dan hak akses | `GET/POST /login`, `POST /logout` | `Auth\\LoginController`, `RoleMiddleware`, `EnforcePasswordChange` | `auth/login`, `layouts/app` |
| FR2 / UC-02 | Pendaftaran mandiri dan bulk | `/pengajuan`, `/pengajuan/buat`, `/peserta-eligible`, `/peserta-eligible/buat-draft` | `ApplicationController`, `EligibleCandidateController`, `AcademicEligibilityService` | `applications/*`, `candidates/index` |
| FR3 / UC-03 | Melihat aturan persyaratan | `/persyaratan` | `RequirementController` | `requirements/show` |
| FR4 / UC-04 | Melengkapi dan mengunggah dokumen | `POST /pengajuan/{application}/dokumen` | `ApplicationController`, `ApplicationRequirementService` | `applications/show` |
| FR5 / UC-05 | Melihat status dan catatan validasi | `GET /pengajuan/{application}`, `/notifikasi` | `ApplicationController`, `NotificationController` | `applications/show`, `notifications/index` |
| FR6 / UC-06 | Verifikasi Prodi dan Unit Terkait | `/verifikasi-prodi`, `/validasi-unit` | `ReviewController`, `UnitApprovalController`, `UnitReviewProfileService` | `reviews/index`, `units/*` |
| FR7 / UC-07 | Pemantauan status sesuai scope | `/pemantauan` | `MonitoringController` | `monitoring/index` |
| FR7 / UC-08 | Pengecekan akhir dan rekap | `/pengecekan-akhir`, `/rekap` | `FinalCheckController`, `RecapController` | `final-checks/*`, `recaps/index` |
| FR8 / UC-09 | Perubahan periode dan aturan | `/admin/periode`, `/admin/aturan-persyaratan`, `/admin/master-data` | `AdminController` | `admin/requirements`, `admin/master` |

## 2. Sequence Diagram UC-01 sampai UC-09

| Sequence SRS | Interaksi yang diimplementasikan |
|---|---|
| UC-01 Login | Pengguna → form login → `LoginController` memeriksa username/password di tabel `users` → session autentikasi → dashboard berdasar role. Kredensial tidak cocok mengembalikan pesan gagal. |
| UC-02 Pendaftaran | Mahasiswa atau Kaprodi/Sekprodi membuka pendaftaran → sistem mengecek periode dan eligible → mahasiswa membuat pendaftaran mandiri atau Kaprodi/Sekprodi memilih beberapa mahasiswa eligible untuk daftar bulk → sistem menyimpan calon/pengajuan. |
| UC-03 Lihat Persyaratan | Pengguna membuka menu persyaratan → sistem mengambil `requirement_rules` aktif sesuai program/peminatan → daftar dan ketentuan ditampilkan. |
| UC-04 Lengkapi Persyaratan | Mahasiswa memilih aturan dokumen → mengisi/unggah PDF/JPG → Laravel memeriksa tipe dan ukuran maksimum dari aturan (default 5 MB) → berkas disimpan dengan status menunggu verifikasi. |
| UC-05 Lihat Validasi dan Status | Sistem mengambil fulfillment, dokumen, verification result, dan catatan → menampilkan Terpenuhi/Belum Terpenuhi/Perlu Validasi dan hasil Valid/Belum Valid. Penolakan diarahkan ke perbaikan. |
| UC-06 Verifikasi/validasi | Prodi mengambil antrean berdasarkan program → memeriksa akademik dan dokumen yang menjadi kewenangan Prodi. Setelah valid, unit-unit mengambil antrean masing-masing dan menyimpan keputusan. Penolakan harus menyertakan catatan. Setiap hasil menyimpan actor dan waktu. |
| UC-07 Pemantauan | Mahasiswa hanya melihat pengajuan miliknya sendiri; Kaprodi/Sekprodi mengambil hanya mahasiswa `program_id` sendiri; Fakultas/Dekan dan BP/Admin mengambil lintas program. Filter periode/program/status diterapkan di query. |
| UC-08 Pengecekan akhir dan rekap | Fakultas/Dekan mengambil hanya pendaftaran berstatus `terdaftar`, memeriksa ringkasan dan seluruh hasil validasi, menyimpan `FinalCheck`, lalu membuat file rekap hanya jika hasil akhir Layak. |
| UC-09 Perubahan persyaratan | BP/Admin membuka daftar periode/aturan, membuat/mengubah/menonaktifkan, sistem memvalidasi tanggal dan isian lalu menyimpan serta mencatat perubahan pada AuditLog. |

## 3. Class Diagram ke Model dan Tabel

Pemetaan 14 class pada gambar class diagram:

1. `Pengguna` → `User` → `users`.
2. `Mahasiswa` → `Student` → `students`.
3. `ProgramStudi` → `Program` → `programs`.
4. `AturanPersyaratan` → `RequirementRule` → `requirement_rules`.
5. `PeriodeYudisium` → `YudisiumPeriod` → `yudisium_periods`.
6. `DataAkademik` → `AcademicData` → `academic_data`.
7. `PendaftaranYudisium` → `YudisiumApplication` → `yudisium_applications`.
8. `PemenuhanPersyaratan` → `RequirementFulfillment` → `requirement_fulfillments`.
9. `HasilVerifikasi` → `VerificationResult` → `verification_results`.
10. `DokumenPersyaratan` → `ApplicationDocument` → `application_documents`.
11. `PengecekanAkhir` → `FinalCheck` → `final_checks`.
12. `RekapYudisium` → `YudisiumRecap` → `yudisium_recaps`.
13. `AuditLog` → `AuditLog` → `audit_logs`.
14. `Notifikasi` → `YudisiumNotification` → `yudisium_notifications`.

## 4. Aktor dan role teknis

Enam kategori aktor SRS dipertahankan. `kaprodi` dan `sekprodi` adalah role teknis di bawah aktor Kaprodi/Sekprodi; `admin_unit` adalah akun khusus per Unit Terkait; `admin` ditampilkan sebagai Tim ICT untuk kategori BP/Admin. Dosen PA tidak menjadi aktor login karena tidak disebut dalam SRS v1.2; nama pembimbing pada dataset demo hanya metadata mahasiswa. Kaprodi tidak diberi approval berurutan setelah Prodi.

## 5. Status dan aturan alur

- Kelayakan: `terpenuhi`, `belum_terpenuhi`, `perlu_validasi`.
- Validasi: `valid`, `belum_valid`.
- Dokumen: `pending`, `approved`, `rejected`, `replaced`.
- Pendaftaran: `draft`, `prodi_review`, `unit_review`, `terdaftar`, `needs_revision`, `final_checked`.
- Pengecekan akhir: `layak`, `belum_layak`.

Pendaftaran berubah menjadi `terdaftar` setelah Prodi valid, seluruh unit valid, dan seluruh persyaratan wajib terpenuhi. Fakultas/Dekan kemudian melakukan pengecekan akhir. Rekap dibuat untuk mendukung pleno. Sistem tidak memutuskan hasil pleno dan tidak memproses penerbitan SK/SKL/ijazah karena hal tersebut tidak tercantum sebagai use case di SRS versi ini.

## 6. Batasan sumber

SRS v1.2 menyatakan detail integrasi MyUPJ, aturan final per program, POB Yudisium, daftar dokumen final, kanal notifikasi, dan beberapa kebutuhan non-fungsional belum dikonfirmasi. Karena itu, aplikasi menggunakan snapshot/impor data dan aturan awal yang bisa diubah; belum ada klaim integrasi API/SSO real-time.
