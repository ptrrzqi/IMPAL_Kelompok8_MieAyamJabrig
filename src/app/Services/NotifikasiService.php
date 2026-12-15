<?php

namespace App\Services;

use App\Models\IntegrasiEksternal;
use App\Models\MataKuliah;
use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Layanan terpusat pengiriman & pengecekan notifikasi (FR-02).
 * Seluruh pengiriman dibungkus try/catch agar kegagalan notifikasi tidak
 * menggagalkan proses akademik utama (sesuai DPPL Alternative Flow N005).
 */
class NotifikasiService
{
    /**
     * Simpan/kirim satu notifikasi secara aman dan idempotent (berdasarkan unique_key).
     *
     * @param  array<string, mixed>  $data
     */
    public function kirim(array $data, bool $simulasiGagal = false, ?string $alasanGagal = null): ?Notifikasi
    {
        $uniqueKey = $data['unique_key'] ?? null;

        if ($uniqueKey !== null && Notifikasi::where('unique_key', $uniqueKey)->exists()) {
            return null;
        }

        $payload = array_merge([
            'matakuliah_id' => null,
            'tugas_id' => null,
            'tautan' => null,
            'sudah_dibaca' => false,
            'status_kirim' => $simulasiGagal ? Notifikasi::STATUS_GAGAL : Notifikasi::STATUS_BERHASIL,
            'keterangan_log' => $simulasiGagal
                ? ($alasanGagal ?: 'Gangguan jaringan/server: notifikasi gagal terkirim.')
                : 'Notifikasi berhasil dikirim ke inbox pengguna.',
            'unique_key' => $uniqueKey,
            'waktu_dikirim' => now(),
        ], $data);

        if ($simulasiGagal) {
            $payload['status_kirim'] = Notifikasi::STATUS_GAGAL;
            $payload['sudah_dibaca'] = false;
            $payload['keterangan_log'] = $alasanGagal ?: 'Gangguan jaringan/server: notifikasi gagal terkirim.';
        }

        try {
            return Notifikasi::create($payload);
        } catch (QueryException $e) {
            // Hindari kegagalan saat race condition unique_key
            if ($uniqueKey !== null && Notifikasi::where('unique_key', $uniqueKey)->exists()) {
                return null;
            }

            return $this->catatLogGagal($payload, $e);
        } catch (\Throwable $e) {
            return $this->catatLogGagal($payload, $e);
        }
    }

    /**
     * Event: Tugas baru ditambahkan (TugasController::store).
     * Mengirim notifikasi ke seluruh mahasiswa terdaftar + konfirmasi ke pembuat (dosen/admin).
     */
    public function notifikasiTugasBaru(Tugas $tugas, User $pembuat): void
    {
        $mk = $tugas->mataKuliah()->with(['mahasiswa', 'dosen'])->first();
        if (! $mk) {
            return;
        }

        $tautan = route('tugas.show', $tugas, false);
        $deadlineTeks = $tugas->deadline->translatedFormat('d M Y, H:i');

        foreach ($mk->mahasiswa as $mahasiswa) {
            $this->kirim([
                'user_id' => $mahasiswa->id,
                'matakuliah_id' => $mk->id,
                'tugas_id' => $tugas->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => "Tugas Baru: {$tugas->judul_tugas}",
                'isi_pesan' => "Tugas baru pada mata kuliah {$mk->nama_mk} (Minggu {$tugas->minggu_ke}) telah ditambahkan. Tenggat pengumpulan: {$deadlineTeks}.",
                'tautan' => $tautan,
            ]);
        }

        $jumlahMhs = $mk->mahasiswa->count();

        // Konfirmasi ke pembuat tugas (dosen pengampu atau admin)
        $this->kirim([
            'user_id' => $pembuat->id,
            'matakuliah_id' => $mk->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
            'judul' => "Tugas Berhasil Ditambahkan: {$tugas->judul_tugas}",
            'isi_pesan' => "Tugas \"{$tugas->judul_tugas}\" pada {$mk->nama_mk} berhasil dipublikasikan (tenggat {$deadlineTeks}) dan notifikasi telah dikirim ke {$jumlahMhs} mahasiswa terdaftar.",
            'tautan' => $tautan,
        ]);

        // Jika admin yang membuat tugas, beri tahu juga dosen pengampu MK terkait
        if ($pembuat->isAdmin() && $mk->dosen && (int) $mk->dosen->id !== (int) $pembuat->id) {
            $this->kirim([
                'user_id' => $mk->dosen->id,
                'matakuliah_id' => $mk->id,
                'tugas_id' => $tugas->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => "Tugas Baru di Kelas Anda: {$tugas->judul_tugas}",
                'isi_pesan' => "Administrator menambahkan tugas \"{$tugas->judul_tugas}\" pada mata kuliah {$mk->nama_mk} dengan tenggat {$deadlineTeks}.",
                'tautan' => $tautan,
            ]);
        }
    }

