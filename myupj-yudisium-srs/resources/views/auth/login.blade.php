<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#164f96">
    <title>Masuk · MyUPJ Yudisium</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-logo-fix.css') }}?v=20261126-2">
    <link rel="stylesheet" href="{{ asset('css/password-reset.css') }}?v=20261130-1">
</head>
<body class="login-body">
<div class="login-wrap login-wrap-wide">
    <div class="login-brand"><span class="brand-mark large"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo Universitas Pembangunan Jaya"></span><div><strong>MyUPJ</strong><span>YUDISIUM CENTER</span></div></div>
    <div class="login-layout">
        <section class="login-intro-panel">
            <div><div class="login-intro-eyebrow">PORTAL AKADEMIK</div><h1>Portal akademik UPJ, <span>mulai dari satu pintu.</span></h1><p>Masuk menggunakan akun terdaftar, pilih SIM Akademik, lalu lanjutkan sesuai role dan hak akses Anda.</p></div>
            <div class="login-intro-foot"><span>01</span><div><strong>Transparan dan terarah</strong><small>Status pengajuan dapat dipantau sesuai hak akses akun.</small></div></div>
        </section>
        <section class="login-card">
            <div class="eyebrow">SELAMAT DATANG</div><h1>Masuk ke MyUPJ</h1><p class="muted">Gunakan NIM untuk mahasiswa atau username untuk akun petugas. Setelah login, Anda akan memilih modul SIM Akademik.</p>
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.post') }}" class="form-stack login-form">@csrf
                <label>NIM / Username<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus placeholder="Masukkan NIM atau username"></label>
                <label>Password<div class="login-password-wrap"><input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password"><button type="button" class="login-toggle" onclick="const p=document.getElementById('login-password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Lihat':'Sembunyi';">Lihat</button></div></label>
                <div class="password-reset-link-row"><a href="{{ route('password.request') }}">Lupa password?</a></div>
                <label class="checkline"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
                <button type="submit" class="button button-primary button-full login-submit">Masuk ke portal <span>→</span></button>
            </form>
            <div class="login-help"><strong>Informasi akun demo</strong><span>Mahasiswa menggunakan NIM sebagai username. Akun petugas menggunakan username yang diberikan administrator. Password awal akun demo adalah <code>password</code>.</span></div>
        </section>
    </div>
    <div class="login-foot">Universitas Pembangunan Jaya · MyUPJ Yudisium Center · Prototype lokal</div>
</div>
</body>
</html>
