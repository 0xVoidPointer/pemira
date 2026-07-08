<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CalonController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartemenController;
use App\Http\Controllers\Admin\InformasiController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\PeriodeController;
use App\Http\Controllers\Admin\RekapitulasiController;
use App\Http\Controllers\Admin\StudentActivityController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel Routes
|--------------------------------------------------------------------------
|
| Prefix: /admin
| Name:   admin.*
| Guard:  admin (session-based)
|
*/

// ── Auth (Guest) ──────────────────────────────────────────────
Route::middleware('guest:admin')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');
});

// ── Authenticated ─────────────────────────────────────────────
Route::middleware('admin')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Master Data — Periode & Election Schedules
    Route::resource('periode', PeriodeController::class)->except(['show']);
    Route::patch('periode/{periode}/status', [PeriodeController::class, 'updateStatus'])
        ->name('periode.updateStatus');

    // Master Data — Departemen
    Route::resource('departemen', DepartemenController::class)
        ->except(['show'])
        ->parameters(['departemen' => 'departemen']);

    // Kategori Pemilihan — nested under Periode
    Route::resource('periode.kategori', KategoriController::class)
        ->except(['show'])
        ->scoped(['kategori' => 'id']);

    // Pemilihan Aktif — Calon / Paslon
    Route::resource('calon', CalonController::class)->except(['show']);

    // Informasi Lainnya (single form)
    Route::get('informasi', [InformasiController::class, 'index'])->name('informasi.index');
    Route::put('informasi', [InformasiController::class, 'update'])->name('informasi.update');

    // Akun Admin — Users
    Route::resource('users', UserController::class)->except(['show']);

    // Log Aktivitas (read-only)
    Route::get('logs', [LogController::class, 'index'])->name('logs.index');

    // Log Aktivitas Student (read-only)
    Route::prefix('student-activities')->name('student-activities.')->group(function () {
        Route::get('/', [StudentActivityController::class, 'index'])->name('index');
        Route::get('data', [StudentActivityController::class, 'data'])->name('data');
    });

    // Rekapitulasi
    Route::prefix('rekapitulasi')->name('rekapitulasi.')->group(function () {
        Route::get('/', [RekapitulasiController::class, 'index'])->name('index');
        Route::get('pdf', [RekapitulasiController::class, 'exportPdf'])->name('pdf');
        Route::get('csv', [RekapitulasiController::class, 'exportCsv'])->name('csv');
    });

    // Pemantauan & Analitik
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/', [MonitoringController::class, 'index'])->name('index');
        Route::get('data', [MonitoringController::class, 'data'])->name('data');
    });

    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index'])->name('index');
        Route::get('data', [AnalyticsController::class, 'data'])->name('data');
    });
});
