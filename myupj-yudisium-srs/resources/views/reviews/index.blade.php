@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">{{ $eyebrow }}</div>
        <h1>{{ $title }}</h1>
        <p class="muted">{{ $description }}</p>
    </div>
    <span class="role-scope">{{ auth()->user()->program?->name ?? (auth()->user()->role === 'dosen_pa' ? 'Mahasiswa bimbingan' : 'BP/Admin · lintas program') }}</span>
</div>
<section class="glass-card">
    <div class="section-title-row">
        <div>
            <h2>Antrean {{ auth()->user()->role === 'dosen_pa' ? 'Dosen PA' : 'persetujuan Kaprodi' }}</h2>
            <p>{{ auth()->user()->role === 'dosen_pa' ? 'Pengajuan mahasiswa bimbingan yang menunggu pemeriksaan awal.' : 'Pengajuan yang sudah diperiksa Dosen PA dan menunggu persetujuan Kaprodi.' }}</p>
        </div>
        <span class="table-count">{{ $applications->total() }} antrean</span>
    </div>
    @if($applications->isEmpty())
        <div class="empty-state"><strong>Tidak ada pengajuan yang menunggu.</strong><p>Pengajuan akan tampil sesuai urutan pemeriksaan dan kewenangan akun.</p></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Mahasiswa</th><th>Program Studi</th><th>Periode</th><th>Dikirim</th><th>SKS</th><th>IPK</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach($applications as $app)
                <tr>
                    <td><strong>{{ $app->student->name }}</strong><small>{{ $app->student->nim }}</small></td>
                    <td>{{ $app->student->program->name }}</td>
                    <td>{{ $app->period->name }}</td>
                    <td>{{ $app->submitted_at?->format('d-m-Y H:i') ?? '—' }}</td>
                    <td>{{ $app->student->total_sks }}</td>
                    <td>{{ $app->student->gpa !== null ? number_format((float) $app->student->gpa, 2) : '—' }}</td>
                    <td><a class="button button-primary button-small" href="{{ route('applications.show', $app) }}">Periksa</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="pagination">{{ $applications->links() }}</div>
    @endif
</section>
@endsection
