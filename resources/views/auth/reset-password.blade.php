<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#164f96">
    <title>Buat Password Baru · MyUPJ Yudisium</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-logo-fix.css') }}?v=20261126-2">
    <link rel="stylesheet" href="{{ asset('css/password-reset.css') }}?v=20261130-1">
</head>
<body class="login-body">
<div class="login-wrap login-wrap-wide">
    <div class="login-brand"><span class="brand-mark large"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo Universitas Pembangunan Jaya"></span><div><strong>MyUPJ</strong><span>YUDISIUM CENTER</span></div></div>
    <div class="login-layout">
        <section class="login-intro-panel">
            <div><div class="login-intro-eyebrow">PEMULIHAN AKUN</div><h1>Buat password <span>baru yang aman.</span></h1><p>Gunakan password minimal 8 karakter dan jangan membagikannya kepada orang lain.</p></div>
            <div class="login-intro-foot"><span>02</span><div><strong>Perlindungan akun</strong><small>Tautan reset akan kedaluwarsa setelah batas waktu yang ditentukan.</small></div></div>
        </section>
        <section class="login-card">
            <div class="eyebrow">PENGATURAN AKUN</div><h1>Password baru</h1><p class="muted">Masukkan password baru untuk akun MyUPJ Anda.</p>
            @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.update') }}" class="form-stack login-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label>Email akun<input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" placeholder="Email yang menerima tautan reset"></label>
                <label>Password baru<div class="login-password-wrap"><input id="reset-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"><button type="button" class="login-toggle" data-password-toggle="reset-password">Lihat</button></div></label>
                <label>Ulangi password baru<div class="login-password-wrap"><input id="reset-password-confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Ulangi password baru"><button type="button" class="login-toggle" data-password-toggle="reset-password-confirmation">Lihat</button></div></label>
                <button type="submit" class="button button-primary button-full login-submit">Simpan password baru <span>→</span></button>
            </form>
            <a class="password-reset-back" href="{{ route('login') }}">← Kembali ke halaman login</a>
        </section>
    </div>
    <div class="login-foot">Universitas Pembangunan Jaya · MyUPJ Yudisium Center · Prototype lokal</div>
</div>
<script>
document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        button.textContent = input.type === 'password' ? 'Lihat' : 'Sembunyi';
    });
});
</script>
</body>
</html>
