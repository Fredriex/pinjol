<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriAsetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeminjamController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PimpinanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Models\Aset;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// ==========================================
// HALAMAN PUBLIK AWAL (Sebelum Login)
// ==========================================
Route::get('/', function () {
    $now = Carbon::now('Asia/Jakarta');
    $asets = collect();

    try {
        $asetModel = new Aset();
        $asetTable = $asetModel->getTable();
        $asetPk    = $asetModel->getKeyName();

        $pinjamModel = new Peminjaman();
        $pinjamTable = $pinjamModel->getTable();
        $fkAset      = Schema::hasColumn($pinjamTable, 'aset_id') ? 'aset_id' : $asetPk;

        $awalHari  = $now->copy()->startOfDay()->subMinutes(30);
        $akhirHari = $now->copy()->endOfDay();

        $asets = Aset::orderBy('nama_aset')->get()->map(function ($item) use ($now, $asetPk, $fkAset, $awalHari, $akhirHari) {
            $idAset     = $item->{$asetPk};
            $kondisi    = $item->kondisi_saat_ini ?? $item->kondisi ?? 'Baik';
            $isNonaktif = isset($item->is_active) && !$item->is_active;

            // Ambil nama kategori dari relasi atau kolom langsung jika tersedia
            $kategori = 'Fasilitas';
            if (method_exists($item, 'kategoriAset') && $item->relationLoaded('kategoriAset') && $item->kategoriAset) {
                $kategori = $item->kategoriAset->nama_kategori ?? 'Fasilitas';
            } elseif (method_exists($item, 'kategori') && is_object($item->kategori)) {
                $kategori = $item->kategori->nama_kategori ?? 'Fasilitas';
            } elseif (!empty($item->kategori)) {
                $kategori = $item->kategori;
            } elseif (stripos((string) ($item->kode_aset ?? ''), 'BRG') !== false) {
                $kategori = 'Barang';
            }

            $statusJadwal = 'Tersedia';
            $infoJadwal   = 'Siap dipinjam • Validasi buffer +30 menit aktif';

            if ($kondisi === 'Rusak Berat' || $isNonaktif) {
                $statusJadwal = 'Perbaikan';
                $infoJadwal   = 'Dalam pemeliharaan rutin petugas gudang';
            } else {
                $jadwalHariIni = Peminjaman::where($fkAset, $idAset)
                    ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
                    ->where('waktu_mulai', '<=', $akhirHari)
                    ->where('waktu_selesai', '>=', $awalHari)
                    ->orderBy('waktu_mulai')
                    ->get();

                foreach ($jadwalHariIni as $pinjam) {
                    $mulai       = Carbon::parse($pinjam->waktu_mulai, 'Asia/Jakarta');
                    $selesai     = Carbon::parse($pinjam->waktu_selesai, 'Asia/Jakarta');
                    $akhirBuffer = $selesai->copy()->addMinutes(30);

                    if ($now->between($mulai, $selesai)) {
                        $statusJadwal = 'Dipinjam';
                        $infoJadwal   = 'Dipakai ' . $mulai->format('H:i') . '–' . $selesai->format('H:i')
                                      . ' • Buffer Inspeksi s/d ' . $akhirBuffer->format('H:i');
                        break;
                    } elseif ($now->greaterThan($selesai) && $now->lessThanOrEqualTo($akhirBuffer)) {
                        $statusJadwal = 'Buffer';
                        $infoJadwal   = 'Inspeksi Gudang s/d ' . $akhirBuffer->format('H:i')
                                      . ' • Tersedia kembali pukul ' . $akhirBuffer->format('H:i');
                        break;
                    } elseif ($mulai->greaterThan($now) && $mulai->isSameDay($now)) {
                        $infoJadwal   = 'Tersedia hingga ' . $mulai->format('H:i')
                                      . ' • Terjadwal ' . $mulai->format('H:i') . '–' . $selesai->format('H:i');
                        break;
                    }
                }
            }

            return (object) [
                'kode_aset'       => $item->kode_aset ?? ('AST-' . str_pad((string) $idAset, 3, '0', STR_PAD_LEFT)),
                'nama_aset'       => $item->nama_aset,
                'kategori'        => $kategori,
                'status_jadwal'   => $statusJadwal,
                'jadwal_hari_ini' => $infoJadwal,
                'kondisi'         => $kondisi,
            ];
        });
    } catch (\Throwable $e) {
        $asets = collect();
    }

    $stats = $asets->isNotEmpty() ? [
        'total'    => $asets->count(),
        'tersedia' => $asets->where('status_jadwal', 'Tersedia')->count(),
        'dipinjam' => $asets->whereIn('status_jadwal', ['Dipinjam', 'Buffer'])->count(),
    ] : null;

    return $asets->isNotEmpty()
        ? view('welcome', compact('asets', 'stats'))
        : view('welcome');
})->name('home');

