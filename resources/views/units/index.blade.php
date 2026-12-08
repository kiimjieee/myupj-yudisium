@extends('layouts.app')
@section('title', 'Validasi Unit')
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">UC-06 · UNIT TERKAIT · VALIDASI SESUAI KEWENANGAN</div>
        <h1>{{ $selectedProfile['title'] ?? 'Antrean Validasi Unit Kampus' }}</h1>
        <p class="muted">Setiap unit memeriksa data yang menjadi tanggung jawabnya. Keputusan dan bukti pemeriksaan dicatat atas nama petugas.</p>
    </div>
    <span class="role-scope">{{ auth()->user()->unit?->name ?? 'Unit belum ditentukan' }}</span>
</div>


@if($isBiroEducation && $krsCandidates->isNotEmpty())
<section class="glass-card unit-queue-panel">
    <div class="section-title-row">
        <div><div class="eyebrow">KLARIFIKASI PRA-PENGAJUAN</div><h2>Status KRS historis perlu diperiksa</h2><p>Daftar ini berisi peserta yang ditahan sebelum dapat membuat pengajuan. Cocokkan KRS terbaru pada SIAKAD resmi, lalu catat referensi pemeriksaan.</p></div>
        <span class="table-count">{{ $krsCandidates->count() }} kandidat</span>
    </div>
    <div class="unit-task-list">
        @foreach($krsCandidates as $candidate)
            <article class="unit-task-card">
                <div class="queue-avatar">{{ strtoupper(substr($candidate->student?->name ?? '?', 0, 1)) }}</div>
                <div class="unit-task-main">
                    <div class="unit-task-title"><strong>{{ $candidate->student?->name ?? $candidate->student_name ?? 'Mahasiswa' }}</strong><span class="status-pill status-pending">Perlu klarifikasi KRS</span></div>
                    <div class="unit-task-meta"><span>NIM {{ $candidate->nim }}</span><span>{{ $candidate->student?->program?->name ?? 'Program studi tidak diketahui' }}</span><span>{{ $activePeriod?->name }}</span></div>
                    <small>Status sumber historis: {{ data_get($candidate->student?->legacy_snapshot, 'status_krs.status', 'Tidak tercantum') }}</small>
                    <form method="POST" action="{{ route('units.krs.decision', $candidate) }}" class="form-stack" style="margin-top:12px">
                        @csrf
                        <div class="unit-input-grid">
                            <label class="unit-field">Hasil pemeriksaan KRS <em>*</em>
                                <select name="result" required>
                                    <option value="">Pilih hasil</option>
                                    <option value="clear">Clear — status KRS terbaru sudah sesuai</option>
                                    <option value="issue">Masih bermasalah / belum dapat dikonfirmasi</option>
                                </select>
                            </label>
                            <label class="unit-field">Referensi SIAKAD / dokumen resmi <em>*</em>
                                <input name="reference" maxlength="255" required placeholder="Nomor cetak KRS / ID pemeriksaan">
                            </label>
                        </div>
                        <label class="unit-field">Catatan pemeriksaan <em>*</em>
                            <textarea name="note" rows="2" maxlength="1500" required placeholder="Catat status KRS yang ditemukan dan dasar klarifikasi"></textarea>
                        </label>
                        <button class="button button-primary" type="submit">Simpan klarifikasi KRS</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endif

@if($selectedProfile)
<div class="eligibility-banner info">
    <span>i</span>
    <div>
        <strong>{{ $selectedUnit->name }} · Tanggung jawab pemeriksaan</strong>
        <small>{{ $selectedProfile['responsibility'] }}</small>
    </div>
</div>
@endif

<div class="unit-stat-grid">
    <div class="glass-card unit-stat-card"><span>Menunggu tindakan</span><strong>{{ number_format($pendingCount) }}</strong><small>Pengajuan pada tahap unit</small></div>
    <div class="glass-card unit-stat-card"><span>Sudah disetujui</span><strong>{{ number_format($approvedCount) }}</strong><small>Keputusan unit tersimpan</small></div>
    <div class="glass-card unit-stat-card"><span>Perlu perbaikan</span><strong>{{ number_format($returnedCount) }}</strong><small>Dikembalikan oleh unit</small></div>
</div>

<section class="glass-card unit-queue-panel">
    <div class="section-title-row">
        <div><h2>Mahasiswa menunggu pemeriksaan</h2><p>Buka detail untuk memeriksa data mahasiswa dan checklist khusus unit.</p></div>
        <span class="table-count">{{ $approvals->total() }} antrean</span>
    </div>
    @if($approvals->isEmpty())
        <div class="empty-state"><div class="empty-state-icon">✓</div><strong>Tidak ada tugas yang menunggu.</strong><p>Pengajuan baru akan muncul setelah Dosen PA (jika ada) dan Kaprodi menyelesaikan pemeriksaan.</p></div>
    @else
        <div class="unit-task-list">
            @foreach($approvals as $approval)
                @php
                    $profile = app(\App\Services\UnitReviewProfileService::class)->forCode($approval->unit->code);
                    $student = $approval->application->student;
                @endphp
                <article class="unit-task-card">
                    <div class="queue-avatar">{{ strtoupper(substr($student->name, 0, 1)) }}</div>
                    <div class="unit-task-main">
                        <div class="unit-task-title"><strong>{{ $student->name }}</strong><span class="status-pill status-pending">Menunggu</span></div>
                        <div class="unit-task-meta"><span>NIM {{ $student->nim }}</span><span>{{ $student->program->name }}</span><span>{{ $approval->application->period->name }}</span></div>
                        <p>{{ $profile['title'] }}</p>
                        <small>{{ $profile['responsibility'] }}</small>
                        @if($approval->unit->code === 'BIRO_PENDIDIKAN')
                            <div class="unit-mini-facts"><span>SKS <b>{{ $student->total_sks }}</b></span><span>IPK <b>{{ number_format((float)$student->gpa, 2) }}</b></span><span>Masa studi <b>{{ $student->study_semesters ?? '—' }} semester</b></span></div>
                        @elseif($approval->unit->code === 'KEUANGAN')
                            <div class="unit-data-note">Data tagihan live belum terhubung; pemeriksaan dilakukan pada sistem billing resmi.</div>
                        @endif
                    </div>
                    <a class="button button-primary" href="{{ route('units.show', $approval) }}">Periksa mahasiswa <span>→</span></a>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $approvals->links() }}</div>
    @endif
</section>

@if($recentApprovals->isNotEmpty())
<section class="glass-card unit-history-panel">
    <div class="section-title-row"><div><h2>Keputusan unit terbaru</h2><p>Riwayat pemeriksaan yang sudah disimpan.</p></div></div>
    <div class="unit-history-list">
        @foreach($recentApprovals as $item)
            <div class="unit-history-row">
                <div><strong>{{ $item->application->student->name }}</strong><small>{{ $item->application->student->nim }} · {{ $item->unit->name }} · {{ $item->approver?->name ?? 'Petugas' }}</small></div>
                <span class="status-pill {{ $item->status === 'valid' ? 'status-approved' : 'status-rejected' }}">{{ $item->status === 'valid' ? 'Valid' : 'Belum Valid' }}</span>
            </div>
        @endforeach
    </div>
</section>
@endif
@endsection
