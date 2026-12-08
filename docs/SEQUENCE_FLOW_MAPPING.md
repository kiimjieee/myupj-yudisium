# Ringkasan Sequence Flow UC-01–UC-09

Dokumen sequence ini adalah ringkasan implementasi pesan pada sequence diagram SRS (aktor → antarmuka → sistem/controller → database/model). Diagram gambar SRS tetap menjadi referensi utama.

## UC-01 Login System

```mermaid
sequenceDiagram
    actor User as Pengguna
    participant UI as Antarmuka Web
    participant C as LoginController
    participant DB as Database
    User->>UI: Buka halaman login
    UI-->>User: Tampilkan form
    User->>UI: Kirim username dan password
    UI->>C: POST /login
    C->>DB: Cari User berdasarkan username
    DB-->>C: Data akun dan hash password
    C->>C: Validasi kredensial dan role
    alt Kredensial valid
        C-->>UI: Session + dashboard sesuai role
        UI-->>User: Tampilkan dashboard
    else Kredensial salah
        C-->>UI: Pesan kesalahan
        UI-->>User: Minta coba lagi
    end
```

## UC-02 Pendaftaran Peserta Yudisium

```mermaid
sequenceDiagram
    actor A as Mahasiswa / Kaprodi / Sekprodi
    participant UI as Antarmuka Web
    participant C as ApplicationController / EligibleCandidateController
    participant S as EligibilityService
    participant DB as Database
    A->>UI: Buka menu pendaftaran
    UI->>C: Minta periode dan status kandidat
    C->>DB: Ambil periode aktif dan data mahasiswa
    DB-->>C: Periode dan kandidat
    C->>S: Periksa status eligible
    S-->>C: Hasil pemeriksaan
    alt Periode dibuka dan eligible
        C-->>UI: Tampilkan pendaftaran/draft
        A->>UI: Konfirmasi daftar (mandiri/bulk)
        UI->>C: Simpan pendaftaran
        C->>DB: Simpan calon/pengajuan
        DB-->>C: ID pendaftaran
        C-->>UI: Bukti/ringkasan pendaftaran
    else Tidak eligible/periode tertutup
        C-->>UI: Alasan penolakan dan syarat kurang
    end
```

## UC-03 Lihat Persyaratan

```mermaid
sequenceDiagram
    actor A as Mahasiswa / Kaprodi / Sekprodi
    participant UI as Antarmuka Web
    participant C as RequirementController
    participant DB as Database
    A->>UI: Pilih Lihat Persyaratan
    UI->>C: GET /persyaratan
    C->>DB: Ambil AturanPersyaratan aktif sesuai prodi/peminatan
    DB-->>C: Daftar aturan dan ketentuan
    alt Aturan tersedia
        C-->>UI: Daftar persyaratan
        UI-->>A: Tampilkan aturan
    else Belum tersedia
        C-->>UI: Pesan persyaratan belum tersedia
    end
```

## UC-04 Lengkapi Persyaratan

```mermaid
sequenceDiagram
    actor M as Mahasiswa
    participant UI as Antarmuka Web
    participant C as ApplicationController
    participant S as ApplicationRequirementService
    participant DB as Database
    M->>UI: Pilih aturan dan file
    UI->>C: POST unggah dokumen
    C->>C: Validasi wajib, format PDF/JPG, ukuran
    alt File tidak sesuai
        C-->>UI: Pesan kesalahan
    else File valid
        C->>DB: Simpan file metadata dan status dokumen
        C->>S: Tandai pemenuhan Perlu Validasi
        S->>DB: Simpan RequirementFulfillment
        DB-->>S: Berhasil
        C-->>UI: Status Menunggu Verifikasi
    end
```

## UC-05 Lihat Validasi dan Status

```mermaid
sequenceDiagram
    actor A as Mahasiswa / Kaprodi / Sekprodi
    participant UI as Antarmuka Web
    participant C as ApplicationController / NotificationController
    participant DB as Database
    A->>UI: Buka detail pendaftaran/status
    UI->>C: Ambil pengajuan dan status
    C->>DB: Ambil pemenuhan, dokumen, hasil verifikasi, catatan
    DB-->>C: Status dan riwayat
    C-->>UI: Status Terpenuhi/Belum Terpenuhi/Perlu Validasi
    UI-->>A: Tampilkan Valid/Belum Valid dan catatan
    opt Ada status Belum Valid
        UI-->>A: Arahkan perbaikan dan unggah ulang
    end
```

