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
            // TC-12: Gunakan find() agar tidak error 404 jika tiket baru saja dibatalkan peminjam
            $peminjaman = Peminjaman::with(['user'])
                ->lockForUpdate()
                ->find($id);

            if (!$peminjaman) {
                return back()->with('error', 'Data pengajuan tidak ditemukan atau baru saja dibatalkan oleh peminjam.');
            }

            // TC-10: Kunci baris ASET agar 2 tiket berbeda untuk barang yang sama tidak bisa di-ACC bersamaan
            $aset = Aset::where('id_aset', $peminjaman->id_aset)
                ->lockForUpdate()
                ->first();

            if ($peminjaman->status_pengajuan !== 'Menunggu') {
                return back()->with('error', 'Status pengajuan ini sudah berubah (' . $peminjaman->status_pengajuan . ') dan tidak dapat disetujui ulang.');
            }

            // TC-11: Tolak jika jadwal peminjaman sudah kedaluwarsa
            if (Carbon::parse($peminjaman->waktu_selesai)->lessThanOrEqualTo(Carbon::now())) {
                return back()->with('error', 'Gagal menyetujui: batas waktu selesai peminjaman ini sudah terlewat.');
            }

            if (!$aset || (int) $aset->status_aktif !== 1 || $aset->kondisi_saat_ini === 'Rusak Berat') {
                return back()->with('error', 'Gagal menyetujui: aset sedang dinonaktifkan atau dalam kondisi Rusak Berat.');
            }

            // TC-09: Cek apakah barang masih dipinjam atau jadwal bentrok dengan tiket Disetujui lain
            $sedangDipinjam = Peminjaman::where('id_aset', $peminjaman->id_aset)
                ->where('id_peminjaman', '!=', $peminjaman->id_peminjaman)
                ->where('status_pengajuan', 'Dipinjam')
                ->exists();

            if ($sedangDipinjam) {
                return back()->with('error', 'Gagal menyetujui: fisik barang masih berstatus Dipinjam oleh peminjam lain.');
            }

            $isBentrok = Peminjaman::where('id_aset', $peminjaman->id_aset)
                ->where('id_peminjaman', '!=', $peminjaman->id_peminjaman)
                ->where('status_pengajuan', 'Disetujui')
                ->where(function ($query) use ($peminjaman) {
                    $query->where('waktu_mulai', '<', $peminjaman->waktu_selesai)
                          ->where('waktu_selesai', '>', $peminjaman->waktu_mulai);
                })
                ->exists();

            if ($isBentrok) {
                return back()->with('error', 'Gagal menyetujui! Sudah terdapat peminjaman lain yang disetujui pada slot waktu tersebut.');
            }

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
            // TC-12: Tangani secara halus jika tiket baru saja dibatalkan user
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