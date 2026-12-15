# Kelompok 8 - MieAyamJabrig

**Project:** Web LMS (Learning Management System) - prototipe **CeLOE LMS Telkom University**

Mata kuliah Implementasi Perangkat Lunak - Telkom University, Semester 5.

## Anggota

| No | Nama | NIM |
| :-: | :--- | :--- |
| 1 | Fauzan Ahmad Choiry | 103012400120 |
| 2 | Gillbrian | 103012400346 |
| 3 | Abdurrahman Gigih | 103012400417 |
| 4 | Putra Rizaqi Athallah | 103012400022 |
| 5 | A. Najwa Sabrina Nusawan | 103012400180 |

---

## Progress Implementasi (15 Desember 2026)

| Kode | Fitur | Status | Keterangan |
| :-: | :--- | :-: | :--- |
| FR-01 | Login | ✅ Selesai | Login NIM/NIP/username/email, rate limit, logout, redirect dashboard, dukungan bahasa ID/EN |
| FR-02 | Notifikasi | ✅ Selesai | Inbox & detail notifikasi (N001–N005), badge unread navbar, ringkasan Dashboard, notifikasi otomatis materi/tugas/pengumpulan/nilai/deadline, log pengiriman & retry Admin, dukungan bahasa ID/EN |
| FR-03 | Kalender | ✅ Selesai | Kalender bulanan & agenda harian (K001–K005), sinkron otomatis tenggat tugas, event ujian/kuis & event global, filter jenis & MK, kelola event (Admin/Dosen), serta blok Pengingat Deadline Tugas per mata kuliah di Dashboard |
| FR-04 | Main Course | ✅ Selesai | Ringkasan 5 MK terakhir diakses di Dashboard + halaman khusus `/matakuliah` (*Lihat Selengkapnya*), pencarian, filter status, pengurutan, progress, halaman *Tidak Terdaftar* (P001, P002), komponen Blade |
| FR-05 | Mata Kuliah | ✅ Selesai | Detail per minggu (P003), dosen upload materi & tugas (P004/P005), mahasiswa unduh materi & *Add Submission* (P006), dosen menilai + feedback, Policy & FormRequest, kontrol akses per peran |
| FR-06 | Integrasi Zoom | ✅ Selesai | Integrasi Zoom Meeting via Server-to-Server OAuth API (Z001–Z004) di dalam tab Mata Kuliah, sinkronisasi otomatis ke Kalender & Notifikasi, tombol Host/Join, salin link & passcode, dukungan bahasa ID/EN |
| FR-07 | Forum Diskusi | ✅ Selesai | Forum diskusi di dalam mata kuliah (P010–P013): dosen membuat forum per minggu materi, mahasiswa mengisi tanggapan sesuai materi minggu tersebut, dosen dapat menjawab secara opsional, moderasi pin/kunci/hapus, kontrol akses peserta mata kuliah |
| FR-08 | OCW | ✅ Selesai | Katalog publik OpenCourseWare tanpa login (`/ocw`, akses dari panel kiri Login & navbar), pencarian (`SearchOCW`), detail multi-bab & unduh per bab (P003–P004), kelola unggah/edit/hapus & tambah bab dinamis khusus Admin (P005), konten & antarmuka dwibahasa ID/EN |

Seluruh **8 dari 8 Functional Requirements (FR-01 hingga FR-08)** sudah terintegrasi penuh dengan database, dilindungi standar keamanan (`throttle` & security headers), dan terverifikasi lewat **CI pipeline** (Laravel Pint, PHPStan/Larastan level 5, automated test via `php artisan test`, serta Vite production build).

### Akun demo (password: `password123`)

| Peran | Username | Keterangan |
| :--- | :--- | :--- |
| Mahasiswa | `103012400346` | Terdaftar di 4 mata kuliah (1 selesai) |
| Mahasiswa | `103012400417` | Terdaftar di 2 mata kuliah |
| Mahasiswa | `103012400022` | Belum terdaftar (demo halaman *Tidak Terdaftar*) |
| Dosen | `19850101201012` | Pengampu CSG3H3 & CSG3I3 |
| Dosen | `19900215201503` | Pengampu CSG3J3 & CSG2A3 |
| Admin | `admin.lms` | Akses semua mata kuliah |

