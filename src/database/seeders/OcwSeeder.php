<?php

namespace Database\Seeders;

use App\Models\OpenCourseWare;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder data dummy FR-08 OpenCourseWare (OCW) dwibahasa (ID & EN).
 */
class OcwSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $catalog = [
            [
                'judul_materi' => 'Pemrograman Python untuk Sains Data',
                'judul_materi_en' => 'Python Programming for Data Science',
                'pengantar' => 'Materi terbuka untuk mempelajari dasar Python, pengolahan data tabular, dan visualisasi eksploratif tanpa prasyarat mata kuliah khusus.',
                'pengantar_en' => 'Open courseware introducing Python fundamentals, tabular data wrangling, and exploratory visualization with no course prerequisites.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Dasar Sintaks Python & Struktur Data',
                        'judul_bab_en' => 'Chapter 1: Python Syntax & Core Data Structures',
                        'deskripsi_bab' => 'Mengenal variabel, tipe data, list, dictionary, perulangan, dan fungsi untuk kebutuhan analisis data.',
                        'deskripsi_bab_en' => 'Covers variables, data types, lists, dictionaries, loops, and reusable functions for data analysis.',
                        'file_key' => 'python-bab-1.txt',
                        'nama_file' => 'OCW_Python_Bab1_Dasar_Sintaks.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pemrograman Python untuk Sains Data / Python Programming for Data Science\nBab 1 / Chapter 1: Dasar Sintaks Python & Struktur Data / Python Syntax & Core Data Structures\n\nTopics:\n1. Variables and basic data types\n2. List, Tuple, Set, and Dictionary\n3. Control flow and modular functions\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Pembersihan & Analisis Data dengan Pandas',
                        'judul_bab_en' => 'Chapter 2: Data Cleaning & Analysis with Pandas',
                        'deskripsi_bab' => 'Teknik membaca dataset CSV, menangani nilai kosong, agregasi, dan ringkasan statistik deskriptif.',
                        'deskripsi_bab_en' => 'Techniques for loading CSV datasets, handling missing values, grouping, and descriptive summary statistics.',
                        'file_key' => 'python-bab-2.txt',
                        'nama_file' => 'OCW_Python_Bab2_Analisis_Pandas.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pemrograman Python untuk Sains Data / Python Programming for Data Science\nBab 2 / Chapter 2: Pembersihan & Analisis Data dengan Pandas / Data Cleaning & Analysis with Pandas\n\nTopics:\n1. Loading CSV files and inspecting DataFrames\n2. Handling missing values and duplicates\n3. Groupby aggregation and descriptive statistics\n",
                    ],
                ],
            ],
            [
                'judul_materi' => 'Dasar UI/UX & Design Thinking',
                'judul_materi_en' => 'UI/UX Fundamentals & Design Thinking',
                'pengantar' => 'Pengenalan proses perancangan antarmuka berbasis kebutuhan pengguna, mulai dari riset empati hingga pembuatan wireframe yang mudah diuji.',
                'pengantar_en' => 'Introduction to user-centered interface design, from empathy research through testable wireframes and prototypes.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Riset Pengguna & Pemetaan Masalah',
                        'judul_bab_en' => 'Chapter 1: User Research & Problem Framing',
                        'deskripsi_bab' => 'Menyusun wawancara singkat, persona pengguna, dan problem statement sebelum masuk ke tahap desain layar.',
                        'deskripsi_bab_en' => 'Conducting short user interviews, building personas, and defining clear problem statements before screen design.',
                        'file_key' => 'uiux-bab-1.txt',
                        'nama_file' => 'OCW_UIUX_Bab1_Riset_Pengguna.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Dasar UI/UX & Design Thinking / UI/UX Fundamentals & Design Thinking\nBab 1 / Chapter 1: Riset Pengguna & Pemetaan Masalah / User Research & Problem Framing\n\nTopics:\n1. Empathize & contextual interviews\n2. Building User Personas\n3. Crafting a Point of View (PoV)\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Hierarki Visual, Wireframe & Usability Testing',
                        'judul_bab_en' => 'Chapter 2: Visual Hierarchy, Wireframes & Usability Testing',
                        'deskripsi_bab' => 'Prinsip tipografi, kontras, layout responsif, serta panduan menguji prototipe ke 5 pengguna pertama.',
                        'deskripsi_bab_en' => 'Typography scale, contrast, responsive layout principles, and running quick usability sessions with five users.',
                        'file_key' => 'uiux-bab-2.txt',
                        'nama_file' => 'OCW_UIUX_Bab2_Wireframe_Usability.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Dasar UI/UX & Design Thinking / UI/UX Fundamentals & Design Thinking\nBab 2 / Chapter 2: Hierarki Visual, Wireframe & Usability Testing / Visual Hierarchy, Wireframes & Usability Testing\n\nTopics:\n1. Typography scale and spacing rhythm\n2. Low-fidelity wireframes to clickable prototypes\n3. Lightweight usability testing script\n",
                    ],
                ],
            ],
            [
                'judul_materi' => 'Pengantar Keamanan Siber & Praktik Web Aman',
                'judul_materi_en' => 'Introduction to Cybersecurity & Secure Web Practices',
                'pengantar' => 'Panduan ringkas mengenai ancaman umum aplikasi web (OWASP Top 10), manajemen sesi, serta prinsip pertahanan berlapis untuk mahasiswa informatika.',
                'pengantar_en' => 'Concise guide to common web application threats (OWASP Top 10), session security, and defense-in-depth principles.',
                'bab' => [
                    [
                        'judul_bab' => 'Bab 1: Dasar Keamanan Aplikasi Web (OWASP)',
                        'judul_bab_en' => 'Chapter 1: Web Application Security Basics (OWASP)',
                        'deskripsi_bab' => 'Memahami risiko SQL Injection, XSS, CSRF, dan kesalahan konfigurasi kontrol akses beserta langkah mitigasinya.',
                        'deskripsi_bab_en' => 'Understanding SQL Injection, XSS, CSRF, and broken access control risks along with practical mitigations.',
                        'file_key' => 'cyber-bab-1.txt',
                        'nama_file' => 'OCW_KeamananSiber_Bab1_OWASP.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pengantar Keamanan Siber / Introduction to Cybersecurity\nBab 1 / Chapter 1: Dasar Keamanan Aplikasi Web (OWASP) / Web Application Security Basics (OWASP)\n\nTopics:\n1. Broken Access Control & least privilege\n2. Injection & parameterized queries\n3. CSRF protection and output encoding\n",
                    ],
                    [
                        'judul_bab' => 'Bab 2: Autentikasi, Rate Limiting & Logging',
                        'judul_bab_en' => 'Chapter 2: Authentication, Rate Limiting & Security Logging',
                        'deskripsi_bab' => 'Menerapkan hashing kata sandi modern, pembatasan percobaan login, dan pencatatan aktivitas keamanan.',
                        'deskripsi_bab_en' => 'Implementing modern password hashing, login rate limiting, and audit logging for anomaly detection.',
                        'file_key' => 'cyber-bab-2.txt',
                        'nama_file' => 'OCW_KeamananSiber_Bab2_Auth_RateLimit.txt',
                        'isi_berkas' => "OpenCourseWare LMS Portal - Pengantar Keamanan Siber / Introduction to Cybersecurity\nBab 2 / Chapter 2: Autentikasi, Rate Limiting & Logging / Authentication, Rate Limiting & Security Logging\n\nTopics:\n1. Password hashing (bcrypt / Argon2)\n2. Rate limiting against brute-force attacks\n3. Security audit logs and anomaly monitoring\n",
                    ],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $ocw = OpenCourseWare::updateOrCreate(
                ['judul_materi' => $item['judul_materi']],
                [
                    'user_id' => $admin?->id,
                    'judul_materi_en' => $item['judul_materi_en'],
                    'pengantar' => $item['pengantar'],
                    'pengantar_en' => $item['pengantar_en'],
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
                        'judul_bab_en' => $babData['judul_bab_en'],
                        'deskripsi_bab' => $babData['deskripsi_bab'],
                        'deskripsi_bab_en' => $babData['deskripsi_bab_en'],
                        'file_path' => $path,
                        'nama_file' => $babData['nama_file'],
                    ]
                );
            }
        }
    }
}
