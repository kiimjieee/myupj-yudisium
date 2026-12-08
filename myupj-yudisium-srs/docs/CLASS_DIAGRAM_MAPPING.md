# Pemetaan Class Diagram ke Implementasi Laravel

Pemetaan ini memakai nama kelas pada class diagram yang diberikan. Nama tabel menggunakan konvensi Laravel, sedangkan nama bisnis tetap ditampilkan dalam dokumentasi.

| Kelas diagram | Model Laravel | Tabel | Atribut utama yang disimpan |
|---|---|---|---|
| Pengguna | `User` | `users` | `name`, `username`, `password`, `role`, `program_id`, `unit_id` |
| Mahasiswa | `Student` | `students` | `nim`, `name`, `specialization`, `program_id`, `user_id` |
| ProgramStudi | `Program` | `programs` | `code`, `name`, `degree_level` |
| AturanPersyaratan | `RequirementRule` | `requirement_rules` | `name`, `condition_text`, `document_format`, `max_size_mb`, `is_active`, `program_id`, `specialization` |
| PeriodeYudisium | `YudisiumPeriod` | `yudisium_periods` | `code`, `name`, `opens_at`, `closes_at`, `is_active` |
| DataAkademik | `AcademicData` | `academic_data` | `total_sks`, `grade_summary`, `course_summary`, `source_data`, `synced_at`, `student_id`, `period_id` |
| PendaftaranYudisium | `YudisiumApplication` | `yudisium_applications` | `student_id`, `period_id`, `status`, `submitted_at`, `student_note`, `return_note` |
| PemenuhanPersyaratan | `RequirementFulfillment` | `requirement_fulfillments` | `application_id`, `requirement_rule_id`, `document_id`, `eligibility_status`, `note`, `updated_by`, `updated_at_status` |
| HasilVerifikasi | `VerificationResult` | `verification_results` | `application_id`, `fulfillment_id`, `verifier_id`, `unit_id`, `verifier_type`, `result`, `note`, `verified_at` |
| DokumenPersyaratan | `ApplicationDocument` | `application_documents` | `application_id`, `document_type`, `original_name`, `mime_type`, `file_size`, `file_path`, `review_status`, `review_note`, `reviewed_by`, `reviewed_at` |
| PengecekanAkhir | `FinalCheck` | `final_checks` | `application_id`, `checker_id`, `final_status`, `note`, `checked_at` |
| RekapYudisium | `YudisiumRecap` | `yudisium_recaps` | `period_id`, `created_by`, `created_at_report`, `document_format`, `file_path`, `summary` |
| AuditLog | `AuditLog` | `audit_logs` | `actor_id`, `activity`, `target_type`, `target_id`, `occurred_at` |
| Notifikasi | `YudisiumNotification` | `yudisium_notifications` | `user_id`, `application_id`, `message`, `sent_at`, `read_at` |

## Relasi foreign key utama

- `students.user_id` → `users.id`; `students.program_id` → `programs.id`.
- `users.program_id` → `programs.id`; `users.unit_id` → `units.id`.
- `requirement_rules.program_id` → `programs.id` (nullable untuk aturan umum).
- `academic_data.student_id` → `students.id`; `academic_data.period_id` → `yudisium_periods.id`.
- `yudisium_applications.student_id` → `students.id`; `yudisium_applications.period_id` → `yudisium_periods.id`.
- `application_documents.application_id` → `yudisium_applications.id`; `application_documents.reviewed_by` → `users.id`.
- `requirement_fulfillments.application_id` → `yudisium_applications.id`; `requirement_fulfillments.requirement_rule_id` → `requirement_rules.id`; `requirement_fulfillments.document_id` → `application_documents.id`; `requirement_fulfillments.updated_by` → `users.id`.
- `verification_results.application_id` → `yudisium_applications.id`; `verification_results.fulfillment_id` → `requirement_fulfillments.id`; `verification_results.verifier_id` → `users.id`; `verification_results.unit_id` → `units.id`.
- `final_checks.application_id` → `yudisium_applications.id`; `final_checks.checker_id` → `users.id`.
- `yudisium_recaps.period_id` → `yudisium_periods.id`; `yudisium_recaps.created_by` → `users.id`.
- `audit_logs.actor_id` → `users.id`; `yudisium_notifications.user_id` → `users.id`; `yudisium_notifications.application_id` → `yudisium_applications.id`.

## Kelas pendukung implementasi

`AcademicRule`, `Course`, `KotaGroup`, `StudentCourse`, `Unit`, `UnitApproval`, `ApplicationReview`, `ApplicationLog`, `YudisiumCandidate`, dan `YudisiumCandidateBatch` merupakan kelas pendukung. Kelas tersebut memecah aturan akademik, daftar mata kuliah/rumpun, ruang lingkup unit, proses review, log pendaftaran, dan mekanisme pendaftaran massal agar relasi tidak disimpan sebagai satu kolom teks.

## Catatan integrasi sumber akademik

`DataAkademik` menyimpan snapshot/ringkasan dari MyUPJ atau impor file sumber. Aplikasi ini tidak mengubah KRS dan nilai di MyUPJ. Integrasi API/SSO belum diimplementasikan karena SRS menyebut mekanisme, format pertukaran data, serta frekuensi sinkronisasi masih menunggu konfirmasi pengelola MyUPJ.
