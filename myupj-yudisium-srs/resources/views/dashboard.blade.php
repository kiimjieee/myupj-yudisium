@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
@if($user->role === 'mahasiswa')
    @php
        $sourceEligible = $candidate && in_array($candidate->eligibility_status, ['eligible_source', 'eligible'], true);
        $isEligible = ($checks['passed'] ?? false) || $sourceEligible;
        $stepThreeUrl = $application ? route('applications.show', $application) : ($canCreateApplication ? route('applications.create') : route('requirements.show'));
        $stepThreeLabel = $application ? 'Lengkapi / lihat berkas' : 'Mulai pendaftaran';
        $applicationLabels = [
            'draft' => 'Draft pendaftaran',
            'needs_revision' => 'Perlu perbaikan',
            'prodi_review' => 'Menunggu verifikasi Prodi',
            'unit_review' => 'Menunggu validasi Unit Terkait',
            'terdaftar' => 'Terdaftar sebagai calon peserta',
            'final_checked' => 'Selesai pengecekan akhir',
        ];
    @endphp

    <div class="student-page-heading">
        <div>
            <div class="eyebrow">TINGKAT AKHIR · YUDISIUM</div>
            <h1>Pengajuan Yudisium</h1>
            <p class="muted">Selamat datang, {{ $student->name }}. Pantau kelayakan dan lengkapi proses pendaftaran Yudisium dari halaman ini.</p>
        </div>
        @if($activePeriod)<span class="role-scope">Periode: {{ $activePeriod->name }}</span>@endif
    </div>

    <div class="student-layout student-portal-layout">
        <aside class="step-card glass-card" aria-label="Langkah pendaftaran Yudisium">
            <div class="step-card-head">
                <div><h2>Langkah Pendaftaran</h2><p>Empat tahap menuju pendaftaran Yudisium</p></div>
                <span class="step-head-icon" aria-hidden="true"><x-ui-icon name="file-text" size="20" /></span>
            </div>
            <div class="student-steps">
                <div class="student-step is-current">
                    <span class="step-number">1</span>
                    <span class="step-copy"><strong>Status Eligible Yudisium</strong><small>Periksa ringkasan kelayakan akademik.</small></span>
                </div>
                <a class="student-step" href="{{ route('requirements.show') }}">
                    <span class="step-number">2</span>
                    <span class="step-copy"><strong>Verifikasi Data dan Persyaratan</strong><small>Lihat ketentuan sesuai program studi.</small></span>
                </a>
                <a class="student-step {{ $application ? 'is-available' : '' }}" href="{{ $stepThreeUrl }}">
                    <span class="step-number">3</span>
                    <span class="step-copy"><strong>{{ $stepThreeLabel }}</strong><small>Lengkapi data dan unggah dokumen bukti.</small></span>
                </a>
                <a class="student-step" href="{{ route('applications.index') }}">
                    <span class="step-number">4</span>
                    <span class="step-copy"><strong>Bukti dan Status Pendaftaran</strong><small>Lihat riwayat dan hasil validasi.</small></span>
                </a>
            </div>
            <div class="step-help"><strong>Butuh bantuan?</strong><span>Buka halaman bantuan jika ada persyaratan yang belum dipahami.</span><a href="{{ route('help.index') }}">Lihat bantuan →</a></div>
        </aside>

        <section class="glass-card eligibility-card student-eligibility-panel">
            <div class="section-title-row student-eligibility-head">
                <div><div class="eyebrow">STATUS AKADEMIK</div><h2>Status Eligible Yudisium</h2><p>Informasi di bawah merupakan ringkasan data akademik dari MyUPJ atau sumber impor yang tercatat.</p></div>
                <span class="status-pill large-pill {{ $isEligible ? 'status-approved' : 'status-pending' }}">{{ $isEligible ? 'Eligible' : 'Belum Eligible' }}</span>
            </div>

            @if($application)
                <div class="eligibility-banner {{ $application->status === 'needs_revision' ? 'warning' : ($application->status === 'terdaftar' || $application->status === 'final_checked' ? 'success' : 'info') }}">
                    <span>{{ $application->status === 'needs_revision' ? '!' : 'i' }}</span>
                    <div><strong>{{ $applicationLabels[$application->status] ?? ucfirst(str_replace('_', ' ', $application->status)) }}</strong><small>{{ $application->return_note ?: 'Lihat detail untuk memeriksa status setiap persyaratan, dokumen, dan catatan verifikator.' }}</small></div>
                </div>
            @elseif($isEligible)
                <div class="eligibility-banner success"><span>✓</span><div><strong>Persyaratan akademik yang tersedia telah memenuhi ketentuan.</strong><small>{{ $activePeriod && $activePeriod->isOpenForRegistration() ? 'Anda dapat memulai pendaftaran Yudisium.' : 'Menunggu periode Yudisium dibuka oleh BP/Admin sebelum pendaftaran dapat dilakukan.' }}</small></div></div>
            @else
                <div class="eligibility-banner warning"><span>!</span><div><strong>{{ $checks['summary'] ?? 'Kelayakan belum dapat ditentukan.' }}</strong><small>Periksa persyaratan di bawah. Status Perlu Validasi berarti data sumber atau aturan program belum tersedia dan perlu dikonfirmasi.</small></div></div>
            @endif

            <div class="student-profile-grid">
                <div class="student-profile-item"><span>Nama Mahasiswa</span><strong>{{ $student->name }}</strong></div>
                <div class="student-profile-item"><span>NIM</span><strong>{{ $student->nim }}</strong></div>
                <div class="student-profile-item"><span>Program Studi</span><strong>{{ $student->program->name }}</strong></div>
                <div class="student-profile-item"><span>Peminatan</span><strong>{{ $student->specialization ?: 'Tidak dicatat' }}</strong></div>
                <div class="student-profile-item"><span>Masa Studi</span><strong>{{ $student->study_semesters ? $student->study_semesters.' Semester' : 'Belum tersedia' }}</strong></div>
                <div class="student-profile-item"><span>SKS Lulus</span><strong>{{ $academicSnapshot?->total_sks ?? $student->total_sks }} SKS</strong></div>
                <div class="student-profile-item"><span>IPK Lulus</span><strong>{{ data_get($academicSnapshot?->grade_summary, 'ipk', $student->gpa) !== null ? number_format((float) data_get($academicSnapshot?->grade_summary, 'ipk', $student->gpa), 2) : 'Belum tersedia' }}</strong></div>
                <div class="student-profile-item"><span>Sumber Data</span><strong>{{ $academicSnapshot?->source_data ?? 'Workbook / master awal' }}</strong></div>
            </div>

            <div class="eligibility-check-section">
                <div class="section-title-row"><div><h3>Rincian pemeriksaan kelayakan</h3><p>Status setiap persyaratan ditampilkan secara terpisah.</p></div><a class="text-link" href="{{ route('requirements.show') }}">Lihat semua aturan →</a></div>
                @if(!empty($checks['items']))
                    <div class="check-list">
                        @foreach($checks['items'] as $item)
                            @php
                                $itemState = $item['status'] ?? 'pending';
                                $itemClass = $itemState === 'passed' ? 'passed' : ($itemState === 'failed' ? 'failed' : 'pending');
                                $itemLabel = $itemState === 'passed' ? 'Terpenuhi' : ($itemState === 'failed' ? 'Belum Terpenuhi' : 'Perlu Validasi');
                            @endphp
                            <div class="check-row">
                                <span class="check-icon {{ $itemClass }}">{{ $itemState === 'passed' ? '✓' : ($itemState === 'failed' ? '!' : '…') }}</span>
                                <div><strong>{{ $item['label'] ?? 'Persyaratan' }}</strong><small>{{ $item['detail'] ?? 'Belum ada keterangan.' }}</small></div>
                                <span class="status-pill {{ $itemState === 'passed' ? 'status-approved' : ($itemState === 'failed' ? 'status-rejected' : 'status-pending') }}">{{ $itemLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-note">Rincian kelayakan belum tersedia. Pastikan aturan akademik program studi sudah dikonfigurasi.</div>
                @endif
            </div>

            <div class="student-primary-actions">
                @if($application)
                    <a class="button button-primary" href="{{ route('applications.show', $application) }}">Lihat detail pendaftaran <span aria-hidden="true"><x-ui-icon name="arrow-right" size="16" /></span></a>
                    <a class="button button-light" href="{{ route('applications.index') }}">Riwayat pendaftaran</a>
                @elseif($canCreateApplication)
                    <a class="button button-primary" href="{{ route('applications.create') }}">Daftar Yudisium <span aria-hidden="true"><x-ui-icon name="arrow-right" size="16" /></span></a>
                @elseif($isEligible)
                    <span class="action-note">Anda Eligible. Pendaftaran akan tersedia ketika periode dibuka.</span>
                @else
                    <a class="button button-light" href="{{ route('requirements.show') }}">Periksa persyaratan</a>
                @endif
            </div>

            @if($sourceEligible)
                <div class="prototype-data-note"><strong>Catatan data prototype</strong><span>Status Eligible ini menggunakan konfirmasi sumber yang disiapkan untuk simulasi. Data akademik resmi tetap perlu disinkronkan atau diverifikasi sesuai proses SRS.</span></div>
            @endif
        </section>
    </div>
@else
    @php
        $roleTitles = [
            'dosen_pa' => 'Dashboard Dosen Pembimbing Akademik',
            'kaprodi' => 'Dashboard Kaprodi',
            'sekprodi' => 'Dashboard Sekprodi',
            'admin_unit' => 'Dashboard Unit Terkait',
            'fakultas' => 'Dashboard Fakultas / Dekan',
            'admin' => 'Dashboard BP / Tim ICT',
        ];
        $quickActions = [];
        if (in_array($user->role, ['kaprodi', 'sekprodi'], true)) {
            $quickActions[] = ['label' => 'Peserta Eligible', 'desc' => 'Pilih mahasiswa eligible dan daftarkan secara bulk.', 'url' => route('candidates.index'), 'icon' => 'users'];
            $quickActions[] = ['label' => 'Persyaratan', 'desc' => 'Lihat aturan yang berlaku untuk program studi.', 'url' => route('requirements.show'), 'icon' => 'list-checks'];
            $quickActions[] = ['label' => 'Pemantauan Status', 'desc' => 'Pantau kelengkapan peserta pada prodi Anda.', 'url' => route('monitoring.index'), 'icon' => 'chart'];
        }
        if ($user->role === 'dosen_pa') {
            $quickActions[] = ['label' => 'Verifikasi Mahasiswa Bimbingan', 'desc' => 'Periksa pengajuan mahasiswa yang terhubung sebagai bimbingan Anda.', 'url' => route('reviews.dosen_pa.index'), 'icon' => 'clipboard-check'];
        }
        if ($user->role === 'kaprodi') {
            $quickActions[] = ['label' => 'Verifikasi Akademik', 'desc' => 'Periksa pengajuan mahasiswa pada program studi Anda.', 'url' => route('reviews.kaprodi.index'), 'icon' => 'clipboard-check'];
        }
        if ($user->role === 'admin_unit') {
            $quickActions[] = ['label' => 'Validasi Unit', 'desc' => 'Periksa persyaratan sesuai kewenangan unit Anda.', 'url' => route('units.index'), 'icon' => 'building'];
        }
        if (in_array($user->role, ['fakultas', 'admin'], true)) {
            $quickActions[] = ['label' => 'Pemantauan Status', 'desc' => 'Pantau status peserta lintas program studi.', 'url' => route('monitoring.index'), 'icon' => 'chart'];
            $quickActions[] = ['label' => 'Pengecekan Akhir', 'desc' => 'Catat hasil pengecekan akhir calon peserta.', 'url' => route('final-checks.index'), 'icon' => 'clipboard-check'];
            $quickActions[] = ['label' => 'Rekap Yudisium', 'desc' => 'Buat rekap peserta yang siap dibawa ke pleno.', 'url' => route('recaps.index'), 'icon' => 'file-text'];
        }
        if ($user->role === 'admin') {
            $quickActions[] = ['label' => 'Periode & Aturan', 'desc' => 'Atur periode dan persyaratan per program studi.', 'url' => route('admin.requirements'), 'icon' => 'settings'];
            $quickActions[] = ['label' => 'Data dan Pengguna', 'desc' => 'Kelola data mahasiswa serta akun pengguna.', 'url' => route('admin.students'), 'icon' => 'user'];
        }
    @endphp

    <div class="page-heading staff-page-heading">
        <div><div class="eyebrow">SISTEM MONITORING YUDISIUM</div><h1>{{ $roleTitles[$user->role] ?? 'Dashboard' }}</h1><p class="muted">Ringkasan pekerjaan dan akses cepat sesuai peran serta lingkup kewenangan Anda.</p></div>
        @if($activePeriod)<span class="role-scope">Periode aktif: {{ $activePeriod->name }}</span>@endif
    </div>

    <div class="stats-grid staff-stats-grid">
        <div class="stat-card"><span>Mahasiswa dalam cakupan</span><strong>{{ $stats['mahasiswa'] }}</strong><small>Data sesuai hak akses akun</small></div>
        <div class="stat-card"><span>Total pendaftaran</span><strong>{{ $stats['pendaftaran'] }}</strong><small>Periode dan cakupan yang dapat dilihat</small></div>
        <div class="stat-card"><span>Menunggu tindakan</span><strong>{{ $stats['menunggu'] }}</strong><small>Perlu ditindaklanjuti oleh peran Anda</small></div>
        <div class="stat-card"><span>Terdaftar</span><strong>{{ $stats['terdaftar'] }}</strong><small>Persyaratan telah tervalidasi</small></div>
    </div>

    <div class="staff-dashboard-grid">
        <section class="glass-card staff-activity-card">
            <div class="section-title-row"><div><h2>Aktivitas pendaftaran terbaru</h2><p>Daftar mahasiswa sesuai lingkup akses Anda.</p></div>@if($user->role !== 'dosen_pa')<a href="{{ route('monitoring.index') }}" class="text-link">Lihat semua →</a>@else<a href="{{ route('reviews.dosen_pa.index') }}" class="text-link">Buka antrean →</a>@endif</div>
            @if($recent->isEmpty())
                <div class="empty-state"><span class="empty-state-icon"><x-ui-icon name="check-circle" size="22" /></span><strong>Belum ada pendaftaran.</strong><p>Pendaftaran akan muncul setelah mahasiswa atau Kaprodi/Sekprodi mendaftarkan peserta.</p></div>
            @else
                <div class="table-wrap"><table><thead><tr><th>Mahasiswa</th><th>Program Studi</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @foreach($recent as $item)
                    @php $label = ['draft' => 'Draft', 'needs_revision' => 'Perlu Perbaikan', 'dosen_pa_review' => 'Verifikasi Dosen PA', 'kaprodi_review' => 'Persetujuan Kaprodi', 'unit_review' => 'Validasi Unit/Biro', 'terdaftar' => 'Terdaftar', 'final_checked' => 'Pengecekan Akhir']; @endphp
                    <tr><td><strong>{{ $item->student->name }}</strong><small>{{ $item->student->nim }}</small></td><td>{{ $item->student->program->name }}</td><td>{{ $item->period->name }}</td><td><span class="status-pill {{ in_array($item->status, ['terdaftar','final_checked'], true) ? 'status-approved' : ($item->status === 'needs_revision' ? 'status-rejected' : 'status-pending') }}">{{ $label[$item->status] ?? $item->status }}</span></td><td><a class="button button-light button-small" href="{{ route('applications.show', $item) }}">Detail</a></td></tr>
                @endforeach
                </tbody></table></div>
            @endif
        </section>

        <aside class="glass-card staff-quick-actions">
            <div class="section-title-row"><div><h2>Akses cepat</h2><p>Modul yang dapat Anda gunakan.</p></div><span class="panel-icon"><x-ui-icon name="arrow-up-right" size="18" /></span></div>
            @if(count($quickActions))
                <div class="quick-actions">
                    @foreach($quickActions as $action)
                        <a class="quick-action" href="{{ $action['url'] }}"><span class="quick-action-icon" aria-hidden="true"><x-ui-icon :name="$action['icon']" size="19" /></span><span><strong>{{ $action['label'] }}</strong><small>{{ $action['desc'] }}</small></span><span class="quick-action-arrow" aria-hidden="true"><x-ui-icon name="arrow-right" size="16" /></span></a>
                    @endforeach
                </div>
            @else
                <div class="empty-note">Tidak ada tindakan khusus yang tersedia pada peran ini. Gunakan menu navigasi untuk membuka modul yang diizinkan.</div>
            @endif
        </aside>
    </div>
@endif
@endsection