Reset data demo: `.\dev.ps1 -ResetDb` (menjalankan `migrate:fresh --seed`).

---

## Daftar Isi

1. [Tentang Proyek](#1-tentang-proyek)
2. [Fitur (Functional Requirements)](#2-fitur-functional-requirements)
3. [Peran Pengguna](#3-peran-pengguna)
4. [Spesifikasi Tech Stack](#4-spesifikasi-tech-stack)
5. [Deployment Docker di NixOS](#5-deployment-docker-di-nixos)
6. [Pemetaan Arsitektur DPPL (Boundary - Control - Entity)](#6-pemetaan-arsitektur-dppl-boundary---control---entity)
7. [Struktur Tabel Database](#7-struktur-tabel-database-mysql--mariadb)
8. [Batasan & Penyederhanaan Prototipe](#8-batasan--penyederhanaan-prototipe)
9. [Dokumentasi Perancangan](#9-dokumentasi-perancangan)

---

## 1. Tentang Proyek

**CeLOE LMS** adalah bagian dari ekosistem pembelajaran digital Telkom University yang mendukung kegiatan akademik secara daring. Repositori ini berisi dokumen analisis & perancangan serta implementasi **prototipe web** dari sistem tersebut, yang berjalan menggunakan **data *dummy*** di lingkungan Docker.

**Tujuan sistem:**

- Memudahkan mahasiswa dan dosen mengakses aktivitas pembelajaran dari mana saja.
- Menyediakan pengalaman belajar yang fleksibel dan efisien.
- Menyediakan sarana komunikasi dua arah antara dosen dan mahasiswa.
- Mendukung program **OpenCourseWare (OCW)** sebagai kontribusi pendidikan terbuka nasional.

**Goal utama (SKPL):**

| Goal | Deskripsi | Fitur |
| :--- | :--- | :--- |
| **G1** - Akses aman ke sistem | Akses personal menggunakan akun terdaftar | FR-01 |
| **G2** - Pembelajaran terpusat | Daftar mata kuliah & konten dalam satu platform | FR-04, FR-05 |
| **G3** - Efisiensi & manajemen waktu | Jadwal dan tenggat melalui kalender & notifikasi otomatis | FR-02, FR-03 |
| **G4** - Kolaborasi & komunikasi | Media diskusi antar pengguna | FR-07 |
| **G5** - Integrasi & keterbukaan | Integrasi platform eksternal & akses pembelajaran terbuka | FR-06, FR-08 |

---

## 2. Fitur (Functional Requirements)

| Kode | Fitur | Prioritas | Deskripsi |
| :-: | :--- | :-: | :--- |
| **FR-01** | Halaman Login | Must Have | Login dengan akun terdaftar (SSO pada sistem asli), pengguna diarahkan ke dashboard sesuai peran. |
| **FR-02** | Notifikasi | Satisfier | Menampilkan notifikasi tugas baru; admin dapat melihat log pengiriman notifikasi. |
| **FR-03** | Kalender | Satisfier | Kalender jadwal kelas & tenggat tugas; admin dapat menambah/mengedit event global. |
| **FR-04** | Main Course | Must Have | Daftar mata kuliah yang diikuti dalam satu halaman (dengan pencarian, pengurutan, dan filter status). |
| **FR-05** | Mata Kuliah | Must Have | Melihat & mengunduh materi, mengelola tugas dan nilai, pengumpulan tugas oleh mahasiswa. |
| **FR-06** | Integrasi Eksternal | Satisfier | Pembuatan aktivitas **Zoom Meeting** oleh dosen (judul, tanggal, waktu, durasi) dengan tautan yang tampil di mata kuliah. |
| **FR-07** | Forum Diskusi | Satisfier | Ruang diskusi per mata kuliah (topik & post). |
| **FR-08** | OpenCourseWare (OCW) | Delighter | Materi pembelajaran terbuka di luar mata kuliah wajib. |

**Kebutuhan non-fungsional:** kegunaan (UI intuitif, navigasi jelas), reliabilitas (stabil selama proses pembelajaran), keamanan (proteksi data & akses tidak sah / *role-based access control*).

---

## 3. Peran Pengguna

| Peran | Akses |
| :--- | :--- |
| **Mahasiswa** | Login, notifikasi, kalender, main course, mata kuliah (materi, tugas, nilai), forum diskusi, OCW. |
| **Dosen** | Login, notifikasi, kalender, main course, mata kuliah (kelola materi, tugas, penilaian), forum diskusi, integrasi eksternal (Zoom). |
| **Administrator** | Akses ke seluruh fitur, termasuk pengelolaan pengguna, log notifikasi, dan event kalender global. |

---

## 4. Spesifikasi Tech Stack

Prototipe berbasis web ini menggunakan data *dummy* dan seluruh komponennya dijalankan sebagai **container Docker** (dikelola dengan Docker Compose) pada server **NixOS**.

| Komponen | Teknologi | Fungsi & Keterangan Implementasi |
| :--- | :--- | :--- |
| **Container Runtime** | **Docker Engine** + **Docker Compose** (NixOS: `virtualisation.docker`) | Menjalankan seluruh layanan sebagai container sehingga lingkungan konsisten antara dev dan server. |
| **Web Server** | **Nginx** (container) | Menyajikan aplikasi & file statis, meneruskan request PHP ke PHP-FPM. Batas upload `client_max_body_size 50M`. |
| **Backend Framework** | **Laravel 13 (PHP 8.4-FPM)** (container) | Menangani *routing*, autentikasi sesi, kontrol akses peran (*role*), validasi berkas, dan logika bisnis. |
| **Frontend / UI** | **Blade Template** + **Bootstrap 5 (SCSS)** | Merender antarmuka langsung dari *server*. Aset dikompilasi via **Vite** dan Bootstrap 5 terintegrasi. |
| **Komponen Interaktif** | **JavaScript (ES6)** + **FullCalendar.js (CDN)** | Kalender bulanan/harian, interaksi *popup*, dan validasi *client-side*. |
| **Database** | **MariaDB 11** (container) | Menyimpan seluruh data relasional pengguna, mata kuliah, tugas, forum, kalender, dan log notifikasi. Data di *named volume* / host bind path. |
| **File Storage** | **Laravel Local Storage** pada **Docker volume** (`storage/app/public` & `private`) | Menyimpan materi PDF, banner OCW, dan berkas tugas mahasiswa (maks. **50 MB**) dengan allowlist MIME. Volume dipersist di host NixOS. |
| **Reverse Proxy / HTTPS** | **Cloudflare Zero Trust Tunnel** (`cloudflared` pada `tunnel_net`) | Terminasi **HTTPS** otomatis tanpa membuka port publik (`80`/`443`/`3306`) di host NixOS. |
| **Integrasi Eksternal** | **Zoom REST API v2** (Server-to-Server OAuth) | Pembuatan, pembaruan, peluncuran host (`start_url`), dan penghapusan Zoom Meeting langsung dari aplikasi. |
| **CI & Kualitas Kode** | **GitHub Actions**, **Laravel Pint**, **Larastan/PHPStan (Level 5)**, **PHPUnit** | Pengecekan gaya kode PSR-12, analisis statis, pengujian otomatis, dan build Vite pada setiap push/PR. |

### Perbedaan dengan tech stack sebelumnya

| Sebelumnya | Sekarang (Docker + NixOS) |
| :--- | :--- |
| Laragon / XAMPP (lokal Windows) | Docker Compose di server NixOS |
| Apache/Nginx + PHP bawaan paket | Container terpisah: **Nginx** + **PHP 8.4-FPM** |
| MySQL / MariaDB lokal | Container **MariaDB 11** dengan *named volume* / bind mount |
| `public/uploads` di folder proyek | Docker volume untuk `storage` (persisten, di luar image) |
| Aset dikompilasi manual | Aset di-*build* via **Vite** pada *multi-stage build* Dockerfile |
| Konfigurasi `.env` lokal | `.env` otomatis + variabel environment pada `docker-compose.yml` |

> Framework (Laravel), UI (Blade + Bootstrap 5), kalender (FullCalendar), serta skema database **tidak berubah**.

---

## 5. Deployment & Menjalankan Proyek

### 5.1 Struktur Repositori

```text
IMPAL_Kelompok8_MieAyamJabrig/
├── .github/workflows/ci.yml         Pipeline CI (Laravel Pint, PHPStan Level 5, PHPUnit, Vite build)
├── Design Document/                 Dokumen SKPL, DPPL, ERD, dan diagram arsitektur
├── docker/
│   ├── php/                         Dockerfile (multi-stage), php.ini (upload 50M), entrypoint.sh
│   ├── nginx/                       Dockerfile, default.conf (FastCGI upstream, security headers, 50M)
│   └── mariadb/init/                Script inisialisasi basis data (.sql)
├── nixos/
│   ├── lms.nix                      Modul opsional NixOS (backup MariaDB harian otomatis)
│   └── setup-db.sh                  Script setup standalone MariaDB 11 pada tunnel_net
├── src/                             Aplikasi Laravel 13 (PHP 8.4)
│   ├── app/Http/Controllers/        Control layer (Auth, Dashboard, MataKuliah, Forum, Kalender, Notifikasi, Zoom, OCW)
│   ├── app/Http/Requests/           Form Request validation classes
│   ├── app/Policies/                RBAC authorization policies
│   ├── app/Services/                Layanan bisnis (NotifikasiService, ZoomService)
│   ├── app/Models/                  Entity layer (DPPL)
│   ├── database/migrations/         Skema basis data relasional
│   ├── lang/id/ & lang/en/          Lokalisasi penuh Bahasa Indonesia & English
│   ├── resources/views/             Boundary layer & komponen Blade reusable
│   ├── resources/css/ & js/         Bootstrap 5 SCSS & JavaScript via Vite
│   ├── pint.json & phpstan.neon     Konfigurasi Laravel Pint & Larastan (Level 5)
│   └── vite.config.js               Konfigurasi Vite bundler
├── docker-compose.yml               Konfigurasi base stack container (app, web, db)
├── docker-compose.override.yml      Override otomatis dev lokal (bind-mount source, live Vite reload)
├── docker-compose.prod.yml          Overlay produksi NixOS (lms-web & lms-db terhubung ke tunnel_net)
├── docker-compose.db.yml            Stack standalone MariaDB 11 di NixOS
├── docker-compose.remote-db.yml     Overlay dev lokal ke MariaDB NixOS via Cloudflare TCP Tunnel
├── setup.ps1                        Script inisialisasi otomatis Windows dev (Docker)
├── dev.ps1                          Script daily development (-RemoteDb, -ResetDb, -Seed)
├── run-local.ps1                    Script lokal Windows tanpa Docker (PHP + SQLite)
├── setup.sh                         Script inisialisasi otomatis server NixOS (Cloudflare Tunnel)
├── deploy.sh                        Script redeploy & pindah branch satu perintah di NixOS
├── .editorconfig & .gitattributes   Standar format lintas OS & enforce LF line-endings
├── .env.example                     Template environment variabel (DB, APP_DEMO_MODE, Zoom API)
└── README.md                        Dokumentasi proyek
```

### 5.2 Struktur Layanan Docker (Produksi NixOS + Cloudflare Tunnel)

```text
                 +------------------------------+
 Internet  --->  | Cloudflare Zero Trust Edge   |  HTTPS :443
                 +--------------+---------------+
                                | Encrypted Tunnel
                 +--------------v---------------+
                 | cloudflared (tunnel_net)     |
                 +--------------+---------------+
                                | HTTP :80 (internal Docker DNS)
                 +--------------v---------------+
                 | lms-web (Nginx)              |
                 +--------------+---------------+
                                | FastCGI :9000
                 +--------------v---------------+      +----------------------+
                 | lms-app (Laravel, PHP-FPM)   +----->| lms-db (MariaDB)     |
                 +--------------+---------------+      +----------+-----------+
                                |                                 |
                      volume: lms_storage               volume: lms_db_data
```

| Service | Container (Prod) | Image / Target | Peran |
| :--- | :--- | :--- | :--- |
| `web` | `lms-web` | Nginx Alpine (custom build) | Web server, security headers & penyaji aset statis |
| `app` | `lms-app` | PHP 8.4-FPM Alpine (custom build) | Aplikasi Laravel 13, Zoom API client & background jobs |
| `db` | `lms-db` | `mariadb:11` | Database relasional (internal + opsional TCP tunnel) |
| `vite` | *(dev only)* | Node 22 Alpine | Live compilation & Hot Module Replacement (HMR) |

### 5.3 Cara Menjalankan

#### A. Lingkungan Dev Lokal (Windows — Docker)
Cukup jalankan satu perintah:
```powershell
.\setup.ps1
```
Script ini otomatis:
1. Memeriksa ketersediaan Docker Engine.
2. Membuat file `.env` dengan password acak aman jika belum ada.
3. Mem-build dan menjalankan semua container (`app`, `web`, `db`, `vite`).
4. Menunggu hingga aplikasi siap diakses di `http://localhost:8080`.

Untuk pengembangan sehari-hari berikutnya:
```powershell
.\dev.ps1
```

#### B. Lingkungan Dev Lokal (Windows — Tanpa Docker / PHP + SQLite)

Jika tidak menggunakan Docker, aplikasi dapat dijalankan langsung melalui `.\run-local.ps1`. Script ini sudah otomatis menangani *first-time setup* (`composer install`, pembuatan `src/.env`, `APP_KEY`, build aset Vite, serta migrasi & seeding database demo).

1. **Prasyarat (Install Sekali Saja):**
   - **PHP >= 8.3 (disarankan PHP 8.4):**
     ```powershell
     winget install --id PHP.PHP.8.4 -e --source winget
     ```
     Setelah selesai, **tutup lalu buka ulang PowerShell**, kemudian verifikasi dengan `php -v` dan `where.exe php`.
     > Jika sebelumnya ada XAMPP dan `php -v` masih menampilkan versi lama (< 8.3), buka **Environment Variables → Path** lalu pindahkan folder PHP 8.4 ke atas `C:\xampp\php`, kemudian buka ulang PowerShell.
   - **Node.js (LTS):** unduh dari https://nodejs.org/ (untuk `npm run build` aset Vite pertama kali).
   - **Composer (Opsional):** tidak wajib di-install manual; jika `composer` tidak ada di `PATH`, `.\run-local.ps1` otomatis mengunduh `composer.phar` sementara ke `%TEMP%`.

2. **Aktifkan Ekstensi PHP (`php.ini`) — Cukup Sekali:**
   Jalankan di PowerShell untuk otomatis membuat & mengonfigurasi `php.ini` pada PHP yang sedang aktif:
   ```powershell
   $phpDir = Split-Path (Get-Command php).Source
   $ini = Join-Path $phpDir "php.ini"
   if (-not (Test-Path $ini)) { Copy-Item (Join-Path $phpDir "php.ini-development") $ini }
   $c = Get-Content $ini -Raw
   $c = $c -replace '(?m)^;extension_dir = "ext"', 'extension_dir = "ext"'
   foreach ($ext in @('curl','fileinfo','mbstring','openssl','pdo_sqlite','sqlite3','zip')) {
       $c = $c -replace "(?m)^;extension=$ext\b", "extension=$ext"
   }
   [System.IO.File]::WriteAllText($ini, $c, (New-Object System.Text.UTF8Encoding $false))
   php -m | Select-String "sqlite"
   ```
   Pastikan output terakhir menampilkan `pdo_sqlite` dan `sqlite3`.

3. **Jalankan Project (First-Time Setup & Harian):**
   Buka PowerShell di folder root repository, lalu jalankan:
   ```powershell
   .\run-local.ps1
   ```
   > Jika PowerShell menolak menjalankan script (`running scripts is disabled`), izinkan sekali saja dengan:
   > ```powershell
   > Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
   > ```
   Setelah selesai, buka **http://localhost:8000** (tekan `Ctrl + C` untuk berhenti). Untuk reset database ke data demo awal:
   ```powershell
   .\run-local.ps1 -ResetDb
   ```

#### C. Lingkungan Server (NixOS + Cloudflare Zero Trust Tunnel)
1. **Inisialisasi Pertama Kali (Tanpa perlu mengubah `configuration.nix`):**
   ```bash
   chmod +x setup.sh deploy.sh
   ./setup.sh
   ```
   Script ini otomatis membuat jaringan `tunnel_net` (jika belum ada), menghasilkan `.env` dengan `APP_KEY` persisten & password MariaDB acak, mengaktifkan `COMPOSE_FILE=docker-compose.yml:docker-compose.prod.yml`, menjalankan migrasi + seeding demo, serta memverifikasi konektivitas `http://lms-web:80/up`.

2. **Tambahkan Route di Cloudflare Zero Trust Dashboard:**
   - **Subdomain:** `lms` · **Domain:** `aselaboratory.com` · **Service URL:** `http://lms-web:80`
   - *(Opsional untuk akses HeidiSQL/DBeaver)* **Subdomain:** `lms-db` · **Service URL:** `tcp://lms-db:3306`

3. **Integrasi Zoom API (Server-to-Server OAuth — Opsional):**
   Tambahkan 3 kredensial aplikasi Server-to-Server OAuth Zoom (tanpa review Marketplace) ke `.env` di server (dan lokal):
   ```env
   ZOOM_ACCOUNT_ID=...
   ZOOM_CLIENT_ID=...
   ZOOM_CLIENT_SECRET=...
   ```

4. **Deploy Pembaruan / Pindah Branch:**
   ```bash
   ./deploy.sh                  # pull branch aktif & redeploy
   ./deploy.sh development      # pindah ke branch development & redeploy
   ./deploy.sh main --seed      # pindah ke main, redeploy, dan jalankan seeder
   ```

5. **Opsional — Backup Harian Otomatis di NixOS:**
   Import [`nixos/lms.nix`](nixos/lms.nix) ke `/etc/nixos/configuration.nix` lalu jalankan `sudo nixos-rebuild switch` untuk menjadwalkan `mariadb-dump` harian (disimpan 7 hari di `/var/lib/lms/backups`).

### 5.4 Catatan Konfigurasi & Keamanan Penting

- **Batas upload 50 MB & MIME allowlist:** `client_max_body_size 50M;` pada Nginx, `upload_max_filesize = 50M` pada `php.ini`, dan validasi ketat ekstensi berkas pada semua form upload.
- **Security Headers & HTTPS Cookies:** Nginx mengirim `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, dan `Permissions-Policy`; produksi mengaktifkan `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `URL::forceScheme('https')`, dan `trustProxies(at: '*')`.
- **Rate Limiting:** `LoginController` membatasi 5 percobaan gagal/menit; endpoint mutasi (upload, submission, penilaian, forum, kalender, notifikasi, Zoom) dibatasi `throttle:60,1`.
- **Demo Mode Toggle:** Set `APP_DEMO_MODE=false` di `.env` untuk menyembunyikan tombol login demo 1-klik dan daftar kredensial pada halaman login.
- **Kualitas Kode (Lokal & CI):** Jalankan `docker compose exec -T app composer format` (Laravel Pint), `composer analyse` (Larastan/PHPStan Level 5), dan `php artisan test` sebelum push.

---

## 6. Pemetaan Arsitektur DPPL (Boundary - Control - Entity)

- **Boundary (UI / Interface):** **Laravel Blade** (`resources/views/`) untuk seluruh layar (`L001`-`L003`, `N001`-`N005`, `K001`-`K005`, `P001`-`P013`, dan `Z001`-`Z004`).
- **Control (Controller):** **Laravel Controller** (`app/Http/Controllers/`), seperti `LoginController`, `NotifikasiController`, `KalenderController`, `UploadDownloadController`, dan `ForumPostController`.
- **Entity (Basis Data):** **Eloquent Models & Migrations** (`app/Models/` & `database/migrations/`) yang memetakan tabel-tabel pada ERD ke dalam MariaDB.

**Kode layar (Boundary):**

| Prefix | Fitur |
| :-: | :--- |
| `L` | Login |
| `N` | Notifikasi |
| `K` | Kalender |
| `P` | Main Course & Mata Kuliah |
| `Z` | Integrasi Eksternal (Zoom) |

---

## 7. Struktur Tabel Database (MySQL / MariaDB)

1. **`users`**: `id`, `nim_nip`, `nama_lengkap`, `username`, `email`, `password`, `role` (`mahasiswa`, `dosen`, `admin`)
2. **`sesi_login`**: `id_sesi`, `user_id`, `waktu_masuk`, `waktu_keluar`
3. **`mata_kuliah`**: `id_matakuliah`, `kode_mk`, `nama_mk`, `dosen_id`, `semester`, `deskripsi`, `status_aktif`
4. **`main_course` (Enrollments)**: `id_katalog`, `user_id`, `matakuliah_id`, `status_course`, `progress`
5. **`materi`**: `id_materi`, `matakuliah_id`, `minggu_ke`, `judul_materi`, `file_path`
6. **`tugas`**: `id_tugas`, `matakuliah_id`, `minggu_ke`, `judul_tugas`, `deskripsi`, `waktu_buka`, `deadline`, `file_lampiran`
7. **`pengumpulan_tugas`**: `id_submission`, `tugas_id`, `mahasiswa_id`, `file_tugas`, `waktu_kumpul`, `nilai`
8. **`notifikasi`**: `id_notifikasi`, `user_id`, `isi_pesan`, `waktu_dikirim`, `sudah_dibaca`, `status_kirim`
9. **`kalender`**: `id_kalender`, `user_id`, `matakuliah_id`, `judul_event`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `jenis_kegiatan`
10. **`integrasi_eksternal`**: `id`, `matakuliah_id`, `created_by`, `kalender_id`, `minggu_ke`, `judul_meeting`, `deskripsi`, `waktu_mulai`, `durasi`, `provider`, `zoom_meeting_id`, `tautan_zoom`, `start_url`, `passcode`, `status`
11. **`forum_diskusi` & `forum_post`**: `id`, `matakuliah_id`, `user_id`, `minggu_ke`, `topik`, `deskripsi`, `is_pinned`, `is_locked`, `pengirim_id`, `parent_id`, `isi_pesan`, `waktu_post`
12. **`open_course_ware`**: `id_ocw`, `judul_materi`, `banner_img`, `pengantar`, `judul_bab`, `deskripsi_bab`, `tautan_file`
13. **`user_course_accesses`**: `id`, `user_id`, `matakuliah_id`, `last_accessed_at` *(pelacakan mata kuliah terakhir diakses pada Dashboard)*

Diagram relasi tersedia di folder `Design Document` (`Entity Relation Diagram_LMS.png` dan `Skema Relasi_LMS.png`).

---

## 8. Batasan & Penyederhanaan Prototipe

Dokumen SKPL/DPPL menggambarkan sistem lengkap (Moodle/PHP, Ubuntu Server, SSO, iGracias). Pada prototipe ini disederhanakan (*mocking*):

| Aspek | Sistem Asli (SKPL/DPPL) | Prototipe |
| :--- | :--- | :--- |
| Autentikasi | SSO Telkom University (OAuth/SAML) | Login lokal Laravel dengan akun *dummy* |
| Sinkronisasi akademik | API **iGracias** | Data *dummy* hasil *seeder* |
| Integrasi meeting | Zoom / Google Meet / Teams via API | Integrasi nyata **Zoom REST API v2** (Server-to-Server OAuth pada akun privat) |
| Notifikasi | Email/SMTP/REST | Notifikasi dalam aplikasi + log & retry Admin di database |
| Platform | Moodle di Ubuntu Server 22.04 | Laravel 13 (PHP 8.4) pada Docker di NixOS + Cloudflare Tunnel |
| Ukuran berkas | Maks. 50 MB | Maks. 50 MB dengan allowlist MIME |
| Bahasa antarmuka | Bahasa Indonesia | Dwibahasa (**Bahasa Indonesia** & **English**) |

---

## 9. Dokumentasi Perancangan

Seluruh dokumen berada di folder [`Design Document`](Design%20Document):

| Dokumen / Diagram | Lokasi |
| :--- | :--- |
| SKPL (Software Requirement Specification) | `Design Document/In Markdowns/Software Requirement Spesification_LMS.md` (PDF: `In PDF/`) |
| DPPL (Design Perancangan Perangkat Lunak) | `Design Document/In Markdowns/Design Perancangan Perangkat Lunak_LMS.md` (PDF: `In PDF/`) |
| Entity Relation Diagram | `Design Document/Entity Relation Diagram_LMS.png` |
| Skema Relasi | `Design Document/Skema Relasi_LMS.png` |
| Component Diagram | `Design Document/Component Diagram/` (Login, Notifikasi, Kalender) |
| Sequence Diagram | `Design Document/Sequence Diagram/` (Login, Notifikasi, Kalender) |
| Sumber diagram (draw.io) | `Design Document/Diagrams_LMS.drawio.xml` |