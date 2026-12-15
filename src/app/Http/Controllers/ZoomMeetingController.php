<?php

namespace App\Http\Controllers;

use App\Exceptions\ZoomApiException;
use App\Http\Requests\StoreZoomMeetingRequest;
use App\Http\Requests\UpdateZoomMeetingRequest;
use App\Models\IntegrasiEksternal;
use App\Models\Kalender;
use App\Models\MataKuliah;
use App\Models\User;
use App\Models\UserCourseAccess;
use App\Services\NotifikasiService;
use App\Services\ZoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controller FR-06: Integrasi Eksternal (Zoom Meeting via Server-to-Server OAuth API).
 */
class ZoomMeetingController extends Controller
{
    public function __construct(
        private readonly ZoomService $zoom,
        private readonly NotifikasiService $notifikasi,
    ) {}

    /**
     * Z001/Z002: Daftar Zoom Meeting di dalam Mata Kuliah.
     */
    public function index(MataKuliah $mataKuliah): View
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $mataKuliah->canBeAccessedBy($user)) {
            return view('matakuliah.tidak-terdaftar', ['mataKuliah' => $mataKuliah]);
        }

        UserCourseAccess::touchAccess($user, $mataKuliah);

        $mataKuliah->load('dosen');
        $meetings = $mataKuliah->zoomMeetings()
            ->with('pembuat')
            ->orderByDesc('waktu_mulai')
            ->get();

        $canManage = Gate::allows('manage', $mataKuliah);
        $zoomConfigured = $this->zoom->isConfigured();
        $totalTopik = $mataKuliah->forumDiskusi()->count();
        $totalZoom = $meetings->filter(fn (IntegrasiEksternal $m) => $m->isUpcomingOrLive())->count();

        return view('integrasi.index', compact(
            'mataKuliah',
            'meetings',
            'canManage',
            'zoomConfigured',
            'totalTopik',
            'totalZoom'
        ));
    }

    /**
     * Z003: Buat Zoom Meeting baru via Zoom REST API v2 + sinkronisasi Kalender & Notifikasi.
     */
    public function store(StoreZoomMeetingRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $request->validated();
        $waktuMulai = Carbon::parse($data['waktu_mulai'], 'Asia/Jakarta');

        try {
            $remote = $this->zoom->createMeeting([
                'topic' => "[{$mataKuliah->kode_mk}] {$data['judul_meeting']}",
                'agenda' => $data['deskripsi'] ?? null,
                'start_time' => $waktuMulai,
                'duration' => (int) $data['durasi'],
                'password' => $data['passcode'] ?? null,
            ]);
        } catch (ZoomApiException $e) {
            return back()->withInput()->withErrors(['zoom' => $e->getMessage()]);
        }

        $meeting = DB::transaction(function () use ($mataKuliah, $user, $data, $waktuMulai, $remote): IntegrasiEksternal {
            $kalender = Kalender::create([
                'user_id' => $user->id,
                'matakuliah_id' => $mataKuliah->id,
                'judul_event' => "Zoom: {$data['judul_meeting']}",
                'deskripsi' => trim(($data['deskripsi'] ?? '')."\nLink Zoom: {$remote['join_url']}"),
                'tanggal_mulai' => $waktuMulai,
                'tanggal_selesai' => $waktuMulai->copy()->addMinutes((int) $data['durasi']),
                'jenis_kegiatan' => 'zoom',
            ]);

            return $mataKuliah->zoomMeetings()->create([
                'created_by' => $user->id,
                'kalender_id' => $kalender->id,
                'minggu_ke' => $data['minggu_ke'] ?? null,
                'judul_meeting' => $data['judul_meeting'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'waktu_mulai' => $waktuMulai,
                'durasi' => (int) $data['durasi'],
                'provider' => IntegrasiEksternal::PROVIDER_ZOOM,
                'zoom_meeting_id' => $remote['zoom_meeting_id'],
                'tautan_zoom' => $remote['join_url'],
                'start_url' => $remote['start_url'],
                'passcode' => $remote['passcode'] ?? ($data['passcode'] ?? null),
                'status' => IntegrasiEksternal::STATUS_TERJADWAL,
            ]);
        });

        $this->notifikasi->notifikasiZoomMeetingBaru($meeting, $user);

        return redirect()
            ->route('zoom.index', $mataKuliah)
            ->with('success', __('lms.zoom.created_success'));
    }

    /**
     * Perbarui Zoom Meeting di Zoom API, database, dan event Kalender.
     */
    public function update(UpdateZoomMeetingRequest $request, MataKuliah $mataKuliah, IntegrasiEksternal $zoomMeeting): RedirectResponse
    {
        abort_unless((int) $zoomMeeting->matakuliah_id === (int) $mataKuliah->id, 404);

        $data = $request->validated();
        $waktuMulai = Carbon::parse($data['waktu_mulai'], 'Asia/Jakarta');

        if ($zoomMeeting->zoom_meeting_id) {
            try {
                $this->zoom->updateMeeting($zoomMeeting->zoom_meeting_id, [
                    'topic' => "[{$mataKuliah->kode_mk}] {$data['judul_meeting']}",
                    'agenda' => $data['deskripsi'] ?? null,
                    'start_time' => $waktuMulai,
                    'duration' => (int) $data['durasi'],
                    'password' => $data['passcode'] ?? null,
                ]);
            } catch (ZoomApiException $e) {
                return back()->withInput()->withErrors(['zoom' => $e->getMessage()]);
            }
        }

        DB::transaction(function () use ($zoomMeeting, $data, $waktuMulai): void {
            $zoomMeeting->update([
                'minggu_ke' => $data['minggu_ke'] ?? null,
                'judul_meeting' => $data['judul_meeting'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'waktu_mulai' => $waktuMulai,
                'durasi' => (int) $data['durasi'],
                'passcode' => $data['passcode'] ?? $zoomMeeting->passcode,
            ]);

            if ($zoomMeeting->kalender) {
                $zoomMeeting->kalender->update([
                    'judul_event' => "Zoom: {$data['judul_meeting']}",
                    'deskripsi' => trim(($data['deskripsi'] ?? '')."\nLink Zoom: {$zoomMeeting->tautan_zoom}"),
                    'tanggal_mulai' => $waktuMulai,
                    'tanggal_selesai' => $waktuMulai->copy()->addMinutes((int) $data['durasi']),
                ]);
            }
        });

        return redirect()
            ->route('zoom.index', $mataKuliah)
            ->with('success', __('lms.zoom.updated_success'));
    }

    /**
     * Mulai meeting sebagai Host (Dosen/Admin only): ambil fresh start_url dari Zoom API.
     */
    public function startHost(MataKuliah $mataKuliah, IntegrasiEksternal $zoomMeeting): RedirectResponse
    {
        abort_unless((int) $zoomMeeting->matakuliah_id === (int) $mataKuliah->id, 404);
        Gate::authorize('manage', $zoomMeeting);

        if ($zoomMeeting->zoom_meeting_id && $this->zoom->isConfigured()) {
            try {
                $freshStartUrl = $this->zoom->getFreshStartUrl($zoomMeeting->zoom_meeting_id);
                $zoomMeeting->update(['start_url' => $freshStartUrl]);

                return redirect()->away($freshStartUrl);
            } catch (ZoomApiException $e) {
                return back()->withErrors(['zoom' => $e->getMessage()]);
            }
        }

        if ($zoomMeeting->start_url) {
            return redirect()->away($zoomMeeting->start_url);
        }

        return redirect()->away($zoomMeeting->tautan_zoom);
    }

    /**
     * Hapus Zoom Meeting di Zoom API, hapus event Kalender terkait, dan hapus record DB.
     */
    public function destroy(MataKuliah $mataKuliah, IntegrasiEksternal $zoomMeeting): RedirectResponse
    {
        abort_unless((int) $zoomMeeting->matakuliah_id === (int) $mataKuliah->id, 404);
        Gate::authorize('manage', $zoomMeeting);

        if ($zoomMeeting->zoom_meeting_id && $this->zoom->isConfigured()) {
            try {
                $this->zoom->deleteMeeting($zoomMeeting->zoom_meeting_id);
            } catch (ZoomApiException $e) {
                return back()->withErrors(['zoom' => $e->getMessage()]);
            }
        }

        DB::transaction(function () use ($zoomMeeting): void {
            if ($zoomMeeting->kalender) {
                $zoomMeeting->kalender->delete();
            }
            $zoomMeeting->delete();
        });

        return redirect()
            ->route('zoom.index', $mataKuliah)
            ->with('success', __('lms.zoom.deleted_success'));
    }
}