## UC-06 Verifikasi dan Validasi Persyaratan

```mermaid
sequenceDiagram
    actor V as Prodi / Unit Terkait
    participant UI as Antarmuka Web
    participant C as ReviewController / UnitApprovalController
    participant S as RequirementService + ActivityService
    participant DB as Database
    V->>UI: Buka antrean sesuai scope
    UI->>C: Minta daftar Menunggu Verifikasi
    C->>DB: Ambil pengajuan dan dokumen sesuai program/unit
    DB-->>C: Data mahasiswa, aturan, dokumen
    C-->>UI: Tampilkan detail yang berwenang diperiksa
    V->>UI: Pilih Valid atau Belum Valid + catatan
    UI->>C: Kirim keputusan
    C->>C: Validasi keputusan dan catatan
    alt Valid
        C->>DB: Simpan hasil Valid, pelaku, waktu
        C->>S: Perbarui status pemenuhan, audit, notifikasi
        S->>DB: Simpan pemenuhan/audit/notifikasi
    else Belum Valid
        C->>C: Wajib ada catatan
        C->>DB: Simpan Belum Valid dan catatan
        C->>S: Audit dan notifikasi mahasiswa
        S->>DB: Simpan audit/notifikasi
    end
    C-->>UI: Konfirmasi hasil tersimpan
```

## UC-07 Pemantauan Status Mahasiswa

```mermaid
sequenceDiagram
    actor A as Mahasiswa/Kaprodi/Sekprodi/Fakultas/BP-Admin
    participant UI as Antarmuka Web
    participant C as MonitoringController
    participant DB as Database
    A->>UI: Buka Pemantauan Status
    UI->>C: Minta daftar dengan filter periode/prodi/status
    C->>C: Tentukan scope dari role pengguna (Mahasiswa: milik sendiri)
    C->>DB: Ambil pendaftaran yang boleh dilihat
    DB-->>C: Data dan status
    C-->>UI: Tampilkan daftar dan ringkasan
    A->>UI: Ubah filter
    UI->>C: Minta data terfilter
    C->>DB: Ambil ulang data
    DB-->>C: Hasil filter
    C-->>UI: Tampilkan data terfilter
```

## UC-08 Pengecekan Akhir dan Rekap

```mermaid
sequenceDiagram
    actor F as Fakultas/Dekan atau BP/Admin
    participant UI as Antarmuka Web
    participant C as FinalCheckController / RecapController
    participant DB as Database
    F->>UI: Buka antrean pengecekan akhir
    UI->>C: Minta pendaftaran Terdaftar
    C->>DB: Ambil semua hasil Prodi, Unit dan pemenuhan
    DB-->>C: Ringkasan pendaftaran
    C-->>UI: Tampilkan peserta yang siap dicek
    F->>UI: Simpan Layak/Belum Layak dan catatan
    UI->>C: POST pengecekan akhir
    C->>DB: Simpan PengecekanAkhir dan status
    alt Layak
        F->>UI: Minta pembuatan rekap
        UI->>C: POST rekap periode
        C->>DB: Ambil final_checked dan Layak
        C->>DB: Simpan RekapYudisium
        C-->>UI: File rekap tersedia
    else Belum Layak
        C-->>UI: Simpan catatan dan kembalikan untuk perbaikan
    end
```

## UC-09 Perubahan Persyaratan

```mermaid
sequenceDiagram
    actor A as BP/Admin
    participant UI as Antarmuka Web
    participant C as AdminController
    participant DB as Database
    participant Log as AuditLog
    A->>UI: Buka Periode / Aturan Persyaratan
    UI->>C: Minta data saat ini
    C->>DB: Ambil periode dan aturan per program/peminatan
    DB-->>C: Data konfigurasi
    C-->>UI: Tampilkan form
    A->>UI: Tambah/ubah/nonaktifkan periode atau aturan
    UI->>C: Kirim data perubahan
    C->>C: Validasi tanggal, field wajib, format
    alt Data valid
        C->>DB: Simpan perubahan
        C->>Log: Catat siapa, apa, kapan
        Log-->>C: Audit tersimpan
        C-->>UI: Konfirmasi berhasil
    else Data tidak valid
        C-->>UI: Tampilkan pesan kesalahan
    end
```
