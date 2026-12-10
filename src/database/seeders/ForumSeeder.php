<?php

namespace Database\Seeders;

use App\Models\ForumDiskusi;
use App\Models\ForumPost;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data dummy FR-07 (Forum Diskusi di dalam Mata Kuliah).
 * Seluruh topik forum dibuat oleh dosen pengampu sesuai minggu materi;
 * mahasiswa mengisi tanggapan dan dosen dapat menjawab bila diperlukan.
 */
class ForumSeeder extends Seeder
{
    public function run(): void
    {
        $dosen1 = User::where('username', '19850101201012')->first();
        $dosen2 = User::where('username', '19900215201503')->first();
        $mhs1   = User::where('username', '103012400346')->first();
        $mhs2   = User::where('username', '103012400417')->first();

        if (! $dosen1 || ! $dosen2 || ! $mhs1 || ! $mhs2) {
            return;
        }

        $courses = MataKuliah::whereIn('kode_mk', ['CSG3H3', 'CSG3I3', 'CSG3J3', 'CSG2A3'])
            ->get()
            ->keyBy('kode_mk');

        $seeds = [
            'CSG3H3' => [
                [
                    'user'      => $dosen1,
                    'minggu_ke' => 1,
                    'topik'     => 'Diskusi Minggu 1: Review SKPL & Ruang Lingkup Sistem',
                    'deskripsi' => "Setelah membaca Materi 1 (Pendahuluan & Review SKPL), silakan tuliskan ringkasan 1 kebutuhan fungsional (FR) beserta aktor dan batasan aksesnya pada kolom tanggapan di bawah.",
                    'is_pinned' => true,
                    'is_locked' => false,
                    'posts'     => [
                        [
                            'user' => $mhs1,
                            'text' => 'Untuk FR-07 (Forum Diskusi), forum ditempatkan di dalam mata kuliah agar hanya peserta mata kuliah terkait yang dapat mengaksesnya.',
                            'mins' => 180,
                        ],
                        [
                            'user'       => $dosen1,
                            'text'       => 'Tepat sekali, pembatasan akses per mata kuliah menjaga konteks materi dan keamanan data kelas.',
                            'mins'       => 120,
                            'reply_prev' => true,
                        ],
                    ],
                ],
                [
                    'user'      => $dosen1,
                    'minggu_ke' => 2,
                    'topik'     => 'Diskusi Minggu 2: Pemetaan Boundary-Control-Entity di Laravel',
                    'deskripsi' => 'Berdasarkan Materi 2 (Arsitektur Boundary-Control-Entity), jelaskan bagaimana kelompok Anda memetakan Boundary, Control, dan Entity ke dalam Blade, Controller, dan Eloquent Model.',
                    'is_pinned' => false,
                    'is_locked' => false,
                    'posts'     => [
                        [
                            'user' => $mhs2,
                            'text' => 'Kelompok kami memetakan setiap layar DPPL ke Blade view di folder resources/views, logika ke Controller, dan tabel ERD ke Model Eloquent.',
                            'mins' => 95,
                        ],
                        [
                            'user' => $mhs1,
                            'text' => 'Kami juga memisahkan komponen berulang seperti tab navigasi mata kuliah menjadi partial Blade agar lebih rapi.',
                            'mins' => 65,
                        ],
                        [
                            'user'       => $dosen1,
                            'text'       => 'Pendekatan memecah partial Blade sangat disarankan selama alur Boundary -> Control -> Entity tetap terdokumentasi dengan jelas.',
                            'mins'       => 45,
                            'reply_prev' => true,
                        ],
                    ],
                ],
            ],
            'CSG3I3' => [
                [
                    'user'      => $dosen1,
                    'minggu_ke' => 3,
                    'topik'     => 'Diskusi Minggu 3: Integrasi Blade Template & Bootstrap 5',
                    'deskripsi' => 'Sesuai Materi 3 (Blade Template & Bootstrap), tuliskan kendala atau tips yang Anda temukan saat menyusun layout responsif menggunakan Bootstrap 5 SCSS & Vite.',
                    'is_pinned' => true,
                    'is_locked' => false,
                    'posts'     => [
                        [
                            'user' => $mhs1,
                            'text' => 'Penggunaan @extends dan @include sangat membantu agar navbar dan breadcrumb konsisten di seluruh halaman mata kuliah.',
                            'mins' => 110,
                        ],
                        [
                            'user'       => $dosen1,
                            'text'       => 'Betul, pastikan juga @stack("scripts") digunakan bila ada skrip khusus halaman tertentu.',
                            'mins'       => 80,
                            'reply_prev' => true,
                        ],
                    ],
                ],
            ],
            'CSG3J3' => [
                [
                    'user'      => $dosen2,
                    'minggu_ke' => 2,
                    'topik'     => 'Diskusi Minggu 2: Replikasi Synchronous vs Asynchronous',
                    'deskripsi' => 'Berdasarkan Materi 2 (Replikasi & Konsistensi), jelaskan kapan sistem LMS lebih cocok menggunakan asynchronous replication dibanding synchronous.',
                    'is_pinned' => false,
                    'is_locked' => false,
                    'posts'     => [
                        [
                            'user' => $mhs2,
                            'text' => 'Untuk workload read-heavy seperti membaca materi dan forum diskusi, asynchronous replication lebih cepat karena tidak menahan latensi penulisan utama.',
                            'mins' => 70,
                        ],
                    ],
                ],
            ],
            'CSG2A3' => [
                [
                    'user'      => $dosen2,
                    'minggu_ke' => 4,
                    'topik'     => 'Diskusi Minggu 4: Latihan Array & Rekursi',
                    'deskripsi' => 'Sesuai Materi 4 (Array & Rekursi), tuliskan contoh kasus di mana solusi rekursif lebih mudah dibaca dibanding iteratif serta tentukan base case-nya.',
                    'is_pinned' => false,
                    'is_locked' => false,
                    'posts'     => [
                        [
                            'user' => $mhs1,
                            'text' => 'Penelusuran struktur pohon (tree traversal) jauh lebih ringkas secara rekursif dengan base case ketika node bernilai null.',
                            'mins' => 1440,
                        ],
                    ],
                ],
            ],
        ];

        foreach ($seeds as $kode => $topics) {
            $course = $courses->get($kode);
            if (! $course || $course->forumDiskusi()->exists()) {
                continue; // idempotent
            }

            foreach ($topics as $item) {
                $forum = ForumDiskusi::create([
                    'matakuliah_id' => $course->id,
                    'user_id'       => $item['user']->id,
                    'minggu_ke'     => $item['minggu_ke'],
                    'topik'         => $item['topik'],
                    'deskripsi'     => $item['deskripsi'],
                    'is_pinned'     => $item['is_pinned'],
                    'is_locked'     => $item['is_locked'],
                ]);

                $prevPost = null;
                foreach ($item['posts'] as $postData) {
                    $prevPost = ForumPost::create([
                        'forum_id'    => $forum->id,
                        'pengirim_id' => $postData['user']->id,
                        'parent_id'   => ! empty($postData['reply_prev']) && $prevPost ? $prevPost->id : null,
                        'isi_pesan'   => $postData['text'],
                        'waktu_post'  => now()->subMinutes($postData['mins']),
                    ]);
                }
            }
        }
    }
}
