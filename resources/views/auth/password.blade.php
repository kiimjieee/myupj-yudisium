<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#285596">
    <title>Ubah Password · MyUPJ Yudisium</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=20261124-ui-fixed-01">
    <link rel="stylesheet" href="{{ asset('css/portal-upj-override.css') }}?v=20261124-ui-fixed-01">
    <link rel="stylesheet" href="{{ asset('css/auth-logo-fix.css') }}?v=20261126-2">
</head>
<body class="login-body">
<div class="login-wrap login-wrap-wide">
    <div class="login-brand">
        <span class="brand-mark large"><img src="{{ asset('images/upj-logo.png') }}" alt="Logo Universitas Pembangunan Jaya"></span>
        <div><strong>MyUPJ</strong><span>YUDISIUM CENTER</span></div>
    </div>
    <div class="login-layout">
        <section class="login-intro-panel">
            <div>
                <div class="login-intro-eyebrow">KEAMANAN AKUN</div>
                <h1>Amankan akun <span>MyUPJ Anda.</span></h1>
                <p>Gunakan password pribadi agar data akademik dan proses Yudisium tetap terlindungi. Password baru minimal 8 karakter.</p>
            </div>
            <div class="login-intro-foot"><span>01</span><div><strong>Perlindungan akun</strong><small>Jangan membagikan password kepada pengguna lain.</small></div></div>
        </section>
        <section class="login-card">
            <div class="eyebrow">PENGATURAN AKUN</div>
            <h1>Ubah password awal</h1>
            <p class="muted">Masukkan password saat ini, lalu tentukan password baru.</p>
            @if(session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.change.update') }}" class="form-stack login-form">
                @csrf
                <label>Password saat ini
                    <div class="login-password-wrap">
                        <input id="current-password" type="password" name="current_password" autocomplete="current-password" required>
                        <button type="button" class="login-toggle" data-password-target="current-password">Lihat</button>
                    </div>
                </label>
                <label>Password baru <span class="muted">(minimal 8 karakter)</span>
                    <div class="login-password-wrap">
                        <input id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="login-toggle" data-password-target="new-password">Lihat</button>
                    </div>
                </label>
                <label>Ulangi password baru
                    <div class="login-password-wrap">
                        <input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                        <button type="button" class="login-toggle" data-password-target="confirm-password">Lihat</button>
                    </div>
                </label>
                <button type="submit" class="button button-primary button-full login-submit">Simpan password baru <span aria-hidden="true">→</span></button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="password-logout-form">
                @csrf
                <button type="submit" class="button button-ghost button-full">Keluar</button>
            </form>
        </section>
    </div>
    <div class="login-foot">Universitas Pembangunan Jaya · Sistem Monitoring dan Verifikasi Kelayakan Yudisium</div>
</div>
<script>
(() => {
    document.querySelectorAll('[data-password-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const field = document.getElementById(button.dataset.passwordTarget);
            if (!field) return;
            const showing = field.type === 'password';
            field.type = showing ? 'text' : 'password';
            button.textContent = showing ? 'Sembunyi' : 'Lihat';
            button.setAttribute('aria-label', showing ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });
})();
</script>
    <script src="{{ asset('js/private-navigation.js') }}?v=20261126-1" defer></script>
</body>
</html>
