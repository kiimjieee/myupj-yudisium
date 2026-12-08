<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CahyonoKaprodiOnlySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $sif = Program::where('code', 'SIF')->firstOrFail();
            $user = User::where('username', 'dosen_cahyono_budy_santoso')->first();
            $oldSifHead = User::where('username', 'kaprodi_sif')->first();

            if (!$user && $oldSifHead) {
                $oldSifHead->username = 'dosen_cahyono_budy_santoso';
                $oldSifHead->save();
                $user = $oldSifHead;
            } elseif ($user && $oldSifHead && (int) $user->id !== (int) $oldSifHead->id) {
                $oldSifHead->roleAssignments()->where('role', 'kaprodi')->delete();
                $oldSifHead->forceFill(['is_active' => false])->save();
            }

            if (!$user) {
                $user = User::create([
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

            // Remove only the Dosen PA assignment; keep this account as Kaprodi SIF.
            $user->roleAssignments()->where('role', 'dosen_pa')->delete();
            $user->roleAssignments()
                ->where('role', 'kaprodi')
                ->where(function ($query) use ($sif): void {
                    $query->whereNull('program_id')->orWhere('program_id', '!=', $sif->id);
                })
                ->delete();

            $user->forceFill([
                'name' => 'Dr Cahyono Budy Santoso, S.T., M.M.S.I.',
                'email' => 'dosen_cahyono_budy_santoso@demo.myupj.test',
                'role' => 'kaprodi',
                'program_id' => $sif->id,
                'unit_id' => null,
                'is_active' => true,
            ])->save();

            $user->roleAssignments()->firstOrCreate([
                'role' => 'kaprodi',
                'program_id' => $sif->id,
                'unit_id' => null,
            ]);
        });

        $this->command?->info('Pak Cahyono sekarang hanya memiliki role Kaprodi Sistem Informasi.');
        $this->command?->info('Role Dosen PA dihapus dari akun Pak Cahyono.');
    }
}
