# ERD — Implementasi Class Diagram Sistem Monitoring dan Verifikasi Kelayakan Yudisium

```mermaid
erDiagram
    PROGRAMS ||--o{ USERS : scopes
    PROGRAMS ||--o{ STUDENTS : contains
    PROGRAMS ||--o| ACADEMIC_RULES : configures
    PROGRAMS ||--o{ REQUIREMENT_RULES : defines
    UNITS ||--o{ USERS : assigns
    USERS ||--o| STUDENTS : account_of
    STUDENTS ||--o{ ACADEMIC_DATA : snapshots
    YUDISIUM_PERIODS o|--o{ ACADEMIC_DATA : period_snapshot
    YUDISIUM_PERIODS ||--o{ YUDISIUM_APPLICATIONS : receives
    STUDENTS ||--o{ YUDISIUM_APPLICATIONS : registers
    YUDISIUM_APPLICATIONS ||--o{ REQUIREMENT_FULFILLMENTS : has
    REQUIREMENT_RULES ||--o{ REQUIREMENT_FULFILLMENTS : applied_rule
    APPLICATION_DOCUMENTS o|--o{ REQUIREMENT_FULFILLMENTS : fulfills
    YUDISIUM_APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : stores
    YUDISIUM_APPLICATIONS ||--o{ VERIFICATION_RESULTS : records
    REQUIREMENT_FULFILLMENTS o|--o{ VERIFICATION_RESULTS : verified_item
    USERS ||--o{ VERIFICATION_RESULTS : verifies
    UNITS o|--o{ VERIFICATION_RESULTS : unit_verifier
    YUDISIUM_APPLICATIONS ||--o{ UNIT_APPROVALS : routed
    UNITS ||--o{ UNIT_APPROVALS : validates
    USERS o|--o{ UNIT_APPROVALS : decides
    YUDISIUM_APPLICATIONS ||--o| FINAL_CHECKS : checked
    USERS ||--o{ FINAL_CHECKS : checks
    YUDISIUM_PERIODS ||--o{ YUDISIUM_RECAPS : summarized
    USERS ||--o{ YUDISIUM_RECAPS : creates
    USERS o|--o{ AUDIT_LOGS : acts
    USERS ||--o{ YUDISIUM_NOTIFICATIONS : receives
    YUDISIUM_APPLICATIONS o|--o{ YUDISIUM_NOTIFICATIONS : concerns
```

## Pemetaan class diagram

| Kelas UML | Model Laravel | Tabel | Relasi inti |
|---|---|---|---|
| Pengguna | `User` | `users` | `program_id`, `unit_id`; memiliki notifikasi, hasil verifikasi, pengecekan akhir. |
| Mahasiswa | `Student` | `students` | FK `user_id`, `program_id`; memiliki data akademik, pengajuan, kandidat, riwayat mata kuliah. |
| ProgramStudi | `Program` | `programs` | Memiliki mahasiswa, akun petugas prodi, AcademicRule, dan RequirementRule. |
| AturanPersyaratan | `RequirementRule` | `requirement_rules` | Dapat spesifik program/peminatan; memiliki banyak fulfillment. |
| PeriodeYudisium | `YudisiumPeriod` | `yudisium_periods` | Memiliki pendaftaran, kandidat, snapshot akademik, dan rekap. |
| DataAkademik | `AcademicData` | `academic_data` | FK mahasiswa dan periode opsional; snapshot dari sumber MyUPJ. |
| PendaftaranYudisium | `YudisiumApplication` | `yudisium_applications` | FK mahasiswa/periode; memiliki dokumen, pemenuhan, verifikasi, pemeriksaan akhir. |
| PemenuhanPersyaratan | `RequirementFulfillment` | `requirement_fulfillments` | FK pendaftaran, aturan, dokumen opsional, updater. |
| HasilVerifikasi | `VerificationResult` | `verification_results` | FK pendaftaran, fulfillment opsional, verifier, unit opsional. |
| DokumenPersyaratan | `ApplicationDocument` | `application_documents` | FK pendaftaran dan reviewer; format/ukuran/waktu/status. |
| PengecekanAkhir | `FinalCheck` | `final_checks` | Satu hasil per pendaftaran, FK pemeriksa Fakultas/Dekan. |
| RekapYudisium | `YudisiumRecap` | `yudisium_recaps` | FK periode dan pembuat. |
| AuditLog | `AuditLog` | `audit_logs` | FK pelaku opsional, target polymorphic sederhana (`target_type`, `target_id`). |
| Notifikasi | `YudisiumNotification` | `yudisium_notifications` | FK pengguna dan pendaftaran opsional. |

## Tabel pendukung implementasi

`academic_rules` menyimpan parameter evaluasi kelayakan akademik; `courses`, `kota_groups`, dan `student_courses` memetakan katalog/riwayat mata kuliah yang diambil dari sumber MyUPJ; `application_reviews` menyimpan keputusan tahap Prodi; `unit_approvals` mengalokasikan tugas UC-06 ke Unit Terkait; `application_logs` menyimpan riwayat spesifik pendaftaran; `yudisium_candidates` dan `yudisium_candidate_batches` menangani daftar eligible serta pendaftaran bulk UC-02.

## Constraint utama

- `users.username`, `students.nim`, dan `programs.code` unik.
- Satu mahasiswa maksimal satu pendaftaran pada satu periode (`student_id + period_id`).
- Satu pendaftaran maksimal satu fulfillment untuk setiap aturan (`application_id + requirement_rule_id`).
- Satu pendaftaran maksimal satu hasil pemeriksaan akhir.
- Satu pendaftaran maksimal satu assignment per unit (`application_id + unit_id`).
- Penghapusan FK menggunakan cascade/null/restrict sesuai siklus hidup dan kebutuhan audit.
