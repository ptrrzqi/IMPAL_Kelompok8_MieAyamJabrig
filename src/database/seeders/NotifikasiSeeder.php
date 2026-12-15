<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data demo awal untuk FR-02 Notifikasi (N002 - N005).
 * Idempotent menggunakan unique_key agar aman saat seeding ulang.
 */
class NotifikasiSeeder extends Seeder
{
    public function run(): void
    {
        $mhs1 = User::where('username', '103012400346')->first();
        $mhs2 = User::where('username', '103012400417')->first();
        $dosen1 = User::where('username', '19850101201012')->first();

        $impal = MataKuliah::where('kode_mk', 'CSG3H3')->first();
        $web = MataKuliah::where('kode_mk', 'CSG3I3')->first();

        if (! $mhs1 || ! $dosen1 || ! $impal) {
            return;
        }

        $tugas1Impal = $impal->tugas()->where('minggu_ke', 1)->first();
        $tugas2Impal = $impal->tugas()->where('minggu_ke', 2)->first();
        $tugas3Impal = $impal->tugas()->where('minggu_ke', 3)->first();
        $tugas2Web = $web?->tugas()->where('minggu_ke', 2)->first();

        $items = [
            // Mahasiswa 1: tugas baru (belum dibaca)
            [
                'unique_key' => 'seed:mhs1:tugas_baru:impal_m3',
                'user_id' => $mhs1->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => $tugas3Impal?->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => 'Tugas Baru: '.($tugas3Impal?->judul_tugas ?? 'Tugas 3: Implementasi Modul Login'),
                'isi_pesan' => "Tugas baru pada mata kuliah {$impal->nama_mk} (Minggu 3) telah ditambahkan oleh dosen pengampu.",
                'tautan' => $tugas3Impal ? route('tugas.show', $tugas3Impal, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subHours(2),
            ],
            // Mahasiswa 1: materi baru (belum dibaca)
            [
                'unique_key' => 'seed:mhs1:materi:impal_m2',
                'user_id' => $mhs1->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => null,
                'kategori' => Notifikasi::KATEGORI_MATERI,
                'judul' => 'Materi Baru: Materi 2: Arsitektur Boundary-Control-Entity',
                'isi_pesan' => "Materi perkuliahan Minggu 2 telah diunggah pada mata kuliah {$impal->nama_mk}.",
                'tautan' => route('matakuliah.show', $impal, false),
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subHours(5),
            ],
            // Mahasiswa 1: penilaian (sudah dibaca)
            [
                'unique_key' => 'seed:mhs1:penilaian:impal_m1',
                'user_id' => $mhs1->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => $tugas1Impal?->id,
                'kategori' => Notifikasi::KATEGORI_PENILAIAN,
                'judul' => 'Tugas Dinilai (88/100): '.($tugas1Impal?->judul_tugas ?? 'Tugas 1: Pendahuluan & Review SKPL'),
                'isi_pesan' => "Tugas pada mata kuliah {$impal->nama_mk} telah dinilai dengan skor 88 / 100. Feedback dosen: \"Bagus, pertahankan.\"",
                'tautan' => $tugas1Impal ? route('tugas.show', $tugas1Impal, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => true,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subDays(2),
            ],
            // Mahasiswa 1: konfirmasi pengumpulan (sudah dibaca)
            [
                'unique_key' => 'seed:mhs1:pengumpulan:impal_m1',
                'user_id' => $mhs1->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => $tugas1Impal?->id,
                'kategori' => Notifikasi::KATEGORI_PENGUMPULAN,
                'judul' => 'Tugas Berhasil Dikumpulkan: '.($tugas1Impal?->judul_tugas ?? 'Tugas 1: Pendahuluan & Review SKPL'),
                'isi_pesan' => "Pengumpulan tugas Anda pada mata kuliah {$impal->nama_mk} telah diterima oleh sistem.",
                'tautan' => $tugas1Impal ? route('tugas.show', $tugas1Impal, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => true,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subDays(3),
            ],
            // Dosen 1: konfirmasi tugas baru berhasil ditambahkan
            [
                'unique_key' => 'seed:dosen1:tugas_baru:impal_m2',
                'user_id' => $dosen1->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => $tugas2Impal?->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => 'Tugas Berhasil Ditambahkan: '.($tugas2Impal?->judul_tugas ?? 'Tugas 2: Arsitektur Boundary-Control-Entity'),
                'isi_pesan' => "Tugas pada mata kuliah {$impal->nama_mk} berhasil dipublikasikan dan notifikasi telah dikirim ke mahasiswa terdaftar.",
                'tautan' => $tugas2Impal ? route('tugas.show', $tugas2Impal, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subHours(6),
            ],
            // Demo N005 Admin: contoh log gagal kirim untuk skenario alternatif DPPL
            [
                'unique_key' => 'seed:admin_demo:gagal:web_m2',
                'user_id' => $mhs1->id,
                'matakuliah_id' => $web?->id ?? $impal->id,
                'tugas_id' => $tugas2Web?->id ?? $tugas2Impal?->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => 'Tugas Baru: '.($tugas2Web?->judul_tugas ?? 'Tugas 2: Routing & Controller'),
                'isi_pesan' => 'Notifikasi tugas baru gagal terkirim karena gangguan sementara pada layanan pengiriman.',
                'tautan' => $tugas2Web ? route('tugas.show', $tugas2Web, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_GAGAL,
                'keterangan_log' => 'Simulasi gangguan jaringan/server (timeout koneksi gateway notifikasi).',
                'waktu_dikirim' => now()->subHour(),
            ],
        ];

        if ($mhs2) {
            $items[] = [
                'unique_key' => 'seed:mhs2:tugas_baru:impal_m3',
                'user_id' => $mhs2->id,
                'matakuliah_id' => $impal->id,
                'tugas_id' => $tugas3Impal?->id,
                'kategori' => Notifikasi::KATEGORI_TUGAS_BARU,
                'judul' => 'Tugas Baru: '.($tugas3Impal?->judul_tugas ?? 'Tugas 3: Implementasi Modul Login'),
                'isi_pesan' => "Tugas baru pada mata kuliah {$impal->nama_mk} (Minggu 3) telah ditambahkan oleh dosen pengampu.",
                'tautan' => $tugas3Impal ? route('tugas.show', $tugas3Impal, false) : route('matakuliah.show', $impal, false),
                'sudah_dibaca' => false,
                'status_kirim' => Notifikasi::STATUS_BERHASIL,
                'keterangan_log' => 'Notifikasi berhasil dikirim ke inbox pengguna.',
                'waktu_dikirim' => now()->subHours(2),
            ];
        }

        foreach ($items as $item) {
            Notifikasi::firstOrCreate(
                ['unique_key' => $item['unique_key']],
                $item
            );
        }
    }
}
