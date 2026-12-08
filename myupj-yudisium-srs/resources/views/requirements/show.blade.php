@extends('layouts.app')
@section('title','Lihat Persyaratan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">UC-03 · PERSYARATAN PERIODE BERJALAN</div><h1>Persyaratan Yudisium</h1><p class="muted">Ketentuan berlaku untuk program studi{{ $specialization ? ' dan peminatan ' . $specialization : '' }}.</p></div><span class="status-pill {{ $period && $period->is_active ? 'status-approved' : 'status-pending' }}">{{ $period ? ($period->is_active ? 'Periode dibuka' : 'Periode ditutup') : 'Belum ada periode' }}</span></div>
<section class="glass-card">
    <div class="student-data-grid">
        @if($student)
            <div class="student-data-item"><span>Nama</span><strong>{{ $student->name }}</strong></div>
            <div class="student-data-item"><span>NIM</span><strong>{{ $student->nim }}</strong></div>
        @else
            <div class="student-data-item"><span>Akses</span><strong>Aturan program studi</strong></div>
            <div class="student-data-item"><span>Peminatan</span><strong>Semua peminatan yang dikonfigurasi</strong></div>
        @endif
        <div class="student-data-item"><span>Program Studi</span><strong>{{ $program->name }}</strong></div>
        <div class="student-data-item"><span>Peminatan</span><strong>{{ $specialization ?: 'Semua / belum ditentukan' }}</strong></div>
        <div class="student-data-item"><span>Periode</span><strong>{{ $period?->name ?? 'Belum tersedia' }}</strong></div>
    </div>
</section>
<div class="content-grid two-one">
    <section class="glass-card">
        <div class="section-title-row"><div><h2>Daftar aturan persyaratan</h2><p>Aturan diatur oleh BP/Admin dan dapat berbeda antarprogram studi/peminatan.</p></div><span class="table-count">{{ $rules->count() }} aturan aktif</span></div>
        @if($rules->isEmpty())<div class="empty-state"><strong>Persyaratan belum ditetapkan.</strong><p>Hubungi BP/Admin untuk memastikan aturan periode dan program studi sudah tersedia.</p></div>@else
        <div class="check-list">
        @foreach($rules as $rule)
            @php $isAcademic = $rule->requirement_type === 'academic'; $item = collect($check['items'] ?? [])->first(fn($x)=>str_contains(strtolower($x['label'] ?? ''), strtolower($rule->name))); @endphp
            <div class="check-row"><span class="check-icon {{ $isAcademic ? (($item['status'] ?? '') === 'passed' ? 'passed' : (($item['status'] ?? '') === 'failed' ? 'failed' : 'pending')) : 'pending' }}">{{ $isAcademic ? (($item['status'] ?? '') === 'passed' ? '✓' : (($item['status'] ?? '') === 'failed' ? '!' : '…')) : '▤' }}</span><div><strong>{{ $rule->name }}</strong><small>{{ $rule->condition_text ?: 'Mengikuti ketentuan resmi yang berlaku.' }} · {{ $isAcademic ? 'Akademik' : 'Dokumen/administrasi' }}</small>@if(!$isAcademic)<small>Format: {{ $rule->document_format }} · Maksimal {{ number_format((float)$rule->max_size_mb,1) }} MB per file · Jumlah: {{ max(1,(int)data_get($rule->rule_config,'required_count',1)) }} berkas</small>@endif</div><span class="status-pill {{ $isAcademic ? ((($item['status'] ?? '') === 'passed') ? 'status-approved' : 'status-pending') : 'status-pending' }}">{{ $isAcademic ? ((($item['status'] ?? '') === 'passed') ? 'Terpenuhi' : ((($item['status'] ?? '') === 'failed') ? 'Belum terpenuhi' : 'Perlu validasi')) : 'Perlu dilengkapi' }}</span></div>
        @endforeach
        </div>@endif
    </section>
    <aside class="glass-card"><h2>{{ $student ? 'Ringkasan kelayakan akademik' : 'Informasi aturan program' }}</h2>@if($student)<div class="eligibility-banner {{ ($check['passed'] ?? false) ? 'success' : 'warning' }}"><span>{{ ($check['passed'] ?? false) ? '✓' : '!' }}</span><div><strong>{{ $check['summary'] ?? 'Status belum dapat ditentukan.' }}</strong><small>Status dokumen akan diperiksa setelah diunggah dan dikirim.</small></div></div><div class="info-list"><div><span>Total SKS</span><strong>{{ $student->total_sks }}</strong></div><div><span>IPK</span><strong>{{ $student->gpa !== null ? number_format((float)$student->gpa,2) : 'Belum tersedia' }}</strong></div><div><span>Sumber ringkasan</span><strong>{{ $student->academicData->first()?->source_data ?? 'Belum disinkronkan' }}</strong></div></div>@if($period && $period->is_active)<a class="button button-primary button-full" href="{{ route('applications.create') }}">Mulai pendaftaran →</a>@else<div class="alert alert-info">Pendaftaran hanya dapat dilakukan ketika periode Yudisium dibuka.</div>@endif @else<div class="alert alert-info">Halaman ini menampilkan aturan yang berlaku untuk seluruh calon mahasiswa pada program {{ $program->name }}. Status kelayakan individual hanya dapat dilihat pada akun mahasiswa atau menu pemantauan.</div>@endif</aside>
</div>
@endsection
