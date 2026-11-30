<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\Pelanggaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PeminjamController extends Controller
{
    public function index()
    {
        $riwayat = Peminjaman::with('aset')
            ->where('id_user', Auth::user()->id_user)
            ->orderBy('waktu_pengajuan', 'desc')
            ->get();

        return view('peminjam.dashboard', compact('riwayat'));
    }

    public function create(Request $request)
    {
        // Ambil daftar id_aset yang fisiknya sedang dipinjam (belum dikembalikan)
        $asetSedangDipinjamIds = Peminjaman::where('status_pengajuan', 'Dipinjam')
            ->pluck('id_aset')
            ->toArray();

        // Hanya tampilkan aset aktif dan tidak Rusak Berat
        $asets = Aset::where('status_aktif', 1)
            ->where('kondisi_saat_ini', '!=', 'Rusak Berat')
            ->get();

        $hasilCek = null;

        if ($request->has(['id_aset', 'waktu_mulai', 'waktu_selesai'])) {
            $request->validate([
                'id_aset'       => 'required|exists:aset,id_aset',
                'waktu_mulai'   => 'required|date|after:now',
                'waktu_selesai' => 'required|date|after:waktu_mulai',
            ]);

            $sedangDipinjam = in_array((int) $request->id_aset, $asetSedangDipinjamIds, true);

            $isBentrok = Peminjaman::where('id_aset', $request->id_aset)
                ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui'])
                ->where(function ($query) use ($request) {
                    $query->where('waktu_mulai', '<', $request->waktu_selesai)
                          ->where('waktu_selesai', '>', $request->waktu_mulai);
                })
                ->exists();

            $hasilCek = [
                'tersedia'      => !$sedangDipinjam && !$isBentrok,
                'id_aset'       => $request->id_aset,
                'waktu_mulai'   => $request->waktu_mulai,
                'waktu_selesai' => $request->waktu_selesai,
            ];
        }

        return view('peminjam.create', compact('asets', 'asetSedangDipinjamIds', 'hasilCek'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->is_banned) {
            return back()->withInput()->with('error', 'Pengajuan ditolak. Akun Anda sedang diblokir akibat riwayat pelanggaran.');
        }

        // Cegah peminjam mengajukan barang baru jika masih menahan barang melewati batas waktu
        $punyaTunggakan = Peminjaman::where('id_user', $user->id_user)
            ->where('status_pengajuan', 'Dipinjam')
            ->where('waktu_selesai', '<', Carbon::now())
            ->exists();

        if ($punyaTunggakan) {
            return back()->withInput()->with('error', 'Anda masih memiliki barang pinjaman yang melewati batas waktu pengembalian. Kembalikan terlebih dahulu sebelum mengajukan peminjaman baru.');
        }

        $request->validate([
            'id_aset'           => 'required|exists:aset,id_aset',
            'waktu_mulai'       => 'required|date|after:now',
            'waktu_selesai'     => 'required|date|after:waktu_mulai',
            'tujuan_penggunaan' => 'required|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $user) {
            // Kunci baris aset untuk mencegah double booking bersamaan
            $aset = Aset::where('id_aset', $request->id_aset)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $aset->status_aktif !== 1 || $aset->kondisi_saat_ini === 'Rusak Berat') {
                return back()->withInput()->withErrors([
                    'id_aset' => 'Aset ini sedang tidak aktif atau dalam kondisi Rusak Berat.',
                ]);
            }

            // 1. Blokir mutlak jika fisik barang masih berstatus 'Dipinjam'
            $sedangDipinjam = Peminjaman::where('id_aset', $aset->id_aset)
                ->where('status_pengajuan', 'Dipinjam')
                ->exists();

            if ($sedangDipinjam) {
                return back()->withInput()->withErrors([
                    'id_aset' => 'Barang ini sedang dipinjam dan belum dikembalikan ke gudang.',
                ]);
            }

            // 2. Blokir jika jadwal bertabrakan dengan antrean Menunggu / Disetujui
            $isBentrok = Peminjaman::where('id_aset', $aset->id_aset)
                ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui'])
                ->where(function ($query) use ($request) {
                    $query->where('waktu_mulai', '<', $request->waktu_selesai)
                          ->where('waktu_selesai', '>', $request->waktu_mulai);
                })
                ->exists();

            if ($isBentrok) {
                return back()->withInput()->with('error', 'Maaf, aset tidak tersedia pada slot waktu tersebut karena sudah terpesan.');
            }

            $waktuPengajuan = Carbon::now();
            $batasSlaAdmin  = $waktuPengajuan->copy()->addHours(24);

            Peminjaman::create([
                'id_user'           => $user->id_user,
                'id_aset'           => $aset->id_aset,
                'waktu_pengajuan'   => $waktuPengajuan,
                'waktu_mulai'       => $request->waktu_mulai,
                'waktu_selesai'     => $request->waktu_selesai,
                'tujuan_penggunaan' => $request->tujuan_penggunaan,
                'status_pengajuan'  => 'Menunggu',
                'batas_sla_admin'   => $batasSlaAdmin,
            ]);

            return redirect()->route('peminjam.dashboard')
                ->with('success', 'Pengajuan peminjaman berhasil dikirim! Menunggu verifikasi Admin Sarpras.');
        });
    }

    public function show($id)
    {
        $peminjaman = Peminjaman::with(['aset', 'user', 'inspeksi'])
            ->where('id_user', Auth::user()->id_user)
            ->findOrFail($id);

        return view('peminjam.show', compact('peminjaman'));
    }

    public function cancel($id)
    {
        $peminjaman = Peminjaman::where('id_user', Auth::user()->id_user)
            ->where('status_pengajuan', 'Menunggu')
            ->findOrFail($id);

        $peminjaman->delete();

        return redirect()->route('peminjam.dashboard')
            ->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }

    public function pelanggaran()
    {
        $pelanggaran = Pelanggaran::with(['peminjaman.aset'])
            ->where('id_user', Auth::user()->id_user)
            ->orderBy('id_pelanggaran', 'desc')
            ->get();

        return view('peminjam.pelanggaran', compact('pelanggaran'));
    }
}