    /**
     * Event: Mahasiswa mengumpulkan / memperbarui tugas (PengumpulanTugasController::store).
     * Hanya kirim konfirmasi ke mahasiswa (tidak spam inbox dosen).
     */
    public function notifikasiPengumpulanTugas(PengumpulanTugas $pengumpulan, bool $isUpdate = false): void
    {
        $tugas = $pengumpulan->tugas()->with('mataKuliah')->first();
        if (! $tugas || ! $tugas->mataKuliah) {
            return;
        }

        $mk = $tugas->mataKuliah;
        $waktu = $pengumpulan->waktu_kumpul->translatedFormat('d M Y, H:i');

        $this->kirim([
            'user_id' => $pengumpulan->mahasiswa_id,
            'matakuliah_id' => $mk->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_PENGUMPULAN,
            'judul' => $isUpdate
                ? "Pengumpulan Diperbarui: {$tugas->judul_tugas}"
                : "Tugas Berhasil Dikumpulkan: {$tugas->judul_tugas}",
            'isi_pesan' => ($isUpdate ? 'File pengumpulan Anda telah diperbarui' : 'Pengumpulan tugas Anda telah diterima')
                ." untuk mata kuliah {$mk->nama_mk} ({$pengumpulan->nama_file}) pada {$waktu}.",
            'tautan' => route('tugas.show', $tugas, false),
        ]);
    }

    /**
     * Event: Dosen memberi nilai & feedback tugas (PengumpulanTugasController::nilai).
     */
    public function notifikasiPenilaianTugas(PengumpulanTugas $pengumpulan): void
    {
        $tugas = $pengumpulan->tugas()->with('mataKuliah')->first();
        if (! $tugas || ! $tugas->mataKuliah) {
            return;
        }

        $mk = $tugas->mataKuliah;
        $nilaiFormatted = rtrim(rtrim((string) $pengumpulan->nilai, '0'), '.');
        $pesan = "Tugas \"{$tugas->judul_tugas}\" pada mata kuliah {$mk->nama_mk} telah dinilai dengan skor {$nilaiFormatted} / 100.";

        if (filled($pengumpulan->feedback)) {
            $pesan .= " Feedback dosen: \"{$pengumpulan->feedback}\"";
        }

        $this->kirim([
            'user_id' => $pengumpulan->mahasiswa_id,
            'matakuliah_id' => $mk->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_PENILAIAN,
            'judul' => "Tugas Dinilai ({$nilaiFormatted}/100): {$tugas->judul_tugas}",
            'isi_pesan' => $pesan,
            'tautan' => route('tugas.show', $tugas, false),
        ]);
    }

    /**
     * Event: Materi baru diunggah dosen (MateriController::store).
     */
    public function notifikasiMateriBaru(Materi $materi): void
    {
        $mk = $materi->mataKuliah()->with('mahasiswa')->first();
        if (! $mk) {
            return;
        }

        $tautan = route('matakuliah.show', $mk, false);

        foreach ($mk->mahasiswa as $mahasiswa) {
            $this->kirim([
                'user_id' => $mahasiswa->id,
                'matakuliah_id' => $mk->id,
                'tugas_id' => null,
                'kategori' => Notifikasi::KATEGORI_MATERI,
                'judul' => "Materi Baru: {$materi->judul_materi}",
                'isi_pesan' => "Materi baru untuk Minggu {$materi->minggu_ke} telah diunggah pada mata kuliah {$mk->nama_mk}.",
                'tautan' => $tautan,
            ]);
        }
    }

