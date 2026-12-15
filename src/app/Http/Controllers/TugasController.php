<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTugasRequest;
use App\Models\MataKuliah;
use App\Models\Tugas;
use App\Models\User;
use App\Models\UserCourseAccess;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TugasController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /** P004: dosen menambah tugas. */
    public function store(StoreTugasRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $data = $request->validated();

        $tugas = $mataKuliah->tugas()->make(collect($data)->except('lampiran')->all());
        if ($request->hasFile('lampiran')) {
            $tugas->file_lampiran = $request->file('lampiran')->store("tugas/{$mataKuliah->id}", 'local');
            $tugas->nama_lampiran = $request->file('lampiran')->getClientOriginalName();
        }
        $tugas->save();

        // progress mahasiswa berubah karena total tugas bertambah
        $mataKuliah->recalculateAllProgress();

        /** @var User $user */
        $user = Auth::user();
        $this->notifikasiService->notifikasiTugasBaru($tugas, $user);

        return back()->with('success', __('lms.messages.task_added'));
    }

    /** P006: detail tugas + form submission (mahasiswa) / daftar pengumpulan & penilaian (dosen). */
    public function show(Tugas $tugas): View
    {
        Gate::authorize('view', $tugas);

        /** @var User $user */
        $user = Auth::user();
        $mk = $tugas->mataKuliah;

        UserCourseAccess::touchAccess($user, $mk);

        $canManage = Gate::allows('manage', $mk);
        $submission = $tugas->pengumpulan()->where('mahasiswa_id', $user->id)->first();

        $daftar = collect();
        if ($canManage) {
            $kumpul = $tugas->pengumpulan()->get()->keyBy('mahasiswa_id');
            $daftar = $mk->mahasiswa()->orderBy('name')->get()
                ->map(fn ($m) => ['mahasiswa' => $m, 'pengumpulan' => $kumpul->get($m->id)]);
        }

        return view('tugas.show', compact('tugas', 'mk', 'canManage', 'submission', 'daftar'));
    }

    public function lampiran(Tugas $tugas): StreamedResponse
    {
        Gate::authorize('view', $tugas);
        abort_unless($tugas->file_lampiran && Storage::disk('local')->exists($tugas->file_lampiran), 404);

        return Storage::disk('local')->download($tugas->file_lampiran, $tugas->nama_lampiran);
    }

    public function destroy(Tugas $tugas): RedirectResponse
    {
        Gate::authorize('delete', $tugas);

        $mk = $tugas->mataKuliah;

        foreach ($tugas->pengumpulan as $p) {
            Storage::disk('local')->delete($p->file_tugas);
        }
        if ($tugas->file_lampiran) {
            Storage::disk('local')->delete($tugas->file_lampiran);
        }
        $tugas->delete();

        $mk->recalculateAllProgress();

        return redirect()->route('matakuliah.show', $mk)->with('success', __('lms.messages.task_deleted'));
    }
}
