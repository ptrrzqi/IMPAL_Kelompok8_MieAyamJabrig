<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Control layer FR-02 Notifikasi pengguna (N003 & N004).
 */
class NotifikasiController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /** N003: Halaman Daftar Notifikasi milik pengguna yang sedang login. */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $this->notifikasiService->cekPengingatDeadline($user);

        $status = $request->query('status', 'semua');
        $kategori = $request->query('kategori', 'semua');

        $query = Notifikasi::untukPengguna($user->id)
            ->with(['mataKuliah', 'tugas'])
            ->latest('waktu_dikirim')
            ->latest('id');

        if ($status === 'belum_dibaca') {
            $query->belumDibaca();
        }

        $kategoriLabels = Notifikasi::kategoriLabels();

        if (array_key_exists($kategori, $kategoriLabels)) {
            $query->where('kategori', $kategori);
        }

        $notifikasi = $query->paginate(12)->withQueryString();
        $totalSemua = Notifikasi::untukPengguna($user->id)->count();
        $totalBelumDibaca = Notifikasi::untukPengguna($user->id)->belumDibaca()->count();

        return view('notifikasi.index', [
            'notifikasi' => $notifikasi,
            'status' => $status,
            'kategori' => $kategori,
            'kategoriLabels' => $kategoriLabels,
            'totalSemua' => $totalSemua,
            'totalBelumDibaca' => $totalBelumDibaca,
        ]);
    }

    /** N004: Halaman Detail Notifikasi (otomatis menandai sudah dibaca). */
    public function show(Notifikasi $notifikasi): View
    {
        $this->authorizeOwner($notifikasi);

        if (! $notifikasi->sudah_dibaca) {
            $notifikasi->update(['sudah_dibaca' => true]);
        }

        $notifikasi->load(['mataKuliah.dosen', 'tugas']);

        $tautanTujuan = $notifikasi->tautan;
        if ($tautanTujuan && str_starts_with($tautanTujuan, 'http')) {
            $path = parse_url($tautanTujuan, PHP_URL_PATH);
            $query = parse_url($tautanTujuan, PHP_URL_QUERY);
            $tautanTujuan = $path ? ($query ? "{$path}?{$query}" : $path) : $tautanTujuan;
        }
        if (! $tautanTujuan && $notifikasi->tugas) {
            $tautanTujuan = route('tugas.show', $notifikasi->tugas, false);
        } elseif (! $tautanTujuan && $notifikasi->mataKuliah) {
            $tautanTujuan = route('matakuliah.show', $notifikasi->mataKuliah, false);
        }

        return view('notifikasi.show', [
            'notifikasi' => $notifikasi,
            'tautanTujuan' => $tautanTujuan,
        ]);
    }

    /** Tandai satu notifikasi milik pengguna sebagai sudah dibaca. */
    public function tandaiDibaca(Notifikasi $notifikasi): RedirectResponse
    {
        $this->authorizeOwner($notifikasi);

        if (! $notifikasi->sudah_dibaca) {
            $notifikasi->update(['sudah_dibaca' => true]);
        }

        return back()->with('success', __('lms.notification.marked_read_flash'));
    }

    /** Tandai seluruh notifikasi milik pengguna sebagai sudah dibaca. */
    public function tandaiSemuaDibaca(): RedirectResponse
    {
        $updated = Notifikasi::untukPengguna(Auth::id())
            ->belumDibaca()
            ->update(['sudah_dibaca' => true]);

        return back()->with(
            'success',
            $updated > 0
                ? __('lms.notification.marked_all_flash', ['count' => $updated])
                : __('lms.notification.already_all_read')
        );
    }

    private function authorizeOwner(Notifikasi $notifikasi): void
    {
        abort_unless(
            (int) $notifikasi->user_id === (int) Auth::id()
                && $notifikasi->status_kirim === Notifikasi::STATUS_BERHASIL,
            403,
            __('lms.notification.forbidden_owner')
        );
    }
}
