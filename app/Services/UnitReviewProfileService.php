<?php

namespace App\Services;

/** Active validation profiles for the three service units retained in the prototype. */
class UnitReviewProfileService
{
    public function all(): array
    {
        return [
            'KEUANGAN' => [
                'title' => 'Biro Keuangan · Pemeriksaan Tagihan',
                'responsibility' => 'Memastikan seluruh kewajiban keuangan mahasiswa telah diselesaikan berdasarkan sistem billing resmi.',
                'evidence_label' => 'Nomor bukti pelunasan / referensi billing',
                'evidence_hint' => 'Masukkan nomor kuitansi, nomor transaksi, atau ID pengecekan billing.',
                'requires_reference' => true,
                'requires_note_on_legacy_issue' => false,
                'legacy_key' => 'keuangan',
                'document_types' => [],
                'checks' => [
                    ['key' => 'tagihan_pendidikan', 'label' => 'Tagihan pendidikan/semester sudah lunas', 'help' => 'Cari mahasiswa menggunakan NIM pada billing resmi. Periksa seluruh tagihan semester yang masih terbuka.'],
                    ['key' => 'biaya_yudisium', 'label' => 'Biaya administrasi/yudisium sudah diselesaikan atau dinyatakan tidak ada', 'help' => 'Periksa tagihan khusus proses akhir studi dan biaya administrasi yudisium.'],
                    ['key' => 'denda', 'label' => 'Tidak ada denda atau kewajiban finansial tertunggak', 'help' => 'Periksa denda, penggantian aset, dan kewajiban lain yang tercatat pada unit keuangan.'],
                    ['key' => 'saldo_clear', 'label' => 'Status akhir mahasiswa dinyatakan CLEAR', 'help' => 'Pastikan saldo akhir nol atau status lunas diberikan oleh petugas berwenang.'],
                ],
            ],
            'BIRO_PENDIDIKAN' => [
                'title' => 'Biro Pendidikan · Verifikasi Riwayat Studi',
                'responsibility' => 'Memeriksa riwayat studi, transkrip, SKS, IPK, nilai, KRS, KOTA, MKU, mata kuliah wajib/pilihan, masa studi, dan status akademik dari sumber resmi.',
                'evidence_label' => 'Nomor cetak transkrip / referensi pengecekan SIAKAD',
                'evidence_hint' => 'Masukkan nomor transkrip, ID permintaan data, atau referensi verifikasi SIAKAD.',
                'requires_reference' => true,
                'requires_note_on_legacy_issue' => true,
                'legacy_key' => null,
                'document_types' => ['transcript', 'krs', 'academic_record'],
                'checks' => [
                    ['key' => 'identitas_transkrip', 'label' => 'NIM, nama, dan program studi cocok dengan master akademik', 'help' => 'Cocokkan identitas pada SIAKAD/transkrip resmi dengan data pengajuan.'],
                    ['key' => 'riwayat_studi', 'label' => 'Riwayat studi/transkrip resmi sudah diperiksa', 'help' => 'Periksa seluruh mata kuliah, semester, nilai, status lulus, pengulangan, dan total SKS.'],
                    ['key' => 'total_sks', 'label' => 'Total SKS lulus memenuhi ketentuan program', 'help' => 'Bandingkan ringkasan pada aplikasi dengan hasil perhitungan transkrip resmi dan aturan program.'],
                    ['key' => 'ipk_nilai', 'label' => 'IPK dan ketentuan nilai sudah diperiksa', 'help' => 'Cocokkan IPK kumulatif, nilai minimum, mata kuliah tidak lulus, dan aturan nilai program.'],
                    ['key' => 'krs_status', 'label' => 'Status KRS dan mata kuliah wajib/pilihan sudah diperiksa', 'help' => 'Periksa status KRS terbaru, MKU, wajib pilihan, pilihan, serta kecocokan pengambilan dan kelulusan.'],
                    ['key' => 'kota', 'label' => 'KOTA: lima rumpun dan minimal 20 SKS telah diverifikasi', 'help' => 'Periksa kode mata kuliah, pemetaan lima rumpun, total SKS, dan nilai lulus dari katalog/transkrip resmi.'],
                    ['key' => 'data_yudisium', 'label' => 'Masa studi, status tugas akhir, dan data kelulusan sesuai', 'help' => 'Cocokkan masa studi, predikat, dan status akhir akademik dengan sumber resmi.'],
                ],
            ],
            'UMUM' => [
                'title' => 'Biro Umum · Verifikasi Administrasi',
                'responsibility' => 'Memastikan biodata, identitas, dan administrasi umum mahasiswa sesuai arsip dan ketentuan universitas.',
                'evidence_label' => 'Nomor checklist / referensi verifikasi umum',
                'evidence_hint' => 'Masukkan nomor checklist, nomor berkas, atau referensi pemeriksaan.',
                'requires_reference' => true,
                'requires_note_on_legacy_issue' => false,
                'legacy_key' => 'umum',
                'document_types' => ['other'],
                'checks' => [
                    ['key' => 'biodata', 'label' => 'Biodata dan identitas mahasiswa sesuai', 'help' => 'Cocokkan nama, NIM, tempat/tanggal lahir, dan data diri pada dokumen resmi.'],
                    ['key' => 'administrasi_umum', 'label' => 'Seluruh persyaratan administrasi umum lengkap', 'help' => 'Periksa checklist administrasi umum yang berlaku pada periode yudisium.'],
                    ['key' => 'dokumen_umum', 'label' => 'Dokumen pendukung dapat dibaca dan sesuai', 'help' => 'Pastikan file tidak rusak, terbaca, dan merujuk kepada mahasiswa yang benar.'],
                ],
            ],
        ];
    }

    public function forCode(?string $code): array
    {
        return $this->all()[$code ?? ''] ?? [
            'title' => 'Verifikasi Persyaratan Unit',
            'responsibility' => 'Periksa persyaratan sesuai kewenangan unit yang ditugaskan.',
            'evidence_label' => 'Referensi pemeriksaan',
            'evidence_hint' => 'Masukkan nomor atau referensi bukti.',
            'requires_reference' => true,
            'requires_note_on_legacy_issue' => false,
            'legacy_key' => null,
            'document_types' => ['other'],
            'checks' => [['key' => 'unit_verified', 'label' => 'Persyaratan pada unit ini sudah diperiksa', 'help' => 'Gunakan prosedur resmi unit sebagai acuan.']],
        ];
    }
}
