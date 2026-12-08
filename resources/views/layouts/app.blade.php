<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#164f96">
    <title>@yield('title', 'Dashboard') | Sistem Monitoring dan Verifikasi Kelayakan Yudisium</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/campus-background.css') }}?v=20261201-1">
    <link rel="stylesheet" href="{{ asset('css/pagination-fix.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/application-detail-fix.css') }}?v=20261126-2">
    <link rel="stylesheet" href="{{ asset('css/ui-polish.css') }}?v=20261130-1">
</head>
<body class="app-body">
@php
    $currentUser = auth()->user();
    $role = $currentUser->role;
    $profileStudent = $role === 'mahasiswa' ? $currentUser->student()->with('program')->first() : null;
    $roleLabels = [
        'mahasiswa' => 'Mahasiswa',
        'dosen_pa' => 'Dosen Pembimbing Akademik',
        'kaprodi' => 'Kaprodi',
        'sekprodi' => 'Sekprodi',
        'admin_unit' => 'Unit Terkait',
        'fakultas' => 'Fakultas / Dekan',
        'admin' => 'BP / Admin · Tim ICT',
    ];
    $roleLabel = $role === 'admin_unit'
        ? ('Admin '.($currentUser->unit?->name ?? 'Unit Terkait'))
        : ($roleLabels[$role] ?? ucfirst(str_replace('_',' ',$role)));
    $initials = collect(explode(' ', trim($profileStudent?->name ?? $currentUser->name)))->filter()->take(2)->map(fn($part) => strtoupper(substr($part,0,1)))->implode('');
    $menuActive = fn ($pattern) => request()->routeIs($pattern) ? 'active' : '';
