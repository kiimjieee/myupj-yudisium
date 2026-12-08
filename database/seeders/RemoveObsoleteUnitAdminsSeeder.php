<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-time cleanup for existing local prototypes.
 * Keeps KEUANGAN, BIRO_PENDIDIKAN and UMUM as active unit approval stages.
 * Deleting obsolete units cascades only their unit_approvals; student workbook
 * snapshots and historical checklist flags are deliberately retained.
 */
class RemoveObsoleteUnitAdminsSeeder extends Seeder
{
    public function run(): void
    {
        $obsoleteUnitCodes = ['FTD', 'TLC', 'JCAL', 'SKBP', 'KTI_KP', 'KTI_TA', 'PAS_FOTO'];
        $obsoleteUsernames = ['admin_ftd', 'admin_tlc', 'admin_jcal', 'admin_skbp', 'admin_kti_kp', 'admin_kti_ta', 'admin_pas_foto'];

        DB::transaction(function () use ($obsoleteUnitCodes, $obsoleteUsernames): void {
            User::whereIn('username', $obsoleteUsernames)->delete();
            Unit::whereIn('code', $obsoleteUnitCodes)->delete();
        });

        $this->command?->info('Akun Admin FTD, TLC, JCAL, SKBP, KTI KP, KTI TA, dan Layanan Pas Foto sudah dihapus.');
        $this->command?->info('Tahap validasi aktif sekarang: Biro Keuangan, Biro Pendidikan, dan Biro Umum.');
        $this->command?->info('Data mahasiswa dan dokumen pengajuan tidak dihapus. Approval dari tujuh unit yang dinonaktifkan dihapus; snapshot checklist historis workbook tetap tersimpan.');
    }
}
