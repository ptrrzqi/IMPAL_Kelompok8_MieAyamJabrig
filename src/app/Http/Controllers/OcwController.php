<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveOcwRequest;
use App\Models\OcwBab;
use App\Models\OpenCourseWare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Control layer FR-08: OpenCourseWare (OCW) — SearchOCW, DownloadMateri, UploadMateriOCW (P003 - P005).
 */
class OcwController extends Controller
{
    /**
     * P003: Katalog publik materi OCW dengan pencarian dan empty state.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $query = OpenCourseWare::query()
            ->with('pembuat')
            ->withCount('bab')
            ->latest('created_at')
            ->latest('id');

        if ($q !== '') {
            $query->where(function ($builder) use ($q): void {
                $builder
                    ->where('judul_materi', 'like', "%{$q}%")
                    ->orWhere('judul_materi_en', 'like', "%{$q}%")
                    ->orWhere('pengantar', 'like', "%{$q}%")
                    ->orWhere('pengantar_en', 'like', "%{$q}%")
                    ->orWhereHas('bab', fn ($babQuery) => $babQuery
                        ->where('judul_bab', 'like', "%{$q}%")
                        ->orWhere('judul_bab_en', 'like', "%{$q}%"));
            });
        }

        $materials = $query->get();
        $totalMaterials = OpenCourseWare::count();
        $canManage = Auth::user()?->isAdmin() ?? false;

        return view('ocw.index', compact('materials', 'q', 'totalMaterials', 'canManage'));
    }

    /**
     * P004: Halaman detail materi OCW beserta daftar bab dan opsi unduh per bab.
     */
    public function show(OpenCourseWare $ocw): View
    {
        $ocw->load(['pembuat', 'bab']);
        $canManage = $ocw->canBeManagedBy(Auth::user());

        return view('ocw.show', compact('ocw', 'canManage'));
    }

    /**
     * Menyajikan gambar banner OCW dari storage lokal tanpa ketergantungan symlink.
     */
    public function banner(OpenCourseWare $ocw): StreamedResponse
    {
        abort_unless($ocw->banner_img && Storage::disk('local')->exists($ocw->banner_img), 404);

        return Storage::disk('local')->response($ocw->banner_img);
    }

    /**
     * DownloadMateri: Mengunduh berkas materi pada bab OCW tertentu (terbuka untuk publik).
     */
    public function download(OpenCourseWare $ocw, OcwBab $bab): StreamedResponse
    {
        abort_unless((int) $bab->ocw_id === (int) $ocw->id, 404);
        abort_unless($bab->file_path && Storage::disk('local')->exists($bab->file_path), 404, __('lms.ocw.file_not_found'));

        return Storage::disk('local')->download(
            $bab->file_path,
            $bab->nama_file ?? basename($bab->file_path)
        );
    }

    /**
     * P005: Form unggah materi OCW (khusus Administrator).
     */
    public function create(): View
    {
        Gate::authorize('manage', OpenCourseWare::class);

        return view('ocw.form', ['ocw' => null]);
    }

    /**
     * UploadMateriOCW: Menyimpan materi OCW baru beserta banner dan daftar bab.
     */
    public function store(SaveOcwRequest $request): RedirectResponse
    {
        $data = $request->validated();
        /** @var UploadedFile|null $bannerFile */
        $bannerFile = $request->file('banner_img');

        $ocw = DB::transaction(function () use ($request, $data, $bannerFile): OpenCourseWare {
            $ocw = OpenCourseWare::create([
                'user_id' => Auth::id(),
                'judul_materi' => $data['judul_materi'],
                'judul_materi_en' => $data['judul_materi_en'] ?? null,
                'pengantar' => $data['pengantar'],
                'pengantar_en' => $data['pengantar_en'] ?? null,
                'banner_img' => $bannerFile?->store('ocw/banners', 'local'),
            ]);

            $order = 1;
            foreach ($data['bab'] as $key => $babInput) {
                $file = $request->file("bab.{$key}.file");
                $filePath = $file instanceof UploadedFile ? $file->store("ocw/files/{$ocw->id}", 'local') : null;
                $namaFile = $file instanceof UploadedFile ? $file->getClientOriginalName() : null;

                $ocw->bab()->create([
                    'urutan' => $order++,
                    'judul_bab' => $babInput['judul_bab'],
                    'judul_bab_en' => $babInput['judul_bab_en'] ?? null,
                    'deskripsi_bab' => $babInput['deskripsi_bab'] ?? null,
                    'deskripsi_bab_en' => $babInput['deskripsi_bab_en'] ?? null,
                    'file_path' => $filePath,
                    'nama_file' => $namaFile,
                ]);
            }

            return $ocw;
        });

        return redirect()
            ->route('ocw.show', $ocw)
            ->with('success', __('lms.ocw.created'));
    }

