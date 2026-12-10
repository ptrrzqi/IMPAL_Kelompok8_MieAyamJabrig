<?php

namespace Database\Seeders;

use App\Models\Kalender;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data dummy FR-03 (Kalender).
 */
class KalenderSeeder extends Seeder
{
    public function run(): void
    {
        if (Kalender::exists()) {
            return;
        }

        $admin  = User::where('username', 'admin.lms')->firstOrFail();
        $dosen1 = User::where('username', '19850101201012')->firstOrFail();
        $dosen2 = User::where('username', '19900215201503')->firstOrFail();

        $impal = MataKuliah::where('kode_mk', 'CSG3H3')->first();
        $bd    = MataKuliah::where('kode_mk', 'CSG3J3')->first();

        $events = [
            [
                'user_id'         => $admin->id,
                'matakuliah_id'   => null,
                'judul_event'     => 'Evaluasi Perkuliahan & Sinkronisasi Akademik',
                'deskripsi'       => 'Agenda akademik global bagi seluruh mahasiswa dan dosen.',
                'tanggal_mulai'   => now()->startOfDay()->addHours(9),
                'tanggal_selesai' => now()->startOfDay()->addHours(12),
                'jenis_kegiatan'  => 'event_global',
            ],
            [
                'user_id'         => $admin->id,
                'matakuliah_id'   => null,
                'judul_event'     => 'Pekan Presentasi Tugas Besar',
                'deskripsi'       => 'Presentasi proyek akhir semester untuk seluruh mata kuliah praktik.',
                'tanggal_mulai'   => now()->addDays(5)->setTime(8, 0),
                'tanggal_selesai' => now()->addDays(6)->setTime(17, 0),
                'jenis_kegiatan'  => 'event_global',
            ],
        ];

        if ($impal) {
            $events[] = [
                'user_id'         => $dosen1->id,
                'matakuliah_id'   => $impal->id,
                'judul_event'     => 'Demo & Pengujian Aplikasi',
                'deskripsi'       => 'Presentasi langsung hasil integrasi aplikasi LMS Kelompok 8.',
                'tanggal_mulai'   => now()->addDays(2)->setTime(10, 0),
                'tanggal_selesai' => now()->addDays(2)->setTime(12, 0),
                'jenis_kegiatan'  => 'ujian',
            ];
        }

        if ($bd) {
            $events[] = [
                'user_id'         => $dosen2->id,
                'matakuliah_id'   => $bd->id,
                'judul_event'     => 'Kuis Replikasi & Sharding',
                'deskripsi'       => 'Kuis singkat 45 menit secara daring.',
                'tanggal_mulai'   => now()->addDays(4)->setTime(9, 0),
                'tanggal_selesai' => now()->addDays(4)->setTime(9, 45),
                'jenis_kegiatan'  => 'ujian',
            ];
        }

        foreach ($events as $ev) {
            Kalender::create($ev);
        }
    }
}
