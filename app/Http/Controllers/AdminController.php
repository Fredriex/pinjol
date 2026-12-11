<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Notifications\StatusPeminjamanUpdated;
use App\Services\VehicleDispatchService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function index()
    {
        $pengajuanMasuk = Peminjaman::with(['user', 'aset'])
            ->where('status_pengajuan', 'Menunggu')
            ->orderBy('waktu_pengajuan', 'asc')
            ->get()
            ->map(function ($item) {
                // Jika pengajuan mobil membutuhkan supir, siapkan daftar supir yang kosong pada jam tersebut
                if (!empty($item->butuh_supir)) {
                    $item->supir_tersedia = VehicleDispatchService::getAvailableSupirs(
                        Carbon::parse($item->waktu_mulai),
                        Carbon::parse($item->waktu_selesai),
                        $item->aset->wajib_sim ?? 'SIM A',
                        $item->id_peminjaman
                    );
                } else {
                    $item->supir_tersedia = collect();
                }

                return $item;
            });

        $totalPengajuanMenunggu = $pengajuanMasuk->count();
        $totalAsetAktif         = Aset::where('status_aktif', 1)->count();
        $totalAsetDipinjam      = Peminjaman::where('status_pengajuan', 'Dipinjam')->count();

        return view('admin.dashboard', compact(
            'pengajuanMasuk',
            'totalPengajuanMenunggu',
            'totalAsetAktif',
            'totalAsetDipinjam'
        ));
    }

    public function approve(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $peminjaman = Peminjaman::with(['user'])
                ->lockForUpdate()
                ->find($id);

            if (!$peminjaman) {
                return back()->with('error', 'Data pengajuan tidak ditemukan atau baru saja dibatalkan oleh peminjam.');
            }

            $aset = Aset::where('id_aset', $peminjaman->id_aset)
                ->lockForUpdate()
                ->first();

            if ($peminjaman->status_pengajuan !== 'Menunggu') {
                return back()->with('error', 'Status pengajuan ini sudah berubah (' . $peminjaman->status_pengajuan . ') dan tidak dapat disetujui ulang.');
            }

            if (Carbon::parse($peminjaman->waktu_selesai)->lessThanOrEqualTo(Carbon::now())) {
                return back()->with('error', 'Gagal menyetujui: batas waktu selesai peminjaman ini sudah terlewat.');
            }

            if (!$aset || (int) $aset->status_aktif !== 1 || $aset->kondisi_saat_ini === 'Rusak Berat') {
                return back()->with('error', 'Gagal menyetujui: aset sedang dinonaktifkan atau dalam kondisi Rusak Berat.');
            }

            // =========================================================================
            // 1. Cek bentrok jadwal aset + buffer dinamis (60 menit Kendaraan / 30 menit Aset Biasa)
            // =========================================================================
            $buffer           = VehicleDispatchService::getBufferMinutes($aset);
            $mulaiPengajuan   = Carbon::parse($peminjaman->waktu_mulai);
            $selesaiPengajuan = Carbon::parse($peminjaman->waktu_selesai);

            $jadwalKonflik = Peminjaman::where('id_aset', $peminjaman->id_aset)
                ->where('id_peminjaman', '!=', $peminjaman->id_peminjaman)
                ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
                ->get()
                ->first(function ($jadwal) use ($mulaiPengajuan, $selesaiPengajuan, $buffer) {
                    if ($jadwal->status_pengajuan === 'Dipinjam') {
                        $blokMulai = Carbon::now();
                        $estimasi  = Carbon::parse($jadwal->waktu_selesai)->greaterThan(Carbon::now())
                            ? Carbon::parse($jadwal->waktu_selesai)
                            : Carbon::now();
                        $blokSelesai = $estimasi->copy()->addMinutes($buffer);
                    } else {
                        $blokMulai   = Carbon::parse($jadwal->waktu_mulai)->subMinutes($buffer);
                        $blokSelesai = Carbon::parse($jadwal->waktu_selesai)->addMinutes($buffer);
                    }

                    return $mulaiPengajuan->lt($blokSelesai) && $selesaiPengajuan->gt($blokMulai);
                });

            if ($jadwalKonflik) {
                return back()->with('error', "Gagal menyetujui! Jadwal bertabrakan dengan peminjaman lain (termasuk jeda inspeksi {$buffer} menit).");
            }

            // =========================================================================
            // 2. Validasi & Kunci Penugasan Supir (Khusus Peminjaman Mobil Dengan Supir)
            // =========================================================================
            $supirTerpilih = null;

            if (!empty($peminjaman->butuh_supir)) {
                $supirId = $request->input('supir_id');

                if (empty($supirId)) {
                    return back()->with('error', 'Gagal menyetujui: silakan pilih supir yang akan ditugaskan terlebih dahulu.');
                }

                // Kunci baris user supir agar tidak ter-assign ganda secara bersamaan
                $supirTerpilih = User::where('id_user', $supirId)
                    ->whereRaw('LOWER(role) = ?', ['supir'])
                    ->lockForUpdate()
                    ->first();

                if (!$supirTerpilih || $supirTerpilih->status_supir !== 'Siap Tugas' || !empty($supirTerpilih->is_banned)) {
                    return back()->with('error', 'Gagal menyetujui: supir yang dipilih tidak aktif atau sedang libur.');
                }

                // Pastikan ulang supir memiliki SIM yang sesuai dan tidak bentrok jadwal
                $supirTersedia = VehicleDispatchService::getAvailableSupirs(
                    $mulaiPengajuan,
                    $selesaiPengajuan,
                    $aset->wajib_sim ?? 'SIM A',
                    $peminjaman->id_peminjaman
                );

                if (!$supirTersedia->contains('id_user', $supirTerpilih->id_user)) {
                    return back()->with('error', 'Gagal menyetujui: jadwal supir tersebut baru saja bentrok atau kualifikasi SIM tidak sesuai.');
                }
            }

            // =========================================================================
            // 3. Simpan Persetujuan & Penugasan Supir
            // =========================================================================
            $peminjaman->update([
                'status_pengajuan'  => 'Disetujui',
                'id_admin_approval' => Auth::user()->id_user,
                'supir_id'          => $supirTerpilih?->id_user,
            ]);

            // Susun pesan notifikasi ke Peminjam
            $pesanPeminjam = "Pengajuan peminjaman aset '{$aset->nama_aset}' Anda telah DISETUJUI oleh Admin. ";
            if ($supirTerpilih) {
                $kontakSupir    = $supirTerpilih->no_hp ? " (HP/WA: {$supirTerpilih->no_hp})" : '';
                $pesanPeminjam .= "Supir yang ditugaskan: {$supirTerpilih->nama_lengkap}{$kontakSupir}. Tunjukkan QR E-Pass ke Petugas Pool saat keberangkatan.";
            } else {
                $pesanPeminjam .= "Silakan tunjukkan QR E-Pass saat pengambilan di gudang/pool.";
            }

            $peminjaman->user->notify(new StatusPeminjamanUpdated($peminjaman, $pesanPeminjam));

            // Kirim notifikasi tugas baru ke akun Supir yang dipilih
            if ($supirTerpilih) {
                $platInfo   = !empty($aset->plat_nomor) ? " [{$aset->plat_nomor}]" : '';
                $jadwalText = $mulaiPengajuan->format('d M Y, H:i') . '–' . $selesaiPengajuan->format('H:i');
                $supirTerpilih->notify(new StatusPeminjamanUpdated(
                    $peminjaman,
                    "Tugas Mengemudi Baru: '{$aset->nama_aset}'{$platInfo} pada {$jadwalText} untuk {$peminjaman->user->nama_lengkap}."
                ));
            }

            return back()->with(
                'success',
                $supirTerpilih
                    ? "Pengajuan disetujui dan supir ({$supirTerpilih->nama_lengkap}) berhasil ditugaskan!"
                    : 'Pengajuan peminjaman berhasil disetujui!'
            );
        });
    }

    public function reject($id)
    {
        return DB::transaction(function () use ($id) {
            $peminjaman = Peminjaman::with(['aset', 'user'])
                ->lockForUpdate()
                ->find($id);

            if (!$peminjaman) {
                return back()->with('error', 'Data pengajuan tidak ditemukan atau baru saja dibatalkan oleh peminjam.');
            }

            if ($peminjaman->status_pengajuan !== 'Menunggu') {
                return back()->with('error', 'Hanya pengajuan berstatus Menunggu yang dapat ditolak.');
            }

            $peminjaman->update([
                'status_pengajuan'  => 'Ditolak',
                'id_admin_approval' => Auth::user()->id_user,
            ]);

            $peminjaman->user->notify(new StatusPeminjamanUpdated(
                $peminjaman,
                "Pengajuan peminjaman aset '{$peminjaman->aset->nama_aset}' Anda DITOLAK oleh Admin Sarpras."
            ));

            return back()->with('success', 'Pengajuan peminjaman berhasil ditolak.');
        });
    }
}
