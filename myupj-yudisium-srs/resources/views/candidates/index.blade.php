@extends('layouts.app')
@section('title', 'Manajemen Peserta Eligible')
@section('content')
<div class="page-heading eligible-page-heading">
    <div>
        <div class="eyebrow">PERSIAPAN PENGAJUAN · PROGRAM STUDI</div>
        <h1>Manajemen Peserta Eligible</h1>
        <p class="muted">Cocokkan daftar NIM, periksa kelayakan akademik, lalu siapkan draft agar mahasiswa tinggal melengkapi berkas dan mengirim pengajuan sendiri.</p>
    </div>
    <span class="role-scope">{{ $selectedProgram?->name ?? 'Pilih program studi' }}</span>
</div>

<section class="glass-card candidate-filter-card">
    <div class="section-title-row"><div><h2>Periode dan program studi</h2><p>Pilih kelompok peserta yang akan disiapkan.</p></div><span class="panel-icon"><x-ui-icon name="search" size="18" /></span></div>
    <form method="GET" action="{{ route('candidates.index') }}" class="candidate-filter-form">
        <label>Program studi
            <input value="{{ $selectedProgram?->name }}" readonly>
        </label>
        <label>Periode yudisium
            <select name="period_id" required>
                <option value="">Pilih periode</option>
                @foreach($periods as $period)
                    <option value="{{ $period->id }}" {{ (int)$periodId === (int)$period->id ? 'selected' : '' }}>{{ $period->name }}{{ $period->is_active ? ' · Aktif' : '' }}</option>
                @endforeach
            </select>
        </label>
        <label class="candidate-search-label">Cari mahasiswa
            <input type="search" name="q" value="{{ $q }}" placeholder="Masukkan NIM atau nama">
        </label>
        <button class="button button-primary" type="submit">Tampilkan peserta</button>
    </form>
</section>

