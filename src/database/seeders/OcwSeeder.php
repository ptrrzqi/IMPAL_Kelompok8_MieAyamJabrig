<?php

namespace Database\Seeders;

use App\Models\OpenCourseWare;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder data dummy FR-08 OpenCourseWare (OCW).
 */
class OcwSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $catalog = [
            [
                'judul_materi' => 'Pemrograman Python untuk Sains Data',
                'pengantar' => 'Materi terbuka untuk mempelajari dasar Python, pengolahan data tabular, dan visualisasi eksploratif tanpa prasyarat mata kuliah khusus.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Dasar Sintaks Python & Struktur Data',
                        'deskripsi_bab' => 'Mengenal variabel, tipe data, list, dictionary, perulangan, dan fungsi untuk kebutuhan analisis data.',
                        'file_key' => 'python-bab-1.txt',
                        'nama_file' => 'OCW_Python_Bab1_Dasar_Sintaks.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pemrograman Python untuk Sains Data\nBab 1: Dasar Sintaks Python & Struktur Data\n\nTopik:\n1. Variabel dan tipe data dasar\n2. List, Tuple, Set, dan Dictionary\n3. Kontrol alur dan fungsi modular\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Pembersihan & Analisis Data dengan Pandas',
                        'deskripsi_bab' => 'Teknik membaca dataset CSV, menangani nilai kosong, agregasi, dan ringkasan statistik deskriptif.',
                        'file_key' => 'python-bab-2.txt',
                        'nama_file' => 'OCW_Python_Bab2_Analisis_Pandas.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pemrograman Python untuk Sains Data\nBab 2: Pembersihan & Analisis Data dengan Pandas\n\nTopik:\n1. Membaca file CSV dan inspeksi DataFrame\n2. Menangani missing values dan duplikasi\n3. Groupby dan ringkasan statistik\n",
                    ],
                ],
            ],
            [
                'judul_materi' => 'Dasar UI/UX & Design Thinking',
                'pengantar' => 'Pengenalan proses perancangan antarmuka berbasis kebutuhan pengguna, mulai dari riset empati hingga pembuatan wireframe yang mudah diuji.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Riset Pengguna & Pemetaan Masalah',
                        'deskripsi_bab' => 'Menyusun wawancara singkat, persona pengguna, dan problem statement sebelum masuk ke tahap desain layar.',
                        'file_key' => 'uiux-bab-1.txt',
                        'nama_file' => 'OCW_UIUX_Bab1_Riset_Pengguna.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Dasar UI/UX & Design Thinking\nBab 1: Riset Pengguna & Pemetaan Masalah\n\nTopik:\n1. Empathize & wawancara kontekstual\n2. Menyusun User Persona\n3. Merumuskan Point of View (PoV)\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Hierarki Visual, Wireframe & Usability Testing',
                        'deskripsi_bab' => 'Prinsip tipografi, kontras, layout responsif, serta panduan menguji prototipe ke 5 pengguna pertama.',
                        'file_key' => 'uiux-bab-2.txt',
                        'nama_file' => 'OCW_UIUX_Bab2_Wireframe_Usability.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Dasar UI/UX & Design Thinking\nBab 2: Hierarki Visual, Wireframe & Usability Testing\n\nTopik:\n1. Skala tipografi dan ritme spasi\n2. Low-fidelity wireframe ke clickable prototype\n3. Skenario uji kegunaan cepat\n",
                    ],
                ],
            ],
            [
                'judul_materi' => 'Pengantar Keamanan Siber & Praktik Web Aman',
                'pengantar' => 'Panduan ringkas mengenai ancaman umum aplikasi web (OWASP Top 10), manajemen sesi, serta prinsip pertahanan berlapis untuk mahasiswa informatika.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Dasar Keamanan Aplikasi Web (OWASP)',
                        'deskripsi_bab' => 'Memahami risiko SQL Injection, XSS, CSRF, dan kesalahan konfigurasi kontrol akses beserta langkah mitigasinya.',
                        'file_key' => 'cyber-bab-1.txt',
                        'nama_file' => 'OCW_KeamananSiber_Bab1_OWASP.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pengantar Keamanan Siber\nBab 1: Dasar Keamanan Aplikasi Web (OWASP)\n\nTopik:\n1. Broken Access Control & prinsip least privilege\n2. Injection & parameterized query\n3. Proteksi CSRF dan sanitasi output\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Autentikasi, Rate Limiting & Logging',
                        'deskripsi_bab' => 'Menerapkan hashing kata sandi modern, pembatasan percobaan login, dan pencatatan aktivitas keamanan.',
                        'file_key' => 'cyber-bab-2.txt',
                        'nama_file' => 'OCW_KeamananSiber_Bab2_Auth_RateLimit.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pengantar Keamanan Siber\nBab 2: Autentikasi, Rate Limiting & Logging\n\nTopik:\n1. Password hashing (bcrypt / Argon2)\n2. Rate limiting untuk mencegah brute-force\n3. Audit log dan deteksi anomali\n",
                    ],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $ocw = OpenCourseWare::updateOrCreate(
                ['judul_materi' => $item['judul_materi']],
                [
                    'user_id' => $admin?->id,
                    'pengantar' => $item['pengantar'],
                ]
            );

            foreach ($item['bab'] as $index => $babData) {
                $path = "ocw/seed/{$babData['file_key']}";
                if (! Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->put($path, $babData['isi_berkas']);
                }

                $ocw->bab()->updateOrCreate(
                    ['urutan' => $index + 1],
                    [
                        'judul_bab' => $babData['judul_bab'],
                        'deskripsi_bab' => $babData['deskripsi_bab'],
                        'file_path' => $path,
                        'nama_file' => $babData['nama_file'],
                    ]
                );
            }
        }
    }
}
