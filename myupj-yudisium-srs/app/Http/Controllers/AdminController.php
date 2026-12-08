<?php

namespace App\Http\Controllers;

use App\Models\AcademicRule;
use App\Models\AcademicData;
use App\Models\RequirementRule;
use App\Services\SrsActivityService;
use App\Models\ApplicationLog;
use App\Models\Course;
use App\Models\KotaGroup;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\Unit;
use App\Models\UnitApproval;
use App\Models\User;
use App\Models\YudisiumApplication;
use App\Models\YudisiumPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function users()
    {
        $users = User::with(['program','unit','roleAssignments.program','roleAssignments.unit'])->withCount('advisedStudents')->where('is_active', true)->orderBy('role')->orderBy('name')->paginate(40);
        $programs = Program::orderBy('name')->get(); $units = Unit::orderBy('name')->get();
        return view('admin.users', compact('users','programs','units'));
    }

    public function storeUser(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate([
            'name'=>['required','string','max:255'],'username'=>['required','string','max:80','unique:users,username'],
            'role'=>['required','in:dosen_pa,kaprodi,sekprodi,admin_unit,fakultas'],
            'program_id'=>['nullable','required_if:role,kaprodi,sekprodi','exists:programs,id'],
            'unit_id'=>['nullable','required_if:role,admin_unit','exists:units,id'],
        ]);
        DB::transaction(function () use ($data, $activity) {
            $user = User::create($data + ['email'=>$data['username'].'@demo.myupj.test','password'=>Hash::make('password'),'must_change_password'=>true,'is_active'=>true]);
            $user->roleAssignments()->create(['role'=>$data['role'],'program_id'=>$data['program_id'] ?? null,'unit_id'=>$data['unit_id'] ?? null]);
            $activity->audit('Membuat akun pengguna '.$user->username.' dengan peran '.$data['role'], auth()->id(), 'User', $user->id);
        });
        return back()->with('success','Akun petugas dibuat. Password awal: password (wajib diganti saat login).');
    }

    public function students(Request $request)
    {
        $students = Student::with(['program','advisor','academicData'])->when($request->filled('q'), function ($q) use ($request) {
            $term = '%'.$request->q.'%'; $q->where(fn($sub) => $sub->where('name','like',$term)->orWhere('nim','like',$term));
        })->orderBy('program_id')->orderBy('nim')->paginate(25)->withQueryString();
        $programs = Program::orderBy('name')->get();
        $periods = YudisiumPeriod::orderByDesc('created_at')->get();
        $lecturers = User::where('is_active', true)->whereHas('roleAssignments', fn($q) => $q->where('role', 'dosen_pa'))->orderBy('name')->get();
        return view('admin.students', compact('students','programs','periods','lecturers'));
    }

    public function bulkAdd(Request $request)
    {
        return redirect()->route('candidates.index', [
            'program_id' => $request->input('program_id'),
            'period_id' => $request->input('period_id'),
        ])->with('warning', 'Gunakan Manajemen Peserta Eligible agar hanya mahasiswa yang memenuhi syarat yang dapat disiapkan pengajuannya.');
    }

    public function bulkAddForProgram(Request $request)
    {
        return redirect()->route('candidates.index', [
            'period_id' => $request->input('period_id'),
        ])->with('warning', 'Pilih mahasiswa eligible terlebih dahulu pada halaman Manajemen Peserta Eligible.');
    }

    public function storeStudent(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate([
            'nim'=>['required','string','max:30','unique:students,nim'], 'name'=>['required','string','max:255'],
            'program_id'=>['required','exists:programs,id'], 'specialization'=>['nullable','string','max:120'], 'advisor_user_id'=>['nullable','exists:users,id'],
            'total_sks'=>['required','integer','min:0','max:300'], 'gpa'=>['required','numeric','min:0','max:4'],
            'birth_info'=>['nullable','string','max:255'],
        ]);
        if (!empty($data['advisor_user_id']) && !User::whereKey($data['advisor_user_id'])->where('is_active', true)->whereHas('roleAssignments', fn($q) => $q->where('role', 'dosen_pa'))->exists()) {
            return back()->withErrors(['advisor_user_id' => 'Pilih akun Dosen PA yang aktif.'])->withInput();
        }
        DB::transaction(function () use ($data, $activity) {
            $program = Program::findOrFail($data['program_id']);
            $user = User::create(['name'=>$data['name'],'username'=>$data['nim'],'email'=>$data['nim'].'@student.demo.myupj.test','password'=>Hash::make('password'),'role'=>'mahasiswa','program_id'=>$program->id,'must_change_password'=>true,'is_active'=>true]);
            $user->roleAssignments()->firstOrCreate(['role'=>'mahasiswa','program_id'=>$program->id,'unit_id'=>null]);
            $student = Student::create($data + ['user_id'=>$user->id,'program_type'=>$program->degree_level,'advisor_name'=>User::find($data['advisor_user_id'] ?? null)?->name]);
            AcademicData::create([
                'student_id' => $student->id,
                'total_sks' => $data['total_sks'],
                'grade_summary' => ['ipk' => (float) $data['gpa']],
                'course_summary' => ['note' => 'Master data awal; perlu disinkronkan dengan sumber MyUPJ/SIAKAD.'],
                'source_data' => 'Input master awal (belum disinkronkan)',
                'synced_at' => null,
            ]);
            $activity->audit('Menambahkan master mahasiswa '.$student->nim, auth()->id(), 'Student', $student->id);
        });
        return back()->with('success','Data mahasiswa berhasil ditambahkan. Akun awal menggunakan NIM dan password password.');
    }

    public function assignAdvisor(Request $request, Student $student, SrsActivityService $activity)
    {
        $data = $request->validate(['advisor_user_id' => ['nullable', 'integer', 'exists:users,id']]);
        $advisor = null;
        if (!empty($data['advisor_user_id'])) {
            $advisor = User::whereKey($data['advisor_user_id'])
                ->where('is_active', true)
                ->whereHas('roleAssignments', fn($q) => $q->where('role', 'dosen_pa'))
                ->first();
            if (!$advisor) {
                return back()->withErrors(['advisor_user_id' => 'Akun yang dipilih bukan Dosen PA aktif.'])->withInput();
            }
        }

        DB::transaction(function () use ($student, $advisor, $activity) {
            $lockedStudent = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $lockedStudent->update(['advisor_user_id' => $advisor?->id]);
            $activity->audit(
                ($advisor ? 'Menautkan Dosen PA '.$advisor->name : 'Melepas penugasan Dosen PA').' untuk mahasiswa '.$lockedStudent->nim,
                auth()->id(), 'Student', $lockedStudent->id
            );
        });

        return back()->with('success', $advisor
            ? 'Dosen PA '.$advisor->name.' berhasil ditautkan ke '.$student->name.'.'
            : 'Penugasan Dosen PA berhasil dilepas; nama pembimbing pada snapshot tetap disimpan sebagai metadata.');
    }

    public function updateStudent(Request $request, Student $student, SrsActivityService $activity)
    {
        $data = $request->validate([
            'total_sks'=>['required','integer','min:0','max:300'],
            'gpa'=>['required','numeric','min:0','max:4'],
            'study_semesters'=>['nullable','integer','min:1','max:40'],
            'source_data'=>['required','string','max:120'],
            'source_reference'=>['nullable','string','max:180'],
        ]);

        DB::transaction(function () use ($student, $data, $activity) {
            $lockedStudent = Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            // Keep a cached summary for the prototype UI, while the auditable source snapshot
            // is stored in DataAkademik as required by the class diagram.
            $lockedStudent->update([
                'total_sks' => $data['total_sks'],
                'gpa' => $data['gpa'],
                'study_semesters' => $data['study_semesters'] ?? $lockedStudent->study_semesters,
            ]);
            $period = YudisiumPeriod::where('is_active', true)->latest()->first();
            AcademicData::updateOrCreate(
                ['student_id' => $lockedStudent->id, 'period_id' => $period?->id],
                [
                    'total_sks' => $data['total_sks'],
                    'grade_summary' => [
                        'ipk' => (float) $data['gpa'],
                        'study_semesters' => $data['study_semesters'] ?? $lockedStudent->study_semesters,
                        'predicate' => $lockedStudent->graduation_predicate,
                    ],
                    'course_summary' => [
                        'reference' => $data['source_reference'] ?? null,
                        'note' => 'Ringkasan akademik dari sumber MyUPJ/SIAKAD; bukan perubahan nilai di aplikasi ini.',
                    ],
                    'source_data' => $data['source_data'],
                    'synced_at' => now(),
                ]
            );
            $activity->audit('Memperbarui snapshot DataAkademik mahasiswa '.$lockedStudent->nim, auth()->id(), 'Student', $lockedStudent->id);
        });

        return back()->with('success','Snapshot DataAkademik mahasiswa berhasil diperbarui beserta sumber dan waktu sinkronisasi.');
    }

    public function master()
    {
        $programs = Program::with('academicRule')->orderBy('name')->get();
        $groups = KotaGroup::with('courses')->orderBy('code')->get();
        $courses = Course::with('kotaGroup')->orderBy('requirement_type')->orderBy('code')->paginate(30);
        $units = Unit::withCount('users')->get();
        $periods = YudisiumPeriod::orderByDesc('created_at')->get();
        $lecturers = User::where('is_active', true)->whereHas('roleAssignments', fn($q) => $q->where('role', 'dosen_pa'))->orderBy('name')->get();
        return view('admin.master', compact('programs','groups','courses','units','lecturers','periods'));
    }

    public function updateRule(Request $request, AcademicRule $rule, SrsActivityService $activity)
    {
        $data = $request->validate([
            'is_configured'=>['required','boolean'],
            'min_sks'=>['nullable','required_if:is_configured,1','integer','min:0','max:300'],
            'min_gpa'=>['nullable','required_if:is_configured,1','numeric','min:0','max:4'],
            'kota_group_count'=>['nullable','integer','min:0','max:5'],
            'kota_min_sks'=>['nullable','integer','min:0','max:100'],
            'require_mku'=>['required','boolean'],
            'require_wajib_pilihan'=>['required','boolean'],
            'wajib_pilihan_min_courses'=>['required','integer','min:0','max:30'],
            'require_pilihan'=>['required','boolean'],
            'pilihan_min_courses'=>['required','integer','min:0','max:30'],
        ]);
        DB::transaction(function () use ($rule, $data, $activity) {
            $lockedRule = AcademicRule::query()->whereKey($rule->id)->lockForUpdate()->firstOrFail();
            $lockedRule->update($data);
            $activity->audit('Memperbarui aturan akademik '.$lockedRule->program->name, auth()->id(), 'AcademicRule', $lockedRule->id);
        });
        return back()->with('success','Aturan akademik '.$rule->program->name.' diperbarui.');
    }

    public function updateGroup(Request $request, KotaGroup $group, SrsActivityService $activity)
    {
        $data = $request->validate(['name'=>['required','string','max:150'],'is_placeholder'=>['required','boolean']]);
        DB::transaction(function () use ($group, $data, $activity) {
            $lockedGroup = KotaGroup::query()->whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedGroup->update($data);
            $activity->audit('Memperbarui pemetaan rumpun KOTA '.$lockedGroup->code, auth()->id(), 'KotaGroup', $lockedGroup->id);
        });
        return back()->with('success','Nama rumpun KOTA diperbarui.');
    }

    public function storeCourse(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate([
            'code'=>['required','string','max:40','unique:courses,code'],'name'=>['required','string','max:255'],
            'requirement_type'=>['required','in:kota,mku,wajib_pilihan,pilihan,lainnya'],
            'kota_group_id'=>['nullable','required_if:requirement_type,kota','exists:kota_groups,id'],
            'credits'=>['required','integer','min:0','max:10'],'is_required'=>['nullable','boolean'],
        ]);
        $data['is_required'] = $request->boolean('is_required'); $data['is_placeholder'] = false;
        DB::transaction(function () use ($data, $activity) {
            $course = Course::create($data);
            $activity->audit('Menambahkan pemetaan katalog mata kuliah '.$course->code, auth()->id(), 'Course', $course->id);
        });
        return back()->with('success','Mata kuliah berhasil ditambahkan ke katalog.');
    }

    public function importTranscript(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate(['transcript_file' => ['required','file','mimes:csv,txt','max:5120']]);
        $handle = fopen($data['transcript_file']->getRealPath(), 'r');
        if (!$handle) return back()->with('error', 'File CSV tidak dapat dibaca.');
        $header = fgetcsv($handle);
        $header = array_map(fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header ?: []);
        $required = ['nim','kode_mk','semester','nilai','status'];
        if (array_diff($required, $header)) { fclose($handle); return back()->with('error', 'Header CSV wajib: nim,kode_mk,semester,nilai,status.'); }
        $index = array_flip($header); $imported = 0; $skipped = 0; $touchedStudentIds = [];
        $transcriptFileName = $data['transcript_file']->getClientOriginalName();
        DB::transaction(function () use ($handle, $index, &$imported, &$skipped, &$touchedStudentIds, $activity, $transcriptFileName) {
            while (($row = fgetcsv($handle)) !== false) {
                $nim = trim((string) ($row[$index['nim']] ?? ''));
                $code = trim((string) ($row[$index['kode_mk']] ?? ''));
                $student = Student::where('nim', $nim)->first();
                $course = Course::where('code', $code)->where('is_placeholder', false)->first();
                $status = strtolower(trim((string) ($row[$index['status']] ?? '')));
                if (!$student || !$course || !in_array($status, ['lulus','tidak_lulus','sedang_diambil'], true)) { $skipped++; continue; }
                StudentCourse::updateOrCreate(
                    ['student_id'=>$student->id,'course_id'=>$course->id,'semester'=>trim((string) ($row[$index['semester']] ?? '')) ?: null],
                    ['grade'=>trim((string) ($row[$index['nilai']] ?? '')) ?: null,'completion_status'=>$status,'source'=>'myupj_snapshot_csv']
                );
                $touchedStudentIds[$student->id] = true;
                $imported++;
            }

            foreach (array_keys($touchedStudentIds) as $studentId) {
                $student = Student::with('courseResults.course')->find($studentId);
                if (!$student) continue;
                $passed = $student->courseResults->where('completion_status', 'lulus')->unique('course_id');
                $totalTranscriptSks = (int) $passed->sum(fn ($result) => (int) ($result->course?->credits ?? 0));
                $period = YudisiumPeriod::where('is_active', true)->latest()->first();
                AcademicData::updateOrCreate(
                    ['student_id' => $student->id, 'period_id' => $period?->id],
                    [
                        'total_sks' => $totalTranscriptSks,
                        'grade_summary' => ['ipk' => (float) $student->gpa, 'predicate' => $student->graduation_predicate],
                        'course_summary' => ['jumlah_mata_kuliah_lulus' => $passed->count(), 'source_file_type' => 'CSV snapshot'],
                        'source_data' => 'MyUPJ/SIAKAD · impor snapshot CSV',
                        'synced_at' => now(),
                    ]
                );
            }
            $activity->audit('Mengimpor snapshot transkrip dari MyUPJ/SIAKAD: '.$transcriptFileName.' ('.$imported.' baris)', auth()->id(), 'AcademicData', null);
        });
        fclose($handle);
        return back()->with('success', "Impor snapshot transkrip selesai: {$imported} baris mata kuliah diproses, {$skipped} baris dilewati, ".count($touchedStudentIds)." snapshot mahasiswa diperbarui. Data sumber MyUPJ tidak diubah.\n");
    }

    public function createPeriod(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:yudisium_periods,code'],
            'name' => ['required', 'string', 'max:255'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
        ]);

        DB::transaction(function () use ($request, $data, $activity) {
            $activate = $request->boolean('is_active');
            if ($activate) {
                YudisiumPeriod::query()->orderBy('id')->lockForUpdate()->get();
                YudisiumPeriod::query()->where('is_active', true)->update(['is_active' => false]);
            }

            $period = YudisiumPeriod::create($data + ['is_active' => $activate]);
            $activity->audit('Membuat periode Yudisium '.$period->name, auth()->id(), 'YudisiumPeriod', $period->id);
        });

        return back()->with('success', 'Periode Yudisium berhasil dibuat.');
    }

    public function requirements()
    {
        $programs = Program::orderBy('name')->get();
        $rules = RequirementRule::with('program')->orderBy('program_id')->orderBy('requirement_type')->orderBy('name')->paginate(40);
        $periods = YudisiumPeriod::orderByDesc('created_at')->get();
        return view('admin.requirements', compact('programs','rules','periods'));
    }

    public function storeRequirement(Request $request, SrsActivityService $activity)
    {
        $data = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'requirement_key' => ['required', 'string', 'max:60', 'unique:requirement_rules,requirement_key'],
            'name' => ['required', 'string', 'max:180'],
            'condition_text' => ['nullable', 'string', 'max:2000'],
            'document_format' => ['required', 'string', 'max:80'],
            'max_size_mb' => ['required', 'numeric', 'min:0.1', 'max:50'],
            'requirement_type' => ['required', 'in:academic,document,administrative'],
            'document_type' => ['nullable', 'required_if:requirement_type,document', 'string', 'max:40', 'regex:/^[a-z0-9][a-z0-9_-]*$/'],
            'required_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (($data['requirement_type'] ?? '') === 'document') {
            $selectedProgram = $data['program_id'] ?? null;
            $selectedSpecialization = $data['specialization'] ?? null;
            $duplicate = RequirementRule::query()->where('document_type', $data['document_type'])
                ->when($selectedProgram !== null, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('program_id')->orWhere('program_id', $selectedProgram)))
                ->when($selectedSpecialization !== null, fn ($q) => $q->where(fn ($scope) => $scope->whereNull('specialization')->orWhere('specialization', $selectedSpecialization)))
                ->exists();
            if ($duplicate) {
                return back()->withInput()->withErrors(['document_type' => 'Kode dokumen ini sudah dipakai untuk program/peminatan yang sama. Gunakan kode berbeda atau edit aturan yang sudah ada.']);
            }
        }

        $data['is_required'] = $request->boolean('is_required');
        $data['is_active'] = $request->boolean('is_active');
        $data['rule_config'] = ($data['requirement_type'] ?? '') === 'document'
            ? ['required_count' => max(1, (int) ($data['required_count'] ?? 1))]
            : null;
        unset($data['required_count']);

        DB::transaction(function () use ($data, $activity) {
            $rule = RequirementRule::create($data);
            $activity->audit('Menambahkan aturan persyaratan '.$rule->name, auth()->id(), 'RequirementRule', $rule->id);
        });
        return back()->with('success', 'Aturan persyaratan berhasil ditambahkan. Aturan baru akan tampil pada pengajuan sesuai program studi/peminatan.');
    }

    public function updateRequirement(Request $request, RequirementRule $rule, SrsActivityService $activity)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'condition_text' => ['nullable', 'string', 'max:2000'],
            'document_format' => ['required', 'string', 'max:80'],
            'max_size_mb' => ['required', 'numeric', 'min:0.1', 'max:50'],
            'required_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'is_required' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);
        unset($data['required_count']);
        DB::transaction(function () use ($rule, $data, $request, $activity) {
            $lockedRule = RequirementRule::query()->whereKey($rule->id)->lockForUpdate()->firstOrFail();
            $config = $lockedRule->rule_config ?? [];
            if ($lockedRule->requirement_type === 'document') {
                $requiredCount = $request->input('required_count', data_get($config, 'required_count', 1));
                $config['required_count'] = max(1, (int) $requiredCount);
            }
            $lockedRule->update($data + ['rule_config' => $config]);
            $activity->audit('Memperbarui aturan persyaratan '.$lockedRule->name, auth()->id(), 'RequirementRule', $lockedRule->id);
        });
        return back()->with('success', 'Aturan persyaratan berhasil diperbarui. Jumlah dokumen wajib telah disimpan.');
    }

    public function activatePeriod(YudisiumPeriod $period, SrsActivityService $activity)
    {
        DB::transaction(function () use ($period, $activity) {
            YudisiumPeriod::query()->orderBy('id')->lockForUpdate()->get();
            $lockedPeriod = YudisiumPeriod::query()->whereKey($period->id)->firstOrFail();
            YudisiumPeriod::query()->where('is_active', true)->update(['is_active' => false]);
            $lockedPeriod->update(['is_active' => true]);
            $activity->audit('Membuka periode Yudisium '.$lockedPeriod->name, auth()->id(), 'YudisiumPeriod', $lockedPeriod->id);
        });

        return back()->with('success', 'Periode '.$period->name.' sekarang aktif.');
    }

    public function closePeriod(YudisiumPeriod $period, SrsActivityService $activity)
    {
        DB::transaction(function () use ($period, $activity) {
            YudisiumPeriod::query()->orderBy('id')->lockForUpdate()->get();
            $lockedPeriod = YudisiumPeriod::query()->whereKey($period->id)->firstOrFail();
            $lockedPeriod->update(['is_active' => false]);
            $activity->audit('Menutup periode Yudisium '.$lockedPeriod->name, auth()->id(), 'YudisiumPeriod', $lockedPeriod->id);
        });

        return back()->with('success', 'Periode Yudisium berhasil ditutup.');
    }

}
