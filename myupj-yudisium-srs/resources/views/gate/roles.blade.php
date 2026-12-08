@extends('gate.layout')
@section('title', 'SIM Akademik · Daftar Role')
@section('gate-content')
<style>
    .gate-role-page-clean{max-width:860px;margin:0 auto;padding:34px 28px 48px;}
    .gate-role-page-clean .gate-back-link{margin:0 0 18px;}
    .gate-role-page-card{padding:30px;background:rgba(255,255,255,.94);border:1px solid #e5eaf0;border-radius:18px;box-shadow:0 12px 32px rgba(24,54,88,.07);}
    .gate-role-page-clean .gate-role-panel-heading{margin-bottom:22px;}
    .gate-role-page-clean .gate-role-panel-heading h1{margin:0;color:#263d55;font:800 27px Manrope,'DM Sans',sans-serif;}
    .gate-role-page-clean .gate-role-panel-heading p{margin:8px 0 0;color:#68798a;font-size:13px;line-height:1.65;}
    .gate-role-options{display:grid;grid-template-columns:1fr;gap:14px;}
    .gate-role-page-clean .gate-role-form{max-width:100%;margin:0;}
    .gate-role-page-clean .gate-role-choice{width:100%;padding:22px 24px;text-align:left;cursor:pointer;}
    .gate-role-page-clean .gate-role-person-name{font-size:16px;}
    .gate-role-page-clean .gate-role-note{margin-top:16px;}
    .gate-role-choice-context{display:block;margin-top:5px;color:#718096;font-size:12px;line-height:1.55;}
    @media(max-width:700px){.gate-role-page-clean{padding:22px 16px 32px}.gate-role-page-card{padding:21px 17px}.gate-role-page-clean .gate-role-panel-heading h1{font-size:23px}.gate-role-page-clean .gate-role-choice{padding:18px}}
</style>
<div class="gate-role-page-clean">
    <a class="gate-back-link" href="{{ route('gate.menu') }}"><x-ui-icon name="arrow-right" size="15" class="icon-rotate-left" /> Kembali ke daftar modul</a>
    <section class="gate-role-page-card" aria-labelledby="gate-role-heading">
        <div class="gate-role-panel-heading">
            <span class="gate-role-kicker">SIM AKADEMIK</span>
            <h1>Pilih Role</h1>
            <p>Selamat datang, {{ $user->name }}. Pilih peran yang ingin digunakan. Hak akses dan tampilan akan mengikuti role yang dipilih.</p>
        </div>
        <div class="gate-role-options">
            @foreach($roleOptions as $option)
                <form method="POST" action="{{ route('gate.enter') }}" class="gate-role-form">
                    @csrf
                    <input type="hidden" name="selected_role" value="{{ $option['role'] }}">
                    <button type="submit" class="gate-role-choice">
                        <span class="gate-role-choice-top">
                            <span class="gate-role-choice-title">{{ $option['label'] }}</span>
                            <span class="gate-role-choice-arrow" aria-hidden="true"><x-ui-icon name="arrow-up-right" size="18" /></span>
                        </span>
                        <strong class="gate-role-person-name">{{ $user->name }}</strong>
                        <span class="gate-role-choice-context">{{ $option['context'] }}</span>
                        <span class="gate-role-enter-label">{{ $option['is_current'] ? 'Role aktif · masuk' : 'Masuk sebagai role ini' }} <b>→</b></span>
                    </button>
                </form>
            @endforeach
        </div>
        <div class="gate-role-note"><span><x-ui-icon name="info" size="17" /></span><p>Anda hanya dapat memilih role yang sudah ditautkan ke akun sendiri. Perpindahan role tidak membuat akun atau password baru.</p></div>
    </section>
</div>
@endsection
