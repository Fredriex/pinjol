<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\Pelanggaran;
use App\Services\JadwalPeminjamanService;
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

    // Halaman Form Cek Ketersediaan & Pengajuan
    public function create(Request $request)
    {
        // 1. Otomatis bebaskan slot kedaluwarsa (SLA 24 jam & No-Show 60 menit)
        JadwalPeminjamanService::bersihkanJadwalKedaluwarsa();

        // 2. Ambil aset aktif & layak pakai beserta jadwal aktifnya
        $asets = Aset::with([
                'peminjaman' => function ($query) {
                    $query->whereIn('status_pengajuan', ['Dipinjam', 'Disetujui', 'Menunggu'])
                          ->where(function ($q) {
                              $q->where('status_pengajuan', 'Dipinjam')
                                ->orWhere('waktu_selesai', '>', Carbon::now());
                          })
                          ->orderBy('waktu_mulai', 'asc');
                },
            ])
            ->where('status_aktif', 1)
            ->where('kondisi_saat_ini', '!=', 'Rusak Berat')
            ->orderBy('nama_aset', 'asc')
            ->get();

        $config = JadwalPeminjamanService::getConfigForView(Auth::user()->id_user);

        return view('peminjam.create', [
            'asets'       => $asets,
            'bufferMenit' => $config['bufferMenit'],
            'jadwalConfig'=> $config,
        ]);
    }

    // Proses Simpan Form Pengajuan
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->is_banned) {
            return back()->withInput()->with('error', 'Pengajuan ditolak. Akun Anda sedang diblokir akibat riwayat pelanggaran.');
        }

        // Blokir jika peminjam masih menahan barang melewati batas waktu pengembalian
        $punyaTunggakan = Peminjaman::where('id_user', $user->id_user)
            ->where('status_pengajuan', 'Dipinjam')
            ->where('waktu_selesai', '<', Carbon::now())
            ->exists();

        if ($punyaTunggakan) {
            return back()->withInput()->with('error', 'Anda masih memiliki barang pinjaman yang melewati batas waktu pengembalian. Kembalikan terlebih dahulu sebelum mengajukan peminjaman baru.');
        }

        // Bersihkan antrean kedaluwarsa (SLA & No-Show) sebelum cek kuota & bentrok
        JadwalPeminjamanService::bersihkanJadwalKedaluwarsa();

        // Cek kuota transaksi aktif user
        $kuotaTerpakai = JadwalPeminjamanService::hitungKuotaAktifUser($user->id_user);
        if ($kuotaTerpakai >= JadwalPeminjamanService::MAKS_KUOTA_AKTIF) {
            return back()->withInput()->with('error', 'Kuota pengajuan aktif Anda sudah penuh (maksimal ' . JadwalPeminjamanService::MAKS_KUOTA_AKTIF . ' transaksi aktif sekaligus).');
        }

        $request->validate([
            'id_aset'           => 'required|exists:aset,id_aset',
            'waktu_mulai'       => 'required|date|after:now',
            'waktu_selesai'     => 'required|date|after:waktu_mulai',
            'tujuan_penggunaan' => 'required|string|max:255',
        ]);

        $mulaiBaru   = Carbon::parse($request->waktu_mulai);
        $selesaiBaru = Carbon::parse($request->waktu_selesai);

        // Validasi jam operasional gudang, horizon 14 hari, dan durasi maksimal
        if ($pesanAturan = JadwalPeminjamanService::validasiAturanWaktu($mulaiBaru, $selesaiBaru)) {
            return back()->withInput()->with('error', $pesanAturan);
        }

        $buffer = JadwalPeminjamanService::bufferMenit();

        return DB::transaction(function () use ($request, $user, $mulaiBaru, $selesaiBaru, $buffer) {
            // Kunci baris aset untuk mencegah race condition
            $aset = Aset::where('id_aset', $request->id_aset)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $aset->status_aktif !== 1 || $aset->kondisi_saat_ini === 'Rusak Berat') {
                return back()->withInput()->withErrors([
                    'id_aset' => 'Aset ini sedang tidak aktif atau dalam kondisi Rusak Berat.',
                ]);
            }

            // Cek bentrok jadwal + buffer time via JadwalPeminjamanService
            $bentrok = JadwalPeminjamanService::cekBentrokAset($aset->id_aset, $mulaiBaru, $selesaiBaru);

            if ($bentrok !== null) {
                $rekomendasi = JadwalPeminjamanService::buatRekomendasiCerdas($aset, $mulaiBaru, $selesaiBaru);

                return back()
                    ->withInput()
                    ->with('error', "Jadwal bertabrakan dengan peminjaman lain ({$bentrok['info_slot']}, termasuk jeda inspeksi gudang {$buffer} menit). Pilih salah satu rekomendasi alternatif di bawah atau atur ulang jadwal Anda.")
                    ->with('rekomendasi_jadwal', $rekomendasi);
            }

            $waktuPengajuan = Carbon::now();
            $batasSlaAdmin  = $waktuPengajuan->copy()->addHours(24);

            Peminjaman::create([
                'id_user'           => $user->id_user,
                'id_aset'           => $aset->id_aset,
                'waktu_pengajuan'   => $waktuPengajuan,
                'waktu_mulai'       => $mulaiBaru,
                'waktu_selesai'     => $selesaiBaru,
                'tujuan_penggunaan' => $request->tujuan_penggunaan,
                'status_pengajuan'  => 'Menunggu',
                'batas_sla_admin'   => $batasSlaAdmin,
            ]);

            return redirect()->route('peminjam.dashboard')
                ->with('success', 'Pengajuan peminjaman berhasil dikirim! Jadwal Anda telah diamankan dan menunggu verifikasi Admin.');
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

    // Halaman Daftar & Status Seluruh Aset
    public function asetIndex()
    {
        JadwalPeminjamanService::bersihkanJadwalKedaluwarsa();

        $asets = Aset::with([
                'peminjaman' => function ($query) {
                    $query->whereIn('status_pengajuan', ['Dipinjam', 'Disetujui', 'Menunggu'])
                          ->where(function ($q) {
                              $q->where('status_pengajuan', 'Dipinjam')
                                ->orWhere('waktu_selesai', '>', Carbon::now());
                          })
                          ->orderBy('waktu_mulai', 'asc');
                },
            ])
            ->orderByDesc('status_aktif')
            ->orderBy('nama_aset', 'asc')
            ->get();

        return view('peminjam.aset', [
            'asets'       => $asets,
            'bufferMenit' => JadwalPeminjamanService::bufferMenit(),
        ]);
    }
}