// ==========================================
// ROUTE TERPROTEKSI (Harus Login)
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Redirection Dashboard Utama berdasarkan Role
    Route::get('/dashboard', function () {
        $role = strtolower(trim((string) Auth::user()->role));

        return match ($role) {
            'admin'    => redirect()->route('admin.dashboard'),
            'petugas'  => redirect()->route('petugas.dashboard'),
            'pimpinan' => redirect()->route('pimpinan.dashboard'),
            'supir' => redirect()->route('supir.dashboard'),
            default    => redirect()->route('peminjam.dashboard'),
        };
    })->name('dashboard');

    // ==========================================
    // 1. AREA ADMIN SARPRAS
    // ==========================================
    Route::middleware(['role:Admin'])->prefix('admin')->name('admin.')->group(function () {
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
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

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
    Route::middleware(['role:Petugas'])->prefix('petugas')->name('petugas.')->group(function () {
        Route::get('/dashboard', [PetugasController::class, 'index'])->name('dashboard');

        // Verifikasi Hasil Scan QR / Input Kode Tiket E-Pass
        Route::post('/scan-qr/verify', function (Request $request) {
            $rawCode = strtoupper(trim((string) $request->input('code', '')));

            if ($rawCode === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode tiket QR tidak terbaca atau masih kosong.',
                ], 422);
            }

            $id = null;
            if (preg_match('/^TRX-(\d+)-([A-Z0-9]{8})$/', $rawCode, $matches)) {
                $id          = (int) $matches[1];
                $providedSig = $matches[2];
                $expectedSig = strtoupper(substr(hash_hmac('sha256', 'TRX|' . $id, (string) config('app.key')), 0, 8));

                if (!hash_equals($expectedSig, $providedSig)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tanda tangan QR tidak valid atau tiket telah dimodifikasi.',
                    ], 403);
                }
            } elseif (preg_match('/^#?PMJ-0*(\d+)$/', $rawCode, $matches)) {
                $id = (int) $matches[1];
            } elseif (preg_match('/^(?:TRX-)?(\d+)$/', $rawCode, $matches)) {
                $id = (int) $matches[1];
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Format tiket tidak dikenali. Scan QR E-Pass atau ketik kode #PMJ-00001.',
                ], 422);
            }

            $peminjaman = Peminjaman::find($id);

            if (!$peminjaman) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data peminjaman tidak ditemukan di sistem.',
                ], 404);
            }

            $status = strtolower(trim((string) ($peminjaman->status_pengajuan ?? '')));

            if ($status === 'disetujui') {
                return response()->json([
                    'success'      => true,
                    'action_label' => 'Tiket Valid • Membuka Form Penyerahan Awal...',
                    'redirect_url' => route('petugas.inspeksi.create', $peminjaman->id_peminjaman),
                ]);
            }

            if ($status === 'dipinjam') {
                return response()->json([
                    'success'      => true,
                    'action_label' => 'Tiket Valid • Membuka Form Pengembalian Barang...',
                    'redirect_url' => route('petugas.inspeksi.create', $peminjaman->id_peminjaman),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak dapat diproses karena status pengajuan saat ini: ' . strtoupper($peminjaman->status_pengajuan),
            ], 409);
        })->name('scan_qr.verify');

        // Serah Terima
        Route::get('/serah-terima/{id}', [PetugasController::class, 'serahTerimaForm'])->name('serah_terima.form');
        Route::post('/serah-terima/{id}', [PetugasController::class, 'processSerahTerima'])->name('serah_terima.process');

        // Pengembalian
        Route::get('/pengembalian/{id}', [PetugasController::class, 'pengembalianForm'])->name('pengembalian.form');
        Route::post('/pengembalian/{id}', [PetugasController::class, 'processPengembalian'])->name('pengembalian.process');

        // Form Inspeksi Dinamis
        Route::get('/inspeksi/{id}', [PetugasController::class, 'serahTerimaForm'])->name('inspeksi.create');
        Route::post('/inspeksi/{id}', [PetugasController::class, 'processSerahTerima'])->name('inspeksi.store');
    });

    // ==========================================
    // 3. AREA PEMINJAM (Mahasiswa / Dosen / Staf)
    // ==========================================
    Route::middleware(['role:Peminjam'])->prefix('peminjam')->name('peminjam.')->group(function () {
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
    Route::middleware(['role:Pimpinan'])->prefix('pimpinan')->name('pimpinan.')->group(function () {
        Route::get('/dashboard', [PimpinanController::class, 'index'])->name('dashboard');
    });

    // ==========================================
    // ROUTE MULTI-ROLE (Bisa diakses Admin & Petugas)
    // ==========================================
    Route::middleware(['role:Admin,Petugas'])->group(function () {
        // Route yang butuh akses bersama antara Admin dan Petugas
    });

    // ==========================================
// 5. AREA SUPIR KAMPUS
// ==========================================
Route::middleware(['role:Supir'])->prefix('supir')->name('supir.')->group(function () {
    Route::get('/dashboard', function () {
        $user   = Auth::user();
        $userPk = $user->getKey();

        $tugasAktif = \App\Models\Peminjaman::with(['aset', 'user'])
            ->where('supir_id', $userPk)
            ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
            ->orderBy('waktu_mulai')
            ->get();

        $riwayatTugas = \App\Models\Peminjaman::with(['aset', 'user'])
            ->where('supir_id', $userPk)
            ->where('status_pengajuan', 'Selesai')
            ->latest('waktu_selesai')
            ->take(10)
            ->get();

        return view('supir.dashboard', compact('user', 'tugasAktif', 'riwayatTugas'));
    })->name('dashboard');

    Route::patch('/status', function (\Illuminate\Http\Request $request) {
        $user = Auth::user();
        $user->status_supir = ($user->status_supir === 'Siap Tugas') ? 'Libur' : 'Siap Tugas';
        $user->save();

        return back()->with('success', 'Status dinas diperbarui menjadi: ' . $user->status_supir);
    })->name('status.toggle');
    });
});

require __DIR__ . '/auth.php';