@endphp
<div class="app-shell">
    <header class="upj-header">
        <div class="upj-header-inner">
            <a class="upj-identity" href="{{ route('gate.menu') }}">
                <span class="upj-logo-img"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo UPJ"></span>
                <span class="identity-copy"><small>SIM AKADEMIK</small><strong>Universitas Pembangunan Jaya</strong><em>Sistem Monitoring dan Verifikasi Kelayakan Yudisium</em></span>
            </a>

            <div class="header-account-area">
                <a class="header-icon-link" href="{{ route('notifications.index') }}" aria-label="Notifikasi" title="Notifikasi"><x-ui-icon name="bell" size="19" />
                    @php($unreadCount = $currentUser->notifications()->whereNull('read_at')->count())
                    @if($unreadCount > 0)<span class="header-notification-count">{{ $unreadCount }}</span>@endif
                </a>
                <a class="header-icon-link" href="{{ route('gate.menu') }}" aria-label="Daftar modul" title="Daftar modul"><x-ui-icon name="grid" size="19" /></a>
                <details class="portal-profile-menu">
                    <summary class="portal-profile-trigger">
                        <span class="portal-profile-avatar">{{ $initials ?: 'UP' }}</span>
                        <span class="portal-profile-trigger-copy"><strong>{{ $profileStudent?->name ?? $currentUser->name }}</strong><small>{{ $roleLabel }}</small></span>
                        <span class="portal-profile-chevron" aria-hidden="true"><x-ui-icon name="chevron-down" size="16" /></span>
                    </summary>
                    <div class="portal-profile-dropdown">
                        <div class="portal-profile-identity">
                            <span class="portal-profile-avatar portal-profile-avatar-large">{{ $initials ?: 'UP' }}</span>
                            <div class="portal-profile-identity-copy">
                                <strong>{{ $profileStudent?->name ?? $currentUser->name }}</strong>
                                <small>{{ $roleLabel }}</small>
                                @if($profileStudent)
                                    <small class="portal-profile-id">{{ $profileStudent->nim }} · {{ $profileStudent->program?->name ?? 'Program Studi' }}</small>
                                @elseif($currentUser->program)
                                    <small class="portal-profile-id">{{ $currentUser->program->name }}</small>
                                @elseif($currentUser->unit)
                                    <small class="portal-profile-id">{{ $currentUser->unit->name }}</small>
                                @endif
                                <a href="{{ route('gate.profile') }}">Lihat Profil →</a>
                            </div>
                        </div>
                        <div class="portal-profile-section-label">MENU SIM AKADEMIK</div>
                        <div class="portal-profile-links">
                            @if($role === 'mahasiswa')
                                <a href="{{ route('applications.index') }}"><span class="menu-icon"><x-ui-icon name="file-text" /></span>Pengajuan Yudisium</a>
                                <a href="{{ route('requirements.show') }}"><span class="menu-icon"><x-ui-icon name="list-checks" /></span>Lihat Persyaratan</a>
                                <a href="{{ route('monitoring.index') }}"><span class="menu-icon"><x-ui-icon name="chart" /></span>Status & Validasi</a>
                            @elseif(in_array($role,['kaprodi','sekprodi'],true))
                                <a href="{{ route('candidates.index') }}"><span class="menu-icon"><x-ui-icon name="users" /></span>Peserta Eligible / Bulk</a>
                                @if($role === 'kaprodi')<a href="{{ route('reviews.kaprodi.index') }}"><span class="menu-icon"><x-ui-icon name="clipboard-check" /></span>Verifikasi Akademik</a>@endif
                                <a href="{{ route('monitoring.index') }}"><span class="menu-icon"><x-ui-icon name="chart" /></span>Pemantauan Prodi</a>
                            @elseif($role === 'dosen_pa')
                                <a href="{{ route('reviews.dosen_pa.index') }}"><span class="menu-icon"><x-ui-icon name="clipboard-check" /></span>Verifikasi Mahasiswa Bimbingan</a>
                            @elseif($role === 'admin_unit')
                                <a href="{{ route('units.index') }}"><span class="menu-icon"><x-ui-icon name="building" /></span>Validasi Unit</a>
                            @elseif($role === 'fakultas')
                                <a href="{{ route('monitoring.index') }}"><span class="menu-icon"><x-ui-icon name="chart" /></span>Pemantauan Status</a>
                                <a href="{{ route('final-checks.index') }}"><span class="menu-icon"><x-ui-icon name="check-circle" /></span>Pengecekan Akhir</a>
                                <a href="{{ route('recaps.index') }}"><span class="menu-icon"><x-ui-icon name="file-text" /></span>Rekap Yudisium</a>
                            @elseif($role === 'admin')
                                <a href="{{ route('admin.students') }}"><span class="menu-icon"><x-ui-icon name="users" /></span>Data Mahasiswa</a>
                                <a href="{{ route('admin.users') }}"><span class="menu-icon"><x-ui-icon name="user" /></span>Pengguna</a>
                                <a href="{{ route('admin.master') }}"><span class="menu-icon"><x-ui-icon name="settings" /></span>Master Akademik</a>
                                <a href="{{ route('admin.requirements') }}"><span class="menu-icon"><x-ui-icon name="calendar" /></span>Periode & Aturan</a>
                                <a href="{{ route('monitoring.index') }}"><span class="menu-icon"><x-ui-icon name="chart" /></span>Pemantauan Status</a>
                            @endif
                            <a href="{{ route('notifications.index') }}"><span class="menu-icon"><x-ui-icon name="bell" /></span>Notifikasi</a>
                            <a href="{{ route('help.index') }}"><span class="menu-icon"><x-ui-icon name="help" /></span>Bantuan</a>
                        </div>
                        <div class="portal-profile-footer">
                            <a href="{{ route('gate.roles') }}"><x-ui-icon name="users" size="16" /> <span>Ganti Role / Peran</span></a>
                            <a href="{{ route('gate.menu') }}"><x-ui-icon name="grid" size="16" /> <span>Daftar Modul</span></a>
                            <a href="{{ route('password.change') }}"><x-ui-icon name="shield-check" size="16" /> <span>Keamanan Akun</span></a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-ui-icon name="logout" size="16" /> <span>Keluar</span></button></form>
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <nav class="main-nav" aria-label="Navigasi utama"><div class="main-nav-inner">
        <a class="nav-link {{ $menuActive('dashboard') }}" href="{{ route('dashboard') }}"><span class="nav-icon"><x-ui-icon name="house" size="17" /></span>Beranda</a>
        @if($role === 'mahasiswa')
            <a class="nav-link {{ $menuActive('applications.*') }}" href="{{ route('applications.index') }}"><span class="nav-icon"><x-ui-icon name="file-text" size="17" /></span>Pengajuan Yudisium</a>
            <a class="nav-link {{ $menuActive('requirements.*') }}" href="{{ route('requirements.show') }}"><span class="nav-icon"><x-ui-icon name="list-checks" size="17" /></span>Lihat Persyaratan</a>
            <a class="nav-link {{ $menuActive('monitoring.index') }}" href="{{ route('monitoring.index') }}"><span class="nav-icon"><x-ui-icon name="chart" size="17" /></span>Pantau Status</a>
        @endif
        @if(in_array($role,['kaprodi','sekprodi'],true))
            <a class="nav-link {{ $menuActive('candidates.*') }}" href="{{ route('candidates.index') }}"><span class="nav-icon"><x-ui-icon name="users" size="17" /></span>Peserta Eligible / Bulk</a>
            @if($role === 'kaprodi')<a class="nav-link {{ $menuActive('reviews.*') }}" href="{{ route('reviews.kaprodi.index') }}"><span class="nav-icon"><x-ui-icon name="clipboard-check" size="17" /></span>Verifikasi Akademik</a>@endif
            <a class="nav-link {{ $menuActive('requirements.show') }}" href="{{ route('requirements.show') }}"><span class="nav-icon"><x-ui-icon name="list-checks" size="17" /></span>Lihat Persyaratan</a>
            <a class="nav-link {{ $menuActive('monitoring.index') }}" href="{{ route('monitoring.index') }}"><span class="nav-icon"><x-ui-icon name="chart" size="17" /></span>Pemantauan</a>
        @endif
        @if($role === 'dosen_pa')
            <a class="nav-link {{ $menuActive('reviews.*') }}" href="{{ route('reviews.dosen_pa.index') }}"><span class="nav-icon"><x-ui-icon name="clipboard-check" size="17" /></span>Verifikasi Mahasiswa Bimbingan</a>
        @endif
        @if($role === 'admin_unit')
            <a class="nav-link {{ $menuActive('units.*') }}" href="{{ route('units.index') }}"><span class="nav-icon"><x-ui-icon name="building" size="17" /></span>Validasi Unit</a>
        @endif
        @if($role === 'fakultas')
            <a class="nav-link {{ $menuActive('monitoring.index') }}" href="{{ route('monitoring.index') }}"><span class="nav-icon"><x-ui-icon name="chart" size="17" /></span>Pemantauan Status</a>
            <a class="nav-link {{ $menuActive('final-checks.*') }}" href="{{ route('final-checks.index') }}"><span class="nav-icon"><x-ui-icon name="clipboard-check" size="17" /></span>Pengecekan Akhir</a>
            <a class="nav-link {{ $menuActive('recaps.*') }}" href="{{ route('recaps.index') }}"><span class="nav-icon"><x-ui-icon name="file-text" size="17" /></span>Rekap Yudisium</a>
        @endif
        @if($role === 'admin')
            <a class="nav-link {{ $menuActive('admin.students') }}" href="{{ route('admin.students') }}"><span class="nav-icon"><x-ui-icon name="users" size="17" /></span>Data Mahasiswa</a>
            <a class="nav-link {{ $menuActive('admin.users') }}" href="{{ route('admin.users') }}"><span class="nav-icon"><x-ui-icon name="user" size="17" /></span>Pengguna</a>
            <a class="nav-link {{ $menuActive('admin.master') }}" href="{{ route('admin.master') }}"><span class="nav-icon"><x-ui-icon name="settings" size="17" /></span>Master Akademik</a>
            <a class="nav-link {{ $menuActive('admin.requirements') }}" href="{{ route('admin.requirements') }}"><span class="nav-icon"><x-ui-icon name="list-checks" size="17" /></span>Periode & Aturan</a>
        @endif
        <a class="nav-link {{ $menuActive('help.*') }}" href="{{ route('help.index') }}"><span class="nav-icon"><x-ui-icon name="help" size="17" /></span>Bantuan</a>
    </div></nav>

    <main class="main-area"><div class="page-content">
        <div class="breadcrumb"><a href="{{ route('gate.menu') }}">MyUPJ</a><i>/</i><strong>@yield('title','Dashboard')</strong></div>
        @if(session('success'))<div class="alert alert-success"><span class="alert-symbol"><x-ui-icon name="check" size="15" /></span><div>{{ session('success') }}</div></div>@endif
        @if(session('warning'))<div class="alert alert-warning"><span class="alert-symbol"><x-ui-icon name="alert" size="15" /></span><div>{{ session('warning') }}</div></div>@endif
        @if(session('error'))<div class="alert alert-error"><span class="alert-symbol"><x-ui-icon name="alert" size="15" /></span><div>{{ session('error') }}</div></div>@endif
        @if($errors->any())<div class="alert alert-error"><span class="alert-symbol"><x-ui-icon name="alert" size="15" /></span><div><strong>Periksa kembali data yang dimasukkan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
        @yield('content')
    </div><footer class="footer"><span>Sistem Monitoring dan Verifikasi Kelayakan Yudisium · UPJ</span><span>Pelengkap MyUPJ · bukan pengganti sistem akademik</span></footer></main>
</div>
    <script src="{{ asset('js/private-navigation.js') }}?v=20261126-1" defer></script>
</body>
</html>
