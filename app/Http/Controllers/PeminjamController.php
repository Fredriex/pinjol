<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Pelanggaran;
use App\Models\Peminjaman;
use App\Services\JadwalPeminjamanService;
use App\Services\VehicleDispatchService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PeminjamController extends Controller
{
    public function index()
    {
        $riwayat = Peminjaman::with(['aset', 'supir'])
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
            'asets'        => $asets,
            'bufferMenit'  => $config['bufferMenit'],
            'jadwalConfig' => $config,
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
            'butuh_supir'       => 'nullable|boolean',
            'no_sim_peminjam'   => 'nullable|string|max:30',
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

            // =====================================================================
            // LOGIKA POLA A: Validasi Kendaraan (Dengan Supir Kampus vs Lepas Kunci)
            // =====================================================================
            $isKendaraan = VehicleDispatchService::isKendaraan($aset);
            $butuhSupir  = $isKendaraan ? $request->boolean('butuh_supir') : false;

            if ($isKendaraan) {
                if ($butuhSupir) {
                    $adaSupir = VehicleDispatchService::hasAvailableSupir(
                        $mulaiBaru,
                        $selesaiBaru,
                        $aset->wajib_sim ?? 'SIM A'
                    );

                    if (!$adaSupir) {
                        return back()
                            ->withInput()
                            ->with('error', 'Semua supir kampus dengan kualifikasi ' . ($aset->wajib_sim ?? 'SIM A') . ' sedang bertugas pada jam tersebut. Silakan pilih Lepas Kunci atau geser jadwal peminjaman.');
                    }
                } else {
                    if (trim((string) $request->no_sim_peminjam) === '') {
                        return back()
                            ->withInput()
                            ->withErrors([
                                'no_sim_peminjam' => 'Nomor SIM aktif wajib diisi untuk peminjaman kendaraan lepas kunci.',
                            ]);
                    }
                }
            }

            // Cek bentrok jadwal + buffer time via JadwalPeminjamanService & VehicleDispatchService
            $bentrok       = JadwalPeminjamanService::cekBentrokAset($aset->id_aset, $mulaiBaru, $selesaiBaru);
            $bufferEfektif = $isKendaraan ? max($buffer, 60) : $buffer;
            $bentrokMobil  = $isKendaraan
                ? VehicleDispatchService::isAsetBentrok($aset->id_aset, $mulaiBaru, $selesaiBaru, $bufferEfektif)
                : false;

            if ($bentrok !== null || $bentrokMobil) {
                $rekomendasi = JadwalPeminjamanService::buatRekomendasiCerdas($aset, $mulaiBaru, $selesaiBaru);
                $infoSlot    = $bentrok['info_slot'] ?? ($mulaiBaru->format('H:i') . '–' . $selesaiBaru->format('H:i'));

                return back()
                    ->withInput()
                    ->with('error', "Jadwal bertabrakan dengan peminjaman lain ({$infoSlot}, termasuk jeda inspeksi {$bufferEfektif} menit). Pilih salah satu rekomendasi alternatif di bawah atau atur ulang jadwal Anda.")
                    ->with('rekomendasi_jadwal', $rekomendasi);
            }

            $waktuPengajuan = Carbon::now();
            $batasSlaAdmin  = $waktuPengajuan->copy()->addHours(24);

            // Simpan secara eksplisit agar kolom kendaraan & supir tidak terabaikan
            $peminjaman = new Peminjaman();
            $peminjaman->id_user           = $user->id_user;
            $peminjaman->id_aset           = $aset->id_aset;
            $peminjaman->waktu_pengajuan   = $waktuPengajuan;
            $peminjaman->waktu_mulai       = $mulaiBaru;
            $peminjaman->waktu_selesai     = $selesaiBaru;
            $peminjaman->tujuan_penggunaan = $request->tujuan_penggunaan;
            $peminjaman->butuh_supir       = $butuhSupir;
            $peminjaman->supir_id          = null; // Diisi Admin saat Approve (Pola A)
            $peminjaman->no_sim_peminjam   = ($isKendaraan && !$butuhSupir) ? trim((string) $request->no_sim_peminjam) : null;
            $peminjaman->status_pengajuan  = 'Menunggu';
            $peminjaman->batas_sla_admin   = $batasSlaAdmin;
            $peminjaman->save();

            $pesanSukses = $butuhSupir
                ? 'Pengajuan peminjaman kendaraan (Dengan Supir Kampus) berhasil dikirim! Menunggu verifikasi dan penugasan supir oleh Admin.'
                : 'Pengajuan peminjaman berhasil dikirim! Jadwal Anda telah diamankan dan menunggu verifikasi Admin.';

            return redirect()->route('peminjam.dashboard')->with('success', $pesanSukses);
        });
    }

    public function show($id)
    {
        $peminjaman = Peminjaman::with(['aset', 'user', 'inspeksi', 'supir'])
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
