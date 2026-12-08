<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\UnitApproval;
use App\Models\YudisiumApplication;
use App\Models\YudisiumCandidate;
use App\Models\YudisiumPeriod;
use App\Services\AcademicEligibilityService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(AcademicEligibilityService $eligibility)
    {
        $user = Auth::user();
        $activePeriod = YudisiumPeriod::where('is_active', true)->latest()->first();
        $unreadNotifications = $user->notifications()->whereNull('read_at')->count();

        if ($user->role === 'mahasiswa') {
            $student = $user->student()->with(['program', 'applications.period', 'academicData'])->firstOrFail();
            $academicSnapshot = $activePeriod
                ? $student->academicData->firstWhere('period_id', $activePeriod->id)
                : null;
            $academicSnapshot ??= $student->academicData->sortByDesc('synced_at')->first();
            $application = $activePeriod
                ? $student->applications()->where('period_id', $activePeriod->id)->with(['documents','fulfillments.rule','reviews.reviewer','unitApprovals.unit','finalCheck'])->latest()->first()
                : $student->applications()->with(['documents','fulfillments.rule','reviews.reviewer','unitApprovals.unit','finalCheck'])->latest()->first();
            $checks = $eligibility->evaluate($student, $application, false);
            $candidate = $activePeriod ? YudisiumCandidate::where('period_id', $activePeriod->id)->where('student_id', $student->id)->first() : null;
            $canCreateApplication = $activePeriod && $activePeriod->isOpenForRegistration() && !$application && (($candidate && in_array($candidate->eligibility_status, ['eligible_source','eligible'], true)) || ($checks['configured'] && $checks['passed']));
            return view('dashboard', compact('user','activePeriod','unreadNotifications','student','academicSnapshot','application','checks','candidate','canCreateApplication'));
        }

        $applications = YudisiumApplication::query()->with(['student.program','period','finalCheck']);
        $students = Student::query();
        if (in_array($user->role, ['kaprodi','sekprodi'], true)) {
            $applications->whereHas('student', fn ($q) => $q->where('program_id', $user->program_id));
            $students->where('program_id', $user->program_id);
        } elseif ($user->role === 'dosen_pa') {
            $applications->whereHas('student', fn ($q) => $q->where('advisor_user_id', $user->id));
            $students->where('advisor_user_id', $user->id);
        } elseif ($user->role === 'admin_unit') {
            $applications->whereHas('unitApprovals', fn ($q) => $q->where('unit_id', $user->unit_id));
            $students->whereHas('applications.unitApprovals', fn ($q) => $q->where('unit_id', $user->unit_id));
        }

        $stats = [
            'mahasiswa' => (clone $students)->count(),
            'pendaftaran' => (clone $applications)->count(),
            'menunggu' => match ($user->role) {
                'dosen_pa' => (clone $applications)->where('status','dosen_pa_review')->count(),
                'kaprodi' => (clone $applications)->where('status','kaprodi_review')->count(),
                'sekprodi' => YudisiumCandidate::where('program_id',$user->program_id)->where('period_id',$activePeriod?->id)->whereIn('eligibility_status',['eligible_source','eligible'])->count(),
                'admin_unit' => UnitApproval::where('unit_id',$user->unit_id)->where('status','pending')->whereHas('application',fn($q)=>$q->where('status','unit_review'))->count(),
                'fakultas' => (clone $applications)->where('status','terdaftar')->count(),
                default => (clone $applications)->whereIn('status',['dosen_pa_review','kaprodi_review','unit_review','terdaftar'])->count(),
            },
            'terdaftar' => (clone $applications)->where('status','terdaftar')->count(),
        ];
        $recent = (clone $applications)->latest()->limit(8)->get();
        return view('dashboard', compact('user','activePeriod','unreadNotifications','stats','recent'));
    }
}
