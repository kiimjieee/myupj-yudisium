@extends('layouts.app')
@section('title','Akun pengguna')
@section('content')
<div class="page-heading"><div><div class="eyebrow">TIM ICT</div><h1>Manajemen Pengguna</h1><p class="muted">Kelola akun dosen PA, Kaprodi/Sekprodi, Unit Terkait, Fakultas/Dekan, dan petugas sistem.</p></div></div>
<div class="content-grid two-one">
    <div class="panel">
        <h2>Daftar akun aktif</h2>
        <div class="table-wrap"><table><thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Lingkup</th></tr></thead><tbody>
        @forelse($users as $user)
            @php
                $labels = ['admin'=>'Tim ICT','dosen_pa'=>'Dosen PA','kaprodi'=>'Kaprodi','sekprodi'=>'Sekprodi','admin_unit'=>'Admin Unit','fakultas'=>'Fakultas/Dekan','mahasiswa'=>'Mahasiswa'];
                $roleText = $user->roleAssignments->map(function($assignment) use ($labels) {
                    $label = $labels[$assignment->role] ?? ucfirst(str_replace('_',' ',$assignment->role));
                    if ($assignment->role === 'admin_unit' && $assignment->unit) $label .= ' · '.$assignment->unit->name;
                    if (in_array($assignment->role, ['kaprodi','sekprodi'], true) && $assignment->program) $label .= ' · '.$assignment->program->name;
                    return $label;
                })->unique()->implode(' / ');
                $scopeText = $user->roleAssignments->map(fn($a) => $a->program?->name ?? $a->unit?->name)->filter()->unique()->implode(' / ');
                if ($user->roleAssignments->contains('role', 'dosen_pa')) $scopeText = trim($scopeText.' · '.$user->advised_students_count.' mahasiswa bimbingan', ' ·');
                if ($scopeText === '') $scopeText = 'Sistem / lintas program';
            @endphp
            <tr>
                <td><strong>{{ $user->name }}</strong></td>
                <td><code>{{ $user->username }}</code></td>
                <td>{{ $roleText ?: ($labels[$user->role] ?? $user->role) }}</td>
                <td>{{ $scopeText }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada akun aktif.</td></tr>
        @endforelse
        </tbody></table></div>
        {{ $users->links() }}
    </div>
    <div class="panel">
        <h2>Tambah akun petugas</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="form-stack">
            @csrf
            <label>Nama lengkap<input name="name" required></label>
            <label>Username<input name="username" required></label>
            <label>Peran<select name="role" required>
                <option value="dosen_pa">Dosen Pembimbing Akademik</option>
                <option value="kaprodi">Kaprodi</option>
                <option value="sekprodi">Sekprodi</option>
                <option value="admin_unit">Unit Terkait</option>
                <option value="fakultas">Fakultas / Dekan</option>
            </select></label>
            <label>Program studi (untuk Kaprodi/Sekprodi)<select name="program_id"><option value="">Pilih prodi bila diperlukan</option>@foreach($programs as $program)<option value="{{ $program->id }}">{{ $program->code }} — {{ $program->name }}</option>@endforeach</select></label>
            <label>Unit (untuk admin unit)<select name="unit_id"><option value="">Pilih unit bila diperlukan</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></label>
            <button type="submit" class="button button-primary">Buat akun petugas</button>
        </form>
        <div class="alert alert-info">Password awal akun baru adalah <code>password</code> dan wajib diganti saat login pertama. Akun Dosen PA perlu ditautkan ke mahasiswa melalui data Dosen PA pada master mahasiswa.</div>
    </div>
</div>
@endsection
