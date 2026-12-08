@extends('layouts.app')
@section('title','Pengajuan Yudisium')
@section('content')
@php
    $currentStep = $currentApplication ? (match($currentApplication->status) {
        'draft' => 3,
        'needs_revision' => 3,
        'prodi_review', 'unit_review' => 4,
        'terdaftar', 'final_checked' => 4,
        default => 2,
    }) : ($eligible ? 2 : 1);
    $ipkValue = data_get($academicSnapshot?->grade_summary, 'ipk', $student->gpa);
    $sksValue = $academicSnapshot?->total_sks ?? $student->total_sks;
@endphp

<div class="student-portal-heading">
    <div>
        <div class="eyebrow">TINGKAT AKHIR · SIM AKADEMIK</div>
        <h1>Pengajuan Yudisium</h1>
        <p class="muted">Periksa kelayakan, lengkapi persyaratan, lalu pantau hasil verifikasi Anda.</p>
    </div>
    <div class="student-portal-user-chip"><span class="student-portal-avatar">{{ collect(explode(' ', trim($student->name)))->filter()->take(2)->map(fn($part) => strtoupper(substr($part,0,1)))->implode('') }}</span><span><strong>{{ $student->name }}</strong><small>{{ $student->nim }} · {{ $student->program?->name }}</small></span></div>
</div>

