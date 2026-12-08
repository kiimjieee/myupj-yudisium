@extends('layouts.app')
@section('title', 'Detail Pemeriksaan Unit')
@section('content')
@php
    $application = $approval->application;
    $isBiro = $unit->code === 'BIRO_PENDIDIKAN';
    $isFinance = $unit->code === 'KEUANGAN';
    $isPending = $approval->status === 'pending' && $application->status === 'unit_review';
    $krsInfo = data_get($student->legacy_snapshot, 'status_krs', []);
    $krsStatus = $krsInfo['status'] ?? 'Tidak tercantum';
    $krsNote = $krsInfo['note'] ?? (($krsInfo['found_in_source'] ?? false) ? 'Tidak ada catatan' : 'Tidak tercantum');
    $statusLabels = ['pending'=>'Menunggu pemeriksaan','valid'=>'Valid','belum_valid'=>'Belum Valid'];
@endphp
<div class="page-heading unit-detail-heading">
    <div>
        <a class="text-link" href="{{ route('units.index') }}">← Kembali ke antrean unit</a>
        <div class="eyebrow">{{ $unit->code }} · {{ $application->period->name }}</div>
        <h1>{{ $student->name }}</h1>
        <p class="muted">NIM {{ $student->nim }} · {{ $student->program->name }}</p>
    </div>
    <span class="status-pill {{ $approval->status === 'valid' ? 'status-approved' : ($approval->status === 'belum_valid' ? 'status-rejected' : 'status-pending') }} large-pill">{{ $statusLabels[$approval->status] ?? $approval->status }}</span>
</div>