@if($selectedProgram && $selectedPeriod)
    @if(!$selectedPeriod->is_active)
        <div class="alert alert-warning"><span class="alert-symbol"><x-ui-icon name="alert" size="15" /></span><div><strong>Periode ini tidak aktif.</strong> Kamu masih dapat melihat atau mengimpor daftar, tetapi draft pengajuan hanya dapat disiapkan saat periode diaktifkan oleh admin.</div></div>
    @endif
    <div class="candidate-stat-grid">
        <div class="candidate-stat"><span>Total mahasiswa prodi</span><strong>{{ $stats['total'] }}</strong><small>Dalam data sistem dan filter pencarian</small></div>
        <div class="candidate-stat candidate-stat-green"><span>Eligible akademik</span><strong>{{ $stats['eligible'] }}</strong><small>Memenuhi seluruh aturan akademik</small></div>
        <div class="candidate-stat candidate-stat-amber"><span>Belum eligible</span><strong>{{ $stats['not_eligible'] }}</strong><small>Perlu perbaikan data atau syarat</small></div>
        <div class="candidate-stat candidate-stat-blue"><span>Belum mengajukan</span><strong>{{ $stats['not_applied'] }}</strong><small>Eligible dan belum punya pengajuan</small></div>
    </div>

    <div class="candidate-work-grid">
        <section class="glass-card candidate-import-card">
            <div class="section-title-row"><div><div class="eyebrow">LANGKAH 1</div><h2>Impor daftar NIM dari Excel</h2><p>Simpan lembar Excel sebagai CSV UTF-8, lalu unggah.</p></div><span class="candidate-step-icon"><x-ui-icon name="upload" size="19" /></span></div>
            <div class="candidate-import-note"><strong>Format file sederhana</strong><span>Kolom wajib: <code>nim</code>. Kolom <code>nama</code> boleh disertakan sebagai pembanding. Simpan Excel sebagai CSV UTF-8.</span></div>
            <a class="text-link" href="{{ route('candidates.template') }}">↓ Unduh template daftar peserta</a>
            <form method="POST" action="{{ route('candidates.import') }}" enctype="multipart/form-data" class="form-stack candidate-upload-form">
                @csrf
                <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
                <label>File daftar mahasiswa (CSV, maksimal 5 MB)
                    <input type="file" name="candidate_file" accept=".csv,.txt,text/csv" required>
                </label>
                <button type="submit" class="button button-light">Periksa dan impor NIM</button>
            </form>
        </section>

        <section class="glass-card candidate-prepare-card">
            <div class="section-title-row"><div><div class="eyebrow">LANGKAH 2</div><h2>Siapkan draft pengajuan</h2><p>Draft hanya dibuat untuk mahasiswa eligible yang dipilih.</p></div><span class="candidate-step-icon"><x-ui-icon name="check-circle" size="19" /></span></div>
            <div class="candidate-prepare-summary">
                <strong>{{ $stats['not_applied'] }} mahasiswa eligible belum memiliki pengajuan.</strong>
                <span>Mahasiswa tetap harus login, mengunggah POB dan sertifikat, lalu menekan tombol Kirim Pengajuan.</span>
            </div>
            <div class="candidate-mini-stats"><span><b>{{ $stats['draft'] }}</b> Draft tersedia</span><span><b>{{ $stats['submitted'] }}</b> Sudah dikirim</span></div>
            <p class="candidate-footnote">Sistem tidak menyetujui pengajuan otomatis dan tidak melewati validasi dosen, kaprodi, atau unit.</p>
            @if(!$selectedPeriod->is_active)<p class="candidate-footnote candidate-inactive-note">Draft belum dapat disiapkan karena periode tidak aktif.</p>@endif
        </section>
    </div>

    <section class="glass-card candidate-list-card">
        <div class="section-title-row candidate-list-heading">
            <div><div class="eyebrow">DAFTAR PESERTA</div><h2>Hasil pemeriksaan mahasiswa</h2><p>Pilih peserta berstatus Eligible yang belum memiliki pengajuan untuk membuat draft.</p></div>
            <span class="table-count">{{ $rows->count() }} mahasiswa</span>
        </div>
        <form method="POST" action="{{ route('candidates.drafts') }}" id="candidate-draft-form">
            @csrf
            <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
            <div class="candidate-table-toolbar">
                <label class="candidate-select-all"><input type="checkbox" id="select-all-eligible"> Pilih semua eligible yang belum mengajukan</label>
                <span class="candidate-selected-count" id="candidate-selected-count" aria-live="polite">0 mahasiswa dipilih</span>
                <button type="submit" class="button button-primary" id="prepare-selected-button" disabled>Siapkan draft terpilih <span>→</span></button>
            </div>
            <div class="table-wrap">
                <table class="candidate-table">
                    <thead><tr><th class="candidate-checkbox-col">Pilih</th><th>Mahasiswa</th><th>Akademik</th><th>Status pengajuan</th><th>Sumber daftar</th></tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        @php
                            $app = $row->application;
                            $statusLabels = ['draft'=>'Draft siap','needs_revision'=>'Perlu perbaikan','prodi_review'=>'Verifikasi Prodi','unit_review'=>'Validasi Unit','terdaftar'=>'Terdaftar','final_checked'=>'Pengecekan akhir layak'];
                            $canSelect = $row->eligible && !$app;
                        @endphp
                        <tr>
                            <td class="candidate-checkbox-col">
                                @if($canSelect)
                                    <input type="checkbox" class="candidate-select" name="student_ids[]" value="{{ $row->student->id }}" aria-label="Pilih {{ $row->student->name }}">
                                @else
                                    <span class="candidate-no-select">{{ $app ? '✓' : '—' }}</span>
                                @endif
                            </td>
                            <td><strong>{{ $row->student->name }}</strong><small>{{ $row->student->nim }} · PA: {{ $row->student->advisor_name ?? 'Belum ditetapkan' }}</small></td>
                            <td>
                                <span class="status-pill {{ $row->eligible ? 'status-approved' : 'status-pending' }}">{{ $row->eligible ? 'Eligible' : 'Belum eligible' }}</span>
                                <small class="candidate-academic-note">{{ $row->check['summary'] }}</small>
                                @if(data_get($row->student->legacy_snapshot, 'status_krs.status'))<small>Status KRS snapshot: {{ data_get($row->student->legacy_snapshot, 'status_krs.status') }}</small>@endif
                                @if(!$row->eligible && count($row->check['items']))
                                    <details class="candidate-reason"><summary>Lihat yang belum terpenuhi</summary><ul>@foreach($row->check['items'] as $item) @if($item['status'] !== 'passed')<li><b>{{ $item['label'] }}:</b> {{ $item['detail'] }}</li>@endif @endforeach</ul></details>
                                @endif
                            </td>
                            <td>
                                @if($app)
                                    <span class="status-pill {{ in_array($app->status,['draft','needs_revision'],true) ? 'status-pending' : 'status-approved' }}">{{ $statusLabels[$app->status] ?? str_replace('_',' ',$app->status) }}</span>
                                    <small>{{ $app->period?->name }}</small>
                                @elseif($row->eligible)
                                    <span class="status-pill status-neutral">Belum mengajukan</span>
                                @else
                                    <span class="muted">Menunggu eligible</span>
                                @endif
                            </td>
                            <td>
                                @if($row->candidate?->batch)
                                    <span class="candidate-source-tag">{{ $row->candidate->batch?->verification_mode === 'official_list' ? 'Daftar resmi' : ($row->candidate->batch?->verification_mode === 'prototype' ? 'Sampel prototype' : 'Impor CSV') }}</span>
                                    <small>{{ $row->candidate->imported_at?->format('d/m/Y H:i') }}</small>
                                @else
                                    <span class="muted">Data sistem</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty-state"><strong>Tidak ada mahasiswa yang cocok.</strong><p>Periksa pilihan program, periode, atau kata pencarian.</p></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="candidate-table-footer"><span>Draft tidak dikirim otomatis. Mahasiswa tetap mengunggah berkas dan mengirim pengajuannya sendiri.</span><span class="candidate-selection-hint">Gunakan satu tombol <strong>Siapkan draft terpilih</strong> di atas daftar.</span></div>
        </form>
    </section>

    @if($importIssues->isNotEmpty())
        <section class="glass-card candidate-history-card">
            <div class="section-title-row"><div><h2>Baris impor yang perlu diperbaiki</h2><p>NIM tidak ditemukan atau ternyata terdaftar pada program studi lain.</p></div><span class="table-count">{{ $importIssues->count() }} baris</span></div>
            <div class="table-wrap"><table><thead><tr><th>NIM dari file</th><th>Nama dari file / database</th><th>Hasil pencocokan</th><th>Penjelasan</th></tr></thead><tbody>
                @foreach($importIssues as $issue)
                    <tr><td><strong>{{ $issue->nim }}</strong></td><td>{{ $issue->student_name ?? $issue->student?->name ?? '—' }}</td><td><span class="status-pill status-rejected">{{ $issue->eligibility_status === 'not_found' ? 'NIM tidak ditemukan' : 'Beda program studi' }}</span></td><td>{{ $issue->eligibility_snapshot['summary'] ?? 'Periksa data pada file sumber.' }}@if($issue->student?->program)<small>Program pada database: {{ $issue->student->program->name }}</small>@endif</td></tr>
                @endforeach
            </tbody></table></div>
        </section>
    @endif

    <section class="glass-card candidate-history-card">
        <div class="section-title-row"><div><h2>Riwayat impor daftar peserta</h2><p>Ringkasan file NIM yang pernah dicocokkan untuk periode ini.</p></div></div>
        @if($batches->isEmpty())
            <div class="empty-state"><strong>Belum ada impor daftar peserta.</strong><p>Kamu tetap bisa memilih mahasiswa eligible yang sudah ada pada database.</p></div>
        @else
            <div class="table-wrap"><table><thead><tr><th>File</th><th>Diupload oleh</th><th>Total NIM</th><th>Eligible</th><th>Belum sesuai</th><th>Tidak ditemukan / beda prodi</th><th>Mode / tanggal</th></tr></thead><tbody>
                @foreach($batches as $batch)
                    <tr><td><strong>{{ $batch->original_filename ?? 'Daftar peserta' }}</strong><small>{{ $batch->program->code }} · {{ $batch->period->code }}</small></td><td>{{ $batch->creator?->name ?? 'Pengguna dihapus' }}</td><td>{{ $batch->total_rows }}</td><td><span class="status-pill status-approved">{{ $batch->eligible_rows }}</span></td><td>{{ $batch->not_eligible_rows }}</td><td>{{ $batch->not_found_rows }} / {{ $batch->wrong_program_rows }}</td><td>{{ $batch->verification_mode === 'official_list' ? 'Daftar resmi' : ($batch->verification_mode === 'historical' ? 'Workbook historis' : ($batch->verification_mode === 'prototype' ? 'Sampel prototype' : 'Pemeriksaan sistem')) }}<small>{{ $batch->created_at->format('d/m/Y H:i') }}</small></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
