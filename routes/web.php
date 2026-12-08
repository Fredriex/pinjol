<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\PeminjamController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PimpinanController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\KategoriAsetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengaturanController;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : view('auth.login');
});

// Route terproteksi (Harus Login)
Route::middleware(['auth'])->group(function () {
    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // Redirection Dashboard Utama berdasarkan Role
    // Redirection Dashboard Utama berdasarkan Role
    Route::get('/dashboard', function () {
        $role = strtolower(trim((string) Auth::user()->role));

        return match ($role) {
            'admin'    => redirect()->route('admin.dashboard'),
            'petugas'  => redirect()->route('petugas.dashboard'),
            'pimpinan' => redirect()->route('pimpinan.dashboard'),
            default    => redirect()->route('peminjam.dashboard'),
        };
    })->name('dashboard');

    // ==========================================
    // 1. AREA ADMIN SARPRAS
    // ==========================================
    Route::middleware(['auth', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        Route::patch('/pengajuan/{id}/approve', [AdminController::class, 'approve'])->name('pengajuan.approve');
        Route::patch('/pengajuan/{id}/reject', [AdminController::class, 'reject'])->name('pengajuan.reject');

        // Route Master Data Aset (CRUD)
        Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
        Route::get('/aset/create', [AsetController::class, 'create'])->name('aset.create');
        Route::post('/aset', [AsetController::class, 'store'])->name('aset.store');
        Route::get('/aset/{id}/edit', [AsetController::class, 'edit'])->name('aset.edit');
        Route::put('/aset/{id}', [AsetController::class, 'update'])->name('aset.update');
        Route::patch('/aset/{id}/toggle-status', [AsetController::class, 'toggleStatus'])->name('aset.toggleStatus');
        Route::delete('/aset/{id}', [AsetController::class, 'destroy'])->name('aset.destroy');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{id}/toggle-banned', [UserController::class, 'toggleBanned'])->name('users.toggleBanned');
        Route::resource('kategori-aset', KategoriAsetController::class)->except(['create', 'edit']);
        Route::patch('kategori-aset/{kategoriAset}/toggle-status', [KategoriAsetController::class, 'toggleStatus'])
            ->name('kategori-aset.toggle-status');
        Route::post('kategori-aset/{kategoriAset}/aset', [KategoriAsetController::class, 'assignAset'])
            ->name('kategori-aset.assign-aset');
        Route::delete('kategori-aset/{kategoriAset}/aset/{aset}', [KategoriAsetController::class, 'removeAset'])
            ->name('kategori-aset.remove-aset');
        Route::get('peminjaman', [DashboardController::class, 'index'])->name('peminjaman.index');
        Route::get('peminjaman/{peminjaman}', [DashboardController::class, 'show'])->name('peminjaman.show');
        Route::patch('peminjaman/{peminjaman}/approve', [DashboardController::class, 'approve'])->name('peminjaman.approve');
        Route::patch('peminjaman/{peminjaman}/reject', [DashboardController::class, 'reject'])->name('peminjaman.reject');

        Route::get('aset/{aset}/log', [AsetController::class, 'log'])->name('aset.log');
        Route::resource('aset', AsetController::class);

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan/jam-operasional', [PengaturanController::class, 'updateJamOperasional'])->name('pengaturan.jam-operasional.update');
    });
    // ==========================================
    // 2. AREA PETUGAS GUDANG
    // ==========================================
    Route::middleware(['auth', 'role:Petugas'])->prefix('petugas')->name('petugas.')->group(function () {
        Route::get('/dashboard', [PetugasController::class, 'index'])->name('dashboard');

        // Serah Terima
        Route::get('/serah-terima/{id}', [PetugasController::class, 'serahTerimaForm'])->name('serah_terima.form');
        Route::post('/serah-terima/{id}', [PetugasController::class, 'processSerahTerima'])->name('serah_terima.process');

        // Pengembalian
        Route::get('/pengembalian/{id}', [PetugasController::class, 'pengembalianForm'])->name('pengembalian.form');
        Route::post('/pengembalian/{id}', [PetugasController::class, 'processPengembalian'])->name('pengembalian.process');

        // Rute Opsi A (Menggunakan 1 Form Inspeksi Dinamis):
        Route::get('/inspeksi/{id}', [PetugasController::class, 'serahTerimaForm'])->name('inspeksi.create');
        Route::post('/inspeksi/{id}', [PetugasController::class, 'processSerahTerima'])->name('inspeksi.store');
    });

    // ==========================================
    // 3. AREA PEMINJAM (Mahasiswa / Dosen / Staf)
    // ==========================================
    Route::middleware(['auth', 'role:Peminjam'])->prefix('peminjam')->name('peminjam.')->group(function () {
        Route::get('/dashboard', [PeminjamController::class, 'index'])->name('dashboard');
        Route::get('/pengajuan/create', [PeminjamController::class, 'create'])->name('pengajuan.create');
        Route::post('/pengajuan', [PeminjamController::class, 'store'])->name('pengajuan.store');
        Route::get('/pengajuan/{id}', [PeminjamController::class, 'show'])->name('pengajuan.show');
        Route::delete('/pengajuan/{id}/cancel', [PeminjamController::class, 'cancel'])->name('pengajuan.cancel');
        Route::get('/pelanggaran-saya', [PeminjamController::class, 'pelanggaran'])->name('pelanggaran');
        Route::get('/aset', [PeminjamController::class, 'asetIndex'])->name('aset.index');
    });

    // ==========================================
    // 4. AREA PIMPINAN
    // ==========================================
    Route::middleware(['auth', 'role:Pimpinan'])->prefix('pimpinan')->name('pimpinan.')->group(function () {
        Route::get('/dashboard', [PimpinanController::class, 'index'])->name('dashboard');
    });

    // ==========================================
    // ROUTE MULTI-ROLE (Bisa diakses Admin & Petugas)
    // ==========================================
    Route::middleware(['role:Admin,Petugas'])->group(function () {
        // Route yang butuh akses bersama antara Admin dan Petugas
    });
});

require __DIR__ . '/auth.php';
