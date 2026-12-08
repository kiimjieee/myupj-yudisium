<?php

namespace App\Http\Controllers;

use App\Models\YudisiumApplication;
use App\Models\YudisiumPeriod;
use App\Models\YudisiumRecap;
use App\Services\SrsActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecapController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()->role === 'fakultas',403);
        $periods = YudisiumPeriod::orderByDesc('created_at')->get();
        $recaps = YudisiumRecap::with(['period','creator'])->latest('created_at_report')->paginate(15);
        return view('recaps.index',compact('periods','recaps'));
    }

    public function generate(Request $request, SrsActivityService $activity)
    {
        abort_unless(Auth::user()->role === 'fakultas', 403);
        $data = $request->validate(['period_id' => ['required', 'exists:yudisium_periods,id']]);
        $relativePath = null;

        try {
            $result = DB::transaction(function () use ($data, $activity, &$relativePath) {
                // Serialize recap creation with other period-level operations.
                $period = YudisiumPeriod::whereKey($data['period_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                // Final-check decisions also lock the application row, so this
                // snapshot cannot mix partially updated application states.
                $apps = YudisiumApplication::with(['student.program', 'finalCheck.checker'])
                    ->where('period_id', $period->id)
                    ->where('status', 'final_checked')
                    ->whereHas('finalCheck', fn ($q) => $q->where('final_status', 'layak'))
                    ->orderBy('student_id')
                    ->lockForUpdate()
                    ->get();

                if ($apps->isEmpty()) {
                    return null;
                }

                $filename = 'rekap-yudisium-' . $period->code . '-' . now()->format('Ymd-His') . '.csv';
                $relativePath = 'yudisium/recaps/' . $filename;
                $handle = fopen('php://temp', 'r+');
                if ($handle === false) {
                    throw new \RuntimeException('Tidak dapat menyiapkan berkas rekap.');
                }

                fputcsv($handle, ['NIM', 'Nama Mahasiswa', 'Program Studi', 'Periode', 'Status Pendaftaran', 'Status Pengecekan Akhir', 'Pemeriksa Akhir', 'Tanggal Pengecekan']);
                foreach ($apps as $app) {
                    fputcsv($handle, [
                        $app->student->nim,
                        $app->student->name,
                        $app->student->program->name,
                        $period->name,
                        'Terdaftar',
                        'Layak',
                        $app->finalCheck?->checker?->name,
                        $app->finalCheck?->checked_at?->format('Y-m-d H:i:s'),
                    ]);
                }
                rewind($handle);
                $csv = stream_get_contents($handle);
                fclose($handle);

                if ($csv === false || ! Storage::disk('local')->put($relativePath, "\xEF\xBB\xBF" . $csv)) {
                    throw new \RuntimeException('Gagal menyimpan berkas rekap.');
                }

                $recap = YudisiumRecap::create([
                    'period_id' => $period->id,
                    'created_by' => Auth::id(),
                    'created_at_report' => now(),
                    'document_format' => 'csv',
                    'file_path' => $relativePath,
                    'summary' => ['total_peserta' => $apps->count(), 'status' => 'final_checked_layak'],
                ]);

                $activity->audit('Membuat rekap Yudisium untuk periode ' . $period->name, Auth::id(), 'YudisiumRecap', $recap->id);

                return ['count' => $apps->count()];
            });
        } catch (Throwable $e) {
            // Filesystem writes are not rolled back by the database transaction.
            if ($relativePath !== null) {
                Storage::disk('local')->delete($relativePath);
            }
            throw $e;
        }

        if ($result === null) {
            return back()->with('error', 'Belum ada peserta yang lolos pengecekan akhir untuk direkap.');
        }

        return redirect()->route('recaps.index')->with('success', 'Rekap berhasil dibuat: ' . $result['count'] . ' peserta.');
    }

    public function download(YudisiumRecap $recap): StreamedResponse
    {
        abort_unless(Auth::user()->role === 'fakultas',403);
        abort_unless(Storage::disk('local')->exists($recap->file_path),404);
        return Storage::disk('local')->download($recap->file_path,basename($recap->file_path));
    }
}
