@extends('layouts.app')
@section('title','Data peserta')
@section('content')
<div class="page-heading"><div><div class="eyebrow">TIM ICT</div><h1>Data mahasiswa prototype</h1><p class="muted">Sampel dibatasi maksimal 10 mahasiswa per program studi dari workbook FTD 2025-2. Program Profesi Arsitek berisi 3 peserta karena hanya itu yang tersedia pada sumber.</p></div></div>
<div class="content-grid two-one">
    <div class="panel">
        <div class="panel-head"><div><h2>Peserta terdaftar</h2><p>Cari peserta, tautkan akun Dosen PA, dan perbarui snapshot akademik.</p></div><span class="metric-number">{{ $students->total() }}</span></div>
        <form method="GET" class="search-bar"><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIM"><button type="submit" class="button button-light">Cari</button></form>
        <div class="table-wrap"><table>
            <thead><tr><th>Mahasiswa</th><th>Program</th><th>SKS</th><th>IPK</th><th>Penugasan Dosen PA</th><th>Snapshot MyUPJ/SIAKAD</th></tr></thead>
            <tbody>
            @forelse($students as $student)
                <tr>
                    <td><strong>{{ $student->name }}</strong><small>{{ $student->nim }} · Pembimbing pada Excel: {{ $student->advisor_name ?? '—' }}</small></td>
                    <td>{{ $student->program->code }}</td>
                    <td>{{ $student->total_sks }}</td>
                    <td>{{ number_format((float)$student->gpa,2) }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.students.advisor',$student) }}" class="form-stack">
                            @csrf
                            <label class="sr-only">Pilih akun Dosen PA
                                <select name="advisor_user_id">
                                    <option value="">Belum ditautkan</option>
                                    @foreach($lecturers as $lecturer)
                                        <option value="{{ $lecturer->id }}" {{ (int)$student->advisor_user_id === (int)$lecturer->id ? 'selected' : '' }}>{{ $lecturer->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="submit" class="button button-xs button-light">Simpan Dosen PA</button>
                        </form>
                        <small class="muted">Akun aktif: {{ $student->advisor?->username ?? 'Belum ditautkan' }}</small>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.students.update',$student) }}" class="mini-edit">
                            @csrf
                            <input type="number" name="total_sks" value="{{ $student->total_sks }}" min="0" max="300" title="Total SKS snapshot" required>
                            <input type="number" name="gpa" value="{{ number_format((float)$student->gpa,2,'.','') }}" min="0" max="4" step="0.01" title="IPK snapshot" required>
                            <input type="number" name="study_semesters" value="{{ $student->study_semesters }}" min="1" max="40" placeholder="Semester">
                            <input type="text" name="source_data" value="MyUPJ / SIAKAD" aria-label="Sumber data" required>
                            <input type="text" name="source_reference" placeholder="Referensi ekspor (opsional)" aria-label="Referensi sumber">
                            <button type="submit" class="button button-xs button-primary">Simpan snapshot</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada mahasiswa.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $students->links() }}
    </div>
    <div class="stack-col">
        <div class="panel"><h2>Persiapan peserta eligible</h2><p class="muted">Jangan membuat draft untuk semua mahasiswa. Cocokkan NIM dan pilih hanya peserta yang lolos pemeriksaan akademik.</p><a class="button button-primary" href="{{ route('candidates.index') }}">Buka manajemen peserta eligible →</a></div>
        <div class="panel">
            <h2>Tambah mahasiswa baru</h2>
            <form method="POST" action="{{ route('admin.students.store') }}" class="form-stack">
                @csrf
                <label>NIM<input name="nim" required></label>
                <label>Nama lengkap<input name="name" required></label>
                <label>Program<select name="program_id">@foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->name }}</option>@endforeach</select></label>
                <label>Dosen PA (opsional)<select name="advisor_user_id"><option value="">Belum ditautkan</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}">{{ $lecturer->name }}</option>@endforeach</select></label>
                <label>Total SKS<input type="number" name="total_sks" min="0" max="300" value="0" required></label>
                <label>IPK<input type="number" step="0.01" min="0" max="4" name="gpa" value="0" required></label>
                <label>Tempat/tanggal lahir<input name="birth_info"></label>
                <button type="submit" class="button button-light">Simpan mahasiswa</button>
            </form>
            <small class="muted">Akun mahasiswa dibuat otomatis dengan username NIM dan password awal <code>password</code>.</small>
        </div>
    </div>
</div>
@endsection
