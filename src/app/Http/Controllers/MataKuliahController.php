<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\User;
use App\Models\UserCourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    /**
     * Dedicated Mata Kuliah page (P002_HalamanMainCourse):
     * Lists all courses accessible to the user with search, status filter, and sort.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');
        $sort = (string) $request->query('sort', 'terakhir_diakses');

        $courses = MataKuliah::queryForUser($user, $q, $status, $sort)->get();
        $totalTerdaftar = MataKuliah::totalForUser($user);

        return view('matakuliah.index', compact('user', 'courses', 'q', 'status', 'sort', 'totalTerdaftar'));
    }

    /**
     * P003 Detail Mata Kuliah: materi & tugas dikelompokkan per minggu.
     * Alternative flow: pengguna tidak terdaftar -> P002 "Tidak Terdaftar".
     */
    public function show(MataKuliah $mataKuliah): View
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $mataKuliah->canBeAccessedBy($user)) {
            return view('matakuliah.tidak-terdaftar', ['mataKuliah' => $mataKuliah]);
        }

        UserCourseAccess::touchAccess($user, $mataKuliah);

        $mataKuliah->load(['dosen', 'materi' => fn ($q) => $q->orderBy('minggu_ke')->orderBy('id')]);
        $tugas = $mataKuliah->tugas()
            ->withCount('pengumpulan')
            ->with(['pengumpulan' => fn ($q) => $q->where('mahasiswa_id', $user->id)])
            ->orderBy('minggu_ke')->orderBy('id')->get();

        $forumDiskusi = $mataKuliah->forumDiskusi()
            ->with('pembuat')
            ->withCount('posts')
            ->orderByDesc('is_pinned')
            ->latest('updated_at')
            ->latest('id')
            ->get();

        $minggu = $mataKuliah->materi->pluck('minggu_ke')
            ->merge($tugas->pluck('minggu_ke'))
            ->merge($forumDiskusi->pluck('minggu_ke')->filter())
            ->unique()->sort()->values();
        $canManage = $mataKuliah->canBeManagedBy($user);
        $mahasiswa = $canManage ? $mataKuliah->mahasiswa()->orderBy('name')->get() : collect();

        $progress = $user->isMahasiswa()
            ? (int) optional($mataKuliah->mahasiswa()->whereKey($user->id)->first())->pivot?->progress
            : null;

        return view('matakuliah.show', compact('mataKuliah', 'tugas', 'forumDiskusi', 'minggu', 'canManage', 'mahasiswa', 'progress'));
    }
}
