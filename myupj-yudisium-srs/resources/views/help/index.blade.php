@extends('layouts.app')
@section('title', 'Bantuan dan Panduan Pengguna')
@section('content')
<div class="page-heading">
    <div><div class="eyebrow">PANDUAN PENGGUNA · SRS</div><h1>Bantuan Sistem Yudisium</h1><p class="muted">Panduan singkat sesuai peran, tahapan, dan status pada Sistem Monitoring dan Verifikasi Kelayakan Yudisium.</p></div>
</div>
<div class="content-grid two-one">
    <div class="stack-col">
        <section class="glass-card">
            <h2>Alur umum sistem</h2>
            <div class="timeline">
                <div class="timeline-item"><strong>1. BP/Admin membuka periode dan mengatur persyaratan</strong><small>Aturan dapat dibedakan berdasarkan program studi dan peminatan.</small></div>
                <div class="timeline-item"><strong>2. Mahasiswa daftar mandiri atau Kaprodi/Sekprodi mendaftarkan secara bulk</strong><small>Pendaftaran hanya tersedia saat periode dibuka dan status mahasiswa Eligible.</small></div>
                <div class="timeline-item"><strong>3. Mahasiswa melengkapi persyaratan dan unggah dokumen</strong><small>Format awal PDF/JPG, maksimum 5 MB atau sesuai aturan aktif.</small></div>
                <div class="timeline-item"><strong>4. Dosen PA memeriksa mahasiswa bimbingan</strong><small>Jika disetujui, pengajuan diteruskan kepada Kaprodi.</small></div>
                <div class="timeline-item"><strong>5. Kaprodi memberikan persetujuan</strong><small>Periksa data akademik dan dokumen kewenangan Kaprodi. Setelah disetujui, pengajuan langsung masuk ke validasi Unit/Biro Pendidikan.</small></div>
                <div class="timeline-item"><strong>6. Unit/Biro melakukan validasi</strong><small>Keuangan, Umum, dan Biro Pendidikan memeriksa sesuai kewenangan masing-masing.</small></div>
                <div class="timeline-item"><strong>7. Fakultas/Dekan melakukan pengecekan akhir</strong><small>Peserta berstatus Terdaftar diperiksa untuk ditetapkan Layak atau Belum Layak.</small></div>
                <div class="timeline-item"><strong>8. Sistem menghasilkan rekap peserta</strong><small>Rekap Layak digunakan sebagai bahan pendukung forum pleno Yudisium.</small></div>
            </div>
        </section>
        <section class="glass-card">
            <h2>Arti status</h2>
            <div class="check-list">
                <div class="check-row"><strong>Terpenuhi</strong><small>Persyaratan sudah dipenuhi berdasarkan data/dokumen dan aturan yang tersedia.</small></div>
                <div class="check-row"><strong>Belum Terpenuhi</strong><small>Persyaratan belum terpenuhi atau dokumen belum tersedia/tidak sesuai.</small></div>
                <div class="check-row"><strong>Perlu Validasi</strong><small>Data/dokumen menunggu pemeriksaan Dosen PA, persetujuan Kaprodi, atau validasi Unit/Biro sesuai tahapnya.</small></div>
                <div class="check-row"><strong>Valid / Belum Valid</strong><small>Hasil keputusan pemeriksa untuk persyaratan yang menjadi kewenangannya.</small></div>
                <div class="check-row"><strong>Terdaftar</strong><small>Persyaratan wajib telah terpenuhi, pemeriksaan Dosen PA dan persetujuan Kaprodi selesai, serta seluruh Unit/Biro telah menyatakan Valid.</small></div>
            </div>
        </section>
    </div>
    <aside class="stack-col">
        <section class="glass-card">
            <h2>Panduan berdasarkan peran</h2>
            @switch($user->role)
                @case('mahasiswa')
                    <p><strong>Mahasiswa</strong></p><ol><li>Buka Lihat Persyaratan.</li><li>Mulai pendaftaran ketika periode dibuka dan Anda Eligible.</li><li>Lengkapi data dan unggah dokumen wajib.</li><li>Kirim pendaftaran dan pantau status serta catatan.</li><li>Jika Belum Valid, perbaiki lalu unggah ulang.</li></ol>
                    @break
                @case('sekprodi')
                    <p><strong>Sekprodi</strong></p><ol><li>Pilih periode dan program studi sendiri.</li><li>Lihat daftar mahasiswa Eligible.</li><li>Pilih satu atau beberapa mahasiswa untuk pendaftaran bulk.</li><li>Pantau kelengkapan dan status mahasiswa program studi.</li></ol>
                    @break
                @case('dosen_pa')
                    <p><strong>Dosen PA</strong></p><ol><li>Buka antrean mahasiswa bimbingan.</li><li>Periksa kesiapan mahasiswa dan penyelesaian tugas akhir.</li><li>Setujui agar pengajuan diteruskan kepada Kaprodi, atau kembalikan dengan catatan.</li></ol>
                    @break
                @case('kaprodi')
                    <p><strong>Kaprodi</strong></p><ol><li>Buka antrean persetujuan Kaprodi.</li><li>Periksa data akademik dan dokumen yang menjadi kewenangan Kaprodi.</li><li>Setujui agar pengajuan langsung diteruskan ke validasi Unit/Biro (Keuangan, Umum, dan Biro Pendidikan), atau kembalikan dengan catatan.</li><li>Pantau status pengajuan mahasiswa di program studi sendiri.</li></ol>
                    @break
                @case('admin_unit')
                    <p><strong>Unit Terkait · {{ $user->unit?->name }}</strong></p><ol><li>Buka antrean unit.</li><li>Pilih pengajuan dan periksa item sesuai jobdesk unit.</li><li>Masukkan referensi bukti pemeriksaan jika diwajibkan.</li><li>Simpan Valid atau Belum Valid. Hasil Belum Valid wajib disertai catatan.</li></ol>
                    @break
                @case('fakultas')
                    <p><strong>Fakultas/Dekan</strong></p><ol><li>Pantau seluruh program studi.</li><li>Buka peserta yang telah Terdaftar.</li><li>Lakukan pengecekan akhir dan simpan Layak/Belum Layak.</li><li>Buat rekap peserta Layak untuk bahan pleno.</li></ol>
                    @break
                @default
                    <p><strong>BP/Admin · Tim ICT</strong></p><ol><li>Atur periode pendaftaran.</li><li>Kelola aturan persyaratan per program/peminatan.</li><li>Kelola akun dan master data pendukung.</li><li>Pantau proses dan bantu pengecekan sesuai kewenangan.</li></ol>
            @endswitch
        </section>
        <section class="glass-card">
            <h2>Batas sistem</h2>
            <p class="muted">Aplikasi ini melengkapi MyUPJ, bukan menggantikannya. Pengelolaan KRS dan nilai tetap dilakukan pada sistem akademik sumber. Data yang tampil di aplikasi merupakan ringkasan/snapshot. Keputusan akhir Yudisium tetap berada pada forum pleno.</p>
            <p class="muted">Jika aturan program, daftar dokumen, atau data sumber belum tersedia, hubungi BP/Admin atau Kaprodi. Jangan menganggap data yang belum tersedia sebagai persyaratan yang telah terpenuhi.</p>
        </section>
    </aside>
</div>
@endsection
