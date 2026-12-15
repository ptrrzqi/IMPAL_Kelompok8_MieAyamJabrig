<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradePengumpulanRequest;
use App\Http\Requests\StorePengumpulanRequest;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Add Submission (P006) + penilaian tugas oleh dosen.
 */
class PengumpulanTugasController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    public function store(StorePengumpulanRequest $request, Tugas $tugas): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $mk = $tugas->mataKuliah;

        if ($tugas->isBelumDibuka()) {
            return back()->withErrors(['file' => __('lms.messages.task_not_open')]);
        }
        if ($tugas->isLewatDeadline()) {
            return back()->withErrors(['file' => __('lms.messages.task_past_deadline')]);
        }

        $existing = $tugas->pengumpulan()->where('mahasiswa_id', $user->id)->first();
        if ($existing?->nilai !== null) {
            return back()->withErrors(['file' => __('lms.messages.task_already_graded')]);
        }

        if ($existing) {
            Storage::disk('local')->delete($existing->file_tugas);
        }

        $file = $request->file('file');
        $pengumpulan = PengumpulanTugas::updateOrCreate(
            ['tugas_id' => $tugas->id, 'mahasiswa_id' => $user->id],
            [
                'file_tugas' => $file->store("pengumpulan/{$tugas->id}", 'local'),
                'nama_file' => $file->getClientOriginalName(),
                'catatan' => $request->validated('catatan'),
                'waktu_kumpul' => now(),
            ]
        );

        $mk->recalculateProgress($user);

        // Kirim konfirmasi pengumpulan hanya ke mahasiswa (tidak spam dosen)
        $this->notifikasiService->notifikasiPengumpulanTugas($pengumpulan, $existing !== null);

        return back()->with('success', $existing ? __('lms.messages.submission_updated') : __('lms.messages.submission_created'));
    }

    public function download(PengumpulanTugas $pengumpulan): StreamedResponse
    {
        Gate::authorize('download', $pengumpulan);
        abort_unless(Storage::disk('local')->exists($pengumpulan->file_tugas), 404);

        return Storage::disk('local')->download($pengumpulan->file_tugas, $pengumpulan->nama_file);
    }

    public function nilai(GradePengumpulanRequest $request, PengumpulanTugas $pengumpulan): RedirectResponse
    {
        $pengumpulan->update($request->validated());

        $this->notifikasiService->notifikasiPenilaianTugas($pengumpulan->refresh());

        return back()->with('success', __('lms.messages.grade_saved', ['name' => $pengumpulan->mahasiswa->name]));
    }
}