    /**
     * P005: Form perbarui materi OCW (khusus Administrator).
     */
    public function edit(OpenCourseWare $ocw): View
    {
        Gate::authorize('manage', OpenCourseWare::class);
        $ocw->load('bab');

        return view('ocw.form', compact('ocw'));
    }

    /**
     * Memperbarui materi OCW, gambar banner, dan sinkronisasi bab (tambah/ubah/hapus).
     */
    public function update(SaveOcwRequest $request, OpenCourseWare $ocw): RedirectResponse
    {
        $data = $request->validated();
        /** @var UploadedFile|null $bannerFile */
        $bannerFile = $request->file('banner_img');
        $removeBanner = $request->boolean('remove_banner');
        $filesToDelete = [];

        DB::transaction(function () use ($request, $data, $ocw, $bannerFile, $removeBanner, &$filesToDelete): void {
            $bannerPath = $ocw->banner_img;

            if ($bannerFile instanceof UploadedFile) {
                if ($ocw->banner_img) {
                    $filesToDelete[] = $ocw->banner_img;
                }
                $bannerPath = $bannerFile->store('ocw/banners', 'local');
            } elseif ($removeBanner && $ocw->banner_img) {
                $filesToDelete[] = $ocw->banner_img;
                $bannerPath = null;
            }

            $ocw->update([
                'judul_materi' => $data['judul_materi'],
                'judul_materi_en' => $data['judul_materi_en'] ?? null,
                'pengantar' => $data['pengantar'],
                'pengantar_en' => $data['pengantar_en'] ?? null,
                'banner_img' => $bannerPath,
            ]);

            $existingChapters = $ocw->bab()->get()->keyBy('id');
            $keptIds = [];

            $order = 1;
            foreach ($data['bab'] as $key => $babInput) {
                $chapterId = isset($babInput['id']) && is_numeric($babInput['id']) ? (int) $babInput['id'] : null;
                /** @var OcwBab|null $chapter */
                $chapter = $chapterId !== null ? $existingChapters->get($chapterId) : null;
                $file = $request->file("bab.{$key}.file");

                if ($chapter !== null) {
                    $filePath = $chapter->file_path;
                    $namaFile = $chapter->nama_file;

                    if ($file instanceof UploadedFile) {
                        if ($chapter->file_path) {
                            $filesToDelete[] = $chapter->file_path;
                        }
                        $filePath = $file->store("ocw/files/{$ocw->id}", 'local');
                        $namaFile = $file->getClientOriginalName();
                    }

                    $chapter->update([
                        'urutan' => $order++,
                        'judul_bab' => $babInput['judul_bab'],
                        'judul_bab_en' => $babInput['judul_bab_en'] ?? null,
                        'deskripsi_bab' => $babInput['deskripsi_bab'] ?? null,
                        'deskripsi_bab_en' => $babInput['deskripsi_bab_en'] ?? null,
                        'file_path' => $filePath,
                        'nama_file' => $namaFile,
                    ]);
                    $keptIds[] = $chapter->id;
                } else {
                    $filePath = $file instanceof UploadedFile ? $file->store("ocw/files/{$ocw->id}", 'local') : null;
                    $namaFile = $file instanceof UploadedFile ? $file->getClientOriginalName() : null;

                    $created = $ocw->bab()->create([
                        'urutan' => $order++,
                        'judul_bab' => $babInput['judul_bab'],
                        'judul_bab_en' => $babInput['judul_bab_en'] ?? null,
                        'deskripsi_bab' => $babInput['deskripsi_bab'] ?? null,
                        'deskripsi_bab_en' => $babInput['deskripsi_bab_en'] ?? null,
                        'file_path' => $filePath,
                        'nama_file' => $namaFile,
                    ]);
                    $keptIds[] = $created->id;
                }
            }

            foreach ($existingChapters as $existingChapter) {
                if (! in_array($existingChapter->id, $keptIds, true)) {
                    if ($existingChapter->file_path) {
                        $filesToDelete[] = $existingChapter->file_path;
                    }
                    $existingChapter->delete();
                }
            }
        });

        foreach ($filesToDelete as $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->route('ocw.show', $ocw)
            ->with('success', __('lms.ocw.updated'));
    }

    /**
     * Menghapus materi OCW beserta banner dan berkas seluruh bab (khusus Administrator).
     */
    public function destroy(OpenCourseWare $ocw): RedirectResponse
    {
        Gate::authorize('manage', OpenCourseWare::class);

        $ocw->load('bab');
        $filesToDelete = [];

        if ($ocw->banner_img) {
            $filesToDelete[] = $ocw->banner_img;
        }
        foreach ($ocw->bab as $chapter) {
            if ($chapter->file_path) {
                $filesToDelete[] = $chapter->file_path;
            }
        }

        $ocw->delete();

        foreach ($filesToDelete as $path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()
            ->route('ocw.index')
            ->with('success', __('lms.ocw.deleted'));
    }
}