    /**
     * Pengecekan pengingat deadline H-3 dan H-1 secara idempotent (memanfaatkan unique_key).
     * Jika $user diberikan, hanya memeriksa tugas yang relevan untuk pengguna tersebut.
     * Jika $user === null (mis. via Artisan command), memeriksa seluruh mahasiswa & dosen.
     */
    public function cekPengingatDeadline(?User $user = null): int
    {
        $sekarang = now();
        // Tambah buffer 5 menit agar tugas yang baru di-seed dengan now()->addDays(3) tidak terlewat
        $batasH3 = $sekarang->copy()->addDays(3)->addMinutes(5);

        $created = 0;

        if ($user === null) {
            $tugasList = Tugas::query()
                ->where('deadline', '>', $sekarang)
                ->where('deadline', '<=', $batasH3)
                ->whereHas('mataKuliah', fn ($q) => $q->where('status_aktif', true))
                ->with(['mataKuliah.mahasiswa', 'mataKuliah.dosen', 'pengumpulan'])
                ->get();

            foreach ($tugasList as $tugas) {
                $mk = $tugas->mataKuliah;
                if (! $mk) {
                    continue;
                }

                $tahap = $this->tentukanTahapDeadline($tugas, $sekarang);
                if (! $tahap) {
                    continue;
                }

                $sudahKumpulIds = $tugas->pengumpulan->pluck('mahasiswa_id')->map(fn ($id) => (int) $id)->all();

                foreach ($mk->mahasiswa as $mahasiswa) {
                    if (! in_array((int) $mahasiswa->id, $sudahKumpulIds, true)) {
                        if ($this->buatPengingatMahasiswa($tugas, $mk, $mahasiswa, $tahap)) {
                            $created++;
                        }
                    }
                }

                if ($mk->dosen) {
                    if ($this->buatPengingatDosen($tugas, $mk, $mk->dosen, $tahap, count($sudahKumpulIds), $mk->mahasiswa->count())) {
                        $created++;
                    }
                }
            }

            return $created;
        }

        if ($user->isMahasiswa()) {
            $mkIds = $user->mataKuliahDiikuti()
                ->where('mata_kuliah.status_aktif', true)
                ->wherePivot('status_course', 'aktif')
                ->pluck('mata_kuliah.id');
            if ($mkIds->isEmpty()) {
                return 0;
            }

            $tugasList = Tugas::query()
                ->whereIn('matakuliah_id', $mkIds)
                ->where('deadline', '>', $sekarang)
                ->where('deadline', '<=', $batasH3)
                ->whereDoesntHave('pengumpulan', fn ($q) => $q->where('mahasiswa_id', $user->id))
                ->with('mataKuliah')
                ->get();

            foreach ($tugasList as $tugas) {
                $tahap = $this->tentukanTahapDeadline($tugas, $sekarang);
                if ($tahap && $tugas->mataKuliah && $this->buatPengingatMahasiswa($tugas, $tugas->mataKuliah, $user, $tahap)) {
                    $created++;
                }
            }
        } elseif ($user->isDosen()) {
            $mkIds = $user->mataKuliahDiampu()
                ->where('status_aktif', true)
                ->pluck('id');
            if ($mkIds->isEmpty()) {
                return 0;
            }

            $tugasList = Tugas::query()
                ->whereIn('matakuliah_id', $mkIds)
                ->where('deadline', '>', $sekarang)
                ->where('deadline', '<=', $batasH3)
                ->with(['mataKuliah' => fn ($q) => $q->withCount('mahasiswa')])
                ->withCount('pengumpulan')
                ->get();

            foreach ($tugasList as $tugas) {
                $tahap = $this->tentukanTahapDeadline($tugas, $sekarang);
                if ($tahap && $tugas->mataKuliah) {
                    $sent = $this->buatPengingatDosen(
                        $tugas,
                        $tugas->mataKuliah,
                        $user,
                        $tahap,
                        (int) $tugas->pengumpulan_count,
                        (int) $tugas->mataKuliah->mahasiswa_count
                    );
                    if ($sent) {
                        $created++;
                    }
                }
            }
        }

        return $created;
    }

