<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;

class GateController extends Controller
{
    private const ROLE_LABELS = [
        'mahasiswa' => 'Mahasiswa',
        'dosen_pa' => 'Dosen Pembimbing Akademik',
        'kaprodi' => 'Kaprodi',
        'sekprodi' => 'Sekprodi',
        'admin_unit' => 'Admin Unit Terkait',
        'fakultas' => 'Fakultas / Dekan',
        'admin' => 'Tim ICT',
    ];

    public function menu(Request $request)
    {
        $user = $request->user();
        return view('gate.menu', [
            'user' => $user,
            'profile' => $this->profileFor($user),
        ]);
    }

    public function roles(Request $request)
    {
        $user = $request->user();
        $assignments = $user->roleAssignments()->with(['program', 'unit'])->get();
        if ($assignments->isEmpty()) {
            $assignments = collect([(object) [
                'role' => (string) $user->getRawOriginal('role'),
                'program' => $user->program,
                'unit' => $user->unit,
                'program_id' => $user->getRawOriginal('program_id'),
                'unit_id' => $user->getRawOriginal('unit_id'),
            ]]);
        }

        $roleOptions = $assignments->map(function ($assignment) use ($user) {
            $role = $assignment->role;
            $context = match ($role) {
                'mahasiswa' => 'Akses profil, pengajuan, dan status milik sendiri',
                'dosen_pa' => 'Mahasiswa bimbingan: '.$user->advisedStudents()->count().' orang',
                'kaprodi' => 'Program Studi · '.($assignment->program?->name ?? 'Belum ditentukan'),
                'sekprodi' => 'Program Studi · '.($assignment->program?->name ?? 'Belum ditentukan'),
                'admin_unit' => 'Unit · '.($assignment->unit?->name ?? 'Belum ditentukan'),
                'fakultas' => 'Pemantauan lintas program studi',
                'admin' => 'Konfigurasi sistem dan monitoring baca-saja',
                default => 'Akses SIM Akademik',
            };
            return [
                'role' => $role,
                'label' => self::ROLE_LABELS[$role] ?? ucwords(str_replace('_', ' ', $role)),
                'context' => $context,
                'is_current' => $user->role === $role,
            ];
        })->unique('role')->values();

        return view('gate.roles', [
            'user' => $user,
            'profile' => $this->profileFor($user),
            'roleOptions' => $roleOptions,
        ]);
    }

    public function profile(Request $request)
    {
        return view('gate.profile', [
            'user' => $request->user(),
            'profile' => $this->profileFor($request->user()),
        ]);
    }

    public function enter(Request $request)
    {
        $data = $request->validate(['selected_role' => ['required', 'string', 'max:40']]);
        $user = $request->user();
        $assignment = $user->roleAssignments()->with(['program', 'unit'])->where('role', $data['selected_role'])->first();
        abort_unless($assignment, 403, 'Role tersebut tidak terdaftar pada akun Anda.');

        if ($assignment->role === 'mahasiswa' && !$user->student) {
            return redirect()->route('gate.roles')->with('warning', 'Data mahasiswa untuk akun ini belum terhubung. Hubungi BP/Admin.');
        }

        $request->session()->put([
            'active_module' => 'sim-akademik',
            'active_role' => $assignment->role,
            'active_program_id' => $assignment->program_id,
            'active_unit_id' => $assignment->unit_id,
        ]);

        return match ($assignment->role) {
            'mahasiswa' => redirect()->route('applications.index'),
            'kaprodi', 'sekprodi' => redirect()->route('candidates.index'),
            'dosen_pa' => redirect()->route('reviews.dosen_pa.index'),
            'admin_unit' => redirect()->route('units.index'),
            'fakultas' => redirect()->route('monitoring.index'),
            'admin' => redirect()->route('dashboard'),
            default => redirect()->route('dashboard'),
        };
    }

    private function profileFor(User $user): array
    {
        $role = $user->role;
        $student = $role === 'mahasiswa' ? $user->student()->with(['program', 'advisor'])->first() : null;
        $program = $user->program;
        $unit = $user->unit;

        [$label, $context] = match ($role) {
            'mahasiswa' => ['Mahasiswa', $student
                ? trim(($student->nim ?: $user->username).' · '.($student->program?->name ?? 'Program studi belum diatur'))
                : 'Data mahasiswa belum terhubung'],
            'dosen_pa' => ['Dosen Pembimbing Akademik', 'Mahasiswa bimbingan · '.$user->advisedStudents()->count().' orang'],
            'kaprodi' => ['Kaprodi', 'Program Studi · '.($program?->name ?? 'Belum ditentukan')],
            'sekprodi' => ['Sekprodi', 'Program Studi · '.($program?->name ?? 'Belum ditentukan')],
            'admin_unit' => ['Admin Unit Terkait', 'Unit · '.($unit?->name ?? 'Belum ditentukan')],
            'fakultas' => ['Fakultas / Dekan', 'Pemantauan lintas program studi'],
            'admin' => ['Tim ICT', 'Pengelolaan akun, master data, periode, dan aturan; monitoring baca-saja'],
            default => [ucwords(str_replace('_', ' ', (string) $role)), 'Akses SIM Akademik'],
        };

        return [
            'student' => $student,
            'name' => $student?->name ?? $user->name,
            'role_label' => $label,
            'context' => $context,
            'username' => $user->username,
            'program' => $student?->program?->name ?? $program?->name,
            'advisor_name' => $student?->advisor?->name ?: ($student?->advisor_name ?: null),
            'unit' => $unit?->name,
        ];
    }
}
