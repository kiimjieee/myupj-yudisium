@extends('gate.layout')
@section('title', 'Daftar Modul')
@section('gate-content')
<style>
    .gate-module-grid-single{grid-template-columns:minmax(190px,220px)!important;}
    @media(max-width:700px){.gate-module-grid-single{grid-template-columns:minmax(0,1fr)!important;max-width:260px}}
</style>
<div class="gate-module-layout gate-module-layout-home">
    <section class="gate-module-column">
        <div class="gate-section-heading">
            <div>
                <h1>Daftar Modul</h1>
                <p>Pilih modul yang ingin Anda gunakan.</p>
            </div>
            <span class="gate-user-chip"><span class="gate-user-dot"></span>{{ $profile['name'] }}</span>
        </div>

        <div class="gate-module-grid gate-module-grid-single">
            <a class="gate-module-card gate-module-card-active" href="{{ route('gate.roles') }}">
                <span class="gate-module-icon gate-icon-academic" aria-hidden="true">
                    <svg viewBox="0 0 72 72" role="img" aria-label="SIM Akademik"><path d="M11 25 36 12l25 13-25 13L11 25Z" fill="#1596c8"/><path d="M20 31v14c9 8 23 8 32 0V31L36 40 20 31Z" fill="#36b6dc"/><path d="M61 27v19" stroke="#1596c8" stroke-width="4" stroke-linecap="round"/><circle cx="61" cy="50" r="4" fill="#f2a11a"/><path d="M8 53c8-6 16-6 24 0M40 53c8-6 16-6 24 0" stroke="#1596c8" stroke-width="4" stroke-linecap="round" fill="none"/></svg>
                </span>
                <strong>SIM Akademik</strong>
                <small>Pengajuan dan monitoring kelayakan Yudisium</small>
                <span class="gate-module-open">Buka Modul <b><x-ui-icon name="arrow-right" size="16" /></b></span>
            </a>
        </div>
    </section>

    <aside class="gate-aside-empty" aria-label="Informasi portal">
        <div class="gate-aside-mark">UPJ</div>
        <h2>Selamat datang di MyUPJ</h2>
        <p>Gunakan akun terdaftar untuk mengakses modul sesuai peran dan kewenangan Anda.</p>
        <div class="gate-aside-account">
            <span class="gate-aside-account-label">Akun yang sedang masuk</span>
            <strong>{{ $profile['name'] }}</strong>
            <small>{{ $profile['role_label'] }} · {{ $profile['context'] }}</small>
        </div>
    </aside>
</div>
@endsection
