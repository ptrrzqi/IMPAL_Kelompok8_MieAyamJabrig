<?php

use App\Http\Controllers\AdminNotifikasiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PengumpulanTugasController;
use App\Http\Controllers\TugasController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - LMS Prototipe
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Locale Switcher (accessible from Login page)
Route::get('/locale/{locale}', function (string $locale) {
    if (! in_array($locale, ['id', 'en'], true)) {
        abort(400);
    }

    session(['locale' => $locale]);

    return back()->withCookie(cookie('lms_locale', $locale, 60 * 24 * 365));
})->name('locale.switch');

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

    // FR-02 Notifikasi (N002 - N005)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'show'])->name('notifikasi.show');
    Route::get('/admin/notifikasi/log', [AdminNotifikasiController::class, 'index'])->name('admin.notifikasi.log');

    // Rate-limited mutating endpoints (upload, submission, grading, delete, notifications)
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/matakuliah/{mataKuliah}/materi', [MateriController::class, 'store'])->name('materi.store');
        Route::post('/matakuliah/{mataKuliah}/tugas', [TugasController::class, 'store'])->name('tugas.store');
        Route::delete('/materi/{materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
        Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');
        Route::post('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'store'])->name('pengumpulan.store');
        Route::patch('/pengumpulan/{pengumpulan}/nilai', [PengumpulanTugasController::class, 'nilai'])->name('pengumpulan.nilai');
        Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.read-all');
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.read');
        Route::post('/admin/notifikasi/{notifikasi}/retry', [AdminNotifikasiController::class, 'retry'])->name('admin.notifikasi.retry');
        Route::post('/admin/notifikasi/simulasi-gagal', [AdminNotifikasiController::class, 'simulasiGagal'])->name('admin.notifikasi.simulasi-gagal');
    });
});