    /**
     * Kirim ulang notifikasi yang sebelumnya berstatus gagal (aksi admin di N005).
     */
    public function kirimUlang(Notifikasi $notifikasi): Notifikasi
    {
        $notifikasi->update([
            'status_kirim' => Notifikasi::STATUS_BERHASIL,
            'waktu_dikirim' => now(),
            'keterangan_log' => 'Berhasil dikirim ulang oleh administrator pada '.now()->translatedFormat('d M Y, H:i').'.',
        ]);

        return $notifikasi->refresh();
    }

    /**
     * Simulasi gagal kirim notifikasi untuk demo skenario alternatif DPPL (N005).
     */
    public function simulasiGagalKirim(User $penerima, ?MataKuliah $mk = null, ?Tugas $tugas = null, ?string $alasan = null): ?Notifikasi
    {
        $judul = $tugas
            ? "Tugas Baru: {$tugas->judul_tugas}"
            : ($mk ? "Pemberitahuan Mata Kuliah: {$mk->nama_mk}" : 'Notifikasi Sistem LMS');

        $isi = $tugas
            ? "Pengiriman notifikasi tugas \"{$tugas->judul_tugas}\" gagal dikirim karena gangguan server."
            : 'Pengiriman notifikasi gagal akibat gangguan jaringan/server.';

        return $this->kirim([
            'user_id' => $penerima->id,
            'matakuliah_id' => $mk->id ?? $tugas?->matakuliah_id,
            'tugas_id' => $tugas?->id,
            'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
            'judul' => $judul,
            'isi_pesan' => $isi,
            'tautan' => $tugas ? route('tugas.show', $tugas, false) : ($mk ? route('matakuliah.show', $mk, false) : null),
        ], true, $alasan ?: 'Simulasi gangguan jaringan/server: Notifikasi gagal terkirim.');
    }

    private function tentukanTahapDeadline(Tugas $tugas, Carbon $sekarang): ?string
    {
        $detikTersisa = $sekarang->diffInSeconds($tugas->deadline, false);
        if ($detikTersisa <= 0) {
            return null;
        }

        if ($detikTersisa <= 86400) {
            return 'h1';
        }

        // 3 hari + 5 menit buffer
        if ($detikTersisa <= (3 * 86400 + 300)) {
            return 'h3';
        }

        return null;
    }

    private function buatPengingatMahasiswa(Tugas $tugas, MataKuliah $mk, User $mahasiswa, string $tahap): bool
    {
        $labelHari = $tahap === 'h1' ? '1 hari lagi' : '3 hari lagi';
        $labelTahap = strtoupper($tahap);
        $deadlineTeks = $tugas->deadline->translatedFormat('d M Y, H:i');

        $notif = $this->kirim([
            'user_id' => $mahasiswa->id,
            'matakuliah_id' => $mk->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_DEADLINE,
            'judul' => "Pengingat Deadline ({$labelTahap}): {$tugas->judul_tugas}",
            'isi_pesan' => "Tenggat {$tugas->judul_tugas} pada mata kuliah {$mk->nama_mk} tinggal {$labelHari} ({$deadlineTeks}) dan Anda belum mengumpulkan tugas.",
            'tautan' => route('tugas.show', $tugas, false),
            'unique_key' => "deadline:{$tugas->id}:{$mahasiswa->id}:{$tahap}",
        ]);

        return $notif !== null;
    }

