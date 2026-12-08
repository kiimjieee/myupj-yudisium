@extends('layouts.app')
@section('title','Periode dan Aturan Persyaratan')
@section('content')
<div class="page-heading"><div><div class="eyebrow">UC-09 · TIM ICT / ADMIN</div><h1>Periode dan Aturan Persyaratan</h1><p class="muted">Tambah, ubah, dan nonaktifkan persyaratan sesuai kebutuhan periode, program studi, dan peminatan.</p></div></div>
<div class="content-grid two-one">
<section class="glass-card">
<h2>Buat periode Yudisium</h2>
<form method="POST" action="{{ route('admin.periods.store') }}" class="form-stack">@csrf
<div class="rule-fields"><label>Kode periode<input name="code" required placeholder="2026-2"></label><label>Nama periode<input name="name" required placeholder="Yudisium Periode 2026-2"></label><label>Tanggal buka<input type="date" name="opens_at"></label><label>Tanggal tutup<input type="date" name="closes_at"></label></div>
<label class="checkline"><input type="checkbox" name="is_active" value="1"> Aktifkan periode setelah dibuat</label><button type="submit" class="button button-primary">Simpan periode</button></form>
<h3>Daftar periode</h3><div class="table-wrap"><table><thead><tr><th>Periode</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach($periods as $period)<tr><td><strong>{{ $period->name }}</strong><small>{{ $period->code }}</small></td><td>{{ $period->opens_at?->format('d-m-Y') ?? '—' }} s.d. {{ $period->closes_at?->format('d-m-Y') ?? '—' }}</td><td><span class="status-pill {{ $period->is_active?'status-approved':'status-pending' }}">{{ $period->is_active?'Aktif':'Tidak aktif' }}</span></td><td><div class="button-row"><form method="POST" action="{{ route('admin.periods.activate',$period) }}">@csrf<button type="submit" class="button button-light button-small">Aktifkan</button></form><form method="POST" action="{{ route('admin.periods.close',$period) }}">@csrf<button type="submit" class="button button-danger button-small">Tutup</button></form></div></td></tr>@endforeach
</tbody></table></div>
</section>
<aside class="glass-card"><h2>Tambah aturan persyaratan</h2>
<form method="POST" action="{{ route('admin.requirements.store') }}" class="form-stack">@csrf
<label>Program studi<select name="program_id"><option value="">Semua program</option>@foreach($programs as $program)<option value="{{ $program->id }}" @selected(old('program_id')==$program->id)>{{ $program->name }}</option>@endforeach</select></label>
<label>Peminatan (opsional)<input name="specialization" value="{{ old('specialization') }}" placeholder="Nama peminatan"></label>
<label>Kunci unik<input name="requirement_key" value="{{ old('requirement_key') }}" required maxlength="60" placeholder="SIF-coursera"></label>
<label>Nama persyaratan<input name="name" value="{{ old('name') }}" required placeholder="3 Sertifikat Coursera"></label>
<label>Ketentuan<textarea name="condition_text" rows="3" placeholder="Unggah tiga sertifikat pelatihan Coursera.">{{ old('condition_text') }}</textarea></label>
<label>Jenis<select name="requirement_type" id="requirement-type"><option value="academic">Akademik</option><option value="document" selected>Dokumen</option><option value="administrative">Administrasi</option></select></label>
<label>Kode dokumen<input name="document_type" value="{{ old('document_type') }}" maxlength="40" placeholder="coursera_certificate"><small class="muted">Kode unik huruf kecil/angka/underscore. Dipakai aplikasi untuk mengelompokkan berkas.</small></label>
<div class="rule-fields"><label>Jumlah berkas wajib<input type="number" name="required_count" value="{{ old('required_count',1) }}" min="1" max="20" step="1" required><small class="muted">Contoh: isi 3 untuk tiga sertifikat Coursera.</small></label><label>Format<input name="document_format" value="{{ old('document_format','PDF/JPG') }}" required></label><label>Maks. MB per file<input type="number" name="max_size_mb" value="{{ old('max_size_mb',5) }}" step="0.1" min="0.1" max="50" required></label></div>
<label class="checkline"><input type="checkbox" name="is_required" value="1" checked> Wajib</label><label class="checkline"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
<button type="submit" class="button button-primary">Tambah aturan</button></form>
</aside></div>
<section class="glass-card"><div class="section-title-row"><div><h2>Aturan yang terdaftar</h2><p>Aturan dapat dinonaktifkan tanpa menghapus riwayat pemenuhan.</p></div></div><div class="table-wrap"><table><thead><tr><th>Persyaratan</th><th>Program / peminatan</th><th>Jenis</th><th>Kode dokumen</th><th>Jumlah</th><th>Format / ukuran</th><th>Status & Ubah</th></tr></thead><tbody>
@foreach($rules as $rule)<tr><td><strong>{{ $rule->name }}</strong><small>{{ $rule->condition_text }}</small></td><td>{{ $rule->program?->name ?? 'Semua program' }} · {{ $rule->specialization ?: 'Semua peminatan' }}</td><td>{{ ucfirst($rule->requirement_type) }}</td><td>{{ $rule->document_type ?: '—' }}</td><td>{{ $rule->requirement_type==='document' ? max(1,(int)data_get($rule->rule_config,'required_count',1)).' berkas' : '—' }}</td><td>{{ $rule->document_format }} / {{ $rule->max_size_mb }} MB per file</td><td>
<form method="POST" action="{{ route('admin.requirements.update',$rule) }}" class="mini-edit">@csrf @method('PUT')
<input name="name" value="{{ $rule->name }}" required><input name="condition_text" value="{{ $rule->condition_text }}"><input name="document_format" value="{{ $rule->document_format }}"><input type="number" step="0.1" min="0.1" max="50" name="max_size_mb" value="{{ $rule->max_size_mb }}">
@if($rule->requirement_type==='document')<label>Jumlah berkas<input type="number" min="1" max="20" name="required_count" value="{{ max(1,(int)data_get($rule->rule_config,'required_count',1)) }}"></label>@endif
<select name="is_required"><option value="1" @selected($rule->is_required)>Wajib</option><option value="0" @selected(!$rule->is_required)>Opsional</option></select><select name="is_active"><option value="1" @selected($rule->is_active)>Aktif</option><option value="0" @selected(!$rule->is_active)>Nonaktif</option></select><button type="submit" class="button button-light button-small">Simpan</button></form>
</td></tr>@endforeach
</tbody></table></div><div class="pagination">{{ $rules->links() }}</div></section>
@endsection
