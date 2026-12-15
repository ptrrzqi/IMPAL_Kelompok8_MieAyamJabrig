<?php

use App\Http\Controllers\AdminNotifikasiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForumDiskusiController;
use App\Http\Controllers\ForumPostController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\OcwController;
use App\Http\Controllers\PengumpulanTugasController;
use App\Http\Controllers\TugasController;
use App\Http\Controllers\ZoomMeetingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - LMS Prototipe
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', HomeController::class);

// Locale Switcher (accessible from Login page)
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

// Public OpenCourseWare (FR-08 / P003 - P004) — accessible with or without login
Route::get('/ocw', [OcwController::class, 'index'])->name('ocw.index');
Route::get('/ocw/{ocw}', [OcwController::class, 'show'])->whereNumber('ocw')->name('ocw.show');
Route::get('/ocw/{ocw}/banner', [OcwController::class, 'banner'])->whereNumber('ocw')->name('ocw.banner');
Route::get('/ocw/{ocw}/bab/{bab}/download', [OcwController::class, 'download'])->whereNumber(['ocw', 'bab'])->name('ocw.bab.download');

// Guest Authentication Routes (FR-01 / L001)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// Authenticated Routes (Protected by session guard)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // FR-04 & FR-05 Mata Kuliah (P002 - P006)
    Route::get('/matakuliah', [MataKuliahController::class, 'index'])->name('matakuliah.index');
    Route::get('/matakuliah/{mataKuliah}', [MataKuliahController::class, 'show'])->name('matakuliah.show');
    Route::get('/materi/{materi}/download', [MateriController::class, 'download'])->name('materi.download');
    Route::get('/tugas/{tugas}', [TugasController::class, 'show'])->name('tugas.show');
    Route::get('/tugas/{tugas}/lampiran', [TugasController::class, 'lampiran'])->name('tugas.lampiran');
    Route::get('/pengumpulan/{pengumpulan}/download', [PengumpulanTugasController::class, 'download'])->name('pengumpulan.download');

    // FR-03 Kalender (K001 - K005)
    Route::get('/kalender', [KalenderController::class, 'index'])->name('kalender.index');

    // FR-07 Forum Diskusi di dalam Mata Kuliah (P010 - P013)
    Route::get('/matakuliah/{mataKuliah}/forum', [ForumDiskusiController::class, 'index'])->name('forum.index');
    Route::get('/matakuliah/{mataKuliah}/forum/{forumDiskusi}', [ForumDiskusiController::class, 'show'])->name('forum.show');

    // FR-06 Integrasi Eksternal - Zoom Meeting (Z001 - Z004)
    Route::get('/matakuliah/{mataKuliah}/zoom', [ZoomMeetingController::class, 'index'])->name('zoom.index');
    Route::get('/matakuliah/{mataKuliah}/zoom/{zoomMeeting}/start', [ZoomMeetingController::class, 'startHost'])->name('zoom.start');

    // FR-02 Notifikasi (N002 - N005)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'show'])->name('notifikasi.show');
    Route::get('/admin/notifikasi/log', [AdminNotifikasiController::class, 'index'])->name('admin.notifikasi.log');

    // FR-08 OpenCourseWare Admin Pages (P005)
    Route::get('/ocw/create', [OcwController::class, 'create'])->name('ocw.create');
    Route::get('/ocw/{ocw}/edit', [OcwController::class, 'edit'])->whereNumber('ocw')->name('ocw.edit');

    // Rate-limited mutating endpoints (upload, submission, grading, delete, calendar, forum, notifications & OCW)
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/matakuliah/{mataKuliah}/materi', [MateriController::class, 'store'])->name('materi.store');
        Route::post('/matakuliah/{mataKuliah}/tugas', [TugasController::class, 'store'])->name('tugas.store');
        Route::delete('/materi/{materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
        Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');
        Route::post('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'store'])->name('pengumpulan.store');
        Route::patch('/pengumpulan/{pengumpulan}/nilai', [PengumpulanTugasController::class, 'nilai'])->name('pengumpulan.nilai');
        Route::post('/kalender', [KalenderController::class, 'store'])->name('kalender.store');
        Route::patch('/kalender/{kalender}', [KalenderController::class, 'update'])->name('kalender.update');
        Route::delete('/kalender/{kalender}', [KalenderController::class, 'destroy'])->name('kalender.destroy');
        Route::post('/matakuliah/{mataKuliah}/forum', [ForumDiskusiController::class, 'store'])->name('forum.store');
        Route::patch('/matakuliah/{mataKuliah}/forum/{forumDiskusi}/pin', [ForumDiskusiController::class, 'togglePin'])->name('forum.pin');
        Route::patch('/matakuliah/{mataKuliah}/forum/{forumDiskusi}/lock', [ForumDiskusiController::class, 'toggleLock'])->name('forum.lock');
        Route::delete('/matakuliah/{mataKuliah}/forum/{forumDiskusi}', [ForumDiskusiController::class, 'destroy'])->name('forum.destroy');
        Route::post('/matakuliah/{mataKuliah}/forum/{forumDiskusi}/post', [ForumPostController::class, 'store'])->name('forum.post.store');
        Route::delete('/matakuliah/{mataKuliah}/forum/{forumDiskusi}/post/{forumPost}', [ForumPostController::class, 'destroy'])->name('forum.post.destroy');
        Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.read-all');
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.read');
        Route::post('/admin/notifikasi/{notifikasi}/retry', [AdminNotifikasiController::class, 'retry'])->name('admin.notifikasi.retry');
        Route::post('/admin/notifikasi/simulasi-gagal', [AdminNotifikasiController::class, 'simulasiGagal'])->name('admin.notifikasi.simulasi-gagal');
        Route::post('/ocw', [OcwController::class, 'store'])->name('ocw.store');
        Route::patch('/ocw/{ocw}', [OcwController::class, 'update'])->whereNumber('ocw')->name('ocw.update');
        Route::delete('/ocw/{ocw}', [OcwController::class, 'destroy'])->whereNumber('ocw')->name('ocw.destroy');
        Route::post('/matakuliah/{mataKuliah}/zoom', [ZoomMeetingController::class, 'store'])->name('zoom.store');
        Route::patch('/matakuliah/{mataKuliah}/zoom/{zoomMeeting}', [ZoomMeetingController::class, 'update'])->name('zoom.update');
        Route::delete('/matakuliah/{mataKuliah}/zoom/{zoomMeeting}', [ZoomMeetingController::class, 'destroy'])->name('zoom.destroy');
    });
});
