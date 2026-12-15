<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * P001 Home + P002 Main Course preview (FR-04):
     * Displays up to 5 most recently accessed courses, with a "View More" link to /matakuliah,
     * plus upcoming assignment deadline reminders below.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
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

        return view('dashboard.index', compact(
            'user',
            'courses',
            'q',
            'status',
            'sort',
            'totalTerdaftar',
            'totalFiltered',
            'tugasTerdekat'
        ));
    }
}
