<?php

namespace App\Http\Controllers;

use App\Models\Kalender;
use App\Models\MataKuliah;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller FR-03 Kalender (K001–K005).
 */
class KalenderController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        $bulan = $this->parseMonth((string) $request->query('bulan', ''));
        $monthStart = $bulan->copy()->startOfMonth();
        $monthEnd   = $bulan->copy()->endOfMonth();

        $jenis = (string) $request->query('jenis', 'semua');
        $mkId  = $request->query('mk');
        $mkId  = is_numeric($mkId) ? (int) $mkId : null;

        $accessibleCourses = $this->accessibleCourses($user);
        $accessibleIds     = $accessibleCourses->pluck('id');

        // Jika filter MK tidak termasuk akses pengguna, abaikan
        if ($mkId !== null && ! $accessibleIds->contains($mkId)) {
            $mkId = null;
        }

        $items = collect();

        // 1. Event dari tabel kalender (global + mata kuliah pengguna)
        if ($jenis !== 'tugas') {
            $eventQuery = Kalender::with(['mataKuliah', 'pembuat'])
                ->where('tanggal_mulai', '<=', $monthEnd)
                ->where('tanggal_selesai', '>=', $monthStart)
                ->orderBy('tanggal_mulai');

            if (! $user->isAdmin()) {
                $eventQuery->where(function ($q) use ($accessibleIds) {
                    $q->whereNull('matakuliah_id');
                    if ($accessibleIds->isNotEmpty()) {
                        $q->orWhereIn('matakuliah_id', $accessibleIds);
                    }
                });
            }

            if ($mkId !== null) {
                $eventQuery->where('matakuliah_id', $mkId);
            }
            if (array_key_exists($jenis, Kalender::JENIS)) {
                $eventQuery->where('jenis_kegiatan', $jenis);
            }

            foreach ($eventQuery->get() as $ev) {
                $items->push([
                    'uid'          => "kalender-{$ev->id}",
                    'id'           => $ev->id,
                    'source'       => 'kalender',
                    'judul'        => $ev->judul_event,
                    'deskripsi'    => $ev->deskripsi,
                    'jenis'        => $ev->jenis_kegiatan,
                    'jenis_label'  => $ev->jenis_label,
                    'warna'        => $ev->warna,
                    'matakuliah_id' => $ev->matakuliah_id,
                    'kode_mk'      => $ev->mataKuliah?->kode_mk,
                    'nama_mk'      => $ev->mataKuliah?->nama_mk ?? 'Event Global',
                    'mulai'        => $ev->tanggal_mulai,
                    'selesai'      => $ev->tanggal_selesai,
                    'url'          => $ev->mataKuliah ? route('matakuliah.show', $ev->mataKuliah) : null,
                    'can_manage'   => $ev->canBeManagedBy($user),
                ]);
            }
        }

        // 2. Tenggat tugas otomatis dari FR-05 (tabel tugas)
        if (in_array($jenis, ['semua', 'tugas'], true) && $accessibleIds->isNotEmpty()) {
            $tugasQuery = Tugas::with('mataKuliah')
                ->whereBetween('deadline', [$monthStart, $monthEnd])
                ->whereIn('matakuliah_id', $mkId !== null ? [$mkId] : $accessibleIds)
                ->orderBy('deadline');

            foreach ($tugasQuery->get() as $t) {
                $items->push([
                    'uid'          => "tugas-{$t->id}",
                    'id'           => $t->id,
                    'source'       => 'tugas',
                    'judul'        => $t->judul_tugas,
                    'deskripsi'    => $t->deskripsi,
                    'jenis'        => 'tugas',
                    'jenis_label'  => 'Tenggat Tugas',
                    'warna'        => '#ed1e28',
                    'matakuliah_id' => $t->matakuliah_id,
                    'kode_mk'      => $t->mataKuliah->kode_mk,
                    'nama_mk'      => $t->mataKuliah->nama_mk,
                    'mulai'        => $t->deadline,
                    'selesai'      => $t->deadline,
                    'url'          => route('tugas.show', $t),
                    'can_manage'   => false,
                ]);
            }
        }

        // Kelompokkan item ke setiap tanggal dalam bulan aktif
        $eventsByDate = [];
        foreach ($items->sortBy('mulai') as $item) {
            $item['payload'] = json_encode([
                'id'            => $item['id'],
                'source'        => $item['source'],
                'judul'         => $item['judul'],
                'deskripsi'     => $item['deskripsi'] ?? '',
                'jenis'         => $item['jenis'],
                'jenis_label'   => $item['jenis_label'],
                'warna'         => $item['warna'],
                'matakuliah_id' => $item['matakuliah_id'],
                'kode_mk'       => $item['kode_mk'],
                'nama_mk'       => $item['nama_mk'],
                'mulai_label'   => $item['mulai']->format('d M Y, H:i'),
                'selesai_label' => $item['selesai']->format('d M Y, H:i'),
                'mulai_input'   => $item['mulai']->format('Y-m-d\TH:i'),
                'selesai_input' => $item['selesai']->format('Y-m-d\TH:i'),
                'url'           => $item['url'],
                'can_manage'    => $item['can_manage'],
                'update_url'    => $item['source'] === 'kalender' ? route('kalender.update', $item['id']) : null,
                'delete_url'    => $item['source'] === 'kalender' ? route('kalender.destroy', $item['id']) : null,
            ]);
            $from = $item['mulai']->copy()->startOfDay()->max($monthStart);
            $to   = $item['selesai']->copy()->startOfDay()->min($monthEnd);
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $eventsByDate[$d->toDateString()][] = $item;
            }
        }

        // Tanggal terpilih untuk panel K002 (Kalender Harian)
        $selectedDate = $this->parseDate((string) $request->query('tanggal', ''), $monthStart, $monthEnd);
        if ($selectedDate === null && now()->between($monthStart, $monthEnd)) {
            $selectedDate = now()->toDateString();
        }
        $dailyEvents = $selectedDate ? ($eventsByDate[$selectedDate] ?? []) : [];

        // Grid 6x7 mulai hari Senin
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd   = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $weeks     = [];
        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addWeek()) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = $cursor->copy()->addDays($i);
            }
            $weeks[] = $week;
        }

        $canCreate = $user->isAdmin() || $user->isDosen();
        $manageableCourses = $canCreate ? $accessibleCourses : collect();

        return view('kalender.index', [
            'user'              => $user,
            'bulan'             => $bulan,
            'prevBulan'         => $bulan->copy()->subMonth()->format('Y-m'),
            'nextBulan'         => $bulan->copy()->addMonth()->format('Y-m'),
            'weeks'             => $weeks,
            'eventsByDate'      => $eventsByDate,
            'totalEvents'       => $items->count(),
            'selectedDate'      => $selectedDate,
            'dailyEvents'       => $dailyEvents,
            'jenis'             => $jenis,
            'mkId'              => $mkId,
            'accessibleCourses' => $accessibleCourses,
            'manageableCourses' => $manageableCourses,
            'canCreate'         => $canCreate,
        ]);
    }

    /** K004: tambah event (Admin: global & MK; Dosen: MK yang diampu). */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isAdmin() || $user->isDosen(), 403, 'Hanya dosen atau admin yang dapat menambah event.');

        $data = $this->validatedData($request, $user);
        $data['user_id'] = $user->id;

        $event = Kalender::create($data);

        return redirect()
            ->route('kalender.index', [
                'bulan'   => $event->tanggal_mulai->format('Y-m'),
                'tanggal' => $event->tanggal_mulai->toDateString(),
            ])
            ->with('success', 'Event kalender berhasil ditambahkan.');
    }

    /** K004: ubah event. */
    public function update(Request $request, Kalender $kalender): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($kalender->canBeManagedBy($user), 403, 'Anda tidak memiliki izin mengubah event ini.');

        $data = $this->validatedData($request, $user);
        $kalender->update($data);

        return redirect()
            ->route('kalender.index', [
                'bulan'   => $kalender->tanggal_mulai->format('Y-m'),
                'tanggal' => $kalender->tanggal_mulai->toDateString(),
            ])
            ->with('success', 'Event kalender berhasil diperbarui.');
    }

    public function destroy(Kalender $kalender): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($kalender->canBeManagedBy($user), 403, 'Anda tidak memiliki izin menghapus event ini.');

        $bulan = $kalender->tanggal_mulai->format('Y-m');
        $kalender->delete();

        return redirect()
            ->route('kalender.index', ['bulan' => $bulan])
            ->with('success', 'Event kalender berhasil dihapus.');
    }

    private function validatedData(Request $request, User $user): array
    {
        $data = $request->validate([
            'judul_event'     => ['required', 'string', 'max:255'],
            'jenis_kegiatan'  => ['required', Rule::in(array_keys(Kalender::JENIS))],
            'matakuliah_id'   => ['nullable', 'integer', 'exists:mata_kuliah,id'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'deskripsi'       => ['nullable', 'string', 'max:5000'],
        ], [
            'judul_event.required'           => 'Judul event wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ]);

        $isGlobal = $data['jenis_kegiatan'] === 'event_global' || empty($data['matakuliah_id']);

        if ($isGlobal) {
            abort_unless($user->isAdmin(), 403, 'Hanya administrator yang dapat mengelola event global.');
            $data['matakuliah_id']  = null;
            $data['jenis_kegiatan'] = 'event_global';
        } else {
            $mk = MataKuliah::findOrFail($data['matakuliah_id']);
            abort_unless($mk->canBeManagedBy($user), 403, 'Anda tidak mengampu mata kuliah tersebut.');
        }

        return $data;
    }

    private function accessibleCourses(User $user): Collection
    {
        if ($user->isAdmin()) {
            return MataKuliah::orderBy('kode_mk')->get();
        }
        if ($user->isDosen()) {
            return $user->mataKuliahDiampu()->orderBy('kode_mk')->get();
        }

        return $user->mataKuliahDiikuti()->orderBy('kode_mk')->get();
    }

    private function parseMonth(string $raw): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $raw)) {
            try {
                return Carbon::createFromFormat('Y-m-d', "{$raw}-01")->startOfDay();
            } catch (\Throwable) {
                // fallback ke bulan ini
            }
        }

        return now()->startOfMonth();
    }

    private function parseDate(string $raw, Carbon $min, Carbon $max): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            try {
                $d = Carbon::createFromFormat('Y-m-d', $raw)->startOfDay();
                if ($d->between($min, $max)) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
