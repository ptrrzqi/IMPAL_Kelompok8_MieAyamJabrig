<?php

namespace App\Http\Controllers;

use App\Models\ForumDiskusi;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Control layer FR-07: Forum Diskusi di dalam Mata Kuliah (P010 - P013).
 */
class ForumDiskusiController extends Controller
{
    /**
     * P010: Daftar topik diskusi pada suatu mata kuliah.
     */
    public function index(Request $request, MataKuliah $mataKuliah): View
    {
        $user = Auth::user();

        if (! $mataKuliah->canBeAccessedBy($user)) {
            return view('matakuliah.tidak-terdaftar', ['mataKuliah' => $mataKuliah]);
        }

        $mataKuliah->load('dosen');

        $q      = trim((string) $request->query('q', ''));
        $minggu = (string) $request->query('minggu', 'semua');

        $query = $mataKuliah->forumDiskusi()
            ->with(['pembuat', 'latestPost.pengirim'])
            ->withCount('posts');

        if ($q !== '') {
            $query->where(fn ($w) => $w->where('topik', 'like', "%{$q}%")->orWhere('deskripsi', 'like', "%{$q}%"));
        }

        if (ctype_digit($minggu)) {
            $query->where('minggu_ke', (int) $minggu);
        }

        $forums = $query
            ->orderByDesc('is_pinned')
            ->orderBy('minggu_ke')
            ->latest('updated_at')
            ->latest('id')
            ->get();

        $materiPerMinggu = $mataKuliah->materi()
            ->orderBy('minggu_ke')
            ->orderBy('id')
            ->get()
            ->groupBy('minggu_ke');

        $daftarMinggu = $materiPerMinggu->keys()
            ->merge($mataKuliah->tugas()->pluck('minggu_ke'))
            ->merge($mataKuliah->forumDiskusi()->whereNotNull('minggu_ke')->pluck('minggu_ke'))
            ->unique()
            ->sort()
            ->values();

        $canManage  = $mataKuliah->canBeManagedBy($user);
        $totalTopik = $mataKuliah->forumDiskusi()->count();

        return view('forum.index', compact(
            'mataKuliah',
            'forums',
            'materiPerMinggu',
            'q',
            'minggu',
            'daftarMinggu',
            'canManage',
            'totalTopik'
        ));
    }

    /**
     * P011: Membuat topik diskusi baru di dalam mata kuliah (khusus dosen pengampu / admin, wajib pilih minggu).
     */
    public function store(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($mataKuliah->canBeManagedBy($user), 403, 'Hanya dosen pengampu yang dapat membuat forum diskusi.');

        $data = $request->validate([
            'minggu_ke' => ['required', 'integer', 'min:1', 'max:16'],
            'topik'     => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [
            'minggu_ke.required' => 'Minggu perkuliahan wajib dipilih sesuai materi.',
            'minggu_ke.min'      => 'Minggu minimal 1.',
            'minggu_ke.max'      => 'Minggu maksimal 16.',
            'topik.required'     => 'Judul topik diskusi tidak boleh kosong.',
            'deskripsi.required' => 'Instruksi atau deskripsi diskusi tidak boleh kosong.',
        ]);

        $forum = $mataKuliah->forumDiskusi()->create([
            'user_id'   => $user->id,
            'minggu_ke' => (int) $data['minggu_ke'],
            'topik'     => $data['topik'],
            'deskripsi' => $data['deskripsi'],
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return redirect()
            ->route('forum.show', [$mataKuliah, $forum])
            ->with('success', 'Forum diskusi minggu ke-' . $forum->minggu_ke . ' berhasil dibuat.');
    }

    /**
     * P013: Detail topik diskusi dan daftar tanggapan/jawaban di dalam mata kuliah.
     */
    public function show(MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi): View
    {
        abort_unless((int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id, 404);

        $user = Auth::user();
        abort_unless($mataKuliah->canBeAccessedBy($user), 403, 'Anda tidak terdaftar pada mata kuliah ini.');

        $mataKuliah->load('dosen');
        $forumDiskusi->load([
            'pembuat',
            'posts' => fn ($q) => $q->with(['pengirim', 'parent.pengirim'])->orderBy('waktu_post')->orderBy('id'),
        ]);

        $materiMinggu = $forumDiskusi->minggu_ke
            ? $mataKuliah->materi()->where('minggu_ke', $forumDiskusi->minggu_ke)->orderBy('id')->get()
            : collect();

        $canManage  = $mataKuliah->canBeManagedBy($user);
        $totalTopik = $mataKuliah->forumDiskusi()->count();

        return view('forum.show', compact('mataKuliah', 'forumDiskusi', 'materiMinggu', 'canManage', 'totalTopik'));
    }

    /**
     * Moderasi: sematkan atau lepas sematan topik (Dosen pengampu / Administrator).
     */
    public function togglePin(MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi): RedirectResponse
    {
        abort_unless((int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id, 404);
        abort_unless($forumDiskusi->canBeModeratedBy(Auth::user()), 403, 'Hanya dosen pengampu atau administrator yang dapat menyematkan topik.');

        $forumDiskusi->update(['is_pinned' => ! $forumDiskusi->is_pinned]);

        $pesan = $forumDiskusi->is_pinned
            ? 'Topik diskusi berhasil disematkan.'
            : 'Sematan topik diskusi berhasil dilepas.';

        return back()->with('success', $pesan);
    }

    /**
     * Moderasi: kunci atau buka kembali topik diskusi (Dosen pengampu / Administrator).
     */
    public function toggleLock(MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi): RedirectResponse
    {
        abort_unless((int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id, 404);
        abort_unless($forumDiskusi->canBeModeratedBy(Auth::user()), 403, 'Hanya dosen pengampu atau administrator yang dapat mengunci topik.');

        $forumDiskusi->update(['is_locked' => ! $forumDiskusi->is_locked]);

        $pesan = $forumDiskusi->is_locked
            ? 'Topik diskusi berhasil dikunci.'
            : 'Topik diskusi berhasil dibuka kembali.';

        return back()->with('success', $pesan);
    }

    /**
     * Hapus topik diskusi (Administrator, Dosen pengampu, atau pembuat topik).
     */
    public function destroy(MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi): RedirectResponse
    {
        abort_unless((int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id, 404);
        abort_unless($forumDiskusi->canBeDeletedBy(Auth::user()), 403, 'Anda tidak memiliki izin untuk menghapus topik ini.');

        $forumDiskusi->delete();

        return redirect()
            ->route('forum.index', $mataKuliah)
            ->with('success', 'Topik diskusi berhasil dihapus.');
    }
}
