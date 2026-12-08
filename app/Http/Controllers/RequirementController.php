<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\RequirementRule;
use App\Models\YudisiumPeriod;
use App\Services\AcademicEligibilityService;
use Illuminate\Support\Facades\Auth;

class RequirementController extends Controller
{
    public function show(AcademicEligibilityService $eligibility)
    {
        $user = Auth::user();
        $student = null;
        if ($user->role === 'mahasiswa') {
            $student = $user->student()->with(['program', 'academicData'])->firstOrFail();
            $program = $student->program;
            $specialization = $student->specialization;
            $check = $eligibility->evaluate($student, null, false);
        } else {
            abort_unless(in_array($user->role, ['kaprodi', 'sekprodi'], true), 403);
            $program = Program::findOrFail($user->program_id);
            $specialization = null;
            $check = null;
        }

        $period = YudisiumPeriod::where('is_active', true)->latest()->first();
        $rules = RequirementRule::where('is_active', true)
            ->where(function ($query) use ($program) { $query->whereNull('program_id')->orWhere('program_id', $program->id); })
            ->where(function ($query) use ($specialization) { $query->whereNull('specialization')->orWhere('specialization', $specialization); })
            ->orderBy('requirement_type')->orderBy('name')->get();

        return view('requirements.show', compact('student', 'program', 'specialization', 'period', 'rules', 'check'));
    }
}
