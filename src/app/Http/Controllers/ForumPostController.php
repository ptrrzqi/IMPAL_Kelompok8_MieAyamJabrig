<?php

namespace App\Http\Controllers;

use App\Models\ForumDiskusi;
use App\Models\ForumPost;
use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Control layer DPPL #7: ForumPostController (kirim balasan & moderasi pesan).
 */
class ForumPostController extends Controller
{
    /**
     * P011 / P013: Mengirim pesan atau balasan pada topik forum mata kuliah.
     */
    public function store(Request $request, MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi): RedirectResponse
    {
        abort_unless((int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id, 404);

        $user = Auth::user();
        abort_unless($mataKuliah->canBeAccessedBy($user), 403, 'Anda tidak terdaftar pada mata kuliah ini.');

        if ($forumDiskusi->is_locked) {
            return back()->withErrors([
                'isi_pesan' => 'Topik diskusi ini telah dikunci sehingga tidak dapat menerima balasan baru.',
            ]);
        }

        $data = $request->validate([
            'isi_pesan' => ['required', 'string', 'max:5000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('forum_post', 'id')->where('forum_id', $forumDiskusi->id),
            ],
        ], [
            'isi_pesan.required' => 'Isi pesan tidak boleh kosong.',
            'parent_id.exists'   => 'Pesan yang dibalas tidak ditemukan pada topik ini.',
        ]);

        $post = $forumDiskusi->posts()->create([
            'pengirim_id' => $user->id,
            'parent_id'   => $data['parent_id'] ?? null,
            'isi_pesan'   => $data['isi_pesan'],
            'waktu_post'  => now(),
        ]);

        $forumDiskusi->touch();

        return redirect(route('forum.show', [$mataKuliah, $forumDiskusi]) . '#post-' . $post->id)
            ->with('success', 'Pesan berhasil dikirim ke forum diskusi.');
    }

    /**
     * Moderasi / hapus pesan (Administrator, Dosen pengampu, atau pengirim pesan).
     */
    public function destroy(MataKuliah $mataKuliah, ForumDiskusi $forumDiskusi, ForumPost $forumPost): RedirectResponse
    {
        abort_unless(
            (int) $forumDiskusi->matakuliah_id === (int) $mataKuliah->id
            && (int) $forumPost->forum_id === (int) $forumDiskusi->id,
            404
        );

        abort_unless($forumPost->canBeDeletedBy(Auth::user()), 403, 'Anda tidak memiliki izin untuk menghapus pesan ini.');

        $forumPost->delete();

        return back()->with('success', 'Pesan berhasil dihapus.');
    }
}
