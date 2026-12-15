<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\Tugas;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /**
     * P001 Home + P002 Main Course preview (FR-04) + FR-03 Deadline Reminders + N002 Recent Notifications (FR-02):
     * Displays up to 5 most recently accessed courses, upcoming assignment deadline reminders,
     * plus idempotent deadline reminder check and latest 5 notifications.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $this->notifikasiService->cekPengingatDeadline($user);

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');
        $sort = (string) $request->query('sort', 'terakhir_diakses');

        $query = MataKuliah::queryForUser($user, $q, $status, $sort);
        $totalFiltered = (clone $query)->count();
        $courses = $query->limit(5)->get();

        $totalTerdaftar = MataKuliah::totalForUser($user);

        $mkIds = (clone $query)->pluck('mata_kuliah.id');

        $tugasTerdekat = $mkIds->isEmpty()
            ? collect()
            : Tugas::with('mataKuliah')
                ->whereIn('matakuliah_id', $mkIds)
                ->where('deadline', '>=', now())
                ->orderBy('deadline')
                ->limit(5)
                ->get();

        $notifikasiTerbaru = Notifikasi::untukPengguna($user->id)
            ->with(['mataKuliah', 'tugas'])
            ->latest('waktu_dikirim')
            ->latest('id')
            ->limit(5)
            ->get();

        $unreadNotifikasi = Notifikasi::untukPengguna($user->id)->belumDibaca()->count();

        return view('dashboard.index', compact(
            'user',
            'courses',
            'q',
            'status',
            'sort',
            'totalTerdaftar',
            'totalFiltered',
            'tugasTerdekat',
            'notifikasiTerbaru',
            'unreadNotifikasi'
        ));
    }
}
