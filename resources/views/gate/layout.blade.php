<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07549c">
    <title>@yield('title', 'Portal MyUPJ') · Universitas Pembangunan Jaya</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/profile-home-update.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/ui-polish.css') }}?v=20261130-1">
    <link rel="stylesheet" href="{{ asset('css/ui-polish.css') }}?v=20261130-1">
<link rel="stylesheet" href="{{ asset('css/myupj-appearance-tune.css') }}?v=20261130-4">
</head>
<body class="gate-body">
    <main class="gate-stage">
        <header class="gate-header">
            <a class="gate-brand" href="{{ route('gate.menu') }}" aria-label="Portal MyUPJ">
                <span class="gate-logo-wrap"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo Universitas Pembangunan Jaya"></span>
                <span class="gate-brand-copy"><small>MyUPJ</small><strong>UNIVERSITAS PEMBANGUNAN JAYA</strong><em>Sistem Informasi Akademik</em></span>
            </a>
            <div class="gate-header-actions">
                <a href="{{ route('gate.profile') }}" class="gate-head-button"><span class="gate-button-icon" aria-hidden="true"><x-ui-icon name="user" size="17" /></span> Halaman Profil</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="gate-head-button"><span class="gate-button-icon" aria-hidden="true"><x-ui-icon name="logout" size="17" /></span> Keluar</button></form>
            </div>
        </header>

        @if(session('success'))<div class="gate-flash gate-flash-success">{{ session('success') }}</div>@endif
        @if(session('warning'))<div class="gate-flash gate-flash-warning">{{ session('warning') }}</div>@endif
        @if(session('error'))<div class="gate-flash gate-flash-error">{{ session('error') }}</div>@endif

        <section class="gate-content">
            @yield('gate-content')
        </section>
        <footer class="gate-footer">
            <span>MyUPJ · Universitas Pembangunan Jaya</span>
            <span>Portal modul akademik · Prototype lokal</span>
        </footer>
    </main>
    <script src="{{ asset('js/private-navigation.js') }}?v=20261126-1" defer></script>
</body>
</html>