    private function buatPengingatDosen(
        Tugas $tugas,
        MataKuliah $mk,
        User $dosen,
        string $tahap,
        int $sudahKumpul,
        int $totalMahasiswa
    ): bool {
        $labelHari = $tahap === 'h1' ? '1 hari lagi' : '3 hari lagi';
        $labelTahap = strtoupper($tahap);
        $deadlineTeks = $tugas->deadline->translatedFormat('d M Y, H:i');

        $notif = $this->kirim([
            'user_id' => $dosen->id,
            'matakuliah_id' => $mk->id,
            'tugas_id' => $tugas->id,
            'kategori' => Notifikasi::KATEGORI_DEADLINE,
            'judul' => "Ringkasan Tenggat ({$labelTahap}): {$tugas->judul_tugas}",
            'isi_pesan' => "Tenggat {$tugas->judul_tugas} ({$mk->nama_mk}) tinggal {$labelHari} ({$deadlineTeks}) — {$sudahKumpul} dari {$totalMahasiswa} mahasiswa sudah mengumpulkan.",
            'tautan' => route('tugas.show', $tugas, false),
            'unique_key' => "deadline:dosen:{$tugas->id}:{$dosen->id}:{$tahap}",
        ]);

        return $notif !== null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function catatLogGagal(array $payload, \Throwable $exception): ?Notifikasi
    {
        Log::error('Gagal mengirim notifikasi LMS', [
            'user_id' => $payload['user_id'] ?? null,
            'judul' => $payload['judul'] ?? null,
            'error' => $exception->getMessage(),
        ]);

        try {
            return Notifikasi::create([
                'user_id' => $payload['user_id'],
                'matakuliah_id' => $payload['matakuliah_id'] ?? null,
                'tugas_id' => $payload['tugas_id'] ?? null,
                'kategori' => $payload['kategori'] ?? Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => $payload['judul'] ?? 'Notifikasi Gagal Terkirim',
                'isi_pesan' => $payload['isi_pesan'] ?? 'Terjadi kegagalan saat mengirim notifikasi.',
                'tautan' => $payload['tautan'] ?? null,
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_GAGAL,
                'keterangan_log' => 'Gagal kirim: '.$exception->getMessage(),
                'unique_key' => null,
                'waktu_dikirim' => now(),
            ]);
        } catch (\Throwable $fallbackException) {
            Log::error('Gagal mencatat log kegagalan notifikasi', [
                'error' => $fallbackException->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Event: Zoom Meeting baru dijadwalkan (ZoomMeetingController::store).
     */
    public function notifikasiZoomMeetingBaru(IntegrasiEksternal $meeting, User $pembuat): void
    {
        $mk = $meeting->mataKuliah()->with(['mahasiswa'])->first();
        if (! $mk) {
            return;
        }

        $tautan = route('zoom.index', $mk, false);
        $waktuTeks = $meeting->waktu_mulai->translatedFormat('d M Y, H:i');

        foreach ($mk->mahasiswa as $mahasiswa) {
            $this->kirim([
                'user_id' => $mahasiswa->id,
                'matakuliah_id' => $mk->id,
                'kategori' => Notifikasi::KATEGORI_ZOOM,
                'judul' => "Zoom Meeting: {$meeting->judul_meeting}",
                'isi_pesan' => "Sesi Zoom Meeting untuk mata kuliah {$mk->nama_mk} dijadwalkan pada {$waktuTeks} ({$meeting->durasi} menit).",
                'tautan' => $tautan,
                'unique_key' => "zoom_baru_{$meeting->id}_u{$mahasiswa->id}",
            ]);
        }

        $this->kirim([
            'user_id' => $pembuat->id,
            'matakuliah_id' => $mk->id,
            'kategori' => Notifikasi::KATEGORI_ZOOM,
            'judul' => "Zoom Meeting Dibuat: {$meeting->judul_meeting}",
            'isi_pesan' => "Sesi Zoom Meeting pada {$mk->nama_mk} ({$waktuTeks}) berhasil dibuat dan dibagikan ke {$mk->mahasiswa->count()} mahasiswa.",
            'tautan' => $tautan,
            'unique_key' => "zoom_baru_{$meeting->id}_creator_{$pembuat->id}",
        ]);
    }
}
