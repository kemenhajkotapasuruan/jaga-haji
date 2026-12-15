<?php

namespace App\Http\Controllers;

use App\Models\MahramMerger;
use App\Models\Pilgrim;
use Illuminate\Http\Request;

class PublicStatusController extends Controller
{
    public function index()
    {
        return view('public.cek-status');
    }

    public function check(Request $request)
    {
        $validated = $request->validate([
            'no_porsi' => ['required', 'string', 'min:8', 'max:20'],
            'birth_date' => ['required', 'date'],
        ], [
            'no_porsi.required' => 'Nomor Porsi wajib diisi.',
            'birth_date.required' => 'Tanggal Lahir wajib diisi untuk verifikasi.',
        ]);

        $noPorsi = preg_replace('/\D+/', '', $validated['no_porsi']);

        $pilgrim = Pilgrim::with([
            'district',
            'subdistrict',
            'enrollments' => fn ($q) => $q->with(['hajjSeason', 'kbihu', 'healthRecord', 'payment', 'document', 'kloterRef', 'openMitigationCases'])->latest('id'),
        ])
            ->where('no_porsi', $noPorsi)
            ->whereDate('birth_date', $validated['birth_date'])
            ->first();

        if (! $pilgrim) {
            return back()
                ->withInput()
                ->withErrors(['no_porsi' => 'Data tidak ditemukan. Pastikan Nomor Porsi dan Tanggal Lahir sesuai dengan bukti pendaftaran haji Anda.']);
        }

        $enrollment = $pilgrim->enrollments->first();
        $merger = MahramMerger::where('merged_no_porsi', $pilgrim->no_porsi)
            ->when($enrollment?->hajj_season_id, fn ($q, $sid) => $q->where('hajj_season_id', $sid))
            ->latest('id')
            ->first();

        return view('public.cek-status', [
            'pilgrim' => $pilgrim,
            'enrollment' => $enrollment,
            'merger' => $merger,
        ]);
    }
}