<div class="unit-detail-grid">
    <div class="unit-detail-main">
        <section class="glass-card unit-context-card">
            <div class="unit-context-head"><span class="unit-context-icon">{{ $isBiro ? '▤' : ($isFinance ? 'Rp' : '✓') }}</span><div><div class="eyebrow">TUGAS UNIT</div><h2>{{ $profile['title'] }}</h2><p>{{ $profile['responsibility'] }}</p></div></div>
            <div class="unit-student-facts">
                <div><span>Mahasiswa</span><strong>{{ $student->name }}</strong></div>
                <div><span>NIM</span><strong>{{ $student->nim }}</strong></div>
                <div><span>Program studi</span><strong>{{ $student->program->name }}</strong></div>
                <div><span>Pembimbing (data sumber)</span><strong>{{ $student->advisor_name ?: 'Belum ditentukan' }}</strong></div>
                <div><span>Periode</span><strong>{{ $application->period->name }}</strong></div>
                <div><span>Status pengajuan</span><strong>{{ str_replace('_', ' ', ucfirst($application->status)) }}</strong></div>
            </div>
        </section>

        @if($isBiro)
            <section class="glass-card">
                <div class="section-title-row"><div><h2>Riwayat studi mahasiswa</h2><p>Ringkasan dari workbook dan rincian transkrip yang tersedia di database.</p></div><span class="status-pill status-info">Pemeriksaan akademik</span></div>
                <div class="unit-academic-summary">
                    <div><span>Total SKS lulus (workbook)</span><strong>{{ $academicSummary['total_sks'] ?? '—' }}</strong></div>
                    <div><span>IPK (workbook)</span><strong>{{ $academicSummary['gpa'] !== null ? number_format((float)$academicSummary['gpa'], 2) : '—' }}</strong></div>
                    <div><span>Masa studi</span><strong>{{ $academicSummary['study_semesters'] ?? '—' }} semester</strong></div>
                    <div><span>Nilai B- ke bawah</span><strong>{{ $academicSummary['grade_below_b_minus'] ? 'Ada (riwayat)' : 'Tidak tercatat' }}</strong></div>
                    <div><span>Predikat</span><strong>{{ $academicSummary['predicate'] ?? '—' }}</strong></div>
                    <div><span>Poin JSDP</span><strong>{{ $academicSummary['jsdp_points'] ?: '—' }}</strong></div>
                    <div><span>Status KRS (sheet sumber)</span><strong>{{ $krsStatus }}</strong></div>
                    <div><span>Catatan KRS</span><strong>{{ $krsNote }}</strong></div>
                </div>
                <div class="eligibility-banner warning unit-source-warning">
                    <span>!</span><div><strong>Workbook tidak memuat transkrip per mata kuliah.</strong><small>Ringkasan SKS/IPK di atas berasal dari file sumber. Untuk mengesahkan riwayat studi, cocokkan rincian mata kuliah, nilai, semester, KOTA, MKU, mata kuliah wajib/pilihan, dan status KRS dengan SIAKAD atau transkrip resmi. Jangan menganggap ringkasan ini sebagai bukti transkrip lengkap.</small></div>
                </div>
                @if(strtolower((string)$krsStatus) === 'belum')
                    <div class="eligibility-banner danger"><span>!</span><div><strong>Perhatian: Status KRS historis tercatat BELUM.</strong><small>Jangan menyetujui sebelum status terbaru diklarifikasi pada SIAKAD. Catat hasil klarifikasi/perubahan status beserta referensinya pada keputusan unit.</small></div></div>
                @elseif(!$krsInfo || !($krsInfo['found_in_source'] ?? false))
                    <div class="eligibility-banner info"><span>i</span><div><strong>Status KRS tidak tercantum pada sheet sumber.</strong><small>Periksa status KRS terbaru langsung di SIAKAD sebelum menyelesaikan checklist Biro Pendidikan.</small></div></div>
                @endif
                <h3 class="unit-subheading">Rincian mata kuliah pada database</h3>
                @if($student->courseResults->isNotEmpty())
                    <div class="table-wrap"><table class="data-table"><thead><tr><th>Kode MK</th><th>Nama mata kuliah</th><th>Jenis</th><th>SKS</th><th>Semester</th><th>Nilai</th><th>Status</th></tr></thead><tbody>
                        @foreach($student->courseResults as $result)
                            <tr><td>{{ $result->course?->code ?? '—' }}</td><td>{{ $result->course?->name ?? '—' }}</td><td>{{ $result->course?->requirement_type ?? '—' }}</td><td>{{ $result->course?->credits ?? '—' }}</td><td>{{ $result->semester ?? '—' }}</td><td>{{ $result->grade ?? '—' }}</td><td>{{ str_replace('_',' ',$result->completion_status) }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                @else
                    <div class="empty-note">Belum ada baris transkrip per mata kuliah yang diimpor ke database untuk mahasiswa ini.</div>
                @endif
                <h3 class="unit-subheading">Informasi akademik historis dari workbook</h3>
                <div class="unit-legacy-grid">
                    <div><span>Status yudisium</span><strong>{{ data_get($student->legacy_snapshot, 'historical_status', '—') }}</strong></div>
                    <div><span>Baris sumber</span><strong>{{ data_get($student->legacy_snapshot, 'source_row', '—') }}</strong></div>
                    <div><span>Angkatan / masuk MyUPJ</span><strong>{{ $student->intake_myupj ?: '—' }}</strong></div>
                    <div><span>Sistem kuliah</span><strong>{{ $student->study_system ?: '—' }}</strong></div>
                </div>
            </section>
        @elseif($isFinance)
            <section class="glass-card">
                <div class="section-title-row"><div><h2>Pemeriksaan tagihan mahasiswa</h2><p>Panel ini khusus kewajiban finansial mahasiswa.</p></div><span class="status-pill status-pending">Butuh pengecekan billing</span></div>
                <div class="eligibility-banner warning"><span>!</span><div><strong>Data billing belum terhubung ke database dummy.</strong><small>Jumlah tunggakan tidak dibuat-buat. Petugas harus membuka sistem keuangan resmi, mencari NIM mahasiswa, lalu mencatat nomor transaksi atau referensi pemeriksaan pada form di bawah.</small></div></div>
                <div class="unit-finance-facts"><div><span>Nama</span><strong>{{ $student->name }}</strong></div><div><span>NIM</span><strong>{{ $student->nim }}</strong></div><div><span>Program studi</span><strong>{{ $student->program->name }}</strong></div><div><span>Checklist historis KEU (2025-2)</span><strong>{{ $legacyChecks['keuangan'] ?? 'Tidak ada data' }}</strong></div><div><span>Status billing periode simulasi</span><strong>Belum diperiksa pada sistem billing</strong></div></div>
            </section>
        @else
            <section class="glass-card">
                <div class="section-title-row"><div><h2>Referensi checklist workbook</h2><p>Hanya sebagai informasi historis; bukan persetujuan untuk periode simulasi ini.</p></div></div>
                <div class="unit-finance-facts">
                    <div><span>Indikator lama</span><strong>{{ $profile['legacy_key'] ? strtoupper(str_replace('_', ' ', $profile['legacy_key'])) : 'Tidak tersedia' }}</strong></div>
                    <div><span>Nilai di workbook</span><strong>{{ $legacyValue ?: 'Tidak tercatat' }}</strong></div>
                    <div><span>Status historis</span><strong>{{ data_get($student->legacy_snapshot, 'historical_status', '—') }}</strong></div>
                </div>
                <div class="eligibility-banner info"><span>i</span><div><strong>Validasi baru tetap harus dilakukan.</strong><small>Indikator lama dipakai sebagai referensi pencarian. Petugas wajib memeriksa bukti yang berlaku dan mencatat hasil pemeriksaan pada periode simulasi ini.</small></div></div>
            </section>
        @endif

        <section class="glass-card">
            <div class="section-title-row"><div><h2>Checklist pemeriksaan {{ $unit->name }}</h2><p>Centang setiap item setelah diperiksa pada sistem atau dokumen resmi.</p></div><span class="table-count">{{ count($profile['checks']) }} pemeriksaan</span></div>
            @if($isPending)
                <form method="POST" action="{{ route('units.decision', $approval) }}" class="unit-review-form">
                    @csrf
                    @if($errors->any())
                        <div class="alert alert-error"><strong>Periksa kembali data.</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
                    @endif

                    @if($isFinance)
                        <div class="unit-data-entry">
                            <div class="eyebrow">INPUT HASIL BILLING PER MAHASISWA</div>
                            <h3>Hasil pemeriksaan keuangan</h3>
                            <p>Periksa NIM pada sistem billing resmi. Isikan hasil yang tampil di sana; jangan menggunakan checklist historis sebagai bukti lunas.</p>
                            @php $financeSaved = $approval->review_data ?? []; @endphp
                            <div class="unit-input-grid">
                                <label class="unit-field">Tagihan pendidikan / semester (Rp) <em>*</em>
                                    <input type="number" name="review_data[tuition_outstanding]" min="0" step="1" value="{{ old('review_data.tuition_outstanding', $financeSaved['tuition_outstanding'] ?? '') }}" placeholder="0 jika lunas">
                                </label>
                                <label class="unit-field">Biaya administrasi / yudisium (Rp) <em>*</em>
                                    <input type="number" name="review_data[yudisium_outstanding]" min="0" step="1" value="{{ old('review_data.yudisium_outstanding', $financeSaved['yudisium_outstanding'] ?? '') }}" placeholder="0 jika lunas">
                                </label>
                                <label class="unit-field">Denda / penggantian aset (Rp) <em>*</em>
                                    <input type="number" name="review_data[fines_outstanding]" min="0" step="1" value="{{ old('review_data.fines_outstanding', $financeSaved['fines_outstanding'] ?? '') }}" placeholder="0 jika tidak ada">
                                </label>
                                <label class="unit-field">Kewajiban lainnya (Rp) <em>*</em>
                                    <input type="number" name="review_data[other_outstanding]" min="0" step="1" value="{{ old('review_data.other_outstanding', $financeSaved['other_outstanding'] ?? '') }}" placeholder="0 jika tidak ada">
                                </label>
                                <label class="unit-field">Status billing terbaru <em>*</em>
                                    <select name="review_data[billing_status]">
                                        <option value="">Pilih hasil pemeriksaan</option>
                                        <option value="clear" @selected(old('review_data.billing_status', $financeSaved['billing_status'] ?? '') === 'clear')>CLEAR / Lunas</option>
                                        <option value="outstanding" @selected(old('review_data.billing_status', $financeSaved['billing_status'] ?? '') === 'outstanding')>Masih ada tunggakan</option>
                                    </select>
                                </label>
                                <label class="unit-field">Tanggal pemeriksaan billing <em>*</em>
                                    <input type="date" name="review_data[billing_checked_at]" value="{{ old('review_data.billing_checked_at', $financeSaved['billing_checked_at'] ?? now()->format('Y-m-d')) }}">
                                </label>
                            </div>
                            <div class="unit-data-note">Total tunggakan dihitung otomatis dari empat komponen di atas. Persetujuan hanya dapat disimpan bila status CLEAR/Lunas dan seluruh komponen bernilai Rp0. Referensi transaksi/billing wajib dicantumkan di bawah.</div>
                            @error('review_data.billing_status')<div class="form-error">{{ $message }}</div>@enderror
                            @error('review_data')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    @elseif(!$isBiro && !$isFinance)
                        @php $unitSaved = $approval->review_data ?? []; @endphp
                        <div class="unit-data-entry">
                            <div class="eyebrow">HASIL AKHIR UNIT</div>
                            <h3>Rekam keputusan pemeriksaan {{ $unit->name }}</h3>
                            <p>Gunakan checklist khusus unit di bawah, lalu catat hasil akhir dan tanggal pemeriksaan berdasarkan SOP atau sumber resmi unit.</p>
                            <div class="unit-input-grid">
                                <label class="unit-field">Hasil akhir pemeriksaan <em>*</em>
                                    <select name="review_data[unit_result]">
                                        <option value="">Pilih hasil</option>
                                        <option value="clear" @selected(old('review_data.unit_result', $unitSaved['unit_result'] ?? '') === 'clear')>CLEAR / Seluruh persyaratan terpenuhi</option>
                                        <option value="needs_revision" @selected(old('review_data.unit_result', $unitSaved['unit_result'] ?? '') === 'needs_revision')>Belum lengkap / Perlu perbaikan</option>
                                    </select>
                                </label>
                                <label class="unit-field">Tanggal pemeriksaan <em>*</em>
                                    <input type="date" name="review_data[checked_at]" value="{{ old('review_data.checked_at', $unitSaved['checked_at'] ?? now()->format('Y-m-d')) }}">
                                </label>
                            </div>
                            <label class="unit-field">Catatan hasil spesifik unit
                                <textarea name="review_data[result_note]" rows="2" placeholder="Nomor surat, hasil pengecekan, keterangan SOP, atau catatan unit">{{ old('review_data.result_note', $unitSaved['result_note'] ?? '') }}</textarea>
                            </label>
                            @error('review_data.unit_result')<div class="form-error">{{ $message }}</div>@enderror
                            @error('review_data')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    @elseif($isBiro)
                        @php
                            $academicRule = $student->program?->academicRule;
                            $hasKotaRule = $academicRule && ((int) ($academicRule->kota_group_count ?? 0) > 0 || (int) ($academicRule->kota_min_sks ?? 0) > 0);
                            $requiredKotaGroups = min(5, max(0, (int) ($academicRule?->kota_group_count ?? 0)));
                        @endphp
                        <div class="unit-data-entry">
                            <div class="eyebrow">INPUT HASIL SIAKAD / TRANSKRIP RESMI</div>
                            <h3>Data akademik yang diverifikasi</h3>
                            <p>Masukkan nilai hasil pemeriksaan langsung pada sumber resmi. Sistem ini belum mengambil data otomatis dari SIAKAD; ringkasan workbook hanya menjadi pembanding.</p>
                            @if(!$academicRule || !$academicRule->is_configured)
                                <div class="eligibility-banner danger"><span>!</span><div><strong>Aturan akademik program belum dikonfigurasi.</strong><small>Persetujuan Biro Pendidikan akan ditahan sampai Tim ICT mengatur aturan akademik program ini.</small></div></div>
                            @else
                                <div class="unit-data-note">
                                    Batas program: {{ $academicRule->min_sks !== null ? $academicRule->min_sks.' SKS' : 'tanpa batas SKS otomatis' }} ·
                                    {{ $academicRule->min_gpa !== null ? 'IPK minimal '.number_format((float) $academicRule->min_gpa, 2) : 'tanpa batas IPK otomatis' }} ·
                                    @if($hasKotaRule) KOTA {{ $requiredKotaGroups }} rumpun / minimal {{ (float) $academicRule->kota_min_sks }} SKS
                                    @else KOTA tidak diwajibkan oleh aturan program
                                    @endif
                                </div>
                            @endif
                            <div class="unit-input-grid">
                                @if($academicRule?->min_sks !== null)
                                    <label class="unit-field">Total SKS lulus resmi (minimal {{ $academicRule->min_sks }}) <em>*</em>
                                        <input type="number" name="review_data[official_total_sks]" min="0" max="300" value="{{ old('review_data.official_total_sks', data_get($approval->review_data, 'official_total_sks')) }}" placeholder="Contoh: {{ $academicSummary['total_sks'] ?? '—' }}">
                                    </label>
                                @endif
                                @if($academicRule?->min_gpa !== null)
                                    <label class="unit-field">IPK resmi (minimal {{ number_format((float) $academicRule->min_gpa, 2) }}) <em>*</em>
                                        <input type="number" name="review_data[official_gpa]" min="0" max="4" step="0.01" value="{{ old('review_data.official_gpa', data_get($approval->review_data, 'official_gpa')) }}" placeholder="Contoh: {{ $academicSummary['gpa'] ?? '—' }}">
                                    </label>
                                @endif
                                <label class="unit-field">Masa studi resmi (semester) <em>*</em>
                                    <input type="number" name="review_data[official_study_semesters]" min="0" max="40" value="{{ old('review_data.official_study_semesters', data_get($approval->review_data, 'official_study_semesters')) }}" placeholder="Jumlah semester">
                                </label>
                                <label class="unit-field">Predikat akademik resmi
                                    <input type="text" name="review_data[official_predicate]" value="{{ old('review_data.official_predicate', data_get($approval->review_data, 'official_predicate')) }}" placeholder="Contoh: Sangat Memuaskan">
                                </label>
                                <label class="unit-field">Status penyelesaian tugas akhir <em>*</em>
                                    <select name="review_data[thesis_completion_status]">
                                        <option value="">Pilih status</option>
                                        <option value="complete" @selected(old('review_data.thesis_completion_status', data_get($approval->review_data, 'thesis_completion_status')) === 'complete')>Selesai / Lulus</option>
                                        <option value="incomplete" @selected(old('review_data.thesis_completion_status', data_get($approval->review_data, 'thesis_completion_status')) === 'incomplete')>Belum selesai</option>
                                    </select>
                                </label>
                                <label class="unit-field">Status KRS terbaru <em>*</em>
                                    <select name="review_data[krs_status]">
                                        <option value="">Pilih hasil SIAKAD</option>
                                        <option value="clear" @selected(old('review_data.krs_status', data_get($approval->review_data, 'krs_status')) === 'clear')>Clear / Tidak ada masalah</option>
                                        <option value="issue" @selected(old('review_data.krs_status', data_get($approval->review_data, 'krs_status')) === 'issue')>Ada masalah / Belum selesai</option>
                                        <option value="not_applicable" @selected(old('review_data.krs_status', data_get($approval->review_data, 'krs_status')) === 'not_applicable')>Tidak berlaku (wajib diberi catatan)</option>
                                    </select>
                                </label>
                                @if($hasKotaRule)
                                    <label class="unit-field">Status pemenuhan KOTA <em>*</em>
                                        <select name="review_data[kota_status]">
                                            <option value="">Pilih hasil verifikasi</option>
                                            <option value="complete" @selected(old('review_data.kota_status', data_get($approval->review_data, 'kota_status')) === 'complete')>Lengkap</option>
                                            <option value="not_applicable" @selected(old('review_data.kota_status', data_get($approval->review_data, 'kota_status')) === 'not_applicable')>Tidak berlaku</option>
                                        </select>
                                    </label>
                                    <label class="unit-field">Total SKS KOTA resmi (minimal {{ (float) $academicRule->kota_min_sks }}) <em>*</em>
                                        <input type="number" name="review_data[kota_sks]" min="0" max="300" step="0.5" value="{{ old('review_data.kota_sks', data_get($approval->review_data, 'kota_sks')) }}" placeholder="Masukkan SKS KOTA resmi">
                                    </label>
                                    @for($groupNo = 1; $groupNo <= $requiredKotaGroups; $groupNo++)
                                        <label class="unit-field">Rumpun KOTA {{ $groupNo }} <em>*</em>
                                            <select name="review_data[kota_rumpun_{{ $groupNo }}]">
                                                <option value="">Pilih hasil</option>
                                                <option value="yes" @selected(old('review_data.kota_rumpun_'.$groupNo, data_get($approval->review_data, 'kota_rumpun_'.$groupNo)) === 'yes')>Terpenuhi / ada mata kuliah lulus</option>
                                                <option value="no" @selected(old('review_data.kota_rumpun_'.$groupNo, data_get($approval->review_data, 'kota_rumpun_'.$groupNo)) === 'no')>Belum terpenuhi</option>
                                            </select>
                                        </label>
                                    @endfor
                                @else
                                    <div class="unit-data-note">KOTA tidak diwajibkan pada aturan akademik program ini. Hasil akan dicatat sebagai Tidak Berlaku.</div>
                                @endif
                                @if($academicRule?->require_mku)
                                    <label class="unit-field">Mata kuliah umum (MKU) <em>*</em>
                                        <select name="review_data[mku_complete]">
                                            <option value="">Pilih hasil</option>
                                            <option value="yes" @selected(old('review_data.mku_complete', data_get($approval->review_data, 'mku_complete')) === 'yes')>Lengkap</option>
                                            <option value="no" @selected(old('review_data.mku_complete', data_get($approval->review_data, 'mku_complete')) === 'no')>Belum lengkap</option>
                                        </select>
                                    </label>
                                @endif
                                @if($academicRule?->require_wajib_pilihan)
                                    <label class="unit-field">Jumlah mata kuliah wajib pilihan lulus (minimal {{ (int) $academicRule->wajib_pilihan_min_courses }}) <em>*</em>
                                        <input type="number" name="review_data[wajib_pilihan_count]" min="0" max="30" value="{{ old('review_data.wajib_pilihan_count', data_get($approval->review_data, 'wajib_pilihan_count')) }}" placeholder="Jumlah mata kuliah lulus">
                                    </label>
                                    <label class="unit-field">Status wajib pilihan <em>*</em>
                                        <select name="review_data[wajib_pilihan_complete]">
                                            <option value="">Pilih hasil</option>
                                            <option value="yes" @selected(old('review_data.wajib_pilihan_complete', data_get($approval->review_data, 'wajib_pilihan_complete')) === 'yes')>Lengkap</option>
                                            <option value="no" @selected(old('review_data.wajib_pilihan_complete', data_get($approval->review_data, 'wajib_pilihan_complete')) === 'no')>Belum lengkap</option>
                                        </select>
                                    </label>
                                @endif
                                @if($academicRule?->require_pilihan)
                                    <label class="unit-field">Jumlah mata kuliah pilihan lulus (minimal {{ (int) $academicRule->pilihan_min_courses }}) <em>*</em>
                                        <input type="number" name="review_data[pilihan_count]" min="0" max="30" value="{{ old('review_data.pilihan_count', data_get($approval->review_data, 'pilihan_count')) }}" placeholder="Jumlah mata kuliah lulus">
                                    </label>
                                    <label class="unit-field">Status mata kuliah pilihan <em>*</em>
                                        <select name="review_data[pilihan_complete]">
                                            <option value="">Pilih hasil</option>
                                            <option value="yes" @selected(old('review_data.pilihan_complete', data_get($approval->review_data, 'pilihan_complete')) === 'yes')>Lengkap</option>
                                            <option value="no" @selected(old('review_data.pilihan_complete', data_get($approval->review_data, 'pilihan_complete')) === 'no')>Belum lengkap</option>
                                        </select>
                                    </label>
                                @endif
                            </div>
                            <div class="unit-data-note">
                                Persetujuan akan dibandingkan dengan aturan akademik pada menu master data, bukan lagi angka tetap 144 SKS, IPK 2,00, lima rumpun, dan 20 SKS untuk semua program.
                            </div>
                            @error('review_data')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    @endif

                    <div class="unit-checklist">
                        @foreach($profile['checks'] as $index => $item)
                            <label class="unit-check-item">
                                <input type="hidden" name="checks[{{ $item['key'] }}]" value="0">
                                <input type="checkbox" name="checks[{{ $item['key'] }}]" value="1" @checked(old('checks.'.$item['key']) === '1')>
                                <span class="unit-check-mark"><x-ui-icon name="check" size="14" /></span>
                                <span class="unit-check-copy"><strong>{{ $index + 1 }}. {{ $item['label'] }}</strong><small>{{ $item['help'] }}</small></span>
                            </label>
                        @endforeach
                    </div>
                    <div class="unit-reference-fields">
                        <label>{{ $profile['evidence_label'] }} @if($profile['requires_reference'])<em>* wajib</em>@endif
                            <input type="text" name="reference" value="{{ old('reference', $approval->review_reference) }}" placeholder="{{ $profile['evidence_hint'] }}" {{ $profile['requires_reference'] ? 'required' : '' }}>
                        </label>
                        <label>Catatan petugas
                            <textarea name="note" rows="3" placeholder="Catatan hasil pemeriksaan, temuan, atau informasi tambahan">{{ old('note') }}</textarea>
                        </label>
                    </div>
                    <div class="unit-submit-bar">
                        <p><strong>Setujui</strong> hanya jika semua checklist unit sudah diperiksa. Referensi wajib bagi unit yang mewajibkannya. Untuk mengembalikan pengajuan, catatan wajib diisi. Biro Pendidikan juga harus mencatat klarifikasi bila KRS historis bertanda Belum.</p>
                        <div class="button-row"><button type="submit" name="decision" value="approve" class="button button-primary">Setujui pemeriksaan unit</button><button type="submit" name="decision" value="reject" class="button button-danger" onclick="return confirm('Kembalikan pengajuan kepada mahasiswa?')">Minta perbaikan</button></div>
                    </div>
                </form>
            @else
                <div class="unit-checklist unit-checklist-readonly">
                    @foreach($profile['checks'] as $item)
                        @php $saved = data_get($approval->review_checks, $item['key'].'.checked', false); @endphp
                        <div class="unit-check-item"><span class="unit-check-mark">{{ $saved ? '✓' : '—' }}</span><span class="unit-check-copy"><strong>{{ $item['label'] }}</strong><small>{{ $saved ? 'Telah dicentang saat pemeriksaan.' : 'Tidak ada catatan checklist.' }}</small></span></div>
                    @endforeach
                </div>
                @if($approval->review_data)
                    <div class="unit-data-entry unit-data-entry-saved">
                        <h3>Hasil data pemeriksaan tersimpan</h3>
                        @if($isFinance)
                            <div class="unit-finance-facts"><div><span>Status billing</span><strong>{{ ($approval->review_data['billing_status'] ?? '') === 'clear' ? 'CLEAR / Lunas' : 'Masih ada tunggakan' }}</strong></div><div><span>Tagihan pendidikan</span><strong>Rp {{ number_format((float)($approval->review_data['tuition_outstanding'] ?? 0), 0, ',', '.') }}</strong></div><div><span>Biaya yudisium</span><strong>Rp {{ number_format((float)($approval->review_data['yudisium_outstanding'] ?? 0), 0, ',', '.') }}</strong></div><div><span>Denda</span><strong>Rp {{ number_format((float)($approval->review_data['fines_outstanding'] ?? 0), 0, ',', '.') }}</strong></div><div><span>Kewajiban lainnya</span><strong>Rp {{ number_format((float)($approval->review_data['other_outstanding'] ?? 0), 0, ',', '.') }}</strong></div><div><span>Total tunggakan</span><strong>Rp {{ number_format((float)($approval->review_data['outstanding_amount'] ?? 0), 0, ',', '.') }}</strong></div><div><span>Tanggal cek</span><strong>{{ $approval->review_data['billing_checked_at'] ?? '—' }}</strong></div></div>
                        @elseif(!$isBiro && !$isFinance)
                            <div class="unit-finance-facts"><div><span>Hasil akhir</span><strong>{{ ($approval->review_data['unit_result'] ?? '') === 'clear' ? 'CLEAR' : 'Perlu perbaikan' }}</strong></div><div><span>Tanggal pemeriksaan</span><strong>{{ $approval->review_data['checked_at'] ?? '—' }}</strong></div><div><span>Catatan hasil</span><strong>{{ $approval->review_data['result_note'] ?? '—' }}</strong></div></div>
                        @elseif($isBiro)
                            <div class="unit-academic-summary">
                                <div><span>SKS resmi</span><strong>{{ $approval->review_data['official_total_sks'] ?? '—' }}</strong></div>
                                <div><span>IPK resmi</span><strong>{{ $approval->review_data['official_gpa'] ?? '—' }}</strong></div>
                                <div><span>Masa studi resmi</span><strong>{{ $approval->review_data['official_study_semesters'] ?? '—' }} semester</strong></div>
                                <div><span>Predikat</span><strong>{{ $approval->review_data['official_predicate'] ?? '—' }}</strong></div>
                                <div><span>Tugas akhir</span><strong>{{ $approval->review_data['thesis_completion_status'] ?? '—' }}</strong></div>
                                <div><span>Status KRS</span><strong>{{ $approval->review_data['krs_status'] ?? '—' }}</strong></div>
                                <div><span>Rumpun KOTA</span><strong>{{ $approval->review_data['kota_group_count'] ?? '—' }}</strong></div>
                                <div><span>SKS KOTA</span><strong>{{ $approval->review_data['kota_sks'] ?? '—' }}</strong></div>
                                @for($groupNo = 1; $groupNo <= 5; $groupNo++)
                                    <div><span>Rumpun {{ $groupNo }}</span><strong>{{ ($approval->review_data['kota_rumpun_'.$groupNo] ?? 'no') === 'yes' ? 'Terpenuhi' : 'Belum' }}</strong></div>
                                @endfor
                                <div><span>MKU</span><strong>{{ $approval->review_data['mku_complete'] ?? '—' }}</strong></div>
                                <div><span>Wajib pilihan</span><strong>{{ $approval->review_data['wajib_pilihan_count'] ?? '—' }} lulus · {{ $approval->review_data['wajib_pilihan_complete'] ?? '—' }}</strong></div>
                                <div><span>Mata kuliah pilihan</span><strong>{{ $approval->review_data['pilihan_count'] ?? '—' }} lulus · {{ $approval->review_data['pilihan_complete'] ?? '—' }}</strong></div>
                            </div>
                            @if($approval->review_data['profession_rule_note'] ?? false)<p class="muted">Dasar aturan Profesi: {{ $approval->review_data['profession_rule_note'] }}</p>@endif
                        @endif
                    </div>
                @endif
                <div class="unit-finance-facts"><div><span>Petugas</span><strong>{{ $approval->approver?->name ?? '—' }}</strong></div><div><span>Referensi</span><strong>{{ $approval->review_reference ?: '—' }}</strong></div><div><span>Waktu keputusan</span><strong>{{ $approval->decided_at?->format('d-m-Y H:i') ?? '—' }}</strong></div></div>
                @if($approval->note)<p class="muted">Catatan: {{ $approval->note }}</p>@endif
            @endif
        </section>
    </div>

    <aside class="unit-detail-side">
        <section class="glass-card">
            <h2>Alur persetujuan</h2>
            @foreach([['Pendaftaran','registration'],['Verifikasi Prodi','prodi'],['Unit Terkait','unit']] as [$label,$stage])
                @php
                    $review = $stage === 'prodi' ? $application->reviews->firstWhere('stage', 'prodi') : null;
                    $state = $stage === 'registration' ? 'approved' : ($stage === 'unit' ? ($application->unitApprovals->where('status','valid')->count() === $application->unitApprovals->count() && $application->unitApprovals->count() > 0 ? 'approved' : 'pending') : ($review?->status ?? 'pending')); 
                @endphp
                <div class="approval-row"><div><strong>{{ $label }}</strong><small>{{ $stage === 'unit' ? 'Hasil per unit sesuai kewenangan' : ($stage === 'registration' ? 'Pendaftaran disimpan' : ($review?->reviewer?->name ?? 'Menunggu Prodi')) }}</small></div><span class="status-pill {{ $state === 'approved' ? 'status-approved' : 'status-pending' }}">{{ $state === 'approved' ? 'Selesai' : 'Proses' }}</span></div>
            @endforeach
        </section>
        <section class="glass-card">
            <h2>Dokumen pengajuan</h2>
            @forelse($application->documents as $document)
                <div class="unit-doc-row"><strong>{{ $document->original_name }}</strong><small>{{ ['pob_ta'=>'POB / Tugas Akhir','certificate'=>'Sertifikat','transcript'=>'Transkrip Akademik','krs'=>'KRS','academic_record'=>'Riwayat Akademik','ftd'=>'Pengesahan FTD','tlc'=>'Bukti TLC','jcal'=>'Bukti JCAL','skbp'=>'Bukti SKBP','kti_kp'=>'Bukti KTI KP','kti_ta'=>'Bukti KTI TA','pas_foto'=>'Pas Foto','other'=>'Dokumen Umum'][$document->document_type] ?? strtoupper(str_replace('_', ' ', $document->document_type)) }} · {{ $document->review_status }}</small></div>
            @empty
                <div class="empty-note">Tidak ada lampiran yang ditugaskan untuk unit ini. Gunakan sumber resmi atau checklist unit sesuai jobdesk.</div>
            @endforelse
        </section>
        <section class="glass-card unit-note-card"><strong>Aturan kewenangan</strong><p>Petugas unit hanya dapat memutuskan validasi milik unit yang terhubung dengan akun. Tim ICT dapat memantau lintas unit.</p></section>
    </aside>
</div>
@endsection