@else
    <section class="glass-card empty-state"><strong>Periode atau program studi belum tersedia.</strong><p>Buat periode yudisium terlebih dahulu dan pastikan akun kaprodi/sekprodi terhubung ke program studi.</p><a class="button button-light" href="{{ route('dashboard') }}">Kembali ke dashboard</a></section>
@endif

<script>
(() => {
    const selectAll = document.getElementById('select-all-eligible');
    const items = Array.from(document.querySelectorAll('.candidate-select'));
    const buttons = [document.getElementById('prepare-selected-button')].filter(Boolean);
    const selectedCount = document.getElementById('candidate-selected-count');
    const periodActive = @json($selectedPeriod?->is_active ?? false);
    const update = () => {
        const count = items.filter((item) => item.checked).length;
        if (selectedCount) selectedCount.textContent = `${count} mahasiswa dipilih`;
        buttons.forEach((button) => button.disabled = count === 0 || !periodActive);
        if (selectAll) {
            selectAll.checked = items.length > 0 && count === items.length;
            selectAll.indeterminate = count > 0 && count < items.length;
        }
    };
    if (selectAll) selectAll.addEventListener('change', () => {
        items.forEach((item) => item.checked = selectAll.checked);
        update();
    });
    items.forEach((item) => item.addEventListener('change', update));
    update();
})();
</script>
@endsection
