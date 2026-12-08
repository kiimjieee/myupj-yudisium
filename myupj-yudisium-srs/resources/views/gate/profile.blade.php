@extends('gate.layout')
@section('title', 'Halaman Profil')
@section('gate-content')
<div class="gate-profile-page">
    <a class="gate-back-link" href="{{ route('gate.menu') }}">← Kembali ke daftar modul</a>
    <section class="gate-profile-card">
        <div class="gate-profile-avatar">{{ collect(explode(' ', trim($profile['name'])))->filter()->take(2)->map(fn($part) => strtoupper(substr($part,0,1)))->implode('') ?: 'UP' }}</div>
        <div class="gate-profile-main">
            <span class="gate-role-kicker">HALAMAN PROFIL</span>
            <h1>{{ $profile['name'] }}</h1>
            <p>{{ $profile['role_label'] }}</p>
            @if($profile['student'])
                <div class="gate-profile-facts"><div><small>NIM</small><strong>{{ $profile['student']->nim }}</strong></div><div><small>Program Studi</small><strong>{{ $profile['student']->program?->name ?? 'Belum ditentukan' }}</strong></div><div><small>Dosen Pembimbing Akademik (PA)</small><strong>{{ $profile['advisor_name'] ?? 'Belum ditetapkan' }}</strong></div><div><small>Username</small><strong>{{ $profile['username'] }}</strong></div></div>
            @else
                <div class="gate-profile-facts"><div><small>Username</small><strong>{{ $profile['username'] }}</strong></div><div><small>Lingkup akses</small><strong>{{ $profile['context'] }}</strong></div></div>
            @endif
            <div class="gate-profile-actions"><a class="gate-primary-action" href="{{ route('gate.roles') }}">Buka SIM Akademik →</a><a class="gate-secondary-action" href="{{ route('password.change') }}">Ubah Password</a></div>
        </div>
    </section>
</div>
@endsection
