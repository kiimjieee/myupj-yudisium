<?php

namespace App\Http\Controllers;

use App\Models\FinalCheck;
use App\Models\YudisiumApplication;
use App\Services\SrsActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinalCheckController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()->role === 'fakultas',403);
        $applications = YudisiumApplication::with(['student.program','period','finalCheck.checker','unitApprovals'])
            ->where(function ($query) {
                $query->whereIn('status', ['terdaftar', 'final_checked'])
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'needs_revision')->whereHas('finalCheck', fn ($q) => $q->where('final_status', 'belum_layak'));
                    });
            })->latest()->paginate(20);
        return view('final-checks.index',compact('applications'));
    }

    public function show(YudisiumApplication $application)
    {
        abort_unless(Auth::user()->role === 'fakultas',403);
        $application->loadMissing('finalCheck');
        abort_unless(in_array($application->status,['terdaftar','final_checked'],true) || ($application->status === 'needs_revision' && $application->finalCheck?->final_status === 'belum_layak'),403,'Pengecekan akhir hanya tersedia untuk pendaftaran yang sudah Terdaftar atau perlu dicek ulang.');
        $application->load(['student.program','student.academicData','period','documents.reviewer','reviews.reviewer','unitApprovals.unit','unitApprovals.approver','fulfillments.rule','verificationResults.verifier','finalCheck.checker']);
        return view('final-checks.show',compact('application'));
    }

    public function store(Request $request, YudisiumApplication $application, SrsActivityService $activity)
    {
        abort_unless(Auth::user()->role === 'fakultas',403);
        $application->loadMissing('finalCheck');
        abort_unless(in_array($application->status,['terdaftar','final_checked'],true) || ($application->status === 'needs_revision' && $application->finalCheck?->final_status === 'belum_layak'),403);
        $data = $request->validate([
            'final_status'=>['required','in:layak,belum_layak'],
            'note'=>['nullable','string','max:2000'],
        ]);
        if ($data['final_status'] === 'belum_layak' && trim((string)($data['note'] ?? '')) === '') {
            return back()->withInput()->withErrors(['note'=>'Catatan wajib diisi jika peserta belum layak.']);
        }
        $finalStatus = $data['final_status'];
        $message = $data['note'] ?? null;

        DB::transaction(function () use ($application, $finalStatus, $message, $activity) {
            $lockedApplication = YudisiumApplication::query()
                ->with('student')
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedApplication->loadMissing('finalCheck');

            $canCheck = in_array($lockedApplication->status, ['terdaftar', 'final_checked'], true)
                || ($lockedApplication->status === 'needs_revision' && $lockedApplication->finalCheck?->final_status === 'belum_layak');
            abort_unless($canCheck, 409, 'Pengajuan sudah berubah atau tidak lagi berada pada antrean pengecekan akhir.');

            $from = $lockedApplication->status;
            $to = $finalStatus === 'layak' ? 'final_checked' : 'needs_revision';
            FinalCheck::updateOrCreate(['application_id' => $lockedApplication->id], [
                'checker_id' => Auth::id(),
                'final_status' => $finalStatus,
                'note' => $message,
                'checked_at' => now(),
            ]);
            $lockedApplication->update(['status' => $to, 'return_note' => $finalStatus === 'layak' ? null : $message]);
            $activity->log($lockedApplication, Auth::id(), 'pengecekan_akhir', $from, $to, $message);
        });

        $application->loadMissing('student.user');
        $activity->notify(
            $application->student->user,
            $finalStatus === 'layak'
                ? 'Pengecekan akhir Fakultas/Dekan menyatakan pendaftaran Anda Layak untuk dimasukkan ke rekap peserta.'
                : 'Pengecekan akhir menyatakan pendaftaran Belum Layak. Catatan: '.($message ?? ''),
            $application->id
        );
        return redirect()->route('final-checks.index')->with('success','Hasil pengecekan akhir berhasil disimpan.');
    }
}
