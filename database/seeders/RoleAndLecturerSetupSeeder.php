<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\Student;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RoleAndLecturerSetupSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // Backfill role assignments for accounts created after the migration or by older seeders.
            User::orderBy('id')->get()->each(function (User $user): void {
                $rawRole = (string) $user->getRawOriginal('role');
                if ($rawRole === '') return;
                $user->roleAssignments()->firstOrCreate([
                    'role' => $rawRole,
                    'program_id' => $user->getRawOriginal('program_id'),
                    'unit_id' => $user->getRawOriginal('unit_id'),
                ]);
            });

            // Prodi placeholder accounts are removed from ICT management and disabled for login.
            $prodiAccounts = User::where('role', 'prodi')->orWhere('username', 'like', 'prodi\_%')->get();
            foreach ($prodiAccounts as $account) {
                $account->roleAssignments()->where('role', 'prodi')->delete();
                $remainingRole = $account->roleAssignments()->orderBy('id')->first();
                if ($remainingRole) {
                    $account->forceFill([
                        'role' => $remainingRole->role,
                        'program_id' => $remainingRole->program_id,
                        'unit_id' => $remainingRole->unit_id,
                        'is_active' => true,
                    ])->save();
                } else {
                    $account->forceFill(['is_active' => false])->save();
                }
            }

            // Keep only the three active service units selected for this prototype.
            $obsoleteCodes = ['FTD', 'TLC', 'JCAL', 'SKBP', 'KTI_KP', 'KTI_TA', 'PAS_FOTO'];
            $obsoleteUsernames = ['admin_ftd', 'admin_tlc', 'admin_jcal', 'admin_skbp', 'admin_kti_kp', 'admin_kti_ta', 'admin_pas_foto'];
            User::whereIn('username', $obsoleteUsernames)->delete();
            Unit::whereIn('code', $obsoleteCodes)->delete();

            // Disable legacy lecturer username variants that are not generated from the current 63-row cohort.
            // Keep their rows for audit references, but remove their Dosen PA permission and ICT visibility.
            $obsoleteLecturerAliases = [
                'dosen_dr_rufman_iman_akbar_effendi_s_e_m_kom_',
                'dosen_prof_dr_ir_agustinus_agus_setiawan_s_t_',
                'dosen_dr_rufman_iman_akbar_effendi_s_e_m_kom__33343',
                'dosen_ar_melania_lidwina_pandiangan_s_t_m_t_i',
                'dosen_drs_johannes_hamonangan_siregar_m_ed_ph',
            ];
            foreach (User::whereIn('username', $obsoleteLecturerAliases)->get() as $legacyLecturer) {
                $legacyLecturer->roleAssignments()->where('role', 'dosen_pa')->delete();
                $remainingRole = $legacyLecturer->roleAssignments()->orderBy('id')->first();
                if ($remainingRole) {
                    $legacyLecturer->forceFill([
                        'role' => $remainingRole->role,
                        'program_id' => $remainingRole->program_id,
                        'unit_id' => $remainingRole->unit_id,
                        'is_active' => true,
                    ])->save();
                } else {
                    $legacyLecturer->forceFill(['is_active' => false])->save();
                }
            }

            // Build lecturer accounts only from the exact 63 source rows loaded by DatabaseSeeder.
            // This prevents unrelated/manual students in an existing local database from creating extra demo accounts.
            $sourcePath = __DIR__.'/data/calon_yudisium_2025_2.json';
            $allRecords = json_decode(file_get_contents($sourcePath), true, 512, JSON_THROW_ON_ERROR);
            $sampleNims = collect($allRecords)
                ->groupBy('program_code')
                ->flatMap(fn ($group) => $group->take(10))
                ->pluck('nim')
                ->map(fn ($nim) => (string) $nim)
                ->all();
            $sampleStudents = Student::whereIn('nim', $sampleNims)->whereNotNull('advisor_name')->orderBy('advisor_name')->get();

            $advisors = [];
            foreach ($sampleStudents as $student) {
                $name = trim((string) $student->advisor_name);
                if ($name === '') continue;
                $key = $this->advisorKey($name);
                $advisors[$key] ??= $name;
            }

            $advisorUsers = [];
            foreach ($advisors as $key => $name) {
                $username = 'dosen_'.str_replace('-', '_', Str::slug($key));
                $user = User::updateOrCreate(['username' => $username], [
                    'name' => $name,
                    'email' => $username.'@demo.myupj.test',
                    'password' => Hash::make('password'),
                    'role' => 'dosen_pa',
                    'program_id' => null,
                    'unit_id' => null,
                    'must_change_password' => false,
                    'is_active' => true,
                ]);
                $user->roleAssignments()->firstOrCreate([
                    'role' => 'dosen_pa', 'program_id' => null, 'unit_id' => null,
                ]);
                $advisorUsers[$key] = $user;
            }

            // Connect only the same 63 prototype students whose advisor name is present in the workbook.
            $sampleStudents->each(function (Student $student) use ($advisorUsers): void {
                $advisor = $advisorUsers[$this->advisorKey((string) $student->advisor_name)] ?? null;
                if ($advisor && (int) $student->advisor_user_id !== (int) $advisor->id) {
                    $student->update(['advisor_user_id' => $advisor->id]);
                }
            });

            $sif = Program::where('code', 'SIF')->firstOrFail();
            $tsp = Program::where('code', 'TSP')->firstOrFail();

            // Pak Cahyono is a lecturer by profession, but in this application he only has
            // the Kaprodi role for Sistem Informasi. Do NOT assign the Dosen PA role.
            // Reuse the former generic Kaprodi SIF account ID to preserve audit references.
            $pakCahyono = User::where('username', 'dosen_cahyono_budy_santoso')->first();
            $oldSifHead = User::where('username', 'kaprodi_sif')->first();
            if (!$pakCahyono && $oldSifHead) {
                $oldSifHead->username = 'dosen_cahyono_budy_santoso';
                $oldSifHead->save();
                $pakCahyono = $oldSifHead;
            } elseif ($pakCahyono && $oldSifHead && (int) $pakCahyono->id !== (int) $oldSifHead->id) {
                // Keep audit references but prevent a duplicate generic Kaprodi SIF login.
                $oldSifHead->roleAssignments()->where('role', 'kaprodi')->delete();
                $oldSifHead->forceFill(['is_active' => false])->save();
            }
            if (!$pakCahyono) {
                $pakCahyono = User::create([
                    'username' => 'dosen_cahyono_budy_santoso',
                    'name' => 'Dr Cahyono Budy Santoso, S.T., M.M.S.I.',
                    'email' => 'dosen_cahyono_budy_santoso@demo.myupj.test',
                    'password' => Hash::make('password'),
                    'role' => 'kaprodi',
                    'program_id' => $sif->id,
                    'unit_id' => null,
                    'must_change_password' => false,
                    'is_active' => true,
                ]);
            }
            $pakCahyono->roleAssignments()->where('role', 'dosen_pa')->delete();
            $pakCahyono->roleAssignments()
                ->where('role', 'kaprodi')
                ->where(function ($query) use ($sif): void {
                    $query->whereNull('program_id')->orWhere('program_id', '!=', $sif->id);
                })
                ->delete();
            $pakCahyono->forceFill([
                'name' => 'Dr Cahyono Budy Santoso, S.T., M.M.S.I.',
                'email' => 'dosen_cahyono_budy_santoso@demo.myupj.test',
                'role' => 'kaprodi',
                'program_id' => $sif->id,
                'unit_id' => null,
                'is_active' => true,
            ])->save();
            $pakCahyono->roleAssignments()->firstOrCreate([
                'role' => 'kaprodi', 'program_id' => $sif->id, 'unit_id' => null,
            ]);

            // Give Kaprodi Teknik Sipil the real name supplied by the project owner.
            $pakTri = User::where('username', 'kaprodi_tsp')->first();
            if (!$pakTri) {
                $pakTri = User::create([
                    'username' => 'kaprodi_tsp',
                    'name' => 'Dr. Tri Nugraha Adikesuma, ST., M.T.',
                    'email' => 'kaprodi_tsp@demo.myupj.test',
                    'password' => Hash::make('password'),
                    'role' => 'kaprodi',
                    'program_id' => $tsp->id,
                    'unit_id' => null,
                    'must_change_password' => false,
                    'is_active' => true,
                ]);
            }
            $pakTri->forceFill([
                'name' => 'Dr. Tri Nugraha Adikesuma, ST., M.T.',
                'role' => 'kaprodi',
                'program_id' => $tsp->id,
                'unit_id' => null,
                'is_active' => true,
            ])->save();
            $pakTri->roleAssignments()->firstOrCreate([
                'role' => 'kaprodi', 'program_id' => $tsp->id, 'unit_id' => null,
            ]);
        });

        $this->command?->info('Role Prodi placeholder dinonaktifkan; daftar ICT kini menampilkan akun Dosen PA.');
        $this->command?->info('Akun Dosen PA dibuat dari nama pembimbing pada workbook, lalu ditautkan ke mahasiswa sampel yang sesuai.');
        $this->command?->info('Pak Cahyono hanya memiliki role Kaprodi Sistem Informasi; role Dosen PA tidak diberikan.');
        $this->command?->info('Kaprodi Teknik Sipil diperbarui menjadi Dr. Tri Nugraha Adikesuma, ST., M.T.');
    }

    private function advisorKey(string $name): string
    {
        return Str::slug(trim($name));
    }
}
