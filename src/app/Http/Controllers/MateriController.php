<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMateriRequest;
use App\Models\MataKuliah;
use App\Models\Materi;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Upload/Download controller untuk materi (P004 / P005).
 */
class MateriController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    public function store(StoreMateriRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('file');

        $materi = $mataKuliah->materi()->create([
            'minggu_ke' => $data['minggu_ke'],
            'judul_materi' => $data['judul_materi'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'file_path' => $file->store("materi/{$mataKuliah->id}", 'local'),
            'file_name' => $file->getClientOriginalName(),
        ]);

        $this->notifikasiService->notifikasiMateriBaru($materi);

        return back()->with('success', __('lms.messages.material_added'));
    }

    public function download(Materi $materi): StreamedResponse
    {
        Gate::authorize('download', $materi);
        abort_unless($materi->file_path && Storage::disk('local')->exists($materi->file_path), 404, __('lms.messages.material_not_found'));

        return Storage::disk('local')->download($materi->file_path, $materi->file_name);
    }

    public function destroy(Materi $materi): RedirectResponse
    {
        Gate::authorize('delete', $materi);

        if ($materi->file_path) {
            Storage::disk('local')->delete($materi->file_path);
        }
        $materi->delete();

        return back()->with('success', __('lms.messages.material_deleted'));
    }
}
