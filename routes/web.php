<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\EligibleCandidateController;
use App\Http\Controllers\FinalCheckController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\RequirementController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UnitApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('gate.menu') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class,'show'])->name('login');
    Route::post('/login', [LoginController::class,'login'])->middleware('throttle:5,1')->name('login.post');
});
Route::post('/logout', [LoginController::class,'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/ganti-password', [PasswordController::class,'show'])->name('password.change');
    Route::post('/ganti-password', [PasswordController::class,'update'])->name('password.change.update');
});

Route::middleware(['auth','password.changed'])->group(function () {
    // Portal module selector: after login every account lands here first.
    Route::get('/gate/menu', [GateController::class,'menu'])->name('gate.menu');
    Route::get('/gate/sim-akademik', [GateController::class,'roles'])->name('gate.roles');
    Route::get('/gate/profil', [GateController::class,'profile'])->name('gate.profile');
    Route::post('/gate/sim-akademik/masuk', [GateController::class,'enter'])->name('gate.enter');

    Route::get('/dashboard', [DashboardController::class,'index'])->name('dashboard');
    Route::get('/bantuan', [HelpController::class,'index'])->name('help.index');
    Route::get('/notifikasi', [NotificationController::class,'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class,'read'])->name('notifications.read');

    // UC-02, UC-03, UC-04, UC-05: pendaftaran, persyaratan, dokumen, dan status.
    Route::get('/persyaratan', [RequirementController::class,'show'])->middleware('role:mahasiswa,kaprodi,sekprodi')->name('requirements.show');
    Route::get('/pengajuan', [ApplicationController::class,'index'])->middleware('role:mahasiswa')->name('applications.index');
    Route::get('/pengajuan/buat', [ApplicationController::class,'create'])->middleware('role:mahasiswa')->name('applications.create');
    Route::post('/pengajuan', [ApplicationController::class,'store'])->middleware('role:mahasiswa')->name('applications.store');
    Route::get('/pengajuan/{application}', [ApplicationController::class,'show'])->name('applications.show');
    Route::post('/pengajuan/{application}/dokumen', [ApplicationController::class,'upload'])->middleware('role:mahasiswa')->name('applications.upload');
    Route::post('/pengajuan/{application}/kirim', [ApplicationController::class,'submit'])->middleware('role:mahasiswa')->name('applications.submit');
    Route::get('/dokumen/{document}/unduh', [ApplicationController::class,'download'])->name('documents.download');

    // UC-02: Kaprodi/Sekprodi mendaftarkan beberapa mahasiswa eligible secara bulk.
    Route::get('/peserta-eligible', [EligibleCandidateController::class,'index'])->middleware('role:kaprodi,sekprodi')->name('candidates.index');
    Route::get('/peserta-eligible/template', [EligibleCandidateController::class,'template'])->middleware('role:kaprodi,sekprodi')->name('candidates.template');
    Route::post('/peserta-eligible/impor', [EligibleCandidateController::class,'import'])->middleware('role:kaprodi,sekprodi')->name('candidates.import');
    Route::post('/peserta-eligible/buat-draft', [EligibleCandidateController::class,'prepareDrafts'])->middleware('role:kaprodi,sekprodi')->name('candidates.drafts');

    // Alur pemeriksaan akademik: Dosen PA -> Kaprodi -> Unit/Biro Pendidikan.
    Route::get('/verifikasi-dosen-pa', [ReviewController::class,'index'])->middleware('role:dosen_pa')->name('reviews.dosen_pa.index');
    Route::post('/verifikasi-dosen-pa/{application}', [ReviewController::class,'decision'])->middleware('role:dosen_pa')->name('reviews.dosen_pa.decision');
    Route::get('/persetujuan-kaprodi', [ReviewController::class,'index'])->middleware('role:kaprodi')->name('reviews.kaprodi.index');
    Route::post('/persetujuan-kaprodi/{application}', [ReviewController::class,'decision'])->middleware('role:kaprodi')->name('reviews.kaprodi.decision');
    Route::post('/dokumen/{document}/persetujuan-kaprodi', [ReviewController::class,'documentDecision'])->middleware('role:kaprodi')->name('documents.kaprodi.decision');
    // URL lama diarahkan ke halaman Kaprodi agar bookmark lama tetap berfungsi.
    Route::get('/verifikasi-prodi', fn () => redirect()->route('reviews.kaprodi.index'))->middleware('role:kaprodi')->name('reviews.legacy');

    Route::get('/validasi-unit', [UnitApprovalController::class,'index'])->middleware('role:admin_unit')->name('units.index');
    Route::get('/validasi-unit/{approval}', [UnitApprovalController::class,'show'])->middleware('role:admin_unit')->name('units.show');
    Route::post('/validasi-unit/{approval}', [UnitApprovalController::class,'decide'])->middleware('role:admin_unit')->name('units.decision');
    Route::post('/validasi-unit/klarifikasi-krs/{candidate}', [UnitApprovalController::class,'krsDecision'])->middleware('role:admin_unit')->name('units.krs.decision');

    // UC-07: pemantauan sesuai cakupan program studi atau global.
    Route::get('/pemantauan', [MonitoringController::class,'index'])->middleware('role:mahasiswa,kaprodi,sekprodi,fakultas,admin')->name('monitoring.index');

    // UC-08: Pengecekan Akhir oleh Fakultas/Dekan; rekap untuk pleno.
    Route::get('/pengecekan-akhir', [FinalCheckController::class,'index'])->middleware('role:fakultas')->name('final-checks.index');
    Route::get('/pengecekan-akhir/{application}', [FinalCheckController::class,'show'])->middleware('role:fakultas')->name('final-checks.show');
    Route::post('/pengecekan-akhir/{application}', [FinalCheckController::class,'store'])->middleware('role:fakultas')->name('final-checks.store');
    Route::get('/rekap', [RecapController::class,'index'])->middleware('role:fakultas')->name('recaps.index');
    Route::post('/rekap', [RecapController::class,'generate'])->middleware('role:fakultas')->name('recaps.generate');
    Route::get('/rekap/{recap}/unduh', [RecapController::class,'download'])->middleware('role:fakultas')->name('recaps.download');

    // UC-09: BP/Admin mengelola periode dan aturan persyaratan.
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/peserta', [AdminController::class,'students'])->name('students');
        Route::get('/pengguna', [AdminController::class,'users'])->name('users');
        Route::post('/pengguna', [AdminController::class,'storeUser'])->name('users.store');
        Route::post('/peserta', [AdminController::class,'storeStudent'])->name('students.store');
        Route::post('/peserta/{student}/akademik', [AdminController::class,'updateStudent'])->name('students.update');
        Route::post('/peserta/{student}/dosen-pa', [AdminController::class,'assignAdvisor'])->name('students.advisor');
        Route::post('/master-data/aturan/{rule}', [AdminController::class,'updateRule'])->name('rules.update');
        Route::post('/master-data/rumpun-kota/{group}', [AdminController::class,'updateGroup'])->name('groups.update');
        Route::post('/master-data/mata-kuliah', [AdminController::class,'storeCourse'])->name('courses.store');
        Route::post('/master-data/impor-transkrip', [AdminController::class,'importTranscript'])->name('transcript.import');
        Route::get('/master-data', [AdminController::class,'master'])->name('master');
        Route::get('/aturan-persyaratan', [AdminController::class,'requirements'])->name('requirements');
        Route::post('/aturan-persyaratan', [AdminController::class,'storeRequirement'])->name('requirements.store');
        Route::put('/aturan-persyaratan/{rule}', [AdminController::class,'updateRequirement'])->name('requirements.update');
        Route::post('/periode', [AdminController::class,'createPeriod'])->name('periods.store');
        Route::post('/periode/{period}/aktifkan', [AdminController::class,'activatePeriod'])->name('periods.activate');
        Route::post('/periode/{period}/tutup', [AdminController::class,'closePeriod'])->name('periods.close');
    });
});

// MyUPJ password reset routes
require_once __DIR__ . '/password-reset.php';

