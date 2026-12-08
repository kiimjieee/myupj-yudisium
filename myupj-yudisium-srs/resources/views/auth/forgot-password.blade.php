<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#164f96">
    <title>Lupa Password · MyUPJ Yudisium</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-logo-fix.css') }}?v=20261126-2">
    <link rel="stylesheet" href="{{ asset('css/password-reset.css') }}?v=20261130-1">
</head>
<body class="login-body">
<div class="login-wrap login-wrap-wide">
    <div class="login-brand"><span class="brand-mark large"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo Universitas Pembangunan Jaya"></span><div><strong>MyUPJ</strong><span>YUDISIUM CENTER</span></div></div>
    <div class="login-layout">
        <section class="login-intro-panel">
            <div><div class="login-intro-eyebrow">PEMULIHAN AKUN</div><h1>Lupa password? <span>Pulihkan akses akun Anda.</span></h1><p>Masukkan NIM, username, atau email yang terdaftar. Tautan reset hanya dikirim ke alamat email yang terhubung dengan akun tersebut.</p></div>
            <div class="login-intro-foot"><span>01</span><div><strong>Keamanan akun</strong><small>Tautan reset memiliki masa berlaku dan hanya dapat digunakan satu kali.</small></div></div>
        </section>
        <section class="login-card">
            <div class="eyebrow">BANTUAN AKUN</div><h1>Reset password</h1><p class="muted">Gunakan NIM atau username Anda. Untuk akun petugas, email terdaftar juga dapat digunakan.</p>
            @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.email') }}" class="form-stack login-form">
                @csrf
                <label>NIM / Username / Email<input name="identifier" value="{{ old('identifier') }}" autocomplete="username" required autofocus placeholder="Masukkan NIM, username, atau email"></label>
                <button type="submit" class="button button-primary button-full login-submit">Kirim tautan reset <span>→</span></button>
            </form>
            <div class="login-help"><strong>Catatan akun demo lokal</strong><span>Akun demo dapat menggunakan email contoh. Pada mode lokal, tautan reset tercatat di <code>storage/logs/laravel.log</code>. Email sungguhan memerlukan konfigurasi SMTP dan alamat email aktif.</span></div>
            <a class="password-reset-back" href="{{ route('login') }}">← Kembali ke halaman login</a>
        </section>
    </div>
    <div class="login-foot">Universitas Pembangunan Jaya · MyUPJ Yudisium Center · Prototype lokal</div>
</div>
</body>
</html>