<div class="student-layout">
    <aside class="glass-card step-card">
        <div class="step-card-head"><div><h2>Langkah Pendaftaran</h2><p>Ikuti tahapan pengajuan Yudisium.</p></div></div>
        <div class="student-steps student-steps-vertical">
            <div class="student-step {{ $currentStep === 1 ? 'is-current' : ($eligible ? 'is-done' : '') }}"><span class="step-number">1</span><span class="step-copy"><strong>Status Eligible Yudisium</strong><small>{{ $eligible ? 'Persyaratan akademik terkonfirmasi.' : 'Periksa persyaratan akademik Anda.' }}</small></span></div>
            <div class="student-step {{ $currentStep === 2 ? 'is-current' : ($currentStep > 2 ? 'is-done' : '') }}"><span class="step-number">2</span><span class="step-copy"><strong>Verifikasi Data Diri</strong><small>Pastikan identitas dan data program studi benar.</small></span></div>
            <div class="student-step {{ $currentStep === 3 ? 'is-current' : ($currentStep > 3 ? 'is-done' : '') }}"><span class="step-number">3</span><span class="step-copy"><strong>Melengkapi Berkas</strong><small>Unggah dokumen sesuai aturan periode.</small></span></div>
            <div class="student-step {{ $currentStep === 4 ? 'is-current' : '' }}"><span class="step-number">4</span><span class="step-copy"><strong>Bukti Terdaftar Yudisium</strong><small>Bukti tersedia setelah pendaftaran terkonfirmasi.</small></span></div>
        </div>
        <div class="step-help"><span>i</span><div><strong>Butuh bantuan?</strong><small>Hubungi Kaprodi/Sekprodi jika data akademik Anda belum sesuai.</small></div></div>
    </aside>

    <div class="student-main-column">
        <section class="glass-card eligibility-card">
            <div class="section-title-row">
                <div><h2>Status Eligible Yudisium</h2><p>{{ $period?->name ?? 'Belum ada periode aktif' }}</p></div>
                <span class="status-pill {{ $eligible ? 'status-approved' : 'status-pending' }}">{{ $eligible ? 'Eligible' : 'Belum Eligible' }}</span>
            </div>

            @if($currentApplication)
                <div class="eligibility-banner info"><span>i</span><div><strong>Pengajuan Anda sudah tersedia.</strong><small>Status saat ini: {{ str_replace('_',' ',ucfirst($currentApplication->status)) }}. Lihat detail untuk memeriksa hasil validasi dan catatan pemeriksa.</small></div></div>
                <a href="{{ route('applications.show', $currentApplication) }}" class="button button-primary">Lihat detail pengajuan <span>→</span></a>
            @elseif($canRegister)
                <div class="eligibility-banner success"><span>✓</span><div><strong>Anda memenuhi status Eligible untuk mendaftar.</strong><small>Periode sedang dibuka. Lanjutkan dengan konfirmasi pendaftaran dan lengkapi berkas yang diminta.</small></div></div>
                <a href="{{ route('applications.create') }}" class="button button-primary">Daftar Yudisium <span>→</span></a>
            @elseif(!$period)
                <div class="eligibility-banner warning"><span>!</span><div><strong>Belum ada periode Yudisium aktif.</strong><small>Silakan periksa kembali saat BP/Admin membuka periode pendaftaran.</small></div></div>
            @elseif($krsHold)
                <div class="eligibility-banner danger"><span>!</span><div><strong>Pendaftaran ditahan untuk verifikasi KRS.</strong><small>Data sumber mencatat status KRS yang perlu diklarifikasi. Biro Pendidikan harus memeriksa status terbaru pada sumber resmi sebelum proses pendaftaran dapat dilanjutkan.</small></div></div>
            @elseif(!$periodOpen)
                <div class="eligibility-banner warning"><span>!</span><div><strong>Periode pendaftaran sedang ditutup.</strong><small>Data Anda tetap dapat dilihat. Pendaftaran dapat dilakukan setelah periode dibuka.</small></div></div>
            @else
                <div class="eligibility-banner warning"><span>!</span><div><strong>Saat ini Anda belum memenuhi atau belum dapat membuktikan seluruh persyaratan akademik.</strong><small>{{ $checks['summary'] ?? 'Periksa daftar persyaratan dan hubungi Prodi bila data perlu diperbarui.' }}</small></div></div>
            @endif

            <div class="student-data-grid student-application-facts">
                <div class="student-data-item"><span>Nama Mahasiswa</span><strong>{{ $student->name }}</strong></div>
                <div class="student-data-item"><span>NIM</span><strong>{{ $student->nim }}</strong></div>
                <div class="student-data-item"><span>Program Studi</span><strong>{{ $student->program?->name ?? 'Belum tersedia' }}</strong></div>
                <div class="student-data-item"><span>Masa Belajar</span><strong>{{ $student->study_semesters ?? 'Belum tersedia' }}{{ $student->study_semesters ? ' Semester' : '' }}</strong></div>
                <div class="student-data-item"><span>SKS Lulus</span><strong>{{ $sksValue ?? 'Belum tersedia' }} SKS</strong></div>
                <div class="student-data-item"><span>IPK Lulus</span><strong>{{ $ipkValue !== null ? number_format((float) $ipkValue, 2) : 'Belum tersedia' }}</strong></div>
                <div class="student-data-item"><span>Peminatan</span><strong>{{ $student->specialization ?: 'Tidak dicatat' }}</strong></div>
                <div class="student-data-item"><span>Sumber Data</span><strong>{{ $academicSnapshot?->source_data ?? 'Master data / perlu sinkronisasi' }}</strong></div>
            </div>

            @if(!empty($checks['items']))
                <div class="application-eligibility-detail">
                    <div class="section-divider"></div>
                    <div class="section-title-row"><div><h2>Rincian Pemeriksaan Akademik</h2><p>Hasil mengikuti aturan program studi dan data akademik yang tersedia.</p></div><a class="text-link" href="{{ route('requirements.show') }}">Lihat aturan →</a></div>
                    <div class="check-list">
                        @foreach($checks['items'] as $item)
                            <div class="check-row"><span class="check-icon {{ $item['status'] === 'passed' ? 'passed' : ($item['status'] === 'failed' ? 'failed' : 'pending') }}">{{ $item['status'] === 'passed' ? '✓' : ($item['status'] === 'failed' ? '×' : '!') }}</span><div><strong>{{ $item['label'] }}</strong><small>{{ $item['detail'] }}</small></div><span class="status-pill {{ $item['status'] === 'passed' ? 'status-approved' : ($item['status'] === 'failed' ? 'status-rejected' : 'status-pending') }}">{{ $item['status'] === 'passed' ? 'Terpenuhi' : ($item['status'] === 'failed' ? 'Belum Terpenuhi' : 'Perlu Validasi') }}</span></div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="glass-card">
            <div class="section-title-row"><div><h2>Riwayat Pengajuan Yudisium</h2><p>Daftar pengajuan yang terhubung dengan akun Anda.</p></div></div>
            @if($applications->isEmpty())
                <div class="empty-state"><div class="empty-state-icon">▤</div><strong>Belum ada pengajuan Yudisium.</strong><p>{{ $canRegister ? 'Anda dapat memulai pendaftaran melalui tombol Daftar Yudisium di atas.' : 'Pengajuan akan muncul di sini setelah Anda terdaftar pada periode Yudisium.' }}</p></div>
            @else
                <div class="application-list">
                    @foreach($applications as $app)
                        @php $labels=['draft'=>'Draft','needs_revision'=>'Perlu Perbaikan','prodi_review'=>'Menunggu Verifikasi Prodi','unit_review'=>'Menunggu Validasi Unit','terdaftar'=>'Terdaftar','final_checked'=>'Sudah Dicek Fakultas']; @endphp
                        <article class="application-list-item"><div class="application-list-main"><span class="application-period-icon"><x-ui-icon name="file-text" size="19" /></span><div><strong>{{ $app->period->name }}</strong><small>{{ $app->period->code }} · Dibuat {{ $app->created_at->format('d M Y') }}</small></div></div><div class="application-list-meta"><span class="status-pill {{ in_array($app->status,['terdaftar','final_checked'])?'status-approved':($app->status==='needs_revision'?'status-rejected':'status-pending') }}">{{ $labels[$app->status] ?? $app->status }}</span><a class="button button-light button-small" href="{{ route('applications.show',$app) }}">Lihat detail →</a></div>@if($app->return_note)<div class="application-list-note"><strong>Catatan:</strong> {{ $app->return_note }}</div>@endif</article>
                    @endforeach
                </div>
                <div class="pagination">{{ $applications->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
