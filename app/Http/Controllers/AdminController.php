<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Notifications\StatusPeminjamanUpdated;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function index()
    {
        $pengajuanMasuk = Peminjaman::with(['user', 'aset'])
            ->where('status_pengajuan', 'Menunggu')
            ->orderBy('waktu_pengajuan', 'asc')
            ->get();

        $totalPengajuanMenunggu = $pengajuanMasuk->count();
        $totalAsetAktif = Aset::where('status_aktif', 1)->count();
        $totalAsetDipinjam = Peminjaman::where('status_pengajuan', 'Dipinjam')->count();

        return view('admin.dashboard', compact('pengajuanMasuk', 'totalPengajuanMenunggu', 'totalAsetAktif', 'totalAsetDipinjam'));
    }

    public function approve($id)
    {
        return DB::transaction(function () use ($id) {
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
            // BAGIAN YANG DIPERBARUI: Cek bentrok jadwal + jeda inspeksi 30 menit
            // (Menggantikan pengecekan $sedangDipinjam & $isBentrok yang lama)
            // =========================================================================
            $buffer = 30;
            $mulaiPengajuan   = Carbon::parse($peminjaman->waktu_mulai);
            $selesaiPengajuan = Carbon::parse($peminjaman->waktu_selesai);

            $jadwalKonflik = Peminjaman::where('id_aset', $peminjaman->id_aset)
                ->where('id_peminjaman', '!=', $peminjaman->id_peminjaman)
                ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
                ->get()
                ->first(function ($jadwal) use ($mulaiPengajuan, $selesaiPengajuan, $buffer) {
                    if ($jadwal->status_pengajuan === 'Dipinjam') {
                        $blokMulai   = Carbon::now();
                        $estimasi    = Carbon::parse($jadwal->waktu_selesai)->greaterThan(Carbon::now())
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
                return back()->with('error', 'Gagal menyetujui! Jadwal bertabrakan dengan peminjaman lain (termasuk jeda inspeksi 30 menit).');
            }
            // =========================================================================

            $peminjaman->update([
                'status_pengajuan'  => 'Disetujui',
                'id_admin_approval' => Auth::user()->id_user,
            ]);

            $peminjaman->user->notify(new StatusPeminjamanUpdated(
                $peminjaman,
                "Pengajuan peminjaman aset '{$aset->nama_aset}' Anda telah DISETUJUI oleh Admin. Silakan ambil barang di gudang."
            ));

            return back()->with('success', 'Pengajuan peminjaman berhasil disetujui!');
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