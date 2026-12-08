<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\YudisiumApplication;
use App\Models\YudisiumPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless(in_array($user->role,['mahasiswa','kaprodi','sekprodi','fakultas','admin'],true),403);
        $periods = YudisiumPeriod::orderByDesc('created_at')->get();
        $programs = $user->role === 'admin' || $user->role === 'fakultas'
            ? Program::orderBy('name')->get()
            : Program::whereKey($user->program_id ?? $user->student?->program_id)->get();

        $query = YudisiumApplication::with(['student.program','period','reviews.reviewer','unitApprovals.unit','finalCheck.checker']);
        if (in_array($user->role,['kaprodi','sekprodi'],true)) {
            $query->whereHas('student',fn($q)=>$q->where('program_id',$user->program_id));
        } elseif ($user->role === 'mahasiswa') {
            $studentId = $user->student?->id;
            abort_unless($studentId, 403);
            $query->where('student_id', $studentId);
        }
        if ($request->filled('period_id')) $query->where('period_id',$request->integer('period_id'));
        if ($request->filled('program_id') && in_array($user->role,['admin','fakultas'],true)) {
            $query->whereHas('student',fn($q)=>$q->where('program_id',$request->integer('program_id')));
        }
        if ($request->filled('status')) $query->where('status',$request->string('status'));
        $applications = $query->latest()->paginate(20)->withQueryString();
        $summaryQuery = YudisiumApplication::query();
        if (in_array($user->role,['kaprodi','sekprodi'],true)) $summaryQuery->whereHas('student',fn($q)=>$q->where('program_id',$user->program_id));
        elseif ($user->role === 'mahasiswa') $summaryQuery->where('student_id', $user->student?->id);
        if ($request->filled('period_id')) $summaryQuery->where('period_id',$request->integer('period_id'));
        if ($request->filled('program_id') && in_array($user->role,['admin','fakultas'],true)) {
            $summaryQuery->whereHas('student',fn($q)=>$q->where('program_id',$request->integer('program_id')));
        }
        $summary = [
            'total'=>(clone $summaryQuery)->count(),
            'draft'=>(clone $summaryQuery)->where('status','draft')->count(),
            'verification'=>(clone $summaryQuery)->whereIn('status',['dosen_pa_review','kaprodi_review','unit_review'])->count(),
            'registered'=>(clone $summaryQuery)->where('status','terdaftar')->count(),
            'final'=>(clone $summaryQuery)->where('status','final_checked')->count(),
        ];
        return view('monitoring.index',compact('applications','periods','programs','summary'));
    }
}
