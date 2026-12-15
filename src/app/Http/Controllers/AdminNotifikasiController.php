<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\Tugas;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Control layer FR-02 Log Pengiriman Notifikasi khusus Administrator (DPPL N005).
 */
class AdminNotifikasiController extends Controller
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /** N005: Halaman Log Pengiriman Notifikasi (khusus Admin). */
    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $statusKirim = $request->query('status_kirim', 'semua');
        $penerimaId = $request->query('user_id', '');
        $kategori = $request->query('kategori', 'semua');

        $query = Notifikasi::query()
            ->with(['user', 'mataKuliah', 'tugas'])
            ->latest('waktu_dikirim')
            ->latest('id');

        if (in_array($statusKirim, [Notifikasi::STATUS_BERHASIL, Notifikasi::STATUS_GAGAL], true)) {
            $query->where('status_kirim', $statusKirim);
        }

        if ($penerimaId !== '' && ctype_digit((string) $penerimaId)) {
            $query->where('user_id', (int) $penerimaId);
        }

        $kategoriLabels = Notifikasi::kategoriLabels();

        if (array_key_exists($kategori, $kategoriLabels)) {
            $query->where('kategori', $kategori);
        }

        $logs = $query->paginate(15)->withQueryString();

        $statistik = [
            'total' => Notifikasi::count(),
            'berhasil' => Notifikasi::berhasil()->count(),
            'gagal' => Notifikasi::gagal()->count(),
        ];

        $daftarPengguna = User::orderBy('name')->get(['id', 'name', 'username', 'role']);
        $daftarMataKuliah = MataKuliah::orderBy('nama_mk')->get(['id', 'kode_mk', 'nama_mk']);
        $daftarTugas = Tugas::with('mataKuliah:id,kode_mk')->orderByDesc('id')->limit(20)->get(['id', 'matakuliah_id', 'judul_tugas']);

        return view('notifikasi.admin-log', [
            'logs' => $logs,
            'statusKirim' => $statusKirim,
            'penerimaId' => $penerimaId,
            'kategori' => $kategori,
            'kategoriLabels' => $kategoriLabels,
            'statistik' => $statistik,
            'daftarPengguna' => $daftarPengguna,
            'daftarMataKuliah' => $daftarMataKuliah,
            'daftarTugas' => $daftarTugas,
        ]);
    }

    /** Kirim ulang (retry) notifikasi berstatus gagal. */
    public function retry(Notifikasi $notifikasi): RedirectResponse
    {
        $this->authorizeAdmin();

        if (! $notifikasi->isGagal()) {
            return back()->with('success', __('lms.notification.admin.already_success'));
        }

        $this->notifikasiService->kirimUlang($notifikasi);

        return back()->with('success', __('lms.notification.admin.retry_success', [
            'id' => $notifikasi->id,
            'name' => $notifikasi->user->name ?? '-',
        ]));
    }

    /** Simulasi gagal kirim notifikasi untuk demo Alternative Flow DPPL (N005). */
    public function simulasiGagal(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'matakuliah_id' => ['nullable', 'integer', 'exists:mata_kuliah,id'],
            'tugas_id' => ['nullable', 'integer', 'exists:tugas,id'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $penerima = User::findOrFail($data['user_id']);
        $mk = ! empty($data['matakuliah_id']) ? MataKuliah::find($data['matakuliah_id']) : null;
        $tugas = ! empty($data['tugas_id']) ? Tugas::find($data['tugas_id']) : null;

        $log = $this->notifikasiService->simulasiGagalKirim(
            $penerima,
            $mk,
            $tugas,
            $data['alasan'] ?? __('lms.notification.admin.modal_default_msg')
        );

        return back()->with('notifikasi_gagal', [
            'id' => $log?->id,
            'penerima' => $penerima->name,
            'pesan' => 'Notifikasi gagal terkirim!',
            'detail' => $log->keterangan_log ?? __('lms.notification.admin.modal_default_msg'),
        ]);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403, __('lms.notification.forbidden_admin'));
    }
}
