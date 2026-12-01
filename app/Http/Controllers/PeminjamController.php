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

    // Konstanta jeda operasional gudang antar peminjaman (menit)
    private const BUFFER_MENIT = 30;

    // Halaman Form Cek Ketersediaan & Pengajuan
    public function create(Request $request)
    {
        // 1. Otomatis bebaskan slot dari pengajuan 'Menunggu' yang melewati batas SLA 24 jam
        Peminjaman::where('status_pengajuan', 'Menunggu')
            ->whereNotNull('batas_sla_admin')
            ->where('batas_sla_admin', '<', Carbon::now())
            ->update(['status_pengajuan' => 'Ditolak']);

        // 2. Ambil aset aktif & layak pakai beserta jadwal aktifnya (Dipinjam, Disetujui, Menunggu)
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

        return view('peminjam.create', [
            'asets'       => $asets,
            'bufferMenit' => self::BUFFER_MENIT,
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

        $request->validate([
            'id_aset'           => 'required|exists:aset,id_aset',
            'waktu_mulai'       => 'required|date|after:now',
            'waktu_selesai'     => 'required|date|after:waktu_mulai',
            'tujuan_penggunaan' => 'required|string|max:255',
        ]);

        // Otomatis bersihkan antrean 'Menunggu' yang sudah lewat SLA sebelum cek bentrok
        Peminjaman::where('status_pengajuan', 'Menunggu')
            ->whereNotNull('batas_sla_admin')
            ->where('batas_sla_admin', '<', Carbon::now())
            ->update(['status_pengajuan' => 'Ditolak']);

        $mulaiBaru   = Carbon::parse($request->waktu_mulai);
        $selesaiBaru = Carbon::parse($request->waktu_selesai);
        $buffer      = self::BUFFER_MENIT;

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

            // Ambil semua jadwal aktif aset ini dan cek irisan waktu + buffer 30 menit
            $jadwalAktif = Peminjaman::where('id_aset', $aset->id_aset)
                ->whereIn('status_pengajuan', ['Menunggu', 'Disetujui', 'Dipinjam'])
                ->get();

            foreach ($jadwalAktif as $jadwal) {
                if ($jadwal->status_pengajuan === 'Dipinjam') {
                    // Jika fisik barang sedang dibawa, terkunci dari sekarang s/d estimasi kembali + buffer
                    $blokMulai   = Carbon::now();
                    $estimasiKembali = $jadwal->waktu_selesai->greaterThan(Carbon::now())
                        ? $jadwal->waktu_selesai
                        : Carbon::now();
                    $blokSelesai = $estimasiKembali->copy()->addMinutes($buffer);
                } else {
                    // Untuk status Menunggu / Disetujui, kunci hanya pada slot tanggalnya +- buffer
                    $blokMulai   = $jadwal->waktu_mulai->copy()->subMinutes($buffer);
                    $blokSelesai = $jadwal->waktu_selesai->copy()->addMinutes($buffer);
                }

                if ($mulaiBaru->lt($blokSelesai) && $selesaiBaru->gt($blokMulai)) {
                    $infoSlot = $jadwal->waktu_mulai->format('d M Y H:i') . ' – ' . $jadwal->waktu_selesai->format('d M Y H:i');
                    return back()->withInput()->with('error', "Jadwal bertabrakan dengan peminjaman lain ({$infoSlot}, termasuk jeda inspeksi gudang {$buffer} menit). Silakan pilih jam lain.");
                }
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
        // Otomatis bebaskan jadwal dari pengajuan 'Menunggu' yang melewati batas SLA 24 jam
        Peminjaman::where('status_pengajuan', 'Menunggu')
            ->whereNotNull('batas_sla_admin')
            ->where('batas_sla_admin', '<', Carbon::now())
            ->update(['status_pengajuan' => 'Ditolak']);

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
            'bufferMenit' => self::BUFFER_MENIT,
        ]);
    }
}