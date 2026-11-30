<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Peminjaman;
use App\Models\InspeksiAset;
use App\Models\Pelanggaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PetugasController extends Controller
{
    public function index()
    {
        $peminjamanDisetujui = Peminjaman::with(['user', 'aset'])
            ->where('status_pengajuan', 'Disetujui')
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        $peminjamanDipinjam = Peminjaman::with(['user', 'aset', 'inspeksi'])
            ->where('status_pengajuan', 'Dipinjam')
            ->orderBy('waktu_selesai', 'asc')
            ->get();

        $totalSelesai = Peminjaman::where('status_pengajuan', 'Selesai')->count();

        $antreanPetugas = Peminjaman::with(['user', 'aset', 'inspeksi'])
            ->whereIn('status_pengajuan', ['Disetujui', 'Dipinjam'])
            ->orderBy('id_peminjaman', 'desc')
            ->get();

        return view('petugas.dashboard', compact(
            'peminjamanDisetujui',
            'peminjamanDipinjam',
            'totalSelesai',
            'antreanPetugas'
        ));
    }

    public function serahTerimaForm($id)
    {
        $peminjaman = Peminjaman::with(['user', 'aset'])->findOrFail($id);

        // TC-13: Batasi akses form hanya untuk status Disetujui atau Dipinjam
        if (!in_array($peminjaman->status_pengajuan, ['Disetujui', 'Dipinjam'])) {
            return redirect()->route('petugas.dashboard')
                ->with('error', 'Tiket ini tidak berada pada tahap serah terima atau pengembalian.');
        }

        // TC-15: Cegah pembukaan form serah terima jika aset baru saja rusak berat / nonaktif
        if ($peminjaman->status_pengajuan === 'Disetujui' && (
            !$peminjaman->aset || (int) $peminjaman->aset->status_aktif !== 1 || $peminjaman->aset->kondisi_saat_ini === 'Rusak Berat'
        )) {
            return redirect()->route('petugas.dashboard')
                ->with('error', 'Serah terima tidak dapat dilakukan karena aset nonaktif atau dalam kondisi Rusak Berat.');
        }

        return view('petugas.serah_terima', compact('peminjaman'));
    }

    public function processSerahTerima(Request $request, $id)
    {
        $peminjamanCheck = Peminjaman::findOrFail($id);

        // Jika tiket sudah berstatus 'Dipinjam', teruskan ke proses pengembalian
        if ($peminjamanCheck->status_pengajuan === 'Dipinjam') {
            return $this->processPengembalian($request, $id);
        }

        $request->validate([
            'kondisi_baseline' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'foto_baseline'    => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // TC-16: Kunci baris transaksi & aset agar double-submit tidak membuat duplikasi
        return DB::transaction(function () use ($request, $id) {
            $peminjaman = Peminjaman::lockForUpdate()->findOrFail($id);
            $aset = Aset::where('id_aset', $peminjaman->id_aset)->lockForUpdate()->firstOrFail();

            // TC-13: Pastikan status masih 'Disetujui'
            if ($peminjaman->status_pengajuan !== 'Disetujui') {
                return redirect()->route('petugas.dashboard')
                    ->with('error', 'Tiket belum disetujui Admin atau serah terima sudah diproses sebelumnya.');
            }

            // TC-15: Pastikan aset tidak mendadak rusak berat atau dinonaktifkan setelah tiket di-ACC
            if ((int) $aset->status_aktif !== 1 || $aset->kondisi_saat_ini === 'Rusak Berat') {
                return redirect()->route('petugas.dashboard')
                    ->with('error', 'Serah terima ditolak: aset sedang dinonaktifkan atau dalam kondisi Rusak Berat.');
            }

            // TC-14: Pastikan aset fisik tidak sedang dibawa pada tiket lain
            $masihDipinjamTiketLain = Peminjaman::where('id_aset', $peminjaman->id_aset)
                ->where('id_peminjaman', '!=', $peminjaman->id_peminjaman)
                ->where('status_pengajuan', 'Dipinjam')
                ->exists();

            if ($masihDipinjamTiketLain) {
                return redirect()->route('petugas.dashboard')
                    ->with('error', 'Serah terima ditolak: fisik aset ini masih tercatat Dipinjam pada tiket lain.');
            }

            $fotoBaselinePath = $request->file('foto_baseline')->store('inspeksi/baseline', 'public');

            InspeksiAset::updateOrCreate(
                ['id_peminjaman' => $peminjaman->id_peminjaman],
                [
                    'waktu_serah'       => Carbon::now(),
                    'id_petugas_serah'  => Auth::user()->id_user,
                    'kondisi_baseline'  => $request->kondisi_baseline,
                    'foto_baseline_url' => $fotoBaselinePath,
                ]
            );

            $peminjaman->update([
                'status_pengajuan' => 'Dipinjam',
            ]);

            return redirect()->route('petugas.dashboard')
                ->with('success', 'Serah terima barang berhasil dicatat.');
        });
    }

    public function pengembalianForm($id)
    {
        $peminjaman = Peminjaman::with(['user', 'aset', 'inspeksi'])->findOrFail($id);

        if ($peminjaman->status_pengajuan !== 'Dipinjam') {
            return redirect()->route('petugas.dashboard')
                ->with('error', 'Hanya peminjaman berstatus Dipinjam yang dapat diproses pengembaliannya.');
        }

        return view('petugas.pengembalian', compact('peminjaman'));
    }

    public function processPengembalian(Request $request, $id)
    {
        $request->validate([
            'kondisi_akhir'    => 'required_without:kondisi_baseline|in:Baik,Rusak Ringan,Rusak Berat',
            'kondisi_baseline' => 'required_without:kondisi_akhir|in:Baik,Rusak Ringan,Rusak Berat',
            'foto_akhir'       => 'required_without:foto_baseline|image|mimes:jpeg,png,jpg|max:5120',
            'foto_baseline'    => 'required_without:foto_akhir|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        // TC-16: Kunci baris peminjaman agar double-submit tidak membuat Pelanggaran ganda
        return DB::transaction(function () use ($request, $id) {
            $peminjaman = Peminjaman::with(['inspeksi', 'aset'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($peminjaman->status_pengajuan !== 'Dipinjam') {
                return redirect()->route('petugas.dashboard')
                    ->with('error', 'Pengembalian untuk tiket ini sudah diproses sebelumnya.');
            }

            $waktuSekarang = Carbon::now();
            $fileFoto      = $request->file('foto_akhir') ?? $request->file('foto_baseline');
            $kondisiAkhir  = $request->kondisi_akhir ?? $request->kondisi_baseline;
            $path          = $fileFoto->store('inspeksi/akhir', 'public');

            $inspeksi        = $peminjaman->inspeksi;
            $kondisiBaseline = $inspeksi?->kondisi_baseline ?? 'Baik';

            if ($inspeksi) {
                $inspeksi->update([
                    'waktu_kembali'      => $waktuSekarang,
                    'id_petugas_kembali' => Auth::user()->id_user,
                    'kondisi_akhir'      => $kondisiAkhir,
                    'foto_akhir_url'     => $path,
                ]);
            } else {
                InspeksiAset::create([
                    'id_peminjaman'      => $peminjaman->id_peminjaman,
                    'waktu_serah'        => $peminjaman->waktu_mulai ?? $waktuSekarang,
                    'id_petugas_serah'   => Auth::user()->id_user,
                    'kondisi_baseline'   => $kondisiBaseline,
                    'foto_baseline_url'  => $path,
                    'waktu_kembali'      => $waktuSekarang,
                    'id_petugas_kembali' => Auth::user()->id_user,
                    'kondisi_akhir'      => $kondisiAkhir,
                    'foto_akhir_url'     => $path,
                ]);
            }

            // TC-19: Update kondisi fisik terkini pada master aset
            $peminjaman->aset->update([
                'kondisi_saat_ini' => $kondisiAkhir,
            ]);

            // TC-17 s/d TC-21: Deteksi pelanggaran berdasarkan penurunan tingkat kondisi fisik & keterlambatan
            $levelKondisi = ['Baik' => 1, 'Rusak Ringan' => 2, 'Rusak Berat' => 3];
            $skorAwal     = $levelKondisi[$kondisiBaseline] ?? 1;
            $skorAkhir    = $levelKondisi[$kondisiAkhir] ?? 1;

            $isTerlambat = $waktuSekarang->greaterThan($peminjaman->waktu_selesai);
            $isRusak     = $skorAkhir > $skorAwal;

            if ($isTerlambat || $isRusak) {
                $jenis = 'Keterlambatan';
                $keteranganArr = [];

                if ($isTerlambat) {
                    $selisih = $waktuSekarang->diffForHumans($peminjaman->waktu_selesai, true);
                    $keteranganArr[] = "Terlambat mengembalikan selama {$selisih}.";
                }

                if ($isRusak) {
                    $jenis = $isTerlambat ? 'Kombinasi' : 'Kerusakan';
                    $keteranganArr[] = "Kondisi fisik berubah dari {$kondisiBaseline} menjadi {$kondisiAkhir}.";
                }

                Pelanggaran::create([
                    'id_peminjaman'     => $peminjaman->id_peminjaman,
                    'id_user'           => $peminjaman->id_user,
                    'jenis_pelanggaran' => $jenis,
                    'keterangan'        => implode(' ', $keteranganArr),
                    'status_keuangan'   => 'Terkirim (API)',
                ]);
            }

            $peminjaman->update([
                'status_pengajuan' => 'Selesai',
            ]);

            return redirect()->route('petugas.dashboard')
                ->with('success', 'Pengembalian barang berhasil dikonfirmasi dan diproses.');
        });
    }
}